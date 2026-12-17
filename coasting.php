<?php
/**
 * Plugin Name:       Coasting - AI Chat, Help Desk and Shared Inbox
 * Description:       Adds the Coasting chat to your site. Visitors get answers drawn from your own help pages, and anything the AI cannot answer lands in your team's shared inbox.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Coasting
 * Author URI:        https://coasting.app/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       coasting
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'COASTING_VERSION', '1.0.0' );
define( 'COASTING_BASE_URL', 'https://coasting.app' );
define( 'COASTING_OPTION', 'coasting_settings' );

/**
 * Saved settings with defaults. The credit is OFF unless the site owner ticks it
 * (plugin guideline 10).
 *
 * @return array{workspace: string, credit: bool}
 */
function coasting_get_settings() {
	$saved = get_option( COASTING_OPTION, array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return array(
		'workspace' => isset( $saved['workspace'] ) ? (string) $saved['workspace'] : '',
		'credit'    => ! empty( $saved['credit'] ),
	);
}

/**
 * Workspace names on Coasting are lowercase letters, digits and hyphens.
 *
 * @param string $value Raw input.
 * @return string Clean slug, or '' when nothing usable is left.
 */
function coasting_clean_workspace( $value ) {
	$value = strtolower( trim( (string) $value ) );
	// Accept a pasted snippet or URL too: pull the slug out of data-workspace="...".
	if ( preg_match( '/data-workspace=["\']?([a-z0-9-]+)/', $value, $m ) ) {
		$value = $m[1];
	}
	$value = preg_replace( '/[^a-z0-9-]/', '', $value );
	return substr( $value, 0, 64 );
}

/**
 * Settings API sanitizer.
 *
 * @param mixed $input Posted values.
 * @return array
 */
function coasting_sanitize_settings( $input ) {
	$input = is_array( $input ) ? $input : array();
	return array(
		'workspace' => coasting_clean_workspace( isset( $input['workspace'] ) ? $input['workspace'] : '' ),
		'credit'    => ! empty( $input['credit'] ),
	);
}

add_action(
	'admin_init',
	function () {
		register_setting(
			'coasting',
			COASTING_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'coasting_sanitize_settings',
				'default'           => array(
					'workspace' => '',
					'credit'    => false,
				),
			)
		);
	}
);

add_action(
	'admin_menu',
	function () {
		add_options_page(
			__( 'Coasting', 'coasting' ),
			__( 'Coasting', 'coasting' ),
			'manage_options',
			'coasting',
			'coasting_render_settings_page'
		);
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	function ( $links ) {
		$url = admin_url( 'options-general.php?page=coasting' );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'coasting' ) . '</a>' );
		return $links;
	}
);

/**
 * Link to sign up, with this site's address so the team can import its pages.
 *
 * @return string
 */
function coasting_register_url() {
	return add_query_arg(
		array(
			'utm_source' => 'wordpress',
			'site'       => rawurlencode( home_url( '/' ) ),
		),
		COASTING_BASE_URL . '/register'
	);
}

/**
 * Settings > Coasting.
 */
function coasting_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s = coasting_get_settings();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Coasting', 'coasting' ); ?></h1>

		<?php if ( '' === $s['workspace'] ) : ?>
			<div class="notice notice-info inline">
				<p><strong><?php esc_html_e( 'Step 1: create your free Coasting account.', 'coasting' ); ?></strong>
				<?php esc_html_e( 'Coasting reads the pages on this site and answers your visitors from them. Questions it cannot answer go to your team inbox.', 'coasting' ); ?></p>
				<p><a class="button button-primary" href="<?php echo esc_url( coasting_register_url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Create free account', 'coasting' ); ?></a></p>
				<p><?php esc_html_e( 'Step 2: paste your workspace name below. It is on your Chat Widget page in Coasting:', 'coasting' ); ?>
				<a href="<?php echo esc_url( COASTING_BASE_URL . '/widget' ); ?>" target="_blank" rel="noopener">coasting.app/widget</a></p>
			</div>
		<?php else : ?>
			<div class="notice notice-success inline">
				<p><?php esc_html_e( 'The chat is on. Open your site in a new tab to see it.', 'coasting' ); ?>
				<a href="<?php echo esc_url( COASTING_BASE_URL . '/conversations' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open your Coasting inbox', 'coasting' ); ?></a></p>
			</div>
		<?php endif; ?>

		<form method="post" action="options.php">
			<?php settings_fields( 'coasting' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="coasting-workspace"><?php esc_html_e( 'Workspace name', 'coasting' ); ?></label></th>
					<td>
						<input name="<?php echo esc_attr( COASTING_OPTION ); ?>[workspace]" id="coasting-workspace" type="text" class="regular-text" value="<?php echo esc_attr( $s['workspace'] ); ?>" placeholder="your-team" />
						<p class="description"><?php esc_html_e( 'Leave empty to turn the chat off. You can also paste the whole snippet from Coasting.', 'coasting' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Credit', 'coasting' ); ?></th>
					<td>
						<label><input name="<?php echo esc_attr( COASTING_OPTION ); ?>[credit]" type="checkbox" value="1" <?php checked( $s['credit'] ); ?> />
						<?php esc_html_e( 'Show a small "Powered by Coasting" link under the chat', 'coasting' ); ?></label>
						<p class="description"><?php esc_html_e( 'Off unless you turn it on.', 'coasting' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>

		<p class="description">
			<?php esc_html_e( 'When a workspace name is set, every page of this site loads widget.js from coasting.app, and visitor chats are sent there.', 'coasting' ); ?>
			<a href="<?php echo esc_url( COASTING_BASE_URL . '/privacy' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Privacy', 'coasting' ); ?></a> -
			<a href="<?php echo esc_url( COASTING_BASE_URL . '/terms' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Terms', 'coasting' ); ?></a>
		</p>
	</div>
	<?php
}

/*
 * Load the chat on the public site. Nothing loads until a workspace name is saved
 * (plugin guideline 7: no calls to an outside service without the owner's say-so).
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		$s = coasting_get_settings();
		if ( '' === $s['workspace'] ) {
			return;
		}
		wp_enqueue_script(
			'coasting-widget',
			COASTING_BASE_URL . '/static/js/widget.js',
			array(),
			COASTING_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
	}
);

add_filter(
	'script_loader_tag',
	function ( $tag, $handle ) {
		if ( 'coasting-widget' !== $handle ) {
			return $tag;
		}
		$s     = coasting_get_settings();
		$attrs = ' data-workspace="' . esc_attr( $s['workspace'] ) . '"';
		if ( ! $s['credit'] ) {
			$attrs .= ' data-credit="off"';
		}
		return str_replace( '<script ', '<script' . $attrs . ' ', $tag );
	},
	10,
	2
);
