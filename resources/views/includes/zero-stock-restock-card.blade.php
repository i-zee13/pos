<div class="card mb-30" id="zero-stock-restock">
    <div class="header">
        <h2>Zero / Minus <span> Stock Fix</span></h2>
    </div>
    <div class="body PT-15">
        <div class="row align-items-end">
            <div class="col-md-3 mb-15">
                <label class="control-label mb-10">Add Qty *</label>
                <input type="number" min="0.000001" step="any" id="bulk-stock-qty" class="form-control" placeholder="e.g. 10">
            </div>
            <div class="col-md-5 mb-15">
                <button type="button" class="btn btn-cancel" id="btn-apply-all-products" data-selected="0" style="margin-top:28px;">
                    For all Products
                </button>
            </div>
            <div class="col-md-4 mb-15">
                <button type="button" class="btn btn-primary" id="btn-bulk-add-stock">Apply Stock Qty</button>
            </div>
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

    function notify(msg, ok) {
        $('#notifDiv').fadeIn().css('background', ok ? 'green' : 'red').text(msg);
        setTimeout(function () { $('#notifDiv').fadeOut(); }, 4500);
    }

    function setApplyAllSelected(on) {
        var $t = $('#btn-apply-all-products');
        $t.attr('data-selected', on ? '1' : '0');
        if (on) {
            $t.removeClass('btn-cancel').addClass('btn-primary');
        } else {
            $t.removeClass('btn-primary').addClass('btn-cancel');
        }
    }

    $('#btn-apply-all-products').on('click', function () {
        setApplyAllSelected($(this).attr('data-selected') !== '1');
    });

    $('#btn-bulk-add-stock').on('click', function () {
        var qty = parseFloat($('#bulk-stock-qty').val());
        var applyAll = $('#btn-apply-all-products').attr('data-selected') === '1';
        var $btn = $(this);

        if (!qty || qty <= 0) {
            notify('Please enter a valid quantity', false);
            return;
        }

        var confirmMsg = applyAll
            ? 'Add qty ' + qty + ' to ALL products for this tenant?'
            : 'Add qty ' + qty + ' to zero/minus stock products only?';
        if (!window.confirm(confirmMsg)) {
            return;
        }

        $btn.prop('disabled', true).text('Applying...');
        $.ajax({
            url: '{{ route("admin.organization.add-zero-stock") }}',
            type: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                qty: qty,
                apply_all: applyAll ? 1 : 0
            },
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            success: function (res) {
                notify((res && res.msg) ? res.msg : 'Done', res && res.status === 'success');
                if (res && res.status === 'success') {
                    $('#bulk-stock-qty').val('');
                    setApplyAllSelected(false);
                }
                $btn.prop('disabled', false).text('Apply Stock Qty');
            },
            error: function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : 'Request failed';
                notify(msg, false);
                $btn.prop('disabled', false).text('Apply Stock Qty');
            }
        });
    });
});
</script>
@endpush
