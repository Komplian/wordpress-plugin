<?php
/**
 * The language of the articles Komplian publishes, on sites in several languages.
 *
 * Polylang and WPML give a post that arrives through the REST API the site's
 * default language, so an English article on a site whose default is Spanish
 * was filed as Spanish: in the Spanish blog, with a Spanish address and page
 * language. This adds one field to posts, `komplian_language`, which files the
 * post in its own language when the site has that language. Only somebody who
 * may edit the post may write it.
 *
 * @package Komplian
 */

defined( 'ABSPATH' ) || exit;

/**
 * The komplian_language REST field.
 */
class Komplian_Languages {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Registers the field on posts.
	 */
	public static function register() {
		register_rest_field(
			'post',
			'komplian_language',
			array(
				'get_callback'    => array( __CLASS__, 'read' ),
				'update_callback' => array( __CLASS__, 'write' ),
				'schema'          => array(
					'description' => __( 'The article\'s language, filed in Polylang or WPML when the site has it.', 'komplian-sales-os-connector' ),
					'type'        => array( 'string', 'null' ),
					'pattern'     => '^[a-z]{2}$',
					'context'     => array( 'edit' ),
				),
			)
		);
	}

	/**
	 * The language the post is filed in by the multilingual plugin (only for someone who may edit it).
	 *
	 * @param array $post The post as the REST API prepared it.
	 * @return string|null
	 */
	public static function read( $post ) {
		$id = isset( $post['id'] ) ? (int) $post['id'] : 0;
		if ( ! $id || ! current_user_can( 'edit_post', $id ) ) {
			return null;
		}
		if ( function_exists( 'pll_get_post_language' ) ) {
			$slug = pll_get_post_language( $id );
			return $slug ? (string) $slug : null;
		}
		if ( defined( 'ICL_SITEPRESS_VERSION' ) ) {
			$details = apply_filters( 'wpml_post_language_details', null, $id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's own hook.
			return is_array( $details ) && ! empty( $details['language_code'] ) ? (string) $details['language_code'] : null;
		}
		return null;
	}

	/**
	 * Files the post in the article's language, when the site has it. A site
	 * without that language keeps the post in its default one.
	 *
	 * @param string  $value The article's language (es, en).
	 * @param WP_Post $post  The post.
	 * @return true|WP_Error
	 */
	public static function write( $value, $post ) {
		if ( ! $post instanceof WP_Post || ! current_user_can( 'edit_post', $post->ID ) ) {
			return new WP_Error( 'rest_cannot_edit', __( 'You cannot edit this post.', 'komplian-sales-os-connector' ), array( 'status' => rest_authorization_required_code() ) );
		}
		$language = is_string( $value ) ? strtolower( $value ) : '';
		if ( ! preg_match( '/^[a-z]{2}$/', $language ) ) {
			return true;
		}
		if ( function_exists( 'pll_set_post_language' ) && function_exists( 'pll_languages_list' ) ) {
			$slug = self::polylang_slug( $language );
			if ( $slug ) {
				pll_set_post_language( $post->ID, $slug );
			}
			return true;
		}
		if ( defined( 'ICL_SITEPRESS_VERSION' ) ) {
			$active = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's own hook.
			if ( is_array( $active ) && isset( $active[ $language ] ) ) {
				$type = 'post_' . $post->post_type;
				$trid = apply_filters( 'wpml_element_trid', null, $post->ID, $type ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's own hook.
				do_action(
					'wpml_set_element_language_details', // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's own hook.
					array(
						'element_id'           => $post->ID,
						'element_type'         => $type,
						'trid'                 => $trid ? $trid : false,
						'language_code'        => $language,
						'source_language_code' => null,
					)
				);
			}
		}
		return true;
	}

	/**
	 * Polylang's language for a two-letter code: its slug, or the first whose locale is that language (en_GB for en).
	 *
	 * @param string $language Two letters.
	 * @return string The slug, or '' when the site does not have the language.
	 */
	private static function polylang_slug( $language ) {
		$slugs   = (array) pll_languages_list( array( 'fields' => 'slug' ) );
		$locales = (array) pll_languages_list( array( 'fields' => 'locale' ) );
		if ( in_array( $language, $slugs, true ) ) {
			return $language;
		}
		foreach ( $locales as $i => $locale ) {
			if ( 0 === strpos( strtolower( (string) $locale ), $language . '_' ) && isset( $slugs[ $i ] ) ) {
				return (string) $slugs[ $i ];
			}
		}
		return '';
	}
}
