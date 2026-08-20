$(function () {
    const loginForm = $('#loginForm');
    if (loginForm.length) {
        loginForm.on('submit', function (e) {
            e.preventDefault();
            const formData = $(this).serialize();
            $.ajax({
                url: loginForm.data('action'),
                method: 'POST',
                data: formData,
                dataType: 'json'
            }).done(function (response) {
                if (response.success) {
                    window.location.href = response.redirect;
                    return;
                }
                showAlert('danger', response.message || 'Login failed.');
            }).fail(function (xhr) {
                const response = xhr.responseJSON || {};
                showAlert('danger', response.message || 'Login failed.');
            });
        });
    }

    $('[data-toggle-password]').on('click', function () {
        const target = $($(this).data('toggle-password'));
        const type = target.attr('type') === 'password' ? 'text' : 'password';
        target.attr('type', type);
        $(this).toggleClass('active');
    });

    $('[data-add-message]').on('click', function () {
        const container = $('#messageRows');
        const template = $('#messageTemplate').html();
        const index = container.children().length + 1;
        container.append(template.replace(/__INDEX__/g, index));
        renumberMessageRows();
    });

    $(document).on('click', '[data-remove-message]', function () {
        $(this).closest('.message-row').remove();
        renumberMessageRows();
    });

    $(document).on('click', '[data-confirm-delete]', function (e) {
        if (!confirm($(this).data('confirm-delete') || 'Delete this record?')) {
            e.preventDefault();
        }
    });

    $(document).on('click', '[data-apply-template]', function () {
        const title = String($(this).data('template-title') || '').trim();
        const messagesRaw = String($(this).attr('data-template-messages') || '[]');
        let messages = [];

        try {
            messages = JSON.parse(messagesRaw);
        } catch (error) {
            showAlert('danger', 'Template format is invalid.');
            return;
        }

        if (!Array.isArray(messages) || messages.length === 0) {
            showAlert('danger', 'Template has no messages.');
            return;
        }

        const titleInput = $('input[name="title"]');
        const hasExistingContent = titleInput.val().toString().trim() !== '' ||
            $('#messageRows textarea[name="message_text[]"]').filter(function () {
                return $(this).val().toString().trim() !== '';
            }).length > 0;

        if (hasExistingContent && !confirm('Apply template and replace current title/messages?')) {
            return;
        }

        titleInput.val(title);
        const container = $('#messageRows');
        const template = $('#messageTemplate').html();
        container.empty();

        messages.forEach(function (message, index) {
            const rowIndex = index + 1;
            container.append(template.replace(/__INDEX__/g, rowIndex));
            const row = container.children().last();
            row.find('textarea[name="message_text[]"]').val(String(message));
            row.find('[data-message-order]').val(rowIndex);
        });

        renumberMessageRows();
    });

    $(document).on('click', '[data-add-template-message]', function () {
        const messageText = String($(this).data('template-message') || '').trim();
        if (!messageText) {
            return;
        }

        const container = $('#messageRows');
        const firstEmpty = container.find('textarea[name="message_text[]"]').filter(function () {
            return $(this).val().toString().trim() === '';
        }).first();

        if (firstEmpty.length) {
            firstEmpty.val(messageText);
            return;
        }

        const template = $('#messageTemplate').html();
        const index = container.children().length + 1;
        container.append(template.replace(/__INDEX__/g, index));
        container.children().last().find('textarea[name="message_text[]"]').val(messageText);
        renumberMessageRows();
    });

    renumberMessageRows();
});

function renumberMessageRows() {
    $('#messageRows .message-row').each(function (index) {
        $(this).find('[data-message-order]').val(index + 1);
        $(this).find('.message-label').text('Message ' + (index + 1));
    });
}

function showAlert(type, message) {
    const alert = $('<div class="alert alert-' + type + ' alert-dismissible fade show" role="alert"></div>');
    alert.text(message);
    alert.append('<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>');
    $('#pageAlerts').html(alert);
}
