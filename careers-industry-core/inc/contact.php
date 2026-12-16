<?php
/**
 * "Start an inquiry" form: posts to /wp-json/ci/v1/inquiry, emails Industry Relations,
 * and keeps a private copy in Careers & Industry › Inquiries in case an email goes missing.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Inquiry settings (stored as "cic_site"; edited on Careers & Industry › Inquiries). */
function cic_inquiry_defaults() {
	return [
		'inquiry_to'      => '',
		'public_email'    => '',
		'interests'       => "Recruiting | Role title, location, start date, and which programs you’d like to reach.\nSponsored studio project | A sentence or two about the challenge and your preferred semester.\nCareer fair | Which fair, and how many representatives you plan to bring.\nSponsorship / giving | The level you’re considering, or what you’d like to support.\nMentoring (alumni) | Your program, graduation year, and how you’d like to help.\nOther | Tell us anything. We’ll route it to the right person.",
		'followup'        => 'within three business days',
		'confirm'         => 1,
		'confirm_subject' => 'We got your note: {topic}',
		'confirm_body'    => "Thanks, {first_name}.\n\nWe received your note about {topic} and will follow up {followup}. Reply to this email if you want to add anything.",
		'confirm_copy'    => 0, // off by default: a copy of the message would let the form send anyone text of a stranger's choosing
		'retention'       => 730,
	];
}
/**
 * The confirmation's subject or message with its placeholders filled. The first name, name and organization are what a
 * stranger typed, and the email goes to whatever address the form was given, so each is left out (with a comma before
 * it) when it looks like a link or an address or is longer than a name: the form can't send someone a link from the
 * department's address. {topic} is one of the site's topics and {followup} the site's own words.
 */
function cic_inquiry_confirm_fill( $tpl, array $v ) {
	foreach ( [
		'first_name'   => 40,
		'name'         => 80,
		'organization' => 80,
	] as $k => $max ) {
		$s = trim( (string) ( $v[ $k ] ?? '' ) );
		if ( mb_strlen( $s ) > $max || preg_match( '~[:/@\\\\]|www|\w\.\p{L}{2,}~iu', $s ) ) {
			$s   = '';
			$tpl = (string) preg_replace( '/,\s*\{' . $k . '\}/', '', (string) $tpl );
		}
		$v[ $k ] = $s;
	}
	$map = [];
	foreach ( $v as $k => $s ) {
		$map[ '{' . $k . '}' ] = (string) $s;
	}
	return strtr( (string) $tpl, $map );
}
function cic_site_opts() {
	$o = wp_parse_args( (array) get_option( 'cic_site', [] ), cic_inquiry_defaults() );
	if ( ! $o['inquiry_to'] ) {
		$o['inquiry_to'] = get_option( 'admin_email' );
	}
	return $o;
}
/** Topics as [ name => hint ] from lines like "Recruiting | Role title, location…". */
function cic_interest_map() {
	$out = [];
	foreach ( preg_split( '/\R/', (string) cic_site_opts()['interests'] ) as $line ) {
		$p = array_map( 'trim', explode( '|', $line, 2 ) );
		if ( $p[0] !== '' ) {
			$out[ $p[0] ] = $p[1] ?? '';
		}
	}
	return $out ?: [ 'Other' => '' ];
}
function cic_interests() {
	return array_keys( cic_interest_map() ); }
/**
 * Whether someone may send and see inquiries: everyone signed out, and every account except students and faculty
 * (students book career advising instead). $uid defaults to whoever is signed in.
 */
function cic_inquiry_allowed( $uid = null ) {
	$uid = null === $uid ? get_current_user_id() : (int) $uid;
	return ! $uid || ! function_exists( 'cic_user_kind' ) || ! in_array( cic_user_kind( $uid ), [ 'student', 'faculty' ], true );
}
/** Recipients: one or more addresses, separated by commas or new lines. */
function cic_inquiry_recipients() {
	$list = array_filter( array_map( 'trim', preg_split( '/[\s,;]+/', (string) cic_site_opts()['inquiry_to'] ) ), 'is_email' );
	return $list ? array_values( $list ) : [ get_option( 'admin_email' ) ];
}

add_action(
	'init',
	function () {
		register_post_type(
			'ci_inquiry',
			[
				'labels'          => [
					'name'          => 'Inquiries',
					'singular_name' => 'Inquiry',
					'menu_name'     => 'Inquiries',
					'all_items'     => 'Inbox',
				],
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => true, // its own menu: Inbox, and Settings (inc/admin-menu.php)
				'menu_icon'       => 'dashicons-email-alt',
				'menu_position'   => 3,
				'supports'        => [ 'title', 'editor' ],
				'capability_type' => [ 'cic_inquiry', 'cic_inquiries' ],
				'capabilities'    => cic_admin_only_caps( 'do_not_allow' ), // they hold people's contact details: Administrators only
				'map_meta_cap'    => true,
				'rewrite'         => false,
			]
		);
	}
);

