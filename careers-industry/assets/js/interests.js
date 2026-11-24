/*! Careers & Industry: Career Interests, the piece the Pathways page and the account page share. */
/* A student's Career Interests are the Pathways and Industries they ticked: { pathways: [id…], industries: [id…] }.
   Both pages change the list with toggle() and send it with one saver(), so they can't drift. Loaded only on pages
   that show ticks (inc/setup.php). */
(function () {
  'use strict';
  var LIMITS = { pathways: 5, industries: 8 };
  var NOTE = 'The fewer you pick, the more useful this is to the people helping you.';

  /* More ticked than is useful to the people reading them (there is no limit; a note is shown). */
  function over(list) { return list.pathways.length > LIMITS.pathways || list.industries.length > LIMITS.industries; }

  /* A new list with id ticked or unticked under kind ('pathways' or 'industries'); the list given is left alone. */
  function toggle(list, kind, id, on) {
    var out = { pathways: list.pathways.slice(), industries: list.industries.slice() };
    var i = out[kind].indexOf(id);
    if (on && i < 0) out[kind].push(id);
    if (!on && i > -1) out[kind].splice(i, 1);
    return out;
  }

  /* save(list) for one page: each save sends the whole list, so they go out one at a time. While one is on its way,
     later lists replace a single waiting one, sent when the first lands; a quick run of ticks can't arrive out of order
     and leave an older list as the saved one. Every call gets the answer to the last list sent (or its error).
     list.asked (the screen after setting up) is passed on. */
  function saver(api) {
    var flying = false, queued = null, waiting = [];
    function send(list) {
      flying = true;
      var body = { pathways: list.pathways, industries: list.industries };
      if (list.asked) body.asked = true;
      api('me/career-interests', { method: 'POST', body: body }).then(function (r) { landed(null, r); }, function (e) { landed(e); });
    }
    function landed(err, r) {
      if (queued) { var next = queued; queued = null; send(next); return; } // a newer list is the one that counts
      flying = false;
      var w = waiting; waiting = [];
      w.forEach(function (p) { if (err) p[1](err); else p[0](r); });
    }
    return function (list) {
      return new Promise(function (ok, no) {
        waiting.push([ok, no]);
        if (flying) queued = list; else send(list);
      });
    };
  }

  /* The programs with the student's own major first (programs are the Pathways page's [name, …, slug at 5]). */
  function order(programs, major) {
    var mine = programs.filter(function (o) { return o[5] === major; });
    return mine.length ? mine.concat(programs.filter(function (o) { return o[5] !== major; })) : programs.slice();
  }

  window.CI_INTERESTS = { LIMITS: LIMITS, NOTE: NOTE, over: over, toggle: toggle, saver: saver, order: order };
})();
