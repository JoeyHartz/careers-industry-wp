/*! Careers & Industry: Community page sections. */
/* Loaded only on pages that show these sections (inc/setup.php, ci_section_files()). Each SECTION(id, title, fn)
   draws one section; A is what site.js shares with them (its wording helpers, data and state, read live). */
(window.CI_SECS = window.CI_SECS || []).push(function (A) {
  'use strict';
  var SECTION = A.SECTION, T = A.T, TD = A.TD, art = A.art, esc = A.esc, pageHead = A.pageHead, partnerCards = A.partnerCards, rows = A.rows, split = A.split, waysGrid = A.waysGrid;

  SECTION('community.head', 'Page heading', function () {
    var btn = T('Community|Intro › Button', 'Start a conversation'); // an empty saved label draws no button, as in the converted head (the $heads loop in convert-sections.php)
    return pageHead(T('Community|Page label › Group', 'Partners'), T('Community|Page label', 'For community partners'), 'Community', T('Community|Intro', 'Nonprofits and public organizations in Champaign-Urbana and Champaign County can host a design student as an intern or work with a class on a local need. Tell us what your organization needs, and we’ll help you find what fits.'), '', btn ? '<div class="phead-btns"><button class="btn hot" type="button" data-action="inquire" data-interest="Other">' + btn + ' ' + A.ARR + '</button></div>' : '');
  });
  SECTION('community.why', 'Good for both sides', function () {
    return split(T('Community|Good for both sides › Eyebrow', 'Why'), T('Community|Good for both sides › Heading', 'What each side gets'), '<div class="two-col"><div><span class="eyebrow">' + T('Community|Good for both sides › For your organization, heading', 'For your organization') + '</span>' + rows(TD('Community|Good for both sides › For your organization', [['Design help', 'Students work on something you need, such as a campaign, signage, a service or a product.'], ['Local designers', 'Get to know design students who study and live in your community.']], ['Topic', 'Detail'])) + '</div><div><span class="eyebrow">' + T('Community|Good for both sides › For students, heading', 'For students') + '</span>' + rows(TD('Community|Good for both sides › For students', [['Real clients', 'Work with people who will use what they make.'], ['Local impact', 'Students see their work used in their own community.']], ['Topic', 'Detail'])) + '</div></div>');
  });
  SECTION('community.ways', 'Work together', function () {
    return split(T('Community|Work together › Eyebrow', 'Ways in'), T('Community|Work together › Heading', 'Ways to work together'), waysGrid(TD('Community|Work together › Tiles', [
        { k: 'Internships', t: 'Host an intern', d: 'A student works with your team for a semester or a summer. We encourage paid internships. Students can also earn course credit for an internship. Contact Industry Relations to talk through what fits.', go: 'Talk about hosting an intern', action: 'Other', tone: 'hot' },
        { k: 'Studio course', t: 'Bring a project', d: 'Propose a community challenge for a studio course. Fall proposals due April 1, spring proposals due November 1.', go: 'How studios work', href: '#partners/studios' },
        { k: 'Each spring', t: 'Meet students', d: 'Host a table at the spring career fair. Nonprofit and public-sector rates are available.', go: 'Fair details', href: '#events' },
        { k: 'Any time', t: 'Start a conversation', d: 'Not sure what fits yet? Tell us about your organization and what you need.', go: 'Get in touch', action: 'Other', tone: 'dark' }
      ], {_: {k: 'Small label', t: 'Headline', d: 'Text', go: 'Link label', action: 'Opens the contact form with this topic (leave blank to use “Goes to”)', href: 'Goes to (#page)', tone: 'Color (blank, hot or dark)'}})));
  });
  SECTION('community.partners', 'Partner logos', function () {
    return (A.COMMUNITY.length ? split(T('Community|Partners › Eyebrow', 'Partners'), T('Community|Partners › Heading', 'Organizations we work with'), partnerCards(A.COMMUNITY, 'community')) : '');
  });
  SECTION('community.example', 'Recent work', function () {
    var ex = A.PROJECTS.filter(function (p) { return /Community/.test(p[0] + p[1]); })[0] || A.PROJECTS[0] || ['', '', 0]; // none left: an empty example, as convert-drawn.php does
    return split(T('Community|Recent work › Eyebrow', 'Example'), T('Community|Recent work › Heading', 'Recent work'), '<figure class="proj feature" style="margin:0">' + art(ex[2]) + '<figcaption><b class="serif">' + esc(ex[0]) + '</b><span class="muted">' + esc(ex[1]) + '</span></figcaption></figure>');
  });
});
