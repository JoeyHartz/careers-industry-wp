<?php
/**
 * Content collections: Student Portfolios, Employers, Community Partners, Alumni, Roles, Industries
 * (+ private Advising Requests, see advising.php). Each has a simple edit form (no block editor).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CIC_MAJORS = [
	'id' => 'Industrial Design',
	'gd' => 'Graphic Design',
];

/** Field schema per collection. Types: text, url, number, textarea, select, checks, relation, bool. */
function cic_fields() {
	$majors_note = 'Set the Major box on the right.';
	return [
		'ci_portfolio' => [
			'grad_year' => [
				'label' => 'Graduation year',
				'type'  => 'number',
			],
			'url'       => [
				'label' => 'Portfolio link',
				'type'  => 'url',
				'help'  => 'Website or PDF link. Opens in a new tab.',
			],
			'format'    => [
				'label'   => 'Format',
				'type'    => 'select',
				'options' => [ 'Website', 'PDF', 'Website · PDF' ],
			],
			'length'    => [
				'label' => 'Length',
				'type'  => 'text',
				'help'  => 'For PDFs, e.g. "28 pages". Leave empty for websites.',
			],
			'focus'     => [
				'label' => 'Featured work',
				'type'  => 'text',
				'help'  => 'A few words, e.g. "Product design, sketching".',
			],
			'_note'     => [
				'label' => 'Cover image',
				'type'  => 'note',
				'help'  => 'Use Featured image for the cover. ' . $majors_note . ' Publish only once the student has agreed by email.',
			],
		],
		'ci_employer'  => [
			'website'    => [
				'label' => 'Website',
				'type'  => 'url',
			],
			'location'   => [
				'label' => 'Location',
				'type'  => 'text',
			],
			'level'      => [
				'label'   => 'Partnership level',
				'type'    => 'select',
				'options' => [ '', 'Supporter', 'Studio Partner', 'Program Partner' ],
			],
			'engaged'    => [
				'label'   => 'Ways engaged',
				'type'    => 'checks',
				'options' => [ 'Hiring', 'Sponsored studio', 'Career fair', 'Illinois Design Expo', 'Portfolio reviews' ],
			],
			'industries' => [
				'label'     => 'Industries',
				'type'      => 'relation',
				'post_type' => 'ci_industry',
			],
			'marquee'    => [
				'label'   => 'Show in the "Students and alumni have joined" strip',
				'type'    => 'bool',
				'default' => 1,
			],
			'_note'      => [
				'label' => 'Logo',
				'type'  => 'note',
				'help'  => 'Use Featured image for the logo. Majors hired: the Major box on the right.',
			],
		],
		'ci_community' => [
			'focus'     => [
				'label' => 'Focus area',
				'type'  => 'text',
				'help'  => 'e.g. Food access, Libraries, Public health',
			],
			'location'  => [
				'label' => 'Location',
				'type'  => 'text',
			],
			'website'   => [
				'label' => 'Website',
				'type'  => 'url',
			],
			'summary'   => [
				'label' => 'Project or engagement summary',
				'type'  => 'textarea',
			],
			'semesters' => [
				'label' => 'Semester(s) active',
				'type'  => 'text',
				'help'  => 'e.g. Fall 2026, Spring 2027',
			],
			'_note'     => [
				'label' => 'Logo',
				'type'  => 'note',
				'help'  => 'Use Featured image for the logo.',
			],
		],
		'ci_alumni'    => [
			'grad_year' => [
				'label' => 'Graduation year',
				'type'  => 'number',
			],
			'job_title' => [
				'label' => 'Current title',
				'type'  => 'text',
			],
			'company'   => [
				'label' => 'Company',
				'type'  => 'text',
			],
			'ways'      => [
				'label'   => 'Ways involved',
				'type'    => 'checks',
				'options' => [ 'Mentoring', 'Portfolio reviews', 'Speaking', 'Hiring' ],
			],
			'_note'     => [
				'label' => 'Photo',
				'type'  => 'note',
				'help'  => 'Use Featured image for the photo. ' . $majors_note . ' Publish only once the person has agreed by email.',
			],
		],
		'ci_role'      => [
			'area_id'    => [
				'label' => 'Area for Industrial Design',
				'type'  => 'text',
				'help'  => 'e.g. "Product & consumer goods". Leave empty if this role isn\'t listed for ID.',
			],
			'area_gd'    => [
				'label' => 'Area for Graphic Design',
				'type'  => 'text',
				'help'  => 'e.g. "Brand & identity". Leave empty if this role isn\'t listed for GD.',
			],
			'level'      => [
				'label'   => 'Level',
				'type'    => 'select',
				'options' => [ '', 'Entry', 'Mid', 'Senior', 'Lead' ],
			],
			'industries' => [
				'label'     => 'Related industries',
				'type'      => 'relation',
				'post_type' => 'ci_industry',
			],
			'_note'      => [
				'label' => 'Major',
				'type'  => 'note',
				'help'  => 'Major is set automatically from the two Area fields. Order roles with Order (Page Attributes).',
			],
		],
		'ci_industry'  => [
			'blurb' => [
				'label' => 'One-line description',
				'type'  => 'text',
			],
			'_note' => [
				'label' => 'Major',
				'type'  => 'note',
				'help'  => 'Set the Major box on the right. Example employers are the Employers that list this industry.',
			],
		],
	];
}

