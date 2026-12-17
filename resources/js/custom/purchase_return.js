import swal from 'sweetalert';

var segments = location.href.split('/');
var lastSegment = segments[segments.length - 1];

var result = 0;
var product_list = [];
var vendors = [];
var returns_product_array = [];
var deleteRef = '';
let previous_payable = 0;
let amount = 0;
let p_name = '';
let qty = '';
let product_id = '';
let purchased_price = '';
let customer_id = 0;
let sale_total_amount = 0;
let segment = '';
var deleteRef = '';
var expiry_date = '';
let retail_price = '';
var p_price = '';
let stock_in_hand = '';
let stock_products = [];
let customer_ledger = '';
let existing_product_ids = [];
let service_charges = 0;
let invoice_discount = 0;
let data_variable = '';
let grand_total = 0;
let selected_godown_id = 0;

$(document).ready(function () {

    if (segments[3] == 'purchase-return-edit') {
        toggleInvoiceBalanceLoader(true);
    } else {
        $('.parent-div').show();
        $('#tblLoader').hide();
    }
    $('#bar-code').focus();
    try {
        stock_products = JSON.parse($('#stock_products').val() || '[]') || [];
    } catch (e) {
        stock_products = [];
    }
    customer_ledger = JSON.parse($('#customer_ledger').val());
    vendors = JSON.parse($('#vendors').val());
    selected_godown_id = parseInt($('#current_godown_id').val() || $('#godown_id').val() || 0, 10) || 0;
    if (selected_godown_id) {
        loadGodownProducts(selected_godown_id);
    } else {
        getProducts();
    }
    $('.display').show();
    if (segments[3] == 'purchase-return-edit') {
        customer_id = $('#curren_customer_id').val();
        var invoice_id = $('#hidden_invoice_id').val();
        service_charges = $('#service_charges').val();
        invoice_discount = $('#invoice_discount').val();
        segment = segments[3];
        $.ajax({
            url: '/get-purchase-return-products/' + invoice_id,
            type: 'get',
            success: function (response) {
                response.products.forEach(function (product) {
                    console.log(product)
                    existing_product_ids.push(product.product_id);
                    p_name = product.product_name;
                    returns_product_array.push({
                        'product_id': `${product.product_id}`,
                        'prod_discount': `${product.product_discount}`,
                        'expiry_date': `${product.expiry_date}`,
                        'qty': `${product.qty}`,
                        'amount': `${product.product_return_total_amount}`,
                        'retail_price': `${product.sale_price}`,
                        'stock_in_hand': `${product.stock_in_hand}`,
                        'purchased_price': `${product.purchase_price}`,
                        'p_name': `${product.product_name}`,
                        'return_invoice_id': `${product.purchase_return_invoice_id}`,
                        'return_invoice_prod_id': `${product.id}`,
                    });
                })
                $('.display').show();
                $('.show_existing_div').show();
                var x = 0
                returns_product_array.forEach(function (product, key) {
                    x++;
                    tableHtml(product.product_id, product.p_name, product.expiry_date, product.retail_price, product.purchased_price, product.stock_in_hand, product.amount, product.qty, product.prod_discount, product.return_invoice_id, product.return_invoice_prod_id)
                })
                previous_payable = parseFloat($('.previous_payable').first().text()) || 0;
                grandSum(previous_payable, service_charges, invoice_discount);
            }
        })
    }
    getvendors();
    $('.add-more-btn').attr('href', '#');
    $('.new_form_field').addClass('required_client');
})
$('#add-product').on('click', function () {
    if (!$('#godown_id').val()) {
        $('#notifDiv').fadeIn().css('background', 'red').text('Please select Godown first');
        setTimeout(() => { $('#notifDiv').fadeOut(); }, 3000);
        return;
    }
    var is_in_array = returns_product_array.filter(x => x.product_id == data_variable);

    if (is_in_array.length > 0) {
        for (var x = 1; x <= qty; x++) {
            is_in_array[0].qty++;
        }
        $('.td-input-qty' + data_variable).val(is_in_array[0].qty).trigger('input');
        $('.tr-' + data_variable).css('background', '#00216d').addClass('text-white');
        var ss = data_variable
        setTimeout(function () {
            $('.tr-' + ss).css('background', '').removeClass('text-white');
        }, 1500);
    }

    // if (is_in_array.length > 0) {
    //     for (var x = 1; x <= qty; x++) {
    //         is_in_array[0].qty++;
    //     }
    //     $('.td-input-qty' + data_variable).val(is_in_array[0].qty).trigger('input');
    // }
    else {
        if ($('#qty').val() == '') {
            $(this).focus();
            $('#qty').css('border-color', 'red');
            $('#notifDiv').fadeIn();
            $('#notifDiv').css('background', 'red');
            $('#notifDiv').text('Please Add Qty for Product');
            setTimeout(() => {
                $('#notifDiv').fadeOut();
            }, 3000);
            return;
        } else {
            $('#qty').css('border-color', ''); // Reset the border color
        }
        var prod_discount = $('#discount').val();
        expiry_date = $('#expiry_date').val();
        returns_product_array.push({
            'return_invoice_id': '',
            'return_invoice_prod_id': '',
            'prod_discount': prod_discount ? prod_discount : 0,
            'product_id': `${product_id}`,
            'expiry_date': `${expiry_date}`,
            'qty': `${qty}`,
            'amount': `${amount-prod_discount}`,
            'retail_price': `${retail_price}`,
            'stock_in_hand': stock_in_hand,
            'purchased_price': purchased_price,

        });
        $('.amount_received').val($('.paid_amount').text());
        setTimeout(() => {
            $('.amount_received').trigger('input');
        }, 500);
        let rowCount = $('#designationsTable tbody tr').length + 1;
        tableHtml(product_id, p_name, expiry_date, retail_price, purchased_price, stock_in_hand, amount, qty, prod_discount)
        grandSum(previous_payable, service_charges);
        $('.show_existing_div').show()
        p_name = '';
    }
    $('.purchase_price').val('');
    $('#qty').val('');
    $('#amount').val('');
    $('#bar-code').val('');
    $('.products').val(0).trigger('change');
    $('#new_purchase_price').val('');
    $('#retail_price').val('');
    $('#discount').val('');
    $('#bar-code').focus();
    data_variable = '';

});

