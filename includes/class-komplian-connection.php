<?php
/**
 * Connecting this site to a Komplian workspace.
 *
 * 1. «Connect with Komplian» (admin-post): a verifier and a state are kept for
 *    this administrator, and the browser goes to Komplian with the verifier's
 *    hash, the state and this page's address.
 * 2. A person signs in to Komplian and approves it there.
 * 3. Komplian sends the browser back here with a single-use code. The state
 *    must be this administrator's; then the «Komplian» user gets an
 *    Application Password and the plugin sends the code, the verifier and
 *    that password to Komplian, server to server. The password never travels
 *    in an address, and a code seen on the way is useless without the
 *    verifier, which never left this server.
 *
 * @package Komplian
 */

defined( 'ABSPATH' ) || exit;

/**
 * Connect, refresh, disconnect.
 */
class Komplian_Connection {

	const OPTION        = 'komplian_connection';
	const SETTINGS      = 'komplian_settings';
	const SNAPSHOT      = 'komplian_snapshot';
	const PENDING       = 'komplian_pending_';
	const CRON          = 'komplian_daily';
	const SNAPSHOT_TTL  = 12 * HOUR_IN_SECONDS;
	const RETRY_AFTER   = 5 * MINUTE_IN_SECONDS;
	const PENDING_TTL   = 15 * MINUTE_IN_SECONDS;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_post_komplian_connect', array( __CLASS__, 'start' ) );
		add_action( 'admin_post_komplian_disconnect', array( __CLASS__, 'disconnect_action' ) );
		add_action( 'admin_post_komplian_refresh', array( __CLASS__, 'refresh_action' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_finish' ) );
		add_action( self::CRON, array( __CLASS__, 'daily' ) );
		add_filter( 'allowed_redirect_hosts', array( __CLASS__, 'allow_app_host' ) );
	}

	/* ---------- state ---------- */

	/**
	 * The connection, or null.
	 *
	 * @return array|null
	 */
	public static function get() {
		$connection = get_option( self::OPTION );
		return is_array( $connection ) && ! empty( $connection['site_key'] ) ? $connection : null;
	}

	/**
	 * The plugin's settings, with defaults.
	 *
	 * @return array{chat_sitewide:bool,role:string}
	 */
	public static function settings() {
		$settings = get_option( self::SETTINGS );
		$settings = is_array( $settings ) ? $settings : array();
		return array(
			'chat_sitewide' => ! empty( $settings['chat_sitewide'] ),
			'role'          => isset( $settings['role'] ) && in_array( $settings['role'], Komplian_Service_User::ALLOWED_ROLES, true ) ? $settings['role'] : 'author',
		);
	}

	/**
	 * Which SEO plugin can take the article's SEO title and description.
	 *
	 * @return string yoast, rank_math, both or none.
	 */
	public static function seo_plugin() {
		$yoast = defined( 'WPSEO_VERSION' );
		$rank  = defined( 'RANK_MATH_VERSION' );
		if ( $yoast && $rank ) {
			return 'both';
		}
		if ( $yoast ) {
			return 'yoast';
		}
		return $rank ? 'rank_math' : 'none';
	}

	/**
	 * Whether Rank Math is the SEO plugin that would show the article's SEO but
	 * waits for its own setup: until somebody connects an account or skips that
	 * step in its wizard, Rank Math prints nothing in the page, so the title and
	 * description Komplian wrote are kept but not shown.
	 *
	 * @return bool
	 */
	public static function rank_math_needs_setup() {
		if ( 'rank_math' !== self::seo_plugin() || ! is_callable( array( '\RankMath\Helper', 'is_invalid_registration' ) ) ) {
			return false;
		}
		return (bool) call_user_func( array( '\RankMath\Helper', 'is_invalid_registration' ) );
	}

	/**
	 * The settings page's address.
	 *
	 * @return string
	 */
	public static function page_url() {
		return admin_url( 'options-general.php?page=komplian' );
	}

	/**
	 * Lets wp_safe_redirect() go to Komplian's app.
	 *
	 * @param string[] $hosts Allowed hosts.
	 * @return string[]
	 */
	public static function allow_app_host( $hosts ) {
		$host = wp_parse_url( KOMPLIAN_APP_URL, PHP_URL_HOST );
		if ( $host ) {
			$hosts[] = $host;
		}
		return $hosts;
	}

	/**
	 * URL-safe base64 without padding.
	 *
	 * @param string $bytes Raw bytes.
	 * @return string
	 */
	private static function b64url( $bytes ) {
		return rtrim( strtr( base64_encode( $bytes ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- PKCE needs base64url.
	}

	/**
	 * Back to the settings page with a notice.
	 *
	 * @param string $notice Notice key.
	 */
	private static function back( $notice ) {
		wp_safe_redirect( add_query_arg( 'komplian_notice', rawurlencode( $notice ), self::page_url() ) );
		exit;
	}

	/* ---------- 1. start ---------- */

	/**
	 * «Connect with Komplian».
	 */
	public static function start() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You cannot connect this site.', 'komplian' ), 403 );
		}
		check_admin_referer( 'komplian_connect' );

		$role = isset( $_POST['komplian_role'] ) ? sanitize_key( wp_unslash( $_POST['komplian_role'] ) ) : 'author';
		$role = in_array( $role, Komplian_Service_User::ALLOWED_ROLES, true ) ? $role : 'author';
		$settings         = self::settings();
		$settings['role'] = $role;
		update_option( self::SETTINGS, $settings );

		$verifier = self::b64url( random_bytes( 48 ) );
		$state    = self::b64url( random_bytes( 24 ) );
		set_transient(
			self::PENDING . get_current_user_id(),
			array(
				'state'    => $state,
				'verifier' => $verifier,
			),
			self::PENDING_TTL
		);

		$url = add_query_arg(
			array(
				'site'      => rawurlencode( home_url() ),
				'state'     => rawurlencode( $state ),
				'challenge' => rawurlencode( self::b64url( hash( 'sha256', $verifier, true ) ) ),
				'return'    => rawurlencode( self::page_url() ),
			),
			untrailingslashit( KOMPLIAN_APP_URL ) . '/connect/wordpress'
		);
		// Komplian's sign-in and approval in the language this person uses wp-admin in (es, en).
		$language = strtolower( substr( get_user_locale(), 0, 2 ) );
		if ( in_array( $language, array( 'es', 'en' ), true ) ) {
			$url = add_query_arg( 'kp_lang', $language, $url );
		}
		// The site's name, so a new account's first workspace can carry it (public anyway).
		$name = wp_strip_all_tags( get_bloginfo( 'name' ) );
		if ( '' !== $name ) {
			$url = add_query_arg( 'name', rawurlencode( mb_substr( $name, 0, 80 ) ), $url );
		}
		// The administrator's email after the #, so Komplian's sign-in is already filled in: a fragment
		// is never sent to a server, so it stays out of every log on the way.
		$user = wp_get_current_user();
		if ( $user && is_email( $user->user_email ) ) {
			$url .= '#email=' . rawurlencode( $user->user_email );
		}
		wp_safe_redirect( $url );
		exit;
	}

	/* ---------- 3. finish ---------- */

	/**
	 * Komplian sent the browser back with a code: finish it, server to server.
	 */
	public static function maybe_finish() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- The state kept for this administrator is the check: the request comes from Komplian, not from a form of ours.
		if ( ! isset( $_GET['page'], $_GET['komplian_code'], $_GET['komplian_state'] ) || 'komplian' !== $_GET['page'] ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$code  = sanitize_text_field( wp_unslash( $_GET['komplian_code'] ) );
		$state = sanitize_text_field( wp_unslash( $_GET['komplian_state'] ) );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$pending = get_transient( self::PENDING . get_current_user_id() );
		// Taken once, whatever happens next.
		delete_transient( self::PENDING . get_current_user_id() );
		if ( ! is_array( $pending ) || empty( $pending['state'] ) || ! hash_equals( $pending['state'], $state ) ) {
			self::back( 'expired' );
		}

		$settings = self::settings();
		$blog     = null;
		$user_id  = Komplian_Service_User::ensure( $settings['role'] );
		if ( ! is_wp_error( $user_id ) ) {
			$made = Komplian_Service_User::new_application_password( $user_id );
			if ( ! is_wp_error( $made ) ) {
				$blog = array(
					'user'     => $made['user'],
					'password' => $made['password'],
				);
			}
		}

		$body = array(
			'code'          => $code,
			'verifier'      => $pending['verifier'],
			'site'          => home_url(),
			'pluginVersion' => KOMPLIAN_VERSION,
			'wpVersion'     => get_bloginfo( 'version' ),
			'seoPlugin'     => self::seo_plugin(),
		);
		if ( $blog ) {
			$body['blog'] = $blog;
		}
		// Komplian checks the site and the password before it answers: given time, so the plugin never
		// deletes a password Komplian has just kept (it deletes it when the answer does not arrive).
		$result = Komplian_Api::request( 'POST', '/api/wordpress/plugin/connect/complete', $body, '', 60 );
		if ( is_wp_error( $result ) || 200 !== $result['status'] || empty( $result['data']['data']['siteKey'] ) ) {
			if ( ! is_wp_error( $user_id ) ) {
				Komplian_Service_User::delete_application_passwords( $user_id );
			}
			self::back( is_array( $result ) && 404 === $result['status'] ? 'expired' : 'failed' );
		}
		$data = $result['data']['data'];
		$blog_state = array(
			'connected' => ! empty( $data['blog']['connected'] ),
			'reason'    => isset( $data['blog']['reason'] ) ? sanitize_key( $data['blog']['reason'] ) : ( $blog ? '' : 'app_passwords_off' ),
		);
		if ( ! $blog_state['connected'] && ! is_wp_error( $user_id ) ) {
			// Komplian did not keep it: nobody else may.
			Komplian_Service_User::delete_application_passwords( $user_id );
		}
		update_option(
			self::OPTION,
			array(
				'site_key'       => sanitize_text_field( $data['siteKey'] ),
				'site_id'        => sanitize_text_field( $data['siteId'] ),
				'workspace_name' => sanitize_text_field( $data['workspace']['name'] ),
				'workspace_slug' => sanitize_title( $data['workspace']['slug'] ),
				'connected_at'   => time(),
				'blog'           => $blog_state,
			),
			false
		);
		delete_transient( self::SNAPSHOT );
		self::refresh();
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + DAY_IN_SECONDS, 'daily', self::CRON );
		}
		self::back( 'connected' );
	}

