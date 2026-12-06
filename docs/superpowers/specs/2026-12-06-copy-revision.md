# Copy revision: the approved wording

Exported on Dec. 6, 2026 from the Claude Doc "Careers & Industry website copy revision", which Joey Hartz reviews and edits. This file is the spec for `docs/superpowers/plans/2026-12-06-copy-revision.md`. If the doc changes before a phase starts, export it again and replace everything below this paragraph.

How to read the tables: each row is one editable field. **Field** is its label in the block editor's side panel, which is the part after `|` in its wording key (`Group|Label`) in `careers-industry/inc/site-text.json`. A cell with ` / ` between parts lists several fields of one row, in the order the Field cell names them. "(none)" in Current means a new field or row. "(accent removed)" means only the italic `<i>` comes out. A field not in any table keeps its wording, apart from the site-wide rules in Global Constraints of the plan.

## How to use this doc

This doc proposes new wording for every visitor-facing page, guide and message on the Careers & Industry site. It covers the 791 editable fields in `inc/site-text.json`, as of the latest main branch of JoeyHartz/careers-industry-wp. Each table lists only the fields that change. A field that isn't listed stays as it is.

Some things are out of scope for this pass: account screens, emails and WordPress admin screens. They live in the plugin, which has about 640 more sentences, and they can be a second pass.

The current copy is already plain and well organized. Most of the changes fall into these groups:

- **Headlines that perform instead of inform.** Lines like "Getting hired in design, demystified.", "One day in Chicago. Every door." and "Go work somewhere." become plain statements of what the section offers.
- **Wrong labels for the audience.** For example, the faculty notice on Career Advising is labeled "For students", and the faculty notice on Contact is labeled "For partners and alumni".
- **One name per thing.** "Careers staff" becomes "Industry Relations". "Chicago Expo" becomes "Illinois Design Expo". Partner-facing pages spell out "FAA" the first time.
- **Visible placeholders.** "\[TBA\]" shows up on 12 public fields. Each one gets a plain sentence, or the row is removed until the detail exists.
- **American English and sentence case.** "Tick" becomes "select", and all-caps labels (PROGRAM, DAYS) become sentence case. Use CSS for capitals if the design needs them, because screen readers can spell out words typed in capitals.
- **Errors that stop at the failure.** They now say what to do next.

The field names in the tables are the labels you see in the block editor's side panel, so you can find each one there. The plan that applies this wording is `docs/superpowers/plans/2026-12-06-copy-revision.md`.

## Voice guide

The voice guide is `docs/voice.md`. Every proposal below follows it.

## Decisions and facts to confirm

The current copy makes these claims, and I can't check them from the code. Confirm or correct each one before the wording ships.

- [ ] **Hard-coded dates.** "Wednesday, Jan 27, 6–8 pm, Art & Design Building Room 302" appears in the Portfolio and Resume promos. "Feb 10, 2027" appears on the Employers and Community tiles. These go stale. The proposed wording doesn't include them and points to the calendar instead.
- [ ] **Spring fair details for partners.** "Table, power, and two representatives", "Listing in the student fair guide", "Optional interview room", "Registration opens December 1" and "Nonprofit and public-sector rates". Confirm these with FAA Career Services. The fair is theirs.
- [ ] **Partnership level benefits.** Supporter lists "Early access to portfolio reviews", but it doesn't say whether that means reviewing students or seeing their work early. Studio Partner is tagged "Most common", which isn't true until partners exist.
- [ ] **Sponsored studio numbers.** "10–16 concepts", the week-by-week timeline and "Proposals due Apr 1 / Nov 1". Check them with the faculty who teach the studios.
- [ ] **Event details still marked \[TBA\].** These are workshop sign-up, talk recordings, field trip cost and destinations, Expo times and venue, student Expo registration, Expo travel, Expo pricing, and the alumni newsletter and LinkedIn group. The proposed wording removes the placeholder or replaces it with a plain sentence.
- [ ] **Contact form topics.** The "Give a talk" button opens the form on "Mentoring (alumni)", even for employers. "Host a visit" opens it on "Recruiting". The proposal is "Other" for both, or a new "Speaking or hosting" topic.
- [ ] **Home page year 1.** It tells students to "Meet FAA Career Services or your program's career liaison", but the button books advising with you. The proposal sends them to your advising.
- [ ] **"Fairs & Events" intro.** It mentions "industry days" and "portfolio nights". Neither is an Event Type on the site. The proposal lists the Event Types the site does have.
- [ ] **Expo after 2027.** The Expo moves to late September from fall 2027. Decide when the public copy should say so. The proposal leaves it out for now.

## Home and Quick find

The home page serves everyone, so the hero names students first and then the other audiences, in order of priority. Headings drop the italic accent word throughout the site. The theme’s Rising headline style and the section patterns need a matching change in code.

