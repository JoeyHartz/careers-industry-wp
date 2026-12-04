<?php
/**
 * Every automatic email, editable in Careers & Industry › Settings › Email (1.20.0).
 *
 * Each email is defined next to the code that sends it, with cic_email_def( id, [...] ):
 *   group, label      where it's listed and what it's called
 *   to                who receives it (shown on the screen)
 *   subject, body     the default wording (see the format below)
 *   vars              placeholder => what it is (shown beside the editor)
 *   required          placeholders that must stay in the body (a sign-in link or code), so an edit can't break it
 *   sample            placeholder => example value, for the preview and test email
 * and sent with cic_email( id, to, vars, args ) (or cic_email_queue() for the mail queue).
 *
 * Wording format (body; the subject is one line of plain text with placeholders):
 *   Paragraphs are separated by a blank line. A paragraph starting with "# " is the heading. **bold** is bold.
 *   {name} is replaced by that value. [words](url) is a link; a paragraph of only links shows them as buttons
 *   (the first one orange). "~ " starts a small, quiet line. {note}, {details} and the like, alone on a line,
 *   insert a prepared block (a highlighted note, a table of details) or nothing when there's none.
 * The branded frame around every email stays in code (cic_mail_wrap()).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CIC_EMAILS_OPT = 'cic_emails';

/** Register an email's defaults. */
function cic_email_def( $id, array $def ) {
	$GLOBALS['cic_email_defs'][ $id ] = $def + [
		'group'    => 'Other',
		'label'    => $id,
		'to'       => '',
		'subject'  => '',
		'body'     => '',
		'vars'     => [],
		'required' => [],
		'sample'   => [],
	];
}
function cic_email_defs() {
	return (array) ( $GLOBALS['cic_email_defs'] ?? [] );
}
/** Saved edits: [ id => [ subject, body, at, by ] ]. */
function cic_email_saved() {
	$o = get_option( CIC_EMAILS_OPT, [] );
	return is_array( $o ) ? $o : [];
}
/** The wording in use for an email: [ subject, body ] (saved edit or default). */
function cic_email_text( $id ) {
	$d = cic_email_defs()[ $id ] ?? null;
	if ( ! $d ) {
		return [ '', '' ];
	}
	$s = cic_email_saved()[ $id ] ?? [];
	return [
		isset( $s['subject'] ) && trim( $s['subject'] ) !== '' ? $s['subject'] : $d['subject'],
		isset( $s['body'] ) && trim( $s['body'] ) !== '' ? $s['body'] : $d['body'],
	];
}

/** A block value for a placeholder alone on a line (inserted as HTML; '' inserts nothing). */
function cic_email_block( $html ) {
	return [ '__html' => (string) $html ];
}
/** A highlighted note (an adviser's reply, a reviewer's message), or nothing when empty. */
function cic_email_note( $text, $warm = false ) {
	$text = trim( (string) $text );
	return cic_email_block( $text === '' ? '' : '<p style="margin:0 0 12px;padding:12px 14px;background:' . ( $warm ? '#FFE3D2' : '#F8F6F2' ) . ';">' . nl2br( esc_html( $text ) ) . '</p>' );
}

