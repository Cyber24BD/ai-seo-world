/**
 * SEO World AI — Bulk SEO Editor
 */
(function($) {
    'use strict';

    $(document).ready(function() {
        if (!$('#sw-bulk-save').length) {
            return;
        }

        const config  = window.seoWorldBulkData || {};
        const restUrl = config.restUrl || '/wp-json/seo-world/v1/';
        const nonce   = config.nonce || '';
        const i18n    = config.i18n || {};
        const $notice = $('#sw-bulk-notice');

        function setNotice(message, type) {
            $notice.removeClass('is-success is-error is-info').addClass(type ? 'is-' + type : '').text(message);
        }

        function setBusy(busy) {
            $('#sw-bulk-save, #sw-bulk-generate, #sw-bulk-generate-fields').prop('disabled', busy);
        }

        function selectedRows() {
            return $('.sw-bulk-check:checked').closest('tr[data-post-id]');
        }

        function rowFor(postId) {
            return $('tr[data-post-id="' + parseInt(postId, 10) + '"]');
        }

        function scoreClass(score) {
            if (score >= 80) return 'sw-score-good';
            if (score >= 50) return 'sw-score-ok';
            return 'sw-score-bad';
        }

        function updateRowScore($row, score) {
            score = parseInt(score, 10) || 0;
            const $badge = $row.find('.sw-bulk-score');
            $badge.removeClass('sw-score-good sw-score-ok sw-score-bad').addClass(scoreClass(score));
            $badge.find('strong').text(score > 0 ? score : '--');
        }

        function setRowStatus($row, text) {
            $row.find('.sw-bulk-row-status').text(text);
        }

        function errorMessage(xhr, fallback) {
            if (xhr && xhr.responseJSON) {
                if (xhr.responseJSON.message) return xhr.responseJSON.message;
                if (xhr.responseJSON.data && xhr.responseJSON.data.message) return xhr.responseJSON.data.message;
            }
            return fallback || (i18n.failed || 'Request failed.');
        }

        function post(action, payload) {
            return $.ajax({
                url: restUrl + action,
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify(payload),
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', nonce);
                }
            });
        }

        $('#sw-bulk-select-all').on('change', function() {
            $('.sw-bulk-check').prop('checked', $(this).is(':checked'));
        });

        $('.sw-bulk-check').on('change', function() {
            const total = $('.sw-bulk-check').length;
            const checked = $('.sw-bulk-check:checked').length;
            $('#sw-bulk-select-all').prop('checked', total > 0 && checked === total);
        });

        // Save selected rows
        $('#sw-bulk-save').on('click', function() {
            const $rows = selectedRows();
            if (!$rows.length) {
                setNotice(i18n.selectOne || 'Select at least one post.', 'error');
                return;
            }

            const items = $rows.map(function() {
                const $row = $(this);
                return {
                    post_id: parseInt($row.data('post-id'), 10),
                    title: $row.find('.sw-bulk-title').val(),
                    description: $row.find('.sw-bulk-description').val(),
                    focus_keyword: $row.find('.sw-bulk-keyword').val()
                };
            }).get();

            setBusy(true);
            setNotice(i18n.saving || 'Saving...', 'info');

            post('bulk/save', { items: items })
                .done(function(res) {
                    const updated = (res && res.updated) || [];
                    const failed = (res && res.failed) || [];

                    updated.forEach(function(item) {
                        const $row = rowFor(item.post_id);
                        setRowStatus($row, i18n.saved || 'Saved');
                        if (typeof item.score !== 'undefined') {
                            updateRowScore($row, item.score);
                        }
                    });
                    failed.forEach(function(item) {
                        const $row = rowFor(item.post_id);
                        setRowStatus($row, i18n.failedStatus || 'Failed');
                        if ($row.length) {
                            $row.attr('title', item.message || '');
                        }
                    });

                    let message = (i18n.saveSummary || 'Saved %1$d, failed %2$d.')
                        .replace('%1$d', updated.length)
                        .replace('%2$d', failed.length);
                    if (failed.length && failed[0].message) {
                        message += ' ' + failed[0].message;
                    }
                    setNotice(message, failed.length && !updated.length ? 'error' : (failed.length ? 'info' : 'success'));
                })
                .fail(function(xhr) {
                    setNotice(errorMessage(xhr, i18n.failed), 'error');
                })
                .always(function() {
                    setBusy(false);
                });
        });

        // Generate titles/descriptions for selected rows
        $('#sw-bulk-generate').on('click', function() {
            const $rows = selectedRows();
            if (!$rows.length) {
                setNotice(i18n.selectOne || 'Select at least one post.', 'error');
                return;
            }

            const ids = $rows.map(function() {
                return parseInt($(this).data('post-id'), 10);
            }).get();
            const fields = $('#sw-bulk-generate-fields').val() || 'both';

            setBusy(true);
            setNotice(i18n.generating || 'Generating with AI... This can take a few moments.', 'info');

            post('bulk/generate', { ids: ids, fields: fields })
                .done(function(res) {
                    const updated = (res && res.updated) || [];
                    const failed = (res && res.failed) || [];

                    updated.forEach(function(item) {
                        const $row = rowFor(item.post_id);
                        if (typeof item.title !== 'undefined') {
                            $row.find('.sw-bulk-title').val(item.title);
                        }
                        if (typeof item.description !== 'undefined') {
                            $row.find('.sw-bulk-description').val(item.description);
                        }
                        if (typeof item.score !== 'undefined') {
                            updateRowScore($row, item.score);
                        }
                        setRowStatus($row, i18n.generated || 'Generated');
                    });
                    failed.forEach(function(item) {
                        const $row = rowFor(item.post_id);
                        setRowStatus($row, i18n.failedStatus || 'Failed');
                        if ($row.length) {
                            $row.attr('title', item.message || '');
                        }
                    });

                    let message = (i18n.generateSummary || 'Generated %1$d, failed %2$d.')
                        .replace('%1$d', updated.length)
                        .replace('%2$d', failed.length);
                    if (failed.length && failed[0].message) {
                        message += ' ' + failed[0].message;
                    }
                    setNotice(message, failed.length && !updated.length ? 'error' : (failed.length ? 'info' : 'success'));
                })
                .fail(function(xhr) {
                    setNotice(errorMessage(xhr, i18n.failed), 'error');
                })
                .always(function() {
                    setBusy(false);
                });
        });
    });
})(jQuery);
