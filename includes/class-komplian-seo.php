<?php
/**
 * The SEO title and description of the articles Komplian publishes.
 *
 * Yoast and Rank Math keep them in post meta that the REST API does not
 * expose. This adds one field to posts, `komplian_seo`, which writes them
 * into whichever of the two is active. Only somebody who may edit the post
 * may write it, so Komplian's Author user can only touch its own posts.
 *
 * @package Komplian
 */

defined( 'ABSPATH' ) || exit;

/**
 * The komplian_seo REST field.
 */
class Komplian_Seo {

	const WRITTEN = '_komplian_seo_written';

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
			'komplian_seo',
			array(
				'get_callback'    => array( __CLASS__, 'read' ),
				'update_callback' => array( __CLASS__, 'write' ),
				'schema'          => array(
					'description' => __( 'SEO title and description, written into Yoast SEO or Rank Math.', 'komplian-sales-os-connector' ),
					'type'        => 'object',
					'context'     => array( 'edit' ),
					'properties'  => array(
						'title'       => array(
							'type'      => 'string',
							'maxLength' => 300,
						),
						'description' => array(
							'type'      => 'string',
							'maxLength' => 500,
						),
						'written'     => array(
							'type'     => array( 'string', 'null' ),
							'readonly' => true,
						),
					),
				),
			)
		);
	}

	/**
	 * What the field says: where the SEO fields were written (only for someone who may edit the post).
	 *
	 * @param array $post The post as the REST API prepared it.
	 * @return array|null
	 */
	public static function read( $post ) {
		$id = isset( $post['id'] ) ? (int) $post['id'] : 0;
		if ( ! $id || ! current_user_can( 'edit_post', $id ) ) {
			return null;
		}
		$written = get_post_meta( $id, self::WRITTEN, true );
		return array( 'written' => $written ? $written : null );
	}

	/**
	 * Writes the SEO title and description into Yoast and/or Rank Math.
	 *
	 * @param array   $value The field's value.
	 * @param WP_Post $post  The post.
	 * @return true|WP_Error
	 */
	public static function write( $value, $post ) {
		if ( ! $post instanceof WP_Post || ! current_user_can( 'edit_post', $post->ID ) ) {
			return new WP_Error( 'rest_cannot_edit', __( 'You cannot edit this post.', 'komplian-sales-os-connector' ), array( 'status' => rest_authorization_required_code() ) );
		}
		$title       = isset( $value['title'] ) ? sanitize_text_field( $value['title'] ) : '';
		$description = isset( $value['description'] ) ? sanitize_textarea_field( $value['description'] ) : '';
		$written     = array();
		if ( defined( 'WPSEO_VERSION' ) ) {
			self::put( $post->ID, '_yoast_wpseo_title', $title );
			self::put( $post->ID, '_yoast_wpseo_metadesc', $description );
			$written[] = 'yoast';
		}
		if ( defined( 'RANK_MATH_VERSION' ) ) {
			self::put( $post->ID, 'rank_math_title', $title );
			self::put( $post->ID, 'rank_math_description', $description );
			$written[] = 'rank_math';
		}
		$where = 2 === count( $written ) ? 'both' : ( $written ? $written[0] : '' );
		if ( $where ) {
			update_post_meta( $post->ID, self::WRITTEN, $where );
		} else {
			delete_post_meta( $post->ID, self::WRITTEN );
		}
		return true;
	}

	/**
	 * One meta value, deleted when empty (so the SEO plugin falls back to its own template).
	 *
	 * @param int    $post_id Post.
	 * @param string $key     Meta key.
	 * @param string $value   Value.
	 */
	private static function put( $post_id, $key, $value ) {
		if ( '' === $value ) {
			delete_post_meta( $post_id, $key );
			return;
		}
		update_post_meta( $post_id, $key, $value );
	}
}