/** Text placeholders in one line: escaped. Blocks used inline become their text. */
function cic_email_fill( $s, $vars ) {
	return preg_replace_callback(
		'/\{(\w+)\}/',
		function ( $m ) use ( $vars ) {
			if ( ! array_key_exists( $m[1], $vars ) ) {
				return $m[0];
			}
			$v = $vars[ $m[1] ];
			return is_array( $v ) ? wp_strip_all_tags( (string) ( $v['__html'] ?? '' ) ) : (string) $v;
		},
		$s
	);
}
/** One line of body wording to HTML: escaped, then **bold**, [links](url) and placeholders. */
function cic_email_inline( $s, $vars, &$links = null ) {
	$links = [];
	$out   = '';
	$pos   = 0;
	// links first, so a placeholder in a link's address is filled in raw and checked as a URL
	if ( preg_match_all( '/\[([^\]\n]+)\]\(([^)\s]+)\)/', $s, $mm, PREG_OFFSET_CAPTURE | PREG_SET_ORDER ) ) {
		foreach ( $mm as $m ) {
			$out    .= cic_email_text_html( substr( $s, $pos, $m[0][1] - $pos ), $vars );
			$url     = esc_url( cic_email_fill( $m[2][0], $vars ) );
			$label   = wp_strip_all_tags( cic_email_fill( $m[1][0], $vars ) );
			$links[] = [ $url, $label ];
			$out    .= $url ? '<a href="' . $url . '" style="color:#C84500;">' . esc_html( $label ) . '</a>' : esc_html( $label );
			$pos     = $m[0][1] + strlen( $m[0][0] );
		}
	}
	return $out . cic_email_text_html( substr( $s, $pos ), $vars );
}
function cic_email_text_html( $s, $vars ) {
	$h = esc_html( cic_email_fill( $s, $vars ) );
	return preg_replace( '/\*\*(.+?)\*\*/s', '<b>$1</b>', $h );
}

/** Render an email: [ subject, html ]. */
function cic_email_render_text( $subject, $body, $vars ) {
	$subject = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( cic_email_fill( $subject, $vars ) ) ) );
	$html    = '';
	foreach ( preg_split( '/\n\s*\n/', str_replace( "\r", '', trim( (string) $body ) ) ) as $para ) {
		$para = trim( $para );
		if ( $para === '' ) {
			continue;
		}
		if ( preg_match( '/^\{(\w+)\}$/', $para, $m ) && is_array( $vars[ $m[1] ] ?? null ) ) {
			$html .= (string) ( $vars[ $m[1] ]['__html'] ?? '' );
			continue;
		}
		if ( strpos( $para, '# ' ) === 0 ) {
			$html .= '<p style="margin:0 0 10px;font-size:20px;font-family:Georgia,serif;font-weight:bold;">' . cic_email_inline( substr( $para, 2 ), $vars ) . '</p>';
			continue;
		}
		$quiet = strpos( $para, '~ ' ) === 0;
		$line  = implode( '<br>', array_map( fn( $l ) => cic_email_inline( $l, $vars ), explode( "\n", $quiet ? substr( $para, 2 ) : $para ) ) );
		// only links: buttons
		cic_email_inline( $para, $vars, $links );
		if ( ! $quiet && $links && trim( preg_replace( '/\[([^\]\n]+)\]\(([^)\s]+)\)/', '', $para ) ) === '' ) {
			$b = '';
			foreach ( $links as $i => [ $url, $label ] ) {
				$b .= $url ? cic_mail_button( $url, $label, $i === 0 ) : '';
			}
			$html .= '<div style="margin:4px 0 12px;">' . $b . '</div>';
			continue;
		}
		if ( '' === trim( wp_strip_all_tags( str_replace( '<br>', '', $line ) ) ) ) {
			continue; // an optional placeholder left empty (e.g. {review_note}): no empty paragraph
		}
		$html .= $quiet ? '<p style="margin:12px 0 0;font-size:13px;color:#34476A;">' . $line . '</p>' : '<p style="margin:0 0 12px;">' . $line . '</p>';
	}
	return [ $subject, $html ];
}
function cic_email_render( $id, $vars ) {
	[ $s, $b ] = cic_email_text( $id );
	return cic_email_render_text( $s, $b, $vars );
}