| Field | Current | Proposed |
| --- | --- | --- |
| Hero › Headline, lines 1–3 | Getting hired / in design, / demystified. | Your design / career, / step by step. |
| Hero › Intro | Portfolios, resumes, internships and interviews, explained step by step. Know what employers look for, what to do next, and be ready when the right opportunity opens. | Guides, advising and events to help Industrial Design and Graphic Design students find internships and jobs. Employers, community partners and alumni can work with students here too. |
| Hero › Finder placeholder | Try “credit” | Try “internship credit” or “portfolio” |
| This week › Calendar tile when empty | New dates coming soon. | No events scheduled yet. |
| This week › Calendar tile when empty, detail | Workshops, reviews and fairs are added through the year. | Workshops, portfolio reviews and fairs are added through the year. |
| This week › Expo tile text | Employer fair by day, reception by evening. Date \[TBA\]. | A daytime employer fair and an evening reception. Date to be announced. |
| This week › Expo tile link | Get involved | About the Expo |
| The path › Heading | The path, year by year. | Your path, year by year |
| Year 1 › Headline / Text | Look around. / Meet FAA Career Services or your program’s career liaison. Learn what designers actually do, and what you want to try first. | Explore. / Book a career advising appointment to talk through your interests. See what designers do day to day on Pathways, and go to a guest speaker talk. |
| Year 2 › Headline / Text | Build the book. / Discipline-specific portfolio and resume guidance, then a Portfolio Review Night with faculty and working designers. | Build your portfolio. / Use the portfolio and resume guides for your program, then get feedback at a portfolio review with faculty and working designers. |
| Year 3 › Headline / Text | Go work somewhere. / Land an internship and turn it into course credit: up to 4 credit hours, graded S/U, with a faculty supervisor. | Get an internship. / Find one on the job board, and earn up to 4 credit hours for it with a faculty supervisor. |
| Year 4 › Headline / Text | Meet everyone. / The FAA Spring Career & Internship Fair, the Illinois Design Expo in Chicago, and a job board refreshed every weekday. | Meet employers. / Go to the FAA Spring Career & Internship Fair and the Illinois Design Expo in Chicago, and check the job board, updated every weekday. |
| After Illinois › Headline / Text / Button | Come back. / Mentor students, sit on a panel, review portfolios, and hire the next class. / Stay connected | Stay involved. / Send us an update, review portfolios, speak on a panel, mentor students or hire new graduates. / Ways to help (goes to Alumni) |
| For partners › Heading | Start small. Stay for years. | Ways to work with our students |
| Dates › Heading | Mark the dates. | Upcoming dates |
| Dates › When there are no dates | New dates are added through the year. | No dates scheduled yet. New ones are added through the year. |
| Start here › Heading | Start here. | Where to start |
| Start here › Button 3 | Ask a question | Contact Industry Relations |

**Quick find suggestions.** The current list has two portfolio-review entries that go to different places, and one entry that is a noun instead of a task. The proposed fixes:

| Current | Proposed | Goes to |
| --- | --- | --- |
| Book a portfolio review | Book a one-on-one portfolio review | advising |
| Get my portfolio reviewed | Find a portfolio review night | reviews |
| Resume guide | Improve my resume | resume |
| Prepare for the career fair | Prepare for a career fair | events |
| Illinois Design Expo in Chicago | Learn about the Illinois Design Expo | expo |
| Post a job or internship | Post a role | contact |
| Partner as a nonprofit | Host an intern at a nonprofit | community |
| Give back as an alum | Send an alumni update | alumni |
| Talk to Industry Relations | Contact Industry Relations | contact |

## Student pages

On these pages, students should be able to answer two questions quickly: can I do this, and what do I do next? Each section ends in one action. The standing lines for international students and the job market appear once each, where they change what a student does.

### Jobs & Internships

| Field | Current | Proposed |
| --- | --- | --- |
| Intro | Internships, co-ops and entry-level roles for Industrial Design and Graphic Design students, including UI/UX and digital product roles, in the US and abroad. Checked every weekday morning; each listing links straight to the employer or the board it came from. | Internships, co-ops and entry-level roles for Industrial Design and Graphic Design students, including UI/UX and digital product roles, in the US and abroad. The list is updated every weekday morning. Each listing links to the employer’s posting or the job board it came from. |
| Intro, new second paragraph | (none) | Entry-level design roles are competitive. Apply widely, and search for every version of the title you want. |
| Filters › Program / Type / Where / Search | PROGRAM / TYPE / WHERE / SEARCH | Program / Type / Location / Search |
| Disclaimer | Listings are gathered by an automated search and can close without notice. Confirm dates, pay and eligibility on the employer’s site. For roles outside the US, check visa and work-authorization requirements with the employer and with Illinois International before applying. | Listings come from an automated search and can close without notice. Check dates, pay and eligibility on the employer’s site. International students: check your work authorization (CPT or OPT) with Illinois International before you accept a position. For roles outside the US, also check visa requirements with the employer. |
| No saved roles › Text | Tap the bookmark on any role to keep it here. | Select the bookmark on any role to save it here. |
| No matches › Heading | No positions match these filters right now. | No roles match these filters. |
| Job details › Internship credit note | Internships may count for course credit: up to 4 credit hours, graded S/U, with a faculty supervisor. Submit your proposal before you start. | This internship may count for course credit, up to 4 credit hours. Submit your proposal before you start. See Internships for Credit. |

### Internships for Credit

The rules on this page must match the official policy. Only wording changes here, not facts.

| Field | Current | Proposed |
| --- | --- | --- |
| Intro | Earn academic credit for learning outside the curriculum through an external partner or sponsor, such as an internship, commission, fellowship or exhibition. Your program’s faculty decide whether an activity qualifies. | Earn course credit for work with an outside partner or sponsor, such as an internship, commission, fellowship or exhibition. Faculty in your program decide whether an activity qualifies. |
| At a glance › Heading | At a glance | Requirements at a glance |
| At a glance › S/U detail | Satisfactory / Unsatisfactory only. | Graded Satisfactory or Unsatisfactory (S/U) only, not a letter grade. |
| What can count › list | Exhibitions & expositions | Exhibitions and expositions |
| How to apply › Steps › Complete & report | Complete & report / Before the next semester starts, your supervisor files a brief report based on the partner’s evaluation. | Finish and report / Before the next semester starts, your faculty supervisor files a short report based on your partner’s evaluation. |
| Questions, new last question | (none) | I’m an international student. What do I need to know? / Check your work authorization (CPT or OPT) with Illinois International before you accept a position. |
| Can I apply? › Result: yes, button | Talk it through | Book career advising |
| Can I apply? › Result: not yet, help | Not sure? An advisor can check your record with you. | Not sure? Your academic advisor can check your record with you. |

