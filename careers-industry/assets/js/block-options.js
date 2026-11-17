/*! Careers & Industry: block editor options (1.22.0).
 * - Removes core block styles that don't fit the design system (the theme's own are registered in PHP).
 * - Adds to every block's Advanced panel: Reveal on scroll; and for buttons, Magnetic and No arrow. They're applied
 *   when the page is drawn (inc/block-styles.php), so saved block markup never changes.
 * - Registers the Breadcrumbs block's editor view.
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
      ciNoArrow: { type: 'boolean', default: false }
    });
    return settings;
  });

  hooks.addFilter('editor.BlockEdit', 'ci/options-panel', wp.compose.createHigherOrderComponent(function (BlockEdit) {
    return function (p) {
      var a = p.attributes || {}, btn = p.name === 'core/button';
      return el(Fragment, null, el(BlockEdit, p),
        p.isSelected ? el(BE.InspectorAdvancedControls, null,
          el(C.ToggleControl, { label: 'Reveal on scroll', help: 'Fades in as it comes into view (not for people who turn motion off).', checked: !!a.ciReveal, onChange: function (v) { p.setAttributes({ ciReveal: v }); }, __nextHasNoMarginBottom: true }),
          btn ? el(C.ToggleControl, { label: 'Magnetic', help: 'Leans toward the pointer.', checked: !!a.ciMagnetic, onChange: function (v) { p.setAttributes({ ciMagnetic: v }); }, __nextHasNoMarginBottom: true }) : null,
          btn ? el(C.ToggleControl, { label: 'No arrow', checked: !!a.ciNoArrow, onChange: function (v) { p.setAttributes({ ciNoArrow: v }); }, __nextHasNoMarginBottom: true }) : null
        ) : null);
    };
  }, 'withCiOptions'));
  // show "No arrow" in the canvas too
  hooks.addFilter('editor.BlockListBlock', 'ci/options-class', wp.compose.createHigherOrderComponent(function (BLB) {
    return function (p) {
      return p.name === 'core/button' && p.attributes && p.attributes.ciNoArrow ? el(BLB, Object.assign({}, p, { className: ((p.className || '') + ' ci-no-arrow').trim() })) : el(BLB, p);
    };
  }, 'withCiOptionsClass'));

  wp.blocks.registerBlockType('ci/breadcrumbs', {
    edit: function (p) { return el('div', BE.useBlockProps(), el(wp.serverSideRender, { block: 'ci/breadcrumbs', attributes: {} })); },
    save: function () { return null; }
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
