# dev/wp_shim.php

Small stand-ins for the WordPress functions that the plugin's and theme's code calls, so dev/checks.php can run that code without WordPress.

`dev/checks.php` tests the plugin's and theme's functions without WordPress. But those functions call WordPress's own functions, like `esc_html` and `get_option`. Without WordPress those don't exist, and PHP stops with an error the moment one is called.

Page: `/codebase/checking-and-shipping/dev/wp_shim/` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Documented: 107. With facts: 107.

## `WP_Error::__construct`

- Id: `dev/wp_shim.php#WP_Error::__construct`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-WP_Error--__construct` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Makes a stand-in for a WordPress error object: the code, the message and any extra data, kept as they are given.

- Runs when:
  - test `dev/checks.php`: called by the plugin and theme functions the checks run (a full run called it when this was written)
- Called by:
  - `dev/wp_shim.php#wp_remote_get`

## `WP_Error::get_error_message`

- Id: `dev/wp_shim.php#WP_Error::get_error_message`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-WP_Error--get_error_message` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Hands back the error's message, as WordPress's `get_error_message` does.

- Runs when:
  - test `dev/checks.php`: called by the plugin and theme functions the checks run (a full run called it when this was written)
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `WP_Error::get_error_code`

- Id: `dev/wp_shim.php#WP_Error::get_error_code`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-WP_Error--get_error_code` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Hands back the error's code, as WordPress's `get_error_code` does.

- Runs when:
  - test `dev/checks.php`: the Listed and Bulk actions checks
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `WP_REST_Response::__construct`

- Id: `dev/wp_shim.php#WP_REST_Response::__construct`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-WP_REST_Response--__construct` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Makes a stand-in for the response a REST API route hands back: the data and its status code.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `WP_REST_Response::header`

- Id: `dev/wp_shim.php#WP_REST_Response::header`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-WP_REST_Response--header` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for the method that sets a header on a response. It does nothing.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `is_wp_error`

- Id: `dev/wp_shim.php#is_wp_error`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-is_wp_error` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Says whether a value is an error object.

- Runs when:
  - test `dev/checks.php`: called by the plugin and theme functions the checks run (a full run called it when this was written)
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `add_action`

- Id: `dev/wp_shim.php#add_action`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-add_action` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `add_action`: it remembers a function to run when a named hook fires.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - global `$GLOBALS['__hooks']`: appends the callback; priority and argument count ignored

## `add_filter`

- Id: `dev/wp_shim.php#add_filter`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-add_filter` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `add_filter`. It stores the callback in the same list as `add_action`, but nothing ever runs it as a filter.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - global `$GLOBALS['__hooks']`: the same list as add_action; apply_filters never reads it

## `do_action`

- Id: `dev/wp_shim.php#do_action`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-do_action` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `do_action`: it runs every callback stored for a hook.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$GLOBALS['__hooks']`
- Sends:
  - event `the hook named by `$h``: runs each stored callback with every argument

## `apply_filters`

- Id: `dev/wp_shim.php#apply_filters`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-apply_filters` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `apply_filters`. It hands back the value it is given, unchanged.

- Runs when:
  - test `dev/checks.php`: called by the plugin and theme functions the checks run (a full run called it when this was written)
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Returns the value unchanged; callbacks stored by `add_filter` never run.

Known quirks:

- **question, open** (`shim-apply-filters-ignores-callbacks`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): `apply_filters` returns the value unchanged and never runs callbacks that `add_filter` stores in `$GLOBALS['__hooks']`; meanwhile `do_action` with a filter's name would run them.

  No check can test the effect of a filter; probably intended as a minimal stand-in, but worth confirming.

  Evidence: dev/wp_shim.php:11 (add_filter appends to __hooks), :12 (do_action runs __hooks), :13 (`function apply_filters( $h, $v ) { return $v; }`). A full checks run calls apply_filters (6 calls, for example through `cic_client_ip` in careers-industry-core/inc/helpers.php:82).

## `has_action`

- Id: `dev/wp_shim.php#has_action`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-has_action` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `has_action`. It always says no hook has a callback.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `remove_action`

- Id: `dev/wp_shim.php#remove_action`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-remove_action` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `remove_action`. It does nothing.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `get_option`

- Id: `dev/wp_shim.php#get_option`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-get_option` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `get_option`: it reads a saved option, here from a list in memory instead of the database.