$('.close').on('click', function () {

    $('.new_form_field').removeClass('required_client');
    $('.add-more-btn').attr('href', '#collapseExample');
    $(".add-more-btn").addClass("add_more_client");
    $('#collapseExample').removeClass('show');
    $(".add-more-btn").removeClass("save_client");
    $('.add-more-btn').text('Add More');
    $('.new_form_field').val('');
    $('#new_marital_status').val(0).trigger('change');
    $('#new_employment_status').val(0).trigger('change');
    $('#new_residence_status').val(0).trigger('change');
})
$(document).on('click', '.remove_btn', function () {
    deleteRef = $(this);
    var product_id = $(this).attr('id');
    var q = $(this).attr('data-quantity');
    var return_invoice_id = $(this).attr('data-invoice-id');
    var product_invoice_id = $(this).attr('data-product-invoice');
    // Only hit backend for rows that already exist in DB (products_returns id).
    // Newly added products on edit have data-product-invoice="0" / empty — remove from JS array only.
    var isSavedDbRow = product_invoice_id && product_invoice_id !== '0' && product_invoice_id !== 'undefined';
    if (segments[3] == 'purchase-return-edit' && isSavedDbRow) {
        swal({
                title: "Are you sure?",
                icon: "warning",
                buttons: true,
                dangerMode: true,
            })
            .then((willDelete) => {
                if (willDelete) {
                    var thisRef = $(this);
                    deleteRef.attr('disabled', 'disabled');
                    deleteRef.text('Processing...');
                    $.ajax({
                        type: 'DELETE',
                        url: '/delete-product-from-purchase-return',
                        data: {
                            _token: $('meta[name="csrf_token"]').attr('content'),
                            product_id: product_id,
                            return_invoice_id: return_invoice_id,
                            product_invoice_id: product_invoice_id,

                            qty: q
                        },
                        success: function (response) {
                            if (response.status == 'success') {
                                $('#notifDiv').fadeIn();
                                $('#notifDiv').css('background', 'green');
                                $('#notifDiv').text('Successfully removed.');
                                setTimeout(() => {
                                    $('#notifDiv').fadeOut();
                                }, 3000);
                                $(".tr-" + product_id).remove();
                                returns_product_array = returns_product_array.filter(x => x.product_id != product_id);
                                grandSum(previous_payable, service_charges);
                                var filter_product = product_list.filter(x => x.id == product_id);
                                if (filter_product.length) {
                                    filter_product[0].stock_balance = response.updated_stock;
                                }
                            } else {
                                deleteRef.removeAttr('disabled');
                                deleteRef.text('Remove');
                                $('#notifDiv').fadeIn();
                                $('#notifDiv').css('background', 'red');
                                $('#notifDiv').text('Unable to delete at the moment');
                                setTimeout(() => {
                                    $('#notifDiv').fadeOut();
                                }, 3000);
                            }
                        }
                    });
                }
            });
    } else {

        $(".tr-" + product_id).remove();
        returns_product_array = returns_product_array.filter(x => x.product_id != product_id);
        $('.amount_received').val($('.paid_amount').text());
        setTimeout(() => {
            $('.amount_received').trigger('input');
        }, 500);
        grandSum(previous_payable, service_charges);
    }
})