### Portfolio and Resume

| Field | Current | Proposed |
| --- | --- | --- |
| Portfolio › Intro | Build a portfolio project by project, with guidance for your program, then bring it in for review. | Build your portfolio one project at a time, with examples for your program, then get feedback at a portfolio review. |
| Portfolio › Page by page › Heading | Page by page | Your portfolio, page by page |
| Portfolio › Student portfolios › Intro | Portfolios from recent graduates, shared with their permission. Filter by major, then open one to see how they told the story of their work. | Portfolios from recent graduates, shared with their permission. Filter by major, then open one to see how each designer presents their process. |
| Portfolio › Get feedback › Promo heading | Get eyes on your work. | Get feedback on your portfolio |
| Portfolio › Get feedback › Promo text | Next Portfolio Review Night: Wednesday, Jan 27, 6–8 pm, Art & Design Building Room 302. Or book a 30-minute one-on-one. | Bring your portfolio to a portfolio review night with faculty and visiting designers, or book a 30-minute one-on-one review. |
| Portfolio › Resume note | Your resume travels with your portfolio. | Employers read your resume and portfolio together. |
| Resume › Intro | Build a design resume section by section with the workshop template, then bring it in for feedback. | Build your design resume one section at a time with the workshop template, then get feedback on it. |
| Resume › Section by section › Heading / Intro | Section by section / Get a start on your resume before you bring it in for feedback. Pick your program, then scroll through each section of the workshop template and watch the example fill in. | Your resume, section by section / Pick your program, then scroll through each section of the workshop template. The example fills in as you go. |
| Resume › Get feedback › Promo heading | Get a second look. | Get feedback on your resume |
| Resume › Get feedback › Promo text | Bring your resume and portfolio to the next Portfolio Review Night: Wednesday, Jan 27, 6–8 pm, Art & Design Building Room 302. Or book a 30-minute one-on-one. | Bring your resume and portfolio to a portfolio review night, or book a 30-minute career advising appointment. |
| Resume › Portfolio note | Your resume points to your portfolio. | Your resume should link to your portfolio. |

The review night date should come from the next Portfolio Reviews event on the calendar, not from typed text. If you want the date shown, I can wire that up as code. Shown dates follow Illinois style, for example “Wednesday, Jan. 27, 6 to 8 p.m.”

### Career Advising

| Field | Current | Proposed |
| --- | --- | --- |
| Intro | Book a one-on-one with Industry Relations & Careers: resumes, portfolios, internship credit, job searches and offers. | Book a one-on-one appointment with Joey Hartz in Industry Relations & Careers to talk about your resume, portfolio, internship credit, job search or an offer. |
| Step 1 › Heading / Step 2 › Heading | Pick a time / About you | Pick a time / Tell us about you |
| For faculty › Label | For students | For faculty |
| For faculty › Text | Send your students here to book a one-on-one with Industry Relations & Careers. | Send students here to book a one-on-one appointment. To reach Industry Relations yourself, email jhartz4@illinois.edu. |
| For partners › Label | For students | For partners and alumni |
| For partners › Text | Employer partners, community partners and alumni can book a meeting with Industry Relations instead. | Employers, community partners and alumni can book a meeting with Industry Relations instead. |
| Request sent › Heading | Request sent. | Request sent |
| Request sent › What happens next | You’ll get a calendar invite at your illinois.edu email once it is, usually within a business day. | You’ll get a calendar invite at your illinois.edu email when it’s confirmed, usually within one business day. |
| Form › Notes hint | Links to your portfolio or resume are welcome. | Add links to your portfolio or resume if you’d like feedback on them. |
| Form › Note under the button | Your time is held while it’s confirmed. You’ll get an email right away, then a calendar invite once it’s confirmed. | We’ll hold this time for you. You’ll get an email now, and a calendar invite once it’s confirmed. |
| Times unavailable › Text | Open times couldn’t load here right now. | Open times couldn’t load. You can still book on Microsoft Bookings. |
| Step 1 › No open times | No open times in the next {days} days. Check back soon. | No open times in the next {days} days. Check back in a few days, or try Microsoft Bookings. |

### Pathways

| Field | Current | Proposed |
| --- | --- | --- |
| Page label | Everyone | For students, families and employers |
| Intro | Where a Graphic Design or Industrial Design degree can take you. Titles vary by company, so search for every version of the role you want. | Roles and industries that Graphic Design and Industrial Design graduates work in. Entry-level design roles are competitive. Apply widely, and search for every version of the title you want. |
| How titles grow › Eyebrow | How titles grow | How job titles change as you advance |
| Interests › Nothing ticked yet | Tick the Pathways and Industries you’re interested in. | Select the roles and industries you’re interested in. |
| Industries › Text after the program name | graduates work across almost every industry. A few of the places your work could live: | graduates work in many industries, including: |
| Buttons › Students / Advising / Employers | Students: open roles / Talk through your options / Employers: recruit | Browse open roles / Book career advising / Recruit Illinois design students |
| New section › Considering Illinois design? | (none) | Heading: Considering Illinois design? / Text: Industrial Design and Graphic Design students at Illinois work on sponsored studio projects, meet employers at the Illinois Design Expo in Chicago, and get career advising from their first year. / Button: Visit School of Art & Design admissions |

