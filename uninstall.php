<?php
/**
 * Uninstalling: what «Disconnect» does, and the plugin's options go.
 *
 * The «Komplian» user stays: the posts it wrote are the site's. Without its
 * application password it cannot be used (it never could log in).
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
if ( $komplian_user && class_exists( 'WP_Application_Passwords' ) ) {
	foreach ( WP_Application_Passwords::get_user_application_passwords( $komplian_user ) as $komplian_item ) {
		if ( isset( $komplian_item['app_id'] ) && '6f3d1c7e-2b0a-4f8e-9a51-8c7d2e4b9f10' === $komplian_item['app_id'] ) {
			WP_Application_Passwords::delete_application_password( $komplian_user, $komplian_item['uuid'] );
		}
	}
}

foreach ( array( 'komplian_connection', 'komplian_settings', 'komplian_snapshot_last', 'komplian_service_user_id', 'komplian_disconnected_remotely' ) as $komplian_option ) {
	delete_option( $komplian_option );
}
delete_transient( 'komplian_snapshot' );
wp_clear_scheduled_hook( 'komplian_daily' );
