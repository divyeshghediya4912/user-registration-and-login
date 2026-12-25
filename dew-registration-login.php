<?php
/**
 * Plugin Name: User Registration and Login - AJAX Login & Registration Forms
 * Description: AJAX login, registration and profile forms for your site's front end, added with shortcodes.
 * Version: 1.1.3
 * Plugin URI: http://dewtechnolab.com/portfolio/
 * Author: Dew Technolab
 * Author URI: http://dewtechnolab.com/
 * Requires at least: 4.5
 * Requires PHP: 7.4
 * Text Domain: user-registration-and-login
 * License: GPLv3 or later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
**/

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class dew_registration_login {

	// Asset version, used to bust browser caches when the plugin's CSS/JS change
	const VERSION = '1.1.3';

	// Where the review request and the plugins-screen link send people
	const REVIEW_URL = 'https://wordpress.org/support/plugin/user-registration-and-login/reviews/#new-post';

	// User meta holding a pending email change until the new address is confirmed
	const PENDING_EMAIL_META = '_dew_new_email';

	function __construct() {
		// Register the form assets; they are enqueued only where a form is rendered
		add_action( 'init', array( $this, 'dew_register_css' ) );
		// Load the form css in the <head> on pages that contain a form shortcode
		add_action( 'wp_enqueue_scripts', array( $this, 'dew_enqueue_css' ) );
		// Load our form css (fallback for forms rendered outside the post content)
		add_action( 'wp_footer', array( $this, 'dew_print_css' ) );
		// Handle the link that confirms an email change made in the profile form
		add_action( 'template_redirect', array( $this, 'dew_confirm_new_email' ) );
		// Enable the user with no privileges to run ajax_login() in AJAX
		add_action( 'wp_ajax_nopriv_ajaxlogin', array( $this, 'ajax_login' ) );
		// Enable the user with no privileges to run ajax_register() in AJAX
		add_action( 'wp_ajax_nopriv_ajaxregister', array( $this, 'ajax_register' ) );
		// Enable the user to run ajax_profile() in AJAX
		add_action( 'wp_ajax_ajaxprofile', array( $this, 'ajax_profile' ) );
		// Review request (on the plugin's settings page only) and plugins-screen link
		add_action( 'admin_notices', array( $this, 'review_notice' ) );
		add_action( 'admin_init', array( $this, 'handle_review_notice' ) );
		add_filter( 'plugin_row_meta', array( $this, 'plugin_row_meta' ), 10, 2 );
	}

	// asks administrators for a WordPress.org review on Settings > Dew Settings, two weeks after first use;
	// "Maybe later" hides it for 30 days, "Leave a review" and "I already did" hide it for good
	public function review_notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'settings_page_dew-settings' !== $screen->id || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$first_use = (int) get_option( 'dew_rl_installed_time' );
		if ( ! $first_use ) {
			add_option( 'dew_rl_installed_time', time(), '', false );
			return;
		}
		$state = get_option( 'dew_rl_review_notice' );
		if ( 'done' === $state || ( is_numeric( $state ) && time() < (int) $state ) || time() - $first_use < 14 * DAY_IN_SECONDS ) {
			return;
		}
		?>
		<div class="notice notice-info">
			<p><?php esc_html_e( 'Thanks for using User Registration and Login! If it helps your site, would you leave a review on WordPress.org? It takes a minute and helps other people find the plugin.', 'user-registration-and-login' ); ?></p>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( $this->review_action_url( 'review' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Leave a review', 'user-registration-and-login' ); ?></a>
				<a class="button" href="<?php echo esc_url( $this->review_action_url( 'later' ) ); ?>"><?php esc_html_e( 'Maybe later', 'user-registration-and-login' ); ?></a>
				<a href="<?php echo esc_url( $this->review_action_url( 'done' ) ); ?>"><?php esc_html_e( 'I already did', 'user-registration-and-login' ); ?></a>
			</p>
		</div>
		<?php
	}

	// nonce-protected link for the review notice buttons (review, later or done)
	private function review_action_url( $action ) {
		return wp_nonce_url( add_query_arg( 'dew_rl_review', $action ), 'dew_rl_review' );
	}

	// handles the review notice buttons
	public function handle_review_notice() {
		if ( empty( $_GET['dew_rl_review'] ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		check_admin_referer( 'dew_rl_review' );
		$action = sanitize_key( wp_unslash( $_GET['dew_rl_review'] ) );
		update_option( 'dew_rl_review_notice', 'later' === $action ? (string) ( time() + 30 * DAY_IN_SECONDS ) : 'done', false );
		if ( 'review' === $action ) {
			wp_redirect( self::REVIEW_URL ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- fixed WordPress.org address.
			exit;
		}
		wp_safe_redirect( remove_query_arg( array( 'dew_rl_review', '_wpnonce' ) ) );
		exit;
	}

	// review link under the plugin on the Plugins screen
	public function plugin_row_meta( $links, $file ) {
		if ( plugin_basename( __FILE__ ) === $file ) {
			$links[] = '<a href="' . esc_url( self::REVIEW_URL ) . '" target="_blank" rel="noopener">' . esc_html__( 'Leave a review', 'user-registration-and-login' ) . '</a>';
		}
		return $links;
	}

	// user registration login form
	public function dew_registration_form() {
	 
		// only show the registration form to non-logged-in members
		if(!is_user_logged_in()) {
	 
			global $dew_load_css;
	 
			// set this to true so the CSS is loaded
			$dew_load_css = true;
	 
			// check to make sure user registration is enabled
			$registration_enabled = get_option('users_can_register');
	 
			// only show the registration form if allowed
			if($registration_enabled) {
				$this->dew_enqueue_scripts();
				$output = $this->dew_registration_form_fields();
			} else {
				$output = __( 'User registration is not enabled', 'user-registration-and-login' );
			}
		} else {
			$output = $this->dew_logged_in_message();
		}
		return $output;
	}

	// user login form
	public function dew_login_form() {

		if(!is_user_logged_in()) {
	 
			global $dew_load_css;
	 
			// set this to true so the CSS is loaded
			$dew_load_css = true;

			$this->dew_enqueue_scripts();
			$output = $this->dew_login_form_fields();
		} else {
			$output = $this->dew_logged_in_message();
		}
		return $output;
	}

	// user profile login form
	public function dew_profile_form() {

		// only show the profile form to logged-in members
		if(is_user_logged_in()) {

			global $dew_load_css;

			// set this to true so the CSS is loaded
			$dew_load_css = true;

			$this->dew_enqueue_scripts();
			$output = $this->dew_profile_form_fields();
		} else {
			$output = '<p class="dew_notice">' . esc_html__( 'Please log in to edit your profile.', 'user-registration-and-login' )
				. ' <a href="' . esc_url( wp_login_url( get_permalink() ) ) . '">' . esc_html__( 'Log in', 'user-registration-and-login' ) . '</a></p>';
		}
		return $output;
	}

	// shown instead of the login/registration form to members who are already logged in
	public function dew_logged_in_message() {
		$current_user = wp_get_current_user();

		return '<p class="dew_notice">'
			/* translators: %s: user display name */
			. sprintf( esc_html__( 'You are already logged in as %s.', 'user-registration-and-login' ), esc_html( $current_user->display_name ) )
			. ' <a href="' . esc_url( wp_logout_url( get_permalink() ) ) . '">' . esc_html__( 'Log out', 'user-registration-and-login' ) . '</a></p>';
	}

	// registration form fields
	public function dew_registration_form_fields() {
		ob_start();
		// show any error messages after form submission
		$this->dew_show_error_messages(); ?>
		<form id="register" class="ajax-auth border-remove dew_form" action="register" method="post">
			<p class="status"></p>
			<?php wp_nonce_field('ajax-register-nonce', 'signonsecurity'); ?>
			<div class="row-colum">
				<div class="col-md-12-colum">
					<input id="firstname" type="text" name="firstname" autocomplete="given-name" class="required border-none" placeholder="<?php esc_attr_e( 'First Name *', 'user-registration-and-login' ); ?>">
				</div>
			</div>
			<div class="row-colum">
				<div class="col-md-12-colum">
					<input id="lastname" type="text" name="lastname" autocomplete="family-name" class="required border-none" placeholder="<?php esc_attr_e( 'Last Name *', 'user-registration-and-login' ); ?>">
				</div>
			</div>
			<div class="row-colum">
				<div class="col-md-12-colum">
					<input id="signonname" type="text" name="username" class="required border-none" placeholder="<?php esc_attr_e( 'Username *', 'user-registration-and-login' ); ?>">
				</div>
			</div>
			<div class="row-colum">
				<div class="col-md-12-colum">
					<input id="email" type="text" class="required email" name="email" autocomplete="username" placeholder="<?php esc_attr_e( 'Email *', 'user-registration-and-login' ); ?>">
				</div>
			</div>
			<div class="row-colum">
				<div class="col-md-12-colum">
					<input id="password" type="password" name="password" autocomplete="new-password" class="required border-none" placeholder="<?php esc_attr_e( 'Password *', 'user-registration-and-login' ); ?>">
				</div>
			</div>
			<div class="row-colum">
				<div class="col-md-12-colum">
					<input id="password2" type="password" name="password2" autocomplete="new-password" class="required border-none" placeholder="<?php esc_attr_e( 'Confirm Password *', 'user-registration-and-login' ); ?>">
				</div>
			</div>
			<div class="row-colum">
				<div class="col-md-12-colum">
					<input class="submit_button" type="submit" value="<?php esc_attr_e( 'Submit', 'user-registration-and-login' ); ?>">
				</div>
			</div>
		</form>
		<?php
		return ob_get_clean();
	}

	// login form fields
	function dew_login_form_fields() {
		ob_start();
		$options = get_option( 'dew_settings' );
		$dew_select_field_2 = isset($options['dew_select_field_2']) ? $options['dew_select_field_2'] : '';
		// show any error messages after form submission
		$this->dew_show_error_messages(); ?>
		<form id="login" class="ajax-auth login-main dew_form" action="login" method="post">
			<p class="status"></p>  
			<?php wp_nonce_field('ajax-login-nonce', 'security'); ?>
			<div class="row-colum-login"> 
				<div class="col-md-12-colum">
					<input id="username" type="text" class="required email" name="username" autocomplete="username" placeholder="<?php esc_attr_e( 'Email *', 'user-registration-and-login' ); ?>">
				</div>
			</div>
			<div class="row-colum-login">
				<div class="col-md-12-colum">
					<input id="password" type="password" class="required" name="password" autocomplete="current-password" placeholder="<?php esc_attr_e( 'Password *', 'user-registration-and-login' ); ?>">
				</div>
			</div>
			<input class="submit_button" type="submit" value="<?php esc_attr_e( 'Login', 'user-registration-and-login' ); ?>">
			<?php if(!empty($dew_select_field_2)) { ?>
			<div class="password-class">
				<a href="<?php echo esc_url( get_permalink($dew_select_field_2) ); ?>"><?php esc_html_e( 'Register', 'user-registration-and-login' ); ?></a>
			</div>
			<?php } ?>
			<div class="password-class">
				<a href="<?php echo esc_url( wp_lostpassword_url() ); ?>"><?php esc_html_e( 'Lost Password', 'user-registration-and-login' ); ?></a>
			</div>
		</form>
		<?php
		return ob_get_clean();
	}

	// profile form fields
	public function dew_profile_form_fields() {
		ob_start();
		// show any error messages after form submission
		$this->dew_show_error_messages();
		$current_user = wp_get_current_user();
		$email_status = $this->dew_email_change_status(); ?>
		<form id="profile" class="ajax-auth border-remove dew_form" action="profile" method="post">
			<p class="status"<?php echo $email_status ? ' style="display:block"' : ''; ?>><?php echo esc_html( $email_status ); ?></p>
			<?php wp_nonce_field('ajax-profile-nonce', 'signonsecurity'); ?>
			<div class="row-colum">
				<div class="col-md-12-colum">
					<input id="firstname" type="text" name="firstname" autocomplete="given-name" class="required border-none" placeholder="<?php esc_attr_e( 'First Name *', 'user-registration-and-login' ); ?>" value="<?php echo esc_attr( $current_user->user_firstname ); ?>">
				</div>
			</div>
			<div class="row-colum">
				<div class="col-md-12-colum">
					<input id="lastname" type="text" name="lastname" autocomplete="family-name" class="required border-none" placeholder="<?php esc_attr_e( 'Last Name *', 'user-registration-and-login' ); ?>" value="<?php echo esc_attr( $current_user->user_lastname ); ?>">
				</div>
			</div>
			<div class="row-colum">
				<div class="col-md-12-colum">
					<input id="email" type="text" class="required email" name="email" autocomplete="email" placeholder="<?php esc_attr_e( 'Email *', 'user-registration-and-login' ); ?>" value="<?php echo esc_attr( $current_user->user_email ); ?>">
				</div>
			</div>
			<div class="row-colum">
				<div class="col-md-12-colum">
					<input id="password" type="password" name="password" autocomplete="new-password" class="border-none" placeholder="<?php esc_attr_e( 'Password', 'user-registration-and-login' ); ?>">
				</div>
			</div>
			<div class="row-colum">
				<div class="col-md-12-colum">
					<input id="password2" type="password" name="password2" autocomplete="new-password" class="border-none" placeholder="<?php esc_attr_e( 'Confirm Password', 'user-registration-and-login' ); ?>">
				</div>
			</div>
			<div class="row-colum">
				<div class="col-md-12-colum">
					<input class="submit_button" type="submit" value="<?php esc_attr_e( 'Submit', 'user-registration-and-login' ); ?>">
				</div>
			</div>
		</form>
		<?php
		return ob_get_clean();
	}

	// used for tracking error messages
	function dew_errors(){
		static $wp_error; // Will hold global variable safely
		return isset($wp_error) ? $wp_error : ($wp_error = new WP_Error(null, null, null));
	}

	// displays error messages from form submissions
	function dew_show_error_messages() {
		if($codes = $this->dew_errors()->get_error_codes()) {
			echo '<div class="dew_errors">';
				// Loop error codes and display errors
			   foreach($codes as $code){
					$message = $this->dew_errors()->get_error_message($code);
					echo '<span class="error"><strong>' . esc_html__( 'Error', 'user-registration-and-login' ) . '</strong>: ' . wp_kses_post( $message ) . '</span><br/>';
				}
			echo '</div>';
		}
	}

	// register our form css and scripts (enqueued by dew_enqueue_scripts() when a form is rendered)
	function dew_register_css() {
		wp_register_style('dew-form-css', plugin_dir_url( __FILE__ ) . 'css/forms.css', array(), self::VERSION);

		wp_register_script('validate-script', plugin_dir_url( __FILE__ ) . 'js/jquery.validate.js', array('jquery'), '1.22.1', true );

		wp_register_script('ajax-auth-script', plugin_dir_url( __FILE__ ) . 'js/ajax-auth-script.js', array('jquery', 'validate-script'), self::VERSION, true );
	}

	// enqueue the form css in the <head> when the current page's content uses a form shortcode,
	// so the form is never shown unstyled; dew_print_css() still covers forms rendered elsewhere
	function dew_enqueue_css() {
		$post = get_post();
		if ( ! is_singular() || ! $post ) {
			return;
		}
		foreach ( array( 'dew_register_form', 'dew_signin_form', 'dew_profile_form' ) as $shortcode ) {
			if ( has_shortcode( $post->post_content, $shortcode ) ) {
				wp_enqueue_style( 'dew-form-css' );
				return;
			}
		}
	}

	// enqueue the form scripts; called from the shortcodes so they load only on pages with a form
	function dew_enqueue_scripts() {
		if ( wp_script_is( 'ajax-auth-script', 'enqueued' ) ) {
			return;
		}

		$options = get_option( 'dew_settings' );
		$dew_select_field_0 = isset($options['dew_select_field_0']) ? $options['dew_select_field_0'] : '';
		$dew_select_field_1 = isset($options['dew_select_field_1']) ? $options['dew_select_field_1'] : '';
		// fall back to the defaults when no page is set or the chosen page no longer exists
		$register_redirect = empty($dew_select_field_0) ? false : get_permalink($dew_select_field_0);
		$login_redirect = empty($dew_select_field_1) ? false : get_permalink($dew_select_field_1);

		wp_localize_script( 'ajax-auth-script', 'ajax_auth_object', array(
			'ajaxurl' => admin_url( 'admin-ajax.php' ),
			'redirecturl' => $login_redirect ? $login_redirect : home_url(),
			'redirecturls' => $register_redirect ? $register_redirect : wp_login_url(),
			'loadingmessage' => __( 'Sending user info, please wait...', 'user-registration-and-login' ),
			'errormessage' => __( 'Something went wrong. Please reload the page and try again.', 'user-registration-and-login' )
		));
		wp_enqueue_script('ajax-auth-script');
	}

	// load our form css
	function dew_print_css() {
		global $dew_load_css;

		// this variable is set to TRUE if the short code is used on a page/post
		if ( ! $dew_load_css )
			return; // this means that neither short code is present, so we get out of here

		wp_print_styles('dew-form-css');
	}

	function ajax_login(){

		// First check the nonce, if it fails the function will break
		check_ajax_referer( 'ajax-login-nonce', 'security' );

		// Nonce is checked, get the POST data and sign user on.
		// Like wp-login.php, the login name is unslashed and the password is passed exactly as submitted.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- credentials go to wp_signon() the same way core passes them.
		$this->auth_user_login( isset( $_POST['username'] ) ? wp_unslash( $_POST['username'] ) : '', isset( $_POST['password'] ) ? $_POST['password'] : '', 'Login' );

		die();
	}

	function ajax_register(){

		// First check the nonce, if it fails the function will break
		check_ajax_referer( 'ajax-register-nonce', 'security' );

		// The form may have been loaded (or cached) before registration was switched off
		if ( ! get_option( 'users_can_register' ) ) {
			wp_send_json( array( 'loggedin' => false, 'message' => __( 'User registration is not enabled', 'user-registration-and-login' ) ) );
		}

		// Nonce is checked, get the POST data and sign user on.
		// Values stay slashed: wp_insert_user() expects slashed data and unslashes it itself.
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- see above; the password is hashed as submitted.
		$info = array();
		$info['user_login'] = sanitize_user( isset( $_POST['username'] ) ? $_POST['username'] : '' );
		$info['user_nicename'] = $info['nickname'] = $info['display_name'] = $info['first_name'] = sanitize_text_field( isset( $_POST['firstname'] ) ? $_POST['firstname'] : '' );
		$info['last_name'] = sanitize_text_field( isset( $_POST['lastname'] ) ? $_POST['lastname'] : '' );
		// The password is not sanitized: it is hashed exactly as submitted, the same way logins check it
		$info['user_pass'] = isset( $_POST['password'] ) && is_string( $_POST['password'] ) ? $_POST['password'] : '';
		$info['user_email'] = sanitize_email( isset( $_POST['email'] ) ? $_POST['email'] : '' );
		// phpcs:enable

		// Validate like core's register_new_user(), and let anti-spam/captcha plugins hook in
		$errors = new WP_Error();
		if ( ! is_email( $info['user_email'] ) ) {
			$errors->add( 'invalid_email', __( 'Please enter a valid email address.', 'user-registration-and-login' ) );
		}
		if ( '' === $info['user_pass'] ) {
			$errors->add( 'empty_password', __( 'Please enter a password.', 'user-registration-and-login' ) );
		}
		$user_login = wp_unslash( $info['user_login'] );
		do_action( 'register_post', $user_login, $info['user_email'], $errors );
		$errors = apply_filters( 'registration_errors', $errors, $user_login, $info['user_email'] );

		if ( $errors->get_error_code() ) {
			wp_send_json( array( 'loggedin' => false, 'message' => wp_strip_all_tags( $errors->get_error_message() ) ) );
		}

		// Register the user
		$user_register = $user_id = wp_insert_user( $info );

		if ( is_wp_error($user_register) ){
			$error  = $user_register->get_error_codes();

			if(in_array('existing_user_login',$error))
				$message = __( 'This username is already registered.', 'user-registration-and-login' );
			elseif(in_array('existing_user_email',$error))
				$message = __( 'This email address is already registered.', 'user-registration-and-login' );
			else
				$message = wp_strip_all_tags( $user_register->get_error_message() );

			wp_send_json( array( 'loggedin' => false, 'message' => $message ) );
		}

		// Notify the site admin like core registration does. The user chose their own
		// password, so core's "set your password" email to the user is not sent.
		wp_new_user_notification( $user_id, null, 'admin' );

		wp_send_json( array( 'signedin' => true, 'message' => __( 'Successful, redirecting...', 'user-registration-and-login' ) ) );
	}

	function auth_user_login($user_login, $password, $login) {
		$info = array();
		$info['user_login'] = $user_login;
		$info['user_password'] = $password;

		// From false to '' since v 4.9
		$user_signon = wp_signon( $info, '' );
		if ( is_wp_error($user_signon) ){
			wp_send_json( array( 'loggedin' => false, 'message' => __( 'Wrong username or password.', 'user-registration-and-login' ) ) );
		}
		wp_set_current_user($user_signon->ID);
		/* translators: %s: the action that succeeded, "Login" by default */
		$message = sprintf( __( '%s successful, redirecting...', 'user-registration-and-login' ), 'Login' === $login ? __( 'Login', 'user-registration-and-login' ) : $login );
		wp_send_json( array( 'loggedin' => true, 'message' => $message ) );
	}

	function ajax_profile() {

		// First check the nonce, if it fails the function will break
		check_ajax_referer( 'ajax-profile-nonce', 'security' );

		// Nonce is checked, get the POST data and update the current user.
		// Values stay slashed: wp_update_user() expects slashed data.
		$current_user = wp_get_current_user();
		$info = array();
		$info['ID'] = $current_user->ID;
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- wp_update_user() expects slashed data.
		$info['first_name'] = sanitize_text_field( isset( $_POST['firstname'] ) ? $_POST['firstname'] : '' );
		$info['last_name'] = sanitize_text_field( isset( $_POST['lastname'] ) ? $_POST['lastname'] : '' );
		$new_email = sanitize_email( isset( $_POST['email'] ) ? $_POST['email'] : '' );
		// phpcs:enable

		// An invalid address would otherwise be saved as an empty one, which blocks password resets
		if ( ! is_email( $new_email ) ) {
			wp_send_json( array( 'update' => false, 'message' => __( 'Please enter a valid email address.', 'user-registration-and-login' ) ) );
		}

		// A new address is only saved once it is confirmed from that mailbox (see dew_confirm_new_email())
		$confirm_email = false;
		if ( $new_email !== $current_user->user_email ) {
			/**
			 * Filters whether an email change made in the profile form must be confirmed from the new address.
			 *
			 * @since 1.1.0
			 *
			 * @param bool    $confirm Whether to require confirmation. Default true.
			 * @param WP_User $user    The user changing their email address.
			 */
			$confirm_email = 0 !== strcasecmp( $new_email, $current_user->user_email ) && apply_filters( 'dew_profile_confirm_email_change', true, $current_user );

			$owner = email_exists( $new_email );
			if ( $owner && (int) $owner !== (int) $current_user->ID ) {
				wp_send_json( array( 'update' => false, 'message' => __( 'This email address is already registered.', 'user-registration-and-login' ) ) );
			}
			if ( ! $confirm_email ) {
				$info['user_email'] = $new_email;
			}
		}

		// The password is not sanitized: it is hashed exactly as submitted, the same way logins check it
		if ( isset( $_POST['password'] ) && is_string( $_POST['password'] ) && '' !== $_POST['password'] ) {
			$info['user_pass'] = $_POST['password']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- hashed as submitted, see above.
		}
		// Update the user
		$user_register = wp_update_user( $info );

		if ( is_wp_error($user_register) ){
			wp_send_json( array( 'update' => false, 'message' => wp_strip_all_tags( $user_register->get_error_message() ) ) );
		}

		$message = __( 'Successful Update', 'user-registration-and-login' );
		if ( $confirm_email ) {
			if ( $this->dew_send_email_confirmation( $current_user, $new_email ) ) {
				/* translators: %s: the new email address */
				$message = sprintf( __( 'Profile updated. We sent a confirmation link to %s; your email address will change once you open it.', 'user-registration-and-login' ), $new_email );
			} else {
				$message = __( 'Profile updated, but the confirmation email could not be sent, so your email address was not changed. Please try again later.', 'user-registration-and-login' );
			}
		}
		wp_send_json( array( 'update' => true, 'message' => $message ) );
	}

	// store a pending email change and send a confirmation link to the new address
	function dew_send_email_confirmation( $user, $new_email ) {
		$hash = wp_generate_password( 32, false );
		$return = wp_get_referer();

		update_user_meta( $user->ID, self::PENDING_EMAIL_META, array(
			'hash'     => $hash,
			'newemail' => $new_email,
			'return'   => $return ? $return : home_url( '/' ),
		) );

		$blogname = wp_specialchars_decode( get_option( 'blogname' ), ENT_QUOTES );
		/* translators: %s: site title */
		$subject = sprintf( __( '[%s] Confirm your new email address', 'user-registration-and-login' ), $blogname );
		/* translators: Do not translate ###USERNAME###, ###SITENAME### or ###CONFIRM_URL###; they are replaced with the user's name, the site title and the confirmation link. */
		$message = __( 'Hi ###USERNAME###,

You asked to change the email address of your account on ###SITENAME### to this address.

To confirm the change, open this link:
###CONFIRM_URL###

If you did not ask for this, ignore this email and your email address will stay the same.', 'user-registration-and-login' );
		$message = str_replace(
			array( '###USERNAME###', '###SITENAME###', '###CONFIRM_URL###' ),
			array( $user->display_name, $blogname, add_query_arg( 'dew_confirm_email', $hash, home_url( '/' ) ) ),
			$message
		);

		$sent = wp_mail( $new_email, $subject, $message );
		if ( ! $sent ) {
			// nobody received the link, so don't leave a usable token behind
			delete_user_meta( $user->ID, self::PENDING_EMAIL_META );
		}
		return $sent;
	}

	// confirm a pending email change when the user opens the link from dew_send_email_confirmation()
	function dew_confirm_new_email() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- the secret token in the link is the check, like core's email-change link.
		if ( ! isset( $_GET['dew_confirm_email'] ) ) {
			return;
		}
		// only the account owner can confirm; wp-login.php sends them back here after logging in
		if ( ! is_user_logged_in() ) {
			auth_redirect();
		}

		$user_id = get_current_user_id();
		$hash = sanitize_text_field( wp_unslash( $_GET['dew_confirm_email'] ) );
		// phpcs:enable
		$pending = get_user_meta( $user_id, self::PENDING_EMAIL_META, true );
		$status = 'invalid';
		$return = home_url( '/' );

		if ( is_array( $pending ) && ! empty( $pending['hash'] ) && hash_equals( $pending['hash'], $hash ) ) {
			$return = empty( $pending['return'] ) ? $return : $pending['return'];
			$owner = email_exists( $pending['newemail'] );
			if ( $owner && (int) $owner !== $user_id ) {
				$status = 'taken';
			} else {
				$result = wp_update_user( array( 'ID' => $user_id, 'user_email' => $pending['newemail'] ) );
				$status = is_wp_error( $result ) ? 'error' : 'updated';
			}
			delete_user_meta( $user_id, self::PENDING_EMAIL_META );
		}

		wp_safe_redirect( add_query_arg( 'dew_email', $status, $return ) );
		exit;
	}

	// message shown on the profile form after a confirmation link was opened
	function dew_email_change_status() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only selects which message to display.
		$status = isset( $_GET['dew_email'] ) ? sanitize_key( wp_unslash( $_GET['dew_email'] ) ) : '';
		$messages = array(
			'updated' => __( 'Your email address has been updated.', 'user-registration-and-login' ),
			'taken'   => __( 'That email address is now used by another account, so it was not changed.', 'user-registration-and-login' ),
			'invalid' => __( 'This confirmation link is invalid or has already been used.', 'user-registration-and-login' ),
			'error'   => __( 'Your email address could not be updated. Please try again.', 'user-registration-and-login' ),
		);
		return isset( $messages[ $status ] ) ? $messages[ $status ] : '';
	}

}

$dew_registration_login_obj = new dew_registration_login;

add_shortcode('dew_register_form', array($dew_registration_login_obj, 'dew_registration_form'));
add_shortcode('dew_profile_form', array($dew_registration_login_obj, 'dew_profile_form'));
add_shortcode('dew_signin_form', array($dew_registration_login_obj, 'dew_login_form'));

include( plugin_dir_path( __FILE__ ) . 'includes/dew-settings.php');