## Resume and portfolio guides

The guides are the strongest writing on the site, and most of them stay as they are. The changes cut lines that editorialize, add the job market line once, and send students to the booking tools on the site instead of email. The example resumes and portfolios are sample content and keep their wording, apart from the two style fixes in the last rows.

| Step › part | Current | Proposed |
| --- | --- | --- |
| Resume › Start › Heading / Lead | Crafting an effective resume / A clear and concise story about you and your experiences. | Writing your resume / A one-page summary of your experience that leads a reader to your portfolio. |
| Resume › Start › Body 1 | A design resume works alongside your portfolio. Its job is to get someone to open it. | A design resume works alongside your portfolio. Its main job is to get a reader to open your portfolio. Entry-level design roles are competitive, so tailor a version to each posting. |
| Resume › Start › Body 2 | …Show your craft through typography and spacing, not graphics. | …Show your craft through typography and spacing instead of graphics. |
| Resume › Introduce yourself › Heading | Introducing yourself | Your name and contact information |
| Resume › Introduce yourself › Body 1 | Introduce yourself and your basic contact information: portfolio, phone number, email, LinkedIn. | Start with your name and contact information: portfolio, phone number, email and LinkedIn. |
| Resume › Introduce yourself › Body 3 | …Don’t include personal sensitive information (address, age, gender, race, ethnicity, photo) or a personal statement. | …Leave out personal details (home address, age, gender, race, ethnicity, photo) and a personal statement. |
| Resume › Education › Body 1 | Use a clear, hierarchical layout that gives clear distinction to key information: the university, degree, and graduation date. | Make the university, degree and graduation date the easiest things to find. |
| Resume › Experience › Body 1 | Give clear distinction to your role, company name, dates, and responsibilities. Always tailor your experiences to the role you’re applying for. | Make your role, the company, the dates and what you did easy to tell apart. Tailor this section to each role you apply for. |
| Resume › Awards › Body 1 | Awards, whether design or collegiate-level academic, distinguish you and showcase accomplishments. For {label}, think {awardsTip}. | List design awards and college academic awards. For {label}, that could be {awardsTip}. |
| Resume › Awards › Body 2 | …Don’t include awards from before college to fill space. Less can be more. | …Leave out awards from before college. A short list is fine. |
| Resume › Skills › Body 1 | Your skills are the keywords that make the applicant tracking system (ATS) happy, and show at a glance what you can do. … | Your skills are the keywords that applicant tracking systems (ATS) search for, and they show a reader what you can do. … |
| Resume › Skills › Body 3 | Never rank or assess your skills. Skill bars and star ratings are common on designer resumes, take up space, and tell the reader nothing. | Don’t rate your skills. Skill bars and star ratings take up space and don’t tell the reader what you can do. |
| Resume › Leadership & volunteer › Heading / Body 1 | Leadership & volunteer / Leadership and volunteering show you care about more than yourself, and that you’ve sought out opportunities to broaden your knowledge and transferable skills. | Leadership and volunteer work / Leadership and volunteer roles show how you work with others and what you’ve learned outside class. |
| Resume › Get feedback › Heading | Get a second look | Get feedback |
| Resume › Get feedback › Last line | Want help? Bring it to a Portfolio Review Night, or email {contactEmail} to set up a meeting. | Want feedback? Bring it to a portfolio review, or book a career advising appointment. |
| Resume › Example resume › Phone | (123) 456-7890 | 123-456-7890 |
| Portfolio › Start › Heading | Building your portfolio | Building your portfolio (no change apart from the accent) |
| Portfolio › Start › Body 1 | Your resume gets someone to open your portfolio. Your portfolio is what gets you the interview: reviewers want to see your best work, and the whole process behind it. | Your resume gets someone to open your portfolio, and your portfolio is what gets you an interview. Reviewers want to see your best work and the process behind it. |
| Portfolio › Choose your work › Body 1 | Show {count}. A few deep projects beat a long list of quick ones. | Show {count}. A few detailed projects tell a reviewer more than many short ones. |
| Portfolio › Open the case study › Heading | Lead with the headline | Open each project with a summary |
| Portfolio › Outcome › Heading | Land the outcome | Show the outcome |
| Portfolio › About & contact › Heading | Tell them who’s behind it | Introduce yourself |
| Portfolio › Share it › Last line | Want feedback? Bring it to a Portfolio Review Night, or email {contactEmail} to set up a meeting. | Want feedback? Bring it to a portfolio review, or book a career advising appointment. |
| Portfolio › Example pages › Closing heading / contact | Thank you. / …(123) 456-7890 | Thank you / …123-456-7890 |
| Portfolio › Product Design example › summary | A modular desk caddy for small dorm desks… | A modular desk caddy for small residence hall desks… |

## Events

Event pages speak to students first. Each one ends with a “Get involved” box for partners and alumni. Reviewer and presenter screens stay logistical and appreciative, with no cross-selling. The proposals replace the \[TBA\] rows, use Illinois time style and make every screen say “Industry Relations”.

### Fairs & Events

