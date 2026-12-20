/**
 * SEO World AI — Admin Dashboard Script
 */
(function($) {
    'use strict';

    $(document).ready(function() {
        const config = window.seoWorldAdminData || {};
        const restUrl = config.restUrl || '/wp-json/seo-world/v1/';
        const nonce   = config.nonce || '';

        // 1. Module Toggle Switcher
        $('.sw-module-toggle').on('change', function() {
            const $switch = $(this);
            const moduleId = $switch.data('module');
            const isChecked = $switch.is(':checked');
            const $card = $switch.closest('.sw-module-card');
            const $indicator = $card.find('.sw-status-indicator, .sw-status-text');

            $card.css('opacity', '0.5');

            $.ajax({
                url: restUrl + 'modules/toggle',
                method: 'POST',
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', nonce);
                },
                data: {
                    module_id: moduleId,
                    status: isChecked ? 1 : 0
                },
                success: function(res) {
                    $card.css('opacity', '1');
                    if (isChecked) {
                        $card.removeClass('inactive').addClass('active');
                        $indicator.removeClass('off').addClass('on').text('Enabled');
                    } else {
                        $card.removeClass('active').addClass('inactive');
                        $indicator.removeClass('on').addClass('off').text('Disabled');
                    }
                },
                error: function() {
                    $card.css('opacity', '1');
                    $switch.prop('checked', !isChecked);
                    alert('Failed to update module state.');
                }
            });
        });

        // 2. Dual-Slot Provider & Key Handlers
        function updateSlotBaseUrlVisibility(slot) {
            const provider = $('#' + slot + '_provider').val();
            const $row = $('#' + slot + '_base_url_row');
            const $input = $('#' + slot + '_base_url');
            if (['openrouter', 'openai', 'deepseek', 'anthropic', 'gemini'].indexOf(provider) !== -1) {
                $row.show();
                if (provider === 'openrouter') {
                    $input.attr('placeholder', 'https://openrouter.ai/api/v1');
                } else if (provider === 'deepseek') {
                    $input.attr('placeholder', 'https://api.deepseek.com');
                } else if (provider === 'anthropic') {
                    $input.attr('placeholder', 'https://api.anthropic.com/v1');
                } else if (provider === 'gemini') {
                    $input.attr('placeholder', 'https://generativelanguage.googleapis.com/v1beta');
                } else {
                    $input.attr('placeholder', 'https://api.openai.com/v1');
                }
            } else {
                $row.hide();
            }
        }

        function checkSameKeyCompatibility() {
            const primaryProv = $('#primary_provider').val();
            const backupProv = $('#backup_provider').val();
            const $sameKeyRow = $('#backup_same_key_row');
            const $credsWrap = $('#backup_credentials_wrap');
            const isSame = (primaryProv === backupProv);

            if (isSame) {
                $sameKeyRow.show();
                const isChecked = $('#backup_same_key').is(':checked');
                if (isChecked) {
                    $credsWrap.hide();
                } else {
                    $credsWrap.show();
                }
            } else {
                $sameKeyRow.hide();
                $credsWrap.show();
            }
        }

        $('#primary_provider').on('change', function() {
            const selected = $(this).val();
            $('#sw_ai_provider').val(selected);
            updateSlotBaseUrlVisibility('primary');
            checkSameKeyCompatibility();
            $('#secure-badge-primary').fadeOut(150);
        });

        $('#backup_provider').on('change', function() {
            updateSlotBaseUrlVisibility('backup');
            checkSameKeyCompatibility();
            $('#secure-badge-backup').fadeOut(150);
        });

        $('#backup_enabled').on('change', function() {
            const isEnabled = $(this).is(':checked');
            const $slot = $('#sw-slot-backup');
            const $fields = $('#sw-backup-fields');
            if (isEnabled) {
                $slot.removeClass('is-disabled').addClass('is-active');
                $fields.slideDown(200);
            } else {
                $slot.removeClass('is-active').addClass('is-disabled');
                $fields.slideUp(200);
            }
        });

        $('#backup_same_key').on('change', function() {
            checkSameKeyCompatibility();
        });

        // Initialize state on page load
        if ($('#primary_provider').length) {
            updateSlotBaseUrlVisibility('primary');
            updateSlotBaseUrlVisibility('backup');
            checkSameKeyCompatibility();
        }

        // Password Visibility Toggle for API Key fields
        $(document).on('click', '.sw-toggle-pw', function(e) {
            e.preventDefault();
            const $btn = $(this);
            const $input = $btn.siblings('input');
            const isPassword = $input.attr('type') === 'password';
            $input.attr('type', isPassword ? 'text' : 'password');
            $btn.toggleClass('is-visible', isPassword);
            $btn.attr('title', isPassword ? 'Hide Key' : 'Show Key');
        });

        // Helper: whether a saved server-side key exists for the given field/provider
        function hasStoredKey(selector, provider) {
            const $input = $(selector);
            if (!$input.length || $input.attr('data-has-key') !== '1') {
                return false;
            }
            const storedProvider = $input.attr('data-provider');
            return !storedProvider || !provider || storedProvider === provider;
        }

        // Helper: Extract current credentials for a slot
        function getSlotCredentials(slot) {
            if (slot === 'backup') {
                const primaryProv = $('#primary_provider').val();
                const backupProv = $('#backup_provider').val();
                const isSameKey = $('#backup_same_key').is(':checked') && (backupProv === primaryProv);
                if (isSameKey) {
                    return {
                        slot: 'backup',
                        provider: backupProv,
                        apiKey: ($('#primary_api_key').val() || '').trim(),
                        hasStoredKey: hasStoredKey('#primary_api_key', backupProv),
                        baseUrl: ($('#primary_base_url').val() || '').trim(),
                        model: ($('#backup_model').val() || '').trim()
                    };
                }
                return {
                    slot: 'backup',
                    provider: backupProv,
                    apiKey: ($('#backup_api_key').val() || '').trim(),
                    hasStoredKey: hasStoredKey('#backup_api_key', backupProv),
                    baseUrl: ($('#backup_base_url').val() || '').trim(),
                    model: ($('#backup_model').val() || '').trim()
                };
            }

            // Primary slot
            const provider = $('#primary_provider').val() || $('#sw_ai_provider').val() || 'openrouter';
            return {
                slot: 'primary',
                provider: provider,
                apiKey: ($('#primary_api_key').val() || '').trim(),
                hasStoredKey: hasStoredKey('#primary_api_key', provider),
                baseUrl: ($('#primary_base_url').val() || '').trim(),
                model: ($('#primary_model').val() || '').trim()
            };
        }

        // 3. Searchable Combobox Component Logic
        // Open/Close trigger
        $(document).on('click', '.sw-combobox-trigger', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const $combobox = $(this).closest('.sw-combobox');
            const isOpen = $combobox.hasClass('is-open');
            $('.sw-combobox').removeClass('is-open');
            if (!isOpen) {
                $combobox.addClass('is-open');
                const $search = $combobox.find('.sw-combobox-search-input');
                setTimeout(function() { $search.focus().select(); }, 50);
                updateComboboxCount($combobox);
            }
        });

        // Close on outside click
        $(document).on('click', function(e) {
            if (!$(e.target).closest('.sw-combobox').length) {
                $('.sw-combobox').removeClass('is-open');
            }
        });

        function updateComboboxCount($combobox) {
            const total = $combobox.find('.sw-combobox-option').length;
            const visible = $combobox.find('.sw-combobox-option:visible').length;
            const $countText = $combobox.find('.sw-combobox-count-text');
            if (total === visible) {
                $countText.text('Showing all ' + total + ' models');
            } else {
                $countText.text('Showing ' + visible + ' of ' + total + ' models');
            }
        }

        // Live Real-Time Search Filter
        $(document).on('input keyup', '.sw-combobox-search-input', function() {
            const $input = $(this);
            const query = ($input.val() || '').toLowerCase().trim();
            const $combobox = $input.closest('.sw-combobox');
            const $options = $combobox.find('.sw-combobox-option');
            let matched = 0;

            $options.each(function() {
                const $opt = $(this);
                const val = ($opt.data('value') || '').toString().toLowerCase();
                const text = ($opt.data('text') || $opt.text() || '').toLowerCase();
                if (!query || val.indexOf(query) !== -1 || text.indexOf(query) !== -1) {
                    $opt.show();
                    matched++;
                } else {
                    $opt.hide();
                }
            });

            let $noResults = $combobox.find('.sw-combobox-no-results');
            if (matched === 0) {
                if (!$noResults.length) {
                    $combobox.find('.sw-combobox-list').append('<div class="sw-combobox-no-results">No models found matching "' + $('<div>').text(query).html() + '"</div>');
                } else {
                    $noResults.show().text('No models found matching "' + query + '"');
                }
            } else if ($noResults.length) {
                $noResults.hide();
            }

            updateComboboxCount($combobox);
        });

        // Select an option
        $(document).on('click', '.sw-combobox-option', function(e) {
            e.preventDefault();
            const $opt = $(this);
            const val = $opt.data('value');
            const $combobox = $opt.closest('.sw-combobox');
            const targetSelector = $combobox.data('target');
            const slot = $combobox.data('slot') || 'primary';

            $(targetSelector).val(val).trigger('change');
            $combobox.find('.sw-combobox-selected-text').text(val);
            $combobox.find('.sw-combobox-option').removeClass('is-selected');
            $opt.addClass('is-selected');
            $combobox.removeClass('is-open');

            // Quick handshake verification
            runSlotConnectionVerification(slot, val);
        });

        // Custom Model ID Apply
        $(document).on('click', '.sw-combobox-custom-apply', function(e) {
            e.preventDefault();
            const $box = $(this).closest('.sw-combobox-custom-box');
            const $combobox = $(this).closest('.sw-combobox');
            const customVal = ($box.find('.sw-combobox-custom-input').val() || '').trim();
            if (!customVal) return;

            const targetSelector = $combobox.data('target');
            const slot = $combobox.data('slot') || 'primary';

            $(targetSelector).val(customVal).trigger('change');
            $combobox.find('.sw-combobox-selected-text').text(customVal);

            // Add or select existing in list
            let $existing = $combobox.find('.sw-combobox-option[data-value="' + customVal + '"]');
            $combobox.find('.sw-combobox-option').removeClass('is-selected');
            if ($existing.length) {
                $existing.addClass('is-selected');
            } else {
                const $newOpt = $('<div class="sw-combobox-option is-selected"></div>')
                    .attr('data-value', customVal)
                    .attr('data-text', customVal)
                    .html('<span class="sw-opt-name">' + $('<div>').text(customVal).html() + '</span><span class="sw-opt-id">' + $('<div>').text(customVal).html() + '</span>');
                $combobox.find('.sw-combobox-list').prepend($newOpt);
            }

            $combobox.removeClass('is-open');
            runSlotConnectionVerification(slot, customVal);
        });

        // Enter key in custom input applies model
        $(document).on('keypress', '.sw-combobox-custom-input', function(e) {
            if (e.which === 13) {
                e.preventDefault();
                $(this).siblings('.sw-combobox-custom-apply').click();
            }
        });

        // 4. Dynamic Fetch Models Handler (Primary & Backup)
        $(document).on('click', '.sw-btn-fetch-models', function(e) {
            e.preventDefault();
            const $btn = $(this);
            const slot = $btn.data('slot') || 'primary';
            const creds = getSlotCredentials(slot);
            const $status = $('#fetch-status-' + slot);
            const $combobox = $('#sw-combobox-' + slot);

            if (!creds.apiKey && !creds.hasStoredKey) {
                $status.html(
                    '<div style="display:inline-flex; align-items:center; gap:6px; padding:6px 12px; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; margin-top:6px; color:#991b1b; font-size:12.5px; font-weight:500;">' +
                    '<span class="dashicons dashicons-warning" style="font-size:15px; width:15px; height:15px;"></span>' +
                    '<span>Please enter an API Secret Key first before fetching remote models.</span>' +
                    '</div>'
                );
                if (slot === 'primary' || !$('#backup_same_key').is(':checked')) {
                    $('#' + slot + '_api_key').focus();
                } else {
                    $('#primary_api_key').focus();
                }
                return;
            }

            const originalBtnHtml = $btn.html();
            $btn.prop('disabled', true).html('<span class="dashicons dashicons-update sw-spin" style="font-size:13px; width:13px; height:13px; margin-right:4px;"></span> <span>Fetching Models...</span>');

            $status.html(
                '<div style="display:inline-flex; align-items:center; gap:8px; padding:7px 14px; background:#f4f4f5; border:1px solid #e4e4e7; border-radius:6px; margin-top:8px; color:#18181b; font-size:12.5px;">' +
                '<span class="dashicons dashicons-update sw-spin" style="font-size:14px; width:14px; height:14px; color:#18181b;"></span>' +
                '<span>Connecting to <strong>' + creds.provider.toUpperCase() + '</strong> API catalog and loading remote models...</span>' +
                '</div>'
            );

            $.ajax({
                url: restUrl + 'settings/fetch-models',
                method: 'POST',
                timeout: 18000,
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', nonce);
                },
                data: {
                    provider: creds.provider,
                    slot: creds.slot,
                    api_key: creds.apiKey,
                    base_url: creds.baseUrl
                },
                success: function(res) {
                    $btn.prop('disabled', false).html(originalBtnHtml);

                    if (res.success && res.models && res.models.length > 0) {
                        const currentVal = $(creds.slot === 'primary' ? '#primary_model' : '#backup_model').val();
                        const $list = $combobox.find('.sw-combobox-list');
                        $list.empty();

                        let foundCurrent = false;
                        res.models.forEach(function(m) {
                            const isSelected = (m.id === currentVal);
                            if (isSelected) foundCurrent = true;
                            const $opt = $('<div class="sw-combobox-option"></div>')
                                .attr('data-value', m.id)
                                .attr('data-text', m.name || m.id)
                                .toggleClass('is-selected', isSelected)
                                .html('<span class="sw-opt-name">' + $('<div>').text(m.name || m.id).html() + '</span><span class="sw-opt-id">' + $('<div>').text(m.id).html() + '</span>');
                            $list.append($opt);
                        });

                        updateComboboxCount($combobox);

                        $status.html(
                            '<div style="display:inline-flex; align-items:center; gap:8px; padding:7px 14px; background:#f0fdf4; border:1px solid #bbf7d0; border-radius:6px; margin-top:8px; color:#166534; font-size:12.5px; font-weight:600;">' +
                            '<span class="dashicons dashicons-yes-alt" style="font-size:15px; width:15px; height:15px; color:#16a34a;"></span>' +
                            '<span>' + res.models.length + ' remote models loaded! Click to search & select your model.</span>' +
                            '</div>'
                        );

                        // Automatically open combobox and focus search
                        $combobox.addClass('is-open');
                        setTimeout(function() {
                            $combobox.find('.sw-combobox-search-input').focus();
                        }, 100);
                    } else {
                        $status.html(
                            '<div style="display:inline-flex; align-items:center; gap:8px; padding:7px 14px; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; margin-top:8px; color:#991b1b; font-size:12.5px; font-weight:500;">' +
                            '<span class="dashicons dashicons-warning" style="font-size:15px; width:15px; height:15px; color:#dc2626;"></span>' +
                            '<span>' + (res.message || 'Failed to fetch models from endpoint.') + '</span>' +
                            '</div>'
                        );
                    }
                },
                error: function(xhr) {
                    $btn.prop('disabled', false).html(originalBtnHtml);
                    const errMsg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Network error or invalid endpoint.';
                    $status.html(
                        '<div style="display:inline-flex; align-items:center; gap:8px; padding:7px 14px; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; margin-top:8px; color:#991b1b; font-size:12.5px; font-weight:500;">' +
                        '<span class="dashicons dashicons-warning" style="font-size:15px; width:15px; height:15px; color:#dc2626;"></span>' +
                        '<span>' + errMsg + '</span>' +
                        '</div>'
                    );
                }
            });
        });

        // 5. Connection Verification Worker Function
        function runSlotConnectionVerification(slot, modelOverride) {
            const creds = getSlotCredentials(slot);
            const targetModel = modelOverride || creds.model;
            const $btn = $('#sw-btn-test-' + slot);
            const $result = $('#test-result-' + slot);
            const $badge = $('#secure-badge-' + slot);

            if (!creds.apiKey && !creds.hasStoredKey) {
                $result.html(
                    '<div style="display:inline-flex; align-items:center; gap:6px; padding:6px 12px; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; margin-top:6px; color:#991b1b; font-size:12.5px; font-weight:500;">' +
                    '<span class="dashicons dashicons-warning" style="font-size:14px; width:14px; height:14px;"></span>' +
                    '<span>Please enter an API Secret Key first.</span>' +
                    '</div>'
                );
                $badge.fadeOut(150);
                return;
            }

            if (!targetModel) {
                $result.html(
                    '<div style="display:inline-flex; align-items:center; gap:6px; padding:6px 12px; background:#fffbeb; border:1px solid #fef3c7; border-radius:6px; margin-top:6px; color:#92400e; font-size:12.5px; font-weight:500;">' +
                    '<span class="dashicons dashicons-info" style="font-size:14px; width:14px; height:14px;"></span>' +
                    '<span>Please select a model to verify connection.</span>' +
                    '</div>'
                );
                $badge.fadeOut(150);
                return;
            }

            $btn.prop('disabled', true).html('<span class="dashicons dashicons-update sw-spin" style="font-size:12px; width:12px; height:12px;"></span> Verifying...');

            $badge.html(
                '<span class="sw-live-dot" style="background:#3b82f6; margin-right:5px; display:inline-block;"></span>' +
                '<span>Verifying Connection...</span>'
            ).css({
                'display': 'inline-flex',
                'align-items': 'center',
                'background': '#eff6ff',
                'color': '#1d4ed8',
                'border': '1px solid #bfdbfe'
            }).fadeIn(150);

            $result.html(
                '<div style="display:inline-flex; align-items:center; gap:8px; padding:7px 14px; background:#eff6ff; border:1px solid #bfdbfe; border-radius:6px; margin-top:6px; color:#1e40af; font-size:12.5px; font-weight:500;">' +
                '<span class="dashicons dashicons-update sw-spin" style="font-size:14px; width:14px; height:14px; color:#2563eb;"></span>' +
                '<span>Dispatching handshake test prompt to <strong>' + targetModel + '</strong>...</span>' +
                '</div>'
            );

            $.ajax({
                url: restUrl + 'settings/test-connection',
                method: 'POST',
                timeout: 18000,
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', nonce);
                },
                data: {
                    provider: creds.provider,
                    slot: creds.slot,
                    api_key: creds.apiKey,
                    base_url: creds.baseUrl,
                    model: targetModel
                },
                success: function(res) {
                    $btn.prop('disabled', false).html('<span class="dashicons dashicons-update"></span> ' + (slot === 'backup' ? 'Test Backup Connection' : 'Test Connection'));
                    if (res.success) {
                        $badge.html(
                            '<span class="sw-live-dot" style="background:#22c55e; margin-right:5px; display:inline-block; box-shadow:0 0 8px #22c55e;"></span>' +
                            '<span>' + (slot === 'backup' ? 'Backup Ready' : 'Connection Ready') + '</span>'
                        ).css({
                            'background': '#f0fdf4',
                            'color': '#166534',
                            'border': '1px solid #bbf7d0'
                        }).fadeIn(250);

                        $result.html(
                            '<div style="display:inline-flex; align-items:center; gap:8px; padding:7px 14px; background:#f0fdf4; border:1px solid #bbf7d0; border-radius:6px; margin-top:6px; color:#166534; font-size:12.5px; font-weight:600;">' +
                            '<span class="dashicons dashicons-yes-alt" style="font-size:16px; width:16px; height:16px; color:#16a34a;"></span>' +
                            '<span>Connection Verified! ' + (res.message || 'Model responded successfully.') + '</span>' +
                            '</div>'
                        );
                    } else {
                        $badge.fadeOut(150);
                        $result.html(
                            '<div style="display:inline-flex; align-items:center; gap:8px; padding:7px 14px; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; margin-top:6px; color:#991b1b; font-size:12.5px; font-weight:500;">' +
                            '<span class="dashicons dashicons-warning" style="font-size:16px; width:16px; height:16px; color:#dc2626;"></span>' +
                            '<span>Connection failed: ' + (res.message || 'Endpoint rejected test request.') + '</span>' +
                            '</div>'
                        );
                    }
                },
                error: function(xhr) {
                    $btn.prop('disabled', false).html('<span class="dashicons dashicons-update"></span> ' + (slot === 'backup' ? 'Test Backup Connection' : 'Test Connection'));
                    $badge.fadeOut(150);
                    const errMsg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Connection error.';
                    $result.html(
                        '<div style="display:inline-flex; align-items:center; gap:8px; padding:7px 14px; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; margin-top:6px; color:#991b1b; font-size:12.5px; font-weight:500;">' +
                        '<span class="dashicons dashicons-warning" style="font-size:16px; width:16px; height:16px; color:#dc2626;"></span>' +
                        '<span>✕ ' + errMsg + '</span>' +
                        '</div>'
                    );
                }
            });
        }

        // Test connection button clicks in settings
        $(document).on('click', '#sw-btn-test-primary, #sw-btn-test-backup', function(e) {
            e.preventDefault();
            const slot = $(this).data('slot') || 'primary';
            runSlotConnectionVerification(slot);
        });

        // Dashboard Live Test Ping Handler
        $(document).on('click', '.sw-dash-test-btn', function(e) {
            e.preventDefault();
            const $btn = $(this);
            const slot = $btn.data('slot') || 'primary';
            const provider = $btn.data('provider');
            const model = $btn.data('model');
            const $statusBadge = $('#dash-status-' + slot);
            const $result = $('#dash-result-' + slot);

            const origHtml = $btn.html();
            $btn.prop('disabled', true).html('<span class="dashicons dashicons-update sw-spin" style="font-size:12px; width:12px; height:12px;"></span>');

            const startTime = new Date().getTime();

            $.ajax({
                url: restUrl + 'settings/test-connection',
                method: 'POST',
                timeout: 18000,
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', nonce);
                },
                data: {
                    provider: provider,
                    model: model
                },
                success: function(res) {
                    $btn.prop('disabled', false).html(origHtml);
                    const elapsed = (new Date().getTime()) - startTime;
                    if (res.success) {
                        $statusBadge.html(
                            '<span class="sw-live-dot" style="width:7px; height:7px; background:#22c55e;"></span>' +
                            '<span>Operational (' + elapsed + 'ms)</span>'
                        ).css('color', '#166534');
                        $result.html('<span style="color:#16a34a; font-size:11.5px; margin-left:6px;">✓ Verified</span>').fadeIn().delay(3000).fadeOut();
                    } else {
                        $statusBadge.html(
                            '<span class="sw-live-dot" style="width:7px; height:7px; background:#dc2626;"></span>' +
                            '<span>Failing</span>'
                        ).css('color', '#dc2626');
                        $result.html('<span style="color:#dc2626; font-size:11.5px; margin-left:6px;" title="' + $('<div>').text(res.message || 'Failed').html() + '">✕ Failed</span>').fadeIn();
                    }
                },
                error: function() {
                    $btn.prop('disabled', false).html(origHtml);
                    $statusBadge.html(
                        '<span class="sw-live-dot" style="width:7px; height:7px; background:#dc2626;"></span>' +
                        '<span>Offline</span>'
                    ).css('color', '#dc2626');
                    $result.html('<span style="color:#dc2626; font-size:11.5px; margin-left:6px;">✕ Error</span>').fadeIn();
                }
            });
        });

        // 4. Sub Navigation Tabs (Redirects & 404)
        $('.sw-tabs-nav .sw-tab-btn').on('click', function() {
            const tabId = $(this).data('tab');
            $('.sw-tabs-nav .sw-tab-btn').removeClass('active');
            $(this).addClass('active');
            $('.sw-tab-content').removeClass('active');
            $('#' + tabId).addClass('active');
        });

        // 5. Add New Redirect Form
        $('#sw-form-add-redirect').on('submit', function(e) {
            e.preventDefault();
            const source = $('#sw_new_source').val();
            const target = $('#sw_new_target').val();
            const code   = $('#sw_new_code').val();

            $.ajax({
                url: restUrl + 'redirects/save',
                method: 'POST',
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', nonce);
                },
                data: {
                    source_url: source,
                    target_url: target,
                    redirect_code: code
                },
                success: function(res) {
                    if (res.success) {
                        location.reload();
                    } else {
                        alert('Could not save redirect.');
                    }
                },
                error: function(err) {
                    alert('Error saving redirect.');
                }
            });
        });

        // 6. Delete Redirect
        $(document).on('click', '.sw-btn-delete-redirect', function() {
            if (!confirm('Are you sure you want to delete this redirect?')) {
                return;
            }
            const $btn = $(this);
            const id = $btn.data('id');

            $.ajax({
                url: restUrl + 'redirects/delete',
                method: 'POST',
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', nonce);
                },
                data: { id: id },
                success: function(res) {
                    if (res.success) {
                        $('#row-redirect-' + id).fadeOut(300, function() { $(this).remove(); });
                    }
                }
            });
        });

        // 7. Clear 404 Logs
        $('#sw-btn-clear-404').on('click', function() {
            if (!confirm('Are you sure you want to clear all 404 logs?')) {
                return;
            }
            $.ajax({
                url: restUrl + '404-logs/clear',
                method: 'POST',
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', nonce);
                },
                success: function(res) {
                    if (res.success) {
                        $('#sw-table-404 tbody').html('<tr><td colspan="5">Zero 404 errors recorded!</td></tr>');
                    }
                }
            });
        });

        // 8. 404 Quick Redirect Button
        $(document).on('click', '.sw-btn-redirect-404', function() {
            const url = $(this).data('url');
            $('.sw-tabs-nav .sw-tab-btn[data-tab="tab-redirects"]').click();
            $('#sw_new_source').val(url).focus();
        });

        // 9. Instant Indexing Manual Submit
        $('#sw-form-instant-indexing').on('submit', function(e) {
            e.preventDefault();
            const urlsRaw = $('#sw_index_urls').val().trim();
            const engine  = $('input[name="sw_index_engine"]:checked').val();
            const $result = $('#sw-indexing-result');
            const $btn    = $('#sw-btn-submit-indexing');

            if (!urlsRaw) return;

            const urls = urlsRaw.split('\n').map(u => u.trim()).filter(Boolean);

            $btn.prop('disabled', true).text('Sending to Search Engines...');
            $result.hide();

            $.ajax({
                url: restUrl + 'instant-indexing/submit',
                method: 'POST',
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', nonce);
                },
                data: {
                    urls: urls,
                    engine: engine
                },
                success: function(res) {
                    $btn.prop('disabled', false).html('<span class="dashicons dashicons-airplane"></span> Submit to Search Engines Now');
                    $result.show().html('<div class="notice notice-success inline" style="margin:0; padding:10px;"><p><strong>' + (res.message || 'Submission successful!') + '</strong></p></div>');
                },
                error: function(xhr) {
                    $btn.prop('disabled', false).html('<span class="dashicons dashicons-airplane"></span> Submit to Search Engines Now');
                    const err = xhr.responseJSON ? xhr.responseJSON.message : 'Error sending submission.';
                    $result.show().html('<div class="notice notice-error inline" style="margin:0; padding:10px;"><p>' + err + '</p></div>');
                }
            });
        });

        // 7. 1-Click Migration Wizard Batch Runner
        let currentMigrationSource = '';

        $('.sw-start-migration-btn').on('click', function(e) {
            e.preventDefault();
            const $btn = $(this);
            const source = $btn.data('source');
            currentMigrationSource = source;

            const importPosts     = $('#sw_' + source + '_scope_posts').is(':checked');
            const importRedirects = $('#sw_' + source + '_scope_redirects').is(':checked');
            const importSettings  = $('#sw_' + source + '_scope_settings').is(':checked');
            const isSafeMode      = $('#sw_' + source + '_safe_mode').is(':checked');
            const totalPosts      = parseInt($btn.data('total-posts'), 10) || 0;

            if (!importPosts && !importRedirects && !importSettings) {
                alert('Please select at least one data category to migrate.');
                return;
            }

            if (!confirm('Are you ready to begin the migration from ' + (source === 'yoast' ? 'Yoast SEO' : 'Rank Math') + '?')) {
                return;
            }

            // UI Prep
            $('.sw-start-migration-btn').prop('disabled', true);
            const $progressCard = $('#sw-migration-progress-card');
            const $progressBar  = $('#sw-migration-progress-bar');
            const $progressPct  = $('#sw-progress-percentage-pill');
            const $logBox       = $('#sw-migration-log-box');
            const $successBox   = $('#sw-migration-success-box');

            $progressCard.slideDown(300);
            $('html, body').animate({ scrollTop: $progressCard.offset().top - 40 }, 400);

            $logBox.html('<div style="color:#71717a;">[SYSTEM] Starting ' + source.toUpperCase() + ' migration session...</div>');
            $successBox.hide();
            $progressBar.css('width', '5%');
            $progressPct.text('5%');

            // Build Step Queue
            const queue = [];
            if (importPosts && totalPosts > 0) {
                queue.push({ step: 'posts', total: totalPosts });
            } else if (importPosts) {
                // Try batch even if estimate was 0 (might be uncounted)
                queue.push({ step: 'posts', total: 50 });
            }
            if (importRedirects) queue.push({ step: 'redirects', total: 1 });
            if (importSettings)  queue.push({ step: 'settings', total: 1 });

            let queueIndex = 0;
            let currentOffset = 0;

            function appendLog(msg, color) {
                const style = color ? ' style="color:' + color + ';"' : '';
                $logBox.append('<div' + style + '>> ' + msg + '</div>');
                $logBox.scrollTop($logBox[0].scrollHeight);
            }

            function processQueue() {
                if (queueIndex >= queue.length) {
                    // All Completed!
                    $progressBar.css('width', '100%');
                    $progressPct.text('100%');
                    appendLog('All migration tasks completed successfully!', '#22c55e');
                    $successBox.slideDown(300);
                    $('.sw-start-migration-btn').prop('disabled', false);
                    return;
                }

                const currentItem = queue[queueIndex];

                if (currentItem.step === 'posts') {
                    appendLog('Batch importing posts metadata (Offset: ' + currentOffset + ')...', '#38bdf8');
                    
                    $.ajax({
                        url: restUrl + 'migration/batch',
                        method: 'POST',
                        beforeSend: function(xhr) { xhr.setRequestHeader('X-WP-Nonce', nonce); },
                        data: {
                            source: source,
                            step: 'posts',
                            offset: currentOffset,
                            limit: 50,
                            safe_mode: isSafeMode ? 1 : 0
                        },
                        success: function(res) {
                            if (res.logs && res.logs.length) {
                                res.logs.forEach(function(l) { appendLog(l); });
                            }

                            if (!res.done && res.next_offset) {
                                currentOffset = res.next_offset;
                                const calculatedPct = Math.min(80, Math.round((currentOffset / (currentItem.total || currentOffset + 50)) * 75) + 5);
                                $progressBar.css('width', calculatedPct + '%');
                                $progressPct.text(calculatedPct + '%');
                                setTimeout(processQueue, 250);
                            } else {
                                appendLog('Finished importing post metadata.', '#22c55e');
                                queueIndex++;
                                currentOffset = 0;
                                $progressBar.css('width', '80%');
                                $progressPct.text('80%');
                                setTimeout(processQueue, 300);
                            }
                        },
                        error: function(err) {
                            appendLog('Error importing posts batch: ' + (err.responseJSON ? err.responseJSON.message : 'Server timeout'), '#ef4444');
                            queueIndex++;
                            processQueue();
                        }
                    });
                } else if (currentItem.step === 'redirects') {
                    appendLog('Importing 301/302 redirection rules...', '#38bdf8');
                    
                    $.ajax({
                        url: restUrl + 'migration/batch',
                        method: 'POST',
                        beforeSend: function(xhr) { xhr.setRequestHeader('X-WP-Nonce', nonce); },
                        data: {
                            source: source,
                            step: 'redirects',
                            safe_mode: isSafeMode ? 1 : 0
                        },
                        success: function(res) {
                            if (res.logs && res.logs.length) {
                                res.logs.forEach(function(l) { appendLog(l); });
                            }
                            appendLog('Redirection rules migrated successfully.', '#22c55e');
                            queueIndex++;
                            $progressBar.css('width', '90%');
                            $progressPct.text('90%');
                            setTimeout(processQueue, 300);
                        },
                        error: function(err) {
                            appendLog('Error importing redirects.', '#ef4444');
                            queueIndex++;
                            processQueue();
                        }
                    });
                } else if (currentItem.step === 'settings') {
                    appendLog('Importing webmaster verification keys...', '#38bdf8');
                    
                    $.ajax({
                        url: restUrl + 'migration/batch',
                        method: 'POST',
                        beforeSend: function(xhr) { xhr.setRequestHeader('X-WP-Nonce', nonce); },
                        data: {
                            source: source,
                            step: 'settings',
                            safe_mode: isSafeMode ? 1 : 0
                        },
                        success: function(res) {
                            if (res.logs && res.logs.length) {
                                res.logs.forEach(function(l) { appendLog(l); });
                            }
                            appendLog('Webmaster verification settings imported.', '#22c55e');
                            queueIndex++;
                            $progressBar.css('width', '98%');
                            $progressPct.text('98%');
                            setTimeout(processQueue, 300);
                        },
                        error: function(err) {
                            appendLog('Error importing settings.', '#ef4444');
                            queueIndex++;
                            processQueue();
                        }
                    });
                }
            }

            processQueue();
        });

        // 8. Legacy Plugin Deactivation Action
        $('#sw-btn-deactivate-legacy').on('click', function(e) {
            e.preventDefault();
            const $btn = $(this);
            const $txt = $('#sw-deactivate-text');

            if (!confirm('Are you sure you want to deactivate the legacy SEO plugin? This is recommended to avoid duplicate meta tags.')) {
                return;
            }

            $btn.prop('disabled', true);
            $txt.text('Deactivating...');

            $.ajax({
                url: restUrl + 'migration/deactivate',
                method: 'POST',
                beforeSend: function(xhr) { xhr.setRequestHeader('X-WP-Nonce', nonce); },
                data: { source: currentMigrationSource },
                success: function(res) {
                    if (res.success) {
                        $txt.text('Legacy Plugin Deactivated ✓');
                        $btn.css({'background': '#22c55e', 'color': '#fff', 'border-color': '#22c55e'});
                    } else {
                        $txt.text('Legacy Plugin Inactive or Already Deactivated');
                    }
                },
                error: function() {
                    $btn.prop('disabled', false);
                    $txt.text('Deactivate Legacy Plugin');
                    alert('Could not deactivate legacy plugin automatically. You can deactivate it from the WordPress Plugins screen.');
                }
            });
        });

        // 9. Analytics: Refresh Google Search Console Data
        $('#sw-btn-refresh-gsc').on('click', function(e) {
            e.preventDefault();
            const $btn = $(this);
            $btn.prop('disabled', true).text('Refreshing...');

            $.ajax({
                url: restUrl + 'analytics/refresh',
                method: 'POST',
                beforeSend: function(xhr) { xhr.setRequestHeader('X-WP-Nonce', nonce); },
                success: function(res) {
                    location.reload();
                },
                error: function() {
                    $btn.prop('disabled', false).text('Refresh Data');
                    alert('Could not refresh Search Console data. Please check your credentials.');
                }
            });
        });

        // 10. Analytics: Test Bing Webmaster API Key
        $('#sw-btn-test-bing').on('click', function(e) {
            e.preventDefault();
            const $btn = $(this);
            const key = $('#sw_bing_api_key_input').val();
            const hasSavedKey = $('#sw_bing_api_key_input').attr('data-has-key') === '1';
            const $res = $('#sw-bing-test-result');

            if (!key && !hasSavedKey) {
                alert('Please enter a Bing Webmaster API Key.');
                return;
            }

            $btn.prop('disabled', true).text('Testing...');
            $res.text('').css('color', '#52525b');

            $.ajax({
                url: restUrl + 'analytics/test-bing',
                method: 'POST',
                beforeSend: function(xhr) { xhr.setRequestHeader('X-WP-Nonce', nonce); },
                data: { api_key: key },
                success: function(res) {
                    $btn.prop('disabled', false).text('Test');
                    if (res.success) {
                        $res.text('✓ ' + res.message).css('color', '#16a34a');
                    } else {
                        $res.text('✕ ' + res.message).css('color', '#dc2626');
                    }
                },
                error: function(xhr) {
                    $btn.prop('disabled', false).text('Test');
                    $res.text('✕ Connection error testing Bing API.').css('color', '#dc2626');
                }
            });
        });

        // 11. Keyword Tracker: Helpers
        function escapeHtml(value) {
            return $('<div>').text(value === null || value === undefined ? '' : String(value)).html();
        }

        function escapeAttr(value) {
            return escapeHtml(value).replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        }

        function renderKeywordResearch(data, $container) {
            const keywords = data.keywords || [];
            let html = '<div class="sw-table-wrapper"><table class="sw-clean-table"><thead><tr>';
            html += '<th>Keyword</th><th>Intent</th><th>Volume</th><th>Difficulty</th><th>Cluster</th><th>Suggested Title</th><th>Action</th>';
            html += '</tr></thead><tbody>';

            if (!keywords.length) {
                html += '<tr><td colspan="7" style="text-align:center; padding:24px; color:#71717a;">No keywords returned.</td></tr>';
            } else {
                keywords.forEach(function(item) {
                    html += '<tr>';
                    html += '<td><strong>' + escapeHtml(item.keyword) + '</strong></td>';
                    html += '<td>' + escapeHtml(item.intent) + '</td>';
                    html += '<td>' + escapeHtml(item.volume_estimate) + '</td>';
                    html += '<td>' + escapeHtml(item.difficulty) + '</td>';
                    html += '<td>' + escapeHtml(item.cluster) + '</td>';
                    html += '<td>' + escapeHtml(item.suggested_title) + '</td>';
                    html += '<td><button type="button" class="sw-btn-secondary sw-btn-track-keyword" data-keyword="' + escapeAttr(item.keyword) + '" style="padding:4px 10px; font-size:12px;">+ Track</button></td>';
                    html += '</tr>';
                });
            }

            html += '</tbody></table></div>';

            if (data.lsi_terms && data.lsi_terms.length) {
                html += '<div style="margin-top:16px;"><strong style="font-size:13px;">LSI Terms:</strong><div style="display:flex; flex-wrap:wrap; gap:8px; margin-top:8px;">';
                data.lsi_terms.forEach(function(term) {
                    html += '<span class="sw-tag-pill">' + escapeHtml(term) + '</span>';
                });
                html += '</div></div>';
            }

            $container.html(html);
        }

        // 12. Keyword Tracker: AI Research
        $('#sw-form-kw-research').on('submit', function(e) {
            e.preventDefault();
            const seed = ($('#sw_kw_seed').val() || '').trim();
            const $btn = $('#sw-btn-kw-research');
            const $status = $('#sw-kw-research-status');
            const $results = $('#sw-kw-research-results');

            if (!seed) {
                return;
            }

            $btn.prop('disabled', true);
            $status.text('Researching "' + seed + '"...');
            $results.hide().empty();

            $.ajax({
                url: restUrl + 'ai/keyword-research',
                method: 'POST',
                timeout: 90000,
                beforeSend: function(xhr) { xhr.setRequestHeader('X-WP-Nonce', nonce); },
                data: { seed_keyword: seed },
                success: function(res) {
                    $btn.prop('disabled', false);
                    if (!res.success || !res.data || !res.data.keywords) {
                        $status.text(res.message || 'Keyword research failed.');
                        return;
                    }
                    $status.text(res.cached ? 'Loaded from the 7-day cache.' : 'Research complete.');
                    renderKeywordResearch(res.data, $results);
                    $results.show();
                },
                error: function(xhr) {
                    $btn.prop('disabled', false);
                    const message = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Keyword research request failed.';
                    $status.text(message);
                }
            });
        });

        // 13. Keyword Tracker: Track from research results
        $(document).on('click', '.sw-btn-track-keyword', function() {
            const $btn = $(this);
            const keyword = $btn.data('keyword');

            if (!keyword) {
                return;
            }

            $btn.prop('disabled', true).text('Adding...');

            $.ajax({
                url: restUrl + 'keywords/add',
                method: 'POST',
                beforeSend: function(xhr) { xhr.setRequestHeader('X-WP-Nonce', nonce); },
                data: { keyword: keyword, source: 'ai' },
                success: function(res) {
                    if (res.success || /already/i.test(res.message || '')) {
                        $btn.text('Tracked');
                    } else {
                        $btn.prop('disabled', false).text('+ Track');
                        alert(res.message || 'Could not add the keyword.');
                    }
                },
                error: function(xhr) {
                    $btn.prop('disabled', false).text('+ Track');
                    const message = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Could not add the keyword.';
                    alert(message);
                }
            });
        });

        // 14. Keyword Tracker: Add keyword
        $('#sw-form-add-keyword').on('submit', function(e) {
            e.preventDefault();
            const keyword = ($('#sw_new_keyword').val() || '').trim();

            if (!keyword) {
                return;
            }

            $.ajax({
                url: restUrl + 'keywords/add',
                method: 'POST',
                beforeSend: function(xhr) { xhr.setRequestHeader('X-WP-Nonce', nonce); },
                data: { keyword: keyword },
                success: function(res) {
                    if (res.success) {
                        location.reload();
                    } else {
                        alert(res.message || 'Could not add the keyword.');
                    }
                },
                error: function(xhr) {
                    const message = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Could not add the keyword.';
                    alert(message);
                }
            });
        });

        // 15. Keyword Tracker: Delete keyword
        $(document).on('click', '.sw-btn-delete-keyword', function() {
            if (!confirm('Remove this keyword and its ranking history?')) {
                return;
            }

            const $btn = $(this);
            const id = $btn.data('id');

            $.ajax({
                url: restUrl + 'keywords/delete',
                method: 'POST',
                beforeSend: function(xhr) { xhr.setRequestHeader('X-WP-Nonce', nonce); },
                data: { id: id },
                success: function(res) {
                    if (res.success) {
                        $('#row-keyword-' + id).fadeOut(300, function() { $(this).remove(); });
                    } else {
                        alert('Could not delete the keyword.');
                    }
                },
                error: function(xhr) {
                    const message = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Could not delete the keyword.';
                    alert(message);
                }
            });
        });

        // 16. Keyword Tracker: Refresh rankings
        $('#sw-btn-refresh-keywords').on('click', function(e) {
            e.preventDefault();
            const $btn = $(this);

            $btn.prop('disabled', true).text('Refreshing...');

            $.ajax({
                url: restUrl + 'keywords/refresh',
                method: 'POST',
                timeout: 90000,
                beforeSend: function(xhr) { xhr.setRequestHeader('X-WP-Nonce', nonce); },
                success: function(res) {
                    if (res.success) {
                        location.reload();
                    } else {
                        $btn.prop('disabled', false).text('Refresh Rankings');
                        alert((res.messages || []).join('\n') || 'Could not refresh keyword rankings.');
                    }
                },
                error: function(xhr) {
                    $btn.prop('disabled', false).text('Refresh Rankings');
                    const message = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Could not refresh keyword rankings.';
                    alert(message);
                }
            });
        });

        // 17. Keyword Tracker: Import top Search Console queries
        $('#sw-btn-import-gsc-keywords').on('click', function(e) {
            e.preventDefault();
            const $btn = $(this);

            $btn.prop('disabled', true);

            $.ajax({
                url: restUrl + 'keywords/import-gsc',
                method: 'POST',
                timeout: 60000,
                beforeSend: function(xhr) { xhr.setRequestHeader('X-WP-Nonce', nonce); },
                success: function(res) {
                    if (res.success) {
                        location.reload();
                    } else {
                        $btn.prop('disabled', false);
                        alert(res.message || 'Could not import Search Console queries.');
                    }
                },
                error: function(xhr) {
                    $btn.prop('disabled', false);
                    const message = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Could not import Search Console queries.';
                    alert(message);
                }
            });
        });

        // 18. Redirects: Bulk selection
        function updateRedirectSelectedCount() {
            const count = $('.sw-redirect-checkbox:checked').length;
            $('#sw-redirect-selected-count').text(count + ' selected');
        }

        $('#sw-redirect-select-all').on('change', function() {
            $('.sw-redirect-checkbox').prop('checked', $(this).is(':checked'));
            updateRedirectSelectedCount();
        });

        $(document).on('change', '.sw-redirect-checkbox', function() {
            const total = $('.sw-redirect-checkbox').length;
            const checked = $('.sw-redirect-checkbox:checked').length;
            $('#sw-redirect-select-all').prop('checked', total > 0 && total === checked);
            updateRedirectSelectedCount();
        });

        function runBulkRedirectAction(action) {
            const ids = $('.sw-redirect-checkbox:checked').map(function() {
                return parseInt($(this).val(), 10);
            }).get();

            if (!ids.length) {
                alert('Select at least one redirect first.');
                return;
            }

            if (action === 'delete' && !confirm('Delete the selected redirects?')) {
                return;
            }

            $.ajax({
                url: restUrl + 'redirects/bulk',
                method: 'POST',
                beforeSend: function(xhr) { xhr.setRequestHeader('X-WP-Nonce', nonce); },
                data: { action: action, ids: ids },
                success: function(res) {
                    if (res.success) {
                        location.reload();
                    } else {
                        alert('The bulk action failed.');
                    }
                },
                error: function(xhr) {
                    const message = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'The bulk action failed.';
                    alert(message);
                }
            });
        }

        $('#sw-btn-bulk-delete').on('click', function() { runBulkRedirectAction('delete'); });
        $('#sw-btn-bulk-enable').on('click', function() { runBulkRedirectAction('enable'); });
        $('#sw-btn-bulk-disable').on('click', function() { runBulkRedirectAction('disable'); });

        // 19. Redirects: Export CSV
        $('#sw-btn-export-redirects').on('click', function(e) {
            e.preventDefault();
            const $btn = $(this);

            $btn.prop('disabled', true);

            $.ajax({
                url: restUrl + 'redirects/export',
                method: 'GET',
                timeout: 60000,
                beforeSend: function(xhr) { xhr.setRequestHeader('X-WP-Nonce', nonce); },
                success: function(res) {
                    $btn.prop('disabled', false);

                    if (!res.success || !res.csv) {
                        alert('The export did not return any data.');
                        return;
                    }

                    const blob = new Blob([res.csv], { type: 'text/csv;charset=utf-8;' });
                    const url = URL.createObjectURL(blob);
                    const $link = $('<a>')
                        .attr('href', url)
                        .attr('download', res.filename || 'seo-world-redirects.csv')
                        .appendTo('body');
                    $link[0].click();
                    setTimeout(function() {
                        URL.revokeObjectURL(url);
                        $link.remove();
                    }, 1000);
                },
                error: function(xhr) {
                    $btn.prop('disabled', false);
                    const message = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Export failed.';
                    alert(message);
                }
            });
        });

        // 20. Redirects: Import CSV
        $('#sw-btn-import-redirects').on('click', function(e) {
            e.preventDefault();

            const fileInput = document.getElementById('sw_redirect_csv_file');
            const file = fileInput && fileInput.files ? fileInput.files[0] : null;
            const mode = $('#sw_redirect_import_mode').val() || 'skip';
            const $btn = $(this);
            const $result = $('#sw-redirect-import-result');

            if (!file) {
                alert('Choose a CSV file first.');
                return;
            }

            const reader = new FileReader();

            reader.onload = function(event) {
                const csv = event.target.result || '';

                $btn.prop('disabled', true);
                $result.html('<div class="notice notice-info inline" style="padding:10px;"><p>Importing...</p></div>');

                $.ajax({
                    url: restUrl + 'redirects/import',
                    method: 'POST',
                    timeout: 120000,
                    beforeSend: function(xhr) { xhr.setRequestHeader('X-WP-Nonce', nonce); },
                    data: { csv: csv, mode: mode },
                    success: function(res) {
                        $btn.prop('disabled', false);

                        if (!res.success) {
                            $result.html('<div class="notice notice-error inline" style="padding:10px;"><p>' + escapeHtml(res.message || 'Import failed.') + '</p></div>');
                            return;
                        }

                        const hasErrors = res.errors && res.errors.length;
                        const noticeClass = hasErrors ? 'notice-warning' : 'notice-success';
                        let html = '<div class="notice ' + noticeClass + ' inline" style="padding:10px;"><p><strong>';
                        html += 'Imported ' + res.imported + ', updated ' + res.updated + ', skipped ' + res.skipped + '.';
                        html += '</strong></p>';

                        if (hasErrors) {
                            html += '<p>' + escapeHtml(res.errors.slice(0, 10).join(' ')) + (res.errors.length > 10 ? ' …' : '') + '</p>';
                        }

                        html += '</div>';
                        $result.html(html);
                    },
                    error: function(xhr) {
                        $btn.prop('disabled', false);
                        const message = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Import failed.';
                        $result.html('<div class="notice notice-error inline" style="padding:10px;"><p>' + escapeHtml(message) + '</p></div>');
                    }
                });
            };

            reader.onerror = function() {
                alert('Could not read the selected file.');
            };

            reader.readAsText(file, 'UTF-8');
        });
    });
})(jQuery);
