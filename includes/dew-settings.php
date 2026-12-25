<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', 'dew_add_admin_menu' );
function dew_add_admin_menu() {
	add_options_page( __( 'Dew Settings', 'user-registration-and-login' ), __( 'Dew Settings', 'user-registration-and-login' ), 'manage_options', 'dew-settings', 'dew_options_page' );
}

add_action( 'admin_init', 'dew_settings_init' );
function dew_settings_init() {
	// a plain callback (not an args array) keeps this working on WordPress < 4.7
	register_setting( 'dewPlugin', 'dew_settings', 'dew_sanitize_settings' );
	add_settings_section(
		'dew_dewPlugin_section',
		'',
		'dew_settings_section_callback',
		'dewPlugin'
	);

	add_settings_field(
		'dew_select_field_0',
		__( 'After Register Redirect Page', 'user-registration-and-login' ),
		'dew_select_field_0_render',
		'dewPlugin',
		'dew_dewPlugin_section',
		array( 'label_for' => 'dew_select_field_0', 'class' => 'dew-select' )
	);

	add_settings_field(
		'dew_select_field_1',
		__( 'After Login Redirect Page', 'user-registration-and-login' ),
		'dew_select_field_1_render',
		'dewPlugin',
		'dew_dewPlugin_section',
		array( 'label_for' => 'dew_select_field_1', 'class' => 'dew-select' )
	);

	add_settings_field(
		'dew_select_field_2',
		__( 'Registration Link on Login Page', 'user-registration-and-login' ),
		'dew_select_field_2_render',
		'dewPlugin',
		'dew_dewPlugin_section',
		array( 'label_for' => 'dew_select_field_2', 'class' => 'dew-select' )
	);
}

// keep only the known fields, each as a page ID string ('' when no page is chosen)
function dew_sanitize_settings( $input ) {
	$clean = array();
	foreach ( array( 'dew_select_field_0', 'dew_select_field_1', 'dew_select_field_2' ) as $field ) {
		$page_id = isset( $input[ $field ] ) ? absint( $input[ $field ] ) : 0;
		$clean[ $field ] = $page_id ? (string) $page_id : '';
	}
	return $clean;
}

function dew_select_field_0_render() {
	dew_page_select_render( 'dew_select_field_0' );
}

function dew_select_field_1_render() {
	dew_page_select_render( 'dew_select_field_1' );
}

function dew_select_field_2_render() {
	dew_page_select_render( 'dew_select_field_2' );
}

// dropdown of published pages for one of the dew_settings fields
function dew_page_select_render( $field ) {
	$options = get_option( 'dew_settings' );
	// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- 'echo' => 0 returns the markup; core escapes name and id.
	$dropdown = wp_dropdown_pages( array(
		'name'              => 'dew_settings[' . $field . ']',
		'id'                => $field,
		'selected'          => isset( $options[ $field ] ) ? absint( $options[ $field ] ) : 0,
		'show_option_none'  => esc_html__( 'Select Page', 'user-registration-and-login' ), // core prints this text unescaped
		'option_none_value' => '',
		'echo'              => 0,
	) );
	// phpcs:enable

	// wp_dropdown_pages() returns nothing when the site has no published pages
	if ( '' === $dropdown ) {
		$dropdown = '<select name="' . esc_attr( 'dew_settings[' . $field . ']' ) . '" id="' . esc_attr( $field ) . '"><option value="">' . esc_html__( 'Select Page', 'user-registration-and-login' ) . '</option></select>';
	}

	echo $dropdown; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup built and escaped by wp_dropdown_pages() or above.
}

function dew_settings_section_callback() {
}

function dew_options_page() {
	$tabs = array(
		'general'    => __( 'General', 'user-registration-and-login' ),
		'shortcodes' => __( 'Shortcodes', 'user-registration-and-login' ),
	);
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only selects which tab to display.
	$current = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';
	if ( ! isset( $tabs[ $current ] ) ) {
		$current = 'general';
	}
	?>
	<div class="wrap">
	<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
	<form action='options.php' method='post'>
		<nav class="nav-tab-wrapper ur-nav-tab-wrapper">
			<?php foreach( $tabs as $tab => $name ){
				$class = ( $tab === $current ) ? ' nav-tab-active' : '';
				echo '<a class="nav-tab' . esc_attr( $class ) . '" href="' . esc_url( admin_url( 'options-general.php?page=dew-settings&tab=' . $tab ) ) . '">' . esc_html( $name ) . '</a>';
			} ?>
		</nav>
		<h2><?php echo esc_html( $tabs[ $current ] ); ?></h2>
		<?php
		switch ( $current ){
			case 'general' :
				settings_fields( 'dewPlugin' );
				do_settings_sections( 'dewPlugin' );
				submit_button();
			break;
			case 'shortcodes' :
				?>
				<table class="form-table" role="presentation"><tbody>
					<tr class="dew-text"><th scope="row"><label for="registration_shortcode"><?php esc_html_e( 'Registration Shortcode', 'user-registration-and-login' ); ?></label></th><td><input type="text" name="registration_shortcode" id="registration_shortcode" value="[dew_register_form]" readonly></td></tr>
					<tr class="dew-text"><th scope="row"><label for="login_shortcode"><?php esc_html_e( 'Login Shortcode', 'user-registration-and-login' ); ?></label></th><td><input type="text" name="login_shortcode" id="login_shortcode" value="[dew_signin_form]" readonly></td></tr>
					<tr class="dew-text"><th scope="row"><label for="profile_shortcode"><?php esc_html_e( 'Profile Shortcode', 'user-registration-and-login' ); ?></label></th><td><input type="text" name="profile_shortcode" id="profile_shortcode" value="[dew_profile_form]" readonly></td></tr>
				</tbody></table>
				<?php
			break;
		}
		?>
	</form>
	</div>
	<?php
}
