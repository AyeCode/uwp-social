<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

function uwp_email_exists( $email ) {
	if ( function_exists( 'email_exists' ) ) {
		return email_exists( $email );
	}

	if ( $user = get_user_by( 'email', $email ) ) {
		return $user->ID;
	}

	return false;
}

function uwp_get_social_profile( $provider, $provider_uid ) {
	global $wpdb;

	$sql = "SELECT user_id FROM `{$wpdb->base_prefix}uwp_social_profiles` WHERE provider = %s AND identifier = %s";

	return $wpdb->get_var( $wpdb->prepare( $sql, $provider, $provider_uid ) );
}

function uwp_get_social_profile_by_email_verified( $email_verified ) {
	global $wpdb;

	$sql  = "SELECT user_id, provider FROM `{$wpdb->base_prefix}uwp_social_profiles` WHERE emailverified = %s";
	$rows = $wpdb->get_results( $wpdb->prepare( $sql, $email_verified ) );

	// Rows of providers that do not confirm emails (Facebook) prove nothing.
	foreach ( (array) $rows as $row ) {
		if ( uwp_social_provider_verifies_email( $row->provider ) ) {
			return (int) $row->user_id;
		}
	}

	return 0;
}

/**
 * Whether the provider confirms that the user owns the email it returns.
 *
 * @param string $provider Provider id.
 *
 * @return bool
 */
function uwp_social_provider_verifies_email( $provider ) {
	$providers = apply_filters( 'uwp_social_unverified_email_providers', array( 'facebook' ) );

	return ! in_array( strtolower( (string) $provider ), array_map( 'strtolower', (array) $providers ), true );
}

/**
 * Whether the provider is one this site offers and has enabled.
 *
 * Must pass before the provider name reaches Hybridauth, which otherwise
 * loads any adapter it ships with, including ones that need no credentials.
 *
 * @since 1.5.13
 *
 * @param string $provider Provider id.
 *
 * @return bool
 */
function uwp_social_is_provider_enabled( $provider ) {
	$provider_key = strtolower( (string) $provider );
	$enabled      = false;

	if ( '' !== $provider_key && 1 == uwp_get_option( 'enable_uwp_social_' . $provider_key, '0' ) ) {
		foreach ( uwp_get_available_social_providers() as $available ) {
			if ( isset( $available['provider_id'] ) && strtolower( $available['provider_id'] ) === $provider_key ) {
				$enabled = true;
				break;
			}
		}
	}

	return (bool) apply_filters( 'uwp_social_is_provider_enabled', $enabled, $provider );
}

/**
 * Start the PHP session used by the social login flow.
 *
 * @since 1.5.13
 */
function uwp_social_start_session() {
	if ( session_id() ) {
		return;
	}

	$options = array( 'cookie_httponly' => true );

	if ( is_ssl() ) {
		$options['cookie_secure'] = true;
	}

	session_start( $options );
}

/**
 * Get the token that ties the account linking forms to the visitor's session.
 *
 * WordPress nonces are the same for all logged out visitors, so they can not
 * protect these forms.
 *
 * @return string
 */
function uwp_social_get_form_token() {
	uwp_social_start_session();

	if ( empty( $_SESSION['uwp_social']['form_token'] ) ) {
		$_SESSION['uwp_social']['form_token'] = wp_generate_password( 32, false );
	}

	return $_SESSION['uwp_social']['form_token'];
}

/**
 * Check the token submitted with the account linking forms.
 *
 * @return bool
 */
function uwp_social_verify_form_token() {
	uwp_social_start_session();

	if ( empty( $_SESSION['uwp_social']['form_token'] ) || empty( $_POST['uwp_social_token'] ) || ! is_string( $_POST['uwp_social_token'] ) ) {
		return false;
	}

	return hash_equals( $_SESSION['uwp_social']['form_token'], wp_unslash( $_POST['uwp_social_token'] ) );
}