/** Send an email by its id. $args as for cic_mail() (reply_to, from, ical…). Returns whether it was handed to WordPress. */
function cic_email( $id, $to, $vars = [], $args = [] ) {
	if ( ! isset( cic_email_defs()[ $id ] ) ) {
		return false;
	}
	[ $subject, $html ] = cic_email_render( $id, $vars );
	if ( ! empty( $args['system'] ) ) {
		return cic_mail_system( $to, $subject, $html );
	}
	return cic_mail( $to, $subject, $html, $args );
}
/** Same, through the mail queue (sent in batches by cron). False when it isn't a known email or couldn't be queued. */
function cic_email_queue( $id, $to, $vars = [], $args = [] ) {
	if ( ! isset( cic_email_defs()[ $id ] ) ) {
		return false;
	}
	[ $subject, $html ] = cic_email_render( $id, $vars );
	return cic_mailq_add( $to, $subject, $html, $args );
}

/* ---------- Who gets notified ---------- */
/** Industry Relations' address for a kind of alert: accounts (new accounts to review), submissions (jobs and proposals) or reviews (Review Event alerts). */
function cic_notify_to( $what ) {
	$n = (array) get_option( 'cic_notify', [] );
	if ( ! empty( $n[ $what ] ) && is_email( $n[ $what ] ) ) {
		return $n[ $what ];
	}
	return function_exists( 'cic_adv_opts' ) ? cic_adv_opts()['notify'] : get_option( 'admin_email' ); // as before 1.20.0
}

/* ---------- Saving (Settings › Email) ---------- */
/**
 * Edited wording, cleaned: sanitize_textarea_field() ($lines) or sanitize_text_field(), which strip anything like a tag,
 * but with each % kept, so a link with an encoded character (%20, %40) stays as typed (WordPress removes "%" and two hex
 * digits).
 */
function cic_email_clean( $s, $lines = false ) {
	$s = str_replace( [ "\x01", '%' ], [ '', "\x01" ], (string) $s );
	return str_replace( "\x01", '%', $lines ? sanitize_textarea_field( $s ) : sanitize_text_field( $s ) );
}

/** Check an edit: the required placeholders are still there. Returns '' or what's wrong. */
function cic_email_check( $id, $subject, $body ) {
	$d    = cic_email_defs()[ $id ] ?? null;
	$miss = [];
	foreach ( (array) ( $d['required'] ?? [] ) as $v ) {
		if ( strpos( $subject . "\n" . $body, '{' . $v . '}' ) === false ) {
			$miss[] = '{' . $v . '}';
		}
	}
	return $miss ? 'Keep ' . implode( ' and ', $miss ) . ' in the email: without it the email doesn’t work.' : '';
}
function cic_email_save( $id, $subject, $body ) {
	$all = cic_email_saved();
	$d   = cic_email_defs()[ $id ];
	$sub = trim( cic_email_clean( $subject ) );
	$bod = trim( str_replace( "\r", '', cic_email_clean( $body, true ) ) );
	if ( ( $sub === '' || $sub === $d['subject'] ) && ( $bod === '' || $bod === trim( $d['body'] ) ) ) {
		unset( $all[ $id ] ); // back to the original
	} else {
		$all[ $id ] = [
			'subject' => $sub === $d['subject'] ? '' : $sub,
			'body'    => $bod === trim( $d['body'] ) ? '' : $bod,
			'at'      => time(),
			'by'      => get_current_user_id(),
		];
	}
	update_option( CIC_EMAILS_OPT, $all, false );
	if ( function_exists( 'cic_log' ) ) {
		cic_log( 'email_edited', get_current_user_id(), $d['label'] );
	}
}