	/* ---------- what the site may show ---------- */

	/**
	 * What the workspace offers this site: chat, forms, calendar links (cached).
	 *
	 * @param bool $fresh Ask Komplian now.
	 * @return array|null
	 */
	public static function snapshot( $fresh = false ) {
		$connection = self::get();
		if ( ! $connection ) {
			return null;
		}
		if ( ! $fresh ) {
			$cached = get_transient( self::SNAPSHOT );
			if ( is_array( $cached ) ) {
				return $cached;
			}
		}
		return self::refresh();
	}

	/**
	 * Reads the snapshot from Komplian. A 401 means Komplian disconnected the site.
	 *
	 * @return array|null
	 */
	public static function refresh() {
		$connection = self::get();
		if ( ! $connection ) {
			return null;
		}
		// Read while a visitor waits for the page: a short limit.
		$result = Komplian_Api::request( 'GET', '/api/wordpress/plugin/site', null, $connection['site_key'], 5 );
		if ( ! is_wp_error( $result ) && 401 === $result['status'] ) {
			self::forget( true );
			return null;
		}
		if ( is_wp_error( $result ) || 200 !== $result['status'] || ! isset( $result['data']['data'] ) || ! is_array( $result['data']['data'] ) ) {
			// Komplian did not answer well: what we had (or nothing) for a few minutes, so the
			// next visits do not each wait on it again.
			$previous = get_option( self::SNAPSHOT . '_last' );
			$previous = is_array( $previous ) ? $previous : array();
			set_transient( self::SNAPSHOT, $previous, self::RETRY_AFTER );
			return $previous ? $previous : null;
		}
		$snapshot = self::clean_snapshot( $result['data']['data'] );
		set_transient( self::SNAPSHOT, $snapshot, self::SNAPSHOT_TTL );
		update_option( self::SNAPSHOT . '_last', $snapshot, false );
		return $snapshot;
	}