| Field | Current | Proposed |
| --- | --- | --- |
| Intro | Career fairs, industry days, portfolio nights and the Illinois Design Expo in Chicago. | Career fairs, the Illinois Design Expo in Chicago, workshops, guest speakers, exhibitions, portfolio reviews and field trips. |
| The spring fair › Heading | The spring fair | Spring career fair |
| The spring fair › Time and place | 10 am – 3 pm · Illini Union, Rooms A–C · Open to all FAA students | 10 a.m. to 3 p.m. · Illini Union, Rooms A–C · Open to all College of Fine & Applied Arts students |
| The spring fair › Student checklist | Attend a Portfolio Review Night / Prepare a 30-second introduction / Ask about credit-eligible internships | Get feedback at a portfolio review / Prepare a 30-second introduction about yourself and your work / Ask whether the internship could count for course credit / International students: ask whether the employer can hire with CPT or OPT |
| Chicago Expo › Heading | Chicago Expo | Illinois Design Expo |
| Chicago Expo › Text | A daytime employer fair and evening reception for Industrial Design and Graphic Design students, with portfolio reviews from visiting designers. Date \[TBA\]. | A daytime employer fair and evening reception in Chicago for Industrial Design and Graphic Design students, with portfolio reviews from visiting designers. Date to be announced. |
| The season › Heading | The season | Event calendar |
| The season › Subscribe | Subscribe | Subscribe in your calendar app |
| The season › No events | No events for this audience yet. | No events for this audience yet. New ones are added through the year. |

### Event Type pages

| Page › field | Current | Proposed |
| --- | --- | --- |
| Workshops › Intro | Short, hands-on sessions on resumes, LinkedIn, internship credit and job offers. Bring a draft and leave with a better one. | Short, hands-on workshops on resumes, LinkedIn, internship credit and job offers. Bring a draft to work on. |
| Workshops › Sign-up row | \[TBA\] | Sign up on each workshop’s page. Spots can be limited. |
| Workshops › Get involved heading / text | Teach a workshop / Industry partners and alumni can teach a session on a skill students need: interviewing, pricing freelance work, presenting a portfolio. | Teach a workshop / Employers and alumni can teach a workshop on a skill students need, such as interviewing, pricing freelance work or presenting a portfolio. |
| Guest Speakers › Recordings row | \[TBA\] | Remove this row until you decide whether talks are recorded. |
| Guest Speakers › Get involved text | Alumni and partners: tell students what your work is really like. In person or online. | Alumni and partners can talk to students about their work and career path, in person or online. |
| Exhibitions › Get involved heading / text | Show with us / Sponsor a show, host work in your space, or bring your team to an opening. | Support an exhibition / Sponsor a show, display student work in your space, or bring your team to an opening. |
| Portfolio Reviews › Get involved heading / text | Be a reviewer / Alumni and industry designers: join a review night and give students honest, specific feedback before they meet employers. | Volunteer as a reviewer / Alumni and industry designers can join a review night and give students specific feedback before they meet employers. |
| Field Trips › Where row | Design studios and companies, starting with Chicago. More destinations \[TBA\]. | Design studios and companies, mostly in Chicago. |
| Field Trips › Cost row | \[TBA\] | Each listing gives the cost, if there is one. |
| Field Trips › Get involved heading / text | Host a visit / Open your studio or office for an afternoon: a short tour, a look at real projects, and time for students to ask questions. | Host a visit / Host students at your studio or office for an afternoon. Give a short tour, show some current work, and leave time for questions. |
| Shared › Next up heading | Next up | Next date |
| Shared › What to expect heading | What to expect | What to expect (accent removed) |
| Shared › This season heading | This season | All dates |
| Shared › No next date, detail | New dates are added through the year. See the full calendar, or check back soon. | No date is scheduled yet. New dates are added through the year. |
| Portfolio Reviews › One-on-one box, text | Pick a reviewer type and a time on Career Advising. | Book a 30-minute one-on-one review on the Career Advising page. |

### Portfolio review events and surveys

These are the booking screens for students and reviewers. Most of the wording is already clear. The changes are the staff name, “tick”, colon-style thank-yous and the accented headings.

| Field | Current | Proposed |
| --- | --- | --- |
| Availability hint | Tick the times you can meet students. Each time is one short session. | Select the times you can meet students. Each time is one short review. |
| How it works › Reviewer 1 | Volunteer for this event and tick the times you can meet students. | Volunteer for this event and select the times you can meet students. |
| Terms tick | Tick the box to agree. | Check the box to agree. |
| Student link | Their link | Portfolio link |
| Reviewer, thanks | Thanks: we’ll email you once staff have looked at your sign-up. | Thanks for signing up. Industry Relations will review it and email you. |
| Reviewer, waiting | Thanks for signing up. Staff will look at it and email you. | Thanks for signing up. Industry Relations will review it and email you. |
| Inactive, message | Your account isn’t active for portfolio reviews. Contact Careers staff. | Your account can’t book or give portfolio reviews right now. Contact Industry Relations to fix this. |
| Reviewer, not active | Your sign-up for this event isn’t active. Write to Industry Relations if that’s a surprise. | Your sign-up for this event isn’t active. If you think this is a mistake, contact Industry Relations. |
| Not available, detail | It may have been cancelled. Write to Industry Relations if that’s a surprise. | It may have been canceled. If you think this is a mistake, contact Industry Relations. |
| Entry, reviewers text | Give students feedback on their portfolios. Choose the times that suit you. | Give students feedback on their portfolios at times that work for you. |
| Reviewers intro | Designers, partners and alumni give students feedback on their portfolios. | Faculty, designers, partners and alumni give students one-on-one feedback on their portfolios. |
| Student heading / Pending heading / Inactive heading / Visitor heading | Book your review / Waiting for approval / Not active / Book or volunteer | Book your review / Waiting for approval / Account not active / Book a review or volunteer |
| Reviewers heading, big / How it works heading / About heading | Review portfolios / How it works / About this review | Review portfolios / How it works / About this review (accents removed) |
| Survey › Bad link | This survey link doesn’t work. Open the whole link from your email, or ask Careers staff for help. | This survey link doesn’t work. Open the full link from your email again. If it still doesn’t work, contact Industry Relations. |
| Survey › Eyebrow / Heading | Session Survey / How did it go? | Review survey / How did your review go? |
| Survey › Fix | Please answer the questions marked required. | Answer the questions marked required, then send again. |

