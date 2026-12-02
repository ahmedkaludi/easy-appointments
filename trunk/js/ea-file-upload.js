(function ($) {
    'use strict';

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function t(key, fallback) {
        if (typeof ea_settings !== 'undefined' && ea_settings[key]) {
            return ea_settings[key];
        }
        return fallback;
    }

    function showStatus($status, text, type) {
        $status
            .removeClass('is-error is-success is-loading')
            .addClass(type ? 'is-' + type : '')
            .html(text)
            .show();
    }

    function revalidateInput($input) {
        var $form = $input.closest('form');
        if ($form.length && typeof $form.validate === 'function' && $form.data('validator')) {
            $input.valid();
        }
    }

    $(document).on('change', '.ea-file-input', function () {
        var inputEl = this;
        var $input = $(this);
        var $wrap = $input.closest('.ea-file-upload-wrap');
        var $hidden = $wrap.find('.ea-file-value');
        var $status = $wrap.find('.ea-file-status');

        if (!inputEl.files || !inputEl.files.length) {
            $hidden.val('');
            $status.hide().empty();
            revalidateInput($input);
            return;
        }

        var file = inputEl.files[0];
        var allowedRaw = String($wrap.data('allowed') || 'pdf,jpg,jpeg,png,doc,docx');
        var allowedList = allowedRaw.split(',').map(function (ext) {
            return ext.trim().replace(/^\.+/, '').toLowerCase();
        }).filter(Boolean);

        var fileName = file.name || '';
        var ext = fileName.indexOf('.') !== -1 ? fileName.split('.').pop().toLowerCase() : '';

        if (allowedList.length && allowedList.indexOf(ext) === -1) {
            $input.val('');
            $hidden.val('');
            showStatus($status, escapeHtml(t('trans.file-invalid-type', 'Invalid file type. Allowed: %s').replace('%s', allowedList.join(', '))), 'error');
            revalidateInput($input);
            return;
        }

        var maxMb = parseInt($wrap.data('max-mb'), 10) || 5;
        if (maxMb < 1) {
            maxMb = 5;
        }
        if (file.size > maxMb * 1024 * 1024) {
            $input.val('');
            $hidden.val('');
            showStatus($status, escapeHtml(t('trans.file-too-large', 'File is too large. Maximum allowed size: %s MB').replace('%s', String(maxMb))), 'error');
            revalidateInput($input);
            return;
        }

        if (typeof ea_ajaxurl === 'undefined' || typeof ea_settings === 'undefined') {
            return;
        }

        var formData = new FormData();
        formData.append('action', 'ea_upload_custom_file');
        formData.append('check', ea_settings['check'] || '');
        formData.append('field_id', $wrap.data('field-id') || '');
        formData.append('file', file);

        $wrap.addClass('is-uploading');
        $input.prop('disabled', true);
        showStatus($status, escapeHtml(t('trans.file-uploading', 'Uploading file...')), 'loading');

        $.ajax({
            url: ea_ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json'
        }).done(function (res) {
            if (res && res.success && res.data && res.data.url) {
                $hidden.val(res.data.url).trigger('change');
                var removeLabel = escapeHtml(t('trans.file-remove', 'Remove'));
                var displayName = escapeHtml(res.data.name || fileName);
                showStatus(
                    $status,
                    '<span class="ea-file-name">' + displayName + '</span> ' +
                    '<button type="button" class="ea-file-remove">' + removeLabel + '</button>',
                    'success'
                );
            } else {
                var errMsg = (res && res.data && res.data.message) ? res.data.message : t('trans.file-upload-error', 'File upload failed. Please try again.');
                $input.val('');
                $hidden.val('');
                showStatus($status, escapeHtml(errMsg), 'error');
            }
        }).fail(function (xhr) {
            var errMsg = t('trans.file-upload-error', 'File upload failed. Please try again.');
            if (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
                errMsg = xhr.responseJSON.data.message;
            }
            $input.val('');
            $hidden.val('');
            showStatus($status, escapeHtml(errMsg), 'error');
        }).always(function () {
            $wrap.removeClass('is-uploading');
            $input.prop('disabled', false);
            revalidateInput($input);
        });
    });

    $(document).on('click', '.ea-file-remove', function (e) {
        e.preventDefault();
        var $wrap = $(this).closest('.ea-file-upload-wrap');
        var $input = $wrap.find('.ea-file-input');
        $input.val('');
        $wrap.find('.ea-file-value').val('').trigger('change');
        $wrap.find('.ea-file-status').hide().empty().removeClass('is-error is-success is-loading');
        revalidateInput($input);
    });
})(jQuery);