function uwp_social_store_user_profile( $user_id, $provider, $profile ) {
	global $wpdb;

	$table = $wpdb->base_prefix . 'uwp_social_profiles';

	$sql = "SELECT id, object_sha FROM `{$table}` where user_id = %d and provider = %s and identifier = %s";

	$rs  = $wpdb->get_results( $wpdb->prepare( $sql, $user_id, $provider, $profile->identifier ) );

	// we only store the user profile if it has changed since last login.
	$object_sha = sha1( serialize( $profile ) );

	// checksum
	if( ! empty( $rs ) && $rs[0]->object_sha == $object_sha ) {
		return false;
	}

	$table_data = array(
		"user_id"    => $user_id,
		"provider"   => $provider,
		"object_sha" => $object_sha
	);

	if(  ! empty( $rs ) ) {
		$table_data['id'] = $rs[0]->id;
	}

	$fields = array(
		'identifier',
		'profileurl',
		'websiteurl',
		'photourl',
		'displayname',
		'description',
		'firstname',
		'lastname',
		'gender',
		'language',
		'age',
		'birthday',
		'birthmonth',
		'birthyear',
		'email',
		'emailverified',
		'phone',
		'address',
		'country',
		'region',
		'city',
		'zip'
	);

	foreach( $profile as $key => $value ) {
		$key = strtolower($key);

		if( in_array( $key, $fields ) ) {
			if ( in_array( $key, array( 'birthday', 'birthmonth', 'birthyear' ), true ) ) {
				$table_data[ $key ] = (int) $value;
				continue;
			}

			$value = is_scalar( $value ) ? (string) $value : '';

			// $wpdb rejects the whole row when one value is too long or has characters the column
			// can not store. Fit it to the column, but never change the identifier used for login.
			if ( 'identifier' !== $key ) {
				$value = $wpdb->strip_invalid_text_for_column( $table, $key, $value );
				$value = is_wp_error( $value ) ? '' : (string) $value;
			}

			$table_data[ $key ] = $value;
		}
	}

	if ( false === $wpdb->replace( $table, $table_data ) ) {
		uwp_error_log( 'UsersWP Social Login: could not store the social profile. ' . $wpdb->last_error );

		return false;
	}

	return $wpdb->insert_id;
}

function uwp_social_login_buttons( $type = '', $echo = true ) {
	ob_start();
	echo do_shortcode( '[uwp_social type="' . esc_attr( $type ) . '"]' );
	$output = ob_get_clean();

	if ( $echo ) {
		echo $output;
	} else {
		return $output;
	}
}

function uwp_social_build_provider_config( $provider ) {
	if ( ! class_exists( 'Hybridauth' ) ) {
		require_once UWP_SOCIAL_PATH . '/vendor/autoload.php';
	}

	$config = array();
	$config["current_page"] = Hybridauth\HttpClient\Util::getCurrentUrl(true);
	$config["base_url"] = home_url();
	$config["callback"] = uwp_get_callback_url($provider);
	$config["providers"] = array();
	$config["providers"][$provider] = array();
	$config["providers"][$provider]["enabled"] = true;
	$config["providers"][$provider]["keys"] = array( 'id' => null, 'key' => null, 'secret' => null );

	// Use the CA bundle shipped with WordPress when php.ini does not set a readable one, else SSL verification can fail.
	$ini_cafile = ini_get( 'openssl.cafile' ) ? ini_get( 'openssl.cafile' ) : ini_get( 'curl.cainfo' );
	$wp_cafile  = ABSPATH . WPINC . '/certificates/ca-bundle.crt';

	if ( ( ! $ini_cafile || ! @is_readable( $ini_cafile ) ) && defined( 'CURLOPT_CAINFO' ) && is_readable( $wp_cafile ) ) {
		// Must be set for each provider, Hybridauth does not pass its global curl_options to them.
		$config["providers"][$provider]["curl_options"] = array( CURLOPT_CAINFO => $wp_cafile );
	}

	$provider_key = strtolower( $provider );

	// Provider application id ?
	if ( uwp_get_option( 'uwp_social_' . $provider_key . '_id', false ) ) {
		$config["providers"][$provider]["keys"]["id"] = uwp_get_option( 'uwp_social_' . $provider_key . '_id' );
	}

	// Provider application key ?
	if ( uwp_get_option( 'uwp_social_' . $provider_key . '_key', false ) ) {
		$config["providers"][$provider]["keys"]["key"] = uwp_get_option( 'uwp_social_' . $provider_key . '_key' );
	}

	// Provider application secret ?
	if( uwp_get_option('uwp_social_'.$provider_key.'_secret', false ) ) {
		$config["providers"][$provider]["keys"]["secret"] = uwp_get_option( 'uwp_social_' . $provider_key . '_secret' );
	}

	// Set custom config for facebook
	if ( $provider_key == "facebook" ) {
		$config["providers"][$provider]["trustForwarded"] = true;
		$config["providers"][$provider]["display"]        = "page";
		$config["providers"][$provider]["scope"]          = "email";
	}

	if ( $provider_key == "linkedinopenid" ) {
		$config["providers"][$provider]["scope"] = "openid profile email";
	}

	// Set custom config for Google.
	if ( $provider_key == 'google' ) {
		// Set the default Google scope.
		$config['providers'][ $provider ]['scope'] = 'https://www.googleapis.com/auth/userinfo.profile https://www.googleapis.com/auth/userinfo.email';

		if ( ! isset( $config['providers'][ $provider ]['authorize_url_parameters'] ) ) {
			$config['providers'][ $provider ]['authorize_url_parameters'] = array();
		}

		// @see https://developers.google.com/identity/protocols/oauth2/javascript-implicit-flow#request-parameter-prompt
		$config['providers'][ $provider ]['authorize_url_parameters']['prompt'] = 'select_account';
	}

	if ( $provider_key == "twitter" ) {
		$config["providers"][$provider]["includeEmail"] = true;

		// Use Hybridauth's OAuth2 "X" adapter instead of the legacy OAuth1
		// "Twitter" adapter. X.php expects an OAuth 2.0 Client ID/Secret
		// (from the app's "OAuth 2.0 Client ID and Client Secret" section),
		// not the OAuth 1.0a API Key/Secret. The Client ID is read from the
		// 'uwp_social_twitter_id' option if set, otherwise it falls back to
		// the existing 'uwp_social_twitter_key' field so no new setting is
		// required - re-enter your OAuth 2.0 Client ID there.
		$config["providers"][$provider]["adapter"] = 'Hybridauth\\Provider\\X';
		$config["providers"][$provider]["scope"]   = 'tweet.read users.read users.email offline.access';
	}

	$provider_scope = isset( $config["providers"][$provider]["scope"] ) ? $config["providers"][$provider]["scope"] : '' ;

	// allow to overwrite scopes
	$config["providers"][$provider]["scope"] = apply_filters( 'uwp_social_provider_config_scope', $provider_scope, $provider );

	// allow to overwrite hybridauth config for the selected provider
	$config["providers"][$provider] = apply_filters( 'uwp_social_provider_config', $config["providers"][$provider], $provider );

	return $config;
}