cic_email_def(
	'inq_new',
	[
		'group'   => 'Inquiries',
		'label'   => 'New inquiry (to you)',
		'to'      => 'Industry Relations (Inquiries › Settings › Send inquiries to)',
		'subject' => 'Inquiry: {topic} from {name}',
		'body'    => "# New inquiry\n\n{details}\n\n{message}\n\n~ Reply to this email to answer {name} directly.",
		'vars'    => [
			'name'         => 'Their name',
			'first'        => 'Their first name',
			'email'        => 'Their email address',
			'organization' => 'Their organization, if they gave one',
			'topic'        => 'The topic they picked',
			'details'      => 'A table of the topic, name, organization and email',
			'message'      => 'Their message, if they wrote one',
		],
		'sample'  => [
			'name'         => 'Grace Hopper',
			'first'        => 'Grace',
			'email'        => 'grace@acme.com',
			'organization' => 'Acme Design',
			'topic'        => 'Recruiting',
			'details'      => 'Interest: Recruiting · Name: Grace Hopper · Organization: Acme Design · Email: grace@acme.com',
			'message'      => 'We’re hiring two industrial design interns for summer 2027 and would love to reach your juniors.',
		],
	]
);
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'ci/v1',
			'/inquiry',
			[
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => function ( WP_REST_Request $q ) {
					if ( trim( (string) $q->get_param( 'website' ) ) !== '' ) {
						return new WP_REST_Response( [ 'ok' => true ], 200 );
					}
					if ( ! cic_inquiry_allowed() ) {
						return new WP_Error( 'cic_forbidden', 'Inquiries are for employer partners, community partners and alumni.', [ 'status' => 403 ] );
					}
					if ( ! cic_rate_ok( 'inq', 5, HOUR_IN_SECONDS ) ) {
						return new WP_Error( 'cic_rate', 'Too many messages from this connection. Please try again later.', [ 'status' => 429 ] );
					}
					// the robot check (once its keys are set), except for people signed in to their account
					if ( ! is_user_logged_in() && function_exists( 'cic_turnstile_check' ) && is_wp_error( $ts = cic_turnstile_check( $q ) ) ) {
						return $ts;
					}
					$name     = mb_substr( sanitize_text_field( (string) $q->get_param( 'name' ) ), 0, 120 );
					$email    = sanitize_email( (string) $q->get_param( 'email' ) );
					$org      = mb_substr( sanitize_text_field( (string) $q->get_param( 'org' ) ), 0, 160 );
					$msg      = mb_substr( sanitize_textarea_field( (string) $q->get_param( 'msg' ) ), 0, 5000 );
					$interest = sanitize_text_field( (string) $q->get_param( 'interest' ) );
					if ( ! in_array( $interest, cic_interests(), true ) ) {
						$interest = 'Other';
					}
					$errs = [];
					if ( $name === '' ) {
						$errs['name'] = 'Add your name so we know who to reply to.';
					}
					if ( ! is_email( $email ) ) {
						$errs['email'] = 'Add an email address like name@company.com.';
					}
					if ( $errs ) {
						return new WP_Error(
							'cic_invalid',
							'Check the highlighted fields.',
							[
								'status' => 400,
								'fields' => $errs,
							]
						);
					}

					$body = "Interest: {$interest}\nName: {$name}\nOrganization: {$org}\nEmail: {$email}\n\n{$msg}";
					// slashed, because wp_insert_post() unslashes what it's given (a backslash in a message would go)
					$post_id = wp_insert_post(
						wp_slash(
							[
								'post_type'    => 'ci_inquiry',
								'post_status'  => 'private',
								'post_title'   => $interest . ': ' . $name . ( $org ? ' (' . $org . ')' : '' ),
								'post_content' => $body,
								'meta_input'   => is_user_logged_in() ? [ 'ci_user' => get_current_user_id() ] : [], // sent signed in: the account's inquiry
							]
						)
					);
					$rows    = '';
					foreach ( [
						'Interest'     => $interest,
						'Name'         => $name,
						'Organization' => $org,
						'Email'        => $email,
					] as $k => $v ) {
						if ( $v !== '' ) {
							$rows .= '<tr><td style="padding:6px 12px 6px 0;font-size:12px;letter-spacing:.1em;text-transform:uppercase;color:#C84500;font-weight:bold;">' . esc_html( $k ) . '</td><td style="padding:6px 0;">' . esc_html( $v ) . '</td></tr>';
						}
					}
					cic_email(
						'inq_new',
						cic_inquiry_recipients(),
						[
							'name'         => $name,
							'first'        => strtok( $name, ' ' ),
							'email'        => $email,
							'organization' => $org,
							'topic'        => $interest,
							'details'      => cic_email_block( '<table role="presentation" cellpadding="0" cellspacing="0">' . $rows . '</table>' ),
							'message'      => cic_email_block( $msg ? '<p style="margin:14px 0 0;padding:14px;background:#F8F6F2;white-space:pre-wrap;">' . esc_html( $msg ) . '</p>' : '' ),
						],
						[ 'reply_to' => $email ]
					);
					// Confirmation to the person who wrote in, from the "Personal emails come from" address; replies reach Industry Relations.
					$o = cic_site_opts();
					if ( $o['confirm'] && cic_send_cap( $email, 'inq', 2, 100 ) ) { // capped so the form can't be used to send mail to someone else again and again
						$vars = [
							'first_name'   => (string) strtok( $name, ' ' ),
							'name'         => $name,
							'topic'        => $interest,
							'followup'     => $o['followup'],
							'organization' => $org,
						];
						$subj = cic_inquiry_confirm_fill( $o['confirm_subject'] ?: 'We got your note', $vars );
						$body = '';
						foreach ( preg_split( '/\R{2,}/', trim( cic_inquiry_confirm_fill( $o['confirm_body'], $vars ) ) ) as $i => $para ) {
							$body .= $i === 0 && mb_strlen( $para ) < 60
							? '<p style="margin:0 0 10px;font-size:20px;font-family:Georgia,serif;font-weight:bold;">' . esc_html( $para ) . '</p>'
							: '<p style="margin:0 0 12px;">' . nl2br( esc_html( $para ) ) . '</p>';
						}
						if ( $o['confirm_copy'] && $msg ) {
							$body .= '<p style="margin:4px 0 0;font-size:12px;letter-spacing:.1em;text-transform:uppercase;color:#C84500;font-weight:bold;">Your message</p><p style="margin:6px 0 0;padding:14px;background:#F8F6F2;white-space:pre-wrap;color:#34476A;">' . esc_html( $msg ) . '</p>';
						}
						cic_mail( $email, $subj, $body, [ 'reply_to' => cic_inquiry_recipients()[0] ] );
					}
					if ( is_int( $post_id ) && $post_id > 0 ) {
						cic_analytics_capture( 'inquiry_sent', get_current_user_id(), [ 'interest' => $interest ] );
					}
					return new WP_REST_Response(
						[
							'ok'       => true,
							'first'    => strtok( $name, ' ' ),
							'interest' => $interest,
							'email'    => $email,
						],
						201
					);
				},
			]
		);
	}
);