- Runs when:
  - test `dev/checks.php`: called by the plugin and theme functions the checks run (a full run called it when this was written)
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$GLOBALS['__opt']`

## `update_option`

- Id: `dev/wp_shim.php#update_option`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-update_option` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `update_option`: it saves an option in the list in memory, or refuses while a check says the database refuses.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - global `$GLOBALS['__opt']`

## `delete_option`

- Id: `dev/wp_shim.php#delete_option`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-delete_option` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `delete_option`: it removes an option from the list in memory.

- Runs when:
  - test `dev/checks.php`: called by the plugin and theme functions the checks run (a full run called it when this was written)
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - global `$GLOBALS['__opt']`: unsets the key; hands back whether it was there

## `get_transient`

- Id: `dev/wp_shim.php#get_transient`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-get_transient` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `get_transient`: it reads a saved transient from a list in memory.

- Runs when:
  - test `dev/checks.php`: called by the plugin and theme functions the checks run (a full run called it when this was written)
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$GLOBALS['__tr']`

## `set_transient`

- Id: `dev/wp_shim.php#set_transient`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-set_transient` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `set_transient`: it saves a value under a name in memory.

- Runs when:
  - test `dev/checks.php`: called by the plugin and theme functions the checks run (a full run called it when this was written)
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - global `$GLOBALS['__tr']`: no expiry

## `delete_transient`

- Id: `dev/wp_shim.php#delete_transient`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-delete_transient` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `delete_transient`: it removes a saved value from memory.

- Runs when:
  - test `dev/checks.php`: called by the plugin and theme functions the checks run (a full run called it when this was written)
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - global `$GLOBALS['__tr']`: unsets the key

## `wp_parse_args`

- Id: `dev/wp_shim.php#wp_parse_args`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-wp_parse_args` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `wp_parse_args`: it fills in missing settings from a list of defaults.

- Runs when:
  - test `dev/checks.php`: called by the plugin and theme functions the checks run (a full run called it when this was written)
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `esc_html`

- Id: `dev/wp_shim.php#esc_html`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-esc_html` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `esc_html`: it escapes text so it can sit inside a page's HTML.

- Runs when:
  - test `dev/checks.php`: called by the plugin and theme functions the checks run (a full run called it when this was written)
- Called by: none recorded (only callers that have facts are listed; grep for the name)

Known quirks:

- **question, open** (`shim-esc-html-double-encodes`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): The `esc_html`/`esc_attr` stand-ins use `htmlspecialchars` with double-encoding on, so an existing entity like `&amp;` becomes `&amp;amp;`, where WordPress's leaves it as `&amp;`.

  Checks that compare HTML holding an entity would expect a different string from the live site. `esc_attr` shares the behavior.

  Evidence: dev/wp_shim.php:23-24 (`htmlspecialchars( (string) $s, ENT_QUOTES )`, double_encode defaults to true; `php -r` confirms `&amp;` -> `&amp;amp;`); WordPress's `esc_html` calls `_wp_specialchars( $text, ENT_QUOTES )` with double_encode false.

## `esc_attr`

- Id: `dev/wp_shim.php#esc_attr`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-esc_attr` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `esc_attr`: it escapes text for the inside of an HTML attribute.

- Runs when:
  - test `dev/checks.php`: called by the plugin and theme functions the checks run (a full run called it when this was written)
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `_shim_clean_url`

- Id: `dev/wp_shim.php#_shim_clean_url`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-_shim_clean_url` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

The shared work of `esc_url` and `esc_url_raw`, copied from WordPress's rules: it cleans a web address, or hands back empty text if the address is unsafe.

- Called by:
  - `dev/wp_shim.php#esc_url`
  - `dev/wp_shim.php#esc_url_raw`
- Assumes:
  - Copies WordPress's `esc_url` cleaning (its comment says so), without the `clean_url` filter.

## `esc_url`

- Id: `dev/wp_shim.php#esc_url`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-esc_url` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `esc_url`: it cleans a web address to put in a page.

- Runs when:
  - test `dev/checks.php`: called by the plugin and theme functions the checks run (a full run called it when this was written)
- Calls:
  - `dev/wp_shim.php#_shim_clean_url`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `esc_url_raw`

