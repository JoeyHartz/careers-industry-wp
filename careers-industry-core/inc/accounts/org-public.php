<?php
/**
 * Organizations, public side: the details a Member keeps on the organization (website, location, summary,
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
 * majors for employers. A website without a scheme gets https://; a website that still isn't one (javascript:, junk, a
 * host with no dot, over 200 characters) is an error and is left out of the clean values, so saving them keeps the
 * stored website.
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
		if ( preg_match( '#^(?:www\.)?[a-z0-9-]+(?:\.[a-z0-9-]+)+(?:[:/?\#]|$)#i', $site ) ) { // "acme.com": a host with no scheme, as the Expo form takes it
			$site = 'https://' . $site;
		}
		$url = '' === $site ? '' : esc_url_raw( $site );
		if ( '' !== $site && ( ! preg_match( '#^https?://[^\s/]+#i', $url ) || ! preg_match( '/^[a-z0-9\x80-\xff-]+(?:\.[a-z0-9\x80-\xff-]+)+$/i', (string) wp_parse_url( $url, PHP_URL_HOST ) ) || strlen( $url ) > 200 ) ) { // a host with a dot: WordPress makes "not a site" http://not%20a%20site
			$errors['site'] = 'Enter a web address such as https://example.com';
		} else {
			$clean['site'] = $url; // left out on an error, so a saved website is kept
		}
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
 * Which Organization an old Employers or Community entry belongs to: the one the entry was linked to from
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

/** An Organization's logo at the medium size, or ''. */
function cic_org_logo( int $org_id ): string {
	$att = $org_id ? (int) get_post_meta( $org_id, '_thumbnail_id', true ) : 0;
	return $att ? (string) wp_get_attachment_image_url( $att, 'medium' ) : '';
}

/**
 * Keep an uploaded logo (a $_FILES entry) as the Organization's thumbnail: PNG, JPEG or WebP, at most 2 MB, a
 * real image of at most 4000 pixels a side. The old logo is deleted if nothing else uses it.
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
	$size  = empty( $type['ext'] ) || empty( $type['type'] ) ? false : @getimagesize( $file['tmp_name'] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	if ( ! $size ) {
		return new WP_Error( 'cic_expo_logo_type', 'The logo must be a PNG, JPEG or WebP image.', [ 'status' => 400 ] );
	}
	if ( (int) $size[0] > 4000 || (int) $size[1] > 4000 ) { // its sizes are made in this request: a huge image could run it out of memory
		return new WP_Error( 'cic_expo_logo_px', 'The logo must be at most 4000 pixels wide and 4000 pixels high.', [ 'status' => 400 ] );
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
	cic_bust_site_data(); // the logo is on the public Employers and Community cards, from any upload route
	if ( function_exists( 'cic_expo_front_bust' ) ) {
		cic_expo_front_bust(); // and on the Expo's Exhibitors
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
		if ( cic_org_is_prospect( (int) $o['id'] ) ) { // a Prospect is never public, whatever Listed and In the Strip say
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

/** The waiting requests to be listed a user made, whatever the organization's state: [ org id => time asked ]. */
function cic_org_list_reqs_by( int $uid ): array {
	global $wpdb;
	$out = [];
	if ( ! $uid ) {
		return $out;
	}
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s", 'cic_org_list_req' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	foreach ( (array) $rows as $r ) {
		$req = maybe_unserialize( $r->meta_value );
		if ( is_array( $req ) && (int) ( $req['by'] ?? 0 ) === $uid ) {
			$out[ (int) $r->post_id ] = (int) ( $req['at'] ?? 0 );
		}
	}
	return $out;
}

/**
 * Remove the waiting requests a user made: everywhere (they were erased, or their account was deleted), or for one
 * organization ($oid: they left it, so nobody should be emailed about it on their behalf).
 */
function cic_org_list_req_drop( int $uid, int $oid = 0 ): void {
	foreach ( array_keys( cic_org_list_reqs_by( $uid ) ) as $id ) {
		if ( ! $oid || $id === $oid ) {
			delete_post_meta( $id, 'cic_org_list_req' );
		}
	}
}

/** Why approving a request to be listed must wait, or '' when it needn't: only a published organization shows. */
function cic_org_list_blocked( int $oid ): string {
	return 'publish' === get_post_status( $oid ) ? '' : cic_ptitle( $oid ) . ' isn’t published, so it can’t show on the public page. Publish it, then approve the request.';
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
			'review_url' => 'Accounts › Needs review',
		],
		'sample'  => [
			'org'        => 'Acme Labs',
			'name'       => 'Sam Rivera',
			'review_url' => admin_url( 'admin.php?page=cic-accounts&tab=pending' ),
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
				'review_url' => admin_url( 'admin.php?page=cic-accounts&tab=pending' ),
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

/**
 * Staff decide a waiting request to be listed. Approving lists the organization now, and is refused while it isn't
 * published. The requester is emailed.
 */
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
		if ( $approve && cic_org_list_blocked( $oid ) ) { // a draft or private organization never shows: "now Listed" would be untrue
			return new WP_Error( 'cic_acct', cic_org_list_blocked( $oid ) . ' The request is still waiting.' );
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

/**
 * Turn an organization's Listed on or off, as staff do on its edit screen or in Bulk actions. Turning it on answers a
 * waiting request to be listed: the request is approved and the Member is emailed (cic_org_list_decide()), and that is
 * refused while the organization isn't published. True when it changed, false when it was so already, or a WP_Error:
 * cic_org_list_blocked (not published, the request still waits) or the one cic_org_list_decide() returned.
 */
function cic_org_set_listed( int $oid, bool $on ) {
	$was = (bool) (int) get_post_meta( $oid, 'cic_org_listed', true );
	if ( ! $on ) {
		delete_post_meta( $oid, 'cic_org_listed' );
		if ( $was ) {
			cic_bust_site_data();
		}
		return $was;
	}
	$waiting = ! $was && ! empty( cic_org_list_requests()[ $oid ] );
	if ( $waiting && cic_org_list_blocked( $oid ) ) { // not published: approving would tell the Member "listed" untruly
		return new WP_Error( 'cic_org_list_blocked', cic_org_list_blocked( $oid ) );
	}
	if ( $waiting ) {
		return cic_org_list_decide( $oid, true ); // Listed answers a waiting request: it's approved, and the Member is told
	}
	delete_post_meta( $oid, 'cic_org_list_req' );
	if ( $was ) {
		return false;
	}
	update_post_meta( $oid, 'cic_org_listed', time() );
	cic_bust_site_data();
	return true;
}

/** Put an organization In the Strip or take it out. True when that changed it. */
function cic_org_set_strip( int $oid, bool $on ): bool {
	$was = (bool) get_post_meta( $oid, 'cic_org_strip', true );
	if ( $on ) {
		update_post_meta( $oid, 'cic_org_strip', 1 );
	} else {
		delete_post_meta( $oid, 'cic_org_strip' );
	}
	if ( $was === $on ) {
		return false;
	}
	cic_bust_site_data();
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
					if ( ! cic_rate_ok( 'orglogo', 20, HOUR_IN_SECONDS, $uid ) ) {
						return new WP_Error( 'cic_rate', 'Too many uploads. Try again later.', [ 'status' => 429 ] );
					}
					$files = $q->get_file_params();
					$res   = cic_org_logo_store( $oid, is_array( $files['logo'] ?? null ) ? $files['logo'] : [] );
					return is_wp_error( $res ) ? $res : cic_ok( $uid );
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
