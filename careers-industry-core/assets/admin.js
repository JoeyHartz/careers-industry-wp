/* Photo picker on the Events Calendar settings page. */
document.addEventListener('click', function (e) {
  var pick = e.target.closest('[data-cic-pick]'), clear = e.target.closest('[data-cic-clear]');
  if (!pick && !clear) return;
  e.preventDefault();
  var box = (pick || clear).closest('[data-cic-photo]'), input = box.querySelector('input'), img = box.querySelector('img'), rm = box.querySelector('[data-cic-clear]');
  if (clear) { input.value = ''; img.src = img.dataset.fallback || ''; img.hidden = !img.dataset.fallback; rm.hidden = true; return; }
  if (!window.wp || !wp.media) return;
  var f = wp.media({ title: 'Choose photo', button: { text: 'Use this photo' }, library: { type: 'image' }, multiple: false });
  f.on('select', function () {
    var a = f.state().get('selection').first().toJSON();
    input.value = a.id; img.src = (a.sizes && (a.sizes.medium || a.sizes.thumbnail) || a).url; img.hidden = false; rm.hidden = false;
    var none = box.querySelector('.cic-ph__none'); if (none) none.remove();
  });
  f.open();
});
