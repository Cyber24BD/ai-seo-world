/**
 * SEO World AI — Image Alt Text generator (media modal, attachment edit, audit screen).
 */
(function($) {
    'use strict';

    function getConfig() {
        return window.seoWorldAltData || {};
    }

    function getScope($btn) {
        return $btn.closest('.sw-alt-field, .sw-alt-row');
    }

    function getAttachmentId($scope, $btn) {
        const id = $scope.attr('data-attachment-id') || $btn.attr('data-attachment-id') || '';
        return parseInt(id, 10) || 0;
    }

    function errorMessage(xhr, config) {
        if (xhr && xhr.responseJSON) {
            if (xhr.responseJSON.message) return xhr.responseJSON.message;
            if (xhr.responseJSON.data && xhr.responseJSON.data.message) return xhr.responseJSON.data.message;
        }
        return (config.i18n && config.i18n.failed) || 'Request failed.';
    }

    function post(action, payload) {
        const config = getConfig();
        return $.ajax({
            url: (config.restUrl || '/wp-json/seo-world/v1/') + action,
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(payload),
            beforeSend: function(xhr) {
                xhr.setRequestHeader('X-WP-Nonce', config.nonce || '');
            }
        });
    }

    $(document).on('click', '.sw-alt-generate-btn', function(e) {
        e.preventDefault();
        const $btn = $(this);
        const $scope = getScope($btn);
        const config = getConfig();
        const i18n = config.i18n || {};
        const attachmentId = getAttachmentId($scope, $btn);
        if (!attachmentId) {
            return;
        }

        const $input = $scope.find('.sw-alt-text-input');
        const $status = $scope.find('.sw-alt-status');

        $btn.prop('disabled', true);
        $status.removeClass('is-error is-success').text(i18n.generating || 'Generating...');

        post('alt-text/generate', { attachment_id: attachmentId })
            .done(function(res) {
                if (res && res.success) {
                    $input.val(res.alt_text || '');
                    $status.removeClass('is-error').addClass('is-success').text(i18n.generated || 'Generated and saved.');
                } else {
                    $status.removeClass('is-success').addClass('is-error').text((res && res.message) || i18n.failed || 'Request failed.');
                }
            })
            .fail(function(xhr) {
                $status.removeClass('is-success').addClass('is-error').text(errorMessage(xhr, config));
            })
            .always(function() {
                $btn.prop('disabled', false);
            });
    });

    $(document).on('click', '.sw-alt-save-btn', function(e) {
        e.preventDefault();
        const $btn = $(this);
        const $scope = getScope($btn);
        const config = getConfig();
        const i18n = config.i18n || {};
        const attachmentId = getAttachmentId($scope, $btn);
        if (!attachmentId) {
            return;
        }

        const $input = $scope.find('.sw-alt-text-input');
        const $status = $scope.find('.sw-alt-status');

        $btn.prop('disabled', true);
        $status.removeClass('is-error is-success').text(i18n.saving || 'Saving...');

        post('alt-text/save', {
            attachment_id: attachmentId,
            alt_text: $input.val() || ''
        })
            .done(function(res) {
                if (res && res.success) {
                    $input.val(res.alt_text || '');
                    $status.removeClass('is-error').addClass('is-success').text(i18n.saved || 'Saved.');
                } else {
                    $status.removeClass('is-success').addClass('is-error').text((res && res.message) || i18n.failed || 'Request failed.');
                }
            })
            .fail(function(xhr) {
                $status.removeClass('is-success').addClass('is-error').text(errorMessage(xhr, config));
            })
            .always(function() {
                $btn.prop('disabled', false);
            });
    });
})(jQuery);