function getStockRetail(p_id) {
    var filter_product = product_list.filter(x => x.id == p_id)

    $('.retail_price').text(filter_product[0].sale_price);

    $('#retail_price').val(filter_product[0].sale_price);

    $('.stock_balance').text(filter_product[0].stock_balance);
    if (filter_product[0].new_purchase_price > 0) {
        $('.pp').text(filter_product[0].new_purchase_price);
    } else {
        $('.pp').text(filter_product[0].old_purchase_price);
    }

}
$('.products').change(function () {
    var selected_product = $(this).val();
    data_variable = $(this).val();
    $('.purchase_price').val('');
    $('#product-name').val('');
    $('#qty').val('');
    $('.bar-code').val('');
    $('#amount').val('');
    if (selected_product > 0) {
        var filter_product = product_list.filter(x => x.id == selected_product);
        console.log(filter_product);
        var p_price = 0;
        if (filter_product[0].new_purchase_price > 0) {
            p_price = filter_product[0].new_purchase_price;
        } else {
            p_price = filter_product[0].old_purchase_price;
        }
        $('.retail_price').text(filter_product[0].sale_price);
        $('.pp').html(p_price);
        $('.purchase_price').val(p_price);
        $('#retail_price').val(p_price);
        $('.stock_balance').text(filter_product[0].stock_balance);
        p_name = filter_product[0].product_name;
        product_id = filter_product[0].id;
        stock_in_hand = parseFloat(filter_product[0].stock_balance) || 0;
        purchased_price = p_price;
        $('.expiry_date').val(filter_product[0].expiry_date)
        $('.bar-code').val(filter_product[0].barcode);
    }
});
$(document).on('focusout', '.bar-code', function () {
    data_variable = $(this).val();
    $('.purchase_price').val('');
    $('#product-name').val('');
    $('#qty').val('');
    $('#amount').val('');
    if (data_variable != '') {
        var filter_product = product_list.filter(x => {
            const barcodeArray = (x.barcode || '').toString().split(',');
            return barcodeArray.includes(data_variable) || x.id == data_variable;
        });
        if (filter_product.length > 0) {
            var p_price = 0;
            if (filter_product[0].new_purchase_price > 0) {
                p_price = filter_product[0].new_purchase_price;
            } else {
                p_price = filter_product[0].old_purchase_price;
            }
            $('#products').val(filter_product[0].id).trigger('change');
            $('.purchase_price').val(p_price);
            $('.pp').text(p_price);
            $('.stock_balance').text(filter_product[0].stock_balance);
            p_name = filter_product[0].product_name;
            product_id = filter_product[0].id;
        } else {
            $('#products').val('0').trigger('change');
            $('#retail_price').val('');
            $('.expiry_date ').val('');
            if (data_variable) {
                $('#notifDiv').fadeIn().css('background', 'red').text('Product Not Found');
                setTimeout(() => {
                    $('#notifDiv').fadeOut();
                }, 3000)
            }
        }
    }
    return 0;

});
$('#qty').on('input', function () {
    qty = parseFloat($(this).val()) || 0;
    var maxStock = parseFloat(stock_in_hand) || 0;
    if (qty > maxStock) {
        $(this).val('')
        $('#qty').css('border-color', 'red');
        $(this).focus();
        $('#notifDiv').fadeIn();
        $('#notifDiv').css('background', 'red');
        $('#notifDiv').text('Qty should be less than or equal to ' + maxStock);
        setTimeout(() => {
            $('#notifDiv').fadeOut();
        }, 3000);
        return;
    }
    productRetailAmount();

});
$("#save").on('click', function () {
    var current_action = $(this);
    saleSave(current_action, 'save');
    current_action.text('Save')
});
$("#print-invoice").on('click', function () {
    var current_action = $(this);
    saleSave(current_action, 'print');
    current_action.text('Print')
})

