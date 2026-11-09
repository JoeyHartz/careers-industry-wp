/* Editor placeholders for the theme's server-rendered blocks. */
(function (wp) {
  var el = wp.element.createElement, reg = wp.blocks.registerBlockType, BE = wp.blockEditor, C = wp.components;
  var VIEWS = window.CI_VIEWS || {};
  var HELP = {
    jobs: 'The job board reads the GitHub feed (Careers & Industry › Job Board).',
    events: 'Events come from the Illinois calendar (Careers & Industry › Events Calendar).',
    advising: 'Open times come from your published Outlook calendar (Careers & Industry › Advising).',
    pathways: 'Roles and Industries are edited under Careers & Industry › Roles / Industries.',
    portfolio: 'The scrolling guide is built into the theme. Student portfolios come from Careers & Industry › Student Portfolios.',
    employers: 'Partner cards come from Careers & Industry › Employers.', community: 'Partner cards come from Careers & Industry › Community Partners.',
    alumni: 'Alumni cards come from Careers & Industry › Alumni.', contact: 'Inquiries are emailed to the address in Careers & Industry › Site Settings.'
  };
  reg('ci/view', {
    apiVersion: 3, title: 'Careers & Industry section', category: 'careers-industry', icon: 'layout',
    attributes: { view: { type: 'string', default: 'home' } },
    edit: function (p) {
      var opts = Object.keys(VIEWS).map(function (k) { return { label: VIEWS[k], value: k }; });
      return el('div', BE.useBlockProps({ className: 'ci-ed-card' }),
        el('span', { className: 'k' }, 'Coded section'),
        el('h3', null, VIEWS[p.attributes.view] || p.attributes.view),
        el('p', null, 'This section is drawn by the theme. The page title and excerpt become its heading and intro. ' + (HELP[p.attributes.view] || '')),
        el(C.SelectControl, { label: 'Section', value: p.attributes.view, options: opts, onChange: function (v) { p.setAttributes({ view: v }); }, __nextHasNoMarginBottom: true }));
    },
    save: function () { return null; }
  });
  ['header', 'footer', 'page'].forEach(function (k) {
    reg('ci/' + k, {
      apiVersion: 3, title: k === 'page' ? 'Page content' : 'Site ' + k, category: 'careers-industry', icon: k === 'page' ? 'media-document' : 'admin-site', supports: { inserter: false, html: false },
      edit: function () { return el('div', BE.useBlockProps({ className: 'ci-ed-card' }), el('span', { className: 'k' }, 'Theme'), el('h3', null, k === 'page' ? 'Page content' : 'Site ' + k), el('p', null, k === 'page' ? 'Each page’s section or content appears here.' : 'Edit links in the theme file inc/chrome.php.')); },
      save: function () { return null; }
    });
  });
})(window.wp);
