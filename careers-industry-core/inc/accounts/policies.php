<?php
/**
 * Privacy notice and terms of use: created as ordinary WordPress pages (edit them under Pages), linked in the
 * footer and on the account setup screen. People agree once; when you change a page, choose
 * Accounts › Settings › "Ask everyone to agree again" so it applies to everyone at their next sign-in.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CIC_POLICY_EFFECTIVE = 'November 11, 2026';

function cic_policy_url( $which ) {
	$ids = (array) get_option( 'cic_policy_pages', [] );
	$id  = (int) ( $ids[ $which ] ?? 0 );
	if ( $id && get_post_status( $id ) === 'publish' ) {
		return get_permalink( $id );
	}
	return home_url( $which === 'privacy' ? '/privacy-notice/' : '/terms-of-use/' );
}

/** Current version people must agree to (a date, bumped from Settings). */
function cic_policy_version() {
	return (string) get_option( 'cic_policy_version', '2026-11-11' ); }

function cic_user_needs_agreement( $uid ) {
	return get_user_meta( $uid, 'cic_agreed', true ) !== cic_policy_version();
}

function cic_record_agreement( $uid ) {
	update_user_meta( $uid, 'cic_agreed', cic_policy_version() );
	update_user_meta( $uid, 'cic_agreed_at', time() );
	cic_log( 'agreed', $uid, 'Version ' . cic_policy_version(), $uid );
}

/** Create the two pages if they don't exist yet (never overwrites an edited page). */
function cic_policy_pages_install() {
	$ids = (array) get_option( 'cic_policy_pages', [] );
	foreach ( [
		'privacy' => [ 'Privacy Notice', 'privacy-notice', 'cic_policy_privacy_html' ],
		'terms'   => [ 'Terms of Use', 'terms-of-use', 'cic_policy_terms_html' ],
	] as $k => [ $title, $slug, $fn ] ) {
		if ( ! empty( $ids[ $k ] ) && get_post( $ids[ $k ] ) && get_post_status( $ids[ $k ] ) !== 'trash' ) {
			continue;
		}
		$existing = get_page_by_path( $slug );
		if ( $existing ) {
			$ids[ $k ] = $existing->ID;
			update_post_meta( $existing->ID, '_cic_policy_adopted', 1 ); // the site's own page: deleting the plugin's data keeps it
			continue; }
		$id = wp_insert_post(
			[
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $title,
				'post_name'    => $slug,
				'post_content' => $fn(),
				'post_excerpt' => 'Effective ' . CIC_POLICY_EFFECTIVE . '.',
			]
		);
		if ( $id && ! is_wp_error( $id ) ) {
			$ids[ $k ] = $id;
		}
	}
	update_option( 'cic_policy_pages', $ids );
	if ( ! get_option( 'cic_policy_version' ) ) {
		update_option( 'cic_policy_version', '2026-11-11' );
	}
	// Point WordPress's own privacy-policy setting at our notice.
	if ( ! empty( $ids['privacy'] ) ) {
		update_option( 'wp_page_for_privacy_policy', (int) $ids['privacy'] );
	}
}
add_action(
	'init',
	function () {
		if ( get_option( 'cic_policy_pages_v' ) !== '1' ) {
			cic_policy_pages_install();
			update_option( 'cic_policy_pages_v', '1' ); }
	},
	20
);

