<?php
/**
 * Settings → Komplian.
 *
 * @package Komplian
 */

defined( 'ABSPATH' ) || exit;

/**
 * The settings page.
 */
class Komplian_Admin {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'styles' ) );
		add_action( 'admin_notices', array( __CLASS__, 'invite_to_connect' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( KOMPLIAN_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * The menu entry.
	 */
	public static function menu() {
		add_options_page( 'Komplian', 'Komplian', 'manage_options', 'komplian', array( __CLASS__, 'page' ) );
	}

	/**
	 * «Settings» next to the plugin in the plugins list.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		array_unshift( $links, sprintf( '<a href="%s">%s</a>', esc_url( Komplian_Connection::page_url() ), esc_html__( 'Settings', 'komplian' ) ) );
		return $links;
	}

	/**
	 * The one setting saved through options.php: the chat on every page.
	 */
	public static function settings() {
		register_setting(
			'komplian',
			Komplian_Connection::SETTINGS,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * Keeps the role chosen at connection and takes the chat switch from the form.
	 *
	 * @param mixed $input Submitted value.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$current = Komplian_Connection::settings();
		$input   = is_array( $input ) ? $input : array();
		return array(
			'chat_sitewide' => ! empty( $input['chat_sitewide'] ),
			'role'          => isset( $input['role'] ) && in_array( $input['role'], Komplian_Service_User::ALLOWED_ROLES, true ) ? $input['role'] : $current['role'],
		);
	}

	/**
	 * The page's styles, only on this page.
	 *
	 * @param string $hook The admin page.
	 */
	public static function styles( $hook ) {
		if ( 'settings_page_komplian' === $hook ) {
			wp_enqueue_style( 'komplian-admin', KOMPLIAN_URL . 'assets/admin.css', array(), KOMPLIAN_VERSION );
			wp_enqueue_script( 'komplian-connect', KOMPLIAN_URL . 'assets/connect.js', array(), KOMPLIAN_VERSION, true );
			wp_localize_script( 'komplian-connect', 'komplianConnect', array( 'waiting' => __( 'Finish in the Komplian window…', 'komplian' ) ) );
		}
	}

	/**
	 * Just activated and not connected: says what to do next, where people look after activating
	 * (the dashboard and the plugins screen), until the site is connected.
	 */
	public static function invite_to_connect() {
		if ( ! current_user_can( 'manage_options' ) || Komplian_Connection::get() ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) ) {
			return;
		}
		printf(
			'<div class="notice notice-info"><p><strong>%1$s</strong> %2$s</p><p><a class="button button-primary" href="%3$s">%4$s</a></p></div>',
			esc_html__( 'Komplian is installed.', 'komplian' ),
			esc_html__( 'Connect this site to your Komplian workspace to show your chat, forms and calendars, and to publish Kai\'s articles here.', 'komplian' ),
			esc_url( Komplian_Connection::page_url() ),
			esc_html__( 'Connect with Komplian', 'komplian' )
		);
	}

	/**
	 * A notice after connecting, disconnecting or failing.
	 */
	private static function notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks which message to show.
		$key      = isset( $_GET['komplian_notice'] ) ? sanitize_key( wp_unslash( $_GET['komplian_notice'] ) ) : '';
		$messages = array(
			'connected'           => array( 'success', __( 'Your site is connected to Komplian.', 'komplian' ) ),
			'disconnected'        => array( 'success', __( 'Your site is disconnected from Komplian. Your posts stay where they are.', 'komplian' ) ),
			'refreshed'           => array( 'success', __( 'Read again from Komplian.', 'komplian' ) ),
			'expired'             => array( 'error', __( 'That connection expired or was started by somebody else. Start it again.', 'komplian' ) ),
			'failed'              => array( 'error', __( 'Komplian could not finish the connection. Try again in a moment.', 'komplian' ) ),
			'disconnected_remote' => array( 'warning', __( 'This site was disconnected from Komplian.', 'komplian' ) ),
		);
		if ( isset( $messages[ $key ] ) ) {
			printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $messages[ $key ][0] ), esc_html( $messages[ $key ][1] ) );
		}
	}

	/**
	 * Why the blog was not connected, in a sentence.
	 *
	 * @param string $reason Reason key.
	 * @return string
	 */
	private static function blog_reason( $reason ) {
		$reasons = array(
			'app_passwords_off' => __( 'Application passwords are off on this site (a security plugin or your host turned them off, or the site is not on https), so Komplian cannot publish here. Everything else works.', 'komplian' ),
			'administrator'     => __( 'The Komplian user had become an administrator, so Komplian refused it. Connect again: it will be an Author.', 'komplian' ),
			'cannot_publish'    => __( 'The Komplian user cannot publish posts or upload images here.', 'komplian' ),
			'other_blog'        => __( 'Your workspace already publishes on another blog. Disconnect that one in Komplian (Social → Your blog) and connect again.', 'komplian' ),
			'refused'           => __( 'Komplian could not sign in to this site with the Komplian user. Your host may block the Authorization header.', 'komplian' ),
			'unreachable'       => __( 'Komplian could not reach this site from the internet.', 'komplian' ),
		);
		return isset( $reasons[ $reason ] ) ? $reasons[ $reason ] : __( 'Komplian does not publish on this blog.', 'komplian' );
	}

	/**
	 * The page.
	 */
	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$connection = Komplian_Connection::get();
		echo '<div class="wrap komplian">';
		echo '<h1>Komplian</h1>';
		self::notice();
		if ( $connection ) {
			self::connected( $connection );
		} else {
			self::not_connected();
		}
		echo '</div>';
	}

	/**
	 * Before connecting.
	 */
	private static function not_connected() {
		$settings = Komplian_Connection::settings();
		?>
		<div class="komplian-card">
			<h2><?php esc_html_e( 'Connect this site to Komplian', 'komplian' ); ?></h2>
			<p><?php esc_html_e( 'Komplian opens in a small window over this page: sign in, or create your account, and choose the workspace. Then:', 'komplian' ); ?></p>
			<ul class="komplian-list">
				<li><?php esc_html_e( 'Your AI chat and website button can show on every page.', 'komplian' ); ?></li>
				<li><?php esc_html_e( 'Your forms and booking calendars become blocks and shortcodes.', 'komplian' ); ?></li>
				<li><?php esc_html_e( 'The articles you approve in Komplian are published here, with their SEO title and description in Yoast SEO or Rank Math.', 'komplian' ); ?></li>
			</ul>
			<form id="komplian-connect-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="komplian_connect" />
				<?php wp_nonce_field( 'komplian_connect' ); ?>
				<fieldset class="komplian-role">
					<legend><?php esc_html_e( 'Komplian publishes as a user of its own, called Komplian. Its role:', 'komplian' ); ?></legend>
					<label><input type="radio" name="komplian_role" value="author" <?php checked( 'author', $settings['role'] ); ?> /> <?php esc_html_e( 'Author: publishes and edits only its own posts (recommended)', 'komplian' ); ?></label><br />
					<label><input type="radio" name="komplian_role" value="editor" <?php checked( 'editor', $settings['role'] ); ?> /> <?php esc_html_e( 'Editor: can also edit other people\'s posts', 'komplian' ); ?></label>
					<p class="description"><?php esc_html_e( 'On a single site WordPress lets an Editor publish any HTML, scripts included (the unfiltered_html capability). Choose Editor only if Komplian must edit other people\'s posts.', 'komplian' ); ?></p>
					<p class="description"><?php esc_html_e( 'Never an administrator. The Komplian user cannot log in: Komplian uses it only through an application password, which you can revoke here or in its profile.', 'komplian' ); ?></p>
				</fieldset>
				<?php submit_button( __( 'Connect with Komplian', 'komplian' ), 'primary', 'submit', false ); ?>
				<p id="komplian-connect-waiting" class="description" hidden>
					<?php esc_html_e( 'Komplian opened in a small window: sign in, or create your account there, and approve. This page updates by itself.', 'komplian' ); ?>
					<a href="#" id="komplian-connect-reopen"><?php esc_html_e( 'Show the window', 'komplian' ); ?></a>
				</p>
			</form>
		</div>
		<?php
	}

	/**
	 * Once connected.
	 *
	 * @param array $connection The connection.
	 */
	private static function connected( $connection ) {
		$snapshot = Komplian_Connection::snapshot();
		$settings = Komplian_Connection::settings();
		$app      = untrailingslashit( KOMPLIAN_APP_URL ) . '/w/' . rawurlencode( $connection['workspace_slug'] );
		$blog     = isset( $connection['blog'] ) ? $connection['blog'] : array( 'connected' => false, 'reason' => '' );
		?>
		<div class="komplian-card">
			<p class="komplian-status"><span class="komplian-dot"></span>
				<?php
				/* translators: %s: the Komplian workspace's name. */
				printf( esc_html__( 'Connected to %s', 'komplian' ), '<strong>' . esc_html( $connection['workspace_name'] ) . '</strong>' );
				?>
			</p>
			<p><a href="<?php echo esc_url( $app ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open Komplian', 'komplian' ); ?></a></p>
		</div>

		<div class="komplian-card">
			<h2><?php esc_html_e( 'Chat and website button', 'komplian' ); ?></h2>
			<?php if ( ! $snapshot || empty( $snapshot['chat'] ) ) : ?>
				<p><?php esc_html_e( 'Your workspace has not published its chat or its website button yet. Do it in Komplian, in the AI agent\'s Widget Studio.', 'komplian' ); ?></p>
			<?php else : ?>
				<form method="post" action="options.php">
					<?php settings_fields( 'komplian' ); ?>
					<input type="hidden" name="<?php echo esc_attr( Komplian_Connection::SETTINGS ); ?>[role]" value="<?php echo esc_attr( $settings['role'] ); ?>" />
					<label><input type="checkbox" name="<?php echo esc_attr( Komplian_Connection::SETTINGS ); ?>[chat_sitewide]" value="1" <?php checked( $settings['chat_sitewide'] ); ?> />
						<?php
						echo esc_html(
							$snapshot['chat']['published']
								? __( 'Show the chat and the website button on every page', 'komplian' )
								: __( 'Show the website button on every page', 'komplian' )
						);
						?>
					</label>
					<p class="description"><?php esc_html_e( 'What the button offers (chat, calendar, form, WhatsApp…) is chosen in Komplian, in Widget Studio.', 'komplian' ); ?></p>
					<?php if ( ! $snapshot['chat']['allowed_here'] ) : ?>
						<p class="komplian-warning"><?php esc_html_e( 'Your chat only answers on the domains listed in Widget Studio, and this site is not one of them. Add it there.', 'komplian' ); ?></p>
					<?php endif; ?>
					<?php submit_button( __( 'Save', 'komplian' ), 'secondary', 'submit', false ); ?>
				</form>
			<?php endif; ?>
		</div>

		<div class="komplian-card">
			<h2><?php esc_html_e( 'Forms and calendars', 'komplian' ); ?></h2>
			<p><?php esc_html_e( 'In the block editor, add the «Komplian form» or «Komplian calendar» block. In other editors and page builders, use a shortcode:', 'komplian' ); ?></p>
			<?php self::embed_list( $snapshot ? $snapshot['forms'] : array(), 'komplian_form', __( 'No published forms yet.', 'komplian' ) ); ?>
			<?php self::embed_list( $snapshot ? $snapshot['calendars'] : array(), 'komplian_calendar', __( 'No booking calendars yet.', 'komplian' ) ); ?>
			<p class="description"><?php esc_html_e( 'Add display="button" label="…" to show a button that opens it over the page.', 'komplian' ); ?></p>
		</div>

		<div class="komplian-card">
			<h2><?php esc_html_e( 'Blog', 'komplian' ); ?></h2>
			<?php if ( ! empty( $blog['connected'] ) ) : ?>
				<p><?php esc_html_e( 'The articles you approve in Komplian (Social → Your blog) are published here by the Komplian user.', 'komplian' ); ?></p>
				<p>
					<?php
					$seo = Komplian_Connection::seo_plugin();
					echo esc_html(
						'none' === $seo
							? __( 'Install Yoast SEO or Rank Math and each article also gets its SEO title and description.', 'komplian' )
							: __( 'Each article also gets its SEO title and description in your SEO plugin.', 'komplian' )
					);
					?>
				</p>
				<?php if ( Komplian_Connection::rank_math_needs_setup() ) : ?>
					<p class="komplian-warning">
						<?php esc_html_e( 'Rank Math is not set up yet, so your pages show no SEO title or description, not even the ones Komplian writes. Finish its setup wizard (connect a Rank Math account or skip that step) and they will show.', 'komplian' ); ?>
						<?php if ( current_user_can( 'manage_options' ) ) : ?>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=rank-math-registration' ) ); ?>"><?php esc_html_e( 'Open the Rank Math wizard', 'komplian' ); ?></a>
						<?php endif; ?>
					</p>
				<?php endif; ?>
			<?php else : ?>
				<p><?php echo esc_html( self::blog_reason( isset( $blog['reason'] ) ? $blog['reason'] : '' ) ); ?></p>
			<?php endif; ?>
		</div>

		<?php if ( class_exists( 'WooCommerce' ) ) : ?>
			<div class="komplian-card">
				<h2><?php esc_html_e( 'Shop', 'komplian' ); ?></h2>
				<p><?php esc_html_e( 'Connect WooCommerce in Komplian (Integrations → WooCommerce) and the AI agent answers about your products and orders.', 'komplian' ); ?></p>
				<p><a href="<?php echo esc_url( $app . '/integrations/woocommerce' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Connect the shop in Komplian', 'komplian' ); ?></a></p>
			</div>
		<?php endif; ?>

		<div class="komplian-actions">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="komplian_refresh" />
				<?php wp_nonce_field( 'komplian_refresh' ); ?>
				<?php submit_button( __( 'Read again from Komplian', 'komplian' ), 'secondary', 'submit', false ); ?>
			</form>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return window.confirm(<?php echo esc_attr( wp_json_encode( __( 'Disconnect this site from Komplian? Your posts stay where they are.', 'komplian' ) ) ); ?>);">
				<input type="hidden" name="action" value="komplian_disconnect" />
				<?php wp_nonce_field( 'komplian_disconnect' ); ?>
				<?php submit_button( __( 'Disconnect', 'komplian' ), 'delete', 'submit', false ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * One list of shortcodes.
	 *
	 * @param array  $items     Forms or calendars.
	 * @param string $shortcode Its shortcode.
	 * @param string $empty     What to say when there are none.
	 */
	private static function embed_list( $items, $shortcode, $empty ) {
		if ( ! $items ) {
			echo '<p class="description">' . esc_html( $empty ) . '</p>';
			return;
		}
		echo '<table class="widefat striped komplian-embeds"><tbody>';
		foreach ( $items as $item ) {
			printf(
				'<tr><td>%1$s</td><td><code>[%2$s slug="%3$s"]</code></td></tr>',
				esc_html( $item['label'] ),
				esc_html( $shortcode ),
				esc_html( $item['slug'] )
			);
		}
		echo '</tbody></table>';
	}
}