function cic_register_collections() {
	$common = [
		'public'             => false,
		'show_ui'            => true,
		'show_in_rest'       => true,
		'show_in_menu'       => 'cic-content',
		'publicly_queryable' => false,
		'has_archive'        => false,
		'rewrite'            => false,
		'supports'           => [ 'title', 'thumbnail', 'page-attributes' ],
		'map_meta_cap'       => true,
	];
	$types  = [
		'ci_portfolio' => [ 'Student Portfolios', 'Student Portfolio', 'Student name' ],
		'ci_employer'  => [ 'Employers', 'Employer', 'Company name' ],
		'ci_community' => [ 'Community Partners', 'Community Partner', 'Organization name' ],
		'ci_alumni'    => [ 'Alumni', 'Alumni Profile', 'Name' ],
		'ci_role'      => [ 'Roles', 'Role', 'Role title' ],
		'ci_industry'  => [ 'Industries', 'Industry', 'Industry name' ],
	];
	foreach ( $types as $pt => [ $plural, $single, $title ] ) {
		register_post_type(
			$pt,
			array_merge(
				$common,
				[
					'labels'                => [
						'name'          => $plural,
						'singular_name' => $single,
						'menu_name'     => $plural,
						'all_items'     => $plural,
						'add_new_item'  => 'Add ' . $single,
						'edit_item'     => 'Edit ' . $single,
						'new_item'      => 'New ' . $single,
						'search_items'  => 'Search ' . $plural,
						'not_found'     => 'No ' . strtolower( $plural ) . ' yet.',
					],
					'cic_title_placeholder' => $title,
				]
			)
		);
	}

	register_taxonomy(
		'ci_major',
		[ 'ci_portfolio', 'ci_employer', 'ci_alumni', 'ci_role', 'ci_industry' ],
		[
			'labels'            => [
				'name'          => 'Majors',
				'singular_name' => 'Major',
				'menu_name'     => 'Majors',
			],
			'public'            => false,
			'show_ui'           => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'hierarchical'      => true, // checkboxes in the edit screen
			'rewrite'           => false,
		]
	);

	foreach ( cic_fields() as $pt => $fields ) {
		foreach ( $fields as $key => $f ) {
			if ( $f['type'] === 'note' ) {
				continue;
			}
			$type = in_array( $f['type'], [ 'checks', 'relation' ], true ) ? 'array' : ( in_array( $f['type'], [ 'number', 'bool' ], true ) ? 'integer' : 'string' );
			register_post_meta(
				$pt,
				'ci_' . $key,
				[
					'type'              => $type,
					'single'            => true,
					'show_in_rest'      => $type === 'array' ? [
						'schema' => [
							'type'  => 'array',
							'items' => [ 'type' => $f['type'] === 'relation' ? 'integer' : 'string' ],
						],
					] : true,
					'sanitize_callback' => fn( $v ) => cic_clean_field( $f, $v ), // REST saves skip the edit screen's save_post cleaning
					'auth_callback'     => fn( $allowed, $meta_key, $post_id ) => current_user_can( 'edit_post', $post_id ),
				]
			);
		}
	}
}
add_action( 'init', 'cic_register_collections' );

/* Simple forms instead of the block editor for collection entries. */
add_filter(
	'use_block_editor_for_post_type',
	function ( $use, $pt ) {
		return isset( cic_fields()[ $pt ] ) ? false : $use;
	},
	10,
	2
);

add_filter(
	'enter_title_here',
	function ( $text, $post ) {
		$o = get_post_type_object( $post->post_type );
		return ( $o && ! empty( $o->cic_title_placeholder ) ) ? $o->cic_title_placeholder : $text;
	},
	10,
	2
);