- Id: `dev/wp_shim.php#esc_url_raw`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-esc_url_raw` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `esc_url_raw`: it cleans a web address to save or to use, not to show.

- Runs when:
  - test `dev/checks.php`: called by the plugin and theme functions the checks run (a full run called it when this was written)
- Calls:
  - `dev/wp_shim.php#_shim_clean_url`
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `esc_textarea`

- Id: `dev/wp_shim.php#esc_textarea`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-esc_textarea` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `esc_textarea`: it escapes text to sit inside a text box.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

Known quirks:

- **question, open** (`shim-esc-textarea-quotes`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): The `esc_textarea` stand-in calls `htmlspecialchars` with no flags, so its handling of `'` depends on the PHP version: on PHP 8.1+ it becomes `&#039;` as in WordPress, but on PHP 8.0, which the Checks workflow also runs `dev/checks.php` on, `'` is left as is.

  Not called by a full checks run today; passing ENT_QUOTES would make it the same on both versions.

  Evidence: dev/wp_shim.php:45; PHP 8.1 changed htmlspecialchars' default flags from ENT_COMPAT to ENT_QUOTES|ENT_SUBSTITUTE; .github/workflows/ci.yml `php` job matrix `['8.0', '8.3']` runs `php dev/checks.php`. WordPress's `esc_textarea` passes ENT_QUOTES explicitly.

## `sanitize_text_field`

- Id: `dev/wp_shim.php#sanitize_text_field`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-sanitize_text_field` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `sanitize_text_field`: it cleans a line of text someone typed.

- Runs when:
  - test `dev/checks.php`: called by the plugin and theme functions the checks run (a full run called it when this was written)
- Called by: none recorded (only callers that have facts are listed; grep for the name)

Known quirks:

- **question, open** (`shim-sanitize-text-field-looser`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): The `sanitize_text_field` and `sanitize_textarea_field` stand-ins only strip tags and trim, so `%xx` codes survive in both, and in `sanitize_text_field` line breaks, tabs and runs of spaces survive too, where WordPress removes or collapses them.

  A check could pass with input the live site would clean differently (for example a value with a newline in a one-line field, or a `%2F`).

  Evidence: dev/wp_shim.php:46-47 (`trim( strip_tags( (string) $s ) )` for both). WordPress's `_sanitize_text_fields` strips `%[a-f0-9]{2}` octets in both cases and, only when not keeping newlines (sanitize_text_field), turns `[\r\n\t ]+` into one space. A full checks run calls both stand-ins.

## `sanitize_textarea_field`

- Id: `dev/wp_shim.php#sanitize_textarea_field`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-sanitize_textarea_field` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `sanitize_textarea_field`: it cleans text from a box that may hold several lines.

- Runs when:
  - test `dev/checks.php`: called by the plugin and theme functions the checks run (a full run called it when this was written)
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `sanitize_email`

- Id: `dev/wp_shim.php#sanitize_email`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-sanitize_email` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `sanitize_email`, following its rules: it removes what can't be in an email address, or hands back empty text when no address is left.

- Runs when:
  - test `dev/checks.php`: called by the plugin and theme functions the checks run (a full run called it when this was written)
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `sanitize_key`

- Id: `dev/wp_shim.php#sanitize_key`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-sanitize_key` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `sanitize_key`: it makes a short name safe to use as a key.

- Runs when:
  - test `dev/checks.php`: called by the plugin and theme functions the checks run (a full run called it when this was written)
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `is_email`

- Id: `dev/wp_shim.php#is_email`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-is_email` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `is_email`, following its rules: it says whether text is a well-formed email address.

- Runs when:
  - test `dev/checks.php`: called by the plugin and theme functions the checks run (a full run called it when this was written)
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `absint`

- Id: `dev/wp_shim.php#absint`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-absint` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `absint`: it turns a value into a whole number that isn't negative.

- Runs when:
  - test `dev/checks.php`: called by the plugin and theme functions the checks run (a full run called it when this was written)
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `wp_unslash`

- Id: `dev/wp_shim.php#wp_unslash`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-wp_unslash` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `wp_unslash`. It hands the value back unchanged.

- Runs when:
  - test `dev/checks.php`: called by the plugin and theme functions the checks run (a full run called it when this was written)
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `wp_json_encode`

- Id: `dev/wp_shim.php#wp_json_encode`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-wp_json_encode` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `wp_json_encode`: it writes a value as JSON text.

- Runs when:
  - test `dev/checks.php`: called by the plugin and theme functions the checks run (a full run called it when this was written)
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `wp_date`

- Id: `dev/wp_shim.php#wp_date`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-wp_date` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `wp_date`: it writes a moment as a date in Chicago time.

