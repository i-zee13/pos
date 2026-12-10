<?php

namespace App\Http\Controllers;

use App\Models\BatchStockMgt;
use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Models\Godown;
use App\Models\Product;
use App\Models\ProductReturns;
use App\Models\SaleReturn;
use App\Models\SaleReturnProduct;
use App\Models\Stock;
use App\Models\VendorStock;
use Carbon\Carbon;
use Illuminate\Http\Request;
// use Auth;
use Illuminate\Support\Facades\Auth as FacadesAuth;
use Illuminate\Support\Facades\Route;

class SalesReturnController extends Controller
{
    public function index()
    {
        $current_date   =   date('Y-m-d');
        $sales          =   SaleReturn::selectRaw('sale_return_invoices.* ,
                                        (SELECT cr FROM customer_ledger WHERE sale_return_invoice_id = sale_return_invoices.id) as paid_amount,
                                        (SELECT customer_name FROM customers WHERE id=sale_return_invoices.customer_id) as customer_name')
            ->whereRaw("Date(created_at) = '$current_date'")
            ->orderBy('id', 'DESC')
            ->get();

        return view('sales.return.index', compact('sales'));
    }
    public function create()
    {

        $invoice_no          =   getSaleReturnNo();
        $parts               =   explode('-', $invoice_no);
        $invoice_first_part  =   $parts[0];
        $current_date        =   Carbon::today()->toDateString();
        $customers           =   Customer::where('customer_type', 2)->select('id', 'customer_name', 'balance')->get();
        $products            =   Product::get();

        return view('sales.return.create', compact('customers', 'current_date', 'invoice_first_part', 'products', 'invoice_no'));
    }

    public function store(Request $request)
    {
        // dd($request->all());
        $is_net_return = false;
        if ($request->hidden_invoice_id) {
            $invoice = SaleReturn::where('id', $request->hidden_invoice_id)->first();
              $invoice_no = $invoice->invoice_no;
        } else {
            $invoice     = new SaleReturn();
              $invoice_no  =   getSaleReturnNo($request->invoice_date ?? null);
            isEditable($request->customer_id);
        }
        $invoice->amount_received      = $request->amount_received;
        $invoice->date                 = $request->invoice_date;
        $invoice->invoice_no           = $invoice_no;
        $invoice->invoice_type         = $request->invoice_type;
        $invoice->customer_id          = $request->customer_id;
        $invoice->total_invoice_amount = ($request->product_net_total + $request->service_charges) - $request->invoice_discount;
        if ($request->invoice_type == 1 && $request->customer_id == sys_customer_id('COUNTER_SALE')) {
            $is_net_return = true;
            // Counter Sale has no receivable — cash return = product net (± charges/discount)
            $net_return = (float) $request->product_net_total + (float) $request->service_charges - (float) $request->invoice_discount;
            $invoice->paid_amount      = $request->amount_to_pay !== null && $request->amount_to_pay !== ''
                ? (float) $request->amount_to_pay
                : $net_return;
            if ((float) $invoice->paid_amount <= 0 && $net_return > 0) {
                $invoice->paid_amount = $net_return;
            }
            $total_cr                  = $invoice->paid_amount;
            $invoice->invoice_remaining_amount_after_pay  = 0;
        } else {
            $invoice->paid_amount      = $request->amount_received ? $request->amount_received : 0;
            $total_cr                  =   $invoice->total_invoice_amount +  $invoice->paid_amount  - $request->service_charges;
            $invoice->invoice_remaining_amount_after_pay  = $request->previous_receivable - $invoice->total_invoice_amount - $invoice->paid_amount;
        }
        $invoice->service_charges      = $request->service_charges;
        $invoice->invoice_discount     = $request->invoice_discount;
        $invoice->cash_return          = $request->cash_return;
        $invoice->product_net_total    = $request->product_net_total;
        $invoice->previous_receivable  = $request->previous_receivable;
        $invoice->is_editable          = 1;
        $invoice->status               = $request->invoice_type;
        $invoice->created_by           = FacadesAuth::id();
        if ($invoice->save()) {
            if (count($request->sales_product_array) > 0) {
                foreach ($request->sales_product_array as $key => $sale_product) {
                    $flag = true;
                    $new_ids[] = $sale_product['product_id'];
                    if ($sale_product['sale_return_nvoice_id'] > 0) {
                        $sale                  = SaleReturnProduct::where('id', $sale_product['sale_return_nvoice_id'])->first();
                        if ($sale->qty == $sale_product['qty']) {
                            $flag = false;
                        }
                    } else {
                        $sale                  = new SaleReturnProduct();
                    }
                    $sale->sale_price          = $sale_product['retail_price'];
                    $sale->sale_return_invoice_id     = $invoice->id;
                    $sale->invoice_no          = $invoice->invoice_no;
                    $sale->company_id          = Product::where('id', $sale_product['product_id'])->value('company_id');
                    $sale->product_id          = $sale_product['product_id'];
                    $sale->purchase_price      = $sale_product['purchased_price'];
                    $sale->qty                 = $sale_product['qty'];
                    $sale->expiry_date         = $sale_product['expiry_date'] ?? '0000-00-00';
                    $sale->return_total_amount = $sale_product['amount'];
                    $sale->product_discount    = $sale_product['prod_discount'];
                    $sale->created_by          = FacadesAuth::id();


                    $previous_qty = SaleReturnProduct::where('sale_return_invoice_id', $request->hidden_invoice_id)
                        ->where('product_id', $sale->product_id)
                        ->orderBy('id', 'Desc')
                        ->value('qty');

                    if ($sale->save()) {
                        // Runtime only — not a DB column; used by BatchWiseStockManagment
                        $sale->batch_row_id = $sale_product['batch_row_id'] ?? null;
                        $sale_products_array[] = $sale->id;
                        $check_stock           =  VendorStock::where('product_id', $sale->product_id)->orderBy('id', 'DESC')->first();
                        $vendor_id  = 0;
                        $balance    = 0;
                        if ($check_stock) {
                            $vendor_id         =  $check_stock->vendor_id;
                            $balance           =  $check_stock->balance;
                        }
                        $sale->purchased_price = $sale_product['purchased_price'];
                        $change_qty_value   =   $sale->qty;
                        $In_out_status      =   1;
                        $vs_id = 0;
                        if ($flag) {
                            if ($request->hidden_invoice_id) {
                                if ($previous_qty != 0) {
                                    if ($sale->qty >=  $previous_qty) {
                                        $change_qty_value = $sale->qty - $previous_qty;
                                        $In_out_status   = 1; // IN
                                    } else {
                                        $change_qty_value = $previous_qty - $sale->qty;
                                        $In_out_status = 2; // OUT
                                    }
                                }
                            }
                            VendorStock::where('sale_return_id',  $sale->sale_return_invoice_id)->where('product_id', $sale->product_id)->update([
                                'actual_qty' => 0,
                                'actual_status' => 0
                            ]);
                            $sale->customer_id  =  $invoice->customer_id;
                            $v_stock = updateStock($sale, $balance, $change_qty_value, $In_out_status, 'sale_return', 4);
                            $vs_id  = $v_stock->id;

                            StockManagment($v_stock->id, $sale, $change_qty_value, $In_out_status, 'sale_return');


                            if ($v_stock->save()) {
                                $shopGodownId = Godown::where('type', 'shop')->orderBy('id')->value('id');
                                $companyId = $sale->company_id;
                                if ($shopGodownId && $companyId) {
                                    updateGodownStock($shopGodownId, $companyId, $sale->product_id, $change_qty_value, $In_out_status);
                                }
                            }
                            // Only delta qty + correct IN/OUT; was wrongly always full qty as IN outside flag
                            BatchWiseStockManagment($vs_id, $invoice->id, $sale, $change_qty_value, $In_out_status, 4, $request->hidden_invoice_id);
                        }
                    }
                }
                if ($request->hidden_invoice_id) {
                    SaleReturnProduct::where('sale_return_invoice_id', $request->hidden_invoice_id)
                        ->whereNotIn('id', $sale_products_array)
                        ->delete();
                }
                // $customer_ledger       =  CustomerLedger::where('customer_id', $request->customer_id)->orderBy('id', 'DESC')->first();
                // if ($customer_ledger) {
                //     $customer_ledger_balance           =   $customer_ledger->balance;
                // } else {
                //     $customer_ledger_balance           =   0;
                // }
                if ($request->hidden_invoice_id) {
                    $customer_ledger   =   CustomerLedger::where('sale_return_invoice_id', $request->hidden_invoice_id)->orderBy('id', 'DESC')->first();
                } else {
                    $customer_ledger   =   new  CustomerLedger();
                }
                $customer_ledger->cr          = $total_cr;  //Returs
                $customer_ledger->dr          = $is_net_return ? $total_cr : $request->service_charges  ?? 0;
                $customer_ledger->date        = $request->invoice_date;
                $customer_ledger->customer_id = $request->customer_id;
                $customer_ledger->is_deleted  = 0;
                $customer_ledger->comment     = '';
                $customer_ledger->trx_type    = 2;
                //Return
                if ($is_net_return) {
                    $customer_ledger->balance     =  0; //balance
                } else {
                    $customer_ledger->balance     =  $request->previous_receivable - $total_cr +  $customer_ledger->dr; //balance
                }

                $customer_ledger->created_by  = FacadesAuth::id();
                $customer_ledger->sale_return_invoice_id = $invoice->id;
                $customer_ledger->save();
                Customer::where('id', $request->customer_id)->update([
                    'balance' => $customer_ledger->balance,
                ]);
            }
            // $pdf = PDF::loadView('invoice', compact('invoice'));
            // return $pdf->download('invoice.pdf');
            return response()->json([
                'msg'        =>  'Product Invoice has generated.',
                'status'     =>  'success',
                'invoice_id'  =>  $invoice->id,
                'customer_id' =>  $invoice->customer_id,
            ]);
        }
    }
    public function edit($id)
    {

        $customers          =     Customer::where('customer_type', 2)->select('id', 'customer_name', 'balance')->get();
        $products           =     Product::get();
        $invoice            =     SaleReturn::where('id', $id)->first();
        $parts              =     explode('-', $invoice->invoice_no);
        $invoice_first_part =     $parts[0];
        $purchasd_products  =     SaleReturnProduct::where('sale_return_invoice_id', $id)
                                                    ->selectRaw('sale_return_products.*')
                                                    ->get();
        $get_customer_ledger  = CustomerLedger::where('customer_id', $invoice->customer_id)
                                                    ->where('trx_type', '=', 2)
                                                    ->where('sale_return_invoice_id', $invoice->id)
                                                    ->orderBy('id', 'DESC')->first();
        return view('sales.return.create', compact('invoice', 'customers', 'products', 'customers', 'get_customer_ledger', 'invoice_first_part'));
    }
    public function getReturnProduct($id)
    {
        $products   =   SaleReturnProduct::where('sale_return_invoice_id', $id)
                                            ->selectRaw('sale_return_products.*,
                                                        (SELECT product_name FROM products WHERE id=sale_return_products.product_id) as product_name,
                                                        (SELECT IFNULL(new_purchase_price,old_purchase_price)  FROM products WHERE id=sale_return_products.product_id) as purchase_price,
                                                        (SELECT stock_balance FROM products WHERE id=sale_return_products.product_id) as stock_in_hand')
                                            ->get();
        return response()->json([
            'msg'       => 'Sale Product Fetched',
            'status'    => 'success',
            'products'  => $products
        ]);
    }
    public function printInvoice($invoice_id, $customer_id, $received_amount)
    {

        $invoiceId                  =   $invoice_id;
        $customerId                 =   $customer_id;
        $customer_balance           =   0;
        $invoice                    =   SaleReturn::where('id', $invoiceId)->where('customer_id', $customerId)
                                                    ->selectRaw("sale_return_invoices.*,
                                                                (SELECT customer_name FROM customers WHERE id ='$customerId') as customer_name,
                                                                (SELECT cr FROM customer_ledger WHERE sale_return_invoice_id='$invoice_id' AND customer_id='$customerId') as paid_amount")
                                                    ->first();
        $invoice->received_amount   =   $received_amount ? $received_amount : $invoice->paid_amount;
        $products                   =   SaleReturnProduct::where('sale_return_invoice_id', $invoice_id)
            ->selectRaw("sale_return_products.*,
                                                    (SELECT product_name FROM products WHERE id=sale_return_products.product_id) as product_name")
            ->get();
        $ledgerCount      = CustomerLedger::where('customer_id', $customerId)->count();
        $customer_balance = 0;
        if ($ledgerCount > 1) {
            $customer_balance = CustomerLedger::where('customer_id', $customerId)
                // ->whereDate('created_at', '!=', Carbon::today()->toDateString())
                ->orderBy('id', 'DESC')->skip(1)->value('balance');
        }

        
        return view('sales.sale-invoice', compact('invoice', 'products', 'customer_balance'));
    }
     public function deleteProduct(Request $request)
    {

        $vs      = VendorStock::where('sale_return_id', $request->sale_return_invoice_id)
                                ->where('product_id', $request->product_id)
                                ->where('transaction_type', 4)->orderBy('id', 'DESC')
                                ->first();
        if ($vs) {
            $balance    = VendorStock::where('product_id', $request->product_id)->orderBy('id', 'DESC')->value('balance');

           $returnProduct   =  SaleReturnProduct::where('sale_return_invoice_id', $request->sale_return_invoice_id)
                                                 ->where('product_id', $request->product_id)->where('qty', $request->qty)->first();
            $v_stock        = updateStock($vs, $balance, $request->qty, 2, 'sale-return', 5);
            BatchWiseDeleteProduct($request->sale_return_invoice_id, $returnProduct, $request->qty, 2, 5); 
            StockManagment($v_stock->id, $vs, $request->qty, 2, 'sale-return');
            if ($v_stock) { 
                
                $shopGodownId = Godown::where('type', 'shop')->orderBy('id')->value('id');
                $companyId = $vs->company_id ?? $v_stock->company_id ?? null;
                if ($shopGodownId && $companyId) {
                    updateGodownStock($shopGodownId, $companyId, $v_stock->product_id, $request->qty, 2);
                }
                $returnProduct->delete();
                return response()->json([
                    'msg'       => 'product removed',
                    'status'    => 'success',
                    'updated_stock' => $v_stock->balance
                ]);
            } else {
                return response()->json([
                    'msg'       => 'Not Updated at this moment',
                    'status'    => 'failed',
                ]);
            }
        }
    }

    /**
     * Batches for sale-return Exp. Date dropdown.
     * Includes zero-balance batches so a depleted expiry (e.g. Feb sold out) can still be selected on return.
     */
    public function openBatches($product_id)
    {
        $batches = BatchStockMgt::where('product_id', (int) $product_id)
            ->orderByRaw("CASE WHEN IFNULL(batch_wise_balance,0) > 0 THEN 0 ELSE 1 END ASC")
            ->orderByRaw("CASE WHEN expiry_date IS NULL OR expiry_date = '0000-00-00' THEN 1 ELSE 0 END ASC")
            ->orderBy('expiry_date', 'ASC')
            ->orderBy('id', 'ASC')
            ->get(['id', 'expiry_date', 'batch_wise_balance', 'unit_cost_price', 'company_id']);

        return response()->json([
            'status'  => 'success',
            'batches' => $batches,
        ]);
    }

    public function deleteInvoice(Request $request)
    {
        $invoice_products   =  SaleReturnProduct::where('sale_return_invoice_id', $request->id)->get();
        if($invoice_products){
            foreach($invoice_products as $product){ 
                $vs     = VendorStock::where('sale_return_id', $product->sale_return_invoice_id)
                                        ->where('product_id', $product->product_id)
                                        ->where('transaction_type', 4)->orderBy('id', 'DESC')
                                        ->first();

                if ($vs) {
                    $balance    = VendorStock::where('product_id',$product->product_id)->orderBy('id', 'DESC')->value('balance'); 

                    $vs->actual_qty   = $product->qty;
                    $v_stock = updateStock($vs, $balance, $product->qty, 2, 'sale-return', 4);
                    BatchWiseDeleteProduct($product->sale_return_invoice_id, $product, $product->qty, 2, 4);
                    StockManagment($v_stock->id, $vs, $product->qty, 2, 'sale-return');
                    if ($v_stock) {
                        $shopGodownId = Godown::where('type', 'shop')->orderBy('id')->value('id');
                        $companyId = $vs->company_id ?? $v_stock->company_id ?? null;
                        if ($shopGodownId && $companyId) {
                            updateGodownStock($shopGodownId, $companyId, $v_stock->product_id, $product->qty, 2);
                        }  
                    }
                    SaleReturnProduct::where('sale_return_invoice_id', $product->sale_return_invoice_id)
                    ->where('product_id', $product->product_id)->where('qty', $product->qty)
                    ->delete();  

                }
              
             }
            customerLedger($request,'sale_return_invoice_id'); 

            
            SaleReturn::where('id',$request->id)->delete(); 
            return response()->json([
                'msg'       => 'Product Deleted !',
                'status'    => 'success',
            ]);
        }
        return response()->json([
            'msg'       => 'Not Updated at this moment',
            'status'    => 'failed',
        ]);
    }
}
