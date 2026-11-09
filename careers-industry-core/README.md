# Careers & Industry Core (plugin)

This plugin holds the data and logic for the Careers & Industry site. Pair it with the **Careers & Industry** theme.
Everything is under **Careers & Industry** in the WordPress admin menu.

## Feeds

| Settings page | What it reads | Notes |
|---|---|---|
| **Job Board** | `postings.json` from `github.com/JoeyHartz/design-job-board-feed` | Accepts a repo link, a GitHub file link, or a direct JSON link. Refreshed every 10 min in the background and cached. Keeps a last good copy if GitHub is down. Served at `/wp-json/ci/v1/jobs`. |
| **Events Calendar** | Illinois calendar **8214** | Accepts the list link, the number, or the iCal link. If one fails it tries the calendar's other feeds, then RSS. Keeps a last good copy. Repeating series show once. |
| **Advising** | Your published Outlook calendar (ICS, busy times only) | See below. |

### Events: type → page

Every event shows on Fairs & Events. Its calendar event type (the first category) also places it on one page by default:

| Calendar type | Page |
|---|---|
| Conference/Workshop | Workshops |
| Lectures | Guest Speakers |
| Exhibition | Exhibitions |
| Meeting | Portfolio Reviews |
| Informational | Field Trips |
| Professional Development | Illinois Design Expo |
| anything else | full calendar only |

The table is editable on the settings page.

Each upcoming event can also be changed on its own:

- **Page:** any of the six pages, *Full calendar only*, or *Hide from site*
- **Audience:** students, partners or both
- **Photo**

Choices apply to every date of a repeating series.

## Advising scheduler

How it works:

- **Open times:** students see open times for the next 14 days, built from your published Outlook calendar and the weekly hours you set.
- **Blocking statuses:** Busy, Away and Tentative block time by default. Free never does.
- **A request:**
  1. Holds the time as **pending**.
  2. Emails you **Confirm** and **Decline** links (signed, single-use).
  3. Emails the student that it isn't confirmed yet.
- **On confirm:** you and the student both get a **calendar invite**. Accept yours so the time shows as busy.
- **Release:** requests nobody answers are released automatically, after 48 hours or 2 hours before the slot.
- **Admin page:** shows a 14-day grid (open / busy / pending / confirmed) and the request list, with Confirm, Decline and Cancel buttons.

**Settings:**

- calendar link and refresh time
- which statuses block time
- weekly hours per day, e.g. `9:00-12:00, 1pm-4pm`
- blocked dates
- length, start interval, buffer, lead time, window, daily limit
- in-person room, virtual meeting link
- topics, and whether bookings are limited to @illinois.edu emails
- email names and addresses
- the backup Bookings link
- how long requests are kept

**Invites:** set *Invites come from* to a shared or site mailbox, not your own address. Then use **Send me a test invite** to check delivery.

**Virtual meetings:** WordPress can't create a new Teams meeting without a Microsoft login. Virtual meetings use your fixed personal meeting link instead.

## Collections

Each collection uses a simple form, not the block editor.

| Collection | Shows on | Fields |
|---|---|---|
| Student Portfolios | Portfolio › Student portfolios | name, Major, year, link, format, length, featured work, cover (featured image) |
| Employers | Employers, the partner strip | website, location, level, ways engaged, industries, majors hired, logo |
| Community Partners | Community | focus, location, website, summary, semesters, logo |
| Alumni | Alumni | name, Major, year, title, company, ways involved, photo |
| Roles | Pathways | title, area for ID, area for GD (sets the Major), level, industries |
| Industries | Pathways | name, Major, one-line description |

**Starter content:**

- Roles and Industries come pre-filled with the roles and industries from the site.
- The five current partners are added as published Employers.
- Sample drafts are added for Student Portfolios, Alumni and Community Partners. Drafts never appear on the site: replace their details, then publish once you have the person's consent by email.

## Other

- **Inquiries:** the "Start an inquiry" form emails the address in **Site Settings** and saves a copy under **Inquiries**. It has spam protection (a hidden field and a rate limit).
- **Site Settings:**
  - the public contact email
  - where inquiries go and the inquiry topics
  - the "From" name and address for all email
- **Overview:** status of every feed, a check that email (SMTP) is set up, and collection counts.

## Background tasks (WordPress Cron)

- **Every 10 minutes:** the job and event feeds refresh.
- **Every 5 minutes:** the advising calendar refreshes, and unanswered requests are released.

These run through WordPress Cron, which needs no server setup but only runs when the site gets a visit. The site doesn't rely on it alone:
- **Feeds:** each feed refreshes itself when its cached copy runs out.
- **Unanswered requests:** they're also checked whenever Career Advising or the Advising admin page is opened.

A quiet stretch never shows visitors out-of-date times or keeps a stale hold.

If the site ever gets very little traffic, a server cron job hitting `wp-cron.php` makes the timing exact. It's optional.