	/**
	 * Only the fields the plugin uses, each sanitised.
	 *
	 * @param array $data What Komplian answered.
	 * @return array
	 */
	private static function clean_snapshot( $data ) {
		$items = function ( $list, $label ) {
			$out = array();
			foreach ( is_array( $list ) ? $list : array() as $item ) {
				if ( ! is_array( $item ) || empty( $item['slug'] ) ) {
					continue;
				}
				$out[] = array(
					'slug'  => sanitize_title( $item['slug'] ),
					'label' => sanitize_text_field( isset( $item[ $label ] ) ? $item[ $label ] : $item['slug'] ),
				);
			}
			return $out;
		};
		$chat = isset( $data['chat'] ) && is_array( $data['chat'] ) && ! empty( $data['chat']['widgetId'] ) ? array(
			'widget_id'    => sanitize_text_field( $data['chat']['widgetId'] ),
			'published'    => ! empty( $data['chat']['published'] ),
			'button_only'  => ! empty( $data['chat']['buttonOnly'] ),
			'allowed_here' => ! empty( $data['chat']['allowedHere'] ),
		) : null;
		return array(
			'workspace_name' => isset( $data['workspace']['name'] ) ? sanitize_text_field( $data['workspace']['name'] ) : '',
			'workspace_slug' => isset( $data['workspace']['slug'] ) ? sanitize_title( $data['workspace']['slug'] ) : '',
			'chat'           => $chat,
			'forms'          => $items( isset( $data['forms'] ) ? $data['forms'] : array(), 'name' ),
			'calendars'      => $items( isset( $data['calendars'] ) ? $data['calendars'] : array(), 'title' ),
			'blog'           => array(
				'connected' => ! empty( $data['blog']['connected'] ),
				'here'      => ! empty( $data['blog']['here'] ),
				'status'    => isset( $data['blog']['status'] ) ? sanitize_key( $data['blog']['status'] ) : '',
			),
		);
	}

