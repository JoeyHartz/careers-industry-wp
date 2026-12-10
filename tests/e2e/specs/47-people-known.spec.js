// People the site already knows: after an Expo is over, the people who took part are linked to Contacts (or Contacts are
// made for them, or they are held for staff to link) and logged as touchpoints. Serial; the helper route people-reset
// deletes the Expos, Organizations, Contacts and touchpoints this spec makes ("E2E People …"), and their held and done rows.
const crypto = require('crypto');
const { test, expect } = require('@playwright/test');

test.describe.configure({ mode: 'serial' });

const R = '/wp-json/ci-e2e/v1/';

const ACME = 'E2E People Acme';
const BETA = 'E2E People Beta';
const REP1 = 'e2e-people-rep1@acme.example';
const REP2 = 'e2e-people-rep2@beta.example';
const PANEL = 'e2e-people-pan@example.com';
const REVIEWER = 'e2e-people-rev@example.com';
const NEAR = 'e2e.people.near+expo@example.com';
const NEAR_CONTACT = 'e2epeoplenear@example.com';
const STUDENT = 'student3@illinois.edu'; // a student account (tests/e2e/setup.sh)
const SAM = 'e2e-people-namesake@example.org'; // a Contact with the student's name: near them, so only the student skip keeps them unheld

/** A person's key at an event, as cic_people_key() makes it. */
const personKey = (eventKey, email) => eventKey + '-' + crypto.createHash('md5').update(email.toLowerCase()).digest('hex').slice(0, 12);

async function state(request) {
  const r = await request.get(R + 'people-state?emails=' + encodeURIComponent([REP1, REP2, PANEL, REVIEWER, NEAR, STUDENT].join(',')));
  expect(r.ok(), await r.text()).toBeTruthy();
  return r.json();
}

async function run(request, data) {
  const r = await request.post(R + 'people-run', { data });
  expect(r.ok(), await r.text()).toBeTruthy();
  return r.json();
}

let seed;
let ev;

test.beforeAll(async ({ request }) => {
  await request.post(R + 'people-reset');
});
test.afterAll(async ({ request }) => {
  await request.post(R + 'people-reset');
});

