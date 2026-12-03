# careers-industry-core/inc/reviews/survey.php

The Session Survey of Portfolio reviews. Its questions and how staff edit them, sending it and its one reminder, the signed link and the answers it takes, the Review Notes, and the No-show counts.

After each Review Session, the student and the Reviewer each get a short questionnaire, the Session Survey. This file of the plugin holds all of it: the questions and the rules for editing them, the emails that send it, the private link each person answers through, and saving the answers.

Page: `/codebase/careers-industry-core/inc/reviews/survey/` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Documented: 19. With facts: 0.

## `cic_rev_survey_defaults`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_defaults`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_survey_defaults` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

The starting questions of the Session Survey, in order, used until staff save a change of their own.

- Facts: none recorded yet.

## `cic_rev_survey_questions`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_questions`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_survey_questions` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

The questions in use now: the list staff saved, or the starting ones. The two attendance questions always come back required.

- Facts: none recorded yet.

## `cic_rev_survey_clean`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_clean`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_survey_clean` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Checks and cleans a list of questions staff sent from the editor. It keeps the built-in questions safe, gives new questions their own IDs, and lists anything staff must fix.

- Facts: none recorded yet.

## `cic_rev_survey_from_post`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_from_post`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_survey_from_post` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Turns the editor's sent rows into the list of questions `cic_rev_survey_clean` takes, in the order they were sent.

- Facts: none recorded yet.

## `cic_rev_do_survey`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_do_survey`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_do_survey` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Saves staff's edits to the Session Survey, or keeps them for the screen and says what to fix.

- Facts: none recorded yet.

## `cic_rev_builtin_id`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_builtin_id`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_builtin_id` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Finds the ID of a built-in question, which is the name its answers are saved under.

- Facts: none recorded yet.

## `cic_rev_survey_link`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_link`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_survey_link` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Makes one person's survey link: the Review Event's page, with the session, the side and a signature added, like `…?survey=12&w=student&t=…`.

- Facts: none recorded yet.

## `cic_rev_survey_done`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_done`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_survey_done` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Says whether one side of a Review Session has already sent its answers.

- Facts: none recorded yet.

## `cic_rev_survey_mail`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_mail`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_survey_mail` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Puts the survey email, or its reminder, to one side of a Review Session in the email waiting list.

- Facts: none recorded yet.

## `cic_rev_survey_tick`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_tick`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_survey_tick` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Sends what is due each hour: the survey to both people an hour after a booked review ends, and a day later one reminder to whoever hasn't answered. Each goes out once.

- Facts: none recorded yet.

## `cic_rev_str`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_str`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_str` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Reads a value from a request as text. A list, sent where text was expected, counts as nothing.

- Facts: none recorded yet.

## `cic_rev_survey_ok`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_ok`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_survey_ok` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Says whether a survey link is genuine: a booked Review Session, a real side, and the right signature for them.

- Facts: none recorded yet.

## `cic_rev_survey_for`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_for`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_survey_for` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Picks the questions one side is asked, with `{other}` in their wording replaced by the other person's name.

- Facts: none recorded yet.

## `cic_rev_survey_value`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_value`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_survey_value` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Cleans one answer to one question. It hands back the answer, or nothing when it is blank or not an answer that kind of question allows.

- Facts: none recorded yet.

## `cic_rev_survey_other`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_other`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_survey_other` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

The name the questions use for the other person: the Reviewer's name for a student, and the student's name for a Reviewer, or `a student` for one who may not see it yet.

- Facts: none recorded yet.

## `cic_rev_survey_view`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_view`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_survey_view` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Gathers what the survey page shows: who is asking about whom, the Review Event and time, and the questions, or none once this side has answered.

- Facts: none recorded yet.

## `cic_rev_survey_save`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_survey_save`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_survey_save` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Saves one side's answers: one row per question answered, with the question's wording and kind as they are now. Review Notes send the student an email.

- Facts: none recorded yet.

## `cic_rev_notes_for`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_notes_for`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_notes_for` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Finds the Review Notes Reviewers wrote for a list of Review Sessions, for the student's own account. Staff never see them.

- Facts: none recorded yet.

## `cic_rev_noshows`

- Id: `careers-industry-core/inc/reviews/survey.php#cic_rev_noshows`
- Page: `/codebase/careers-industry-core/inc/reviews/survey/#fn-cic_rev_noshows` (`docs/site/src/content/docs/codebase/careers-industry-core/inc/reviews/survey.mdx`)

Counts No-shows from the attendance answers: one student No-show each time a Reviewer says the student didn't come, and one Reviewer No-show each time a student says the Reviewer didn't. It counts for one Review Event or for one person.

- Facts: none recorded yet.
