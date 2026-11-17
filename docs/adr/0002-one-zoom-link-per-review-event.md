# Virtual Review Sessions share one staff-run Zoom meeting with breakout rooms

We wanted the site to generate a unique Zoom meeting for each Review Session, with full host control for the Reviewer. Zoom's limits rule that out:
- one host account can't run many meetings at once, so N simultaneous virtual Reviewers need N licensed hosts;
- partners and alumni can't be made hosts in advance, because alternative hosts must be licensed users on the same Zoom account;
- API access on the university's Zoom account requires an admin-approved Server-to-Server OAuth app.

So each virtual or hybrid Review Event has a single Event Zoom Link that staff enter and host. Every virtual Reviewer gets a named, numbered Reviewer Room (a breakout room), and students choose that room themselves. There is no Zoom API integration.

## Considered Options

- **A pool of licensed host accounts, with Reviewers claiming host by host key.** Rejected: it needs as many licences as simultaneous virtual Reviewers, plus API access.
- **Meetings created on each Reviewer's own Zoom account through OAuth.** Rejected: many Reviewers won't have or connect Zoom, and an app that outside accounts can connect may need Zoom Marketplace review.
- **Reviewers supplying their own links.** Rejected in favour of staff control on the day.