function cic_policy_h( $t ) {
	return "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . $t . "</h2>\n<!-- /wp:heading -->\n\n"; }
function cic_policy_p( $t ) {
	return "<!-- wp:paragraph -->\n<p>" . $t . "</p>\n<!-- /wp:paragraph -->\n\n"; }
function cic_policy_ul( $items ) {
	return "<!-- wp:list -->\n<ul class=\"wp-block-list\">" . implode( '', array_map( fn( $i ) => "<!-- wp:list-item -->\n<li>" . $i . "</li>\n<!-- /wp:list-item -->", $items ) ) . "</ul>\n<!-- /wp:list -->\n\n";
}
function cic_policy_table( $head, $rows ) {
	$h = '<thead><tr>' . implode( '', array_map( fn( $c ) => '<th>' . $c . '</th>', $head ) ) . '</tr></thead>';
	$b = '<tbody>' . implode( '', array_map( fn( $r ) => '<tr>' . implode( '', array_map( fn( $c ) => '<td>' . $c . '</td>', $r ) ) . '</tr>', $rows ) ) . '</tbody>';
	return "<!-- wp:table -->\n<figure class=\"wp-block-table\"><table>" . $h . $b . "</table></figure>\n<!-- /wp:table -->\n\n";
}

function cic_policy_privacy_html() {
	return cic_policy_p( 'Careers &amp; Industry is run by Industry Relations in the School of Art &amp; Design at the University of Illinois Urbana-Champaign. This notice explains what we collect when you visit this site or have an account on it, who can see it, how long we keep it and the choices you have. It adds to the <a href="https://www.vpaa.uillinois.edu/resources/web_privacy">University of Illinois System Privacy Statement</a>, which also applies.' )
		. cic_policy_h( 'What we collect' )
		. cic_policy_table(
			[ 'Who', 'What we collect' ],
			[
				[ 'Everyone who visits', 'The pages you visit, what you click, the forms you send, your browser and device, and roughly where you are from your IP address. This is recorded by PostHog (see Services we use).' ],
				[ 'Everyone with an account', 'Name, email address, role, sign-in dates, and what you do on the site: saved jobs, event sign-ups, submissions and inquiries' ],
				[ 'Students', 'NetID, major, expected graduation year, a personal email if you add one, your profile, a photo if you add one, resume and portfolio files, application tracker notes and advising sign-ups, and the Pathways and Industries you tick as career interests' ],
				[ 'Faculty', 'NetID, a photo if you add one, and the jobs, events and invitations you submit' ],
				[ 'Employer and community partners', 'Organization, title, work email, a photo if you add one, password (stored only in scrambled form), 2FA settings, and the jobs, proposals and invitations you submit' ],
				[ 'Alumni', 'Graduation year, program, profile, photo, password (stored only in scrambled form), 2FA settings, and anything you choose to show publicly' ],
			]
		)
		. cic_policy_p( 'NetID users sign in through Illinois Login, which tells us your name, NetID and university email. We never see your NetID password.' )
		. cic_policy_h( 'Who can see it' )
		. cic_policy_ul(
			[
				'<strong>Industry Relations staff</strong> (site Administrators) can see all account information so they can run the site, approve accounts and help you.',
				'<strong>Student profiles</strong> are private. If a student chooses to share, the items they pick are visible to ID and GD faculty and to approved partners and alumni, who have agreed to the student information terms.',
				'<strong>Career interests</strong> a student ticks (the Pathways and Industries they want to work in) are seen by Industry Relations staff, and by faculty, partners and alumni only if the student chooses to share them.',
				'<strong>Alumni profiles</strong> are visible to other signed-in users only if the alum chooses, and on the public Alumni page only for the details they switch on.',
				'<strong>Partner profiles</strong> are never public. Colleagues in the same organization share its jobs, proposals and inquiries.',
				'We don’t sell your information or use it for advertising.',
			]
		)
		. cic_policy_h( 'Services we use' )
		. cic_policy_ul(
			[
				'The site runs on University of Illinois web hosting.',
				'Emails are sent through the university’s mail service.',
				'Cloudflare Turnstile checks that sign-up and sign-in forms are used by people, not bots. Cloudflare may process your IP address and browser details for that check (<a href="https://www.cloudflare.com/privacypolicy/">Cloudflare privacy policy</a>).',
				'The site’s Inter Tight typeface is loaded from Google Fonts, which receives your IP address and browser details when a page loads (<a href="https://policies.google.com/privacy">Google privacy policy</a>).',
				'PostHog, an analytics service, records how people use the site so we can make it better: pages visited, clicks, forms sent and recordings of what happens on the page. What you type is hidden in recordings. If you’re signed in, PostHog gets a random ID for your account and your role, such as student or partner, but never your name, email address or NetID. PostHog stores this in the United States (<a href="https://posthog.com/privacy">PostHog privacy policy</a>).',
			]
		)
		. cic_policy_h( 'Cookies' )
		. cic_policy_p( 'The site uses cookies to keep you signed in, to remember settings such as dark mode, and to count visits for PostHog. It doesn’t use advertising cookies.' )
		. cic_policy_h( 'How long we keep it' )
		. cic_policy_table(
			[ 'Information', 'Kept for' ],
			[
				[ 'Accounts, including inactive ones', 'Until you or an Administrator delete the account' ],
				[ 'Declined account requests', '90 days' ],
				[ 'Activity logs, including who viewed student profiles', '90 days' ],
				[ 'Advising requests', '365 days after the appointment' ],
				[ 'Contact form inquiries', 'As set by Industry Relations in the site’s inquiry settings' ],
				[ 'Jobs, proposals and other organization submissions', 'As long as the organization’s record exists, even after a member leaves' ],
				[ 'Analytics in PostHog', 'Events for 1 year, recordings for 30 days' ],
			]
		)
		. cic_policy_h( 'Your choices' )
		. cic_policy_ul(
			[
				'Update your profile at any time.',
				'Students can change what they share, or stop sharing, at any time; it takes effect right away.',
				'Alumni can switch any detail on or off for public view.',
				'You can delete your account from your profile. This also deletes what PostHog holds about your account. A partner’s organization submissions stay with the organization.',
				'Students have rights under the <a href="https://www.registrar.illinois.edu/academic-records/ferpa/">Family Educational Rights and Privacy Act (FERPA)</a>, including the right to review their education records.',
			]
		)
		. cic_policy_h( 'Graduating students' )
		. cic_policy_p( 'Students keep their NetID for about a year after graduating. If you add a personal email, your account becomes an Alumni account in June after you graduate, and your profile, saved jobs and tracker carry over.' )
		. cic_policy_h( 'Changes and questions' )
		. cic_policy_p( 'If this notice changes, we’ll tell you when you next sign in and ask you to agree again. Questions: Joey Hartz, <a href="mailto:jhartz4@illinois.edu">jhartz4@illinois.edu</a>.' );
}

function cic_policy_terms_html() {
	return cic_policy_p( 'These terms apply to accounts on Careers &amp; Industry, run by Industry Relations in the School of Art &amp; Design at the University of Illinois Urbana-Champaign. They add to the <a href="https://www.vpaa.uillinois.edu/resources/terms_of_use/">University of Illinois System Legal Notice and Terms of Use</a>, which also applies. By creating an account, you agree to both.' )
		. cic_policy_h( 'Accounts' )
		. cic_policy_ul(
			[
				'Accounts are for ID and GD faculty, students, approved employer and community partners, and approved alumni of the School of Art &amp; Design.',
				'Every new account is reviewed by Industry Relations before it can be used. We may approve or decline any request, and may ask for more information.',
				'Give accurate information, and keep it current.',
				'Each account is for one person. Don’t share your sign-in, password or 2FA device.',
				'Partners sign up with an email at their organization’s own domain. Accounts made with a personal email are reviewed individually.',
			]
		)
		. cic_policy_h( 'Acceptable use' )
		. cic_policy_p( 'Don’t use the site to:' )
		. cic_policy_ul(
			[
				'post false, misleading, discriminatory or unlawful content, including job postings',
				'post jobs that charge applicants a fee, are commission-only without saying so, or aren’t real openings',
				'harass, spam or mislead students, alumni or anyone else',
				'collect information about other users in bulk, or use automated tools to access the site',
				'try to get into accounts or areas you aren’t allowed to use',
			]
		)
		. cic_policy_p( 'If you see student information, you also agree to the student information terms.' )
		. cic_policy_h( 'What you submit' )
		. cic_policy_ul(
			[
				'You’re responsible for the jobs, events, proposals, profiles and files you submit, and for having the right to share them.',
				'Jobs, events and proposals are reviewed before they’re published or acted on. Industry Relations may edit them for clarity, decline them or take them down.',
				'Submitting a proposal doesn’t create an agreement or commitment by the University.',
				'You give the University permission to display what you submit on this site and in related Industry Relations communications.',
				'Job postings must follow equal opportunity laws. The University doesn’t screen employers or guarantee any job, internship or offer.',
			]
		)
		. cic_policy_h( 'Organizations' )
		. cic_policy_ul(
			[
				'Partner accounts belong to an organization. Every member can manage the organization’s jobs, proposals and inquiries.',
				'If you leave your organization, your access ends, but what the organization submitted stays with it.',
			]
		)
		. cic_policy_h( 'Ending access' )
		. cic_policy_p( 'Industry Relations may suspend or remove any account that breaks these terms or the student information terms, or for the safety of students and the site. You can delete your own account at any time from your profile.' )
		. cic_policy_h( 'Changes' )
		. cic_policy_p( 'If these terms change, we’ll tell you when you next sign in and ask you to agree again. Questions: Joey Hartz, <a href="mailto:jhartz4@illinois.edu">jhartz4@illinois.edu</a>.' );
}

/** The student consent wording (version recorded with every sharing choice). */
const CIC_CONSENT_VERSION = '2026-11-24';
const CIC_SHARE_ITEMS     = [
	'resume'           => 'My resume',
	'portfolio'        => 'My portfolio and work samples',
	'contact'          => 'My contact information (email, and phone if I’ve added it)',
	'profile'          => 'My profile details (about, experience, education)',
	'career_interests' => 'My career interests',
];