function saleSave(current_action, type) {
    let dirty = false;
    $('.required').each(function () {
        if (!$(this).val() || $(this).val() == 0) {
            dirty = true;
        }
    });
    if ($('#customer_id').val() == 0) {
        $('#notifDiv').fadeIn();
        $('#notifDiv').css('background', 'red');
        $('#notifDiv').text('Please select Customer first (*)');
        setTimeout(() => {
            $('#notifDiv').fadeOut();
        }, 3000);
        return;
    }
    if (!$('#godown_id').val()) {
        $('#notifDiv').fadeIn().css('background', 'red').text('Please select Godown first (*)');
        setTimeout(() => { $('#notifDiv').fadeOut(); }, 3000);
        return;
    }
    if (dirty) {
        $('#notifDiv').fadeIn();
        $('#notifDiv').css('background', 'red');
        $('#notifDiv').text('Please provide all the required information (*)');
        setTimeout(() => {
            $('#notifDiv').fadeOut();
        }, 3000);
        return;
    }
    if (returns_product_array.length == 0) {
        $('#notifDiv').fadeIn();
        $('#notifDiv').css('background', 'red');
        $('#notifDiv').text('Please add at least one Product.');
        setTimeout(() => {
            $('#notifDiv').fadeOut();
        }, 3000)
        return;
    }
    let hasEmptyQty = false;

    returns_product_array.forEach(data => {
        const qtyInput = $(`.td-input-qty${data.product_id}`);
        if (qtyInput.val().trim() === '' || qtyInput.val().trim() === '0') {
            qtyInput.css('border-color', 'red');
            qtyInput.focus();
            $('#notifDiv').fadeIn();
            $('#notifDiv').css('background', 'red');
            $('#notifDiv').text('Qty Should not be Empty or Zero');
            setTimeout(() => {
                $('#notifDiv').fadeOut();
            }, 3000)
            hasEmptyQty = true;
            return false;
        }
    });
    if (hasEmptyQty) {
        return;
    }
    if ($('.amount_pay_input').val() == '') {
        $('.amount_pay_input').focus();
        $('.amount_pay_input').css('border-color', 'red');
        $('#notifDiv').fadeIn();
        $('#notifDiv').css('background', 'red');
        $('#notifDiv').text('Amount Pay is required.');
        setTimeout(() => {
            $('#notifDiv').fadeOut();
        }, 3000)
        return;
    }

    if (returns_product_array.length < 1) {
        $('#notifDiv').fadeIn();
        $('#notifDiv').css('background', 'red');
        $('#notifDiv').text('Please Add Minimum 01 Product');
        setTimeout(() => {
            $('#notifDiv').fadeOut();
        }, 3000);
        return;
    }
    if ($('#invoice_type').val() == '1' && ($('.amount_received').val() == '' || parseInt($('.amount_received').val()) < parseInt($('.amount_pay_input').val()))) {
        $('.amount_received').focus();
        $('#notifDiv').fadeIn();
        $('#notifDiv').css('background', 'red');
        $('#notifDiv').text('Received amount can not less then total invoice amount');
        setTimeout(() => {
            $('#notifDiv').fadeOut();
        }, 3000);
        return;
    }
    current_action.text('Processing...')
    current_action.attr('disabled', 'disabled');
    $('.btn-cancel').attr('disabled', 'disabled');
    // $('#print-invoice').attr('disabled', 'disabled');
    $('#save').attr('disabled', 'disabled');

    $('#form').ajaxSubmit({
        url: '/add-purchase-return-invoice',
        type: 'post',
        data: {
            'cash_return': result,
            'service_charges': $('.service_charges_input').val(),
            'grand_total': grand_total,
            'sale_total_amount': sale_total_amount,
            'status': 1, //status
            'returns_product_array': returns_product_array,
            'existing_product_ids': existing_product_ids
        },
        success: function (response) {
            if ("success") {
                grand_total = 0;
                $('#notifDiv').fadeIn();
                $('#notifDiv').css('background', 'green');
                $('#notifDiv').text('Added successfully');
                var received_amount = $('.amount_received').val().trim() > 0 ? $('.amount_received').val().trim() : 0;
                if (type == 'print') {
                    var printWindow = window.open("/print-purchase-return-invoice/" + response.invoice_id + '/' + response.customer_id + '/' + received_amount);
                    printWindow.onload = function () {
                        printWindow.print();
                    };

                }
                setTimeout(() => {
                    $('#notifDiv').fadeOut();
                    window.location = "/add-return";
                }, 1500);
            } else {
                current_action.removeAttr('disabled');
                $('.btn-cancel').removeAttr('disabled');
                $('#print-invoice').removeAttr('disabled');
            }
        },
        error: function (e) {
            $('#notifDiv').fadeIn();
            $('#notifDiv').css('background', 'red');
            $('#notifDiv').text('Failed to save at the moment');
            setTimeout(() => {
                $('#notifDiv').fadeOut();
            }, 3000);

            current_action.removeAttr('disabled');;
            $('.btn-cancel').removeAttr('disabled');
            $('#save').attr('disabled', 'disabled');
            current_action.text('Save')
        }
    })
}

