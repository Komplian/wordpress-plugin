<?php
/**
 * Komplian on the site's pages: the chat and website button, forms, calendars.
 *
 * The plugin draws nothing of its own. It prints the same tags a person would
 * paste from Komplian, and Komplian's own scripts (widget.js, form-embed.js,
 * calendar-embed.js, which open embed-popup.js) do the rest.
 *
 * @package Komplian
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shortcodes, blocks and the site-wide chat.
 */
class Komplian_Embeds {

	/**
	 * What each embed is: its block, its shortcode, its script and its address.
	 *
	 * @var array
	 */
	const KINDS = array(
		'form'     => array(
			'list'   => 'forms',
			'path'   => '/f/',
			'script' => 'form-embed.js',
			'attr'   => 'data-komplian-form',
		),
		'calendar' => array(
			'list'   => 'calendars',
			'path'   => '/book/',
			'script' => 'calendar-embed.js',
			'attr'   => 'data-komplian-calendar',
		),
	);

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'sitewide_chat' ) );
		add_filter( 'script_loader_tag', array( __CLASS__, 'chat_tag' ), 10, 2 );
		// Elementor draws its preview's widgets after the page has printed its
		// scripts, so a shortcode there cannot add the one it needs.
		add_action( 'elementor/preview/enqueue_scripts', array( __CLASS__, 'builder_preview' ) );
	}

	/**
	 * The form and calendar scripts in a page builder's preview: each one draws
	 * what the builder places, whenever it places it.
	 */
	public static function builder_preview() {
		if ( ! Komplian_Connection::get() ) {
			return;
		}
		foreach ( array_keys( self::KINDS ) as $kind ) {
			self::enqueue( $kind );
		}
	}

	/**
	 * The script that draws one kind of embed.
	 *
	 * @param string $kind form or calendar.
	 */
	private static function enqueue( $kind ) {
		wp_enqueue_script( 'komplian-' . $kind . '-embed', untrailingslashit( KOMPLIAN_APP_URL ) . '/' . self::KINDS[ $kind ]['script'], array(), null, array( 'in_footer' => true, 'strategy' => 'async' ) ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Komplian serves the current script; a version would pin an old one in caches.
	}

	/**
	 * Shortcodes and blocks.
	 */
	public static function register() {
		add_shortcode( 'komplian_form', array( __CLASS__, 'form_shortcode' ) );
		add_shortcode( 'komplian_calendar', array( __CLASS__, 'calendar_shortcode' ) );

		wp_register_script(
			'komplian-editor',
			KOMPLIAN_URL . 'assets/editor.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ),
			KOMPLIAN_VERSION,
			true
		);
		wp_set_script_translations( 'komplian-editor', 'komplian-sales-os-connector' );

		foreach ( array_keys( self::KINDS ) as $kind ) {
			register_block_type(
				KOMPLIAN_DIR . 'blocks/' . $kind,
				array(
					'render_callback' => function ( $attributes ) use ( $kind ) {
						return self::render(
							$kind,
							isset( $attributes['slug'] ) ? $attributes['slug'] : '',
							isset( $attributes['display'] ) ? $attributes['display'] : 'inline',
							isset( $attributes['label'] ) ? $attributes['label'] : ''
						);
					},
				)
			);
		}
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_data' ) );
	}

	/**
	 * What the editor's blocks offer: the workspace's forms and calendar links.
	 */
	public static function editor_data() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		$snapshot = Komplian_Connection::snapshot();
		$data     = array(
			'connected'   => (bool) Komplian_Connection::get(),
			'settingsUrl' => current_user_can( 'manage_options' ) ? Komplian_Connection::page_url() : '',
			'forms'       => $snapshot ? $snapshot['forms'] : array(),
			'calendars'   => $snapshot ? $snapshot['calendars'] : array(),
		);
		$connection = Komplian_Connection::get();
		if ( $connection && ! empty( $connection['workspace_slug'] ) ) {
			// Where the editor previews a chosen form or calendar: the page Komplian serves for it.
			$base             = untrailingslashit( KOMPLIAN_APP_URL );
			$workspace        = rawurlencode( $connection['workspace_slug'] );
			$data['preview']  = array(
				'form'     => $base . self::KINDS['form']['path'] . $workspace . '/',
				'calendar' => $base . self::KINDS['calendar']['path'] . $workspace . '/',
			);
			$data['language'] = self::page_language();
		}
		wp_add_inline_script( 'komplian-editor', 'window.komplianEditor = ' . wp_json_encode( $data ) . ';', 'before' );
	}

	/**
	 * [komplian_form slug="contacto" display="inline|button" label="Contact us"].
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function form_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'slug'    => '',
				'display' => 'inline',
				'label'   => '',
			),
			$atts,
			'komplian_form'
		);
		return self::render( 'form', $atts['slug'], $atts['display'], $atts['label'] );
	}

	/**
	 * [komplian_calendar slug="primera-visita" display="inline|button" label="Book"].
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function calendar_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'slug'    => '',
				'display' => 'inline',
				'label'   => '',
			),
			$atts,
			'komplian_calendar'
		);
		return self::render( 'calendar', $atts['slug'], $atts['display'], $atts['label'] );
	}

	/**
	 * The public address of a form or a calendar link of the connected workspace.
	 *
	 * @param string $kind form or calendar.
	 * @param string $slug Its slug.
	 * @return string '' when the site is not connected.
	 */
	public static function public_url( $kind, $slug ) {
		$connection = Komplian_Connection::get();
		$slug       = sanitize_title( $slug );
		if ( ! $connection || '' === $slug || empty( $connection['workspace_slug'] ) || ! isset( self::KINDS[ $kind ] ) ) {
			return '';
		}
		return untrailingslashit( KOMPLIAN_APP_URL ) . self::KINDS[ $kind ]['path'] . rawurlencode( $connection['workspace_slug'] ) . '/' . rawurlencode( $slug );
	}

	/**
	 * The tag for one form or calendar link: inline, or a button that opens it over the page.
	 *
	 * @param string $kind    form or calendar.
	 * @param string $slug    Its slug.
	 * @param string $display inline or button.
	 * @param string $label   The button's text.
	 * @return string
	 */
	public static function render( $kind, $slug, $display, $label ) {
		$url = self::public_url( $kind, $slug );
		if ( '' === $url ) {
			// Nothing to show a visitor; an editor sees why in the block.
			return '';
		}
		$meta = self::KINDS[ $kind ];
		self::enqueue( $kind );
		$language = self::page_language();
		if ( $language ) {
			// The page's language, as the chat gets it: Komplian's page opens in it unless the visitor chose one.
			$url = add_query_arg( 'kp_lang', $language, $url );
		}

		if ( 'button' === $display ) {
			$label = '' !== trim( (string) $label ) ? $label : ( 'form' === $kind ? __( 'Contact us', 'komplian-sales-os-connector' ) : __( 'Book a time', 'komplian-sales-os-connector' ) );
			return sprintf(
				'<div class="wp-block-button komplian-embed komplian-embed--button"><button type="button" class="wp-block-button__link wp-element-button" %1$s-popup="%2$s">%3$s</button></div>',
				esc_attr( $meta['attr'] ),
				esc_url( $url ),
				esc_html( $label )
			);
		}
		return sprintf(
			'<div class="komplian-embed komplian-embed--inline" %1$s="%2$s"></div>',
			esc_attr( $meta['attr'] ),
			esc_url( $url )
		);
	}

	/**
	 * The chat and the website button on every page, when the administrator turned it on.
	 */
	public static function sitewide_chat() {
		if ( ! Komplian_Connection::settings()['chat_sitewide'] ) {
			return;
		}
		$snapshot = Komplian_Connection::snapshot();
		if ( ! $snapshot || empty( $snapshot['chat']['widget_id'] ) ) {
			return;
		}
		wp_enqueue_script( 'komplian-widget', untrailingslashit( KOMPLIAN_PUBLIC_API_URL ) . '/widget.js', array(), null, array( 'in_footer' => true, 'strategy' => 'async' ) ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Komplian serves the current widget.
	}

	/**
	 * widget.js reads its id and the page's language from its own tag.
	 *
	 * @param string $tag    The script tag.
	 * @param string $handle Its handle.
	 * @return string
	 */
	public static function chat_tag( $tag, $handle ) {
		if ( 'komplian-widget' !== $handle ) {
			return $tag;
		}
		$snapshot = Komplian_Connection::snapshot();
		if ( ! $snapshot || empty( $snapshot['chat']['widget_id'] ) ) {
			return $tag;
		}
		$language = self::page_language();
		$extra    = sprintf( ' data-widget-id="%s"', esc_attr( $snapshot['chat']['widget_id'] ) );
		if ( $language ) {
			$extra .= sprintf( ' data-language="%s"', esc_attr( $language ) );
		}
		return preg_replace( '/<script\b/', '<script' . $extra, $tag, 1 );
	}

	/**
	 * The language of the page being drawn, when Komplian speaks it. On a site in
	 * several languages (Polylang, WPML) it is each page's own: they set the locale.
	 *
	 * @return string es, en, or '' for any other.
	 */
	public static function page_language() {
		$language = strtolower( substr( get_locale(), 0, 2 ) );
		return in_array( $language, array( 'es', 'en' ), true ) ? $language : '';
	}
}
