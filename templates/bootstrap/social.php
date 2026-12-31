<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$providers = uwp_get_available_social_providers();

if ( isset( $providers ) && count( $providers ) > 0 ) {

	$title       = uwp_get_option( 'label_for_social_login', __( 'Login via Social', 'uwp-social' ) );
	$title       = apply_filters( 'uwp_social_login_buttons_label', $title );
	$redirect_to = ! empty( $args['redirect_to'] ) ? esc_url_raw( wp_specialchars_decode( $args['redirect_to'] ) ) : ''; // may arrive escaped for HTML (&#038;)
	$type = ! empty( $args['type'] ) ? sanitize_text_field( $args['type'] ) : '';

	echo '<div class="bsui"><hr />';

	if ( $title ) {
		echo '<div class="text-muted h5 mt-n2 mb-2">' . esc_attr__( $title, 'uwp-social' ) . '</div>';
	}

	foreach ( $providers as $array_key => $provider ) {
		$btn_output    = '';
		$provider_id   = isset( $provider["provider_id"] ) ? $provider["provider_id"] : '';
		$provider_name = isset( $provider["provider_name"] ) ? $provider["provider_name"] : '';
		$url           = '';
        
		$enable        = uwp_get_option( 'enable_uwp_social_' . $provider_id, "0" );
		if ( $enable == "1" ) {
			if ( isset( $provider["require_client_id"] ) && $provider["require_client_id"] ) {
				$key = uwp_get_option( 'uwp_social_' . $provider_id . '_id', "" );
			} else {
				$key = uwp_get_option( 'uwp_social_' . $provider_id . '_key', "" );
			}
			$secret = uwp_get_option( 'uwp_social_' . $provider_id . '_secret', "" );
			$url    = add_query_arg( urlencode_deep( array_filter( array( // add_query_arg() does not encode values
				'action'      => 'uwp_social_authenticate',
				'provider'    => $provider_id,
				'type'        => $type,
				'redirect_to' => $redirect_to,
			) ) ), home_url( '/' ) );

			$url = apply_filters( 'uwp_social_login_button_url', $url, $provider_id, $args );

            $icons = array(
                'facebook' => 'fab fa-facebook-f',
                'twitter' => 'fab fa-x-twitter',
                'instagram' => 'fab fa-instagram',
                'linkedinopenid' => 'fab fa-linkedin-in',
                'wordpress' => 'fab fa-wordpress-simple',
            );

			$icons = apply_filters('uwp_social_fa_icons', $icons, $provider, $args);
            if('twitter' === $provider_id){
                $social_name_class =  'x-twitter';
            } elseif('linkedinopenid' === $provider_id){
                $social_name_class = 'linkedin';
            } else {
                $social_name_class = strtolower( $provider_id );
            }

			$social_icon_class = isset( $icons[ $social_name_class ] ) ? $icons[ $social_name_class ] : "fab fa-" . $social_name_class;

			if ( ! empty( $key ) && ! empty( $secret ) ) {
				if ( 'google' == strtolower( $provider_id ) ) {

					$btn_output .= "<br/>";
					$btn_output .= "<a href=\"" . esc_url( $url ) . "\" class='uwp_social_login_icon_google'>";
					$btn_output .= '<img src="' . esc_url( UWP_SOCIAL_PLUGIN_URL . 'assets/images/btn_google_signin_dark_normal_web.png' ) . '" alt="Sign in with Google" class="w-auto">';
					$btn_output .= "</a>";

				} else {
					$btn_output .= aui()->button( array(
						'href'        => esc_url( $url ),
						'class'       => 'ml-1 ms-1 mb-1 border-0 btn  btn-' . $social_name_class . ' btn-sm btn-circle',
						'content'     => '<i class="' . esc_attr( $social_icon_class ) . '  fa-fw fa-lg"></i>',
						'data-toggle' => 'tooltip',
						'title'       => $provider_name,
					) );
				}
			}
		}

		echo apply_filters( "uwp_social_login_button_html", $btn_output, strtolower( $provider_id ), $url );
	}

	echo '</div>';
}