function uwp_get_available_social_providers() {
	$providers =  array(
		"facebook" => array(
			"provider_id"       => "facebook",
			"provider_name"     => "Facebook",
			"require_client_id" => true,
		),
		"twitter" => array(
			"provider_id"       => "twitter",
			"provider_name"     => "X",
			"require_client_id" => false,
		),
		"linkedin" => array(
			"provider_id"       => "linkedinopenid",
			"provider_name"     => "LinkedIn",
			"require_client_id" => false,
		),
		"yahoo" => array(
			"provider_id"       => "yahoo",
			"provider_name"     => "Yahoo!",
			"require_client_id" => true,
		),
		"wordpress" => array(
			"provider_id"       => "wordpress",
			"provider_name"     => "WordPress",
			"require_client_id" => true,
		),
	);

	$providers = apply_filters( 'uwp_get_available_social_providers', $providers );

	$providers['google'] = array(
		"provider_id"       => "google",
		"provider_name"     => "Google",
		"require_client_id" => true,
	);

	return $providers;
}

function uwp_social_get_provider_name_by_id( $provider_id ) {
	$providers = uwp_get_available_social_providers();

	foreach( $providers as $provider ) {
		if ( $provider['provider_id'] == $provider_id ) {
			return $provider['provider_name'];
		}
	}

	return $provider_id;
}

function uwp_social_destroy_session_data() {
	uwp_social_start_session();

	if ( isset( $_SESSION['uwp_social'] ) ) {
		unset( $_SESSION['uwp_social'] );
	}

	if ( isset( $_SESSION['HA::STORE'] ) ) {
		unset( $_SESSION['HA::STORE'] );
	}

	if ( isset( $_SESSION['HA::CONFIG'] ) ) {
		unset( $_SESSION['HA::CONFIG'] );
	}

	if ( isset( $_SESSION['HYBRIDAUTH::STORAGE'] ) ) {
		unset( $_SESSION['HYBRIDAUTH::STORAGE'] );
	}
}

function uwp_get_social_login_redirect_url( $data = array(), $user = false ) {
	$data        = array();
	$uwp_forms   = new UsersWP_Forms();
	$redirect_to = $uwp_forms->get_login_redirect_url( $data, $user );

	return $redirect_to;
}

function uwp_get_callback_url( $provider ) {
	$callback = '';
	$provider = strtolower( (string) $provider );

	if ( ! empty( $provider ) ) {
		if('yahoo' == $provider){
			$callback = home_url() . '/uwphauth/yaho';
		} else {
			$callback = home_url() . '/uwphauth/' . $provider;
		}
	}

	return $callback;
}