- Runs when:
  - test `dev/checks.php`: called by the plugin and theme functions the checks run (a full run called it when this was written)
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - With no time zone given, uses America/Chicago, not a site setting.

## `wp_timezone_string`

- Id: `dev/wp_shim.php#wp_timezone_string`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-wp_timezone_string` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `wp_timezone_string`: it names the site's time zone, always Chicago.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `current_time`

- Id: `dev/wp_shim.php#current_time`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-current_time` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `current_time`. It always hands back the time as a timestamp, whatever kind of answer is asked for.

- Runs when:
  - test `dev/checks.php`: called by the plugin and theme functions the checks run (a full run called it when this was written)
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Ignores both arguments and returns `time()`, even for `'mysql'`, where WordPress returns a date string.

Known quirks:

- **question, open** (`shim-current-time-ignores-type`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): The `current_time` stand-in always returns `time()` (an int), but the plugin calls `current_time( 'mysql', true )`, which in WordPress returns a date string like `2026-12-04 15:30:00`.

  A check that stores or compares the `updated`/`created` value sees a number where the live site writes a DATETIME string, so it cannot catch a format mistake.

  Evidence: dev/wp_shim.php:76; callers such as careers-industry-core/inc/reviews/sessions.php:256, reviewers.php:193, change.php:685, survey.php:386, admin.php:185 all pass 'mysql', true. A full checks run calls the stand-in (10 calls).

## `home_url`

- Id: `dev/wp_shim.php#home_url`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-home_url` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `home_url`: it makes an address on the site, here always on `http://localhost:8099`.

- Runs when:
  - test `dev/checks.php`: called by the plugin and theme functions the checks run (a full run called it when this was written)
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `admin_url`

- Id: `dev/wp_shim.php#admin_url`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-admin_url` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `admin_url`: an address in the staff screens.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `rest_url`

- Id: `dev/wp_shim.php#rest_url`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-rest_url` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `rest_url`: the address of a REST API route.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `add_query_arg`

- Id: `dev/wp_shim.php#add_query_arg`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-add_query_arg` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `add_query_arg`: it adds `?name=value` settings to the end of an address.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `wp_salt`

- Id: `dev/wp_shim.php#wp_salt`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-wp_salt` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `wp_salt`: the site's secret text, which the plugin mixes in when it signs or locks data, such as a signed link. Here it is fixed.

- Runs when:
  - test `dev/checks.php`: called by the plugin and theme functions the checks run (a full run called it when this was written)
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `wp_create_nonce`

- Id: `dev/wp_shim.php#wp_create_nonce`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-wp_create_nonce` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `wp_create_nonce`. It always hands back `nonce`.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `wp_remote_get`

- Id: `dev/wp_shim.php#wp_remote_get`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-wp_remote_get` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `wp_remote_get`. It never goes online: it hands back a saved answer for the address, or an error.

- Calls:
  - `dev/wp_shim.php#WP_Error::__construct`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$GLOBALS['__http']`: answers saved by address; nothing fills it

Known quirks:

- **dead-code, open** (`shim-http-mail-routes-unused`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): `wp_remote_get` reads saved answers from `$GLOBALS['__http']`, `wp_mail` writes to `$GLOBALS['__mail']` and `register_rest_route` writes `$GLOBALS['__routes']`, but no check fills `__http` or reads `__mail`/`__routes`, and a full checks run calls none of the three.

  They may be meant for checks not yet written; as they stand they can be removed or left with a comment saying so.

  Evidence: dev/wp_shim.php:5 (initialises __http, __mail), :83, :87, :112; grep of dev/checks.php finds no `__http`, `__mail` or `__routes`; an instrumented full run recorded no call to the three.

## `wp_remote_retrieve_response_code`

- Id: `dev/wp_shim.php#wp_remote_retrieve_response_code`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-wp_remote_retrieve_response_code` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `wp_remote_retrieve_response_code`: the status code of a saved answer.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The answer is an array with `code`; a `WP_Error` makes PHP stop.

## `wp_remote_retrieve_body`

