<?php
/**
 * Updates from a GitHub repository's releases, through WordPress's normal update screens
 * (Dashboard › Updates, one-click update, optional auto-updates).
 *
 * The repository is public, so no setup is needed. Optional, in wp-config.php:
 *   define( 'CI_GITHUB_TOKEN', 'github_pat_…' ); a fine-grained token with read-only "Contents" access to the one
 *     repository. Needed only if the repository is private; it also lifts GitHub's limit of 60 checks an hour without one.
 *   define( 'CI_GITHUB_REPO', 'owner/repo' ); (default JoeyHartz/careers-industry-wp)
 *
 * Each release (tag v1.2.3) carries two assets, careers-industry.zip (theme) and careers-industry-core.zip (plugin),
 * built by the repository's GitHub Action. The same file ships in the theme and the plugin; whichever loads first
 * defines the class, and each registers its own component.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'CI_GitHub_Updater' ) ) {
	class CI_GitHub_Updater {
		const DEFAULT_REPO         = 'JoeyHartz/careers-industry-wp';
		const MIN_WP               = '6.6'; // matches "Requires at least" in style.css and the plugin header (the Checks workflow compares them)
		const ASSET_HOSTS          = [ 'release-assets.githubusercontent.com', 'objects.githubusercontent.com' ]; // where GitHub sends a release asset's download
		private static $registered = [];

		/** $type 'plugin' (id = plugin basename) or 'theme' (id = stylesheet); $asset = zip file name in the release. */
		public static function register( $type, $id, $asset, $version, $name ) {
			self::$registered[ $type . ':' . $id ] = compact( 'type', 'id', 'asset', 'version', 'name' );
			if ( count( self::$registered ) > 1 ) {
				return; // hooks once
			}
			add_filter( 'pre_set_site_transient_update_plugins', [ __CLASS__, 'inject_plugins' ] );
			add_filter( 'pre_set_site_transient_update_themes', [ __CLASS__, 'inject_themes' ] );
			add_filter( 'upgrader_pre_download', [ __CLASS__, 'download' ], 10, 3 );
			add_filter( 'plugins_api', [ __CLASS__, 'plugin_info' ], 20, 3 );
			add_action(
				'upgrader_process_complete',
				function () {
					delete_site_transient( 'ci_gh_release' );
				}
			);
			add_action(
				'load-update-core.php',
				function () {
					if ( ! empty( $_GET['force-check'] ) ) {
						delete_site_transient( 'ci_gh_release' );
					} }
			);
		}

		public static function repo() {
			return defined( 'CI_GITHUB_REPO' ) ? CI_GITHUB_REPO : self::DEFAULT_REPO; }
		public static function token() {
			return defined( 'CI_GITHUB_TOKEN' ) ? (string) CI_GITHUB_TOKEN : ''; }
		/** The request headers, with the token only when there is one. */
		private static function headers( $accept ) {
			$h = [
				'Accept'     => $accept,
				'User-Agent' => 'CareersIndustry-Updater',
			];
			if ( self::token() ) {
				$h['Authorization'] = 'Bearer ' . self::token();
			}
			return $h;
		}

		/** Latest release (cached 1 hour; "Check again" on Dashboard › Updates clears it). Returns array or WP_Error. */
		public static function release( $force = false ) {
			if ( ! $force && ( $c = get_site_transient( 'ci_gh_release' ) ) !== false ) {
				return $c;
			}
			$r = wp_remote_get(
				'https://api.github.com/repos/' . self::repo() . '/releases/latest',
				[
					'timeout'     => 12,
					'redirection' => 0, // the token goes to api.github.com only, never on to wherever a redirect points
					'headers'     => self::headers( 'application/vnd.github+json' ) + [ 'X-GitHub-Api-Version' => '2022-11-28' ],
				]
			);
			if ( is_wp_error( $r ) ) {
				$out = $r;
			} elseif ( ( $code = wp_remote_retrieve_response_code( $r ) ) !== 200 ) {
				$out = new WP_Error( 'ci_gh_http', self::http_error( $code ) );
			} else {
				$d       = json_decode( wp_remote_retrieve_body( $r ), true );
				$assets  = [];
				$digests = [];
				foreach ( (array) ( $d['assets'] ?? [] ) as $a ) {
					$assets[ $a['name'] ] = $a['url']; // API url (works with or without a token, and for a private repository with one)
					// GitHub records each asset's SHA-256 ("sha256:…"); the download is checked against it before installing
					if ( preg_match( '/^sha256:([0-9a-f]{64})$/i', (string) ( $a['digest'] ?? '' ), $m ) ) {
						$digests[ $a['url'] ] = strtolower( $m[1] );
					}
				}
				// the release workflow writes "Tested with WordPress 7.1.4 …" (the newest WordPress the end-to-end tests passed on)
				$tested = preg_match( '/Tested with WordPress (\d+\.\d+(?:\.\d+)?)/', (string) ( $d['body'] ?? '' ), $tm ) ? $tm[1] : '';
				$out    = [
					'version' => ltrim( (string) ( $d['tag_name'] ?? '' ), 'vV' ),
					'tested'  => $tested,
					'notes'   => (string) ( $d['body'] ?? '' ),
					'url'     => (string) ( $d['html_url'] ?? '' ),
					'date'    => (string) ( $d['published_at'] ?? '' ),
					'assets'  => $assets,
					'digests' => $digests,
				];
			}
			set_site_transient( 'ci_gh_release', $out, is_wp_error( $out ) ? 15 * MINUTE_IN_SECONDS : HOUR_IN_SECONDS );
			return $out;
		}

		/** What the status line says when the release check gets an answer other than 200. */
		private static function http_error( $code ) {
			if ( 404 === $code ) {
				return self::token() ? 'No release found, or the token can\'t read ' . self::repo() . '.' : 'No release found in ' . self::repo() . '. If the repository is private, add CI_GITHUB_TOKEN to wp-config.php.';
			}
			if ( ! self::token() && in_array( $code, [ 403, 429 ], true ) ) {
				return 'GitHub limits checks without a token to 60 an hour, and this server reached it. Try again later, or add CI_GITHUB_TOKEN to wp-config.php.';
			}
			return 'GitHub returned HTTP ' . $code . '.';
		}

		private static function update_for( $c ) {
			$rel = self::release();
			if ( is_wp_error( $rel ) || ! $rel['version'] || empty( $rel['assets'][ $c['asset'] ] ) ) {
				return null;
			}
			if ( version_compare( $rel['version'], $c['version'], '<=' ) ) {
				return null;
			}
			return [
				'new_version' => $rel['version'],
				'package'     => $rel['assets'][ $c['asset'] ],
				'url'         => $rel['url'],
				'tested'      => (string) ( $rel['tested'] ?? '' ),
			];
		}

		public static function inject_plugins( $t ) {
			if ( ! is_object( $t ) ) {
				return $t;
			}
			foreach ( self::$registered as $c ) {
				if ( $c['type'] !== 'plugin' ) {
					continue;
				}
				$u    = self::update_for( $c );
				$item = (object) [
					'id'           => $c['id'],
					'slug'         => dirname( $c['id'] ),
					'plugin'       => $c['id'],
					'new_version'  => $u ? $u['new_version'] : $c['version'],
					'url'          => $u ? $u['url'] : '',
					'package'      => $u ? $u['package'] : '',
					'icons'        => [],
					'banners'      => [],
					'tested'       => $u ? $u['tested'] : '',
					'requires'     => self::MIN_WP,
					'requires_php' => '8.0',
				];
				if ( $u ) {
					$t->response[ $c['id'] ] = $item;
					unset( $t->no_update[ $c['id'] ] ); } else {
					unset( $t->response[ $c['id'] ] );
					$t->no_update[ $c['id'] ] = $item; } // never let a same-named wordpress.org plugin's update through; no_update lets WordPress offer the auto-update toggle
			}
			return $t;
		}

		public static function inject_themes( $t ) {
			if ( ! is_object( $t ) ) {
				return $t;
			}
			foreach ( self::$registered as $c ) {
				if ( $c['type'] !== 'theme' ) {
					continue;
				}
				$u    = self::update_for( $c );
				$item = [
					'theme'        => $c['id'],
					'new_version'  => $u ? $u['new_version'] : $c['version'],
					'url'          => $u ? $u['url'] : '',
					'package'      => $u ? $u['package'] : '',
					'tested'       => $u ? $u['tested'] : '',
					'requires'     => self::MIN_WP,
					'requires_php' => '8.0',
				];
				if ( $u ) {
					$t->response[ $c['id'] ] = $item;
					unset( $t->no_update[ $c['id'] ] ); } else {
					unset( $t->response[ $c['id'] ] );
					$t->no_update[ $c['id'] ] = $item; }
			}
			return $t;
		}

		/** Fetches the asset through the API (with the token, if there is one); GitHub then redirects to a signed download URL (fetched without it). */
		public static function download( $reply, $package, $upgrader ) {
			if ( $reply !== false || strpos( (string) $package, 'https://api.github.com/repos/' . self::repo() . '/releases/assets/' ) !== 0 ) {
				return $reply;
			}
			$r = wp_remote_get(
				$package,
				[
					'timeout'     => 30,
					'redirection' => 0,
					'headers'     => self::headers( 'application/octet-stream' ),
				]
			);
			if ( is_wp_error( $r ) ) {
				return $r;
			}
			$code = wp_remote_retrieve_response_code( $r );
			if ( in_array( $code, [ 301, 302, 303, 307, 308 ], true ) ) {
				$loc = wp_remote_retrieve_header( $r, 'location' );
				if ( ! $loc ) {
					return new WP_Error( 'ci_gh_dl', 'GitHub didn\'t return a download link.' );
				}
				$host = strtolower( (string) wp_parse_url( $loc, PHP_URL_HOST ) );
				if ( wp_parse_url( $loc, PHP_URL_SCHEME ) !== 'https' || ! in_array( $host, self::ASSET_HOSTS, true ) ) {
					return new WP_Error( 'ci_gh_dl', 'GitHub sent the download to an unexpected address (' . $host . ').' );
				}
				return self::verified( download_url( $loc, 300 ), $package );
			}
			if ( $code === 200 ) { // served directly
				$tmp = wp_tempnam( 'ci-update.zip' );
				file_put_contents( $tmp, wp_remote_retrieve_body( $r ) );
				return self::verified( $tmp, $package );
			}
			return new WP_Error( 'ci_gh_dl', 'Download from GitHub failed (HTTP ' . $code . ').' );
		}

		/**
		 * The downloaded zip, if its SHA-256 matches what GitHub recorded for the asset; otherwise it's deleted and an error
		 * returned, which the Updates screen shows. With no recorded digest (the release check failed, a newer release was
		 * found meanwhile, or GitHub recorded none) nothing is installed.
		 */
		private static function verified( $file, $package ) {
			if ( is_wp_error( $file ) ) {
				return $file;
			}
			$rel  = self::release();
			$want = is_array( $rel ) ? ( $rel['digests'][ $package ] ?? '' ) : '';
			if ( $want === '' ) {
				wp_delete_file( $file );
				return new WP_Error( 'ci_gh_dl', 'GitHub has no checksum for this update, so it wasn\'t installed. Press Check again on Dashboard › Updates, then update again.' );
			}
			if ( ! hash_equals( $want, (string) hash_file( 'sha256', $file ) ) ) {
				wp_delete_file( $file );
				return new WP_Error( 'ci_gh_dl', 'The downloaded update didn\'t match its checksum, so it wasn\'t installed. Try again in a few minutes.' );
			}
			return $file;
		}

		/** "View details" popup for the plugin. */
		public static function plugin_info( $res, $action, $args ) {
			if ( $action !== 'plugin_information' ) {
				return $res;
			}
			foreach ( self::$registered as $c ) {
				if ( $c['type'] !== 'plugin' || ( $args->slug ?? '' ) !== dirname( $c['id'] ) ) {
					continue;
				}
				$rel = self::release();
				if ( is_wp_error( $rel ) ) {
					return $res;
				}
				return (object) [
					'name'          => $c['name'],
					'slug'          => dirname( $c['id'] ),
					'version'       => $rel['version'],
					'last_updated'  => $rel['date'],
					'tested'        => (string) ( $rel['tested'] ?? '' ),
					'requires'      => self::MIN_WP,
					'requires_php'  => '8.0',
					'sections'      => [ 'changelog' => wpautop( esc_html( $rel['notes'] ?: 'See the release on GitHub.' ) ) ],
					'download_link' => $rel['assets'][ $c['asset'] ] ?? '',
				];
			}
			return $res;
		}

		/** One-line status for admin pages. */
		public static function status() {
			$rel = self::release();
			if ( is_wp_error( $rel ) ) {
				return [ false, $rel->get_error_message() ];
			}
			return [ true, 'Connected to ' . self::repo() . ' · latest release ' . $rel['version'] ];
		}
	}
}
