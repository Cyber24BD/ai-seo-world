/**
 * SEO World AI — Native Gutenberg Block Editor Sidebar & Toolbar Integration
 * Directly rivals Rank Math & Yoast SEO Gutenberg sidebars.
 */
(function() {
    'use strict';

    if (!window.wp || !wp.plugins || !wp.element || (!wp.editor && !wp.editPost)) {
        return;
    }

    const { registerPlugin } = wp.plugins;
    const PluginSidebar = (wp.editor && wp.editor.PluginSidebar) 
        ? wp.editor.PluginSidebar 
        : (wp.editPost && wp.editPost.PluginSidebar);
    const PluginSidebarMoreMenuItem = (wp.editor && wp.editor.PluginSidebarMoreMenuItem) 
        ? wp.editor.PluginSidebarMoreMenuItem 
        : (wp.editPost && wp.editPost.PluginSidebarMoreMenuItem);

    if (!PluginSidebar || !PluginSidebarMoreMenuItem) {
        return;
    }

    const { createElement: el, useState, useEffect } = wp.element;
    const { PanelBody, Button, TextControl, TextareaControl, SelectControl, Spinner } = wp.components;
    const { useSelect, useDispatch } = wp.data;

    // Custom High-Res Minimalist SVG Brain Icon for Toolbar
    const SeoWorldIcon = el('svg', {
        width: 20,
        height: 20,
        viewBox: '0 0 24 24',
        fill: 'none',
        stroke: 'currentColor',
        strokeWidth: '2',
        strokeLinecap: 'round',
        strokeLinejoin: 'round'
    }, [
        el('path', { key: '1', d: 'M12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z' }),
        el('path', { key: '2', d: 'M5 3v4' }),
        el('path', { key: '3', d: 'M19 17v4' })
    ]);

    function SeoWorldSidebarComponent() {
        const config = window.seoWorldData || {};
        const restUrl = config.restUrl || '/wp-json/seo-world/v1/';
        const nonce   = config.nonce || '';

        // Select post metadata from Gutenberg store
        const { meta, title, content } = useSelect(function(select) {
            const editor = select('core/editor');
            return {
                meta: editor.getEditedPostAttribute('meta') || {},
                title: editor.getEditedPostAttribute('title') || '',
                content: editor.getEditedPostContent() || '',
            };
        }, []);

        const { editPost } = useDispatch('core/editor');

        // Local state for fast typing
        const focusKeyword      = meta._seo_world_focus_keyword || '';
        const secondaryKeywords = meta._seo_world_secondary_keywords || '';
        const searchIntent      = meta._seo_world_search_intent || '';
        const seoTitle          = meta._seo_world_title || '';
        const seoDesc           = meta._seo_world_description || '';
        const canonical         = meta._seo_world_canonical || '';
        const schemaType        = meta._seo_world_schema_type || 'Article';

        const [score, setScore] = useState(meta._seo_world_score || 0);
        const [isAiLoading, setIsAiLoading] = useState(false);
        const [aiMessage, setAiMessage] = useState('');

        // Function to update meta
        function updateMeta(key, value) {
            const newMeta = Object.assign({}, meta);
            newMeta[key] = value;
            editPost({ meta: newMeta });

            // Sync to bottom metabox input if present on page
            const $bottomInput = jQuery('#' + key.replace('_seo_world_', 'sw_'));
            if ($bottomInput.length) {
                $bottomInput.val(value).trigger('input');
                // Keep the schema field groups in the bottom metabox in sync too.
                if (key === '_seo_world_schema_type') {
                    $bottomInput.trigger('change');
                }
            }
        }

        // Calculate score client-side on keyword/content changes
        useEffect(function() {
            const kw = (focusKeyword || '').trim().toLowerCase();
            const cleanContent = content.replace(/<[^>]*>?/gm, ' ');
            const words = cleanContent.trim().split(/\s+/).filter(Boolean);
            const wordCount = words.length;

            let s = 0;
            if (kw && (seoTitle || title).toLowerCase().includes(kw)) s += 15;
            if (kw && seoDesc.toLowerCase().includes(kw)) s += 10;
            const intro = cleanContent.slice(0, Math.max(200, Math.floor(cleanContent.length * 0.1))).toLowerCase();
            if (kw && intro.includes(kw)) s += 15;
            if (wordCount >= 600) s += 15; else if (wordCount >= 300) s += 8;
            if (/<h[2-4][^>]*>/i.test(content)) s += 10;
            if (/<a\s+[^>]*href=/i.test(content)) s += 10;
            if (kw && wordCount > 0) {
                const count = (cleanContent.toLowerCase().match(new RegExp(kw.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'g')) || []).length;
                const density = (count / wordCount) * 100;
                if (density >= 0.8 && density <= 2.5) s += 10;
            }

            const finalScore = Math.min(100, s);
            setScore(finalScore);
            if (meta._seo_world_score !== finalScore) {
                updateMeta('_seo_world_score', finalScore);
            }
        }, [focusKeyword, seoTitle, title, seoDesc, content]);

        // AI 1-Click Title Generation
        function handleGenerateAiTitles() {
            setIsAiLoading(true);
            setAiMessage('Generating click-worthy titles...');

            jQuery.ajax({
                url: restUrl + 'ai/generate-titles',
                method: 'POST',
                timeout: 18000,
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', nonce);
                },
                data: {
                    post_title: title,
                    content: content.slice(0, 3000),
                    keyword: focusKeyword
                },
                success: function(res) {
                    setIsAiLoading(false);
                    if (res && res.success && res.data && res.data.titles && res.data.titles.length) {
                        const best = res.data.titles[0].title;
                        updateMeta('_seo_world_title', best);
                        setAiMessage('✓ Generated: ' + best);
                    } else {
                        setAiMessage((res && res.message) ? res.message : 'Could not generate title.');
                    }
                },
                error: function(xhr, textStatus) {
                    setIsAiLoading(false);
                    if (textStatus === 'timeout') {
                        setAiMessage('Request timed out. Please check your AI connection.');
                    } else {
                        const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'AI generation error. Check Settings.';
                        setAiMessage(msg);
                    }
                }
            });
        }

        // AI 1-Click Meta Description Generation
        function handleGenerateAiDesc() {
            setIsAiLoading(true);
            setAiMessage('Crafting description...');

            jQuery.ajax({
                url: restUrl + 'ai/generate-descriptions',
                method: 'POST',
                timeout: 18000,
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', nonce);
                },
                data: {
                    post_title: title,
                    content: content.slice(0, 3000),
                    keyword: focusKeyword
                },
                success: function(res) {
                    setIsAiLoading(false);
                    if (res && res.success && res.data && res.data.descriptions && res.data.descriptions.length) {
                        const best = res.data.descriptions[0].description;
                        updateMeta('_seo_world_description', best);
                        setAiMessage('✓ Generated description!');
                    } else {
                        setAiMessage((res && res.message) ? res.message : 'Could not generate description.');
                    }
                },
                error: function(xhr, textStatus) {
                    setIsAiLoading(false);
                    if (textStatus === 'timeout') {
                        setAiMessage('Request timed out. Please check your AI connection.');
                    } else {
                        const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'AI generation error. Check Settings.';
                        setAiMessage(msg);
                    }
                }
            });
        }

        // AI Extract 5 Keywords & Search Intent
        function handleExtractKeywords() {
            setIsAiLoading(true);
            setAiMessage('Extracting keywords & search intent...');

            jQuery.ajax({
                url: restUrl + 'ai/extract-keywords',
                method: 'POST',
                timeout: 18000,
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', nonce);
                },
                data: {
                    title: title,
                    content: content.slice(0, 3000)
                },
                success: function(res) {
                    setIsAiLoading(false);
                    if (res && res.success && res.data) {
                        if (res.data.primary_keyword) {
                            updateMeta('_seo_world_focus_keyword', res.data.primary_keyword);
                        }
                        if (res.data.secondary_keywords && res.data.secondary_keywords.length) {
                            updateMeta('_seo_world_secondary_keywords', res.data.secondary_keywords.slice(0, 4).join(', '));
                        }
                        if (res.data.search_intent) {
                            updateMeta('_seo_world_search_intent', res.data.search_intent);
                        }
                        setAiMessage('✓ Intent: ' + (res.data.search_intent || 'Informational') + ' & Keywords applied!');
                    } else {
                        setAiMessage((res && res.message) ? res.message : 'Could not extract keywords.');
                    }
                },
                error: function(xhr, textStatus) {
                    setIsAiLoading(false);
                    if (textStatus === 'timeout') {
                        setAiMessage('Request timed out. Please check your AI connection.');
                    } else {
                        const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'AI extraction error. Check Settings.';
                        setAiMessage(msg);
                    }
                }
            });
        }

        // Score badge class
        const badgeColor = score >= 80 ? '#16a34a' : (score >= 50 ? '#d97706' : '#dc2626');
        const badgeBg    = score >= 80 ? '#f0fdf4' : (score >= 50 ? '#fffbeb' : '#fef2f2');

        return el(wp.element.Fragment, {}, [
            el(PluginSidebarMoreMenuItem, {
                target: 'seo-world-sidebar',
                icon: SeoWorldIcon
            }, 'SEO World AI (' + score + '/100)'),

            el(PluginSidebar, {
                name: 'seo-world-sidebar',
                title: 'SEO World AI',
                icon: SeoWorldIcon,
                className: 'sw-gutenberg-sidebar'
            }, [
                // 1. Top Score Card
                el('div', {
                    key: 'header-card',
                    style: {
                        background: '#18181b',
                        color: '#ffffff',
                        padding: '16px',
                        borderRadius: '0 0 12px 12px',
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'space-between',
                        marginBottom: '16px'
                    }
                }, [
                    el('div', { key: 'txt' }, [
                        el('div', { style: { fontSize: '11px', textTransform: 'uppercase', color: '#a1a1aa', fontWeight: 600, letterSpacing: '0.04em' } }, 'Content SEO Score'),
                        el('div', { style: { fontSize: '13px', fontWeight: 700, color: '#f4f4f5', marginTop: '2px' } }, score >= 80 ? 'Great SEO' : (score >= 50 ? 'Needs Work' : 'Poor SEO')),
                        searchIntent && el('div', { style: { fontSize: '11px', color: '#a1a1aa', marginTop: '4px' } }, 'Intent: ' + searchIntent)
                    ]),
                    el('div', {
                        key: 'meter',
                        style: {
                            width: '42px',
                            height: '42px',
                            borderRadius: '50%',
                            border: '3px solid ' + badgeColor,
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'center',
                            fontWeight: 800,
                            fontSize: '14px',
                            color: '#ffffff'
                        }
                    }, score > 0 ? score : '--')
                ]),

                // AI Status Banner
                aiMessage && el('div', {
                    key: 'ai-banner',
                    style: {
                        background: '#f4f4f5',
                        border: '1px solid #e4e4e7',
                        borderRadius: '8px',
                        padding: '8px 12px',
                        fontSize: '12px',
                        margin: '0 16px 16px 16px',
                        color: '#09090b',
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'space-between'
                    }
                }, [
                    el('span', { key: 'm' }, aiMessage),
                    el('button', {
                        key: 'x',
                        onClick: function() { setAiMessage(''); },
                        style: { background: 'transparent', border: 'none', cursor: 'pointer', color: '#71717a' }
                    }, '✕')
                ]),

                // 2. Primary SEO Panel
                el(PanelBody, { title: 'Multi-Keywords & Search Intent', initialOpen: true, key: 'panel-general' }, [
                    el(TextControl, {
                        label: 'Primary Focus Keyword',
                        value: focusKeyword,
                        placeholder: 'e.g. best wordpress seo plugin',
                        onChange: function(val) { updateMeta('_seo_world_focus_keyword', val); },
                        help: 'The #1 target search query.'
                    }),

                    el(TextControl, {
                        label: 'Secondary Keywords (Up to 4 LSI Terms)',
                        value: secondaryKeywords,
                        placeholder: 'term 2, term 3, term 4',
                        onChange: function(val) { updateMeta('_seo_world_secondary_keywords', val); },
                        help: 'Comma-separated topical LSI terms.'
                    }),

                    el(Button, {
                        isSecondary: true,
                        isSmall: true,
                        disabled: isAiLoading,
                        onClick: handleExtractKeywords,
                        style: { marginBottom: '16px', width: '100%', justifyContent: 'center' }
                    }, isAiLoading ? el(Spinner) : '⚡ Extract 5 AI Keywords & Intent'),

                    el(TextControl, {
                        label: 'SEO Meta Title (' + seoTitle.length + '/60)',
                        value: seoTitle,
                        placeholder: title || 'Enter SEO title...',
                        onChange: function(val) { updateMeta('_seo_world_title', val); }
                    }),

                    el(Button, {
                        isSecondary: true,
                        isSmall: true,
                        disabled: isAiLoading,
                        onClick: handleGenerateAiTitles,
                        style: { marginBottom: '16px', width: '100%', justifyContent: 'center' }
                    }, isAiLoading ? el(Spinner) : '⚡ AI Generate Title'),

                    el(TextareaControl, {
                        label: 'SEO Meta Description (' + seoDesc.length + '/160)',
                        value: seoDesc,
                        rows: 3,
                        placeholder: 'Enter click-worthy snippet...',
                        onChange: function(val) { updateMeta('_seo_world_description', val); }
                    }),

                    el(Button, {
                        isSecondary: true,
                        isSmall: true,
                        disabled: isAiLoading,
                        onClick: handleGenerateAiDesc,
                        style: { marginBottom: '10px', width: '100%', justifyContent: 'center' }
                    }, isAiLoading ? el(Spinner) : '⚡ AI Generate Description')
                ]),

                // 3. Structured Data Schema Panel
                el(PanelBody, { title: 'Schema.org Structured Data', initialOpen: false, key: 'panel-schema' }, [
                    el(SelectControl, {
                        label: 'Schema Type',
                        value: schemaType,
                        options: (config.schemaTypes && config.schemaTypes.length) ? config.schemaTypes : [
                            { label: 'Article (Default)', value: 'Article' }
                        ],
                        help: 'Pick the structured data type that matches this page. Type-specific fields are available in the SEO World AI panel below the editor.',
                        onChange: function(val) { updateMeta('_seo_world_schema_type', val); }
                    })
                ]),

                // 4. Advanced Robots & Canonical Panel
                el(PanelBody, { title: 'Advanced & Canonical', initialOpen: false, key: 'panel-advanced' }, [
                    el(TextControl, {
                        label: 'Canonical URL',
                        value: canonical,
                        placeholder: 'Leave empty for default permanent URL',
                        onChange: function(val) { updateMeta('_seo_world_canonical', val); }
                    })
                ])
            ])
        ]);
    }

    // Register plugin with Gutenberg
    registerPlugin('seo-world-sidebar', {
        render: SeoWorldSidebarComponent,
        icon: SeoWorldIcon
    });
})();
