$(function () {
    const modal = new bootstrap.Modal(document.getElementById('precinctModal'));

    const table = $('#precinctsTable').DataTable({
        ajax: {
            url: App.ajaxUrl('precincts.php'),
            type: 'GET',
            data: { action: 'list' },
            dataSrc: function (response) {
                if (!response.success) {
                    App.showAlert('error', response.message || 'Unable to load precincts.');
                    return [];
                }

                return response.data;
            },
            error: function (xhr) {
                App.showAlert('error', App.responseMessage(xhr, 'Unable to load precincts.'));
            }
        },
        columns: [
            { data: 'id' },
            {
                data: 'precinct_number',
                render: function (data) {
                    return App.escapeHtml(data);
                }
            },
            { data: 'residence_count' },
            {
                data: null,
                orderable: false,
                searchable: false,
                className: 'text-end',
                render: function (row) {
                    return actions(row.id, 'precinct');
                }
            }
        ],
        order: [[1, 'asc']],
        responsive: true
    });

    $('#addPrecinctBtn').on('click', function () {
        resetForm();
        $('#precinctModalTitle').text('Add Precinct');
        modal.show();
    });

    $('#precinctsTable').on('click', '.edit-record', function () {
        $.getJSON(App.ajaxUrl('precincts.php'), { action: 'get', id: $(this).data('id') })
            .done(function (response) {
                if (!response.success) {
                    App.showAlert('error', response.message || 'Unable to load precinct.');
                    return;
                }

                $('#precinctId').val(response.data.id);
                $('#precinctNumber').val(response.data.precinct_number);
                $('#precinctModalTitle').text('Edit Precinct');
                modal.show();
            })
            .fail(function (xhr) {
                App.showAlert('error', App.responseMessage(xhr, 'Unable to load precinct.'));
            });
    });

    $('#precinctForm').on('submit', function (event) {
        event.preventDefault();
        saveForm($(this), $('#savePrecinctBtn'), table, modal, 'precincts.php');
    });

    $('#precinctsTable').on('click', '.delete-record', function () {
        deleteRecord($(this).data('id'), table, 'precincts.php', 'Delete precinct?');
    });

    function resetForm() {
        $('#precinctForm')[0].reset();
        $('#precinctId').val('');
    }
});