/* ---------- Settings on the Inquiries screen ---------- */
add_action(
	'admin_init',
	function () {
		register_setting(
			'cic_inquiries',
			'cic_site',
			[
				'type'              => 'array',
				'default'           => [],
				'sanitize_callback' => function ( $v ) {
					$v  = (array) $v;
					$d  = cic_inquiry_defaults();
					$to = array_filter( array_map( 'trim', preg_split( '/[\s,;]+/', (string) ( $v['inquiry_to'] ?? '' ) ) ), 'is_email' );
					if ( function_exists( 'cic_bust_site_data' ) ) {
						cic_bust_site_data();
					}
					return [
						'inquiry_to'      => implode( ', ', array_map( 'sanitize_email', $to ) ),
						'public_email'    => sanitize_email( $v['public_email'] ?? '' ),
						'interests'       => sanitize_textarea_field( $v['interests'] ?? $d['interests'] ),
						'followup'        => sanitize_text_field( $v['followup'] ?? $d['followup'] ) ?: $d['followup'],
						'confirm'         => empty( $v['confirm'] ) ? 0 : 1,
						'confirm_subject' => sanitize_text_field( $v['confirm_subject'] ?? $d['confirm_subject'] ),
						'confirm_body'    => sanitize_textarea_field( $v['confirm_body'] ?? $d['confirm_body'] ),
						'confirm_copy'    => empty( $v['confirm_copy'] ) ? 0 : 1,
						'retention'       => min( 3650, max( 0, (int) ( $v['retention'] ?? $d['retention'] ) ) ),
					];
				},
			]
		);
	}
);

