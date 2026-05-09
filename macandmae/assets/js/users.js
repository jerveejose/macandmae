$(function () {
    const modal = new bootstrap.Modal(document.getElementById('userModal'));

    loadRoles();

    const table = $('#usersTable').DataTable({
        ajax: {
            url: App.ajaxUrl('users.php'),
            type: 'GET',
            data: { action: 'list' },
            dataSrc: function (response) {
                if (!response.success) {
                    App.showAlert('error', response.message || 'Unable to load users.');
                    return [];
                }

                return response.data;
            },
            error: function (xhr) {
                App.showAlert('error', App.responseMessage(xhr, 'Unable to load users.'));
            }
        },
        columns: [
            { data: 'id' },
            {
                data: 'username',
                render: function (data) {
                    return App.escapeHtml(data);
                }
            },
            {
                data: 'role',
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
                    return actions(row.id, 'user');
                }
            }
        ],
        order: [[0, 'desc']],
        responsive: true
    });

    $('#addUserBtn').on('click', function () {
        resetForm();
        $('#password').prop('required', true);
        $('#userModalTitle').text('Add User');
        modal.show();
    });

    $('#usersTable').on('click', '.edit-record', function () {
        $.getJSON(App.ajaxUrl('users.php'), { action: 'get', id: $(this).data('id') })
            .done(function (response) {
                if (!response.success) {
                    App.showAlert('error', response.message || 'Unable to load user.');
                    return;
                }

                $('#userId').val(response.data.id);
                $('#username').val(response.data.username);
                $('#roleId').val(response.data.role_id);
                $('#password').val('').prop('required', false);
                $('#userModalTitle').text('Edit User');
                modal.show();
            })
            .fail(function (xhr) {
                App.showAlert('error', App.responseMessage(xhr, 'Unable to load user.'));
            });
    });

    $('#userForm').on('submit', function (event) {
        event.preventDefault();
        saveForm($(this), $('#saveUserBtn'), table, modal, 'users.php');
    });

    $('#usersTable').on('click', '.delete-record', function () {
        deleteRecord($(this).data('id'), table, 'users.php', 'Delete user?');
    });

    function loadRoles() {
        $.getJSON(App.ajaxUrl('users.php'), { action: 'options' })
            .done(function (response) {
                if (!response.success) {
                    App.showAlert('error', response.message || 'Unable to load roles.');
                    return;
                }

                const options = ['<option value="">Select role</option>'];
                response.data.roles.forEach(function (row) {
                    options.push(`<option value="${row.id}">${App.escapeHtml(row.role)}</option>`);
                });
                $('#roleId').html(options.join(''));
            })
            .fail(function (xhr) {
                App.showAlert('error', App.responseMessage(xhr, 'Unable to load roles.'));
            });
    }

    function resetForm() {
        $('#userForm')[0].reset();
        $('#userId').val('');
    }
});