- Id: `dev/wp_shim.php#wp_remote_retrieve_body`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-wp_remote_retrieve_body` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `wp_remote_retrieve_body`: the content of a saved answer.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - The answer is an array with `body`; a `WP_Error` makes PHP stop.

## `wp_parse_url`

- Id: `dev/wp_shim.php#wp_parse_url`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-wp_parse_url` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `wp_parse_url`: it splits an address into its parts.

- Runs when:
  - test `dev/checks.php`: called by the plugin and theme functions the checks run (a full run called it when this was written)
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `wp_mail`

- Id: `dev/wp_shim.php#wp_mail`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-wp_mail` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `wp_mail`. It sends nothing: it writes the email down in a list in memory.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - global `$GLOBALS['__mail']`: appends `to`, `subj`, `body`, `h`; nothing reads it
- Assumes:
  - Sends nothing; always returns `true`.

## `get_posts`

- Id: `dev/wp_shim.php#get_posts`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-get_posts` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `get_posts`. It always finds nothing.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `get_post`

- Id: `dev/wp_shim.php#get_post`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-get_post` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `get_post`. It never finds the post.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `get_post_meta`

- Id: `dev/wp_shim.php#get_post_meta`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-get_post_meta` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `get_post_meta`: it reads a post's post meta from a list a check fills in.

- Runs when:
  - test `dev/checks.php`: called by the plugin and theme functions the checks run (a full run called it when this was written)
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$GLOBALS['__meta']`: filled by checks directly, or by `update_post_meta` while `__meta_write` is set; `$single` ignored, `''` when missing

## `get_post_status`

- Id: `dev/wp_shim.php#get_post_status`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-get_post_status` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `get_post_status`. It says there is no such post, unless a check has set a status for that ID in `$GLOBALS['__post_status']`.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `get_permalink`

- Id: `dev/wp_shim.php#get_permalink`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-get_permalink` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `get_permalink`. It hands back empty text.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `wp_list_pluck`

- Id: `dev/wp_shim.php#wp_list_pluck`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-wp_list_pluck` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `wp_list_pluck`: from a list of rows, it takes one field of each.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `wp_trim_words`

- Id: `dev/wp_shim.php#wp_trim_words`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-wp_trim_words` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `wp_trim_words`: it shortens text to a number of words and adds a mark at the end if it cut any.

- Runs when:
  - test `dev/checks.php`: called by the plugin and theme functions the checks run (a full run called it when this was written)
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `wp_strip_all_tags`

- Id: `dev/wp_shim.php#wp_strip_all_tags`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-wp_strip_all_tags` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `wp_strip_all_tags`: it removes every HTML tag, and the whole of any `script` or `style` element.

- Runs when:
  - test `dev/checks.php`: called by the plugin and theme functions the checks run (a full run called it when this was written)
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `sanitize_title`

- Id: `dev/wp_shim.php#sanitize_title`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-sanitize_title` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `sanitize_title`: it turns a title into lowercase letters, digits and hyphens for an address. The comment above it says "like WordPress's", but it is simpler.

- Runs when:
  - test `dev/checks.php`: called by the plugin and theme functions the checks run (a full run called it when this was written)
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Simpler than WordPress's: no accent removal, and runs of punctuation become a hyphen rather than being removed.

Known quirks:

- **question, open** (`shim-sanitize-title-keeps-accents`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): The `sanitize_title` stand-in does not remove accents, so an accented title gives a different Event slug in the checks than on the site: `cic_event_slug( 'Café Night', … )` starts `caf-night` here, `cafe-night` on WordPress.

  Related to event-slug-check-expects-stand-in-output (punctuation); this is the accent case, which no check exercises today.

  Evidence: dev/wp_shim.php:97 %-encodes every byte above 127 (`php -r` with the shim: sanitize_title('Café Night') = `caf%c3%a9-night`, and cic_event_slug's `%xx` strip then leaves `caf-night`). WordPress's `sanitize_title` calls `remove_accents` first (é -> e). careers-industry-core/inc/events/rules.php:93.

## `size_format`

- Id: `dev/wp_shim.php#size_format`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-size_format` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `size_format`: a file size written for people, here always in KB.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `plugin_dir_path`

- Id: `dev/wp_shim.php#plugin_dir_path`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-plugin_dir_path` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `plugin_dir_path`: the folder a file is in, with a `/` on the end.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `plugin_dir_url`

- Id: `dev/wp_shim.php#plugin_dir_url`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-plugin_dir_url` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `plugin_dir_url`: the web address of the plugin's folder, here fixed.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `get_template_directory`

