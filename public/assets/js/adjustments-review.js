(function ($) {
    'use strict';

    const config = window.adjustmentReview || {};
    let table = null;
    let pollTimer = null;

    function csrfHeaders() {
        return { 'X-CSRF-TOKEN': config.csrfToken, 'Accept': 'application/json' };
    }

    function setBusy(busy) {
        $('#btn-apply, #btn-export-excel, #btn-export-pdf').prop('disabled', busy);
    }

    function handleError(xhr) {
        if (xhr.status === 422 && xhr.responseJSON?.errors) {
            const msg = Object.values(xhr.responseJSON.errors).flat().join('\n');
            Swal.fire({ icon: 'error', title: 'Validation', text: msg });
            return;
        }
        Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Request failed.' });
    }

    function initTable() {
        table = $('#adjustments-table').DataTable({
            processing: true,
            serverSide: true,
            scrollX: true,
            fixedColumns: { left: 2 },
            ajax: {
                url: config.urls.rows,
                data: function (d) { d.filter = $('#row-filter').val(); },
                error: handleError,
            },
            order: [[0, 'asc']],
            pageLength: 25,
            columns: [
                { data: 'tracking_number' },
                { data: 'merchant_name' },
                { data: 'original_amount' },
                { data: 'billed_amount' },
                { data: 'adjustment_delta' },
                { data: 'markup_amount', render: function (d, t, row) { return row.markup_percentage + ' / $' + d; } },
                { data: 'final_charge' },
                { data: 'status', render: function (d) { return '<span class="badge badge-' + d + '">' + d + '</span>'; } },
                {
                    data: null,
                    orderable: false,
                    render: function (d, t, row) {
                        const disabled = config.initialStatus === 'applied' ? 'disabled' : '';
                        return '<button type="button" class="btn btn-secondary action-btn btn-edit" data-id="' + row.id + '" ' + disabled + '>Edit</button>';
                    },
                },
            ],
        });

        $('#row-filter').on('change', function () { table.ajax.reload(); });
    }

    function pollStatus() {
        if (!['pending', 'processing'].includes(config.initialStatus)) return;

        $('#processing-banner').show();
        pollTimer = setInterval(function () {
            $.ajax({ url: config.urls.status, headers: csrfHeaders() }).done(function (data) {
                config.initialStatus = data.status;
                $('#upload-status').attr('class', 'badge badge-' + data.status).text(data.status);
                $('#stat-total').text(data.total_rows);
                $('#stat-matched').text(data.matched_rows);
                $('#stat-unmatched').text(data.unmatched_rows);
                $('#stat-applied').text(data.applied_rows);

                if (data.status === 'staged') {
                    clearInterval(pollTimer);
                    $('#processing-banner').hide();
                    $('#btn-apply').prop('disabled', false);
                    table.ajax.reload();
                } else if (data.status === 'failed') {
                    clearInterval(pollTimer);
                    $('#processing-banner').hide();
                    Swal.fire({ icon: 'error', title: 'Failed', text: 'Processing failed.' });
                }
            });
        }, 2000);
    }

    $(document).on('click', '.btn-edit', function () {
        const row = table.rows().data().toArray().find(function (r) { return r.id === $(this).data('id'); });
        if (!row) return;
        $('#edit-id').val(row.id);
        $('#edit-billed').val(row.billed_amount_raw);
        $('#edit-original').val(row.original_amount_raw);
        $('#edit-modal').show();
    });

    $('#btn-cancel-edit, .modal-backdrop').on('click', function () { $('#edit-modal').hide(); });

    $('#edit-form').on('submit', function (e) {
        e.preventDefault();
        const id = $('#edit-id').val();
        setBusy(true);
        $.ajax({
            url: config.urls.rowUpdate.replace('__ID__', id),
            method: 'PUT',
            headers: csrfHeaders(),
            contentType: 'application/json',
            data: JSON.stringify({
                billed_amount: parseFloat($('#edit-billed').val()),
                original_amount: parseFloat($('#edit-original').val()),
            }),
        }).done(function () {
            Swal.fire({ icon: 'success', title: 'Updated', timer: 1500, showConfirmButton: false });
            $('#edit-modal').hide();
            table.ajax.reload(null, false);
        }).fail(handleError).always(function () { setBusy(false); });
    });

    $('#btn-export-excel').on('click', function () {
        const filter = $('#row-filter').val();
        const search = table ? table.search() : '';
        window.location.href = config.urls.export + '?format=excel&filter=' + encodeURIComponent(filter) + '&search=' + encodeURIComponent(search);
    });

    $('#btn-export-pdf').on('click', function () {
        $.get(config.urls.export + '?format=pdf').fail(function (xhr) {
            Swal.fire({ icon: 'info', title: 'PDF Export', text: xhr.responseJSON?.message || 'PDF export not implemented yet.' });
        });
    });

    $('#btn-apply').on('click', function () {
        Swal.fire({
            title: 'Apply adjustments?',
            text: 'Wallet balances will be updated for all matched rows.',
            icon: 'warning',
            showCancelButton: true,
        }).then(function (result) {
            if (!result.isConfirmed) return;
            setBusy(true);
            $.ajax({
                url: config.urls.apply,
                method: 'POST',
                headers: Object.assign({}, csrfHeaders(), { 'Idempotency-Key': config.idempotencyKey }),
                contentType: 'application/json',
                data: JSON.stringify({ idempotency_key: config.idempotencyKey }),
            }).done(function (res) {
                Swal.fire({ icon: 'success', title: 'Applied', text: res.message });
                config.initialStatus = 'applied';
                $('#btn-apply').prop('disabled', true);
                table.ajax.reload();
            }).fail(function (xhr) {
                if (xhr.status === 402) {
                    Swal.fire({ icon: 'error', title: 'Insufficient Balance', text: xhr.responseJSON?.message });
                } else {
                    handleError(xhr);
                }
            }).always(function () { setBusy(false); });
        });
    });

    $(function () {
        initTable();
        pollStatus();
    });
})(jQuery);
