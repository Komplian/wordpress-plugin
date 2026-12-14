<?php
/**
 * The «Komplian» user: the author of the articles Komplian publishes.
 *
 * It is an Author (or an Editor, if the site's administrator chooses so),
 * never an administrator. It cannot log in with a password: it exists only for
 * the Application Password the connection gives Komplian.
 *
 * @package Komplian
 */

defined( 'ABSPATH' ) || exit;

/**
 * Creates and guards the service user.
 */
class Komplian_Service_User {

	const META          = 'komplian_service_user';
	const OPTION        = 'komplian_service_user_id';
	const APP_NAME      = 'Komplian';
	const APP_ID        = '6f3d1c7e-2b0a-4f8e-9a51-8c7d2e4b9f10';
	const ALLOWED_ROLES = array( 'author', 'editor' );

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'wp_authenticate_user', array( __CLASS__, 'refuse_password_login' ), 20 );
		add_filter( 'allow_password_reset', array( __CLASS__, 'refuse_password_reset' ), 20, 2 );
	}

	/**
	 * The service user's id, or 0.
	 *
	 * @return int
	 */
	public static function id() {
		$id = (int) get_option( self::OPTION, 0 );
		if ( $id && get_userdata( $id ) && get_user_meta( $id, self::META, true ) ) {
			return $id;
		}
		// Installed again after an uninstall: the user it made before is still the one.
		$found = get_users(
			array(
				'meta_key' => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Once, when the option is gone.
				'number'   => 1,
				'fields'   => 'ID',
			)
		);
		if ( $found ) {
			update_option( self::OPTION, (int) $found[0], false );
			return (int) $found[0];
		}
		return 0;
	}

	/**
	 * Whether a user is the service user.
	 *
	 * @param int $user_id User id.
	 * @return bool
	 */
	public static function is_service_user( $user_id ) {
		return $user_id && (bool) get_user_meta( (int) $user_id, self::META, true );
	}

	/**
	 * Creates the user, or gives the existing one the chosen role.
	 *
	 * @param string $role author or editor.
	 * @return int|WP_Error
	 */
	public static function ensure( $role ) {
		$role = in_array( $role, self::ALLOWED_ROLES, true ) ? $role : 'author';
		$id   = self::id();
		if ( $id ) {
			$user = get_userdata( $id );
			// Whatever somebody changed, it is never an administrator: it gets the chosen role back.
			$user->set_role( $role );
			return $id;
		}
		$login = 'komplian';
		$n     = 1;
		while ( username_exists( $login ) ) {
			$login = 'komplian-' . ( ++$n );
		}
		$id = wp_insert_user(
			array(
				'user_login'   => $login,
				'user_pass'    => wp_generate_password( 64, true, true ),
				'display_name' => 'Komplian',
				'nickname'     => 'Komplian',
				'first_name'   => 'Komplian',
				'role'         => $role,
				'description'  => __( 'Publishes the articles you approve in Komplian. It cannot log in: Komplian uses it only through its application password.', 'komplian' ),
			)
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		update_user_meta( $id, self::META, 1 );
		update_option( self::OPTION, $id, false );
		return $id;
	}

	/**
	 * A new Application Password for the service user; the previous ones Komplian made are deleted first.
	 *
	 * @param int $user_id The service user.
	 * @return array{user:string,password:string,uuid:string}|WP_Error
	 */
	public static function new_application_password( $user_id ) {
		if ( ! class_exists( 'WP_Application_Passwords' ) ) {
			return new WP_Error( 'komplian_no_app_passwords', __( 'This WordPress has no application passwords.', 'komplian' ) );
		}
		if ( ! wp_is_application_passwords_available_for_user( $user_id ) ) {
			return new WP_Error( 'komplian_app_passwords_off', __( 'Application passwords are turned off on this site (a security plugin or your host turned them off, or the site is not on https).', 'komplian' ) );
		}
		self::delete_application_passwords( $user_id );
		$made = WP_Application_Passwords::create_new_application_password(
			$user_id,
			array(
				'name'   => self::APP_NAME,
				'app_id' => self::APP_ID,
			)
		);
		if ( is_wp_error( $made ) ) {
			return $made;
		}
		$user = get_userdata( $user_id );
		return array(
			'user'     => $user->user_login,
			'password' => $made[0],
			'uuid'     => $made[1]['uuid'],
		);
	}

	/**
	 * Deletes the Application Passwords Komplian made for the service user (never anybody else's).
	 *
	 * @param int $user_id The service user.
	 */
	public static function delete_application_passwords( $user_id ) {
		if ( ! $user_id || ! class_exists( 'WP_Application_Passwords' ) ) {
			return;
		}
		foreach ( WP_Application_Passwords::get_user_application_passwords( $user_id ) as $item ) {
			if ( isset( $item['app_id'] ) && self::APP_ID === $item['app_id'] ) {
				WP_Application_Passwords::delete_application_password( $user_id, $item['uuid'] );
			}
		}
	}

	/**
	 * The service user never logs in with a password.
	 *
	 * @param WP_User|WP_Error $user The user being authenticated.
	 * @return WP_User|WP_Error
	 */
	public static function refuse_password_login( $user ) {
		if ( $user instanceof WP_User && self::is_service_user( $user->ID ) ) {
			return new WP_Error( 'komplian_service_user', __( 'This user is used by Komplian and cannot log in.', 'komplian' ) );
		}
		return $user;
	}

	/**
	 * Nor resets its password.
	 *
	 * @param bool $allow   Whether the reset is allowed.
	 * @param int  $user_id The user.
	 * @return bool
	 */
	public static function refuse_password_reset( $allow, $user_id ) {
		return self::is_service_user( $user_id ) ? false : $allow;
	}
}