$(document).on('input', '.qty-input', function () {

    var update_qty = $(this).val();
    var current_product_id = $(this).attr('data-id');
    var current_product_qty = '';
    var product_amount = $(this).attr('data-value')
    var current_product_price = 0;
    $('.amount_received').val($('.paid_amount').text());
    setTimeout(() => {
        $('.amount_received').trigger('input');
    }, 500);

    var new_amount_of_purchase_product = 0;
    if (update_qty < 0) {
        $(this).val('')
        $(this).css('border-color', 'red');
        $(this).focus();
        $('#notifDiv').fadeIn();
        $('#notifDiv').css('background', 'red');
        $('#notifDiv').text('Qty should be greater then 0.');
        setTimeout(() => {
            $('#notifDiv').fadeOut();
        }, 3000);
        return;
    }
    $(`.purchase-product-amount${current_product_id}`).empty();
    returns_product_array.filter(function (data) {
        if (data.product_id == current_product_id) {
            p_price = data.retail_price
            data.qty = update_qty;
            current_product_qty = parseFloat(data.stock_in_hand) || 0;
            current_product_price = p_price;
            if ((parseFloat(update_qty) || 0) > current_product_qty) {
                // update_qty      = update_qty.replace(update_qty, current_product_qty)
                $(`.td-input-qty${current_product_id}`).val(current_product_qty).css('border-color', 'red').focus();
                $('#notifDiv').fadeIn().css('background', 'red').text('Qty should be less than or equal to ' + current_product_qty);
                setTimeout(() => {
                    $('#notifDiv').fadeOut();
                }, 3000);
                $('.grand-total').text('0');
                grand_total = 0;
                return;
            } else {
                $(`.td-input-qty${current_product_id}`).css('border-color', '#dddddd');
                new_amount_of_purchase_product = update_qty * current_product_price;
                data.amount = new_amount_of_purchase_product - data.prod_discount;
                var invoice_type = $('#invoice_type').val();
                $(`.purchase-product-amount${current_product_id}`).text(Number(data.amount).toFixed(2))
                getStockRetail(data.product_id)
                grandSum(previous_payable, service_charges, invoice_discount);
            }
        }
    })

})
$(document).on('input', '.price-input', function () {
    $('.amount_received').val($('.paid_amount').text());
    setTimeout(() => {
        $('.amount_received').trigger('input');
    }, 500);
    var retail_price = $(this).val();
    var current_product_id = $(this).attr('data-id');
    var current_product_qty = $(`.tr-${current_product_id}`).find('.qty-input').val();
    var new_amount_of_sale_product = 0;
    $(`.purchase-product-amount${current_product_id}`).empty();
    returns_product_array.filter(function (data) {
        if (data.product_id == current_product_id) {
            data.qty = current_product_qty
            new_amount_of_sale_product = current_product_qty * retail_price;
            data.amount = new_amount_of_sale_product - data.prod_discount;
            data.retail_price = retail_price;
            getStockRetail(data.product_id);
            $(`.purchase-product-amount${current_product_id}`).text(Number(data.amount).toFixed(2))
            grandSum(previous_payable, service_charges);
        }
    })

})
$(document).on('input', '.discount-input', function () {
    var p_discount = $(this).val();
    var current_product_id = $(this).attr('data-id');
    var current_product_qty = $(`.tr-${current_product_id}`).find('.qty-input').val();
    var current_product_qty = $(`.tr-${current_product_id}`).find('.qty-input').val();
    var new_amount_of_sale_product = 0;
    $('.amount_received').val($('.paid_amount').text());
    setTimeout(() => {
        $('.amount_received').trigger('input');
    }, 500);
    $(`.purchase-product-amount${current_product_id}`).empty();
    returns_product_array.filter(function (data) {
        if (data.product_id == current_product_id) {
            data.prod_discount = p_discount;
            data.qty = current_product_qty
            new_amount_of_sale_product = (current_product_qty * data.retail_price) - p_discount;
            data.amount = new_amount_of_sale_product;
            $(`.purchase-product-amount${current_product_id}`).text(Number(data.amount).toFixed(2))
            grandSum(previous_payable, service_charges);
        }
    })
})

