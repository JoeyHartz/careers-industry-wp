/*! Careers & Industry: Community page sections. */
/* Loaded only on pages that show these sections (inc/setup.php, ci_section_files()). Each SECTION(id, title, fn)
   draws one section; A is what site.js shares with them (its wording helpers, data and state, read live). */
(window.CI_SECS = window.CI_SECS || []).push(function (A) {
  'use strict';
  var SECTION = A.SECTION, T = A.T, TD = A.TD, art = A.art, esc = A.esc, pageHead = A.pageHead, partnerCards = A.partnerCards, rows = A.rows, split = A.split, waysGrid = A.waysGrid;

  SECTION('community.head', 'Page heading', function () {
    return pageHead(T('Community|Page label › Group', 'Partners'), T('Community|Page label', 'For community partners'), 'Community', T('Community|Intro', 'Nonprofits and public organizations in Champaign-Urbana and across Champaign County, working with students on real community needs.'));
  });
  SECTION('community.why', 'Good for both sides', function () {
    return split(T('Community|Good for both sides › Eyebrow', 'Why'), T('Community|Good for both sides › Heading', 'Good for <i>both sides</i>'), '<div class="two-col"><div><span class="eyebrow">' + T('Community|Good for both sides › For your organization, heading', 'For your organization') + '</span>' + rows(TD('Community|Good for both sides › For your organization', [['Fresh thinking', 'Design students take on a real need: a campaign, a wayfinding system, a service, a product.'], ['Local talent', 'Get to know designers who study and live in the community.']], ['Topic', 'Detail'])) + '</div><div><span class="eyebrow">' + T('Community|Good for both sides › For students, heading', 'For students') + '</span>' + rows(TD('Community|Good for both sides › For students', [['Real clients', 'Work with people who will use what they make.'], ['Community impact', 'See design change something close to home.']], ['Topic', 'Detail'])) + '</div></div>');
  });
  SECTION('community.ways', 'Work together', function () {
    return split(T('Community|Work together › Eyebrow', 'Ways in'), T('Community|Work together › Heading', 'Work <i>together</i>'), waysGrid(TD('Community|Work together › Tiles', [
        { k: 'Studio course', t: 'Bring a project', d: 'Propose a community challenge for a studio course. Fall proposals due April 1, spring proposals due November 1.', go: 'How studios work', href: '#partners/studios', tone: 'hot' },
        { k: 'Internships', t: 'Host an intern', d: 'Students can earn course credit for internships with nonprofits and public organizations.', go: 'Internships for credit', href: '#credit' },
        { k: 'Feb 10, 2027', t: 'Meet students', d: 'Table at the spring career fair. Nonprofit and public-sector rates available.', go: 'Fair details', href: '#events' },
        { k: 'Any time', t: 'Start a conversation', d: 'Not sure what fits yet? Tell us about your organization and what you need.', go: 'Get in touch', action: 'Other', tone: 'dark' }
      ], {_: {k: 'Small label', t: 'Headline', d: 'Text', go: 'Link label', action: 'Opens the contact form with this topic (leave blank to use “Goes to”)', href: 'Goes to (#page)', tone: 'Color (blank, hot or dark)'}})));
  });
  SECTION('community.partners', 'Partner logos', function () {
    return (A.COMMUNITY.length ? split(T('Community|Partners › Eyebrow', 'Partners'), T('Community|Partners › Heading', 'Who we <i>work with</i>'), partnerCards(A.COMMUNITY, 'community')) : '');
  });
  SECTION('community.example', 'Recent work', function () {
    var ex = A.PROJECTS.filter(function (p) { return /Community/.test(p[0] + p[1]); })[0] || A.PROJECTS[0] || ['', '', 0]; // none left: an empty example, as convert-drawn.php does
    return split(T('Community|Recent work › Eyebrow', 'Example'), T('Community|Recent work › Heading', 'Recent <i>work</i>'), '<figure class="proj feature" style="margin:0">' + art(ex[2]) + '<figcaption><b class="serif">' + esc(ex[0]) + '</b><span class="muted">' + esc(ex[1]) + '</span></figcaption></figure>');
  });
});
