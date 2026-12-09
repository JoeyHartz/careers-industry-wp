/*! Careers & Industry: Home page sections. */
/* Loaded only on pages that show these sections (inc/setup.php, ci_section_files()). Each SECTION(id, title, fn)
   draws one section; A is what site.js shares with them (its wording helpers, data and state, read live). */
(window.CI_SECS = window.CI_SECS || []).push(function (A) {
  'use strict';
  var HN = A.HN, SECTION = A.SECTION, T = A.T, countdownDays = A.countdownDays, esc = A.esc, attr = A.attr, marquee = A.marquee;

  // the search box under the hero's heading: the live part of the hero (a feature on a page built from blocks)
  function homeFinder() {
    return '<div class="finder"><label for="home-find">' +
      T('Home|Hero › Finder label', 'What are you working on?') +
      '</label><div class="find-field"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><input id="home-find" type="text" autocomplete="off" placeholder="' +
      attr(T('Home|Hero › Finder placeholder', 'Try “internship credit” or “portfolio”')) +
      '"></div><div class="find-chips" id="home-chips"></div></div>';
  }
  SECTION('home.hero', 'Hero', function () {
    return '<section class="wrap hero"><p class="eyebrow">' +
      T('Home|Hero › Eyebrow', 'Industry Relations &amp; Careers · School of Art &amp; Design · Illinois') +
      '</p>' +
      '<h1><span class="ln" style="--k:0"><span>' +
      T('Home|Hero › Headline, line 1', 'Your design') +
      '</span></span><span class="ln b" style="--k:1"><span>' +
      T('Home|Hero › Headline, line 2', 'career,') +
      '</span></span><span class="ln i" style="--k:2"><span class="swash-wrap">' +
      T('Home|Hero › Headline, line 3', 'step by step.') +
      '<svg class="swash" viewBox="0 0 600 40" preserveAspectRatio="none" aria-hidden="true"><path d="M6 28 C 120 8, 260 36, 380 18 S 560 10, 594 22"/></svg></span></span></span></h1>' +
      '<div class="hero-foot"><p class="lede">' +
      T('Home|Hero › Intro', 'Guides, advising and events to help Industrial Design and Graphic Design students find internships and jobs. Employers, community partners and alumni can work with students here too.') +
      '</p>' +
      homeFinder() + '</div></section>';
  }, { core: function () { return '<div class="ci-core">' + homeFinder() + '</div>'; } });
  SECTION('home.week', 'This week', function () {
    var nx = A.upcoming[0];
    return '<section class="wrap" aria-label="This week"><div class="now" data-reveal>' +
      '<a class="tile" href="#jobs"><span class="k" id="hj-k">Open roles · loading feed</span><span class="num tabnum" id="hj-n">…</span><div id="hj-list"><div class="skel" style="border:0;padding:6px 0"><span></span><span style="height:14px"></span></div></div><span class="go">' +
      T('Home|This week › Jobs tile link', 'Browse the board') +
      ' ' +
      A.ARR +
      '</span></a>' +
      (nx ? '<a class="tile dark" href="#events"><span class="k">' + T('Home|This week › Calendar tile label', 'Next on the calendar') + '</span><span style="font:800 54px/.9 var(--serif);letter-spacing:-.04em">' + countdownDays(nx.dt) + '</span><b style="font:700 22px/1.15 var(--serif)">' + esc(nx.t) + '</b><span class="small" style="color:var(--mist)">' + nx.dt.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }) + ' · ' + esc(nx.time) + (nx.loc ? ' · ' + esc(nx.loc) : '') + '</span><span class="go">' + T('Home|This week › Calendar tile link', 'Full calendar') + ' ' + A.ARR + '</span></a>'
        : '<a class="tile dark" href="#events"><span class="k">' + T('Home|This week › Calendar tile label', 'Next on the calendar') + '</span><b style="font:700 30px/1.1 var(--serif)">' + T('Home|This week › Calendar tile when empty', 'No events scheduled yet.') + '</b><span class="small" style="color:var(--mist)">' + T('Home|This week › Calendar tile when empty, detail', 'Workshops, portfolio reviews and fairs are added through the year.') + '</span><span class="go">' + T('Home|This week › Calendar tile link', 'Full calendar') + ' ' + A.ARR + '</span></a>') +
      '<a class="tile hot" href="#expo"><span class="k">' +
      T('Home|This week › Expo tile label', 'Spring 2027 · Chicago') +
      '</span><span style="font:800 46px/.92 var(--serif);letter-spacing:-.04em">' +
      T('Home|This week › Expo tile headline', 'Illinois Design Expo') +
      '</span><span>' +
      T('Home|This week › Expo tile text', 'A daytime employer fair and an evening reception. Date to be announced.') +
      '</span><span class="go">' +
      T('Home|This week › Expo tile link', 'About the Expo') +
      ' ' +
      A.ARR +
      '</span></a>' +
      '</div></section>';
  });
  SECTION('home.strip', 'Partner names strip', function () {
    return marquee('', T('Home|Partner names strip label', 'Students and alumni have joined') + ' ');
  });
  SECTION('home.path', 'The path, year by year', function () {
    var chapters = A.PATH.map(function (p, i) {
      return '<li class="chapter" data-i="' + i + '"><span class="ch-num outline">' + String(i + 1).padStart(2, '0') + '</span><span class="when">' + esc(p[0]) + '</span><h3>' + esc(p[1]) + '</h3><p>' + esc(p[2]) + '</p><a class="btn magnetic" href="#' + attr(p[4]) + '" style="align-self:flex-start">' + esc(p[3]) + ' ' + A.ARR + '</a></li>';
    }).join('');
    return '<section class="wrap path" aria-labelledby="path-h"><div class="path-aside"><p class="eyebrow">' + HN() + ' — ' +
      T('Home|The path, year by year › Eyebrow', 'For students') +
      '</p><h2 id="path-h">' +
      T('Home|The path, year by year › Heading', 'Your path, year by year') +
      '</h2>' +
      '<div class="meter"><span class="pnum" id="pnum" aria-hidden="true">01</span><span class="pwhen" id="pwhen" aria-hidden="true">FIRST YEAR</span><div class="rail" aria-hidden="true"><span id="rail"></span></div><nav class="ticks" aria-label="Jump to a year">' +
      A.PATH.map(function (p, i) { return '<button type="button" data-action="path-go" data-i="' + i + '" aria-label="' + esc(p[0]) + '">' + esc(p[5] || p[0]) + '</button>'; }).join('') +
      '</nav></div></div>' +
      '<ol class="path-list" id="path-list">' +
      chapters +
      '</ol></section>';
  });
  SECTION('home.partners', 'For partners: ways in', function () {
    var cards = A.WAYS.map(function (w, i) {
      var meter = [1, 2, 3, 4, 5].map(function (x) { return '<span class="' + (x <= w[0] ? 'on' : '') + '"></span>'; }).join('');
      return '<article class="scard s' + i + '" style="--i:' + i + '"><div class="tx"><span class="tm">' + esc(w[1].toUpperCase()) + '</span><div class="meterbar" role="img" aria-label="Commitment ' + w[0] + ' of 5">' + meter + '</div><h3>' + esc(w[2]) + '</h3><p>' + esc(w[3]) + '</p></div><button class="btn solid magnetic" type="button" data-action="inquire" data-interest="' + esc(w[5]) + '">' + esc(w[4]) + ' ' + A.ARR + '</button></article>';
    }).join('');
    return '<section class="band" aria-labelledby="band-h"><div class="wrap"><p class="eyebrow">' + HN() + ' — ' +
      T('Home|For partners › Eyebrow', 'For industry partners') +
      '</p><h2 id="band-h">' +
      T('Home|For partners › Heading', 'Ways to work with our students') +
      '</h2><div class="stack" id="stack">' +
      cards +
      '</div></div></section>';
  });
  SECTION('home.dates', 'Dates', function () {
    var dcards = A.upcoming.slice(0, 7).map(function (e, i) {
      if (!e) return '';
      return '<a class="dcard c' + (i % 4) + '" href="#events" draggable="false"><span class="eyebrow" style="color:inherit">' + e.mon + ' · ' + esc(e.dow.toUpperCase()) + '</span><span class="d">' + e.day + '</span><h3>' + esc(e.t) + '</h3><span class="small">' + esc(e.time) + ' · ' + esc(e.loc) + '</span></a>';
    }).join('');
    return '<section class="dates" aria-labelledby="dates-h"><div class="wrap dates-head"><div><p class="eyebrow">' + HN() + ' — ' + T('Home|Dates › Eyebrow', 'Dates') + '</p><h2 id="dates-h">' +
      T('Home|Dates › Heading', 'Upcoming dates') +
      '</h2></div><div class="arrows"><button type="button" data-action="scroll-dates" data-dir="-1" aria-label="Earlier dates">←</button><button type="button" data-action="scroll-dates" data-dir="1" aria-label="Later dates">→</button></div></div><div class="scroller" id="scroller">' +
      (dcards || '<p class="muted" style="padding:24px clamp(16px,4vw,56px)">' + T('Home|Dates › When there are no dates', 'No dates scheduled yet. New ones are added through the year.') + ' <a class="link" href="#events">' + T('Home|Dates › Calendar link', 'See the calendar') + '</a></p>') +
      '</div></section>';
  }, { core: function (b, full) { return full(b).replace(/<div><p class="eyebrow">[\s\S]*?<\/h2><\/div>/, '<div></div>').replace('<section class="dates"', '<section class="dates ci-core-dates"'); } });
  SECTION('home.start', 'Start here', function () {
    return '<section class="wrap start" aria-labelledby="start-h"><h2 id="start-h" data-reveal>' +
      T('Home|Start here › Heading', 'Where to start') +
      '</h2><div class="start-grid" data-reveal style="--d:120ms">' +
      '<a class="btn hot big magnetic" href="#jobs">' +
      T('Home|Start here › Button 1', 'Browse open roles') +
      ' ' +
      A.ARR +
      '</a><a class="btn solid big magnetic" href="#partners">' +
      T('Home|Start here › Button 2', 'Partner with us') +
      ' ' +
      A.ARR +
      '</a><a class="btn big magnetic" href="#contact">' +
      T('Home|Start here › Button 3', 'Contact Industry Relations') +
      ' ' +
      A.ARR +
      '</a></div></section>';
  });
});