function getProducts() {
    $("#products").empty();
    $("#products").append(`<option value="0">Select Product</option>`)
    product_list = [];
    (stock_products || []).forEach(data => {
        // Purchase return: only products with stock in the selected godown.
        if ((parseFloat(data.stock_balance) || 0) <= 0) {
            return;
        }
        $("#products").append(`<option value="${data.id}" data-name="${data.product_name}" data-qty="${data.stock_balance}">${data.id}-${data.product_name}</option>`)
        product_list.push(data);
    });
    if ($('#products').hasClass('select2-hidden-accessible')) {
        $('#products').trigger('change.select2');
    }
}

function loadGodownProducts(godownId) {
    selected_godown_id = parseInt(godownId, 10) || 0;
    if (!selected_godown_id) {
        stock_products = [];
        getProducts();
        return;
    }
    $.ajax({
        url: '/purchase-return-godown-products/' + selected_godown_id,
        type: 'get',
        dataType: 'json',
        success: function (response) {
            stock_products = response.products || [];
            getProducts();
        },
        error: function () {
            stock_products = [];
            getProducts();
            $('#notifDiv').fadeIn().css('background', 'red').text('Could not load godown stock');
            setTimeout(() => { $('#notifDiv').fadeOut(); }, 3000);
        }
    });
}