/* Meta boxes */
add_action(
	'add_meta_boxes',
	function ( $pt ) {
		$fields = cic_fields()[ $pt ] ?? null;
		if ( ! $fields ) {
			return;
		}
		add_meta_box(
			'cic_fields',
			'Details',
			function ( $post ) use ( $fields ) {
				wp_nonce_field( 'cic_save_fields', 'cic_fields_nonce' );
				echo '<table class="form-table" role="presentation">';
				foreach ( $fields as $key => $f ) {
					cic_render_field( $post, $key, $f );
				}
				echo '</table>';
			},
			$pt,
			'normal',
			'high'
		);
	}
);

function cic_render_field( $post, $key, $f ) {
	$name = 'cic[' . $key . ']';
	$id   = 'cic-' . $key;
	$val  = get_post_meta( $post->ID, 'ci_' . $key, true );
	if ( $val === '' && isset( $f['default'] ) && $post->post_status === 'auto-draft' ) {
		$val = $f['default'];
	}
	echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $f['label'] ) . '</label></th><td>';
	switch ( $f['type'] ) {
		case 'note':
			break;
		case 'textarea':
			echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="4" class="large-text">' . esc_textarea( $val ) . '</textarea>';
			break;
		case 'select':
			echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
			foreach ( $f['options'] as $o ) {
				echo '<option value="' . esc_attr( $o ) . '"' . selected( $val, $o, false ) . '>' . esc_html( $o === '' ? '—' : $o ) . '</option>';
			}
			echo '</select>';
			break;
		case 'checks':
			$val = (array) $val;
			echo '<fieldset id="' . esc_attr( $id ) . '">';
			foreach ( $f['options'] as $o ) {
				echo '<label style="display:inline-block;margin:0 14px 6px 0"><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $o ) . '"' . checked( in_array( $o, $val, true ), true, false ) . '> ' . esc_html( $o ) . '</label>';
			}
			echo '</fieldset>';
			break;
		case 'bool':
			echo '<label><input id="' . esc_attr( $id ) . '" type="checkbox" name="' . esc_attr( $name ) . '" value="1"' . checked( (int) $val, 1, false ) . '> Yes</label>';
			break;
		case 'relation':
			$val   = array_map( 'intval', (array) $val );
			$posts = get_posts(
				[
					'post_type'   => $f['post_type'],
					'numberposts' => -1,
					'orderby'     => 'title',
					'order'       => 'ASC',
					'post_status' => [ 'publish', 'draft' ],
				]
			);
			echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '[]" multiple size="8" style="min-width:320px">';
			foreach ( $posts as $p ) {
				echo '<option value="' . (int) $p->ID . '"' . selected( in_array( $p->ID, $val, true ), true, false ) . '>' . esc_html( $p->post_title ) . '</option>';
			}
			echo '</select><p class="description">Hold Ctrl (Windows) or ⌘ (Mac) to pick more than one.</p>';
			break;
		default:
			$type = $f['type'] === 'number' ? 'number' : ( $f['type'] === 'url' ? 'url' : 'text' );
			echo '<input id="' . esc_attr( $id ) . '" type="' . esc_attr( $type ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '" class="regular-text">';
	}
	if ( ! empty( $f['help'] ) ) {
		echo '<p class="description">' . esc_html( $f['help'] ) . '</p>';
	}
	echo '</td></tr>';
}

/** Clean one collection field value by its type. Used by the edit screen and by the REST API. */
function cic_clean_field( $f, $v ) {
	switch ( $f['type'] ) {
		case 'url':
			return esc_url_raw( (string) $v ); // http(s) and mailto only; javascript: and data: come back empty
		case 'number':
			return $v === '' || $v === null ? '' : (int) $v;
		case 'bool':
			return $v ? 1 : 0;
		case 'textarea':
			return sanitize_textarea_field( (string) $v );
		case 'checks':
			return array_values( array_intersect( (array) $v, $f['options'] ) );
		case 'relation':
			return array_values( array_filter( array_map( 'intval', (array) $v ) ) );
		case 'select':
			return in_array( (string) $v, $f['options'], true ) ? (string) $v : '';
		default:
			return sanitize_text_field( (string) $v );
	}
}

