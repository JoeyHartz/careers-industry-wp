/*! Careers & Industry: PostHog analytics, on front-end pages only while a Project API key is set. */
/* inc/setup.php loads this only when cic_analytics_front_config() gives a config (never for Administrators or in wp-admin)
   and inlines it first as window.CIAnalytics: { key, host, assets, id, role }, where id is the Analytics ID and role the
   mapped role, both null signed out. Nothing else about the person reaches the browser or PostHog.
   Privacy rules held here: every query parameter but utm_* and every hash but a plain tab name (#students) is cut from
   URLs before an event leaves (clean()), replay masks every input, and recording and autocapture pause while any
   [data-ci-private] element is on the page. A new screen that shows another person's Personal Data adds
   data-ci-private and ph-no-capture to its outer element.
   Everything sits in try/catch: a slow, failing or blocked PostHog never breaks the page. */
(function () {
  var A = window.CIAnalytics;
  if (!A || !A.key) return;
  var paused = false;

  // the hash survives only when it is a plain tab name: #app-12 holds an application's ID
  var KEEP_HASH = /^#[a-z-]+$/;

  /** A URL with every query parameter cut but utm_*, and its hash cut unless it is a plain tab name. */
  function cleanUrl(u) {
    if (typeof u !== 'string' || u === '') return u;
    var h = u.indexOf('#');
    var hash = h < 0 ? '' : u.slice(h);
    var rest = h < 0 ? u : u.slice(0, h);
    var q = rest.indexOf('?');
    var base = q < 0 ? rest : rest.slice(0, q);
    var kept = q < 0 ? [] : rest.slice(q + 1).split('&').filter(function (p) { return /^utm_/.test(p.split('=')[0]); });
    return base + (kept.length ? '?' + kept.join('&') : '') + (KEEP_HASH.test(hash) ? hash : '');
  }

  // the URL properties PostHog sets on events and on the person ($set, $set_once): $current_url, $referrer,
  // $initial_referrer and $pathname, and their $initial_ / $session_entry_ / $prev_pageview_ relatives, which hold the same URLs
  var URL_KEY = /(url|referrer|pathname)$/i;
  var CUT = ['$current_url', '$referrer', '$initial_referrer', '$pathname'];

  /** Cleans, in place, every URL property of one object of properties. */
  function cleanProps(o) {
    if (!o || typeof o !== 'object') return;
    Object.keys(o).forEach(function (k) {
      if (URL_KEY.test(k) && typeof o[k] === 'string') o[k] = cleanUrl(o[k]);
    });
  }

  /**
   * PostHog's before_send: the event with its URLs cleaned, or null for an autocapture event while paused. Pure apart
   * from the pause flag, and never throws: on any error the URL properties are emptied instead.
   */
  function clean(event) {
    try {
      if (!event) return event;
      if (paused && event.event === '$autocapture') return null;
      var p = event.properties;
      if (p) {
        cleanProps(p);
        cleanProps(p.$set);
        cleanProps(p.$set_once);
        if (typeof p.$elements_chain === 'string') {
          // attr__href="…" and href="…" both end in href="…"; a quote inside the value is written \"
          p.$elements_chain = p.$elements_chain.replace(/href="((?:[^"\\]|\\.)*)"/g, function (m, u) {
            return 'href="' + cleanUrl(u.replace(/\\(.)/g, '$1')).replace(/["\\]/g, '\\$&') + '"';
          });
        }
        // replay's Meta snapshot (type 4) holds the page's own address; compressed snapshot data (a string) is left alone
        if (event.event === '$snapshot' && Array.isArray(p.$snapshot_data)) {
          p.$snapshot_data.forEach(function (snap) {
            if (snap && snap.type === 4 && snap.data && typeof snap.data.href === 'string') snap.data.href = cleanUrl(snap.data.href);
          });
        }
        (Array.isArray(p.$elements) ? p.$elements : []).forEach(function (el) {
          if (!el) return;
          ['attr__href', 'href'].forEach(function (k) { if (typeof el[k] === 'string') el[k] = cleanUrl(el[k]); });
          if (el.attributes && typeof el.attributes.attr__href === 'string') el.attributes.attr__href = cleanUrl(el.attributes.attr__href);
        });
      }
      cleanProps(event.$set);
      cleanProps(event.$set_once);
      return event;
    } catch (e) {
      try {
        CUT.forEach(function (k) { event.properties[k] = ''; });
      } catch (e2) { /* nothing more to empty */ }
      return event;
    }
  }

  A.clean = clean;
  A.paused = function () { return paused; };

  /** Pause recording while a [data-ci-private] element is on the page, and start it again when the last one goes. */
  function checkPrivate() {
    try {
      var has = !!document.querySelector('[data-ci-private]');
      if (has && !paused) {
        paused = true;
        window.posthog.stopSessionRecording();
      } else if (!has && paused) {
        paused = false;
        window.posthog.startSessionRecording();
      }
    } catch (e) { /* PostHog failing never breaks the page */ }
  }

  /** Once the library has loaded: who this browser is, and the pause. */
  function loaded(ph) {
    try {
      if (A.id) {
        // a browser still holding another account's Analytics ID (say, an erased one) starts over first
        if (ph.get_property('$user_state') === 'identified' && ph.get_distinct_id() !== A.id) ph.reset();
        ph.identify(A.id, { role: A.role });
      } else if (ph.get_property('$user_state') === 'identified') {
        ph.reset(); // signed out now: stop using the account's Analytics ID
      }
    } catch (e) { /* as above */ }
    checkPrivate();
    try {
      new MutationObserver(checkPrivate).observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['data-ci-private'] });
    } catch (e) { /* as above */ }
  }

  try {
    // PostHog's standard snippet, written out for the one default instance this site uses: a stub window.posthog that
    // queues calls until <assets>/static/array.js loads, replaces it and replays them.
    (function (d, ph) {
      if (ph.__SV || (window.posthog && window.posthog.__loaded)) return;
      window.posthog = ph;
      ph._i = [];
      ph.init = function (key, config) {
        var s = d.createElement('script');
        s.type = 'text/javascript';
        s.crossOrigin = 'anonymous';
        s.async = true;
        s.src = A.assets + '/static/array.js';
        var first = d.getElementsByTagName('script')[0];
        first.parentNode.insertBefore(s, first);
        ph.people = ph.people || [];
        ('init capture register register_once register_for_session unregister unregister_for_session getFeatureFlag ' +
          'getFeatureFlagPayload isFeatureEnabled reloadFeatureFlags updateEarlyAccessFeatureEnrollment getEarlyAccessFeatures ' +
          'on onFeatureFlags onSurveysLoaded onSessionId getSurveys getActiveMatchingSurveys renderSurvey canRenderSurvey ' +
          'identify setPersonProperties group resetGroups setPersonPropertiesForFlags resetPersonPropertiesForFlags ' +
          'setGroupPropertiesForFlags resetGroupPropertiesForFlags reset get_distinct_id getGroups get_session_id ' +
          'get_session_replay_url alias set_config startSessionRecording stopSessionRecording sessionRecordingStarted ' +
          'captureException loadToolbar get_property getSessionProperty createPersonProfile opt_in_capturing ' +
          'opt_out_capturing has_opted_in_capturing has_opted_out_capturing clear_opt_in_out_capturing debug').split(' ').forEach(function (m) {
          ph[m] = function () { ph.push([m].concat(Array.prototype.slice.call(arguments, 0))); };
        });
        ph._i.push([key, config, 'posthog']);
      };
      ph.__SV = 1;
    })(document, window.posthog || []);

    window.posthog.init(A.key, {
      api_host: A.host,
      persistence: 'cookie',
      autocapture: true,
      // autocapture sends no attribute values (data-id="57" on an Application row) and no element text
      mask_all_element_attributes: true,
      mask_all_text: true,
      // both send URLs that before_send doesn't see cleaned, and either can be turned on from PostHog's project settings
      capture_heatmaps: false,
      capture_performance: false,
      capture_pageview: true,
      capture_pageleave: true,
      disable_session_recording: false,
      // replays would carry REST responses, the X-WP-Nonce header and tokens in request addresses, and PostHog's project settings can switch these on
      session_recording: { maskAllInputs: true, recordHeaders: false, recordBody: false },
      enable_recording_console_log: false,
      before_send: clean,
      // identify, reset and the pause need the real library (the stub can't answer get_property), so they wait for it
      loaded: loaded,
    });

    // the account screen's tabs are hashes (#students): each is a page of its own to PostHog
    window.addEventListener('hashchange', function () {
      try { window.posthog.capture('$pageview'); } catch (e) { /* as above */ }
    });
  } catch (e) { /* PostHog failing never breaks the page */ }
})();
