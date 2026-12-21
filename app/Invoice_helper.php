<?php

use App\Models\CustomerLedger;
use App\Models\ProductPurchase;
use App\Models\ProductReplacement;
use App\Models\ProductReplacementInvoice;
use App\Models\ProductReturns;
use App\Models\ProductSale;
use App\Models\PurchaseInvoice;
use App\Models\ReturnInvoice;
use App\Models\Sale as SaleInvoice;
use App\Models\SaleReturn;
use App\Models\SaleReturnProduct;

if (!function_exists('getSaleInv')) {
   function getSaleInv($id)
   {
      $invoice                    =   SaleInvoice::where('id', $id)
         ->selectRaw('sale_invoices.*,
                                                                (SELECT customer_name FROM customers WHERE id = sale_invoices.customer_id) as customer_name')
         ->first();
      $invoice->status            =   'sale';
      $parts                      =    explode('-', $invoice->invoice_no);
      $invoice->first_part        =    $parts[0];
      $invoice->invoice_products  =    ProductSale::where('sale_invoice_id', $id)
         ->selectRaw('products_sales.*, (SELECT product_name FROM products WHERE id = products_sales.product_id) as product_name')
         ->get();

      return $invoice;
   }
}

if (!function_exists('getSaleReturnInv')) {
   function getSaleReturnInv($id)
   {
      $invoice                    =   SaleReturn::where('id', $id)
         ->selectRaw('sale_return_invoices.*,
                                                        (SELECT customer_name FROM customers WHERE id = sale_return_invoices.customer_id) as customer_name')
         ->first();
      $invoice->status            =   'sale-return';
      $parts                      =    explode('-', $invoice->invoice_no);
      $invoice->first_part        =    $parts[0];
      $invoice->invoice_products  =    SaleReturnProduct::where('sale_return_invoice_id', $id)
         ->selectRaw('sale_return_products.*, (SELECT product_name FROM products WHERE id = sale_return_products.product_id) as product_name')
         ->get();
      return $invoice;
   }
}
if (!function_exists('getProductReplacementInv')) {
   function getProductReplacementInv($id)
   {
      $invoice                    =     ProductReplacementInvoice::where('id', $id)
         ->selectRaw('product_replacment_invoices.*,
                                                        (SELECT customer_name FROM customers WHERE id = product_replacment_invoices.customer_id) as customer_name')
         ->first();
      $invoice->status            =   'product-replacement';
      $parts                      =    explode('-', $invoice->invoice_no);
      $invoice->first_part        =    $parts[0];
      $invoice->invoice_products          =    ProductReplacement::where('product_replacement_invoice_id', $id)
         ->selectRaw('product_replacements.*, 
                                                            (SELECT product_name FROM products WHERE id = product_replacements.product_id) as product_name')

         ->get();
      return $invoice;
   }
}

if (!function_exists('getPurchaseInv')) {
   function getPurchaseInv($id)
   {


      $invoice                    =   PurchaseInvoice::where('id', $id)
         ->selectRaw('purchase_invoices.*,
                                                            (SELECT customer_name FROM customers WHERE id = purchase_invoices.customer_id) as customer_name')
         ->first();
      $invoice->status            =   'purchase';
      $parts                      =    explode('-', $invoice->invoice_no);
      $invoice->first_part        =    $parts[0];
      $invoice->invoice_products  =    ProductPurchase::where('purchase_invoice_id', $id)
         ->selectRaw('products_purchases.*, 
                                                        (SELECT product_name FROM products WHERE id = products_purchases.product_id) as product_name')
         ->get();
      return $invoice;
   }
}
if (!function_exists('getPurchaseReturnInv')) {
   function getPurchaseReturnInv($id)
   {
      $invoice                    =     ReturnInvoice::where('id', $id)->selectRaw('purchase_return_invoices.*,
                                                        (SELECT customer_name FROM customers WHERE id = purchase_return_invoices.customer_id) as customer_name')
         ->first();
      $invoice->status            =   'purchase-return';
      $parts                      =    explode('-', $invoice->invoice_no);
      $invoice->first_part        =    $parts[0];
      $invoice->invoice_products  =     ProductReturns::where('purchase_return_invoice_id', $id)
         ->selectRaw('products_returns.*, 
                                                    (SELECT product_name FROM products WHERE id = products_returns.product_id) as product_name')
         ->get();
      return $invoice;
   }
}
if (!function_exists('PurchaseReportRecords')) {
   function PurchaseReportRecords($request, $current_date)
   {
      $query            =  "";
      $where            =  " DATE(pp.created_at) = '$current_date'";
      if (isset($request->company_id)) {
         $query         = "$where AND pp.company_id = $request->company_id";
      } else if (isset($request->product_id)) {
         $query         = "$where AND pp.product_id = $request->product_id";
      } else if (isset($request->customer_id)) {
         $query         = "$where AND si.customer_id = $request->customer_id";
      } else if (isset($request->start_date) != '' && isset($request->end_date) != '') {
         $query         = "DATE(pp.created_at) BETWEEN '$request->start_date' AND '$request->end_date'";
      } else if (isset($request->bill_no)) {
         $query         =  "$where AND SUBSTRING_INDEX(si.invoice_no, '-', 1) = '$request->bill_no'";
      } else {
         $query         =  $where;
      }
      $query .= tenant_and('pp');
      $records          =  DB::select("
                                SELECT 
                                   DATE_FORMAT(pp.created_at,'%d-%m-%Y %h:%i %p') as created,
                                   pr.product_name,
                                   co.company_name,
                                   pi.invoice_no,
                                   pi.customer_id,
                                   IFNULL((SELECT customer_name FROM customers WHERE id = pi.customer_id),'NA') as customer_name,
                                   IFNULL(pi.invoice_discount,0) AS invoice_discount,
                                   pi.invoice_type AS invoice_type,
                                   IFNULL(pp.purchased_total_amount+IFNULL(product_discount,0),0) AS purchased_total_amount,
                                   IFNULL(pi.total_invoice_amount,0) AS total_invoice_amount,
                                   IFNULL(pi.service_charges,0) AS service_charges,
                                   IFNULL(pp.qty,0) AS qty,
                                   IFNULL(pp.product_discount,0) AS product_discount,
                                   pp.product_id,
                                   pp.company_id
                                FROM 
                                products_purchases as pp
                                LEFT JOIN purchase_invoices pi ON pi.id = pp.purchase_invoice_id 
                                LEFT JOIN products pr ON pr.id = pp.product_id 
                                LEFT JOIN companies co ON co.id = pp.company_id 
                                WHERE 
                                $query 
                                ORDER BY pi.invoice_no DESC
                          ");
      return $records;
   }
}
if (!function_exists('StockProfitReport')) {
   function StockProfitReport($request, $current_date)
   {
      $query = " 1=1 AND IFNULL(ps.batch_wise_balance, 0) > 0";
      if (isset($request->company_id)) {
         $query .= " AND ps.company_id = $request->company_id";
      }
      if (isset($request->product_id)) {
         $query .= " AND ps.product_id = $request->product_id";
      }
      $query .= tenant_and('ps');

      // Batch-wise stock profit: each open batch bucket with its own unit cost.
      $sales = DB::select("
                              SELECT
                                 DATE_FORMAT(ps.created_at,'%d-%m-%Y %h:%i %p') as created,
                                 ps.id,
                                 ps.company_id,
                                 ps.product_id,
                                 IFNULL(ps.company_name, (SELECT company_name FROM companies WHERE id = ps.company_id)) AS company_name,
                                 IFNULL(ps.product_name, (SELECT product_name FROM products WHERE id = ps.product_id)) AS product_name,
                                 IFNULL(ps.batch_wise_balance, 0) AS balance,
                                 IFNULL(ps.batch_wise_balance, 0) AS qty,
                                 IFNULL(NULLIF(ps.unit_cost_price, 0), IFNULL(ps.avg_cost_price_per_unit, 0)) AS purchase_price,
                                 IFNULL(ps.avg_cost_price_per_unit, 0) AS avg_cost_price_per_unit,
                                 IFNULL(ps.ttl_cost_price, 0) AS ttl_cost_price,
                                 IFNULL((SELECT sale_price FROM products WHERE id = ps.product_id), 0) AS sale_price,
                                 ps.expiry_date,
                                 DATE_FORMAT(ps.expiry_date, '%d %b %Y') AS expiry_label
                              FROM
                              stock_batches_items as ps
                              WHERE
                              $query
                              ORDER BY ps.company_id ASC, ps.product_id ASC, ps.expiry_date ASC, ps.id ASC
                        ");

      return $sales;
   }
}
if (!function_exists('ProfitReportRecords')) {
   function ProfitReportRecords($request, $current_date)
   {
      $query = " 1=1";
      if (isset($request->company_id)) {
         $query .= " AND ps.company_id = $request->company_id";
      }
      if (isset($request->product_id)) {
         $query .= " AND ps.product_id = $request->product_id";
      }
      if (isset($request->customer_id)) {
         $query .= " AND si.customer_id = $request->customer_id";
      }
      if (isset($request->start_date) != '' && isset($request->end_date) != '') {
         $query .= " AND DATE(ps.created_at) BETWEEN '$request->start_date' AND '$request->end_date'";
      } else {
         $query .=  " AND  DATE(ps.created_at) = '$current_date'";
      }
      if (isset($request->bill_no)) {
         $query       .=  " AND SUBSTRING_INDEX(si.invoice_no, '-', 1) = '$request->bill_no'";
      }
     
      $query .= tenant_and('ps');
      // IFNULL(si.invoice_discount/sum(ps.qty),0) AS divide_invoice_discount,
      $sales          =  DB::select("
                              SELECT
                                 DATE_FORMAT(ps.created_at,'%d-%m-%Y %h:%i %p') as created,
                                 pr.product_name,
                                 co.company_name,
                                 si.invoice_no,
                                 si.customer_id,
                                 IFNULL((SELECT customer_name FROM customers WHERE id = si.customer_id),'NA') as customer_name,
                              
                                 IFNULL(si.invoice_discount,0) AS invoice_discount,
                                 si.invoice_type AS invoice_type,
                                 IFNULL(ps.sale_total_amount+IFNULL(product_discount,0),0) AS sale_total_amount,
                                 IFNULL(si.total_invoice_amount,0) AS total_invoice_amount,
                                 IFNULL(si.service_charges,0) AS service_charges,
                                 IFNULL(ps.qty,0) AS qty,
                                 IFNULL(ps.sale_price - IFNULL(ps.product_discount,0),0) AS sale_price,
                                 ps.product_id,
                                 ps.company_id,
                                 ps.purchase_price as product_purchased_price,
                                 pr.old_purchase_price,
                                 pr.new_purchase_price,
                                 ps.product_discount as product_discount
                              FROM
                              products_sales as ps
                              LEFT JOIN sale_invoices si ON si.id = ps.sale_invoice_id
                              LEFT JOIN products pr ON pr.id = ps.product_id
                              LEFT JOIN companies co ON co.id = ps.company_id
                              WHERE
                              $query
                              ORDER BY si.invoice_no DESC
                        ");

      return $sales;
   }
}
if (!function_exists('ExpenseReportRecords')) {
   function ExpenseReportRecords($request, $current_date)
   {
      $query = " 1=1"; 
      if (isset($request->start_date) != '' && isset($request->end_date) != '') {
         $query .= " AND DATE(created_at) BETWEEN '$request->start_date' AND '$request->end_date'";
      } else {
         $query .=  " AND  DATE(created_at) = '$current_date'";
      }  
      $query      = CustomerLedger::selectRaw('*, DATE_FORMAT(created_at, "%h:%i %p") as formatted_created_at')->whereRaw("$query AND customer_id = 5")->get();
      return $query;
   }
}
if (!function_exists('PurchaseReportList')) {
   function PurchaseReportList($request, $current_date)
   {
      $query = " 1=1";
      if (isset($request->company_id)) {
         $query .= " AND ps.company_id = $request->company_id";
      }
      if (isset($request->product_id)) {
         $query .= " AND ps.product_id = $request->product_id";
      }
      if (isset($request->customer_id)) {
         $query .= " AND si.customer_id = $request->customer_id";
      }
      if (isset($request->start_date) != '' && isset($request->end_date) != '' && !$request->is_current_date) {
         $query .= " AND DATE(ps.created_at) BETWEEN '$request->start_date' AND '$request->end_date'";
      } else {
         $query .=  " AND  DATE(ps.created_at) = '$current_date'";
      }
      if (isset($request->bill_no)) {
         $query       .=  " AND SUBSTRING_INDEX(si.invoice_no, '-', 1) = '$request->bill_no'";
      }

      $query .= tenant_and('ps');
      $purchases          =  DB::select("
                              SELECT
                                 DATE_FORMAT(ps.created_at,'%d-%m-%Y %h:%i %p') as created,
                                 pr.product_name,
                                 co.company_name,
                                 si.invoice_no,
                                 si.customer_id,
                                 IFNULL((SELECT customer_name FROM customers WHERE id = si.customer_id),'NA') as customer_name,
                                 IFNULL(si.invoice_discount,0) AS invoice_discount,
                                 si.invoice_type AS invoice_type,
                                 IFNULL(ps.purchased_total_amount+IFNULL(product_discount,0),0) AS sale_total_amount,
                                 IFNULL(si.total_invoice_amount,0) AS total_invoice_amount,
                                 IFNULL(si.service_charges,0) AS service_charges,
                                 IFNULL(ps.qty,0) AS qty,
                                 IFNULL(ps.product_discount,0) AS product_discount,
                                 ps.product_id,
                                 ps.company_id,
                                 ps.purchase_price,
                                 pr.sale_price,
                                 si.product_net_total
                              FROM
                              products_purchases as ps
                              LEFT JOIN purchase_invoices si ON si.id = ps.purchase_invoice_id
                              LEFT JOIN products pr ON pr.id = ps.product_id
                              LEFT JOIN companies co ON co.id = ps.company_id
                              WHERE
                              $query 
                              ORDER BY si.invoice_no ASC
                        ");
                        // dd($purchases);
      $returns        =  DB::select("
                              SELECT
                                 DATE_FORMAT(ps.created_at,'%d-%m-%Y %h:%i %p') as created,
                                 pr.product_name,
                                 co.company_name,
                                 si.invoice_no,
                                 si.customer_id,
                                 IFNULL((SELECT customer_name FROM customers WHERE id = si.customer_id),'NA') as customer_name,
                                 IFNULL(si.invoice_discount,0) AS invoice_discount,
                                 si.invoice_type AS invoice_type, 
                                 IFNULL(si.total_invoice_amount,0) AS total_invoice_amount,
                                 IFNULL(si.service_charges,0) AS service_charges,
                                 IFNULL(ps.qty,0) AS qty,
                                 IFNULL(ps.product_discount,0) AS product_discount,
                                 ps.product_id,
                                 ps.company_id,
                                 pr.old_purchase_price,
                                 ps.purchase_price,
                                 pr.sale_price,
                                 si.product_net_total as sale_total_amount
                              FROM
                              products_returns as ps
                              LEFT JOIN purchase_return_invoices si ON si.id = ps.purchase_return_invoice_id
                              LEFT JOIN products pr ON pr.id = ps.product_id
                              LEFT JOIN companies co ON co.id = ps.company_id
                              WHERE
                              $query 
                              ORDER BY si.invoice_no ASC
                  ");
      $report = [];
      if ($request->report_type == 1) {
         $report['purchases'] = $purchases;
      } else if ($request->report_type == 2) {
         $report['purchase_returns'] = $returns;
      } else {
         $report['purchases'] = $purchases;
         $report['purchase_returns'] = $returns;
      }
      return $report;
   }
}
if (!function_exists('ProductReportList')) {
   function ProductReportList($request, $current_date)
   {
       $query = " 1=1 AND actual_qty > 0";
       if (!empty($request->company_id)) {
           $query .= " AND ps.company_id = " . (int) $request->company_id;
       }
       if (!empty($request->product_id)) {
           $query .= " AND ps.product_id = " . (int) $request->product_id;
       }
       if (!empty($request->start_date) && !empty($request->end_date) && empty($request->is_current_date)) {
           $start = addslashes($request->start_date);
           $end = addslashes($request->end_date);
           $query .= " AND DATE(ps.created_at) BETWEEN '$start' AND '$end'";
       } else {
           $query .= " AND DATE(ps.created_at) = '" . addslashes($current_date) . "'";
       }

       $query .= tenant_and('ps');
       $reports = DB::select("
                              SELECT
                                 ps.*,
                                 pr.product_name,
                                 co.company_name,
                                 CASE
                                    WHEN ps.vendor_id IS NOT NULL THEN (SELECT customer_name FROM customers WHERE id = ps.vendor_id)
                                    WHEN ps.customer_id IS NOT NULL THEN (SELECT customer_name FROM customers WHERE id = ps.customer_id)
                                    ELSE 'NA'
                                 END as customer_name,
                                 ps.id AS p_id,
                                 ps.actual_qty AS p_qty,
                                 ps.balance AS p_balance,
                                 ps.actual_status AS p_status
                              FROM
                                 vendor_stocks as ps
                              JOIN products pr ON pr.id = ps.product_id
                              JOIN companies co ON co.id = ps.company_id
                              WHERE 
                                 $query
                              ORDER BY p_id ASC
                        ");

       return $reports;
   }
   
}

if (!function_exists('GodownLedgerList')) {
   function GodownLedgerList($request, $current_date)
   {
       if (empty($request->product_id)) {
           return [];
       }

       $productId = (int) $request->product_id;
       $shopGodownId = (int) (\App\Models\Godown::where('type', 'shop')->orderBy('id')->value('id') ?: 0);
       $tenantPp = tenant_and('pp');
       $tenantPr = tenant_and('prtn');
       $tenantPs = tenant_and('ps');
       $tenantSr = tenant_and('sr');
       $tenantSt = tenant_and('st');

       $rows = DB::select("
          SELECT * FROM (
             SELECT
                pp.id AS p_id,
                pp.created_at AS transaction_date,
                pp.product_id,
                pp.company_id,
                COALESCE(pp.godown_id, pi.godown_id, {$shopGodownId}) AS godown_id,
                NULL AS counter_godown_id,
                pp.qty AS p_qty,
                1 AS p_status,
                CONVERT('Purchase Inv' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS trx_label,
                CONVERT(pi.invoice_no USING utf8mb4) COLLATE utf8mb4_unicode_ci AS invoice_no,
                pi.id AS invoice_id,
                CONVERT('purchase' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS trx_key,
                CONVERT(IFNULL(c.customer_name, 'NA') USING utf8mb4) COLLATE utf8mb4_unicode_ci AS customer_name
             FROM products_purchases pp
             JOIN purchase_invoices pi ON pi.id = pp.purchase_invoice_id
             LEFT JOIN customers c ON c.id = pi.customer_id
             WHERE pp.product_id = {$productId}
               AND pp.deleted_at IS NULL
               AND pi.deleted_at IS NULL
               {$tenantPp}

             UNION ALL

             SELECT
                prtn.id AS p_id,
                prtn.created_at AS transaction_date,
                prtn.product_id,
                prtn.company_id,
                COALESCE(prtn.godown_id, pri.godown_id, {$shopGodownId}) AS godown_id,
                NULL AS counter_godown_id,
                prtn.qty AS p_qty,
                2 AS p_status,
                CONVERT('Purchase Return' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS trx_label,
                CONVERT(pri.invoice_no USING utf8mb4) COLLATE utf8mb4_unicode_ci AS invoice_no,
                pri.id AS invoice_id,
                CONVERT('purchase_return' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS trx_key,
                CONVERT(IFNULL(c.customer_name, 'NA') USING utf8mb4) COLLATE utf8mb4_unicode_ci AS customer_name
             FROM products_returns prtn
             JOIN purchase_return_invoices pri ON pri.id = prtn.purchase_return_invoice_id
             LEFT JOIN customers c ON c.id = pri.customer_id
             WHERE prtn.product_id = {$productId}
               AND prtn.deleted_at IS NULL
               AND pri.deleted_at IS NULL
               {$tenantPr}

             UNION ALL

             SELECT
                ps.id AS p_id,
                ps.created_at AS transaction_date,
                ps.product_id,
                ps.company_id,
                COALESCE(ps.godown_id, {$shopGodownId}) AS godown_id,
                NULL AS counter_godown_id,
                ps.qty AS p_qty,
                2 AS p_status,
                CONVERT('Sale Inv' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS trx_label,
                CONVERT(ps.invoice_no USING utf8mb4) COLLATE utf8mb4_unicode_ci AS invoice_no,
                ps.sale_invoice_id AS invoice_id,
                CONVERT('sale' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS trx_key,
                CONVERT('Shop Sale' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS customer_name
             FROM products_sales ps
             WHERE ps.product_id = {$productId}
               AND ps.deleted_at IS NULL
               {$tenantPs}

             UNION ALL

             SELECT
                sr.id AS p_id,
                sr.created_at AS transaction_date,
                sr.product_id,
                sr.company_id,
                COALESCE(sr.godown_id, {$shopGodownId}) AS godown_id,
                NULL AS counter_godown_id,
                sr.qty AS p_qty,
                1 AS p_status,
                CONVERT('Sale Return' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS trx_label,
                CONVERT(sr.invoice_no USING utf8mb4) COLLATE utf8mb4_unicode_ci AS invoice_no,
                sr.sale_return_invoice_id AS invoice_id,
                CONVERT('sale_return' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS trx_key,
                CONVERT('Shop Sale Return' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS customer_name
             FROM sale_return_products sr
             WHERE sr.product_id = {$productId}
               AND sr.deleted_at IS NULL
               {$tenantSr}

             UNION ALL

             SELECT
                sti.id AS p_id,
                COALESCE(st.created_at, st.transfer_date) AS transaction_date,
                sti.product_id,
                pr.company_id,
                st.from_godown_id AS godown_id,
                st.to_godown_id AS counter_godown_id,
                sti.qty AS p_qty,
                2 AS p_status,
                CONVERT('Transfer Out' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS trx_label,
                CONVERT(CONCAT('TR-', st.id) USING utf8mb4) COLLATE utf8mb4_unicode_ci AS invoice_no,
                st.id AS invoice_id,
                CONVERT('transfer' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS trx_key,
                CONVERT(CONCAT('To ', IFNULL(tg.name, st.to_godown_id)) USING utf8mb4) COLLATE utf8mb4_unicode_ci AS customer_name
             FROM stock_transfer_items sti
             JOIN stock_transfers st ON st.id = sti.stock_transfer_id
             JOIN products pr ON pr.id = sti.product_id
             LEFT JOIN godowns tg ON tg.id = st.to_godown_id
             WHERE sti.product_id = {$productId}
               {$tenantSt}

             UNION ALL

             SELECT
                sti.id AS p_id,
                COALESCE(st.created_at, st.transfer_date) AS transaction_date,
                sti.product_id,
                pr.company_id,
                st.to_godown_id AS godown_id,
                st.from_godown_id AS counter_godown_id,
                sti.qty AS p_qty,
                1 AS p_status,
                CONVERT('Transfer In' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS trx_label,
                CONVERT(CONCAT('TR-', st.id) USING utf8mb4) COLLATE utf8mb4_unicode_ci AS invoice_no,
                st.id AS invoice_id,
                CONVERT('transfer' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS trx_key,
                CONVERT(CONCAT('From ', IFNULL(fg.name, st.from_godown_id)) USING utf8mb4) COLLATE utf8mb4_unicode_ci AS customer_name
             FROM stock_transfer_items sti
             JOIN stock_transfers st ON st.id = sti.stock_transfer_id
             JOIN products pr ON pr.id = sti.product_id
             LEFT JOIN godowns fg ON fg.id = st.from_godown_id
             WHERE sti.product_id = {$productId}
               {$tenantSt}
          ) movements
          ORDER BY transaction_date ASC, p_id ASC, p_status ASC
       ");

       $godownNames = DB::table('godowns')->pluck('name', 'id');
       $productName = DB::table('products')->where('id', $productId)->value('product_name');
       $balances = [];
       $out = [];

       $start = !empty($request->start_date) ? $request->start_date : null;
       $end = !empty($request->end_date) ? $request->end_date : null;
       $godownFilter = !empty($request->godown_id) ? (int) $request->godown_id : null;

       foreach ($rows as $row) {
           $gid = (int) $row->godown_id;
           if (!isset($balances[$gid])) {
               $balances[$gid] = 0;
           }
           $qty = (float) $row->p_qty;
           if ((int) $row->p_status === 1) {
               $balances[$gid] += $qty;
           } else {
               $balances[$gid] -= $qty;
           }

           $row->p_balance = round($balances[$gid], 2);
           $row->godown_name = $godownNames[$gid] ?? ('Godown '.$gid);
           $row->product_name = $productName;
           $row->counter_godown_name = $row->counter_godown_id
               ? ($godownNames[$row->counter_godown_id] ?? '')
               : '';

           $day = substr((string) $row->transaction_date, 0, 10);
           if ($start && $end && ($day < $start || $day > $end)) {
               continue;
           }
           if ($godownFilter && $gid !== $godownFilter) {
               continue;
           }
           $out[] = $row;
       }

       return $out;
   }
}
