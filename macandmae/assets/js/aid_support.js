$(function () {
    const aidModal = new bootstrap.Modal(document.getElementById('aidSupportModal'));
    const recipientsModal = new bootstrap.Modal(document.getElementById('aidRecipientsModal'));
    let recipientsTable = null;
    let recipientFilter = 'all';

    $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
        if (settings.nTable.id !== 'aidRecipientsTable' || !recipientsTable || recipientFilter === 'all') {
            return true;
        }

        const rowNode = recipientsTable.row(dataIndex).node();

        if (!rowNode) {
            return true;
        }

        const received = $(rowNode).find('.recipient-received').is(':checked');

        return recipientFilter === 'received' ? received : !received;
    });

    const aidTable = $('#aidSupportTable').DataTable({
        ajax: {
            url: App.ajaxUrl('aid_support.php'),
            type: 'GET',
            data: { action: 'list' },
            dataSrc: function (response) {
                if (!response.success) {
                    App.showAlert('error', response.message || 'Unable to load aid support records.');
                    return [];
                }

                return response.data;
            },
            error: function (xhr) {
                App.showAlert('error', App.responseMessage(xhr, 'Unable to load aid support records.'));
            }
        },
        columns: [
            { data: 'id' },
            {
                data: 'aid_name',
                render: function (data) {
                    return App.escapeHtml(data);
                }
            },
            {
                data: 'description',
                render: function (data) {
                    return App.escapeHtml(data || '-');
                }
            },
            { data: 'total_residences' },
            {
                data: 'received_count',
                render: function (data) {
                    return App.badge(data, 'success');
                }
            },
            {
                data: 'not_received_count',
                render: function (data) {
                    return App.badge(data, 'warning');
                }
            },
            {
                data: 'created_by_username',
                render: function (data) {
                    return App.escapeHtml(data || '-');
                }
            },
            {
                data: null,
                orderable: false,
                searchable: false,
                className: 'text-end',
                render: function (row) {
                    return `
                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-outline-secondary manage-recipients" data-id="${row.id}">Recipients</button>
                            <button type="button" class="btn btn-outline-success dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">Report</button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                ${reportItem(row.id, 'all', 'excel', 'All - Excel')}
                                ${reportItem(row.id, 'all', 'pdf', 'All - PDF')}
                                <li><hr class="dropdown-divider"></li>
                                ${reportItem(row.id, 'received', 'excel', 'Received - Excel')}
                                ${reportItem(row.id, 'received', 'pdf', 'Received - PDF')}
                                <li><hr class="dropdown-divider"></li>
                                ${reportItem(row.id, 'not_received', 'excel', 'Not Received - Excel')}
                                ${reportItem(row.id, 'not_received', 'pdf', 'Not Received - PDF')}
                            </ul>
                            <button type="button" class="btn btn-outline-primary edit-aid" data-id="${row.id}">Edit</button>
                            <button type="button" class="btn btn-outline-danger delete-aid" data-id="${row.id}">Delete</button>
                        </div>
                    `;
                }
            }
        ],
        order: [[0, 'desc']],
        responsive: true
    });

    $('#addAidSupportBtn').on('click', function () {
        resetAidForm();
        $('#aidSupportModalTitle').text('Add Aid Support');
        aidModal.show();
    });

    $('#aidSupportTable').on('click', '.edit-aid', function () {
        $.getJSON(App.ajaxUrl('aid_support.php'), { action: 'get', id: $(this).data('id') })
            .done(function (response) {
                if (!response.success) {
                    App.showAlert('error', response.message || 'Unable to load aid support.');
                    return;
                }

                $('#aidSupportId').val(response.data.id);
                $('#aidName').val(response.data.aid_name);
                $('#aidDescription').val(response.data.description);
                $('#aidSupportModalTitle').text('Edit Aid Support');
                aidModal.show();
            })
            .fail(function (xhr) {
                App.showAlert('error', App.responseMessage(xhr, 'Unable to load aid support.'));
            });
    });

    $('#aidSupportForm').on('submit', function (event) {
        event.preventDefault();
        saveForm($(this), $('#saveAidSupportBtn'), aidTable, aidModal, 'aid_support.php');
    });

    $('#aidSupportTable').on('click', '.delete-aid', function () {
        deleteRecord($(this).data('id'), aidTable, 'aid_support.php', 'Delete aid support?');
    });

    $('#aidSupportTable').on('click', '.manage-recipients', function () {
        loadRecipients($(this).data('id'));
    });

    $('#aidRecipientsForm').on('submit', function (event) {
        event.preventDefault();

        const $button = $('#saveRecipientsBtn');
        $button.prop('disabled', true).text('Saving...');

        $.ajax({
            url: App.ajaxUrl('aid_support.php'),
            type: 'POST',
            data: recipientFormData(),
            dataType: 'json'
        })
            .done(function (response) {
                if (!response.success) {
                    App.showAlert('error', response.message || 'Unable to update recipients.');
                    return;
                }

                recipientsModal.hide();
                aidTable.ajax.reload(null, false);
                App.showAlert('success', response.message);
            })
            .fail(function (xhr) {
                App.showAlert('error', App.responseMessage(xhr, 'Unable to update recipients.'));
            })
            .always(function () {
                $button.prop('disabled', false).text('Save Recipients');
            });
    });

    $('#aidRecipientsTable').on('change', '.recipient-received', function () {
        const $row = $(this).closest('tr');

        updateRecipientStatus($row);
        updateRecipientSummary();

        if (recipientsTable) {
            recipientsTable.draw(false);
        }
    });

    $('.recipient-filter').on('click', function () {
        setRecipientFilter($(this).data('recipient-filter'));

        if (recipientsTable) {
            recipientsTable.draw();
        }
    });

    function resetAidForm() {
        $('#aidSupportForm')[0].reset();
        $('#aidSupportId').val('');
    }

    function reportItem(id, status, format, label) {
        const url = `${App.ajaxUrl('aid_support_report.php')}?id=${encodeURIComponent(id)}&status=${encodeURIComponent(status)}&format=${encodeURIComponent(format)}`;

        return `<li><a class="dropdown-item" href="${url}">${App.escapeHtml(label)}</a></li>`;
    }

    function loadRecipients(id) {
        setRecipientFilter('all');
        $('#recipientAidSupportId').val(id);
        $('#aidRecipientsModalTitle').text('Aid Support Recipients');
        $('#aidRecipientsModalSubtitle').text('');
        $('#aidRecipientsTable tbody').html('<tr><td colspan="8" class="text-center text-muted py-4">Loading residents...</td></tr>');
        recipientsModal.show();

        $.getJSON(App.ajaxUrl('aid_support.php'), { action: 'recipients', id: id })
            .done(function (response) {
                if (!response.success) {
                    $('#aidRecipientsTable tbody').html(`<tr><td colspan="8" class="text-center text-danger py-4">${App.escapeHtml(response.message || 'Unable to load recipients.')}</td></tr>`);
                    return;
                }

                $('#aidRecipientsModalTitle').text(`Recipients - ${response.data.aid_support.aid_name}`);
                $('#aidRecipientsModalSubtitle').text(response.data.aid_support.description || '');
                renderRecipients(response.data.residences);
            })
            .fail(function (xhr) {
                $('#aidRecipientsTable tbody').html(`<tr><td colspan="8" class="text-center text-danger py-4">${App.escapeHtml(App.responseMessage(xhr, 'Unable to load recipients.'))}</td></tr>`);
            });
    }

    function renderRecipients(rows) {
        if (recipientsTable) {
            recipientsTable.destroy();
            recipientsTable = null;
        }

        const html = rows.map(function (row) {
            const received = Number(row.received) === 1;
            const name = [row.last_name, row.first_name, row.middle_name].filter(Boolean).join(', ');

            return `
                <tr>
                    <td>
                        <input class="form-check-input recipient-received" type="checkbox" name="received_residences[]" value="${row.id}" ${received ? 'checked' : ''}>
                    </td>
                    <td>
                        <span class="table-name">${App.escapeHtml(name)}</span>
                        <span class="table-subtext">${App.escapeHtml(row.address || '-')}</span>
                    </td>
                    <td>${App.escapeHtml(row.precinct_number || '-')}</td>
                    <td>${App.escapeHtml(row.leader_name || '-')}</td>
                    <td class="recipient-status-cell">${recipientStatusBadge(received)}</td>
                    <td>${App.escapeHtml(row.received_at || '-')}</td>
                    <td>${App.escapeHtml(row.checked_by_username || '-')}</td>
                </tr>
            `;
        }).join('');

        $('#aidRecipientsTable tbody').html(html);
        recipientsTable = $('#aidRecipientsTable').DataTable({
            order: [[2, 'asc']],
            pageLength: 10,
            responsive: true
        });
        updateRecipientSummary();
    }

    function updateRecipientStatus($row) {
        const received = $row.find('.recipient-received').is(':checked');

        $row.find('.recipient-status-cell').html(recipientStatusBadge(received));
    }

    function updateRecipientSummary() {
        const total = recipientsTable ? recipientsTable.rows().count() : $('#aidRecipientsTable tbody tr').length;
        const received = recipientsTable ? recipientsTable.$('.recipient-received:checked').length : $('.recipient-received:checked').length;
        const notReceived = total - received;

        $('#recipientViewAllCount').text(`View All: ${total}`);
        $('#recipientReceivedCount').text(`Received: ${received}`);
        $('#recipientNotReceivedCount').text(`Not Received: ${notReceived}`);
    }

    function recipientFormData() {
        const base = $('#aidRecipientsForm').find('input[type="hidden"]').serialize();

        if (!recipientsTable) {
            return base;
        }

        const received = recipientsTable.$('.recipient-received:checked').serialize();

        return [base, received].filter(Boolean).join('&');
    }

    function recipientStatusBadge(received) {
        return received ? App.badge('Received', 'success') : App.badge('Not Received', 'warning');
    }

    function setRecipientFilter(filter) {
        recipientFilter = filter;
        $('.recipient-filter').each(function () {
            const $button = $(this);
            const buttonFilter = $button.data('recipient-filter');
            const isActive = buttonFilter === filter;

            $button.toggleClass('active', isActive);
            $button.toggleClass('btn-primary', buttonFilter === 'all' && isActive);
            $button.toggleClass('btn-outline-primary', buttonFilter === 'all' && !isActive);
            $button.toggleClass('btn-success', buttonFilter === 'received' && isActive);
            $button.toggleClass('btn-outline-success', buttonFilter === 'received' && !isActive);
            $button.toggleClass('btn-warning', buttonFilter === 'not_received' && isActive);
            $button.toggleClass('btn-outline-warning', buttonFilter === 'not_received' && !isActive);
        });
    }
});