- Id: `dev/wp_shim.php#get_template_directory`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-get_template_directory` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `get_template_directory`: the theme's folder on disk, here the real `careers-industry` folder in this repository.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - file `careers-industry`: `realpath( __DIR__ . '/../careers-industry' )`; false if missing

## `get_template_directory_uri`

- Id: `dev/wp_shim.php#get_template_directory_uri`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-get_template_directory_uri` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `get_template_directory_uri`: the theme folder's web address, here fixed.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `register_activation_hook`

- Id: `dev/wp_shim.php#register_activation_hook`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-register_activation_hook` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `register_activation_hook`. It does nothing.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `register_deactivation_hook`

- Id: `dev/wp_shim.php#register_deactivation_hook`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-register_deactivation_hook` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `register_deactivation_hook`. It does nothing.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `wp_next_scheduled`

- Id: `dev/wp_shim.php#wp_next_scheduled`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-wp_next_scheduled` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `wp_next_scheduled`. It says the job is already scheduled, unless a check says it isn't.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `wp_schedule_event`

- Id: `dev/wp_shim.php#wp_schedule_event`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-wp_schedule_event` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `wp_schedule_event`. It does nothing.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `wp_clear_scheduled_hook`

- Id: `dev/wp_shim.php#wp_clear_scheduled_hook`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-wp_clear_scheduled_hook` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `wp_clear_scheduled_hook`. It cancels nothing, and records the hook it was given.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `nocache_headers`

- Id: `dev/wp_shim.php#nocache_headers`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-nocache_headers` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `nocache_headers`. It sends no headers.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `status_header`

- Id: `dev/wp_shim.php#status_header`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-status_header` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `status_header`. It sends nothing.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `is_front_page`

- Id: `dev/wp_shim.php#is_front_page`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-is_front_page` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `is_front_page`: whether the page being drawn is the home page, read from `$GLOBALS['__view']`.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$GLOBALS['__view']`: never set anywhere in the repository; an unset read warns, which checks.php counts as a failure

Known quirks:

- **dead-code, open** (`shim-view-stand-ins-unused`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): Five stand-ins (`is_front_page`, `get_queried_object`, `get_the_title`, `has_excerpt`, `get_the_excerpt`) read `$GLOBALS['__view']`, which nothing in the repository sets, and a full run of the checks calls none of them.

  If a check did call one without setting `__view`, PHP would warn about the undefined key, and dev/checks.php's error handler counts any warning as a failure. Either remove them or set `__view` where they are meant to be used.

  Evidence: dev/wp_shim.php:106-111 read `$GLOBALS['__view']`; grep finds `__view` nowhere else outside the docs. An instrumented copy of the shim run under `php dev/checks.php` (all 1703 checks passed) recorded no call to any of the five.

## `is_singular`

- Id: `dev/wp_shim.php#is_singular`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-is_singular` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `is_singular`. It always says the page shows one item.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `get_queried_object`

- Id: `dev/wp_shim.php#get_queried_object`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-get_queried_object` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `get_queried_object`: a made-up page whose content is one theme view block, named by `$GLOBALS['__view']`.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$GLOBALS['__view']`: never set anywhere in the repository; an unset read warns, which checks.php counts as a failure

## `get_the_title`

- Id: `dev/wp_shim.php#get_the_title`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-get_the_title` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `get_the_title`: the title of the page named by `$GLOBALS['__view']`, taken from the theme's list of pages.

- Calls:
  - `careers-industry/inc/pages.php#ci_page_defs`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$GLOBALS['__view']`: never set anywhere in the repository; an unset read warns, which checks.php counts as a failure
- Assumes:
  - `ci_page_defs` has already been lifted from the theme by the checks.

## `has_excerpt`

- Id: `dev/wp_shim.php#has_excerpt`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-has_excerpt` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `has_excerpt`: every page but the home page has an excerpt.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$GLOBALS['__view']`: never set anywhere in the repository; an unset read warns, which checks.php counts as a failure

## `get_the_excerpt`

- Id: `dev/wp_shim.php#get_the_excerpt`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-get_the_excerpt` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `get_the_excerpt`: the summary of the page named by `$GLOBALS['__view']`, from the theme's list of pages.

- Calls:
  - `careers-industry/inc/pages.php#ci_page_defs`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$GLOBALS['__view']`: never set anywhere in the repository; an unset read warns, which checks.php counts as a failure
