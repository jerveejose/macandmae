$(function () {
    const modal = new bootstrap.Modal(document.getElementById('superLeaderModal'));

    const table = $('#superLeadersTable').DataTable({
        ajax: {
            url: App.ajaxUrl('super_leaders.php'),
            type: 'GET',
            data: { action: 'list' },
            dataSrc: function (response) {
                if (!response.success) {
                    App.showAlert('error', response.message || 'Unable to load super leaders.');
                    return [];
                }

                return response.data;
            },
            error: function (xhr) {
                App.showAlert('error', App.responseMessage(xhr, 'Unable to load super leaders.'));
            }
        },
        columns: [
            { data: 'id' },
            {
                data: 'name',
                render: function (data) {
                    return App.escapeHtml(data);
                }
            },
            { data: 'team_leader_count' },
            {
                data: null,
                orderable: false,
                searchable: false,
                className: 'text-end',
                render: function (row) {
                    return actions(row.id, 'super leader');
                }
            }
        ],
        order: [[1, 'asc']],
        responsive: true
    });

    $('#addSuperLeaderBtn').on('click', function () {
        resetForm();
        $('#superLeaderModalTitle').text('Add Super Leader');
        modal.show();
    });

    $('#superLeadersTable').on('click', '.edit-record', function () {
        $.getJSON(App.ajaxUrl('super_leaders.php'), { action: 'get', id: $(this).data('id') })
            .done(function (response) {
                if (!response.success) {
                    App.showAlert('error', response.message || 'Unable to load super leader.');
                    return;
                }

                $('#superLeaderId').val(response.data.id);
                $('#superLeaderName').val(response.data.name);
                $('#superLeaderModalTitle').text('Edit Super Leader');
                modal.show();
            })
            .fail(function (xhr) {
                App.showAlert('error', App.responseMessage(xhr, 'Unable to load super leader.'));
            });
    });

    $('#superLeaderForm').on('submit', function (event) {
        event.preventDefault();
        saveForm($(this), $('#saveSuperLeaderBtn'), table, modal, 'super_leaders.php');
    });

    $('#superLeadersTable').on('click', '.delete-record', function () {
        deleteRecord($(this).data('id'), table, 'super_leaders.php', 'Delete super leader?');
    });

    function resetForm() {
        $('#superLeaderForm')[0].reset();
        $('#superLeaderId').val('');
    }
});