## Illinois Design Expo

The Expo page has two audiences side by side. Students come first: they need to know what to bring and how to sign up. Employers need the format, the scale and the next step, with no price talk before the value is clear. The 272 fields for registration, the Program and My Expo are already precise, so only the public sections and a few messages change.

| Field | Current | Proposed |
| --- | --- | --- |
| Intro | Our Chicago employer fair and networking event for Industrial Design and Graphic Design students: a fair by day, portfolio reviews throughout, and a reception by evening. | A one-day employer fair and networking event in Chicago for Industrial Design and Graphic Design students, with portfolio reviews during the day and a reception in the evening. |
| At a glance › When / Where details | Date \[TBA\] / Venue \[TBA\] | Date to be announced / Venue to be announced |
| Banner › Headline | One day in Chicago. Every door. | Meet design employers in Chicago |
| How it runs › Times note | · Times \[TBA\] | · Times to be announced |
| How it runs › Heading | How it runs | The day |
| Students › Heading | Come ready | Prepare for the Expo |
| Students › Text | Bring a portfolio you’re proud of and a resume that fits on one page. Registration details for students are \[TBA\]. | Bring your portfolio and a one-page resume. Student sign-up opens on this page once the date is set. |
| Students › Details › Getting there | Travel details \[TBA\]. | Travel details will be posted here. |
| Students › Details, new row | (none) | Work authorization / International students: check your work authorization (CPT or OPT) with Illinois International before you accept a position. |
| Employers › Heading | Meet Illinois designers | Meet Illinois design students |
| Employers › Text | Host a table, recruit for internships and full-time roles, and review student portfolios. Space is limited to 20–35 employers. Pricing and registration \[TBA\]. | Host a table, recruit for internships and full-time roles, and review student portfolios. Space is limited to 20 to 35 employers. Sponsorship Packages and registration open on this page. |
| Employers › Details › Recruit | Meet Industrial Design and Graphic Design students in one place. | Meet Industrial Design and Graphic Design students and recent graduates in one day, through one contact. |
| Stay posted › Heading | Save the season | Get updates |
| Stay posted › Text | The date and venue will be announced here first. Questions in the meantime? Industry Relations replies within three business days. | The date and venue will be announced on this page first. For questions, contact Industry Relations. We reply within three business days. |
| Date › Heading | Save the date | Save the date (accent removed) |
| Date › Days / Hours / Minutes / Seconds | DAYS / HOURS / MINUTES / SECONDS | Days / Hours / Minutes / Seconds |
| Packages › Heading / Table registration › Heading | Sponsorship packages / Register a table | Sponsorship Packages / Register a table (accents removed) |
| Exhibitors / Attending students / Program › Headings | Who’s coming / Who’s attending / Workshops, talks and panels | Who’s coming / Who’s attending / Workshops, talks and panels (accents removed) |
| Status › Heading | Where you stand | Your status |
| Sign-up › Eyebrow / Heading | Come along / Sign up to attend | Attend / Sign up to attend |
| Sign-up › Closed | Sign-up has closed. Contact us and we’ll add you. | Sign-up has closed. Contact Industry Relations to be added. |
| Table registration › Inactive account | Your account isn’t active. Contact Careers staff if that’s a surprise. | Your account isn’t active. If you think this is a mistake, contact Industry Relations. |
| Table registration › No organization | Your account isn’t linked to an organization yet. Ask us and we’ll set it up. | Your account isn’t linked to an organization yet. Contact Industry Relations to link it. |
| Table registration › Package locked | To change your package, contact us. | To change your Sponsorship Package, contact Industry Relations. |
| Table registration › Received | Thanks: we got your registration and emailed you a copy. We’ll be in touch once staff have looked at it. | Thanks. We received your registration and emailed you a copy. Industry Relations will contact you once it’s reviewed. |
| Program Pitch › Received | Thanks: we got your pitch and emailed you a copy. We’ll be in touch once staff have looked at it. | Thanks. We received your pitch and emailed you a copy. Industry Relations will contact you once it’s reviewed. |
| Program Pitch › Resent | Thanks: your changed pitch is with staff again. | Thanks. Your updated pitch has been sent for review. |
| Sign-up › Review kept, end | is still booked. Please write to Industry Relations to cancel it. | is still booked. Contact Industry Relations to cancel it. |
| Expo Survey › Bad link | This survey link doesn’t work. Open the whole link from your email, or ask Careers staff for help. | This survey link doesn’t work. Open the full link from your email again. If it still doesn’t work, contact Industry Relations. |

Sponsorship Package, Representative, Program and My Expo keep their capitals as the site’s own names (see CONTEXT.md).

## Partner pages

Each partner page leads with its audience’s main action. Employers start by posting a role and move up from there, with no ask for money before the value is clear. Community partners start a conversation, and hosting an intern is the flagship. Alumni start by sending an update. Campus shorthand is spelled out, and claims that aren’t true yet are removed.

