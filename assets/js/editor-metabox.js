/**
 * SEO World AI — Post & Page Editor Meta Box Client Script
 */
(function($) {
    'use strict';

    $(document).ready(function() {
        const config = window.seoWorldData || {};
        const restUrl = config.restUrl || '/wp-json/seo-world/v1/';
        const nonce   = config.nonce || '';
        const postId  = config.postId || 0;
        const i18n    = config.i18n || {};

        // Helper: Get current post content (Gutenberg or Classic)
        function getPostContent() {
            if (window.wp && wp.data && wp.data.select && wp.data.select('core/editor')) {
                return wp.data.select('core/editor').getEditedPostContent() || '';
            }
            if (window.tinyMCE && tinyMCE.get('content')) {
                return tinyMCE.get('content').getContent();
            }
            return $('#content').val() || '';
        }

        // Helper: Get post title
        function getPostTitle() {
            if (window.wp && wp.data && wp.data.select && wp.data.select('core/editor')) {
                return wp.data.select('core/editor').getEditedPostAttribute('title') || '';
            }
            return $('#title').val() || '';
        }

        // 1. Tab Switching
        $('.sw-tabs-nav .sw-tab-btn').on('click', function(e) {
            e.preventDefault();
            const tab = $(this).data('tab');
            $('.sw-tabs-nav .sw-tab-btn').removeClass('active');
            $(this).addClass('active');
            $('.sw-tab-content').removeClass('active');
            $('#sw-tab-' + tab).addClass('active');
        });

        // 2. SERP Desktop/Mobile Toggle
        $('.sw-serp-mode').on('click', function() {
            const mode = $(this).data('mode');
            $('.sw-serp-mode').removeClass('active');
            $(this).addClass('active');
            $('#sw-serp-snippet').removeClass('desktop mobile').addClass(mode);
        });

        // 3. Live Inputs & Character Counter
        function updateCountersAndPreview() {
            const rawTitle = $('#sw_title').val() || '';
            const rawDesc  = $('#sw_description').val() || '';
            const kw       = $('#sw_focus_keyword').val() || '';
            const secKws   = $('#sw_secondary_keywords').val() || '';
            const postTitle = getPostTitle();

            const titleToDisplay = rawTitle || postTitle || 'Add a compelling title...';
            const descToDisplay  = rawDesc || 'Please provide a meta description by editing the snippet below...';

            // Counters
            const titleLen = rawTitle.length;
            const descLen  = rawDesc.length;

            $('#sw-title-num').text(titleLen);
            $('#sw-desc-num').text(descLen);

            // Title progress
            const titlePercent = Math.min(100, (titleLen / 60) * 100);
            const $titleFill = $('#sw-title-progress');
            $titleFill.css('width', titlePercent + '%');
            $titleFill.removeClass('warn over');
            if (titleLen > 60) $titleFill.addClass('over');
            else if (titleLen > 50) $titleFill.addClass('warn');

            // Desc progress
            const descPercent = Math.min(100, (descLen / 160) * 100);
            const $descFill = $('#sw-desc-progress');
            $descFill.css('width', descPercent + '%');
            $descFill.removeClass('warn over');
            if (descLen > 160) $descFill.addClass('over');
            else if (descLen > 130) $descFill.addClass('warn');

            // SERP text
            $('#sw-serp-title-display').text(titleToDisplay);
            $('#sw-serp-desc-display').text(descToDisplay);

            // Render secondary keyword pills
            renderSecondaryPills(secKws);

            // Sync to Gutenberg data store if block editor is active
            if (window.wp && wp.data && wp.data.dispatch && wp.data.dispatch('core/editor')) {
                wp.data.dispatch('core/editor').editPost({
                    meta: {
                        _seo_world_title: rawTitle,
                        _seo_world_description: rawDesc,
                        _seo_world_focus_keyword: kw,
                        _seo_world_secondary_keywords: secKws
                    }
                });
            }

            // Live checklist validation with secondary keywords
            runClientScoring(kw, secKws, rawTitle || postTitle, rawDesc, getPostContent());
        }

        function renderSecondaryPills(secKwsStr) {
            const $container = $('#sw-secondary-kws-pills');
            $container.empty();
            if (!secKwsStr) return;

            const list = secKwsStr.split(',').map(s => s.trim()).filter(Boolean).slice(0, 4);
            list.forEach(function(item) {
                $container.append('<span class="sw-tag-pill" style="display:inline-flex; align-items:center; gap:4px; background:#f4f4f5; color:#09090b; padding:4px 8px; border-radius:4px; font-size:12px;"><strong>' + $('<div>').text(item).html() + '</strong></span>');
            });
        }

        $('#sw_title, #sw_description, #sw_focus_keyword, #sw_secondary_keywords').on('input keyup change', updateCountersAndPreview);
        $(document).on('input keyup change', '#title, #content', updateCountersAndPreview);

        // Subscribe to Gutenberg store changes for instant real-time content updates
        if (window.wp && wp.data && wp.data.subscribe) {
            let lastContent = '';
            wp.data.subscribe(function() {
                const editor = wp.data.select && wp.data.select('core/editor');
                if (editor) {
                    const currentContent = editor.getEditedPostContent() || '';
                    if (currentContent !== lastContent) {
                        lastContent = currentContent;
                        updateCountersAndPreview();
                    }
                }
            });
        }

        // 4. Client-side Real-time Scoring & Diagnostics
        function runClientScoring(kw, secKws, title, desc, content) {
            kw = (kw || '').trim().toLowerCase();
            const cleanContent = content.replace(/<[^>]*>?/gm, ' ');
            const words = cleanContent.trim().split(/\s+/).filter(Boolean);
            const wordCount = words.length;

            let score = 0;

            // Check 1: Primary KW in Title
            const kwInTitle = kw && title.toLowerCase().includes(kw);
            updateCheck('check-kw-title', kwInTitle);
            score += kwInTitle ? 15 : 0;

            // Check 2: Primary KW in Desc
            const kwInDesc = kw && desc.toLowerCase().includes(kw);
            updateCheck('check-kw-desc', kwInDesc);
            score += kwInDesc ? 10 : 0;

            // Check 3: Primary KW in First 10%
            const intro = cleanContent.slice(0, Math.max(200, Math.floor(cleanContent.length * 0.1))).toLowerCase();
            const kwInIntro = kw && intro.includes(kw);
            updateCheck('check-kw-intro', kwInIntro);
            score += kwInIntro ? 15 : 0;

            // Check 4: Keyword Density (0.8% - 2.5%)
            let kwOccurrences = 0;
            if (kw && wordCount > 0) {
                const escaped = kw.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                const matches = cleanContent.toLowerCase().match(new RegExp(escaped, 'g'));
                kwOccurrences = matches ? matches.length : 0;
            }
            const density = wordCount > 0 ? (kwOccurrences / wordCount) * 100 : 0;
            const densityPass = (density >= 0.8 && density <= 2.5);
            updateCheck('check-kw-density', densityPass);
            score += densityPass ? 10 : (density > 0 ? 5 : 0);

            // Check 5: Word Count >= 600
            const lenPass = wordCount >= 600;
            updateCheck('check-content-len', lenPass);
            score += lenPass ? 15 : (wordCount >= 300 ? 8 : 2);

            // Check 6: Headings
            const hasHeadings = /<h[2-4][^>]*>/i.test(content);
            updateCheck('check-headings', hasHeadings);
            score += hasHeadings ? 10 : 0;

            // Check 7: Secondary Keywords Integration
            let secPass = true;
            if (secKws) {
                const secList = secKws.split(',').map(s => s.trim().toLowerCase()).filter(Boolean);
                let secFound = 0;
                secList.forEach(function(sk) {
                    if (cleanContent.toLowerCase().includes(sk)) secFound++;
                });
                secPass = secList.length > 0 && (secFound >= Math.ceil(secList.length / 2));
                score += secPass ? 10 : (secFound > 0 ? 5 : 0);
            } else {
                score += 5; // Default grace if only 1 focus keyword
            }

            // Check 8: Links
            const hasLinks = /<a\s+[^>]*href=/i.test(content);
            updateCheck('check-links', hasLinks);
            score += hasLinks ? 10 : 0;

            // Client-side Search Intent Classification
            detectClientIntent(kw, title, cleanContent);

            // Final score display update
            const finalScore = Math.min(100, score);
            updateScoreMeter(finalScore);
        }

        function detectClientIntent(kw, title, content) {
            const str = (kw + ' ' + title).toLowerCase();
            let intent = 'Informational';

            if (/buy|order|price|pricing|discount|coupon|deal|purchase|cheap/.test(str)) {
                intent = 'Transactional';
            } else if (/best|top|vs|review|comparison|alternative|guide|rated/.test(str)) {
                intent = 'Commercial';
            } else if (/how to|what is|why|tutorial|learn|steps|tips|ideas/.test(str)) {
                intent = 'Informational';
            } else if (/login|sign in|portal|official site/.test(str)) {
                intent = 'Navigational';
            }

            $('#sw-intent-container').show();
            $('#sw-intent-badge').text(intent);
        }

        function updateCheck(elemId, passed) {
            const $el = $('#' + elemId);
            if (passed) {
                $el.removeClass('failed').addClass('passed');
            } else {
                $el.removeClass('passed').addClass('failed');
            }
        }

        function updateScoreMeter(score) {
            const $circle = $('#sw-overall-score');
            const $num    = $circle.find('.sw-score-number');
            const $status = $('#sw-score-status');

            $num.text(score > 0 ? score : '--');
            $circle.removeClass('good ok bad');

            if (score >= 80) {
                $circle.addClass('good');
                $status.text(i18n.scoreGood || 'Great SEO').css('color', '#34d399');
            } else if (score >= 50) {
                $circle.addClass('ok');
                $status.text(i18n.scoreOk || 'Needs Work').css('color', '#fbbf24');
            } else {
                $circle.addClass('bad');
                $status.text(i18n.scoreBad || 'Poor SEO').css('color', '#f87171');
            }
        }

        // 5. Modal Helpers
        function showModal(title, contentHtml) {
            $('#sw-modal-title').text(title);
            $('#sw-modal-body').html(contentHtml);
            $('#sw-ai-modal').fadeIn(200);
        }

        $('#sw-modal-close-btn, #sw-ai-modal').on('click', function(e) {
            if (e.target === this) {
                $('#sw-ai-modal').fadeOut(200);
            }
        });

        // 6. AI Generate Titles
        $('#sw-btn-ai-title').on('click', function() {
            const postTitle = getPostTitle();
            const content   = getPostContent();
            const keyword   = $('#sw_focus_keyword').val();

            showModal('AI High-CTR Meta Titles', '<div class="sw-spinner-box"><span class="dashicons dashicons-update sw-pulse-dot" style="display:inline-block;"></span> Generating 5 click-worthy titles...</div>');

            $.ajax({
                url: restUrl + 'ai/generate-titles',
                method: 'POST',
                timeout: 18000,
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', nonce);
                },
                data: {
                    post_title: postTitle,
                    content: content.slice(0, 3000),
                    keyword: keyword
                },
                success: function(res) {
                    if (res && res.success && res.data && res.data.titles) {
                        let html = '<div class="sw-suggestions-list">';
                        res.data.titles.forEach(function(item) {
                            html += '<div class="sw-suggestion-item">';
                            html += '  <div style="flex:1;">';
                            html += '    <p class="sw-suggest-text">' + $('<div>').text(item.title).html() + '</p>';
                            html += '    <span>' + $('<div>').text(item.score_reason || '').html() + '</span>';
                            html += '  </div>';
                            html += '  <button type="button" class="sw-btn sw-btn-primary sw-btn-apply-title" data-title="' + $('<div>').text(item.title).html() + '">Use This</button>';
                            html += '</div>';
                        });
                        html += '</div>';
                        $('#sw-modal-body').html(html);
                    } else {
                        const msg = (res && res.message) ? res.message : 'Could not generate titles.';
                        $('#sw-modal-body').html('<div class="notice notice-error" style="padding:10px; margin:0;"><p>' + msg + '</p></div>');
                    }
                },
                error: function(xhr, textStatus) {
                    const msg = textStatus === 'timeout'
                        ? 'Request timed out. Please check your AI API connection or try again.'
                        : ((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'AI generation error. Please check your API key in Settings.');
                    $('#sw-modal-body').html('<div class="notice notice-error" style="padding:10px; margin:0;"><p>' + msg + '</p></div>');
                }
            });
        });

        $(document).on('click', '.sw-btn-apply-title', function() {
            const newTitle = $(this).data('title');
            $('#sw_title').val(newTitle).trigger('input');
            $('#sw-ai-modal').fadeOut(200);
        });

        // 7. AI Generate Description
        $('#sw-btn-ai-desc').on('click', function() {
            const postTitle = getPostTitle();
            const content   = getPostContent();
            const keyword   = $('#sw_focus_keyword').val();

            showModal('AI Meta Descriptions', '<div class="sw-spinner-box">Crafting high-converting descriptions...</div>');

            $.ajax({
                url: restUrl + 'ai/generate-descriptions',
                method: 'POST',
                timeout: 18000,
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', nonce);
                },
                data: {
                    post_title: postTitle,
                    content: content.slice(0, 3000),
                    keyword: keyword
                },
                success: function(res) {
                    if (res && res.success && res.data && res.data.descriptions) {
                        let html = '<div class="sw-suggestions-list">';
                        res.data.descriptions.forEach(function(item) {
                            html += '<div class="sw-suggestion-item">';
                            html += '  <div style="flex:1;">';
                            html += '    <p class="sw-suggest-text">' + $('<div>').text(item.description).html() + '</p>';
                            html += '    <span>' + (item.char_count || item.description.length) + ' characters</span>';
                            html += '  </div>';
                            html += '  <button type="button" class="sw-btn sw-btn-primary sw-btn-apply-desc" data-desc="' + $('<div>').text(item.description).html() + '">Use This</button>';
                            html += '</div>';
                        });
                        html += '</div>';
                        $('#sw-modal-body').html(html);
                    } else {
                        const msg = (res && res.message) ? res.message : 'Could not generate descriptions.';
                        $('#sw-modal-body').html('<div class="notice notice-error" style="padding:10px; margin:0;"><p>' + msg + '</p></div>');
                    }
                },
                error: function(xhr, textStatus) {
                    const msg = textStatus === 'timeout'
                        ? 'Request timed out. Please check your AI API connection or try again.'
                        : ((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'AI generation error. Please check your API key in Settings.');
                    $('#sw-modal-body').html('<div class="notice notice-error" style="padding:10px; margin:0;"><p>' + msg + '</p></div>');
                }
            });
        });

        $(document).on('click', '.sw-btn-apply-desc', function() {
            const newDesc = $(this).data('desc');
            $('#sw_description').val(newDesc).trigger('input');
            $('#sw-ai-modal').fadeOut(200);
        });

        // 8. Extract AI Keywords
        $('#sw-btn-ai-keywords').on('click', function() {
            const postTitle = getPostTitle();
            const content   = getPostContent();
            const $btn = $(this);

            $btn.prop('disabled', true).text('Extracting...');

            $.ajax({
                url: restUrl + 'ai/extract-keywords',
                method: 'POST',
                timeout: 18000,
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', nonce);
                },
                data: {
                    title: postTitle,
                    content: content.slice(0, 3000)
                },
                success: function(res) {
                    $btn.prop('disabled', false).html('<span class="dashicons dashicons-star-filled"></span> Extract 5 AI Keywords & Intent');
                    if (res && res.success && res.data) {
                        if (res.data.primary_keyword) {
                            $('#sw_focus_keyword').val(res.data.primary_keyword);
                        }
                        if (res.data.secondary_keywords && res.data.secondary_keywords.length) {
                            $('#sw_secondary_keywords').val(res.data.secondary_keywords.slice(0, 4).join(', '));
                        }
                        if (res.data.search_intent) {
                            $('#sw-intent-container').show();
                            $('#sw-intent-badge').text(res.data.search_intent);
                        }
                        updateCountersAndPreview();

                        let modalHtml = '<div>';
                        modalHtml += '<p style="margin-bottom:8px;"><strong>Primary Keyword:</strong> <span style="background:#09090b; color:#fff; padding:2px 8px; border-radius:4px;">' + $('<div>').text(res.data.primary_keyword).html() + '</span></p>';
                        modalHtml += '<p style="margin-bottom:8px;"><strong>Search Intent:</strong> <em>' + $('<div>').text(res.data.search_intent || 'Informational').html() + '</em></p>';
                        if (res.data.secondary_keywords) {
                            modalHtml += '<p><strong>Secondary LSI Keywords:</strong></p><div class="sw-tag-cloud">';
                            res.data.secondary_keywords.forEach(function(k) {
                                modalHtml += '<span class="sw-pill-tag" style="background:#f4f4f5; color:#09090b; border:1px solid #e4e4e7;">' + $('<div>').text(k).html() + '</span>';
                            });
                            modalHtml += '</div>';
                        }
                        modalHtml += '<p style="margin-top:15px; color:#16a34a; font-weight:600; font-size:12px;">✓ Automatically applied to your focus keyword targets!</p>';
                        modalHtml += '</div>';
                        showModal('Semantic Entities & Intent', modalHtml);
                    } else {
                        const msg = (res && res.message) ? res.message : 'Could not extract keywords. Check API connection.';
                        showModal('Keyword Extraction', '<div class="notice notice-error" style="padding:10px; margin:0;"><p>' + msg + '</p></div>');
                    }
                },
                error: function(xhr, textStatus) {
                    $btn.prop('disabled', false).html('<span class="dashicons dashicons-star-filled"></span> Extract 5 AI Keywords & Intent');
                    const msg = textStatus === 'timeout'
                        ? 'Request timed out. Please check your AI connection or API settings.'
                        : ((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Could not extract keywords. Check API connection.');
                    showModal('Keyword Extraction', '<div class="notice notice-error" style="padding:10px; margin:0;"><p>' + msg + '</p></div>');
                }
            });
        });

        // 9. AI Content Optimizer & Fixes
        $('#sw-btn-run-optimizer').on('click', function() {
            const $btn = $(this);
            const $results = $('#sw-ai-optimization-results');

            $btn.prop('disabled', true).text('Analyzing Draft with AI...');
            $results.show().html('<div class="sw-spinner-box">Diagnosing content and crafting actionable fixes...</div>');

            $.ajax({
                url: restUrl + 'ai/optimize-content',
                method: 'POST',
                timeout: 18000,
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', nonce);
                },
                data: {
                    title: getPostTitle(),
                    content: getPostContent().slice(0, 4000),
                    keyword: $('#sw_focus_keyword').val(),
                    description: $('#sw_description').val()
                },
                success: function(res) {
                    $btn.prop('disabled', false).html('<span class="dashicons dashicons-update"></span> Analyze & Fix with AI');
                    if (res && res.success) {
                        let html = '';
                        const ai = res.ai_feedback || {};

                        if (res.ai_error) {
                            html += '<div class="notice notice-warning inline" style="margin-bottom:12px; padding:10px;"><p><strong>AI Assistant Notice:</strong> ' + $('<div>').text(res.ai_error).html() + '</p></div>';
                        }

                        // Improved Intro
                        if (ai.improved_intro) {
                            html += '<div class="sw-ai-result-block">';
                            html += '  <h4>High-Impact Introduction Rewrite</h4>';
                            html += '  <p style="font-size:13.5px; line-height:1.6; background:#f8fafc; padding:12px; border-radius:6px;">' + $('<div>').text(ai.improved_intro).html() + '</p>';
                            html += '</div>';
                        }

                        // LSI Keywords
                        if (ai.suggested_lsi_keywords && ai.suggested_lsi_keywords.length) {
                            html += '<div class="sw-ai-result-block">';
                            html += '  <h4>Recommended LSI Semantic Terms to Include</h4>';
                            html += '  <div class="sw-tag-cloud">';
                            ai.suggested_lsi_keywords.forEach(function(term) {
                                html += '<span class="sw-pill-tag">' + $('<div>').text(term).html() + '</span>';
                            });
                            html += '  </div>';
                            html += '</div>';
                        }

                        // Actionable Fixes
                        if (ai.actionable_fixes && ai.actionable_fixes.length) {
                            html += '<div class="sw-ai-result-block">';
                            html += '  <h4>Actionable SEO Fixes</h4>';
                            html += '  <ul>';
                            ai.actionable_fixes.forEach(function(fix) {
                                html += '    <li style="margin-bottom:8px; font-size:13.5px;"><strong>' + $('<div>').text(fix.issue || '').html() + ':</strong> ' + $('<div>').text(fix.recommendation || '').html() + '</li>';
                            });
                            html += '  </ul>';
                            html += '</div>';
                        }

                        if (!ai.improved_intro && (!ai.suggested_lsi_keywords || !ai.suggested_lsi_keywords.length) && (!ai.actionable_fixes || !ai.actionable_fixes.length)) {
                            if (!res.ai_error) {
                                html += '<div class="notice notice-info inline" style="padding:10px;"><p>Content analysis completed. No major issues detected!</p></div>';
                            }
                        }

                        $results.html(html);
                    } else {
                        const msg = (res && res.message) ? res.message : 'Failed to analyze draft with AI.';
                        $results.html('<div class="notice notice-error"><p>' + msg + '</p></div>');
                    }
                },
                error: function(xhr, textStatus) {
                    $btn.prop('disabled', false).html('<span class="dashicons dashicons-update"></span> Analyze & Fix with AI');
                    const msg = textStatus === 'timeout'
                        ? 'Request timed out while analyzing draft with AI.'
                        : ((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to analyze draft with AI.');
                    $results.html('<div class="notice notice-error"><p>' + msg + '</p></div>');
                }
            });
        });

        // 12. Schema Type Conditional Fields
        function updateSchemaFieldGroups() {
            const activeType = $('#sw_schema_type').val();
            $('.sw-schema-type-fields').hide();
            $('.sw-schema-type-fields[data-schema-type="' + activeType + '"]').show();
        }

        $('#sw_schema_type').on('change', function() {
            updateSchemaFieldGroups();

            if (window.wp && wp.data && wp.data.dispatch && wp.data.dispatch('core/editor')) {
                wp.data.dispatch('core/editor').editPost({
                    meta: { _seo_world_schema_type: $(this).val() }
                });
            }
        });

        updateSchemaFieldGroups();

        // 13. JSON-LD Schema Preview
        $('#sw-btn-preview-schema').on('click', function() {
            const $btn = $(this);
            const $out = $('#sw-schema-preview-output');

            $btn.prop('disabled', true);
            $out.show().text('Generating schema preview...');

            $.ajax({
                url: restUrl + 'schema/preview',
                method: 'POST',
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', nonce);
                },
                data: { post_id: postId },
                success: function(res) {
                    $btn.prop('disabled', false);
                    if (res.success && res.data) {
                        $out.text(JSON.stringify(res.data, null, 2));
                    } else {
                        $out.text('Could not generate a schema preview for this post.');
                    }
                },
                error: function() {
                    $btn.prop('disabled', false);
                    $out.text('Preview failed. Check your permissions and try again.');
                }
            });
        });

        // 14. AI FAQ Schema
        $('#sw-btn-generate-faq-schema').on('click', function() {
            const $btn = $(this);
            const $preview = $('#sw-faq-schema-preview');

            $btn.prop('disabled', true).text('Extracting FAQs...');
            $preview.html('<div class="sw-spinner-box">Extracting FAQs from content...</div>');

            $.ajax({
                url: restUrl + 'ai/generate-faqs',
                method: 'POST',
                timeout: 18000,
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', nonce);
                },
                data: {
                    post_id: postId,
                    post_title: getPostTitle(),
                    content: getPostContent().slice(0, 4000)
                },
                success: function(res) {
                    $btn.prop('disabled', false).html('<span class="dashicons dashicons-format-chat"></span> Generate AI FAQs & Schema');
                    if (res && res.success && res.data && res.data.faqs) {
                        let html = '<div class="sw-faq-list" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:16px;">';
                        res.data.faqs.forEach(function(item, idx) {
                            html += '<div style="margin-bottom:12px; padding-bottom:12px; border-bottom:1px solid #e2e8f0;">';
                            html += '  <strong>Q' + (idx+1) + ': ' + $('<div>').text(item.question).html() + '</strong>';
                            html += '  <p style="margin:4px 0 0 0; font-size:13px; color:#475569;">A: ' + $('<div>').text(item.answer).html() + '</p>';
                            html += '</div>';
                        });
                        html += '<p style="color:#10b981; font-weight:600; font-size:12px; margin:0;">✓ Saved to FAQPage JSON-LD schema automatically.</p>';
                        html += '</div>';
                        $preview.html(html);
                    } else {
                        const msg = (res && res.message) ? res.message : 'Could not extract FAQs from content.';
                        $preview.html('<div class="notice notice-error"><p>' + msg + '</p></div>');
                    }
                },
                error: function(xhr, textStatus) {
                    $btn.prop('disabled', false).html('<span class="dashicons dashicons-format-chat"></span> Generate AI FAQs & Schema');
                    const msg = textStatus === 'timeout'
                        ? 'Request timed out while generating FAQs.'
                        : ((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Could not extract FAQs from content.');
                    $preview.html('<div class="notice notice-error"><p>' + msg + '</p></div>');
                }
            });
        });

        // 11. WP Media Uploader for Social Image
        $('#sw-btn-upload-og-img').on('click', function(e) {
            e.preventDefault();
            const customUploader = wp.media({
                title: 'Select Social Share Image',
                button: { text: 'Use this image' },
                multiple: false
            }).on('select', function() {
                const attachment = customUploader.state().get('selection').first().toJSON();
                $('#sw_og_image').val(attachment.url);
            }).open();
        });

        // Initial run
        setTimeout(updateCountersAndPreview, 500);
    });
})(jQuery);
