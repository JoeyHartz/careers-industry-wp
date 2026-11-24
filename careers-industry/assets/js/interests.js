/*! Careers & Industry: Career Interests, the piece the Pathways page and the account page share. */
/* A student's Career Interests are the Pathways and Industries they ticked: { pathways: [id…], industries: [id…] }.
   Both pages change the list with toggle() and send each change with one sender(), so they can't drift. Loaded only on pages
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

  /* change(kind, id, on) for one page: each tick or untick is sent on its own, so a page left open (another tab, a
     phone) can't overwrite ticks made somewhere else with the list it loaded, and a change that fails undoes only
     itself. They go out one at a time and in order, so ticking and unticking the same box quickly ends as it was
     left. Each call's promise is that change's own answer: the account as the server now has it, or its error.
     change.busy() is how many are not answered yet: when it reaches 0 the page can show the server's list. */
  function sender(api) {
    var chain = Promise.resolve(), n = 0;
    function change(kind, id, on) {
      n++;
      var p = chain.then(function () { return api('me/career-interests', { method: 'POST', body: { kind: kind, id: id, on: !!on } }); });
      chain = p.then(function () {}, function () {}); // the next one goes whether this one was saved or not
      var done = function () { n--; };
      p.then(done, done);
      return p;
    }
    change.busy = function () { return n; };
    return change;
  }

  /* The programs with the student's own major first (programs are the Pathways page's [name, …, slug at 5]). */
  function order(programs, major) {
    var mine = programs.filter(function (o) { return o[5] === major; });
    return mine.length ? mine.concat(programs.filter(function (o) { return o[5] !== major; })) : programs.slice();
  }

  window.CI_INTERESTS = { LIMITS: LIMITS, NOTE: NOTE, over: over, toggle: toggle, sender: sender, order: order };
})();
