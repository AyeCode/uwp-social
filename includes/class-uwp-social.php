<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class UsersWP_Social {

    private static $instance;

    public static function get_instance() {
        if ( ! isset( self::$instance ) && ! ( self::$instance instanceof UsersWP_Social ) ) {
            self::$instance = new UsersWP_Social;
            self::$instance->includes();
            self::$instance->setup_actions();
        }

        return self::$instance;
    }

    private function __construct() {
        self::$instance = $this;
    }

    private function setup_actions() {
      
        add_action('login_form_middle', array($this, 'login_form_button'));
        add_action('uwp_social_fields', array($this, 'social_login_buttons_on_templates'), 30, 2);
	    add_action('wpmu_delete_user', array($this, 'delete_user_row'), 30, 1);
        add_action('delete_user', array($this, 'delete_user_row'), 30, 1);
	    add_action('uwp_get_widgets', array($this, 'register_widgets'));
	    add_action( 'login_enqueue_scripts', array( $this,'login_styles' ) );
	    add_action( 'init', array($this, 'load_textdomain') );
        add_action('uwp_social_after_wp_insert_user', array($this, 'admin_notification'), 10, 2);
        add_action('uwp_social_after_wp_insert_user', array($this, 'set_user_type_from_form'), 5, 3);
        add_action('login_form', array($this, 'admin_login_form'));
        add_action('register_form', array($this, 'admin_register_form'));
        add_action('uwp_options_for_translation', array($this, 'uwp_add_options_for_translation'));
        add_action('template_redirect', array($this, 'required_fields_redirect'));
        add_action('uwp_after_process_account', array($this, 'remove_transient_on_account_submission'), 10, 2);
        add_action('uwp_template_display_notices', array($this, 'template_display_notices'));
        
        add_filter('uwp_social_login_button_url', array($this, 'add_form_id_to_social_url'), 10, 3);
        add_action('uwp_social_authenticate_start', array($this, 'store_form_id_in_transient'));

        add_action('uwp_clear_user_php_session', 'uwp_social_destroy_session_data');
        add_action('wp_logout', 'uwp_social_destroy_session_data');

        if(is_admin()){
            add_action( 'admin_init', array( $this, 'activation_redirect' ) );
            add_action('admin_init', array($this, 'automatic_upgrade'));
            add_action( 'wp_ajax_uwp_social_dismiss_authuri_notice', array( $this, 'dismiss_notice' ) );
            add_filter( 'uwp_get_settings_pages', array( $this, 'get_settings_pages' ), 10, 1 );
        }

	    do_action( 'uwp_social_setup_actions' );
    }

    /**
     * Add required styles to the WP login page.
     */
    public function login_styles() {

        // add font awesome
        if(class_exists('WP_Font_Awesome_Settings')){
            $wpfa = WP_Font_Awesome_Settings::instance();
            $wpfa->enqueue_style();
        }
        
        // add AUI
        if(class_exists('AyeCode_UI_Settings')){
            $aui = AyeCode_UI_Settings::instance();
            $aui->enqueue_style();
        }

    }

    /**
     * Load the textdomain.
     */
    public function load_textdomain() {
        load_plugin_textdomain( 'uwp-social', false, basename( UWP_SOCIAL_PATH ) . '/languages' );
    }

    private function includes() {

        require_once UWP_SOCIAL_PATH . '/includes/helpers.php';
        require_once UWP_SOCIAL_PATH . '/includes/social.php';
	    require_once UWP_SOCIAL_PATH . '/widgets/social.php';

        do_action( 'uwp_social_include_files' );

        if ( ! is_admin() )
            return;

        do_action( 'uwp_social_include_admin_files' );

    }

    public function automatic_upgrade(){
        $uwp_social_version = get_option( 'uwp_social_db_version' );

        if ( empty($uwp_social_version) || ($uwp_social_version && version_compare( $uwp_social_version, '1.0.9', '<' )) ) {

            flush_rewrite_rules();

            update_option( 'uwp_social_db_version', UWP_SOCIAL_VERSION );
        }

        if( version_compare( (string) $uwp_social_version, '1.0.9', '<=' ) && empty( get_option( 'uwp-social-authuri-notice-dismissed' ) ) ) {
            add_action('admin_notices', array($this, 'admin_notices'));
            add_action('admin_footer', array($this, 'admin_footer_js'));
        }
    }

    public function register_widgets($widgets){
	    $widgets[] = 'UWP_Social_Login_Widget';
	    return $widgets;
    }

    public function get_settings_pages($settings){
        $settings[] = include( UWP_SOCIAL_PATH . '/admin/class-uwp-settings-social.php' );
        return $settings;
    }

    /**
     * Redirect to the social settings page on activation.
     *
     * @since 1.0.0
     */
    public function activation_redirect() {
        // Bail if no activation redirect
        if ( !get_transient( '_uwp_social_activation_redirect' ) ) {
            return;
        }

        // Delete the redirect transient
        delete_transient( '_uwp_social_activation_redirect' );

        // Bail if activating from network, or bulk
        if ( is_network_admin() || isset( $_GET['activate-multi'] ) ) {
            return;
        }

        wp_safe_redirect( admin_url( 'admin.php?page=userswp&tab=uwp-social' ) );
        exit;
    }

    public function login_form_button($content){
        return $content.uwp_social_login_buttons('login', false);
    }

	public function social_login_buttons_on_templates($type, $args) {
		if ($type == 'register') {
			$data = array();
			$form_id = ! empty( $args['id'] ) ? absint( $args['id'] ) : 1;
			$data['uwp_register_form_id'] = $form_id;
			$redirect_page_id = uwp_get_option( 'register_redirect_to' );
			if ( !isset( $_REQUEST['redirect_to'] ) && isset( $redirect_page_id ) && (int) $redirect_page_id == - 1 && wp_get_referer() ) {
				$redirect_to = esc_url( wp_get_referer() );
			} else {
				$uwp_forms = new UsersWP_Forms();
				$redirect_to = $uwp_forms->get_register_redirect_url( $data, false );
			}

			// Store form_id in a filterable way for the template
			add_filter('uwp_social_register_form_id', function() use ($form_id) {
				return $form_id;
			}, 10);

			// Encode brackets so the URL can not run other shortcodes, and apostrophes so esc_attr() does not change the URL.
			$redirect_to = str_replace( array( '[', ']', "'" ), array( '%5B', '%5D', '%27' ), $redirect_to );

			ob_start();
			echo do_shortcode( '[uwp_social type="register" form_id="' . esc_attr( $form_id ) . '" redirect_to="' . esc_attr( $redirect_to ) . '"]' );
			echo ob_get_clean();
		} else {
			$data = array();
			$redirect_page_id = uwp_get_option( 'login_redirect_to' );
			if ( !isset( $_REQUEST['redirect_to'] ) && isset( $redirect_page_id ) && (int) $redirect_page_id == - 1 && wp_get_referer() ) {
				$redirect_to = esc_url( wp_get_referer() );
			} else {
				$uwp_forms = new UsersWP_Forms();
				$redirect_to = $uwp_forms->get_login_redirect_url( $data, false );
			}

			// Encode brackets so the URL can not run other shortcodes, and apostrophes so esc_attr() does not change the URL.
			$redirect_to = str_replace( array( '[', ']', "'" ), array( '%5B', '%5D', '%27' ), $redirect_to );

			ob_start();
			echo do_shortcode( '[uwp_social type="" redirect_to="' . esc_attr( $redirect_to ) . '"]' );
			echo ob_get_clean();
		}
	}

    public function delete_user_row($user_id) {
        if (!$user_id) {
            return;
        }

        global $wpdb;
        $social_table = $wpdb->base_prefix . 'uwp_social_profiles';
        $wpdb->query($wpdb->prepare("DELETE FROM {$social_table} WHERE user_id = %d", $user_id));
    }

    public function admin_notification( $user_id, $provider ) {
        //Get the user details
        $user = new WP_User($user_id);
        $user_login = stripslashes( $user->user_login );
        $profile_url = uwp_build_profile_tab_url($user_id);

        // The blogname option is escaped with esc_html on the way into the database
        // in sanitize_option we want to reverse this for the plain text arena of emails.
        $blogname = wp_specialchars_decode(get_option('blogname'), ENT_QUOTES);

        $message  = sprintf(__('New user registration on your site: %s', 'uwp-social'), $blogname        ) . "\r\n\r\n";
        $message .= sprintf(__('Username: %s'                          , 'uwp-social'), $user_login      ) . "\r\n";
        $message .= sprintf(__('Provider: %s'                          , 'uwp-social'), $provider        ) . "\r\n";
        $message .= sprintf(__('Profile: %s'                           , 'uwp-social'), $profile_url  ) . "\r\n";
        $message .= sprintf(__('Email: %s'                             , 'uwp-social'), $user->user_email) . "\r\n";

        $message = apply_filters('uwp_social_admin_notification_content', $message, $user_id, $provider);

        wp_mail(get_option('admin_email'), sprintf(__('[%s] New User Registration', 'uwp-social'), $blogname), $message);
    }

    public function admin_notices(){
        ?>
        <div class="notice error uwp-social-authuri-notice is-dismissible">
            <p><?php echo sprintf(__( '<strong>Breaking change: </strong> Authorized Redirect URI for all social login providers needs to be updated on apps. Go to %ssettings%s to get the new URI.', 'uwp-social' ), '<a href="'.admin_url( 'admin.php?page=userswp&tab=uwp-social' ).'">', '</a>'); ?></p>
        </div>
        <?php
    }

    public function admin_footer_js(){
        ?>
        <script type="text/javascript">
        jQuery(document).on( 'click', '.uwp-social-authuri-notice .notice-dismiss', function() {

            jQuery.ajax({
                url: ajaxurl,
                    data: {
                    action: 'uwp_social_dismiss_authuri_notice',
                    _ajax_nonce: '<?php echo esc_js( wp_create_nonce( 'uwp-social-dismiss-authuri-notice' ) ); ?>'
                }
            });

        });
        </script>
        <?php
    }

    public function dismiss_notice(){
        check_ajax_referer( 'uwp-social-dismiss-authuri-notice' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( -1, 403 );
        }

        update_option( 'uwp-social-authuri-notice-dismissed', 1 );
        wp_die(1);
    }

    public function admin_login_form(){
	    if(1 != uwp_get_option('disable_admin_social_login')) {
		    uwp_social_login_buttons('admin_login');
	    }
    }

	public function admin_register_form(){
		if(1 != uwp_get_option('disable_admin_register_social_login')) {
			uwp_social_login_buttons('admin_register');
		}
	}

	/**
	 * Get the settings texts for translation.
	 *
	 * @param  array $uwp_options Array of text strings.
	 * @return array Translation texts.
	 */
	public function uwp_add_options_for_translation($uwp_options) {
		$uwp_options = !empty( $uwp_options ) && is_array( $uwp_options ) ? $uwp_options : array();

		$add_uwp_options = array(
			'label_for_social_login',
		);

		return array_merge($uwp_options, $add_uwp_options);
	}

    /**
     * Redirect users to account page if they have incomplete profiles after social login
     */
    public function required_fields_redirect(){
        if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
            return;
        }

        if ( ! is_user_logged_in() ) {
            return;
        }

        // Don't redirect if already on account page
        if (is_page() && is_uwp_account_page()) {
            return;
        }

        // Don't redirect admin users or on admin pages
        if (is_admin() || current_user_can('manage_options')) {
            return;
        }

        // return if required fields redirect disabled
        if(1 == uwp_get_option('uwp_social_required_fields_redirect')){
            return;
        }

        $user = wp_get_current_user();

        if( $user && $this->is_social_login($user->ID)){
            $social_profile = uwp_get_social_profile_by_email_verified( $user->user_email );
            if($social_profile){
                $form_id         = uwp_get_register_form_id( $user->ID );
                $fields = get_register_form_fields($form_id);
                $excluded = uwp_get_excluded_fields();

                $required_fields = array();

                if ( ! empty( $fields ) ) {
                    foreach ( $fields as $field ) {
                        if (!in_array( $field->htmlvar_name, $excluded ) && isset($field->is_required) && $field->is_required == '1') {
                            $required_fields[] = $field->htmlvar_name;
                        }
                    }

                    if(!$this->user_has_completed_required_fields($user->ID, $required_fields)){
                        $account_url = uwp_get_account_page_url();

                        if ( $account_url ) {
                            set_transient('uwp_social_profile_incomplete_' . $user->ID, true, HOUR_IN_SECONDS);
                            wp_safe_redirect($account_url);
                            exit;
                        }
                    }
                }
            }
        }

    }

    /**
     * Check if user logged in via social login
     */
    public function is_social_login($user_id) {
        // Check for social login meta keys that might be set by UsersWP Social Login addon
        $social_login = get_user_meta($user_id, 'is_uwp_social_login', true);
        if (!empty($social_login)) {
            return true;
        }

        // Alternative: Check if user was just created (within last 5 minutes) and has minimal profile data
        $user_registered = get_user_meta($user_id, 'user_registered', true);
        if (empty($user_registered)) {
            $user = get_user_by('ID', $user_id);
            $user_registered = $user ? $user->user_registered : '';
        }

        // user_registered is stored in UTC
        $registration_time = strtotime( $user_registered . ' UTC' );
        $current_time = time();

        // If user registered within last 5 minutes, likely a social login
        if (($current_time - $registration_time) < 300) {
            return true;
        }

        return false;
    }

    /**
     * Check if user has completed all required fields.
     * 
     * @param int $user_id The user ID.
     * @param array $required_fields The required fields.
     * @return bool True if user has completed all required fields, false otherwise.
     */
    public function user_has_completed_required_fields($user_id, $required_fields) {
        if (empty($required_fields)) {
            return true;
        }

        foreach ($required_fields as $field) {
            $field_value = '';

            // Check if it's a standard user field
            if (in_array($field, array('first_name', 'last_name', 'display_name', 'user_email'))) {
                $user = get_user_by('ID', $user_id);
                if ($user) {
                    $field_value = $user->{$field};
                }
            } else {
                // Check user meta
                $field_value = uwp_get_usermeta($user_id, $field, true);
            }

            // If any required field is empty, return false
            if (empty($field_value)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Remove transient on account submission.
     * 
     * @param array $data The data submitted.
     * @param int $user_id The user ID.
     * @return void
     */
    public function remove_transient_on_account_submission($data, $user_id){
        delete_transient('uwp_social_profile_incomplete_' . $user_id);
    }

    /**
     * Display notice on account page for incomplete profiles
     */
    public function template_display_notices($type){
        if ( $type == 'account' && empty($_GET['type']) && is_user_logged_in() ) {
            $user_id = get_current_user_id();
            if (get_transient('uwp_social_profile_incomplete_' . $user_id)) {
                echo aui()->alert(
                    array(
                        'type' => 'error',
                        'content' => __('Please complete all required fields below to finish setting up your profile.', 'uwp-social'),
                    )
                );
            }
        }
    }

    /**
     * Add form_id to social login URL via filter
     *
     * @param string $url The social login URL.
     * @param string $provider_id The provider ID.
     * @param array $args Template arguments.
     * @return string Modified URL.
     */
    public function add_form_id_to_social_url($url, $provider_id, $args) {
        $form_id = ! empty( $args['form_id'] ) ? absint( $args['form_id'] ) : 1;
        
        if ( $form_id > 0 ) {
            $url = add_query_arg( 'uwp_register_form_id', $form_id, $url );
        }
        
        return $url;
    }

    /**
     * Store form_id in transient when authentication starts.
     * 
     * @return void
     */
    public function store_form_id_in_transient() {
        if ( isset( $_REQUEST['uwp_register_form_id'] ) && ! empty( $_REQUEST['uwp_register_form_id'] ) ) {
            $form_id = absint( $_REQUEST['uwp_register_form_id'] );
            $provider = isset( $_REQUEST['provider'] ) ? sanitize_text_field( $_REQUEST['provider'] ) : '';
            
            if ( ! empty( $form_id ) && ! empty( $provider ) ) {
                uwp_social_start_session();
                $_SESSION['uwp_social']['uwp_register_form_id'] = $form_id;
            }
        }
    }

    /**
     * Recover the registration form ID for the in-progress social signup,
     * from the request first, falling back to the value stashed in the
     * session by store_form_id_in_transient().
     *
     * @param bool $unset Whether to remove the value from the session once read.
     * @return int The recovered form ID, or 0 if none.
     */
    public static function get_pending_register_form_id( $unset = true ) {
        if ( isset( $_REQUEST['uwp_register_form_id'] ) && ! empty( $_REQUEST['uwp_register_form_id'] ) ) {
            return absint( $_REQUEST['uwp_register_form_id'] );
        }

        uwp_social_start_session();

        if ( isset( $_SESSION['uwp_social']['uwp_register_form_id'] ) ) {
            $form_id = absint( $_SESSION['uwp_social']['uwp_register_form_id'] );

            if ( $unset ) {
                unset( $_SESSION['uwp_social']['uwp_register_form_id'] );
            }

            return $form_id;
        }

        return 0;
    }

    /**
     * Resolve the WP role assigned to a registration form's user type.
     *
     * @param int $form_id The registration form ID.
     * @return string The validated role slug, or '' if the form has none/invalid.
     */
    public static function resolve_registration_role( $form_id ) {
        if ( empty( $form_id ) || $form_id <= 0 || ! function_exists( 'uwp_get_register_form_by' ) ) {
            return '';
        }

        $form_role = uwp_get_register_form_by( $form_id, 'user_role' );

        if ( empty( $form_role ) ) {
            return '';
        }

        $chosen_role = strtolower( $form_role );
        $user_roles  = function_exists( 'uwp_get_user_roles' ) ? uwp_get_user_roles() : array();

        if ( empty( $user_roles ) ) {
            return '';
        }

        $wp_roles = wp_roles();

        if ( $wp_roles->is_role( $chosen_role ) && in_array( $chosen_role, array_keys( $user_roles ), true ) ) {
            return $chosen_role;
        }

        return '';
    }

    /**
     * Set user type from form_id when user is created via social login.
     *
     * @param int $user_id The newly created user ID.
     * @param string $provider The social provider.
     * @param object $hybridauth_user_profile The user profile from provider.
     * @return void
     */
    public function set_user_type_from_form($user_id, $provider, $hybridauth_user_profile) {
        if ( ! absint( $user_id ) ) {
            return;
        }

        $form_id = self::get_pending_register_form_id( true );

        if ( ! empty( $form_id ) && $form_id > 0 ) {
            if ( function_exists( 'uwp_get_user_register_form' ) ) {
                $form = uwp_get_user_register_form( $form_id );
                if ( $form && isset( $form['id'] ) ) {
                    update_user_meta( $user_id, '_uwp_register_form_id', $form_id );
                }
            } else {
                update_user_meta( $user_id, '_uwp_register_form_id', $form_id );
            }
        }
    }

}