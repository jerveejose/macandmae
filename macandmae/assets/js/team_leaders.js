$(function () {
    const modal = new bootstrap.Modal(document.getElementById('teamLeaderModal'));

    loadSuperLeaders();

    const table = $('#teamLeadersTable').DataTable({
        ajax: {
            url: App.ajaxUrl('team_leaders.php'),
            type: 'GET',
            data: { action: 'list' },
            dataSrc: function (response) {
                if (!response.success) {
                    App.showAlert('error', response.message || 'Unable to load team leaders.');
                    return [];
                }

                return response.data;
            },
            error: function (xhr) {
                App.showAlert('error', App.responseMessage(xhr, 'Unable to load team leaders.'));
            }
        },
        columns: [
            { data: 'id' },
            {
                data: 'leader_name',
                render: function (data) {
                    return App.escapeHtml(data);
                }
            },
            {
                data: 'super_leader_name',
                render: function (data) {
                    return App.escapeHtml(data || '-');
                }
            },
            { data: 'residence_count' },
            {
                data: null,
                orderable: false,
                searchable: false,
                className: 'text-end',
                render: function (row) {
                    return actions(row.id, 'team leader');
                }
            }
        ],
        order: [[1, 'asc']],
        responsive: true
    });

    $('#addTeamLeaderBtn').on('click', function () {
        resetForm();
        $('#teamLeaderModalTitle').text('Add Team Leader');
        modal.show();
    });

    $('#teamLeadersTable').on('click', '.edit-record', function () {
        $.getJSON(App.ajaxUrl('team_leaders.php'), { action: 'get', id: $(this).data('id') })
            .done(function (response) {
                if (!response.success) {
                    App.showAlert('error', response.message || 'Unable to load team leader.');
                    return;
                }

                $('#teamLeaderId').val(response.data.id);
                $('#leaderName').val(response.data.leader_name);
                $('#superLeaderId').val(response.data.super_leader_id);
                $('#teamLeaderModalTitle').text('Edit Team Leader');
                modal.show();
            })
            .fail(function (xhr) {
                App.showAlert('error', App.responseMessage(xhr, 'Unable to load team leader.'));
            });
    });

    $('#teamLeaderForm').on('submit', function (event) {
        event.preventDefault();
        saveForm($(this), $('#saveTeamLeaderBtn'), table, modal, 'team_leaders.php');
    });

    $('#teamLeadersTable').on('click', '.delete-record', function () {
        deleteRecord($(this).data('id'), table, 'team_leaders.php', 'Delete team leader?');
    });

    function loadSuperLeaders() {
        $.getJSON(App.ajaxUrl('team_leaders.php'), { action: 'options' })
            .done(function (response) {
                if (!response.success) {
                    App.showAlert('error', response.message || 'Unable to load super leaders.');
                    return;
                }

                const options = ['<option value="">Select super leader</option>'];
                response.data.super_leaders.forEach(function (row) {
                    options.push(`<option value="${row.id}">${App.escapeHtml(row.name)}</option>`);
                });
                $('#superLeaderId').html(options.join(''));
            })
            .fail(function (xhr) {
                App.showAlert('error', App.responseMessage(xhr, 'Unable to load super leaders.'));
            });
    }

    function resetForm() {
        $('#teamLeaderForm')[0].reset();
        $('#teamLeaderId').val('');
    }
});