- Assumes:
  - `ci_page_defs` has already been lifted from the theme by the checks.

## `wp_register_script`

- Id: `dev/wp_shim.php#wp_register_script`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-wp_register_script` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `wp_register_script`. It does nothing.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `wp_add_inline_script`

- Id: `dev/wp_shim.php#wp_add_inline_script`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-wp_add_inline_script` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `wp_add_inline_script`. It does nothing.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `register_block_type`

- Id: `dev/wp_shim.php#register_block_type`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-register_block_type` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `register_block_type`. It does nothing.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `register_post_type`

- Id: `dev/wp_shim.php#register_post_type`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-register_post_type` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `register_post_type`. It does nothing.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `register_taxonomy`

- Id: `dev/wp_shim.php#register_taxonomy`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-register_taxonomy` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `register_taxonomy`. It does nothing.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `register_post_meta`

- Id: `dev/wp_shim.php#register_post_meta`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-register_post_meta` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `register_post_meta`. It does nothing.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `register_rest_route`

- Id: `dev/wp_shim.php#register_rest_route`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-register_rest_route` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `register_rest_route`: it writes down each route's callback, keyed by the route.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Writes:
  - global `$GLOBALS['__routes']`: route => callback, namespace ignored; nothing reads it

## `add_post_type_support`

- Id: `dev/wp_shim.php#add_post_type_support`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-add_post_type_support` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `add_post_type_support`. It does nothing.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `current_user_can`

- Id: `dev/wp_shim.php#current_user_can`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-current_user_can` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `current_user_can`. It always says yes.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Always `true`, while `is_user_logged_in` is always `false`.

Known quirks:

- **question, open** (`shim-caps-without-user`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): The shim says every capability is granted (`current_user_can` is always true) while also saying nobody is signed in (`is_user_logged_in` false, `get_current_user_id` 0), a combination WordPress never produces.

  Neither is called by a full checks run today; a future check of a permission path would get an impossible state.

  Evidence: dev/wp_shim.php:113 and :120.

## `is_admin`

- Id: `dev/wp_shim.php#is_admin`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-is_admin` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `is_admin`. It always says this is not a staff screen.

- Runs when:
  - test `dev/checks.php`: called by the plugin and theme functions the checks run (a full run called it when this was written)
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `cic_site_data_fixture`

- Id: `dev/wp_shim.php#cic_site_data_fixture`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-cic_site_data_fixture` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

A stand-in named like a plugin function, `cic_site_data_fixture`, that hands back `null`. No plugin, theme or test file has a function of that name, and nothing calls it.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Nothing in the repository defines or calls another function of this name.

Known quirks:

- **dead-code, open** (`shim-site-data-fixture-unused`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): `cic_site_data_fixture` returns null and nothing in the repository defines or calls a function of that name, so the stand-in is never used.

  It looks left over from a check that has since gone; it can be removed.

  Evidence: dev/wp_shim.php:114; `grep -rn site_data_fixture` over the repository (outside docs/site's generated and content files) finds only that line.

## `add_theme_support`

- Id: `dev/wp_shim.php#add_theme_support`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-add_theme_support` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `add_theme_support`. It does nothing.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `add_editor_style`

- Id: `dev/wp_shim.php#add_editor_style`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-add_editor_style` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `add_editor_style`. It does nothing.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `is_admin_bar_showing`

- Id: `dev/wp_shim.php#is_admin_bar_showing`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-is_admin_bar_showing` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `is_admin_bar_showing`. It always says the bar across the top of the page for signed-in staff is hidden.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `_prime_post_caches`

- Id: `dev/wp_shim.php#_prime_post_caches`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-_prime_post_caches` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `_prime_post_caches`, which loads many posts at once so later reads are quick. It does nothing.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `update_meta_cache`

- Id: `dev/wp_shim.php#update_meta_cache`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-update_meta_cache` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `update_meta_cache`. It does nothing.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `cache_users`

- Id: `dev/wp_shim.php#cache_users`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-cache_users` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `cache_users`. It does nothing.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `update_post_thumbnail_cache`

- Id: `dev/wp_shim.php#update_post_thumbnail_cache`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-update_post_thumbnail_cache` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `update_post_thumbnail_cache`. It does nothing.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `post_type_supports`

