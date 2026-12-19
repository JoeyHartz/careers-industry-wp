/*! Careers & Industry: block editor options (1.22.0).
 * - Removes core block styles that don't fit the design system (the theme's own are registered in PHP).
 * - Adds to every block's Advanced panel: Reveal on scroll; for buttons, Magnetic and No arrow; for groups, Floating
 *   shapes and Show to (1.43.0). They're applied
 *   when the page is drawn (inc/block-styles.php), so saved block markup never changes.
 * - Registers the Breadcrumbs block's editor view, and the site header and footer blocks' settings (1.24.0).
 * - A "Preview in dark mode" switch in the page settings.
 */
(function (wp) {
  'use strict';
  var el = wp.element.createElement, Fragment = wp.element.Fragment, C = wp.components, BE = wp.blockEditor, hooks = wp.hooks;

  wp.domReady(function () {
    [['core/button', ['fill', 'outline']], ['core/separator', ['wide', 'dots', 'default']], ['core/quote', ['plain', 'default']],
     ['core/image', ['rounded', 'default']], ['core/table', ['stripes', 'regular']], ['core/social-links', ['logos-only', 'pill-shape', 'default']]]
      .forEach(function (x) { x[1].forEach(function (n) { try { wp.blocks.unregisterBlockStyle(x[0], n); } catch (e) {} }); });
  });

  // the options' attributes on every block (matching the server's register_block_type_args filter)
  hooks.addFilter('blocks.registerBlockType', 'ci/options-attrs', function (settings) {
    settings.attributes = Object.assign({}, settings.attributes, {
      ciReveal: { type: 'boolean', default: false },
      ciMagnetic: { type: 'boolean', default: false },
      ciNoArrow: { type: 'boolean', default: false },
      ciShapes: { type: 'boolean', default: false },
      ciShowTo: { type: 'string', default: '' },
      ciSec: { type: 'string', default: '' }
    });
    return settings;
  });

  // "Show to" on Group blocks (1.43.0; CI_SHOW_TO in inc/block-styles.php): page tailoring, not access control
  var SHOW_TO = [['', 'Everyone'], ['signed-out', 'Signed out'], ['students', 'Students'], ['faculty', 'Faculty'], ['alumni', 'Alumni'],
    ['partners', 'Partners'], ['exhibitors', 'Exhibitors'], ['attendees', 'Expo Attendees'], ['presenters', 'Presenters']];
  function showLabel(v) { var m = SHOW_TO.filter(function (x) { return x[0] === v; })[0]; return m && v ? m[1] : ''; }

  hooks.addFilter('editor.BlockEdit', 'ci/options-panel', wp.compose.createHigherOrderComponent(function (BlockEdit) {
    return function (p) {
      var a = p.attributes || {}, btn = p.name === 'core/button', grp = p.name === 'core/group';
      return el(Fragment, null, el(BlockEdit, p),
        p.isSelected ? el(BE.InspectorAdvancedControls, null,
          el(C.ToggleControl, { label: 'Reveal on scroll', help: 'Fades in as it comes into view (not for people who turn motion off).', checked: !!a.ciReveal, onChange: function (v) { p.setAttributes({ ciReveal: v }); }, __nextHasNoMarginBottom: true }),
          btn ? el(C.ToggleControl, { label: 'Magnetic', help: 'Leans toward the pointer.', checked: !!a.ciMagnetic, onChange: function (v) { p.setAttributes({ ciMagnetic: v }); }, __nextHasNoMarginBottom: true }) : null,
          btn ? el(C.ToggleControl, { label: 'No arrow', checked: !!a.ciNoArrow, onChange: function (v) { p.setAttributes({ ciNoArrow: v }); }, __nextHasNoMarginBottom: true }) : null,
          grp ? el(C.SelectControl, { label: 'Show to', help: 'Who sees this group on the page. It tailors the page; it doesn’t keep anything private.', value: showLabel(a.ciShowTo) ? a.ciShowTo : '', options: SHOW_TO.map(function (x) { return { value: x[0], label: x[1] }; }), onChange: function (v) { p.setAttributes({ ciShowTo: v }); }, __nextHasNoMarginBottom: true, __next40pxDefaultSize: true }) : null,
          grp ? el(C.ToggleControl, { label: 'Floating shapes', help: 'An orange circle and a quarter circle drift behind it, as on the Expo pages.', checked: !!a.ciShapes, onChange: function (v) { p.setAttributes({ ciShapes: v }); }, __nextHasNoMarginBottom: true }) : null
        ) : null);
    };
  }, 'withCiOptions'));
  // show "No arrow" in the canvas too, and a group's "Shown to: …" tag
  hooks.addFilter('editor.BlockListBlock', 'ci/options-class', wp.compose.createHigherOrderComponent(function (BLB) {
    return function (p) {
      var a = p.attributes || {};
      if (p.name === 'core/button' && a.ciNoArrow) return el(BLB, Object.assign({}, p, { className: ((p.className || '') + ' ci-no-arrow').trim() }));
      var l = p.name === 'core/group' ? showLabel(a.ciShowTo) : '';
      if (l) return el(BLB, Object.assign({}, p, { className: ((p.className || '') + ' ci-show-to').trim(), wrapperProps: Object.assign({}, p.wrapperProps, { 'data-ci-show-label': 'Shown to: ' + l }) }));
      return el(BLB, p);
    };
  }, 'withCiOptionsClass'));

  wp.blocks.registerBlockType('ci/breadcrumbs', {
    edit: function (p) { return el('div', BE.useBlockProps(), el(wp.serverSideRender, { block: 'ci/breadcrumbs', attributes: {} })); },
    save: function () { return null; }
  });

  // The site header and footer (in the Header and Footer template parts): wording and which buttons show are settings
  var PARTS = window.CI_PARTS || { text: {}, toggles: {} };
  [['ci/header', 'Header', 'The menu panels are the Main navigation menu.'], ['ci/footer', 'Footer', 'The columns are the Footer columns and Elsewhere menus.']].forEach(function (x) {
    var name = x[0];
    wp.blocks.registerBlockType(name, {
      apiVersion: 3, title: 'Site ' + x[1].toLowerCase(), category: 'careers-industry', icon: 'admin-site', supports: { inserter: false, html: false },
      edit: function (p) {
        var a = p.attributes;
        return el(Fragment, null,
          el(BE.InspectorControls, null,
            el(C.PanelBody, { title: 'Show', initialOpen: true },
              (PARTS.toggles[name] || []).map(function (t) {
                return el(C.ToggleControl, { key: t[0], label: t[1], checked: a[t[0]] !== false, onChange: function (v) { var o = {}; o[t[0]] = v; p.setAttributes(o); }, __nextHasNoMarginBottom: true });
              }),
              el('p', null, x[2] + ' ', el('a', { href: PARTS.menus, target: '_blank', rel: 'noopener' }, 'Edit menus'))
            ),
            el(C.PanelBody, { title: 'Wording', initialOpen: true },
              (PARTS.text[name] || []).map(function (t) {
                return el(C.TextControl, { key: t[0], label: t[1], value: a[t[0]] || t[2], onChange: function (v) { var o = {}; o[t[0]] = v === t[2] ? '' : v; p.setAttributes(o); }, help: a[t[0]] ? null : 'The original wording.', __nextHasNoMarginBottom: true });
              })
            )
          ),
          el('div', BE.useBlockProps({ className: 'ci-part-preview' }), el(C.Disabled, null, el(wp.serverSideRender, { block: name, attributes: a, httpMethod: 'POST' })))
        );
      },
      save: function () { return null; }
    });
  });

  // Preview in dark mode: the canvas switches; the site follows each visitor's own setting
  if (wp.plugins && (wp.editor && wp.editor.PluginDocumentSettingPanel || wp.editPost && wp.editPost.PluginDocumentSettingPanel)) {
    var PDSP = (wp.editor && wp.editor.PluginDocumentSettingPanel) || wp.editPost.PluginDocumentSettingPanel;
    wp.plugins.registerPlugin('ci-dark-preview', {
      render: function () {
        var st = wp.element.useState(false), on = st[0];
        var apply = function (v) {
          st[1](v);
          var f = document.querySelector('iframe[name="editor-canvas"]'), docs = [document];
          if (f && f.contentDocument) docs.push(f.contentDocument);
          docs.forEach(function (d) { if (v) d.documentElement.setAttribute('data-theme', 'dark'); else d.documentElement.removeAttribute('data-theme'); });
        };
        return el(PDSP, { name: 'ci-dark-preview', title: 'Appearance' },
          el(C.ToggleControl, { label: 'Preview in dark mode', help: 'Visitors see the page in light or dark mode, following their own setting.', checked: on, onChange: apply, __nextHasNoMarginBottom: true }));
      }
    });
  }
})(window.wp);
