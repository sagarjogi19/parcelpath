(function ($) {
    'use strict';

    const config = window.bulkUploadReview || {};
    let table = null;
    let statusPollTimer = null;
    let purchaseInFlight = false;

    function csrfHeaders() {
        return {
            'X-CSRF-TOKEN': config.csrfToken,
            'Accept': 'application/json',
        };
    }

    function setButtonsDisabled(disabled) {
        $('[data-action]').prop('disabled', disabled);
    }

    function rowUrl(template, rowId) {
        return template.replace('__ROW__', rowId);
    }

    function handle422(xhr) {
        if (xhr.status === 422 && xhr.responseJSON) {
            const errors = xhr.responseJSON.errors || {};
            const messages = Object.values(errors).flat().join('\n');
            Swal.fire({ icon: 'error', title: 'Validation Error', text: messages || xhr.responseJSON.message });
            return;
        }
        const message = xhr.responseJSON?.message || 'An unexpected error occurred.';
        Swal.fire({ icon: 'error', title: 'Error', text: message });
    }

    function initDataTable() {
        table = $('#review-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: config.urls.rows,
                type: 'GET',
                data: function (d) {
                    d.filter = $('#row-filter').val();
                },
                error: function (xhr) {
                    handle422(xhr);
                },
            },
            order: [[0, 'asc']],
            pageLength: 25,
            columns: [
                { data: 'row_number' },
                {
                    data: 'status',
                    render: function (data) {
                        return '<span class="badge badge-' + data + '">' + data + '</span>';
                    },
                },
                { data: 'recipient_name' },
                { data: 'destination' },
                { data: 'package' },
                {
                    data: 'is_international',
                    render: function (data) {
                        return data ? 'Yes' : 'No';
                    },
                },
                {
                    data: 'rate',
                    render: function (data) {
                        if (!data) {
                            return '<span class="text-muted">—</span>';
                        }
                        if (data.status === 'rate_failed') {
                            return '<span class="text-muted">Failed</span>';
                        }
                        return data.amount_display + ' · ' + data.estimated_days + 'd';
                    },
                },
                { data: 'issues_html' },
                {
                    data: null,
                    orderable: false,
                    searchable: false,
                    render: function (data, type, row) {
                        const disabled = config.initialStatus === 'completed' ? 'disabled' : '';
                        return (
                            '<button type="button" class="btn btn-secondary action-btn btn-edit" data-id="' + row.id + '" ' + disabled + '>Edit</button>' +
                            '<button type="button" class="btn btn-secondary action-btn btn-delete" data-id="' + row.id + '" ' + disabled + '>Delete</button>'
                        );
                    },
                },
            ],
        });

        $('#row-filter').on('change', function () {
            table.ajax.reload();
        });
    }

    function updateStatsFromUpload(upload) {
        if (!upload) {
            return;
        }
        $('#stat-valid').text(upload.valid_rows ?? upload.valid_rows);
        $('#stat-invalid').text(upload.invalid_rows ?? upload.invalid_rows);
        if (upload.valid_rows !== undefined) {
            $('#stat-valid').text(upload.valid_rows);
            $('#stat-invalid').text(upload.invalid_rows);
        }
    }

    function updateStatusBadge(status) {
        const el = $('#stat-status');
        el.attr('class', 'badge badge-' + status).text(status.charAt(0).toUpperCase() + status.slice(1));
    }

    function pollStatus() {
        if (statusPollTimer) {
            clearInterval(statusPollTimer);
            statusPollTimer = null;
        }

        const pollingStatuses = ['processing', 'rating', 'purchasing'];
        if (pollingStatuses.indexOf(config.initialStatus) === -1) {
            return;
        }

        showProcessingBanner(true, 'Processing…');

        statusPollTimer = setInterval(function () {
            $.ajax({
                url: config.urls.status,
                headers: csrfHeaders(),
            })
                .done(function (data) {
                    config.initialStatus = data.status;
                    updateStatusBadge(data.status);
                    $('#stat-valid').text(data.valid_rows);
                    $('#stat-invalid').text(data.invalid_rows);
                    $('#stat-domestic-intl').text(data.domestic_count + ' / ' + data.international_count);

                    if (data.status === 'processing' || data.status === 'rating' || data.status === 'purchasing') {
                        let text = 'Processing upload…';
                        if (data.status === 'rating' && data.batch) {
                            text = 'Fetching rates… ' + Math.round(data.batch.progress) + '%';
                        }
                        if (data.status === 'purchasing') {
                            text = 'Purchasing labels…';
                        }
                        showProcessingBanner(true, text);
                    } else {
                        showProcessingBanner(false);
                        clearInterval(statusPollTimer);
                        statusPollTimer = null;
                        if (table) {
                            table.ajax.reload(null, false);
                        }
                    }

                    $('#btn-purchase').prop('disabled', data.status !== 'rated');
                    if (data.status === 'completed') {
                        $('#btn-fetch-rates, #btn-purchase, #btn-bulk-delete').prop('disabled', true);
                    }
                    if (data.status === 'validated') {
                        $('#btn-purchase').prop('disabled', true);
                    }
                });
        }, 2000);
    }

    function showProcessingBanner(show, text) {
        const banner = $('#processing-banner');
        if (show) {
            $('#processing-text').text(text || 'Processing…');
            banner.show();
        } else {
            banner.hide();
        }
    }

    function openEditModal(row) {
        $('#edit-row-id').val(row.id);
        $('#edit-row-number').text(row.row_number);
        const parsed = row.parsed_data || {};
        Object.keys(parsed).forEach(function (field) {
            const el = $('#edit_' + field);
            if (el.length) {
                el.val(parsed[field] ?? '');
            }
        });
        $('#edit-modal').show();
    }

    function closeEditModal() {
        $('#edit-modal').hide();
    }

    $(document).on('click', '.btn-edit', function () {
        const rowId = $(this).data('id');
        const row = table.rows().data().toArray().find(function (r) {
            return r.id === rowId;
        });
        if (row) {
            openEditModal(row);
        }
    });

    $('#btn-cancel-edit, .modal-backdrop').on('click', closeEditModal);

    $('#edit-row-form').on('submit', function (e) {
        e.preventDefault();
        const rowId = $('#edit-row-id').val();
        const payload = {};
        $(this).serializeArray().forEach(function (item) {
            payload[item.name] = item.value;
        });

        setButtonsDisabled(true);
        $('#btn-save-row').prop('disabled', true).text('Saving…');

        $.ajax({
            url: rowUrl(config.urls.rowUpdate, rowId),
            method: 'PUT',
            headers: csrfHeaders(),
            contentType: 'application/json',
            data: JSON.stringify(payload),
        })
            .done(function (res) {
                Swal.fire({ icon: 'success', title: 'Saved', text: res.message, timer: 2000, showConfirmButton: false });
                closeEditModal();
                updateStatsFromUpload(res.upload);
                table.ajax.reload(null, false);
            })
            .fail(handle422)
            .always(function () {
                setButtonsDisabled(false);
                $('#btn-save-row').prop('disabled', false).text('Save & Re-validate');
            });
    });

    $(document).on('click', '.btn-delete', function () {
        const rowId = $(this).data('id');
        Swal.fire({
            title: 'Delete row?',
            text: 'This cannot be undone.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Delete',
        }).then(function (result) {
            if (!result.isConfirmed) {
                return;
            }
            setButtonsDisabled(true);
            $.ajax({
                url: rowUrl(config.urls.rowDelete, rowId),
                method: 'DELETE',
                headers: csrfHeaders(),
            })
                .done(function (res) {
                    Swal.fire({ icon: 'success', title: 'Deleted', text: res.message, timer: 1500, showConfirmButton: false });
                    updateStatsFromUpload(res.upload);
                    table.ajax.reload(null, false);
                })
                .fail(handle422)
                .always(function () {
                    setButtonsDisabled(false);
                });
        });
    });

    $('#btn-bulk-delete').on('click', function () {
        Swal.fire({
            title: 'Delete all invalid rows?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Delete invalid',
        }).then(function (result) {
            if (!result.isConfirmed) {
                return;
            }
            setButtonsDisabled(true);
            $.ajax({
                url: config.urls.bulkDelete,
                method: 'POST',
                headers: csrfHeaders(),
            })
                .done(function (res) {
                    Swal.fire({ icon: 'success', title: 'Done', text: res.message });
                    updateStatsFromUpload(res.upload);
                    table.ajax.reload();
                })
                .fail(handle422)
                .always(function () {
                    setButtonsDisabled(false);
                });
        });
    });

    $('#btn-export').on('click', function () {
        const filter = $('#row-filter').val();
        const search = table ? table.search() : '';
        const url = config.urls.export + '?filter=' + encodeURIComponent(filter) + '&search=' + encodeURIComponent(search);
        window.location.href = url;
    });

    $('#btn-fetch-rates').on('click', function () {
        setButtonsDisabled(true);
        const carrier = $('#carrier-select').val();
        $.ajax({
            url: config.urls.fetchRates,
            method: 'POST',
            headers: csrfHeaders(),
            contentType: 'application/json',
            data: JSON.stringify({ carrier: carrier }),
        })
            .done(function (res) {
                Swal.fire({ icon: 'success', title: 'Rates', text: res.message });
                config.initialStatus = res.status;
                updateStatusBadge(res.status);
                pollStatus();
            })
            .fail(handle422)
            .always(function () {
                setButtonsDisabled(false);
            });
    });

    $('#btn-purchase').on('click', function () {
        if (purchaseInFlight) {
            return;
        }

        Swal.fire({
            title: 'Purchase labels?',
            text: 'Wallet will be debited for all rated valid rows.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Purchase',
        }).then(function (result) {
            if (!result.isConfirmed) {
                return;
            }

            purchaseInFlight = true;
            setButtonsDisabled(true);
            config.initialStatus = 'purchasing';
            updateStatusBadge('purchasing');
            pollStatus();

            $.ajax({
                url: config.urls.purchase,
                method: 'POST',
                headers: Object.assign({}, csrfHeaders(), {
                    'Idempotency-Key': config.purchaseIdempotencyKey,
                }),
                contentType: 'application/json',
                data: JSON.stringify({ idempotency_key: config.purchaseIdempotencyKey }),
            })
                .done(function (res) {
                    Swal.fire({ icon: 'success', title: 'Purchase complete', text: res.message });
                    config.initialStatus = res.upload_status;
                    updateStatusBadge(res.upload_status);
                    showProcessingBanner(false);
                    table.ajax.reload();
                })
                .fail(function (xhr) {
                    if (xhr.status === 402) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Insufficient Balance',
                            text: xhr.responseJSON?.message || 'Not enough wallet funds.',
                        });
                    } else {
                        handle422(xhr);
                    }
                    config.initialStatus = 'rated';
                    updateStatusBadge('rated');
                })
                .always(function () {
                    purchaseInFlight = false;
                    setButtonsDisabled(false);
                    showProcessingBanner(false);
                });
        });
    });

    $(function () {
        initDataTable();
        pollStatus();

        if (config.initialStatus === 'completed') {
            $('#btn-fetch-rates, #btn-purchase, #btn-bulk-delete').prop('disabled', true);
        }
        if (config.initialStatus === 'validated') {
            $('#btn-purchase').prop('disabled', true);
        }
    });
})(jQuery);
