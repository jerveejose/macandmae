$(function () {
    const modal = new bootstrap.Modal(document.getElementById('roleModal'));

    const table = $('#rolesTable').DataTable({
        ajax: {
            url: App.ajaxUrl('roles.php'),
            type: 'GET',
            data: { action: 'list' },
            dataSrc: function (response) {
                if (!response.success) {
                    App.showAlert('error', response.message || 'Unable to load roles.');
                    return [];
                }

                return response.data;
            },
            error: function (xhr) {
                App.showAlert('error', App.responseMessage(xhr, 'Unable to load roles.'));
            }
        },
        columns: [
            { data: 'id' },
            {
                data: 'role',
                render: function (data) {
                    return App.escapeHtml(data);
                }
            },
            { data: 'user_count' },
            {
                data: null,
                orderable: false,
                searchable: false,
                className: 'text-end',
                render: function (row) {
                    return actions(row.id, 'role');
                }
            }
        ],
        order: [[1, 'asc']],
        responsive: true
    });

    $('#addRoleBtn').on('click', function () {
        resetForm();
        $('#roleModalTitle').text('Add Role');
        modal.show();
    });

    $('#rolesTable').on('click', '.edit-record', function () {
        $.getJSON(App.ajaxUrl('roles.php'), { action: 'get', id: $(this).data('id') })
            .done(function (response) {
                if (!response.success) {
                    App.showAlert('error', response.message || 'Unable to load role.');
                    return;
                }

                $('#roleRecordId').val(response.data.id);
                $('#roleName').val(response.data.role);
                $('#roleModalTitle').text('Edit Role');
                modal.show();
            })
            .fail(function (xhr) {
                App.showAlert('error', App.responseMessage(xhr, 'Unable to load role.'));
            });
    });

    $('#roleForm').on('submit', function (event) {
        event.preventDefault();
        saveForm($(this), $('#saveRoleBtn'), table, modal, 'roles.php');
    });

    $('#rolesTable').on('click', '.delete-record', function () {
        deleteRecord($(this).data('id'), table, 'roles.php', 'Delete role?');
    });

    function resetForm() {
        $('#roleForm')[0].reset();
        $('#roleRecordId').val('');
    }
});

