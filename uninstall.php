<?php
/**
 * Uninstalling: what «Disconnect» does, and the plugin's options go.
 *
 * The «Komplian» user stays: the posts it wrote are the site's. It loses its
 * role and its application password, so it can do nothing at all (it never
 * could log in). Installing the plugin again gives it the Author role back.
 *
 * @package Komplian
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$komplian_connection = get_option( 'komplian_connection' );
if ( is_array( $komplian_connection ) && ! empty( $komplian_connection['site_key'] ) ) {
	$komplian_api = defined( 'KOMPLIAN_API_URL' ) ? KOMPLIAN_API_URL : 'https://api.komplian.com';
	wp_remote_post(
		untrailingslashit( $komplian_api ) . '/api/wordpress/plugin/disconnect',
		array(
			'timeout'     => 10,
			'redirection' => 0,
			'headers'     => array(
				'Authorization' => 'Bearer ' . $komplian_connection['site_key'],
				'Content-Type'  => 'application/json',
			),
			'body'        => '{}',
		)
	);
}

$komplian_user = (int) get_option( 'komplian_service_user_id', 0 );
if ( ! $komplian_user ) {
	// The option is gone: the user the plugin made still carries its mark.
	$komplian_found = get_users(
		array(
			'meta_key' => 'komplian_service_user', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Once, at uninstall.
			'number'   => 1,
			'fields'   => 'ID',
		)
	);
	$komplian_user  = $komplian_found ? (int) $komplian_found[0] : 0;
}
if ( $komplian_user && class_exists( 'WP_Application_Passwords' ) ) {
	foreach ( WP_Application_Passwords::get_user_application_passwords( $komplian_user ) as $komplian_item ) {
		if ( isset( $komplian_item['app_id'] ) && '6f3d1c7e-2b0a-4f8e-9a51-8c7d2e4b9f10' === $komplian_item['app_id'] ) {
			WP_Application_Passwords::delete_application_password( $komplian_user, $komplian_item['uuid'] );
		}
	}
}
$komplian_user_data = $komplian_user ? get_userdata( $komplian_user ) : false;
if ( $komplian_user_data ) {
	$komplian_user_data->set_role( '' );
}

foreach ( array( 'komplian_connection', 'komplian_settings', 'komplian_snapshot_last', 'komplian_service_user_id', 'komplian_disconnected_remotely', 'komplian_version' ) as $komplian_option ) {
	delete_option( $komplian_option );
}
delete_transient( 'komplian_snapshot' );
wp_clear_scheduled_hook( 'komplian_daily' );
