<?php
/**
 * Partner Organizations, public side: the details a Member keeps on the organization (website, location, summary,
 * focus, industries, majors, logo), and the pure rules the public Employers and Community pages use (the Ways
 * engaged window and tags, the listing order, matching old entries to organizations). The rules take facts and
 * return answers, and are checked in dev/checks.php.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Partnership levels, in rank order. */
const CIC_ORG_LEVELS = [ 'Program Partner', 'Studio Partner', 'Supporter' ];
/** The ticks staff set by hand (no date), with their tag wording. */
const CIC_ORG_TICKS = [
	'studio' => 'Sponsored studio',
	'trip'   => 'Field trip',
];

/**
 * Check the details a Member may edit. Only site, loc, summary, focus, industries and majors are read; any other
 * key (level, Listed, ticks, type, domains) is ignored. Focus is kept for community organizations, industries and
 * majors for employers.
 *
 * @param array  $in           Submitted values.
 * @param string $type         'employer' or 'community'.
 * @param int[]  $industry_ids Published ci_industry ids.
 * @param string[] $major_keys CIC_MAJORS keys.
 * @return array [ clean values, errors keyed by field ].
 */
function cic_org_clean_details( array $in, string $type, array $industry_ids, array $major_keys ): array {
	$clean  = [];
	$errors = [];
	$cut    = fn( string $s, int $n ): string => mb_substr( $s, 0, $n );
	if ( array_key_exists( 'site', $in ) ) {
		$site = trim( (string) $in['site'] );
		$url  = '' === $site ? '' : esc_url_raw( $site );
		if ( '' !== $site && ( ! preg_match( '#^https?://[^\s/]+#i', $url ) || strlen( $url ) > 200 ) ) {
			$errors['site'] = 'Enter a web address starting with https://';
			$url            = '';
		}
		$clean['site'] = $url;
	}
	if ( array_key_exists( 'loc', $in ) ) {
		$clean['loc'] = $cut( sanitize_text_field( (string) $in['loc'] ), 100 );
	}
	if ( array_key_exists( 'summary', $in ) ) {
		$clean['summary'] = $cut( sanitize_textarea_field( (string) $in['summary'] ), 300 );
	}
	if ( 'community' === $type && array_key_exists( 'focus', $in ) ) {
		$clean['focus'] = $cut( sanitize_text_field( (string) $in['focus'] ), 80 );
	}
	if ( 'employer' === $type ) {
		if ( array_key_exists( 'industries', $in ) ) {
			$ids                 = array_map( 'intval', array_filter( (array) $in['industries'], 'is_numeric' ) );
			$clean['industries'] = array_values( array_unique( array_intersect( $ids, array_map( 'intval', $industry_ids ) ) ) );
		}
		if ( array_key_exists( 'majors', $in ) ) {
			$keys            = array_map( 'strval', array_filter( (array) $in['majors'], 'is_string' ) );
			$clean['majors'] = array_values( array_unique( array_intersect( $keys, $major_keys ) ) );
		}
	}
	return [ $clean, $errors ];
}

/**
 * Where the Ways engaged window starts: 1 August of the previous academic year (an academic year starts 1 August in
 * the site's time zone), so it always covers this year so far and all of last.
 */
function cic_org_ways_since( int $now, DateTimeZone $tz ): int {
	$d     = ( new DateTime( '@' . $now ) )->setTimezone( $tz );
	$year  = (int) $d->format( 'Y' ) - ( (int) $d->format( 'n' ) >= 8 ? 0 : 1 ); // the academic year we're in
	$start = new DateTime( sprintf( '%04d-08-01 00:00:00', $year - 1 ), $tz );
	return $start->getTimestamp();
}

/**
 * The Ways engaged tags, in their fixed order: Hiring, Illinois Design Expo, Portfolio reviews, then the staff ticks.
 *
 * @param array $hits  Bools: hiring, expo, reviews.
 * @param array $ticks Tick keys staff set.
 * @return string[]
 */
function cic_org_ways_labels( array $hits, array $ticks ): array {
	$out = [];
	foreach ( [
		'hiring'  => 'Hiring',
		'expo'    => 'Illinois Design Expo',
		'reviews' => 'Portfolio reviews',
	] as $k => $label ) {
		if ( ! empty( $hits[ $k ] ) ) {
			$out[] = $label;
		}
	}
	foreach ( CIC_ORG_TICKS as $k => $label ) {
		if ( in_array( $k, $ticks, true ) ) {
			$out[] = $label;
		}
	}
	return $out;
}

/** Listing order: Partnership level rank (none last), then name, ignoring case. For usort(). */
function cic_org_compare( array $a, array $b ): int {
	$rank = function ( $l ) {
		$i = array_search( (string) $l, CIC_ORG_LEVELS, true );
		return false === $i ? count( CIC_ORG_LEVELS ) : $i;
	};
	return $rank( $a['level'] ?? '' ) <=> $rank( $b['level'] ?? '' ) ?: strnatcasecmp( (string) $a['name'], (string) $b['name'] );
}

/**
 * Which Partner Organization an old Employers or Community entry belongs to: the one the entry was linked to from
 * an Expo, else one whose domains hold the entry's website host, else the same name once reduced to letters and
 * digits. The type must agree. Returns the organization id, or 0 for "create new".
 *
 * @param array $entry id, kind, name, url.
 * @param array $orgs  Each: id, type, name, domains, linked.
 */