/* ---------- Settings › Email ---------- */
add_action(
	'admin_init',
	function () {
		register_setting(
			'cic_site',
			'cic_notify',
			[
				'type'              => 'array',
				'default'           => [],
				'sanitize_callback' => fn( $v ) => array_map(
					fn( $e ) => is_email( trim( (string) $e ) ) ? sanitize_email( $e ) : '',
					array_intersect_key(
						(array) $v,
						[
							'accounts'    => 1,
							'submissions' => 1,
							'reviews'     => 1,
							'expo'        => 1,
						]
					)
				),
			]
		);
		// one email's edit form: save, preview, send a test, or go back to the original
		if ( empty( $_POST['cic_email_act'] ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		check_admin_referer( 'cic_email_edit' );
		$id = sanitize_key( wp_unslash( $_POST['cic_email_id'] ?? '' ) );
		if ( ! isset( cic_email_defs()[ $id ] ) ) {
			return;
		}
		$act  = sanitize_key( wp_unslash( $_POST['cic_email_act'] ) );
		$sub  = cic_email_clean( wp_unslash( $_POST['cic_email_subject'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_text_field(), keeping each %
		$body = cic_email_clean( wp_unslash( $_POST['cic_email_body'] ?? '' ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_textarea_field(), keeping each %
		$back = add_query_arg( 'email', $id, cic_admin_url( 'cic-settings', 'email' ) );
		$uid  = get_current_user_id();
		if ( $act === 'reset' ) {
			delete_transient( 'cic_email_draft_' . $uid );
			cic_email_save( $id, '', '' );
			wp_safe_redirect( add_query_arg( 'msg', 'reset', $back ) );
			exit;
		}
		$err = cic_email_check( $id, $sub, $body );
		if ( $err ) {
			set_transient( 'cic_email_draft_' . $uid, [ $id, $sub, $body, $err ], 10 * MINUTE_IN_SECONDS );
			wp_safe_redirect( add_query_arg( 'msg', 'draft', $back ) );
			exit;
		}
		if ( $act === 'save' ) {
			delete_transient( 'cic_email_draft_' . $uid );
			cic_email_save( $id, $sub, $body );
			wp_safe_redirect( add_query_arg( 'msg', 'saved', $back ) );
			exit;
		}
		// preview and test use the wording in the form, without saving it
		set_transient( 'cic_email_draft_' . $uid, [ $id, $sub, $body, '' ], 10 * MINUTE_IN_SECONDS );
		if ( $act === 'test' ) {
			[ $s, $h ] = cic_email_render_text( $sub, $body, cic_email_sample_vars( $id ) );
			$ok        = cic_mail( wp_get_current_user()->user_email, '[Test] ' . $s, $h );
			wp_safe_redirect( add_query_arg( 'msg', $ok ? 'sent' : 'notsent', $back ) );
			exit;
		}
		wp_safe_redirect( add_query_arg( 'msg', 'draft', $back ) . '#cic-email-preview' );
		exit;
	}
);

/** The sample values as the email's placeholders (a sample for a placeholder on its own line becomes that block). */
function cic_email_sample_vars( $id ) {
	$d    = cic_email_defs()[ $id ];
	$vars = [];
	foreach ( (array) $d['sample'] as $k => $v ) {
		if ( is_string( $v ) && strpos( $v, 'cic_' ) === 0 && function_exists( $v ) ) {
			$vars[ $k ] = $v(); // a sample made by a function (e.g. a real details table), called only for the preview
		} elseif ( is_array( $v ) ) {
			$vars[ $k ] = $v;
		} elseif ( preg_match( '/^\s*\{' . preg_quote( $k, '/' ) . '\}\s*$/m', $d['body'] ) ) {
			$vars[ $k ] = strpos( (string) $v, '<' ) !== false ? cic_email_block( wp_kses_post( $v ) ) : cic_email_note( $v );
		} else {
			$vars[ $k ] = $v;
		}
	}
	return $vars;
}

function cic_email_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$id = sanitize_key( wp_unslash( $_GET['email'] ?? '' ) );
	if ( $id && isset( cic_email_defs()[ $id ] ) ) {
		cic_email_edit_page( $id );
		return;
	}
	$f     = (array) get_option( 'cic_mail_from', [] );
	$n     = (array) get_option( 'cic_notify', [] );
	$adv   = function_exists( 'cic_adv_opts' ) ? cic_adv_opts()['notify'] : get_option( 'admin_email' );
	$saved = cic_email_saved();
	echo '<div class="cic-admin">';
	echo '<form method="post" action="options.php">';
	settings_fields( 'cic_site' );
	echo '<h2 class="title">Sending</h2><table class="form-table" role="presentation">';
	echo '<tr><th scope="row">Emails come from</th><td><input type="text" name="cic_mail_from[name]" value="' . esc_attr( $f['name'] ?? '' ) . '" placeholder="Name, Industry Relations" class="regular-text" aria-label="From name"> <input type="email" name="cic_mail_from[email]" value="' . esc_attr( $f['email'] ?? '' ) . '" placeholder="netid@illinois.edu" class="regular-text" aria-label="From address"><p class="description">For the emails below about advising, accounts, invitations and inquiries. Sign-in emails (codes, verification, resets) and WordPress’s own emails use your SMTP plugin’s address. It must be an address your mail relay may send as; leave it empty to use the SMTP plugin’s address for everything.</p></td></tr>';
	echo '</table><h2 class="title">Who gets notified</h2><p class="description" style="max-width:760px">Alerts to Industry Relations. Empty: the advising address (' . esc_html( $adv ) . ', set in <a href="' . esc_url( cic_admin_url( 'cic-settings', 'advising' ) ) . '">Settings › Advising</a>), as before.</p><table class="form-table" role="presentation">';
	foreach ( [
		'accounts'    => [ 'New accounts to review', 'A NetID student or faculty member asks for an account, a partner or alumnus finishes signing up, or someone asks to join an employer as a partner.' ],
		'submissions' => [ 'Jobs and proposals to review', 'A partner, alumnus or faculty member submits a job, an event or a project.' ],
		'reviews'     => [ 'Portfolio reviews', 'A Reviewer cancels a review or withdraws.' ],
		'expo'        => [ 'Illinois Design Expo', 'A partner registers for a table or asks to withdraw.' ],
	] as $k => [ $label, $help ] ) {
		echo '<tr><th scope="row"><label for="cic-notify-' . esc_attr( $k ) . '">' . esc_html( $label ) . '</label></th><td><input type="email" id="cic-notify-' . esc_attr( $k ) . '" name="cic_notify[' . esc_attr( $k ) . ']" value="' . esc_attr( $n[ $k ] ?? '' ) . '" placeholder="' . esc_attr( $adv ) . '" class="regular-text"><p class="description">' . esc_html( $help ) . '</p></td></tr>';
	}
	echo '<tr><th scope="row">Advising requests</th><td><p class="description" style="margin-top:6px">Set in <a href="' . esc_url( cic_admin_url( 'cic-settings', 'advising' ) ) . '">Settings › Advising</a> (Notify).</p></td></tr>';
	echo '<tr><th scope="row">Inquiries</th><td><p class="description" style="margin-top:6px">Set in <a href="' . esc_url( cic_admin_url( 'cic-settings', 'inquiries' ) ) . '">Settings › Inquiries</a> (Recipients).</p></td></tr>';
	echo '</table>';
	submit_button( 'Save' );
	echo '</form>';

	echo '<h2 class="title">The emails</h2><p class="description" style="max-width:760px">Every email the site sends. Open one to change its wording, preview it, or send yourself a test. The frame around each email (the Careers &amp; Industry heading and footer) stays the same.</p>';
	echo '<p><label class="screen-reader-text" for="cic-em-q">Find an email</label><input type="search" id="cic-em-q" class="regular-text" placeholder="Find an email…"></p>';
	$groups = [];
	foreach ( cic_email_defs() as $eid => $d ) {
		$groups[ $d['group'] ][ $eid ] = $d;
	}
	ksort( $groups );
	foreach ( $groups as $g => $list ) {
		echo '<h3 class="cic-em-g">' . esc_html( $g ) . '</h3><table class="widefat striped cic-em-t"><thead><tr><th style="width:38%">Email</th><th>Sent to</th><th style="width:22%">Wording</th></tr></thead><tbody>';
		foreach ( $list as $eid => $d ) {
			$s    = $saved[ $eid ] ?? null;
			$url  = add_query_arg( 'email', $eid, cic_admin_url( 'cic-settings', 'email' ) );
			$text = strtolower( $d['label'] . ' ' . $d['to'] . ' ' . $g . ' ' . cic_email_text( $eid )[0] );
			echo '<tr data-q="' . esc_attr( $text ) . '"><td><a href="' . esc_url( $url ) . '"><b>' . esc_html( $d['label'] ) . '</b></a><br><span class="description">' . esc_html( cic_email_text( $eid )[0] ) . '</span></td><td>' . esc_html( $d['to'] ) . '</td><td>' . ( $s ? 'Edited ' . esc_html( function_exists( 'cic_fmt_time' ) ? cic_fmt_time( (int) ( $s['at'] ?? 0 ) ) : wp_date( 'M j, Y', (int) ( $s['at'] ?? 0 ) ) ) : '<span class="description">Original</span>' ) . '</td></tr>';
		}
		if ( $g === 'Inquiries' ) {
			echo '<tr data-q="inquiry confirmation the person who wrote"><td><a href="' . esc_url( cic_admin_url( 'cic-settings', 'inquiries' ) ) . '"><b>Inquiry confirmation</b></a><br><span class="description">Edited in Settings › Inquiries</span></td><td>The person who wrote</td><td><span class="description">See Inquiries</span></td></tr>';
		}
		echo '</tbody></table>';
	}
	echo "<script>(function(){var q=document.getElementById('cic-em-q');q&&q.addEventListener('input',function(){var v=q.value.trim().toLowerCase();document.querySelectorAll('.cic-em-t').forEach(function(t){var any=false;t.querySelectorAll('tbody tr').forEach(function(r){var on=!v||r.dataset.q.indexOf(v)>-1;r.hidden=!on;any=any||on;});t.hidden=!any;t.previousElementSibling.hidden=!any;});});})();</script>";
	echo '</div>';
}

function cic_email_edit_page( $id ) {
	$d              = cic_email_defs()[ $id ];
	$draft          = get_transient( 'cic_email_draft_' . get_current_user_id() );
	$msg            = sanitize_key( wp_unslash( $_GET['msg'] ?? '' ) );
	[ $sub, $body ] = cic_email_text( $id );
	$err            = '';
	$drafted        = false;
	// after a preview, a test or a refused save, the form keeps the wording being worked on (not yet saved)
	if ( in_array( $msg, [ 'draft', 'sent', 'notsent' ], true ) && is_array( $draft ) && $draft[0] === $id ) {
		[ , $sub, $body, $err ] = $draft;
		$drafted                = true;
	}
	$edited = isset( cic_email_saved()[ $id ] );
	echo '<div class="cic-admin"><p><a href="' . esc_url( cic_admin_url( 'cic-settings', 'email' ) ) . '">← All emails</a></p>';
	echo '<h2 class="title">' . esc_html( $d['label'] ) . '</h2><p class="description">' . esc_html( $d['group'] ) . ' · sent to ' . esc_html( $d['to'] ) . ( $edited ? ' · edited' : '' ) . '</p>';
	$notes = [
		'saved'   => [ 'success', 'Saved. The next email sent uses this wording.' ],
		'reset'   => [ 'success', 'Back to the original wording.' ],
		'sent'    => [ 'success', 'Test sent to ' . wp_get_current_user()->user_email . ', with example details filled in.' ],
		'notsent' => [ 'error', 'The test couldn’t be sent. Check the site’s email setup (Dashboard › Health).' ],
	];
	if ( $drafted && in_array( $msg, [ 'draft', 'sent' ], true ) && ! $err ) {
		echo '<div class="notice notice-info inline"><p>These changes aren’t saved yet. Press <b>Save</b> to use them.</p></div>';
	} elseif ( ! $drafted && 'draft' === $msg ) { // the draft lives 10 minutes, and one at a time
		echo '<div class="notice notice-warning inline"><p>Your changes weren’t kept, so this shows the saved wording. Nothing was saved.</p></div>';
	}
	if ( $err ) {
		echo '<div class="notice notice-error inline"><p>' . esc_html( $err ) . ' Not saved.</p></div>';
	} elseif ( isset( $notes[ $msg ] ) ) {
		echo '<div class="notice notice-' . esc_attr( $notes[ $msg ][0] ) . ' inline"><p>' . esc_html( $notes[ $msg ][1] ) . '</p></div>';
	}
	echo '<form method="post" class="cic-em-edit">';
	wp_nonce_field( 'cic_email_edit' );
	echo '<input type="hidden" name="cic_email_id" value="' . esc_attr( $id ) . '">';
	echo '<div class="cic-em-cols"><div>';
	echo '<p><label for="cic-em-sub"><b>Subject</b></label><br><input id="cic-em-sub" name="cic_email_subject" class="large-text" value="' . esc_attr( $sub ) . '"></p>';
	echo '<p><label for="cic-em-body"><b>Email</b></label><br><textarea id="cic-em-body" name="cic_email_body" rows="16" class="large-text code">' . esc_textarea( $body ) . '</textarea></p>';
	echo '<p class="description">A blank line starts a new paragraph. <code># </code> at the start makes the heading; <code>**words**</code> are bold; <code>[words](address)</code> is a link, and a paragraph of only links shows them as buttons; <code>~ </code> at the start makes a small grey line.</p>';
	echo '<p>';
	submit_button( 'Save', 'primary', 'cic_email_act_save', false, [ 'onclick' => "this.form.cic_email_act.value='save'" ] );
	echo ' ';
	submit_button( 'Preview', 'secondary', 'cic_email_act_preview', false, [ 'onclick' => "this.form.cic_email_act.value='preview'" ] );
	echo ' ';
	submit_button( 'Send me a test', 'secondary', 'cic_email_act_test', false, [ 'onclick' => "this.form.cic_email_act.value='test'" ] );
	if ( $edited ) {
		echo ' <button type="submit" class="button-link" onclick="this.form.cic_email_act.value=\'reset\';return confirm(\'Go back to the original wording?\')">Back to the original</button>';
	}
	echo '<input type="hidden" name="cic_email_act" value="save"></p></div>';
	echo '<div><h3 style="margin-top:0">Placeholders</h3><p class="description">Filled in when the email is sent. Click one to add it where the cursor is.</p><ul class="cic-em-vars">';
	foreach ( (array) $d['vars'] as $k => $what ) {
		$req = in_array( $k, (array) $d['required'], true );
		echo '<li><button type="button" class="button-link" data-v="{' . esc_attr( $k ) . '}"><code>{' . esc_html( $k ) . '}</code></button> ' . esc_html( $what ) . ( $req ? ' <b>Required.</b>' : '' ) . '</li>';
	}
	echo '</ul></div></div></form>';
	// preview: the wording in the form (or saved), with example details
	[ $ps, $ph ] = cic_email_render_text( $sub, $body, cic_email_sample_vars( $id ) );
	echo '<h3 id="cic-email-preview">Preview <span class="description" style="font-weight:normal">with example details</span></h3><p><b>Subject:</b> ' . esc_html( $ps ) . '</p>';
	echo '<iframe title="Email preview" style="width:100%;max-width:760px;height:560px;border:1px solid #c3c4c7;background:#fff" sandbox srcdoc="' . esc_attr( cic_mail_wrap( $ph ) ) . '"></iframe>';
	echo "<script>(function(){var ta=document.getElementById('cic-em-body'),used=false;ta.addEventListener('focus',function(){used=true;});document.querySelectorAll('.cic-em-vars [data-v]').forEach(function(b){b.addEventListener('click',function(){var v=b.dataset.v,s=used?ta.selectionStart:ta.value.length;ta.value=ta.value.slice(0,s)+v+ta.value.slice(used?ta.selectionEnd:s);ta.focus();ta.selectionStart=ta.selectionEnd=s+v.length;});});})();</script>";
	echo '</div>';
}