$(document).on('change', '#godown_id', function () {
    var nextGodown = parseInt($(this).val(), 10) || 0;
    if (returns_product_array.length > 0 && nextGodown !== selected_godown_id) {
        if (!confirm('Changing godown will clear added products. Continue?')) {
            $(this).val(selected_godown_id || '');
            return;
        }
        returns_product_array = [];
        existing_product_ids = [];
        $('#designationsTable tbody').empty();
        grandSum(previous_payable, service_charges);
    }
    loadGodownProducts(nextGodown);
});

function getvendors() {

    $("#customer_id").empty();
    $("#customer_id").append("<option value=\"0\">Select Vendor</option>");
    vendors.forEach(function (data) {
        $("#customer_id").append(`<option value="${data.id}" data-name="${data.customer_name}" ${data.id == customer_id ? 'selected' : ''}>${data.id}-${data.customer_name}</option>`)
    });
    // Trigger once after options are built — not inside the loop (was firing N balance AJAX calls).
    if (customer_id && customer_id != 0) {
        $("#customer_id").val(customer_id).trigger('change');
    }
}
$('#customer_id').change(function () {
    var total_paid_for_net_sale = 0;
    if ($(this).val() == ((window.SYS_CUSTOMERS && window.SYS_CUSTOMERS.NET_PURCHASE) || 7)) {
        returns_product_array.forEach(function (data, key) {
            total_paid_for_net_sale += parseFloat(data.amount)
        });
        $('#invoice_type').val('1').trigger('change');
        $('.cash_return_tr').show();
        $('.previous_payable_tr').hide();
    } else {
        $('#invoice_type').val('2').trigger('change');
        $('.previous_payable_tr').show();
        $('.cash_return_tr').hide();
    }
    $('.amount_pay_input').val((parseFloat(total_paid_for_net_sale) || 0).toFixed(2));
    // $('.current_balance').text('0').trigger('change');
    var selected_index = $(this).val();
    if (selected_index > 0) {
        $.ajax({
            url: '/get-vendor-balance-for-purchase-return/' + selected_index,
            type: 'get',
            data: {
                segment: segment,
                lastSegment: lastSegment
            },
            beforeSend: function () {
                toggleInvoiceBalanceLoader(true);
            },
            success: function (response) {
                previous_payable = parseFloat(response.customer_balance) || 0;
                $('#previous_receivable').val(previous_payable.toFixed(2));
                var previous_payable_text = previous_payable >= 0
                    ? addCommas(previous_payable.toFixed(2)) + " CR"
                    : addCommas(previous_payable.toFixed(2)) + " DR";
                $('.previous_payable_heading').empty();
                $('.previous_payable_heading').text(previous_payable >= 0 ? 'Previous Payable' : 'Previous Receivable');
                $('.previous_payable').text(previous_payable_text);
                $('.previous_payable').val(previous_payable.toFixed(2));
                grandSum(previous_payable, service_charges, invoice_discount)
                if (segments[3] == "purchase-edit") {
                    $('.paid_amount').text(customer_ledger['cr']);
                }
                $('.display').css('display', '');
            },
            complete: function () {
                toggleInvoiceBalanceLoader(false);
            }
        })
        var customer = vendors.filter(x => x.id == selected_index);

    } else {
        toggleInvoiceBalanceLoader(false);
    }
})

