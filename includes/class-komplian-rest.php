<?php
/**
 * The plugin's public description of the site, read by Komplian before a
 * person approves the connection: proves the plugin is here and gives the
 * site's name. Nothing in it is private.
 *
 * @package Komplian
 */

defined( 'ABSPATH' ) || exit;

/**
 * GET /wp-json/komplian/v1/site.
 */
class Komplian_Rest {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Registers the route.
	 */
	public static function register() {
		register_rest_route(
			'komplian/v1',
			'/site',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'site' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * The site as Komplian needs to show it.
	 *
	 * @return WP_REST_Response
	 */
	public static function site() {
		$response = new WP_REST_Response(
			array(
				'plugin'      => 'komplian',
				'version'     => KOMPLIAN_VERSION,
				'home'        => home_url(),
				'name'        => get_bloginfo( 'name' ),
				// The Site Icon (Appearance → Customize → Site Identity), so Komplian shows the site as its owner knows it.
				'icon'        => get_site_icon_url( 192 ),
				'woocommerce' => class_exists( 'WooCommerce' ),
				'seo'         => Komplian_Connection::seo_plugin(),
			)
		);
		$response->header( 'Cache-Control', 'no-store' );
		return $response;
	}
}
