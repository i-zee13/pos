<div class="card mb-30" id="zero-stock-restock">
    <div class="header">
        <h2>Zero / Minus <span> Stock Fix</span></h2>
    </div>
    <div class="body PT-15">
        <p class="mb-15 text-muted" style="font-size:14px;">
            Sale create par zero/minus stock products nahi dikhte.
            Yahan qty enter karein — default sirf is tenant ke zero/minus products par apply hogi.
            Checkbox on ho to isi tenant ki poori inventory par apply hogi. Doosre tenants affect nahi hote.
        </p>
        <div class="row align-items-end">
            <div class="col-md-3 mb-15">
                <label class="control-label mb-10">Add Qty *</label>
                <input type="number" min="0.000001" step="any" id="bulk-stock-qty" class="form-control" placeholder="e.g. 10">
            </div>
            <div class="col-md-5 mb-15">
                <div class="form-check" style="padding-top:28px;">
                    <input class="form-check-input" type="checkbox" id="bulk-stock-apply-all">
                    <label class="form-check-label" for="bulk-stock-apply-all">
                        Tamam products par apply (poori inventory — is tenant only)
                    </label>
                </div>
            </div>
            <div class="col-md-4 mb-15">
                <button type="button" class="btn btn-primary" id="btn-bulk-add-stock">Apply Stock Qty</button>
            </div>
        </div>
        <p class="mb-0 text-muted" style="font-size:12px;">
            Tenant: <code>{{ current_tenant_id() ?? '—' }}</code>
        </p>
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

    $('#btn-bulk-add-stock').on('click', function () {
        var qty = parseFloat($('#bulk-stock-qty').val());
        var applyAll = $('#bulk-stock-apply-all').is(':checked');
        var $btn = $(this);

        if (!qty || qty <= 0) {
            notify('Valid qty enter karein', false);
            return;
        }

        var confirmMsg = applyAll
            ? 'Qty ' + qty + ' is tenant ki TAMAM products par add hogi. Continue?'
            : 'Qty ' + qty + ' sirf zero/minus stock products par add hogi. Continue?';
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
                    $('#bulk-stock-apply-all').prop('checked', false);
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
