<div class="card mb-30" id="zero-stock-restock">
    <div class="header">
        <h2>Zero / Minus <span> Stock Fix</span></h2>
    </div>
    <div class="body PT-15">
        <p class="mb-15 text-muted" style="font-size:14px;">
            Sale create par sirf positive stock wale products dikhte hain.
            Yahan zero ya minus stock products ki list hai — qty add karke stock theek karein.
        </p>
        <div class="row mb-15">
            <div class="col-md-6">
                <input type="text" id="zero-stock-search" class="form-control" placeholder="Search product name / id...">
            </div>
            <div class="col-md-6 text-md-end">
                <button type="button" class="btn btn-secondary" id="btn-refresh-zero-stock">Refresh</button>
            </div>
        </div>
        <div class="table-responsive" style="max-height:420px; overflow:auto;">
            <table class="table tablelist mb-0" id="zero-stock-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Product</th>
                        <th>Company</th>
                        <th>Current Stock</th>
                        <th style="min-width:120px;">Add Qty</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="zero-stock-tbody">
                    <tr><td colspan="6" class="text-muted">Loading...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('js')
<script>
$(document).ready(function () {
    if (!$('#zero-stock-restock').length || $('#zero-stock-restock').data('bound')) {
        return;
    }
    $('#zero-stock-restock').data('bound', true);

    var searchTimer = null;

    function notify(msg, ok) {
        $('#notifDiv').fadeIn().css('background', ok ? 'green' : 'red').text(msg);
        setTimeout(function () { $('#notifDiv').fadeOut(); }, 3500);
    }

    function loadZeroStock(q) {
        $('#zero-stock-tbody').html('<tr><td colspan="6" class="text-muted">Loading...</td></tr>');
        $.ajax({
            url: '{{ route("admin.organization.zero-stock") }}',
            type: 'GET',
            data: { q: q || '' },
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            success: function (res) {
                if (!res || res.status !== 'success') {
                    $('#zero-stock-tbody').html('<tr><td colspan="6" class="text-danger">Failed to load</td></tr>');
                    return;
                }
                var rows = res.products || [];
                if (!rows.length) {
                    $('#zero-stock-tbody').html('<tr><td colspan="6" class="text-success">Koi zero/minus stock product nahi.</td></tr>');
                    return;
                }
                var html = '';
                rows.forEach(function (p) {
                    var bal = (p.stock_balance == null) ? 0 : p.stock_balance;
                    html += '<tr data-id="' + p.id + '">'
                        + '<td>' + p.id + '</td>'
                        + '<td>' + (p.product_name || '') + '</td>'
                        + '<td>' + (p.company_name || '') + '</td>'
                        + '<td><strong style="color:' + (bal < 0 ? '#c0392b' : '#7f8c8d') + '">' + bal + '</strong></td>'
                        + '<td><input type="number" min="0.000001" step="any" class="form-control zero-stock-qty" placeholder="Qty" style="max-width:110px;"></td>'
                        + '<td><button type="button" class="btn btn-primary btn-sm btn-add-zero-stock">Add Stock</button></td>'
                        + '</tr>';
                });
                $('#zero-stock-tbody').html(html);
            },
            error: function () {
                $('#zero-stock-tbody').html('<tr><td colspan="6" class="text-danger">Request failed</td></tr>');
            }
        });
    }

    $('#btn-refresh-zero-stock').on('click', function () {
        loadZeroStock($('#zero-stock-search').val());
    });

    $('#zero-stock-search').on('keyup', function () {
        clearTimeout(searchTimer);
        var val = $(this).val();
        searchTimer = setTimeout(function () {
            loadZeroStock(val);
        }, 350);
    });

    $(document).on('click', '.btn-add-zero-stock', function () {
        var $tr = $(this).closest('tr');
        var productId = $tr.data('id');
        var qty = parseFloat($tr.find('.zero-stock-qty').val());
        var $btn = $(this);

        if (!qty || qty <= 0) {
            notify('Valid qty enter karein', false);
            return;
        }

        $btn.prop('disabled', true).text('Saving...');
        $.ajax({
            url: '{{ route("admin.organization.add-zero-stock") }}',
            type: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                product_id: productId,
                qty: qty
            },
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            success: function (res) {
                if (res.status === 'success') {
                    notify(res.msg || 'Stock added', true);
                    var bal = parseFloat(res.stock_balance);
                    if (bal > 0) {
                        $tr.fadeOut(200, function () {
                            $(this).remove();
                            if (!$('#zero-stock-tbody tr').length) {
                                $('#zero-stock-tbody').html('<tr><td colspan="6" class="text-success">Koi zero/minus stock product nahi.</td></tr>');
                            }
                        });
                    } else {
                        $tr.find('td').eq(3).html('<strong style="color:' + (bal < 0 ? '#c0392b' : '#7f8c8d') + '">' + bal + '</strong>');
                        $tr.find('.zero-stock-qty').val('');
                        $btn.prop('disabled', false).text('Add Stock');
                    }
                } else {
                    notify(res.msg || 'Failed', false);
                    $btn.prop('disabled', false).text('Add Stock');
                }
            },
            error: function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : 'Request failed';
                notify(msg, false);
                $btn.prop('disabled', false).text('Add Stock');
            }
        });
    });

    loadZeroStock('');
});
</script>
@endpush
