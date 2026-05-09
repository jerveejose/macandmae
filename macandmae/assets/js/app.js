window.App = {
    ajaxUrl: function (file) {
        return `${window.APP_BASE_URL}/ajax/${file}`;
    },

    showAlert: function (icon, message) {
        Swal.fire({
            icon: icon,
            title: icon === 'success' ? 'Success' : 'Notice',
            text: message,
            timer: icon === 'success' ? 1500 : undefined,
            showConfirmButton: icon !== 'success'
        });
    },

    confirmDelete: function (title) {
        return Swal.fire({
            title: title,
            text: 'This action cannot be undone.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            confirmButtonText: 'Delete',
            cancelButtonText: 'Cancel'
        });
    },

    responseMessage: function (xhr, fallback) {
        if (xhr.responseJSON && xhr.responseJSON.message) {
            return xhr.responseJSON.message;
        }

        return fallback;
    },

    escapeHtml: function (value) {
        return String(value ?? '').replace(/[&<>"']/g, function (character) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[character];
        });
    },

    badge: function (value, color) {
        return `<span class="badge text-bg-${color}">${this.escapeHtml(value || '-')}</span>`;
    }
};

function actions(id, label) {
    return `
        <div class="btn-group btn-group-sm" role="group" aria-label="${App.escapeHtml(label)} actions">
            <button type="button" class="btn btn-outline-primary edit-record" data-id="${id}">Edit</button>
            <button type="button" class="btn btn-outline-danger delete-record" data-id="${id}">Delete</button>
        </div>
    `;
}

function saveForm($form, $button, table, modal, endpoint) {
    const originalText = $button.text();
    $button.prop('disabled', true).text('Saving...');

    $.ajax({
        url: App.ajaxUrl(endpoint),
        type: 'POST',
        data: $form.serialize(),
        dataType: 'json'
    })
        .done(function (response) {
            if (!response.success) {
                App.showAlert('error', response.message || 'Unable to save record.');
                return;
            }

            modal.hide();
            table.ajax.reload(null, false);
            App.showAlert('success', response.message);
        })
        .fail(function (xhr) {
            App.showAlert('error', App.responseMessage(xhr, 'Unable to save record.'));
        })
        .always(function () {
            $button.prop('disabled', false).text(originalText);
        });
}

function deleteRecord(id, table, endpoint, title) {
    App.confirmDelete(title).then(function (result) {
        if (!result.isConfirmed) {
            return;
        }

        $.ajax({
            url: App.ajaxUrl(endpoint),
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'delete',
                id: id
            }
        })
            .done(function (response) {
                if (!response.success) {
                    App.showAlert('error', response.message || 'Unable to delete record.');
                    return;
                }

                table.ajax.reload(null, false);
                App.showAlert('success', response.message);
            })
            .fail(function (xhr) {
                App.showAlert('error', App.responseMessage(xhr, 'Unable to delete record.'));
            });
    });
}