add_action(
	'save_post',
	function ( $post_id, $post ) {
		$fields = cic_fields()[ $post->post_type ] ?? null;
		if ( ! $fields || ! isset( $_POST['cic_fields_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cic_fields_nonce'] ) ), 'cic_save_fields' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$in = isset( $_POST['cic'] ) ? (array) wp_unslash( $_POST['cic'] ) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every field goes through cic_clean_field() for its type
		foreach ( $fields as $key => $f ) {
			if ( $f['type'] === 'note' ) {
				continue;
			}
			$v = cic_clean_field( $f, $in[ $key ] ?? null );
			update_post_meta( $post_id, 'ci_' . $key, $v );
		}
		if ( $post->post_type === 'ci_role' ) {
			cic_role_sync_majors( $post_id );
		}
		cic_bust_site_data();
	},
	10,
	2
);

/** Roles: the Major is whichever Area fields are filled. */
function cic_role_sync_majors( $post_id ) {
	$terms = [];
	foreach ( array_keys( CIC_MAJORS ) as $k ) {
		if ( trim( (string) get_post_meta( $post_id, 'ci_area_' . $k, true ) ) !== '' ) {
			$terms[] = $k;
		}
	}
	wp_set_object_terms( $post_id, $terms, 'ci_major' );
}

/* Any change to a collection clears the cached site data. Other post types (pages, revisions, autosaves, advising
	requests, inquiries, job submissions) don't feed it, so saving them leaves the cache alone. */
function cic_is_collection_post( $post ) {
	$post = get_post( $post );
	return $post && ( isset( cic_fields()[ $post->post_type ] ) || $post->post_type === 'ci_industry' || $post->post_type === 'ci_role' );
}
add_action(
	'transition_post_status',
	function ( $new, $old, $post ) {
		if ( ( $new === 'publish' || $old === 'publish' ) && cic_is_collection_post( $post ) ) {
			cic_bust_site_data();
		}
	},
	10,
	3
);
foreach ( [ 'trashed_post', 'untrashed_post' ] as $hook ) {
	add_action(
		$hook,
		function ( $post_id ) {
			if ( cic_is_collection_post( $post_id ) ) {
				cic_bust_site_data();
			} }
	);
}
add_action(
	'deleted_post',
	function ( $post_id, $post = null ) {
		if ( cic_is_collection_post( $post ?: $post_id ) ) {
			cic_bust_site_data();
		} },
	10,
	2
);
add_action( 'edited_ci_major', 'cic_bust_site_data' );

/** Make sure both Major terms exist, with degree + typical roles as term meta. */
function cic_ensure_majors() {
	// checked once per change to the list of majors, not on every request (term_exists is a query each)
	$sig = md5( implode( '|', array_keys( CIC_MAJORS ) ) );
	if ( get_option( 'cic_majors_v' ) === $sig ) {
		return;
	}
	foreach ( CIC_MAJORS as $slug => $name ) {
		if ( ! term_exists( $slug, 'ci_major' ) ) {
			wp_insert_term( $name, 'ci_major', [ 'slug' => $slug ] );
		}
	}
	update_option( 'cic_majors_v', $sig, true );
}
add_action( 'init', 'cic_ensure_majors', 20 );
add_action(
	'delete_ci_major',
	function () {
		delete_option( 'cic_majors_v' );
	}
); // a deleted major comes back on the next request

/* Admin list columns: show the key fields at a glance. */
foreach ( [ 'ci_portfolio', 'ci_employer', 'ci_alumni', 'ci_role', 'ci_industry', 'ci_community' ] as $pt ) {
	add_filter(
		"manage_{$pt}_posts_columns",
		function ( $c ) use ( $pt ) {
			$extra = [
				'ci_portfolio' => [
					'ci_grad_year' => 'Year',
					'ci_format'    => 'Format',
				],
				'ci_employer'  => [
					'ci_level'    => 'Level',
					'ci_location' => 'Location',
				],
				'ci_alumni'    => [
					'ci_job_title' => 'Title',
					'ci_company'   => 'Company',
				],
				'ci_role'      => [
					'ci_area_id' => 'ID area',
					'ci_area_gd' => 'GD area',
				],
				'ci_industry'  => [ 'ci_blurb' => 'Description' ],
				'ci_community' => [
					'ci_focus'     => 'Focus',
					'ci_semesters' => 'Active',
				],
			][ $pt ];
			$out   = [];
			foreach ( $c as $k => $v ) {
				$out[ $k ] = $v;
				if ( $k === 'title' ) {
					$out = array_merge( $out, $extra );
				}
			}
			return $out;
		}
	);
	add_action(
		"manage_{$pt}_posts_custom_column",
		function ( $col, $id ) {
			if ( strpos( $col, 'ci_' ) === 0 ) {
				echo esc_html( (string) get_post_meta( $id, $col, true ) );
			}
		},
		10,
		2
	);
}