function cic_org_match( array $entry, array $orgs ): int {
	$orgs = array_values( array_filter( $orgs, fn( $o ) => ( $o['type'] ?? '' ) === ( $entry['kind'] ?? '' ) ) );
	foreach ( $orgs as $o ) {
		if ( (int) ( $o['linked'] ?? 0 ) && (int) $o['linked'] === (int) $entry['id'] ) {
			return (int) $o['id'];
		}
	}
	$host = strtolower( (string) wp_parse_url( (string) ( $entry['url'] ?? '' ), PHP_URL_HOST ) );
	$host = preg_replace( '/^www\./', '', $host );
	if ( '' !== $host ) {
		foreach ( $orgs as $o ) {
			if ( in_array( $host, array_map( 'strtolower', (array) ( $o['domains'] ?? [] ) ), true ) ) {
				return (int) $o['id'];
			}
		}
	}
	$norm = fn( $s ) => preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $s ) );
	$name = $norm( $entry['name'] ?? '' );
	if ( '' !== $name ) {
		foreach ( $orgs as $o ) {
			if ( $norm( $o['name'] ?? '' ) === $name ) {
				return (int) $o['id'];
			}
		}
	}
	return 0;
}

/** A Partner Organization's logo at the medium size, or ''. */
function cic_org_logo( int $org_id ): string {
	$att = $org_id ? (int) get_post_meta( $org_id, '_thumbnail_id', true ) : 0;
	return $att ? (string) wp_get_attachment_image_url( $att, 'medium' ) : '';
}

/**
 * Keep an uploaded logo (a $_FILES entry) as the Partner Organization's thumbnail: PNG, JPEG or WebP, at most 2 MB, a
 * real image. The old logo is deleted if nothing else uses it.
 *
 * @return string|WP_Error The logo's URL (medium size).
 */
