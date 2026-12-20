/**
 * SEO World AI — Breadcrumbs dynamic block (editor registration only; rendered server-side).
 */
(function(wp) {
    'use strict';
    if (!wp || !wp.blocks || !wp.element) {
        return;
    }

    wp.blocks.registerBlockType('seo-world/breadcrumbs', {
        title: 'SEO World Breadcrumbs',
        description: 'Displays the SEO World breadcrumb trail.',
        icon: 'arrow-right-alt',
        category: 'widgets',
        supports: {
            html: false,
            multiple: false
        },
        edit: function() {
            return wp.element.createElement(
                'div',
                { className: 'sw-breadcrumbs-block-placeholder', style: { padding: '10px 12px', border: '1px dashed #c3c4c7', borderRadius: '4px' } },
                wp.element.createElement('strong', null, 'SEO World Breadcrumbs'),
                wp.element.createElement('div', { style: { fontSize: '12px', opacity: 0.7 } }, 'Breadcrumb trail is rendered on the front end.')
            );
        },
        save: function() {
            return null;
        }
    });
})(window.wp);