function grandSum(previous_payable = 0, service_charges = 0, discount = 0) {
    var sum = 0;
    var grandQty = 0;
    var productTotal = 0;
    returns_product_array.forEach(function (data, key) {
        productTotal++;
        sum += parseFloat(data.amount) || 0;
        grandQty += parseFloat(data.qty) || 0;
    });
     $('.product_net_total').val(sum.toFixed(2));
     $('#total_qtys').html(grandQty.toFixed(2));
     $('#total_items').html(productTotal);

    sum -= parseFloat(previous_payable) || 0;
    sum += parseFloat(service_charges ? service_charges : 0);
    sale_total_amount = sum - (parseFloat(invoice_discount) || 0);
    setTimeout(() => {
        var received = parseFloat($('.amount_received').val()) || 0;
        grand_total = sale_total_amount;
        $('.grand-total').text(addCommas((sale_total_amount - received).toFixed(2)));
        $('.amount_pay_input').val(sale_total_amount.toFixed(2));
    }, 500);
    if (parseFloat($('.amount_pay_input').val()) < 0) {
        $('.th-hide').hide();
        $('.cash-return').text('Cash Received');
    } else {
        $('.th-hide').show();
        $('.cash-return').text('Cash Received');
    }
}
$('body').on('click', '.ProductTable tr', function () {
    if ($(this).attr('data-prod_id')) {
        getStockRetail($(this).attr('data-prod_id'))
    }
});

function productRetailAmount() {
    retail_price = $('#retail_price').val();
    amount = qty * retail_price;
    // console.log(retail_price,qty)
    $('#amount').val(amount);
}
$(document).on('input', '.amount_received', function () {
    var amount_to_recive = 0
    if ($(this).val()) {
        result = (parseFloat($(this).val()) || 0) - (parseFloat($('.amount_pay_input').val()) || 0);
        $('.cash_return').text(addCommas(result.toFixed(2)));
        amount_to_recive = parseFloat($(this).val()) || 0;
    }
    $('.grand-total').text(addCommas((sale_total_amount - amount_to_recive).toFixed(2)));
})
$('.service_charges_input').on('input', function () {
    service_charges = $(this).val();
    grandSum(previous_payable, $(this).val());
})
$('#invoice_discount').on('input', function () {
    var service = 0;
    invoice_discount = $(this).val();
    $('.amount_received').val($('.paid_amount').text());
    setTimeout(() => {
        $('.amount_received').trigger('input');
    }, 500);
    grandSum(previous_payable, service_charges, $(this).val());
})

function tableHtml(product_id, p_name, expiry_date, retail_price, purchased_price, stock_in_hand, amount, qty, prod_discount, invoice_id = 0, return_prod_id = 0) {
    $('#designationsTable tbody').append(`
    <tr class='tr-${product_id}' data-prod_id ="${product_id}">
        <td>${product_id}</td>
        <td>${p_name}</td>
        <td style="width:80px;"><input type="date" value="${expiry_date}" class="inputSale expiry_input"  data-id="${product_id}" style="font-size: 13px;width:100%;" min="0" ></td>
        <td style="width:80px;"><input type="number" value="${qty}"  data-retail="${retail_price}" data-purchase="${purchased_price}" data-stock="${stock_in_hand}"  class="inputSale qty-input add-stock-input td-input-qty${product_id}"   data-id="${product_id}" data-value="${amount}" data-quantity="${qty}"  style="font-size: 13px;width:100%" min="0"></td>
        <td style="width:80px;"> <input type="number" value="${retail_price}" data-retail="${retail_price}" data-purchase="${purchased_price}" data-stock="${stock_in_hand}" class="inputSale price-input add-stock-input td-${product_id}"  data-id="${product_id}" data-value="${amount}" data-quantity="${qty}"  style="font-size: 13px;width:100%" min="0"></td>
        <td style="width:70px;"><input type="number" value="${prod_discount}"  class="inputSale discount-input add-stock-input td-${prod_discount}"  data-id="${product_id}" data-value="${amount}" data-quantity="${qty}"    style="font-size: 13px;width:100%" min="0"></td>
        <td class='purchase-product-amount${product_id} add- S-input' style="width:80px;" >${(Number(amount) - Number(prod_discount || 0)).toFixed(2)}</td>
        <td style="width:80px;"><button type="button" id="${product_id}" class="btn smBTN red-bg remove_btn W-100"   data-quantity="${qty}" data-invoice-id="${invoice_id}" data-product-invoice="${return_prod_id}">Remove</button></td>
        </tr>`);
}