	/**
	 * «Refresh» on the settings page.
	 */
	public static function refresh_action() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You cannot do this.', 'komplian' ), 403 );
		}
		check_admin_referer( 'komplian_refresh' );
		self::refresh();
		self::back( self::get() ? 'refreshed' : 'disconnected_remote' );
	}

	/**
	 * Once a day: tell Komplian the site is still here and read the snapshot again.
	 */
	public static function daily() {
		$connection = self::get();
		if ( ! $connection ) {
			return;
		}
		$result = Komplian_Api::request(
			'POST',
			'/api/wordpress/plugin/heartbeat',
			array(
				'pluginVersion' => KOMPLIAN_VERSION,
				'wpVersion'     => get_bloginfo( 'version' ),
				'seoPlugin'     => self::seo_plugin(),
			),
			$connection['site_key']
		);
		if ( is_array( $result ) && 401 === $result['status'] ) {
			self::forget( true );
			return;
		}
		self::refresh();
	}

	/* ---------- disconnect ---------- */

	/**
	 * «Disconnect» on the settings page.
	 */
	public static function disconnect_action() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You cannot disconnect this site.', 'komplian' ), 403 );
		}
		check_admin_referer( 'komplian_disconnect' );
		self::disconnect();
		self::back( 'disconnected' );
	}

	/**
	 * Tells Komplian (which deletes the blog connection), then forgets everything here.
	 */
	public static function disconnect() {
		$connection = self::get();
		if ( $connection ) {
			Komplian_Api::request( 'POST', '/api/wordpress/plugin/disconnect', array(), $connection['site_key'] );
		}
		self::forget( false );
	}

	/**
	 * Forgets the connection and deletes Komplian's Application Password. The «Komplian» user stays: its posts are the site's.
	 *
	 * @param bool $remote Komplian disconnected it (shown on the page).
	 */
	public static function forget( $remote ) {
		Komplian_Service_User::delete_application_passwords( Komplian_Service_User::id() );
		delete_option( self::OPTION );
		delete_option( self::SNAPSHOT . '_last' );
		delete_transient( self::SNAPSHOT );
		wp_clear_scheduled_hook( self::CRON );
		if ( $remote ) {
			update_option( 'komplian_disconnected_remotely', time(), false );
		} else {
			delete_option( 'komplian_disconnected_remotely' );
		}
	}

	/**
	 * Deactivating keeps the connection; only the daily task stops.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( self::CRON );
	}
}