- Id: `dev/wp_shim.php#post_type_supports`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-post_type_supports` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `post_type_supports`. It always says the feature is off.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `is_preview`

- Id: `dev/wp_shim.php#is_preview`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-is_preview` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `is_preview`. It always says this is not a preview.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `update_post_meta`

- Id: `dev/wp_shim.php#update_post_meta`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-update_post_meta` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `update_post_meta`. It says the value was saved, and saves it where `get_post_meta` reads only while a check asks it to.

- Runs when:
  - test `dev/checks.php`: the Listed and In the Strip checks, through the lifted `cic_org_set_listed` and `cic_org_set_strip`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$GLOBALS['__meta_write']`
- Writes:
  - global `$GLOBALS['__meta']`: only while `__meta_write` is set
- Assumes:
  - Returns `true` whether or not it wrote.

## `get_the_terms`

- Id: `dev/wp_shim.php#get_the_terms`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-get_the_terms` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `get_the_terms`. It always says a post has no terms.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `get_post_type`

- Id: `dev/wp_shim.php#get_post_type`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-get_post_type` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `get_post_type`: it reads a post's type from a list a check fills in, and says there is no such post otherwise.

- Runs when:
  - test `dev/checks.php`: the Trash checks, through the lifted `cic_rel_untrash_status`
- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `$GLOBALS['__post_type']`: `[ id => type ]`, filled by checks directly; `false` when missing

## `trailingslashit`

- Id: `dev/wp_shim.php#trailingslashit`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-trailingslashit` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `trailingslashit`: it makes sure text ends with exactly one `/`.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `is_ssl`

- Id: `dev/wp_shim.php#is_ssl`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-is_ssl` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `is_ssl`. It always says the page was not asked for over `https`.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `wp_unique_id`

- Id: `dev/wp_shim.php#wp_unique_id`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-wp_unique_id` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `wp_unique_id`: a new id each time it is called, made from a prefix and a counter.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Reads:
  - global `static `$n``: a counter kept for the whole run
- Writes:
  - global `static `$n``

## `is_user_logged_in`

- Id: `dev/wp_shim.php#is_user_logged_in`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-is_user_logged_in` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `is_user_logged_in`. It always says nobody is signed in.

- Runs when:
  - test `dev/checks.php`: called by the plugin and theme functions the checks run (a full run called it when this was written)
- Called by: none recorded (only callers that have facts are listed; grep for the name)

## `wp_get_current_user`

- Id: `dev/wp_shim.php#wp_get_current_user`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-wp_get_current_user` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `wp_get_current_user`: an empty account, as WordPress gives when nobody is signed in.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `get_current_user_id`

- Id: `dev/wp_shim.php#get_current_user_id`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-get_current_user_id` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `get_current_user_id`. It always hands back 0, meaning nobody.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `wp_logout_url`

- Id: `dev/wp_shim.php#wp_logout_url`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-wp_logout_url` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `wp_logout_url`. It hands back `/logout`.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `wp_login_url`

- Id: `dev/wp_shim.php#wp_login_url`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-wp_login_url` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `wp_login_url`. It hands back `/login`.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `get_nav_menu_locations`

- Id: `dev/wp_shim.php#get_nav_menu_locations`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-get_nav_menu_locations` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `get_nav_menu_locations`. It says no menu is placed anywhere.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Facts: checked, nothing to record.

## `wp_kses`

- Id: `dev/wp_shim.php#wp_kses`
- Page: `/codebase/checking-and-shipping/dev/wp_shim/#fn-wp_kses` (`docs/site/src/content/docs/codebase/checking-and-shipping/dev/wp_shim.mdx`)

Stands in for WordPress's `wp_kses`, which removes every HTML tag and attribute not on an allowed list. This one removes nothing.

- Called by: none recorded (only callers that have facts are listed; grep for the name)
- Assumes:
  - Returns the HTML unchanged; nothing is removed.

Known quirks:

- **question, open** (`shim-wp-kses-keeps-everything`, found batch 8a (Checking & shipping: checks, tools, CI and test infrastructure)): The `wp_kses` stand-in returns the HTML unchanged, so a check of code that relies on `wp_kses` to remove unsafe markup would pass whatever that code did.

  Not called by a full checks run today; worth a guard (or a comment) before any security check relies on it.

  Evidence: dev/wp_shim.php:122 (`function wp_kses( $s ) { return (string) $s; }`).