### Partner with us

| Field | Current | Proposed |
| --- | --- | --- |
| Intro | From a single job posting to a multi-year program partnership, there’s a way to engage at every scale. | Work with Industrial Design and Graphic Design students in the way that fits your time, from posting one role to a multi-year partnership. |
| Every way in › Heading | Every way in, by time | Ways to work with us |
| Every way in › Help | Scroll: each option stacks on the last, smallest commitment first. | Options are listed from the smallest time commitment to the largest. |
| Option 1 › Time / Headline | Minutes / Post a role. | A few minutes / Post a role. |
| Option 2 › Headline / Text | Table at a fair. / The FAA Spring Career & Internship Fair, or the Illinois Design Expo in Chicago. | Host a table at a fair. / The College of Fine & Applied Arts (FAA) Spring Career & Internship Fair on campus, or the Illinois Design Expo in Chicago. |
| Option 3 › Headline / Text | Sponsor a studio. / Bring a real brief. Receive 10–16 researched concepts, a final presentation and a process book. | Sponsor a studio project. / Bring a brief to a semester-long studio course. Receive 10 to 16 researched concepts, a final presentation and a process book. |
| Option 4 › Headline / Text | Studio Partner. / One sponsored project a year, priority fair placement and guest critique invitations. | Become a Studio Partner. / One sponsored studio project a year, first choice of fair tables, and invitations to critique student work. |
| Option 5 › Time / Headline / Text | Years / Program Partner. / Named scholarship or lab support, multi-year research collaboration and a dedicated industry liaison. | Several years / Become a Program Partner. / Fund a named scholarship or lab, collaborate on research over several years, and work with one contact in Industry Relations. |
| Sponsored studios › Heading | Sponsored studios | Sponsored studio projects |
| Sponsored studios › Partners receive | Early access to students for recruiting | Time with students before they go on the job market |
| Partnership levels › Heading | Partnership levels | Partnership levels (accent removed) |
| Partnership levels › Supporter tag / summary | Annual gift / Supports student travel, materials, and exhibition costs. | Annual gift / Pays for student travel, materials and exhibition costs. |
| Partnership levels › Studio Partner tag / summary | Most common / An ongoing relationship with a studio course each year. | Annual / A sponsored studio project every year. |
| Partnership levels › Program Partner summary | Deep, multi-year collaboration with a program. | A multi-year collaboration with Industrial Design or Graphic Design. |
| Partnership levels › Studio Partner benefit | Priority career fair placement | First choice of career fair tables |

### Employers

| Field | Current | Proposed |
| --- | --- | --- |
| Intro | Recruit Illinois designers, bring a real brief to a studio course, and meet students at our fairs. | Recruit Industrial Design and Graphic Design students and recent graduates, sponsor a studio project, and meet students at career fairs. Start by posting a role. It takes a few minutes. |
| Ways to hire › Heading | Ways to hire | Ways to hire Illinois design students |
| Ways to hire › Share a role tile | Send a job or internship and we’ll get it in front of Graphic Design and Industrial Design students. | Send us a job or internship, and we’ll share it with Industrial Design and Graphic Design students. We encourage paid internships. |
| Ways to hire › Spring career fair tile | Feb 10, 2027 · Campus / Table at the FAA Spring Career & Internship Fair. Nonprofit and public-sector rates available. | Each spring · Campus / Host a table at the College of Fine & Applied Arts Spring Career & Internship Fair. |
| Ways to hire › Expo tile text | An employer fair by day and a reception by evening, for 20–35 employers. Date \[TBA\]. | A one-day fair and evening reception in Chicago for 20 to 35 employers. Date to be announced. |
| Ways to hire › Sponsor a studio tile | Bring a real brief to a semester-long studio and work alongside students start to finish. | Bring a brief to a semester-long studio course and give feedback at kickoff, midterm and final reviews. |
| Who you’ll meet › Heading / Note | Who you’ll meet / Typical roles graduates move into. See Pathways for more. | Who you’ll meet / Typical first roles for our graduates. See Pathways for more. |
| Partners › Heading | Who we work with | Organizations we work with |
| Go further › Heading | Go further | Annual partnership |
| Go further › Text | Recruit every year, reserve fair tables first, and support the programs with an annual partnership. | An annual partnership lets you sponsor a studio project every year and choose your fair table first, and it supports the programs. |

### Community

| Field | Current | Proposed |
| --- | --- | --- |
| Intro | Nonprofits and public organizations in Champaign-Urbana and across Champaign County, working with students on real community needs. | Nonprofits and public organizations in Champaign-Urbana and Champaign County can host a design student as an intern or work with a class on a local need. Tell us what your organization needs, and we’ll help you find what fits. |
| Intro, new button | (none) | Start a conversation |
| Good for both sides › Heading | Good for both sides | What each side gets |
| For your organization › Fresh thinking | Fresh thinking / Design students take on a real need: a campaign, a wayfinding system, a service, a product. | Design help / Students work on something you need, such as a campaign, signage, a service or a product. |
| For your organization › Local talent | Local talent / Get to know designers who study and live in the community. | Local designers / Get to know design students who study and live in your community. |
| For students › Community impact | Community impact / See design change something close to home. | Local impact / Students see their work used in their own community. |
| Work together › Heading | Work together | Ways to work together |
| Work together › tile order | Bring a project (highlighted), Host an intern, Meet students, Start a conversation | Host an intern (highlighted), Bring a project, Meet students, Start a conversation |
| Host an intern tile | Internships / Host an intern / Students can earn course credit for internships with nonprofits and public organizations. / Internships for credit | Internships / Host an intern / A student works with your team for a semester or a summer. We encourage paid internships. Students can also earn course credit for an internship. Contact Industry Relations to talk through what fits. / Talk about hosting an intern |
| Meet students tile | Feb 10, 2027 / Table at the spring career fair. Nonprofit and public-sector rates available. | Each spring / Host a table at the spring career fair. Nonprofit and public-sector rates are available. |
| Partners › Heading | Who we work with | Organizations we work with |