test('after an Expo is over, everyone who took part is linked, created or held, and logged once', async ({ request }) => {
  const r = await request.post(R + 'people-seed', {
    data: {
      reps: [
        { name: 'E2E People Rep One', email: REP1, org: ACME },
        { name: 'E2E People Rep Two', email: REP2, org: BETA },
        { name: 'Sam student3', email: STUDENT, org: BETA },
      ],
      panelists: [{ name: 'E2E People Panelist', email: PANEL }],
      reviewers: [
        { name: 'E2E People Reviewer', email: REVIEWER, org: ACME, title: 'Art Director' },
        { name: 'E2E People Nearby', email: NEAR, org: 'Somewhere Else', title: '' },
      ],
      contacts: [
        { name: 'E2E People Known', email: REP1, org: ACME },
        { name: 'E2E People Near Contact', email: NEAR_CONTACT },
        { name: 'Sam student3', email: SAM },
      ],
      over: true,
    },
  });
  expect(r.ok(), await r.text()).toBeTruthy();
  seed = await r.json();
  ev = 'expo-' + seed.expo;
  const [known, nearContact] = seed.contacts;

  const n = await run(request, { kind: 'expo', id: String(seed.expo) });
  // Rep One is linked; Rep Two, the Panelist and the Reviewer are new Contacts; the near one is held; the student is skipped
  expect(n).toEqual({ linked: 1, created: 3, held: 1, skipped: 1, orgs: 2 });

  const s = await state(request);
  const orgTps = s.touchpoints.filter((t) => t.source.startsWith('o:'));
  // each Exhibitor's Organization has exactly one touchpoint for the Expo, about the Organization alone
  for (const name of [ACME, BETA]) {
    const mine = orgTps.filter((t) => t.org === seed.orgs[name]);
    expect(mine, name).toHaveLength(1);
    expect(mine[0]).toMatchObject({ source: `o:${ev}-${seed.orgs[name]}`, contact: 0, kind: 'career_fair' });
    expect(mine[0].summary).toMatch(/^Exhibitor at E2E People Expo .+\.$/);
    // and its source is a done key, so it is never written again
    expect(s.done[`o:${ev}-${seed.orgs[name]}`]).toBeGreaterThan(0);
  }

  // the Reviewer's new Contact has one touchpoint, a portfolio review, about the Contact only
  const reviewer = s.contacts[REVIEWER];
  expect(reviewer).toBeGreaterThan(0);
  const revTps = s.touchpoints.filter((t) => t.contact === reviewer);
  expect(revTps).toHaveLength(1);
  expect(revTps[0]).toMatchObject({ source: 'p:' + personKey(ev, REVIEWER), org: 0, kind: 'portfolio_review' });
  expect(revTps[0].summary).toMatch(/^Reviewer at E2E People Expo .+\.$/);

  // a Representative whose email is an existing Contact's is linked to it, not made again
  expect(s.contacts[REP1]).toBe(known);
  const repTps = s.touchpoints.filter((t) => t.contact === known);
  expect(repTps).toHaveLength(1);
  expect(repTps[0]).toMatchObject({ source: 'p:' + personKey(ev, REP1), kind: 'career_fair' });
  expect(repTps[0].summary).toMatch(/^Representative at E2E People Expo .+\.$/);
  expect(s.done[personKey(ev, REP1)]).toBe(known);

  // a near match is held with that Contact as its suggestion, and has no touchpoint and no Contact of its own
  const nearKey = personKey(ev, NEAR);
  expect(s.held[nearKey]).toMatchObject({ key: nearKey, event: ev, email: NEAR, name: 'E2E People Nearby', roles: ['reviewer'], sugg: [{ id: nearContact, why: 'Same email apart from dots or a +tag' }] });
  expect(s.touchpoints.filter((t) => t.source === 'p:' + nearKey)).toHaveLength(0);
  expect(s.contacts[NEAR]).toBe(0);
  expect(s.done[nearKey]).toBeUndefined();

  // the student gets nothing: no Contact, no row (though a Contact has their name), no touchpoint, and their name is in
  // no summary
  const stuKey = personKey(ev, STUDENT);
  expect(s.contacts[STUDENT]).toBe(0);
  expect(s.held[stuKey]).toBeUndefined();
  expect(s.done[stuKey]).toBeUndefined();
  expect(s.touchpoints.filter((t) => t.source.includes(stuKey))).toHaveLength(0);
  for (const t of s.touchpoints) expect(t.summary).not.toMatch(/student3|Sam/i);
});

test('a second run of the same Expo changes nothing', async ({ request }) => {
  const before = await state(request);
  const n = await run(request, { kind: 'expo', id: String(seed.expo) });
  expect(n).toMatchObject({ linked: 0, created: 0, held: 1 });
  expect(await state(request)).toEqual(before);
});

test('an Exhibitor touchpoint staff deleted is not written again', async ({ request }) => {
  const src = `o:${ev}-${seed.orgs[ACME]}`;
  const n = await run(request, { kind: 'expo', id: String(seed.expo), drop: src });
  expect(n).toEqual({ linked: 0, created: 0, held: 1, skipped: 5, orgs: 2 }); // done keys count as skipped
  const s = await state(request);
  expect(s.touchpoints.filter((t) => t.source === src)).toHaveLength(0);
  expect(s.done[src]).toBeGreaterThan(0);
  expect(s.touchpoints.filter((t) => t.source === `o:${ev}-${seed.orgs[BETA]}`)).toHaveLength(1);
});

test('an Erasure by a held person’s email removes their held row', async ({ request }) => {
  const nearKey = personKey(ev, NEAR);
  expect((await state(request)).held[nearKey]).toBeTruthy();
  const r = await request.post(R + 'relp-erase', { data: { email: NEAR } });
  expect(r.ok(), await r.text()).toBeTruthy();
  const s = await state(request);
  expect(s.held[nearKey]).toBeUndefined();
  // the rest stays as it was
  expect(s.done[personKey(ev, REP1)]).toBeTruthy();
});
