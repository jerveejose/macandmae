$(function () {
    const modalElement = document.getElementById('residenceModal');
    const residenceModal = new bootstrap.Modal(modalElement);
    const qrModalElement = document.getElementById('residenceQrModal');
    const residenceQrModal = qrModalElement ? new bootstrap.Modal(qrModalElement) : null;
    const canManageResidences = !window.APP_IS_ENCODER;
    let currentResidenceQrUrl = '';

    loadOptions();

    const columns = [
        { data: 'id' },
        {
            data: null,
            render: function (row) {
                const name = escapeHtml(formatName(row));

                if (!canManageResidences) {
                    return name;
                }

                return `<button type="button" class="btn btn-link p-0 table-name-button history-residence" data-id="${row.id}">${name}</button>`;
            }
        },
        {
            data: 'contact_number',
            render: function (data) {
                return escapeHtml(data || '-');
            }
        },
        {
            data: 'precinct_number',
            render: function (data) {
                return escapeHtml(data || '-');
            }
        },
        {
            data: 'leader_name',
            render: function (data, type, row) {
                const leader = data || '-';
                const superLeader = row.super_leader_name ? ` (${row.super_leader_name})` : '';
                return escapeHtml(leader + superLeader);
            }
        },
        {
            data: 'remarks',
            render: function (data) {
                return `<span class="badge text-bg-info">${escapeHtml(data || '-')}</span>`;
            }
        },
        {
            data: 'created_by_username',
            render: function (data) {
                return escapeHtml(data || '-');
            }
        }
    ];

    if (canManageResidences) {
        columns.push({
            data: null,
            orderable: false,
            searchable: false,
            className: 'text-end',
            render: function (row) {
                return `
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-outline-secondary qr-residence" data-id="${row.id}">QR</button>
                        <button type="button" class="btn btn-outline-primary edit-residence" data-id="${row.id}">Edit</button>
                        <button type="button" class="btn btn-outline-danger delete-residence" data-id="${row.id}">Delete</button>
                    </div>
                `;
            }
        });
    }

    const table = $('#residencesTable').DataTable({
        ajax: {
            url: '../ajax/residences.php',
            type: 'GET',
            data: { action: 'list' },
            dataSrc: function (response) {
                if (!response.success) {
                    showAlert('error', response.message || 'Unable to load residence records.');
                    return [];
                }

                return response.data;
            },
            error: function (xhr) {
                showAlert('error', responseMessage(xhr, 'Unable to load residence records.'));
            }
        },
        columns: columns,
        order: [[0, 'desc']],
        pageLength: 10,
        responsive: true
    });

    $('#addResidenceBtn').on('click', function () {
        resetForm();
        $('#residenceModalTitle').text('Add Residence');
        residenceModal.show();
    });

    $('#residencesTable').on('click', '.edit-residence', function () {
        const id = $(this).data('id');

        $.getJSON('../ajax/residences.php', { action: 'get', id: id })
            .done(function (response) {
                if (!response.success) {
                    showAlert('error', response.message || 'Unable to load residence record.');
                    return;
                }

                fillForm(response.data);
                $('#residenceModalTitle').text('Edit Residence');
                residenceModal.show();
            })
            .fail(function (xhr) {
                showAlert('error', responseMessage(xhr, 'Unable to load residence record.'));
            });
    });

    $('#residencesTable').on('click', '.history-residence', function () {
        const id = $(this).data('id');
        const historyModal = new bootstrap.Modal(document.getElementById('residenceHistoryModal'));

        $('#residenceHistoryBody').html('<div class="text-center text-muted py-4">Loading history...</div>');
        historyModal.show();

        $.getJSON('../ajax/residences.php', { action: 'history', id: id })
            .done(function (response) {
                if (!response.success) {
                    $('#residenceHistoryBody').html(`<div class="alert alert-warning">${escapeHtml(response.message || 'Unable to load history.')}</div>`);
                    return;
                }

                $('#residenceHistoryModalTitle').text(`History - ${formatName(response.data.residence)}`);
                $('#residenceHistoryBody').html(renderAidSupportHistory(response.data.aid_support || []) + renderHistory(response.data.history));
            })
            .fail(function (xhr) {
                $('#residenceHistoryBody').html(`<div class="alert alert-danger">${escapeHtml(responseMessage(xhr, 'Unable to load history.'))}</div>`);
            });
    });

    $('#residencesTable').on('click', '.qr-residence', function () {
        const row = tableRowData($(this));

        if (!row) {
            showAlert('error', 'Unable to load this residence QR code.');
            return;
        }

        showResidenceQr(row);
    });

    $('#copyResidenceQrLinkBtn').on('click', function () {
        if (!currentResidenceQrUrl) {
            return;
        }

        if (navigator.clipboard) {
            navigator.clipboard.writeText(currentResidenceQrUrl).then(function () {
                showAlert('success', 'QR link copied.');
            });
            return;
        }

        showAlert('info', currentResidenceQrUrl);
    });

    $('#printResidenceQrBtn').on('click', function () {
        printResidenceQr();
    });

    $('#residenceForm').on('submit', function (event) {
        event.preventDefault();
        submitResidenceForm(false);
    });

    function submitResidenceForm(confirmDuplicate) {
        const $form = $('#residenceForm');

        const $button = $('#saveResidenceBtn');
        $button.prop('disabled', true).text('Saving...');

        let formData = $form.serialize();

        if (confirmDuplicate) {
            formData += '&confirm_duplicate=1';
        }

        $.ajax({
            url: '../ajax/residences.php',
            type: 'POST',
            data: formData,
            dataType: 'json'
        })
            .done(function (response) {
                if (!response.success) {
                    if (response.code === 'possible_duplicate') {
                        showDuplicateConfirmation(response);
                        return;
                    }

                    if (response.code === 'exact_duplicate') {
                        showDuplicateNotice(response);
                        return;
                    }

                    showAlert('error', response.message || 'Unable to save residence record.');
                    return;
                }

                residenceModal.hide();
                table.ajax.reload(null, false);
                showAlert('success', response.message);
            })
            .fail(function (xhr) {
                showAlert('error', responseMessage(xhr, 'Unable to save residence record.'));
            })
            .always(function () {
                $button.prop('disabled', false).text('Save Residence');
            });
    }

    $('#residencesTable').on('click', '.delete-residence', function () {
        const id = $(this).data('id');

        Swal.fire({
            title: 'Delete residence?',
            text: 'This action cannot be undone.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            confirmButtonText: 'Delete',
            cancelButtonText: 'Cancel'
        }).then(function (result) {
            if (!result.isConfirmed) {
                return;
            }

            $.ajax({
                url: '../ajax/residences.php',
                type: 'POST',
                dataType: 'json',
                data: {
                    action: 'delete',
                    id: id
                }
            })
                .done(function (response) {
                    if (!response.success) {
                        showAlert('error', response.message || 'Unable to delete residence record.');
                        return;
                    }

                    table.ajax.reload(null, false);
                    showAlert('success', response.message);
                })
                .fail(function (xhr) {
                    showAlert('error', responseMessage(xhr, 'Unable to delete residence record.'));
                });
        });
    });

    function loadOptions() {
        $.getJSON('../ajax/residences.php', { action: 'options' })
            .done(function (response) {
                if (!response.success) {
                    showAlert('error', response.message || 'Unable to load form options.');
                    return;
                }

                renderOptions('#precinctNumberId', response.data.precincts, 'precinct_number');
                renderLeaderOptions(response.data.leaders);
            })
            .fail(function (xhr) {
                showAlert('error', responseMessage(xhr, 'Unable to load form options.'));
            });
    }

    function renderOptions(selector, rows, labelKey) {
        const options = ['<option value="">Select option</option>'];

        rows.forEach(function (row) {
            options.push(`<option value="${row.id}">${escapeHtml(row[labelKey])}</option>`);
        });

        $(selector).html(options.join(''));
    }

    function renderLeaderOptions(rows) {
        const options = ['<option value="">Select team leader</option>'];

        rows.forEach(function (row) {
            const superLeader = row.super_leader_name ? ` - ${row.super_leader_name}` : '';
            options.push(`<option value="${row.id}">${escapeHtml(row.leader_name + superLeader)}</option>`);
        });

        $('#leaderId').html(options.join(''));
    }

    function resetForm() {
        $('#residenceForm')[0].reset();
        $('#residenceId').val('');
    }

    function tableRowData($button) {
        let $row = $button.closest('tr');

        if ($row.hasClass('child')) {
            $row = $row.prev();
        }

        return table.row($row).data();
    }

    function showResidenceQr(row) {
        if (!residenceQrModal) {
            showAlert('error', 'QR modal is not available.');
            return;
        }

        if (!row.qr_token) {
            showAlert('error', 'This residence does not have a QR token yet.');
            return;
        }

        currentResidenceQrUrl = `${window.location.origin}${window.APP_BASE_URL}/verify_residence.php?token=${encodeURIComponent(row.qr_token)}`;

        $('#residenceQrName').text(formatName(row));
        $('#residenceQrMeta').text(`Residence ID #${row.id} | Precinct: ${row.precinct_number || '-'}`);
        $('#residenceQrLink').attr('href', currentResidenceQrUrl).text(currentResidenceQrUrl);
        $('#residenceQrBox').empty();

        if (!window.QRCode) {
            $('#residenceQrBox').html('<div class="alert alert-warning mb-0">QR generator failed to load. Use the link below instead.</div>');
            residenceQrModal.show();
            return;
        }

        new QRCode(document.getElementById('residenceQrBox'), {
            text: currentResidenceQrUrl,
            width: 220,
            height: 220,
            colorDark: '#111827',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.M
        });

        residenceQrModal.show();
    }

    function printResidenceQr() {
        const printArea = document.getElementById('residenceQrPrintArea');

        if (!printArea) {
            return;
        }

        const printWindow = window.open('', '_blank', 'width=420,height=560');

        if (!printWindow) {
            showAlert('error', 'Please allow pop-ups to print the QR code.');
            return;
        }

        printWindow.document.write(`
            <!doctype html>
            <html>
            <head>
                <title>Residence QR Code</title>
                <style>
                    body { font-family: Arial, sans-serif; margin: 24px; color: #111827; }
                    .residence-qr-card { text-align: center; }
                    h6 { font-size: 18px; margin: 0 0 6px; }
                    p { color: #6b7280; margin: 0 0 18px; }
                    .residence-qr-box { display: inline-block; padding: 14px; border: 1px solid #e5e7eb; }
                    a { display: block; color: #374151; font-size: 11px; margin-top: 14px; overflow-wrap: anywhere; }
                </style>
            </head>
            <body>${printArea.outerHTML}</body>
            </html>
        `);
        printWindow.document.close();
        printWindow.focus();
        printWindow.print();
    }

    function fillForm(record) {
        $('#residenceId').val(record.id);
        $('#lastName').val(record.last_name);
        $('#firstName').val(record.first_name);
        $('#middleName').val(record.middle_name);
        $('#birthday').val(record.birthday);
        $('#address').val(record.address);
        $('#contactNumber').val(record.contact_number);
        $('#precinctNumberId').val(record.precinct_number_id);
        $('#remarks').val(record.remarks);
        $('#leaderId').val(record.leader_id);
    }

    function showDuplicateConfirmation(response) {
        Swal.fire({
            icon: 'warning',
            title: 'Possible duplicate record',
            html: `
                <p class="text-start">${escapeHtml(response.message)}</p>
                ${duplicateHtml(response.duplicates || [])}
            `,
            showCancelButton: true,
            confirmButtonText: 'Add anyway',
            cancelButtonText: 'Cancel',
            width: 760
        }).then(function (result) {
            if (result.isConfirmed) {
                submitResidenceForm(true);
            }
        });
    }

    function showDuplicateNotice(response) {
        Swal.fire({
            icon: 'error',
            title: 'Duplicate record',
            html: `
                <p class="text-start">${escapeHtml(response.message)}</p>
                ${duplicateHtml(response.duplicates || [])}
            `,
            width: 760
        });
    }

    function duplicateHtml(rows) {
        if (!rows.length) {
            return '';
        }

        const items = rows.map(function (row) {
            const name = formatName(row);
            const leader = row.leader_name || '-';
            const precinct = row.precinct_number || '-';
            const contact = row.contact_number || '-';
            const address = row.address || '-';
            const remarks = row.remarks || '-';
            const createdBy = row.created_by_username || '-';

            return `
                <div class="duplicate-record">
                    <strong>${escapeHtml(name)}</strong>
                    <span>Precinct: ${escapeHtml(precinct)}</span>
                    <span>Leader: ${escapeHtml(leader)}</span>
                    <span>Contact: ${escapeHtml(contact)}</span>
                    <span>Address: ${escapeHtml(address)}</span>
                    <span>Remarks: ${escapeHtml(remarks)}</span>
                    <span>Created By: ${escapeHtml(createdBy)}</span>
                </div>
            `;
        });

        return `<div class="duplicate-list">${items.join('')}</div>`;
    }

    function renderHistory(rows) {
        if (!rows.length) {
            return '<div class="text-center text-muted py-4">No history recorded yet.</div>';
        }

        return `<div class="history-list">${rows.map(renderHistoryItem).join('')}</div>`;
    }

    function renderAidSupportHistory(rows) {
        if (!rows.length) {
            return '';
        }

        const items = rows.map(function (row) {
            return `
                <tr>
                    <td>
                        <span class="table-name">${escapeHtml(row.aid_name)}</span>
                        <span class="table-subtext">${escapeHtml(row.description || '-')}</span>
                    </td>
                    <td>${escapeHtml(row.received_at || '-')}</td>
                    <td>${escapeHtml(row.checked_by_username || '-')}</td>
                </tr>
            `;
        });

        return `
            <section class="history-aid-section">
                <h6 class="history-section-title">Aid Support Received</h6>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Aid Support</th>
                                <th>Received Date</th>
                                <th>Checked By</th>
                            </tr>
                        </thead>
                        <tbody>${items.join('')}</tbody>
                    </table>
                </div>
            </section>
        `;
    }

    function renderHistoryItem(row) {
        const action = String(row.action || '').toLowerCase();
        const badge = {
            created: 'success',
            updated: 'primary',
            deleted: 'danger',
            aid_received: 'success',
            aid_unreceived: 'warning',
            aid_removed: 'secondary'
        }[action] || 'secondary';

        return `
            <article class="history-item">
                <div class="history-item-header">
                    <div>
                        <span class="badge text-bg-${badge}">${escapeHtml(actionLabel(action))}</span>
                        <strong>${escapeHtml(row.changed_by_username || '-')}</strong>
                    </div>
                    <span>${escapeHtml(row.created_at || '')}</span>
                </div>
                ${renderHistoryDetails(action, row)}
            </article>
        `;
    }

    function renderHistoryDetails(action, row) {
        if (action === 'updated') {
            return renderChangeTable(row.changes || []);
        }

        if (action === 'created') {
            return renderSnapshot(row.new_data, 'Created Data');
        }

        if (action === 'deleted') {
            return renderSnapshot(row.old_data, 'Deleted Data');
        }

        if (action === 'aid_received') {
            return renderAidSnapshot(row.new_data, 'Aid Support Received');
        }

        if (action === 'aid_unreceived') {
            return renderChangeTable(row.changes || []);
        }

        if (action === 'aid_removed') {
            return renderAidSnapshot(row.old_data, 'Aid Support Removed');
        }

        return '';
    }

    function renderChangeTable(changes) {
        if (!changes.length) {
            return '<p class="text-muted mb-0 mt-3">No field changes were recorded.</p>';
        }

        const rows = changes.map(function (change) {
            return `
                <tr>
                    <td>${escapeHtml(change.label)}</td>
                    <td>${escapeHtml(change.old || '-')}</td>
                    <td>${escapeHtml(change.new || '-')}</td>
                </tr>
            `;
        });

        return `
            <div class="table-responsive mt-3">
                <table class="table table-sm history-change-table mb-0">
                    <thead>
                        <tr>
                            <th>Field</th>
                            <th>Old Value</th>
                            <th>New Value</th>
                        </tr>
                    </thead>
                    <tbody>${rows.join('')}</tbody>
                </table>
            </div>
        `;
    }

    function renderSnapshot(data, title) {
        if (!data) {
            return '';
        }

        const fields = [
            ['last_name', 'Last Name'],
            ['first_name', 'First Name'],
            ['middle_name', 'Middle Name'],
            ['birthday', 'Birthday'],
            ['address', 'Address'],
            ['contact_number', 'Contact Number'],
            ['precinct_number', 'Precinct'],
            ['remarks', 'Remarks'],
            ['leader_name', 'Team Leader'],
            ['super_leader_name', 'Super Leader'],
            ['created_by_username', 'Created By']
        ];

        const rows = fields.map(function ([key, label]) {
            return `
                <tr>
                    <td>${escapeHtml(label)}</td>
                    <td>${escapeHtml(data[key] || '-')}</td>
                </tr>
            `;
        });

        return `
            <h6 class="history-section-title">${escapeHtml(title)}</h6>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <tbody>${rows.join('')}</tbody>
                </table>
            </div>
        `;
    }

    function renderAidSnapshot(data, title) {
        if (!data) {
            return '';
        }

        const rows = [
            ['Aid Support', data.aid_name],
            ['Description', data.description],
            ['Status', data.received],
            ['Received Date', data.received_at]
        ].map(function ([label, value]) {
            return `
                <tr>
                    <td>${escapeHtml(label)}</td>
                    <td>${escapeHtml(value || '-')}</td>
                </tr>
            `;
        });

        return `
            <h6 class="history-section-title">${escapeHtml(title)}</h6>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <tbody>${rows.join('')}</tbody>
                </table>
            </div>
        `;
    }

    function actionLabel(action) {
        return {
            created: 'Created',
            updated: 'Updated',
            deleted: 'Deleted',
            aid_received: 'Aid Received',
            aid_unreceived: 'Aid Not Received',
            aid_removed: 'Aid Removed'
        }[action] || action;
    }

    function formatName(row) {
        return [row.last_name, row.first_name, row.middle_name]
            .filter(Boolean)
            .join(', ')
            .replace(', ', ', ');
    }

    function showAlert(icon, message) {
        Swal.fire({
            icon: icon,
            title: icon === 'success' ? 'Success' : 'Notice',
            text: message,
            timer: icon === 'success' ? 1600 : undefined,
            showConfirmButton: icon !== 'success'
        });
    }

    function responseMessage(xhr, fallback) {
        if (xhr.responseJSON && xhr.responseJSON.message) {
            return xhr.responseJSON.message;
        }

        return fallback;
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (character) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[character];
        });
    }
});