### Alumni

| Field | Current | Proposed |
| --- | --- | --- |
| Intro | Stay connected to the School of Art & Design, and help the next class of designers find their way in. | Stay connected to the School of Art & Design and help current students start their careers. Start by telling us where you are now. |
| Section order | Ways to help, Where they are now, Come back, Stay in touch | Stay in touch, Ways to help, Where they are now, Alumni events |
| Stay in touch › Heading / Text | Tell us where you are / Changed jobs, started a studio, moved cities? We’d love to know, and it helps students see where an Illinois design degree can lead. Alumni newsletter and LinkedIn group: \[TBA\]. | Tell us where you are / Changed jobs, started a studio or moved cities? We’d like to hear. Your updates help students see where an Illinois design degree can lead. |
| Ways to help › Heading | Ways to help | Ways to help (accent removed) |
| Ways to help › Mentor tile | Answer questions, look at work, and share how you got where you are. | Answer questions, look at student work and talk about your own career path. |
| Ways to help › Review tile | Join a review night and give students feedback before the career fair. | Join a portfolio review and give students feedback before the career fair, in person or on Zoom. |
| Where they are now › Heading | Where they are now | Where alumni are now |
| Come back › Heading | Come back | Alumni events |

### Contact

| Field | Current | Proposed |
| --- | --- | --- |
| Page label | Everyone | For partners and alumni |
| Intro | Tell us what you’re looking for. Industry Relations follows up within three business days. | Tell us what you’re looking for. Industry Relations replies within three business days. |
| For faculty › Label / Heading | For partners and alumni / Inquiries are for partners and alumni | For faculty / This form is for partners and alumni |
| For faculty › Text | Faculty: write to Industry Relations directly, or submit events from your account. | Email Industry Relations at jhartz4@illinois.edu, or submit an event from your account. |
| For students › Heading / Text | Inquiries are for partners and alumni / Students: book a one-on-one with Industry Relations & Careers for resumes, portfolios, internship credit, job searches and offers. | This form is for partners and alumni / Book a career advising appointment for help with your resume, portfolio, internship credit, job search or an offer. |
| Write to us › Heading / Text | Write to us / Employer partners, community partners and alumni all start here. | Write to us / For employers, community partners and alumni. |
| Meeting › Heading / Text | Book a meeting / Rather talk it through? Book time with Industry Relations: recruiting, sponsored projects, the career fair, giving or mentoring. | Book a meeting / Prefer to talk? Book a meeting with Joey Hartz in Industry Relations about recruiting, sponsored projects, internships, the career fair, giving or mentoring. |
| Meeting › Notes hint | A role, a project idea, or links are welcome. | Add a role, a project idea or links if you have them. |
| Meeting sent › Heading / What happens next | Request sent. / You’ll get a calendar invite by email once it is, usually within a business day. | Request sent / You’ll get a calendar invite by email when it’s confirmed, usually within one business day. |

## Site messages and page not found

Short messages say what happened. Every failure also gives a next step.

| Field | Current | Proposed |
| --- | --- | --- |
| Saved jobs › Couldn’t save | Couldn’t save to your account. Try again. | Couldn’t save this role. Try again, and if it keeps happening, contact Industry Relations. |
| Tracker › Couldn’t add | Couldn’t add it. Try again. | Couldn’t add this to your tracker. Try again, and if it keeps happening, contact Industry Relations. |
| Event sign-up › Couldn’t sign up | Couldn’t sign you up. Try again. | Couldn’t sign you up. Try again, and if it keeps happening, contact Industry Relations. |
| Event sign-up › Cancelled | Sign-up cancelled. | Sign-up canceled. |
| Forms › Try again | Please try again. | Try again. If it still doesn’t send, email jhartz4@illinois.edu. |
| Advising › Pick a topic | Pick a topic. | Choose a topic to continue. |
| Job feed › Couldn’t load | **The job feed couldn’t load right now.** Refresh the page or try again in a few minutes. | **The job list couldn’t load.** Refresh the page, or try again in a few minutes. |
| Job feed › Sample listings | **Preview: sample listings.** The live feed couldn’t be reached, so sample listings are shown. | **These are sample listings.** The live job list couldn’t load. Refresh the page to try again. |
| Job feed › Live | **Live feed.** {count} open positions{new} · updated every weekday | {count} open roles{new} · updated every weekday |
| Copy › Selected | Selected. Press Ctrl+C to copy. | Selected. Press Ctrl+C (or Command+C on a Mac) to copy. |
| Saved jobs › Removed | Removed from saved | Removed from saved roles. |
| Not found › Text | That page moved or never existed. Try one of these instead. | We couldn’t find that page. It may have moved. Try one of these instead. |
| Not found › Button 3 | Home | Go to the home page |

### Next pass

The account screens, the emails the site sends and the WordPress admin help text are in `careers-industry-core`. They have about 640 more sentences and use the same “Careers staff” and “staff” wording. They can be rewritten in a second pass using the voice guide above.
