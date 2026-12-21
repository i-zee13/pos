function loadGodownLedgerProducts() {
    var godownId = $('#godown_id').val() || '';
    $.post('/godown-ledger-products', {
        _token: $('meta[name="csrf_token"]').attr('content'),
        godown_id: godownId
    }, function (response) {
        var $product = $('.product_id');
        $product.empty().append('<option value="">Select Product</option>');
        (response.products || []).forEach(function (p) {
            $product.append('<option value="' + p.id + '">' + p.id + '-' + p.product_name + '</option>');
        });
        $product.val('').trigger('change');
    });
}

$(document).ready(function () {
    loadGodownLedgerProducts();
});

$(document).on('change', '#godown_id', function () {
    loadGodownLedgerProducts();
});

$('.search-btn').on('click', function () {
    var product_id = $('.product_id').val();
    if (!product_id) {
        $('#notifDiv').fadeIn().css('background', 'red').text('Please Select Product First');
        setTimeout(() => { $('#notifDiv').fadeOut(); }, 3000);
        return;
    }
    var start_date = $('.start_date').val();
    var end_date = $('.end_date').val();
    if ((start_date && !end_date) || (end_date && !start_date)) {
        $('#notifDiv').fadeIn().css('background', 'red').text('Start and End Date both required');
        setTimeout(() => { $('#notifDiv').fadeOut(); }, 3000);
        return;
    }

    var CurrentRef = $(this);
    CurrentRef.attr('disabled', 'disabled');
    $('#search-form').ajaxSubmit({
        type: 'POST',
        url: '/godown-ledger-list',
        data: {
            _token: $('meta[name="csrf_token"]').attr('content')
        },
        success: function (response) {
            CurrentRef.attr('disabled', false);
            var productName = $('.product_id option:selected').text();
            var godownName = $('.godown_id').val() ? $('.godown_id option:selected').text() : 'All Godowns';

            var currentStock = 0;
            $.ajax({
                url: '/godown-stock-summary',
                type: 'POST',
                async: false,
                data: {
                    _token: $('meta[name="csrf_token"]').attr('content'),
                    product_id: product_id,
                    godown_id: $('.godown_id').val() || ''
                },
                success: function (sum) {
                    currentStock = parseFloat(sum.stock) || 0;
                    $('.godown-bal-div').html('Stock: <strong>' + currentStock + '</strong> | ' + productName + ' | ' + godownName);
                }
            });

            $('.loader').show();
            $('.teacher_attendance_list').empty().append(`
                <table class="table table-hover dt-responsive nowrap TeacherAttendanceListTable" style="width:100%;">
                    <thead>
                        <tr>
                            <th>Ref #</th>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Godown</th>
                            <th>Detail</th>
                            <th>IN</th>
                            <th>OUT</th>
                            <th>Balance</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>`);

            if (!response.reports || response.reports.length === 0) {
                $('#notifDiv').fadeIn().css('background', 'green').text('No data available');
                setTimeout(() => { $('#notifDiv').fadeOut(); }, 3000);
            }

            let totalIn = 0;
            let totalOut = 0;
            let lastBalance = 0;
            (response.reports || []).forEach(function (element) {
                var qty = parseFloat(element.p_qty) || 0;
                var status = parseInt(element.p_status, 10);
                if (status === 1) totalIn += qty;
                if (status === 2) totalOut += qty;
                lastBalance = element.p_balance;
                var date = new Date(element.transaction_date);
                var hours = date.getHours();
                var minutes = date.getMinutes();
                var ampm = hours >= 12 ? 'PM' : 'AM';
                hours = hours % 12;
                hours = hours ? hours : 12;
                minutes = minutes < 10 ? '0' + minutes : minutes;
                var formattedDate = date.toDateString() + ' (' + hours + ':' + minutes + ' ' + ampm + ')';
                var inQty = status === 1 ? qty : '-';
                var outQty = status === 2 ? qty : '-';
                var color = status === 1 ? 'green' : 'red';
                $('.TeacherAttendanceListTable tbody').append(`
                    <tr>
                        <td>${element.invoice_no || ''}</td>
                        <td>${formattedDate}</td>
                        <td style="font-weight:bold">${element.trx_label || ''}</td>
                        <td>${element.godown_name || ''}</td>
                        <td>${element.customer_name || ''}</td>
                        <td style="color:${color};font-size:18px;">${inQty}</td>
                        <td style="color:${color};font-size:18px;">${outQty}</td>
                        <td style="font-size:18px;">${element.p_balance}
                            <i class="${status === 1 ? 'fa fa-arrow-up text-success' : 'fa fa-arrow-down text-danger'}"></i>
                        </td>
                    </tr>`);
            });

            $('.TeacherAttendanceListTable tbody').append(`
                <tr style="background:#00216d;color:white">
                    <td colspan="5" align="right">Grand Total :</td>
                    <td>${totalIn}</td>
                    <td>${totalOut}</td>
                    <td>${$('.godown_id').val() ? lastBalance : currentStock}</td>
                </tr>`);

            $('.TeacherAttendanceListTable').fadeIn();
            $('.loader').hide();
            if ($.fn.DataTable.isDataTable('.TeacherAttendanceListTable')) {
                $('.TeacherAttendanceListTable').DataTable().clear().destroy();
            }
            $('.TeacherAttendanceListTable').DataTable({
                bSort: false,
                bPaginate: false,
                scrollY: '400px',
                scrollCollapse: true,
                dom: 'Bfrtip',
                buttons: [{ extend: 'excelHtml5', text: 'Excel', title: 'Godown Ledger' }]
            });
        },
        error: function () {
            CurrentRef.attr('disabled', false);
            $('.loader').hide();
        }
    });
});

$('.reset-btn').on('click', function () {
    $('#search-form')[0].reset();
    $('.godown_id').val('').trigger('change');
    loadGodownLedgerProducts();
});