/** Inquiries › Settings: where inquiries go, the topics, and the confirmation email. */
function cic_inquiry_settings_form() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$o = cic_site_opts();
	$n = (int) ( wp_count_posts( 'ci_inquiry' )->private ?? 0 );
	?>
	<div class="wrap"><p>Sent to <b><?php echo esc_html( implode( ', ', cic_inquiry_recipients() ) ); ?></b>. <?php echo (int) $n; ?> inquiries saved; read them in <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=ci_inquiry' ) ); ?>">Inquiries</a>.</p>
		<form method="post" action="options.php"><?php settings_fields( 'cic_inquiries' ); ?>
		<table class="form-table" role="presentation">
			<tr><th scope="row"><label for="cic-it">Send inquiries to</label></th><td><input id="cic-it" type="text" name="cic_site[inquiry_to]" value="<?php echo esc_attr( $o['inquiry_to'] ); ?>" class="large-text"><p class="description">One or more addresses, separated by commas. Each inquiry is emailed here and saved under Careers &amp; Industry › Inquiries. Replying to that email answers the person directly.</p></td></tr>
			<tr><th scope="row"><label for="cic-pe">Public contact email</label></th><td><input id="cic-pe" type="email" name="cic_site[public_email]" value="<?php echo esc_attr( $o['public_email'] ); ?>" class="regular-text"><p class="description">Shown on the Start an Inquiry page with a Copy button. Leave empty to hide it.</p></td></tr>
			<tr><th scope="row"><label for="cic-int">Topics</label></th><td><textarea id="cic-int" name="cic_site[interests]" rows="7" class="large-text code"><?php echo esc_textarea( $o['interests'] ); ?></textarea><p class="description">One per line, as <code>Topic | hint shown under the message box</code>. Buttons across the site link to these topic names (Recruiting, Sponsored studio project, Career fair, Sponsorship / giving, Mentoring (alumni), Other), so keep those names to keep the links pre-selecting the right topic.</p></td></tr>
			<tr><th scope="row"><label for="cic-fu">Follow-up time</label></th><td><input id="cic-fu" type="text" name="cic_site[followup]" value="<?php echo esc_attr( $o['followup'] ); ?>" class="regular-text"><p class="description">Finishes the sentence "We'll follow up …". Used on the thank-you screen and in the confirmation email.</p></td></tr>
			<tr><th scope="row">Confirmation email</th><td>
				<label><input type="checkbox" name="cic_site[confirm]" value="1"<?php checked( $o['confirm'] ); ?>> Email the person a confirmation</label><br><br>
				<label for="cic-cs" style="display:block;font-weight:600;margin-bottom:4px">Subject</label><input id="cic-cs" type="text" name="cic_site[confirm_subject]" value="<?php echo esc_attr( $o['confirm_subject'] ); ?>" class="large-text">
				<label for="cic-cb" style="display:block;font-weight:600;margin:12px 0 4px">Message</label><textarea id="cic-cb" name="cic_site[confirm_body]" rows="6" class="large-text"><?php echo esc_textarea( $o['confirm_body'] ); ?></textarea>
				<p class="description">Placeholders: <code>{first_name}</code> <code>{name}</code> <code>{organization}</code> <code>{topic}</code> <code>{followup}</code>. A name or organization that looks like a link or an email address is left out, with the comma before it. A blank line starts a new paragraph; a short first line becomes the heading. Sent from Settings › Emails › Emails come from.</p>
				<label style="display:block;margin-top:10px"><input type="checkbox" name="cic_site[confirm_copy]" value="1"<?php checked( $o['confirm_copy'] ); ?>> Include a copy of their message</label></td></tr>
			<tr><th scope="row"><label for="cic-ret">Keep inquiries for</label></th><td><input id="cic-ret" type="number" min="0" max="3650" name="cic_site[retention]" value="<?php echo (int) $o['retention']; ?>" style="width:90px"> days <span class="description">(0 = keep forever). Older inquiries are deleted automatically.</span></td></tr>
		</table>
		<?php submit_button( 'Save inquiry settings' ); ?></form>
	</div>
	<?php
}
/* The Inquiries list links to its settings. */
add_action(
	'all_admin_notices',
	function () {
		$sc = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $sc || $sc->id !== 'edit-ci_inquiry' || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		echo '<div class="notice notice-info inline" style="margin:16px 20px 0 2px"><p>Sent to <b>' . esc_html( implode( ', ', cic_inquiry_recipients() ) ) . '</b>. Change where inquiries go, the topics and the confirmation email in <a href="' . esc_url( cic_admin_url( 'cic-inquiries' ) ) . '">Inquiries › Settings</a>.</p></div>';
	}
);

/* Delete old inquiries (daily, piggybacking on the advising cron). */
add_action(
	'cic_cron_advising',
	function () {
		$days = (int) cic_site_opts()['retention'];
		if ( $days <= 0 || get_transient( 'cic_inq_purged' ) ) {
			return;
		}
		set_transient( 'cic_inq_purged', 1, DAY_IN_SECONDS );
		$old = get_posts(
			[
				'post_type'   => 'ci_inquiry',
				'post_status' => 'any',
				'numberposts' => 200,
				'fields'      => 'ids',
				'date_query'  => [
					[
						'before' => gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ),
						'column' => 'post_date_gmt',
					],
				],
			]
		);
		foreach ( $old as $id ) {
			wp_delete_post( $id, true );
		}
	}
);