function cic_org_logo_store( int $org_id, array $file ) {
	$err = (int) ( $file['error'] ?? UPLOAD_ERR_NO_FILE );
	if ( UPLOAD_ERR_INI_SIZE === $err || UPLOAD_ERR_FORM_SIZE === $err ) { // over what PHP accepts
		return new WP_Error( 'cic_expo_logo_size', 'The logo must be 2 MB or smaller.', [ 'status' => 400 ] );
	}
	if ( UPLOAD_ERR_OK !== $err || empty( $file['tmp_name'] ) || ! file_exists( (string) $file['tmp_name'] ) ) {
		return new WP_Error( 'cic_expo_logo_none', 'Choose a logo to upload.', [ 'status' => 400 ] );
	}
	if ( (int) ( $file['size'] ?? 0 ) > 2 * MB_IN_BYTES || filesize( $file['tmp_name'] ) > 2 * MB_IN_BYTES ) {
		return new WP_Error( 'cic_expo_logo_size', 'The logo must be 2 MB or smaller.', [ 'status' => 400 ] );
	}
	$mimes = [
		'png'      => 'image/png',
		'jpg|jpeg' => 'image/jpeg',
		'webp'     => 'image/webp',
	];
	$type  = wp_check_filetype_and_ext( $file['tmp_name'], (string) ( $file['name'] ?? '' ), $mimes );
	if ( empty( $type['ext'] ) || empty( $type['type'] ) || ! @getimagesize( $file['tmp_name'] ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
		return new WP_Error( 'cic_expo_logo_type', 'The logo must be a PNG, JPEG or WebP image.', [ 'status' => 400 ] );
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$file['name'] = sanitize_file_name( pathinfo( (string) $file['name'], PATHINFO_FILENAME ) . '.' . $type['ext'] );
	$att          = media_handle_sideload(
		$file,
		$org_id, // the organization's: removing the plugin removes it with the organization
		cic_expo_org_name( $org_id ) . ' logo'
	);
	if ( is_wp_error( $att ) ) {
		return new WP_Error( 'cic_expo_logo_type', 'The logo couldn’t be saved. Use a PNG, JPEG or WebP image.', [ 'status' => 400 ] );
	}
	wp_update_post( // nobody's own upload: deleting the member who sent it keeps the organization's logo
		[
			'ID'          => $att,
			'post_author' => 0,
		]
	);
	update_post_meta( $att, 'cic_expo_logo', 1 ); // ours: the only kind of logo this route may delete later
	$old = (int) get_post_meta( $org_id, '_thumbnail_id', true );
	update_post_meta( $org_id, '_thumbnail_id', $att );
	if ( $old && $old !== (int) $att && get_post_meta( $old, 'cic_expo_logo', true ) && ! cic_expo_logo_in_use( $old, $org_id ) ) {
		wp_delete_attachment( $old, true );
	}
	return cic_org_logo( $org_id );
}


/** Everything the public pages and the Member's form know about one organization. */
function cic_org_details( int $oid ): array {
	$m       = fn( string $k ) => get_post_meta( $oid, $k, true );
	$ticks   = array_values( array_intersect( array_keys( CIC_ORG_TICKS ), (array) ( $m( 'cic_org_ticks' ) ?: [] ) ) );
	$request = $m( 'cic_org_list_req' );
	return [
		'site'       => (string) $m( 'cic_org_site' ),
		'loc'        => (string) $m( 'cic_org_loc' ),
		'summary'    => (string) $m( 'cic_org_summary' ),
		'focus'      => (string) $m( 'cic_org_focus' ),
		'industries' => array_values( array_map( 'intval', (array) ( $m( 'cic_org_industries' ) ?: [] ) ) ),
		'majors'     => array_values( array_map( 'strval', (array) ( $m( 'cic_org_majors' ) ?: [] ) ) ),
		'logo'       => cic_org_logo( $oid ),
		'level'      => (string) $m( 'cic_org_level' ),
		'listed'     => (bool) (int) $m( 'cic_org_listed' ),
		'strip'      => (bool) $m( 'cic_org_strip' ),
		'ticks'      => $ticks,
		'request'    => is_array( $request ) && $request ? $request : null,
	];
}

/** Save what cic_org_clean_details() returned (only the fields it holds), then refresh the public data. */
function cic_org_save_details( int $oid, array $clean ): void {
	foreach ( [ 'site', 'loc', 'summary', 'focus', 'industries', 'majors' ] as $f ) {
		if ( ! array_key_exists( $f, $clean ) ) {
			continue;
		}
		if ( in_array( $clean[ $f ], [ '', [] ], true ) ) {
			delete_post_meta( $oid, 'cic_org_' . $f );
		} else {
			update_post_meta( $oid, 'cic_org_' . $f, $clean[ $f ] );
		}
	}
	cic_bust_site_data();
}

/**
 * Which Ways engaged facts hold for each organization, from the three dated sources (R6), in one query each.
 *
 * @return array[] [ org id => [ 'hiring' => bool, 'expo' => bool, 'reviews' => bool ] ], only for organizations with a hit.
 */
function cic_org_ways_hits( int $now = 0 ): array {
	global $wpdb;
	$now   = $now ?: time();
	$since = cic_org_ways_since( $now, cic_ev_tz() );
	$et    = cic_expo_tables();
	$rt    = cic_rev_tables();
	$hits  = [];
	// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared
	$sources = [
		'expo'    => $wpdb->prepare(
			"SELECT DISTINCT r.org_id FROM {$et['regs']} r JOIN {$et['expos']} e ON e.id = r.expo_id
			WHERE r.status IN ('confirmed','withdraw_req') AND e.status NOT IN ('cancelled','draft') AND e.start_ts BETWEEN %d AND %d",
			$since,
			$now
		),
		'reviews' => $wpdb->prepare(
			"SELECT DISTINCT um.meta_value FROM {$rt['reviewers']} v
			JOIN {$rt['events']} e ON e.id = v.event_id
			JOIN {$wpdb->usermeta} um ON um.user_id = v.user_id AND um.meta_key = 'cic_org'
			WHERE v.status = 'approved' AND e.status <> 'cancelled' AND e.start_ts BETWEEN %d AND %d",
			$since,
			$now
		),
		'hiring'  => $wpdb->prepare(
			"SELECT DISTINCT o.meta_value FROM {$wpdb->posts} p
			JOIN {$wpdb->postmeta} o ON o.post_id = p.ID AND o.meta_key = 'cic_org'
			JOIN {$wpdb->postmeta} l ON l.post_id = p.ID AND l.meta_key = 'cic_live_at'
			WHERE p.post_type = 'ci_job_sub' AND p.post_status <> 'trash' AND CAST(l.meta_value AS UNSIGNED) BETWEEN %d AND %d",
			$since,
			$now
		),
	];
	foreach ( $sources as $k => $sql ) {
		foreach ( $wpdb->get_col( $sql ) as $oid ) {
			$hits[ (int) $oid ][ $k ] = true;
		}
	}
	// phpcs:enable
	return $hits;
}

/** One organization's Ways engaged tags, in their fixed order. $now 0 = now. */
function cic_org_ways( int $oid, int $now = 0 ): array {
	$hits = cic_org_ways_hits( $now );
	return cic_org_ways_labels( $hits[ $oid ] ?? [], cic_org_details( $oid )['ticks'] );
}

/** Every organization's Ways engaged tags: [ org id => tags ], three queries for the dated sources in all. */
function cic_org_ways_all( int $now = 0 ): array {
	$hits = cic_org_ways_hits( $now );
	$ids  = get_posts(
		[
			'post_type'   => 'ci_org',
			'post_status' => 'any',
			'numberposts' => -1,
			'fields'      => 'ids',
		]
	);
	update_meta_cache( 'post', $ids ); // the ticks, for all of them at once
	$out = [];
	foreach ( $ids as $oid ) {
		$out[ (int) $oid ] = cic_org_ways_labels( $hits[ (int) $oid ] ?? [], cic_org_details( (int) $oid )['ticks'] );
	}
	return $out;
}

/**
 * What the public pages show (R7): Listed organizations by Partnership level then name, split into employers and
 * community, plus the strip (In the Strip organizations of either type, by name).
 *
 * @return array [ 'employers' => [...], 'community' => [...], 'strip' => [ names ] ]
 */
function cic_org_public_lists(): array {
	$ways  = cic_org_ways_all();
	$emp   = [];
	$com   = [];
	$strip = [];
	foreach ( cic_orgs_all() as $o ) {
		if ( ! $o || 'publish' !== get_post_status( (int) $o['id'] ) ) { // drafts, pending and private organizations never go public
			continue;
		}
		$d = cic_org_details( (int) $o['id'] );
		if ( $d['strip'] ) {
			$strip[] = (string) $o['name'];
		}
		if ( ! $d['listed'] ) {
			continue;
		}
		if ( 'community' === $o['type'] ) {
			$com[] = [
				'name'    => (string) $o['name'],
				'url'     => $d['site'],
				'logo'    => $d['logo'],
				'level'   => $d['level'],
				'focus'   => $d['focus'],
				'loc'     => $d['loc'],
				'summary' => $d['summary'],
			];
		} else {
			$emp[] = [
				'name'    => (string) $o['name'],
				'url'     => $d['site'],
				'logo'    => $d['logo'],
				'level'   => $d['level'],
				'loc'     => $d['loc'],
				'majors'  => $d['majors'],
				'engaged' => $ways[ (int) $o['id'] ] ?? [],
			];
		}
	}
	usort( $emp, 'cic_org_compare' );
	usort( $com, 'cic_org_compare' );
	usort( $strip, 'strnatcasecmp' );
	return [
		'employers' => $emp,
		'community' => $com,
		'strip'     => $strip,
	];
}

/* ---------- Members editing, and asking to be listed or removed ---------- */

/**
 * The organization this person may edit (R1): theirs, and only while their account is approved. Anyone else gets 0.
 */
function cic_org_can_edit( int $uid ): int {
	$oid = $uid ? cic_user_org( $uid ) : 0;
	return $oid && 'approved' === cic_user_status( get_userdata( $uid ) ) ? $oid : 0;
}

/** The published Industries a Member may choose from: [ [ id, name ] ]. */
function cic_org_industry_choices(): array {
	return array_map(
		fn( $p ) => [ (int) $p->ID, $p->post_title ],
		get_posts(
			[
				'post_type'   => 'ci_industry',
				'post_status' => 'publish',
				'numberposts' => -1,
				'orderby'     => 'title',
				'order'       => 'ASC',
			]
		)
	);
}

/** The Majors a Member may choose from: [ [ key, label ] ]. */
function cic_org_major_choices(): array {
	$out = [];
	foreach ( CIC_MAJORS as $k => $label ) {
		$out[] = [ (string) $k, (string) $label ];
	}
	return $out;
}

/** Organizations with a request to be listed waiting: [ org id => [ 'by' => user id, 'at' => time ] ], oldest first. */
function cic_org_list_requests(): array {
	$ids = get_posts(
		[
			'post_type'   => 'ci_org',
			'post_status' => 'any',
			'numberposts' => 200,
			'fields'      => 'ids',
			'meta_key'    => 'cic_org_list_req', // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'     => 'ID',
			'order'       => 'ASC',
		]
	);
	$out = [];
	foreach ( $ids as $oid ) {
		$r = get_post_meta( $oid, 'cic_org_list_req', true );
		if ( is_array( $r ) && $r && ! (int) get_post_meta( $oid, 'cic_org_listed', true ) ) {
			$out[ (int) $oid ] = [
				'by' => (int) ( $r['by'] ?? 0 ),
				'at' => (int) ( $r['at'] ?? 0 ),
			];
		}
	}
	uasort( $out, fn( $a, $b ) => $a['at'] <=> $b['at'] );
	return $out;
}

/** Remove the waiting requests a user made (they were erased, or their account was deleted), whatever the organization's state. */
function cic_org_list_req_drop( int $uid ): void {
	global $wpdb;
	if ( ! $uid ) {
		return;
	}
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s", 'cic_org_list_req' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	foreach ( (array) $rows as $r ) {
		$req = maybe_unserialize( $r->meta_value );
		if ( is_array( $req ) && (int) ( $req['by'] ?? 0 ) === $uid ) {
			delete_post_meta( (int) $r->post_id, 'cic_org_list_req' );
		}
	}
}

/** The public page an organization is Listed on. */
function cic_org_page_url( int $oid ): string {
	$o = cic_org_get( $oid );
	return home_url( $o && 'community' === $o['type'] ? '/community/' : '/employers/' );
}

cic_email_def(
	'org_listing_request',
	[
		'group'   => 'Partners',
		'label'   => 'A Member asked for their organization to be listed (to you)',
		'to'      => 'Industry Relations (Notifications › New accounts)',
		'subject' => '{org} asked to be listed',
		'body'    => "# {org} asked to be listed\n\n{name} asked for **{org}** to be Listed on the public page.\n\n[Review it]({review_url})",
		'vars'    => [
			'org'        => 'The organization’s name',
			'name'       => 'The Member who asked',
			'review_url' => 'The Accounts review queue',
		],
		'sample'  => [
			'org'        => 'Acme Labs',
			'name'       => 'Sam Rivera',
			'review_url' => admin_url( 'admin.php?page=cic-accounts' ),
		],
	]
);
cic_email_def(
	'org_listing_approved',
	[
		'group'   => 'Partners',
		'label'   => 'Organization listed',
		'to'      => 'The Member who asked',
		'subject' => '{org} is now listed',
		'body'    => "# {org} is listed, {first}.\n\nYour organization is now Listed on the public page.\n\n{note}\n\n[See the page]({org_url})",
		'vars'    => [
			'org'     => 'The organization’s name',
			'first'   => 'Their first name',
			'note'    => 'Your note, if you wrote one when approving',
			'org_url' => 'The public page the organization is on',
		],
		'sample'  => [
			'org'     => 'Acme Labs',
			'first'   => 'Sam',
			'note'    => 'Welcome aboard!',
			'org_url' => home_url( '/employers/' ),
		],
	]
);
cic_email_def(
	'org_listing_declined',
	[
		'group'   => 'Partners',
		'label'   => 'Request to be listed declined',
		'to'      => 'The Member who asked',
		'subject' => 'About listing {org}',
		'body'    => "# About listing {org}\n\nWe weren’t able to list {org} on the public page this time, {first}. Nothing else about your organization changed.\n\n{note}\n\n[Go to your account]({account_url})",
		'vars'    => [
			'org'         => 'The organization’s name',
			'first'       => 'Their first name',
			'note'        => 'Your note, if you wrote one when declining',
			'account_url' => 'Their account page',
		],
		'sample'  => [
			'org'         => 'Acme Labs',
			'first'       => 'Sam',
			'note'        => 'Please add a summary first.',
			'account_url' => home_url( '/account/' ),
		],
	]
);
cic_email_def(
	'org_unlisted',
	[
		'group'   => 'Partners',
		'label'   => 'A Member removed their organization from the page (to you)',
		'to'      => 'Industry Relations (Notifications › New accounts)',
		'subject' => '{org} was removed from the public page',
		'body'    => "# {org} is no longer listed\n\n{name} asked for **{org}** to come off the public page. It's already unlisted; nothing is waiting for you.\n\n[See the organization]({review_url})",
		'vars'    => [
			'org'        => 'The organization’s name',
			'name'       => 'The Member who asked',
			'review_url' => 'The organization’s edit screen',
		],
		'sample'  => [
			'org'        => 'Acme Labs',
			'name'       => 'Sam Rivera',
			'review_url' => admin_url( 'edit.php?post_type=ci_org' ),
		],
	]
);

/** A Member asks for the organization to be Listed. Returns true, or a WP_Error (409 when Listed or already waiting). */
function cic_org_list_ask( int $oid, int $uid ) {
	$lock = 'org_list_' . $oid;
	if ( ! cic_lock( $lock, 5 ) ) {
		return new WP_Error( 'cic_org_busy', 'Lots of requests right now. Please try again in a moment.', [ 'status' => 503 ] );
	}
	try {
		$res = cic_org_list_ask_locked( $oid, $uid );
	} finally {
		cic_unlock( $lock );
	}
	if ( true === $res ) {
		$u = get_userdata( $uid );
		cic_log( 'org_list_asked', $oid, cic_ptitle( $oid ), $uid );
		cic_email(
			'org_listing_request',
			cic_notify_to( 'accounts' ),
			[
				'org'        => cic_ptitle( $oid ),
				'name'       => $u ? $u->display_name : '',
				'review_url' => admin_url( 'admin.php?page=cic-accounts' ),
			]
		);
	}
	return $res;
}
/** The check and the write of cic_org_list_ask(), under its lock. */
function cic_org_list_ask_locked( int $oid, int $uid ) {
	if ( (int) get_post_meta( $oid, 'cic_org_listed', true ) ) {
		return new WP_Error( 'cic_org_listed', 'Your organization is already listed.', [ 'status' => 409 ] );
	}
	if ( is_array( get_post_meta( $oid, 'cic_org_list_req', true ) ) ) {
		return new WP_Error( 'cic_org_waiting', 'You’ve already asked. Industry Relations will get back to you.', [ 'status' => 409 ] );
	}
	update_post_meta(
		$oid,
		'cic_org_list_req',
		[
			'by' => $uid,
			'at' => time(),
		]
	);
	return true;
}

/** A Member takes the organization off the page: unlisted at once, any waiting request removed, staff told. */
function cic_org_unlist( int $oid, int $uid ) {
	$lock = 'org_list_' . $oid;
	if ( ! cic_lock( $lock, 5 ) ) {
		return new WP_Error( 'cic_org_busy', 'Lots of requests right now. Please try again in a moment.', [ 'status' => 503 ] );
	}
	try {
		if ( ! (int) get_post_meta( $oid, 'cic_org_listed', true ) ) {
			return new WP_Error( 'cic_org_not_listed', 'Your organization isn’t listed.', [ 'status' => 409 ] );
		}
		delete_post_meta( $oid, 'cic_org_listed' );
		delete_post_meta( $oid, 'cic_org_list_req' );
	} finally {
		cic_unlock( $lock );
	}
	cic_bust_site_data();
	$u = get_userdata( $uid );
	cic_log( 'org_unlisted', $oid, cic_ptitle( $oid ), $uid );
	cic_email(
		'org_unlisted',
		cic_notify_to( 'accounts' ),
		[
			'org'        => cic_ptitle( $oid ),
			'name'       => $u ? $u->display_name : '',
			'review_url' => get_edit_post_link( $oid, 'raw' ),
		]
	);
	return true;
}

/** Staff decide a waiting request to be listed. Approving lists the organization now. The requester is emailed. */
function cic_org_list_decide( int $oid, bool $approve, string $note = '' ) {
	$lock = 'org_list_' . $oid;
	if ( ! cic_lock( $lock, 5 ) ) {
		return new WP_Error( 'cic_org_busy', 'Lots of requests right now. Please try again in a moment.', [ 'status' => 503 ] );
	}
	try {
		$req = 'ci_org' === get_post_type( $oid ) ? get_post_meta( $oid, 'cic_org_list_req', true ) : null;
		if ( ! is_array( $req ) || ! $req ) {
			return new WP_Error( 'cic_acct', 'There’s no request waiting.' );
		}
		delete_post_meta( $oid, 'cic_org_list_req' );
		if ( $approve && ! (int) get_post_meta( $oid, 'cic_org_listed', true ) ) {
			update_post_meta( $oid, 'cic_org_listed', time() );
		}
	} finally {
		cic_unlock( $lock );
	}
	cic_bust_site_data();
	$org = cic_ptitle( $oid );
	cic_log( $approve ? 'org_list_approved' : 'org_list_declined', $oid, $org . ( $note ? '. Note: ' . $note : '' ) );
	$u = get_userdata( (int) ( $req['by'] ?? 0 ) );
	if ( $u ) {
		cic_email(
			$approve ? 'org_listing_approved' : 'org_listing_declined',
			$u->user_email,
			[
				'org'         => $org,
				'first'       => $u->first_name ?: $u->display_name,
				'note'        => cic_email_note( $note ),
				'org_url'     => cic_org_page_url( $oid ),
				'account_url' => cic_account_url(),
			]
		);
	}
	return true;
}

/** Remove a logo a Member (or staff) set: the file goes too if it's ours and no other organization uses it. */
function cic_org_logo_remove( int $oid ): void {
	$old = (int) get_post_meta( $oid, '_thumbnail_id', true );
	delete_post_meta( $oid, '_thumbnail_id' );
	if ( $old && get_post_meta( $old, 'cic_expo_logo', true ) && ! cic_expo_logo_in_use( $old, $oid ) ) {
		wp_delete_attachment( $old, true );
	}
	cic_bust_site_data();
}

add_action(
	'rest_api_init',
	function () {
		$can = function () {
			if ( ! is_user_logged_in() ) {
				return new WP_Error( 'rest_forbidden', 'Sign in first.', [ 'status' => 401 ] );
			}
			return cic_org_can_edit( get_current_user_id() )
				? true
				: new WP_Error( 'cic_org_forbidden', 'Only an approved Member of an organization can change it.', [ 'status' => 403 ] );
		};
		register_rest_route(
			'ci/v1',
			'/me/org',
			[
				'methods'             => 'POST',
				'permission_callback' => $can,
				'callback'            => function ( WP_REST_Request $q ) {
					$uid  = get_current_user_id();
					$oid  = cic_org_can_edit( $uid );
					$org  = cic_org_get( $oid );
					$inds = array_column( cic_org_industry_choices(), 0 );
					// only the Member's own fields are read: level, Listed, In the Strip, ticks, type and domains are ignored (R2)
					[ $clean, $errors ] = cic_org_clean_details( (array) $q->get_params(), (string) ( $org['type'] ?? 'employer' ), $inds, array_keys( CIC_MAJORS ) );
					if ( $errors ) {
						return cic_bad( 'Check the highlighted fields.', $errors );
					}
					cic_org_save_details( $oid, $clean );
					cic_log( 'org_details_saved', $oid, cic_ptitle( $oid ), $uid );
					return cic_ok( $uid );
				},
			]
		);
		register_rest_route(
			'ci/v1',
			'/me/org/logo',
			[
				'methods'             => 'POST',
				'permission_callback' => $can,
				'callback'            => function ( WP_REST_Request $q ) {
					$uid = get_current_user_id();
					$oid = cic_org_can_edit( $uid );
					if ( $q->get_param( 'remove' ) ) {
						cic_org_logo_remove( $oid );
						return cic_ok( $uid );
					}
					if ( ! cic_rate_ok( 'orglogo' . $uid, 20, HOUR_IN_SECONDS ) ) {
						return new WP_Error( 'cic_rate', 'Too many uploads. Try again later.', [ 'status' => 429 ] );
					}
					$files = $q->get_file_params();
					$res   = cic_org_logo_store( $oid, is_array( $files['logo'] ?? null ) ? $files['logo'] : [] );
					if ( is_wp_error( $res ) ) {
						return $res;
					}
					cic_bust_site_data();
					return cic_ok( $uid );
				},
			]
		);
		register_rest_route(
			'ci/v1',
			'/me/org/listing',
			[
				'methods'             => 'POST',
				'permission_callback' => $can,
				'callback'            => function ( WP_REST_Request $q ) {
					$uid = get_current_user_id();
					$oid = cic_org_can_edit( $uid );
					$ask = sanitize_key( (string) $q->get_param( 'ask' ) );
					if ( 'list' !== $ask && 'remove' !== $ask ) {
						return cic_bad( 'Choose what to ask for.' );
					}
					$res = 'list' === $ask ? cic_org_list_ask( $oid, $uid ) : cic_org_unlist( $oid, $uid );
					return is_wp_error( $res ) ? $res : cic_ok( $uid );
				},
			]
		);
	}
);

/* ---------- Moving the old Employers, Community Partners and Alumni lists onto organizations, once ---------- */

/**
 * What moving one old Employers or Community entry onto an organization does (R9): the entry fills each detail the
 * organization doesn't have yet and never overwrites one; Partnership level, Listed (a published entry is Listed at
 * the move time) and In the Strip always come from the entry; "Sponsored studio" adds the studio tick; the entry's
 * image becomes the logo only when the organization has none.
 *
 * @param array $entry kind, published, site, loc, summary, focus, level, strip, engaged, industries, majors, thumb.
 * @param array $org   The organization now: site, loc, summary, focus, industries, majors, ticks, thumb.
 * @return array fill (details to set), level, listed (time, or 0), strip, ticks, thumb (an attachment id, or 0 to keep).
 */
function cic_org_move_plan( array $entry, array $org, int $now ): array {
	$kind  = 'community' === ( $entry['kind'] ?? '' ) ? 'community' : 'employer';
	$empty = fn( $v ) => in_array( $v, [ '', [], null ], true );
	$fill  = [];
	foreach ( 'community' === $kind ? [ 'site', 'loc', 'summary', 'focus' ] : [ 'site', 'loc', 'summary', 'industries', 'majors' ] as $k ) {
		if ( $empty( $org[ $k ] ?? '' ) && ! $empty( $entry[ $k ] ?? '' ) ) {
			$fill[ $k ] = $entry[ $k ];
		}
	}
	$studio = in_array( 'Sponsored studio', (array) ( $entry['engaged'] ?? [] ), true ) ? [ 'studio' ] : [];
	return [
		'fill'   => $fill,
		'level'  => in_array( (string) ( $entry['level'] ?? '' ), CIC_ORG_LEVELS, true ) ? (string) $entry['level'] : '',
		'listed' => empty( $entry['published'] ) ? 0 : $now,
		'strip'  => ! empty( $entry['strip'] ),
		'ticks'  => array_values( array_intersect( array_keys( CIC_ORG_TICKS ), array_merge( (array) ( $org['ticks'] ?? [] ), $studio ) ) ),
		'thumb'  => (int) ( $org['thumb'] ?? 0 ) ? 0 : (int) ( $entry['thumb'] ?? 0 ),
	];
}

/** The old posts of these types, drafts included. Their post types aren't registered any more; the rows are still there. */
function cic_org_legacy_posts( array $types, int $limit = -1 ): array {
	return get_posts(
		[
			'post_type'     => $types,
			'post_status'   => [ 'publish', 'draft', 'pending', 'private' ],
			'numberposts'   => $limit,
			'orderby'       => 'title',
			'order'         => 'ASC',
			'no_found_rows' => true,
		]
	);
}

/** Whether any old Employers, Community Partners or Alumni entry is left. */
function cic_org_legacy_left(): bool {
	return (bool) cic_org_legacy_posts( [ 'ci_employer', 'ci_community', 'ci_alumni' ], 1 );
}

/** The old Employers and Community entries, as cic_org_match() and cic_org_move_plan() read them. */
function cic_org_legacy_entries(): array {
	$out = [];
	foreach ( [
		'ci_employer'  => 'employer',
		'ci_community' => 'community',
	] as $pt => $kind ) {
		foreach ( cic_org_legacy_posts( [ $pt ] ) as $p ) {
			$m     = fn( string $k ) => get_post_meta( $p->ID, 'ci_' . $k, true );
			$out[] = [
				'id'         => (int) $p->ID,
				'kind'       => $kind,
				'name'       => (string) $p->post_title,
				'status'     => (string) $p->post_status,
				'published'  => 'publish' === $p->post_status,
				'url'        => (string) $m( 'website' ),
				'site'       => (string) $m( 'website' ),
				'loc'        => (string) $m( 'location' ),
				'summary'    => (string) $m( 'summary' ),
				'focus'      => (string) $m( 'focus' ),
				'level'      => (string) $m( 'level' ),
				'strip'      => 'employer' === $kind && 1 === (int) $m( 'marquee' ),
				'engaged'    => array_map( 'strval', (array) ( $m( 'engaged' ) ?: [] ) ),
				'industries' => array_map( 'intval', (array) ( $m( 'industries' ) ?: [] ) ),
				'majors'     => 'employer' === $kind ? cic_majors_of( $p->ID ) : [],
				'thumb'      => (int) get_post_meta( $p->ID, '_thumbnail_id', true ),
			];
		}
	}
	return $out;
}

/** Every organization, with the old entry an Expo linked it to (for cic_org_match()). */
function cic_org_move_orgs(): array {
	return array_map(
		fn( $o ) => $o + [ 'linked' => (int) get_post_meta( $o['id'], 'cic_org_employer', true ) ],
		array_values( array_filter( cic_orgs_all() ) )
	);
}

/** Delete one old entry for good: its Major links (WordPress no longer knows its taxonomies) and the post. Its images stay. */
function cic_org_legacy_delete( int $id ): void {
	wp_delete_object_term_relationships( $id, 'ci_major' );
	wp_delete_post( $id, true );
}

/** Apply one entry to its organization (R9). */
function cic_org_move_apply( array $entry, int $oid, int $now, array $industry_ids ): void {
	$org          = cic_org_details( $oid );
	$org['thumb'] = (int) get_post_meta( $oid, '_thumbnail_id', true );
	$plan         = cic_org_move_plan( $entry, $org, $now );
	[ $clean ]    = cic_org_clean_details( $plan['fill'], (string) ( cic_org_get( $oid )['type'] ?? 'employer' ), $industry_ids, array_keys( CIC_MAJORS ) );
	cic_org_save_details( $oid, array_filter( $clean, fn( $v ) => ! in_array( $v, [ '', [] ], true ) ) ); // an entry never clears a detail
	$set = function ( string $key, $value ) use ( $oid ) {
		if ( $value ) {
			update_post_meta( $oid, $key, $value );
		} else {
			delete_post_meta( $oid, $key );
		}
	};
	$set( 'cic_org_level', $plan['level'] );
	$set( 'cic_org_listed', $plan['listed'] );
	$set( 'cic_org_strip', $plan['strip'] ? 1 : 0 );
	$set( 'cic_org_ticks', $plan['ticks'] );
	if ( $plan['listed'] ) {
		delete_post_meta( $oid, 'cic_org_list_req' ); // Listed now: a waiting request to be listed is answered
	}
	if ( $plan['thumb'] && wp_attachment_is_image( $plan['thumb'] ) ) {
		update_post_meta( $oid, '_thumbnail_id', $plan['thumb'] );
		if ( (int) get_post_field( 'post_parent', $plan['thumb'] ) === (int) $entry['id'] ) {
			wp_update_post(
				[
					'ID'          => $plan['thumb'],
					'post_parent' => $oid, // the organization's now: removing the plugin removes it with the organization
				]
			);
		}
	}
}

/**
 * Move every old Employers and Community entry onto the organization chosen for it ($to: entry id => organization
 * id or 'new'; an entry with no choice takes cic_org_match()'s), delete the entries and the Alumni entries, drop the
 * old Expo links, and record the move. Runs once: under a lock, and only while cic_orgs_moved is unset; the option is
 * written only after everything is moved. Each entry is deleted as soon as it's moved, so a move that stops halfway
 * can be run again for the rest without making anything twice.
 *
 * @return array [ ok, message ].
 */
function cic_org_move_run( array $to, bool $alumni_ok ): array {
	global $wpdb;
	if ( ! cic_lock( 'orgs_move', 30 ) ) {
		return [ false, 'Another move is running. Try again in a minute.' ];
	}
	try {
		// read from the database, not the option cache: another request may have just finished the move
		if ( null !== $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", 'cic_orgs_moved' ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return [ false, 'The old lists were already moved. Nothing was done.' ];
		}
		$entries = cic_org_legacy_entries();
		$alumni  = wp_list_pluck( cic_org_legacy_posts( [ 'ci_alumni' ] ), 'ID' );
		if ( $alumni && ! $alumni_ok ) {
			return [ false, 'Tick “I’ve downloaded the alumni list” first: moving deletes the alumni entries.' ];
		}
		$orgs  = cic_org_move_orgs();
		$by_id = array_column( $orgs, null, 'id' );
		$plan  = [];
		foreach ( $entries as $e ) { // every choice is checked before anything changes
			$pick = isset( $to[ $e['id'] ] ) ? (string) $to[ $e['id'] ] : ( cic_org_match( $e, $orgs ) ?: 'new' );
			if ( 'new' !== $pick ) {
				$pick = absint( $pick );
				if ( ( $by_id[ $pick ]['type'] ?? '' ) !== $e['kind'] ) {
					return [ false, 'Choose an organization of the same type for ' . $e['name'] . ', or Create new. Nothing was moved.' ];
				}
			}
			$plan[] = [ $e, $pick ];
		}
		$now  = time();
		$inds = array_column( cic_org_industry_choices(), 0 );
		foreach ( $plan as [ $e, $pick ] ) {
			$oid = 'new' === $pick ? cic_org_create( $e['name'], $e['kind'] ) : $pick;
			if ( is_wp_error( $oid ) || ! $oid ) {
				return [ false, 'Couldn’t create ' . $e['name'] . '. The entries before it were moved; press Move again to finish.' ];
			}
			cic_org_move_apply( $e, (int) $oid, $now, $inds );
			cic_org_legacy_delete( $e['id'] );
		}
		foreach ( $alumni as $id ) {
			cic_org_legacy_delete( (int) $id );
		}
		delete_post_meta_by_key( 'cic_org_employer' ); // the old Expo links point at entries that are gone
		update_option( 'cic_orgs_moved', $now, false );
		cic_bust_site_data();
		$n   = count( $plan );
		$a   = count( $alumni );
		$msg = sprintf( 'Moved %d %s; removed %d alumni %s.', $n, 1 === $n ? 'organization' : 'organizations', $a, 1 === $a ? 'entry' : 'entries' );
		cic_log( 'orgs_moved', 0, $msg );
		return [ true, $msg ];
	} finally {
		cic_unlock( 'orgs_move' );
	}
}

/** The download link for the old Alumni entries. */
function cic_org_alumni_csv_url(): string {
	return add_query_arg(
		[
			'cic_orgs_alumni_csv' => 1,
			'_wpnonce'            => wp_create_nonce( 'cic_orgs_alumni_csv' ),
		],
		admin_url( 'admin.php?page=cic-accounts&tab=orgs&move=1' )
	);
}

/** Organizations › Move the old lists: each entry with the organization it goes to, the alumni list, and Move. */
function cic_org_move_page(): void {
	echo '<p><a href="' . esc_url( cic_acct_url( [ 'tab' => 'orgs' ] ) ) . '">← Organizations</a></p><h2>Move the old partner lists</h2>';
	$moved = (int) get_option( 'cic_orgs_moved' );
	if ( $moved ) {
		echo '<p>The old Employers, Community Partners and Alumni lists were moved on ' . esc_html( cic_fmt_time( $moved ) ) . '. Logos and details are managed here in Organizations.</p>';
		return;
	}
	$entries = cic_org_legacy_entries();
	$alumni  = cic_org_legacy_posts( [ 'ci_alumni' ] );
	if ( ! $entries && ! $alumni ) {
		echo '<p>The old Employers, Community Partners and Alumni lists are empty. There’s nothing to move.</p>';
		return;
	}
	$orgs = cic_org_move_orgs();
	echo '<p style="max-width:820px">The public pages now show Partner Organizations. Choose the organization each entry from the old Employers, Community Partners and Alumni lists belongs to, then Move. An entry fills only the details its organization doesn’t have yet; its Partnership level, Listed (published entries) and In the Strip are set from the entry, and its image becomes the logo if there’s none. The old entries are then deleted. This happens once.</p>';
	echo '<form method="post" id="cic-move-form">';
	wp_nonce_field( 'cic_acct_do' );
	echo '<input type="hidden" name="cic_acct_do" value="orgs_move">';
	if ( $entries ) {
		echo '<table class="widefat striped" id="cic-move-orgs" style="max-width:1100px"><thead><tr><th>Entry</th><th>List</th><th>Status</th><th>Website</th><th>Moves to</th></tr></thead><tbody>';
		foreach ( $entries as $e ) {
			$match = cic_org_match( $e, $orgs );
			$sel   = '<select name="to[' . (int) $e['id'] . ']" aria-label="' . esc_attr( 'Organization for ' . $e['name'] ) . '"><option value="new">Create new</option>';
			foreach ( $orgs as $o ) {
				if ( $o['type'] === $e['kind'] ) {
					$sel .= '<option value="' . (int) $o['id'] . '"' . selected( $match, (int) $o['id'], false ) . '>' . esc_html( $o['name'] ) . '</option>';
				}
			}
			$sel .= '</select>';
			echo '<tr><td><strong>' . esc_html( $e['name'] ) . '</strong></td><td>' . ( 'community' === $e['kind'] ? 'Community Partners' : 'Employers' ) . '</td><td>' . ( $e['published'] ? 'Published' : 'Draft' ) . '</td><td>' . esc_html( $e['site'] ) . '</td><td>' . $sel . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $sel is built from escaped parts
		}
		echo '</tbody></table>';
	}
	if ( $alumni ) {
		$n = count( $alumni );
		echo '<h3>Alumni</h3><p>' . (int) $n . ' alumni ' . ( 1 === $n ? 'entry' : 'entries' ) . '. Alumni now show from their own Public Alumni Profiles, so moving deletes these. Keep a copy first: <a href="' . esc_url( cic_org_alumni_csv_url() ) . '">Download the alumni list (CSV)</a></p>';
		echo '<p><label><input type="checkbox" name="alumni_ok" value="1" required> I’ve downloaded the alumni list</label></p>';
	}
	echo '<p><button class="button button-primary">Move</button></p></form>';
}

/* The old Alumni entries as a CSV, for staff to keep before the move deletes them. */
add_action(
	'admin_init',
	function () {
		if ( empty( $_GET['cic_orgs_alumni_csv'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked below
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.', 'Careers &amp; Industry', [ 'response' => 403 ] );
		}
		check_admin_referer( 'cic_orgs_alumni_csv' );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="alumni-list-' . wp_date( 'Y-m-d' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, [ 'Name', 'Program', 'Class year', 'Title', 'Company', 'Ways involved', 'Status' ] );
		foreach ( cic_org_legacy_posts( [ 'ci_alumni' ] ) as $p ) {
			$m = fn( string $k ) => get_post_meta( $p->ID, 'ci_' . $k, true );
			fputcsv(
				$out,
				array_map(
					'cic_csv_safe',
					[
						$p->post_title,
						implode( ', ', array_map( fn( $k ) => CIC_MAJORS[ $k ], cic_majors_of( $p->ID ) ) ),
						(string) $m( 'grad_year' ),
						(string) $m( 'job_title' ),
						(string) $m( 'company' ),
						implode( ', ', array_map( 'strval', (array) ( $m( 'ways' ) ?: [] ) ) ),
						'publish' === $p->post_status ? 'Published' : 'Draft',
					]
				)
			);
		}
		fclose( $out );
		exit;
	}
);

/* Deleting or trashing an organization takes it off the public pages. */
foreach ( [ 'before_delete_post', 'wp_trash_post' ] as $cic_hook ) {
	add_action(
		$cic_hook,
		function ( $post_id ) {
			if ( 'ci_org' === get_post_type( $post_id ) ) {
				cic_bust_site_data();
			}
		}
	);
}
