=== UsersWP - Social Login ===
Contributors: stiofansisland, paoltaia, ayecode
Donate link: http://userswp.io/
Tags: social login, facebook login, google login, twitter login, X login, linkedIn login, login, woocommerce login, facebook, twitter, X, google, social network login, social plugin, userswp
Requires at least: 6.1
Tested up to: 7.1
Stable tag: 1.5.11
License: GPLv3
License URI: http://www.gnu.org/licenses/gpl-3.0.html

Social Login addon for UsersWP.

== Description ==

Social Login addon for [UsersWP](https://wordpress.org/plugins/userswp/).

This addon lets your user to register and login with popular sites like Facebook, Google, X, LinkedIn, Yahoo, WordPress etc.

100% translatable.

== Security ==

To report a security vulnerability, please review our [vulnerability disclosure policy](https://ayecode.io/vulnerability-disclosure-policy/).

== Installation ==

= Automatic installation =

Automatic installation is the easiest option. To do an automatic install of UsersWP - Social Login, log in to your WordPress dashboard, navigate to the Plugins menu and click Add New.
Search for "UsersWP Social Login" and click Install.

= Manual installation =

The manual installation method involves downloading UsersWP and uploading it to your webserver via your favourite FTP application. The WordPress codex will tell you more [here](http://codex.wordpress.org/Managing_Plugins#Manual_Plugin_Installation).

= Updating =

Automatic updates should seamlessly work. We always suggest you backup up your website before performing any automated update to avoid unforeseen problems.

== Frequently Asked Questions ==

No questions so far, but don't hesitate to ask!

== Screenshots ==

1. UWP Login (brand icons removed in screenshots due to WP rules).
2. WP Login (brand icons removed in screenshots due to WP rules).

== Changelog ==

= 1.5.12 - TBD =
* Unauthenticated shortcode execution via redirect_to on login and register forms - FIXED/SECURITY
* Improve social login requests, account linking and form security - FIXED/SECURITY
* Accounts awaiting moderation could log in via social login - FIXED/SECURITY
* Unknown provider could cause a fatal error - FIXED
* Social profile not saved when it contains long values - FIXED

= 1.5.11 - 2026-10-28 =
* Social login buttons lost the return URL when it had more than one query arg (the redirect_to was HTML escaped and not encoded), so the login could stall on "Processing, please wait..."; button URLs are now built with every arg encoded - FIXED

= 1.5.10 - 2026-09-09 =
* Social login could authenticate an existing WordPress account using a provider-asserted email address that the provider had not confirmed the user owned, allowing account takeover in some configurations. Email addresses are now only used to resolve an existing account when the provider positively confirms ownership; unconfirmed addresses are routed through account registration/linking instead. - FIXED/SECURITY
* The cached provider profile is now cleared from the session immediately after a login completes, so a replayed request can no longer reissue an auth cookie without a fresh round trip to the provider. - FIXED/SECURITY
* LinkedIn (OpenID) login now correctly recognises LinkedIn's verified-email signal instead of always treating the address as unverified. - FIXED

= 1.5.9 - 2026-08-19 =
* Hybridauth library upgraded to v3.13 - CHANGED
* Update Facebook Meta Graph API version to a latest 26.0 - CHANGED
* X (Twitter) login now uses OAuth 2.0 instead of the legacy OAuth 1.0. Replace your API keys with OAuth 2.0 keys. - BREAKING CHANGE

= 1.5.8 - 2026-08-17 =
* Registration via social login will assign user role set in user type and assign global option as fallback - CHANGED

= 1.5.7 - 2026-04-14 =
* Remove VKontakte support, We will add it back if anyone has the ability to help us test - CHANGED
* Remove LinkedIn API V1 support - CHANGED
* Remove Instagram social login support  - CHANGED
* Hybridauth library upgraded to v3.12 - CHANGED

= 1.5.6 - 2026-01-20 =
* User type assignment support for social login registration - ADDED

= 1.5.5 - 2025-12-03 =
* Update the documentation links for all providers in settings - CHANGED

= 1.5.4 - 2025-11-20 =
* Use esc_attr__() instead of esc_attr_e() for social login title output - FIXED

= 1.5.3 - 2025-09-24 =
* Remove authorisation if user email changed - FIXED
* Redirect to account page to get all required data of register form when using social login - ADDED
* Extensive logging/debugging for troubleshooting - ADDED

= 1.5.2 - 2025-03-31 =
* Hybridauth library upgraded to v3.11.0 - CHANGED
* Hybridauth library removed VK, manually added back - ADDED
* LinkedIn API v1 deprecated, Please setup LinkedIn OpenID option to continue use - IMPORTANT

= 1.4.0 - 2024-10-29 =
* Login redirect should prompt to choose Google account - CHANGED

= 1.3.27 =
* New user registration can fail if email IS verified as with Google - FIXED

= 1.3.26 =
* Update readme file for tested up to version 6.6

= 1.3.25 =
* Social Google Returns Blank Screen after authentication - FIXED

= 1.3.24 =
* Social login URL was not working in register popup - FIXED

= 1.3.23 =
* Update readme file for tested up to version 6.2

= 1.3.22 =
* BS5 compatibility changes - CHANGED

= 1.3.21 =
* Update readme file for tested up to version 6.1
* Social login users can't change password - FIXED

= 1.3.20 =
* Add options into db-language.php for translation compatibility - FIXED

= 1.3.19 =
* Update readme file for tested up to version 5.9

= 1.3.18 =
* Setting for user moderation in social login - ADDED
* Setting for assigning user role after successful social login - ADDED
* Redirection based on form from where the social login initiated - CHANGED
* Error page templates to override - ADDED
* Restrict addon compatibility - ADDED

= 1.3.17 =
* Social login design breaks when no title added from the settings - FIXED
* Form type argument to differentiate where the social login is displaying - ADDED

= 1.3.16 =
* Widgets compatibility changes - CHANGED

= 1.3.15 =
* Social login redirection issue for facebook login - FIXED
* Template for displaying social login which can be override in the theme - CHANGED
* Hybridauth library upgraded to v3.7.1 - CHANGED

= 1.3.14 =
* Update readme file for tested up to version 5.7

= 1.3.13 =
* Social login always redirects to home page when last login redirect is set - FIXED
* Don't allow to access auth URL directly - FIXED
* Allow copy auth URL on click in settings. - CHANGED
* Update avatar from social profile only if not set in UWP profile - CHANGED

= 1.3.12 =
* Update readme file for tested up to version 5.7

= 1.3.11 =
* Setting to disable social login on the WP admin register form - ADDED

= 1.3.10 =
* Remove icon on link user account form - FIXED

= 1.3.9 =
* Update readme file for tested up to version 5.5

= 1.3.8 =
* Send WP default registration email on new user login via social login - ADDED
* Allow to disable social login on wp-admin login form - ADDED
* Hybridauth library upgraded to v3.4.0 - CHANGED

= 1.3.7 =
* Filter 'uwp_social_login_button_html' added to be able to adjust the icon buttons output - ADDED

= 1.3.6 =
* Change the scopes for google social login - FIXED

= 1.3.5 =
* Don't show 'Login via Social' label if no social login configured or active - FIXED
* Change google icon as per their guideline - CHANGED

= 1.3.4 =
* Update readme file for tested up to version 5.4

= 1.3.3 =
* Social login add on runs before UsersWP on some sites causing issue - FIXED

= 1.3.2 =
* First WP.org release - YAY

= 1.3.1 =
* Facebook login not able to get the user's email and showing error - FIXED
* Changes for wp.org repo acceptance - CHANGED

= 1.2.2 =
* Changes to fix unknown column error for avatar usermeta - FIXED

= 1.2.1 =
* Don't create dummy email if email not returned by provider - FIXED

= 1.2.0 =
* Use Hybridauth latest library function for logout - FIXED
* Compatibility with new UWP core style updates - ADDED

= 1.0.10 =
* Session not available when user redirects back from social site - FIXED

= 1.0.9 =
* Upgrade Hybridauth library to V3 to make compatibility with linkedIn API V2 - CHANGED
* Auth URI changed due to change in Hybridauth V3. Auth URIs for all providers need to be changed - BREAKING CHANGE

= 1.0.8 =
* Integrate new settings interface - CHANGED

= 1.0.7 =
* Login with LinkedIn gives error due to destruct method - FIXED

= 1.0.6 =
* Social login is unable to create new user sometimes - FIXED
* GDV2 compatibility - ADDED
* Remove session path check as it shows error on few hostings - FIXED
* Use core WP functions in Uninstall functionality. - CHANGED

= 1.0.5 =
* Implement widget and gutenberg blocks using super duper class - CHANGED

= 1.0.4 =
* Fix login redirect to last page - FIXED
* Plugin uninstall functionality - ADDED

= 1.0.3 =
* Added graceful error message if session problems - ADDED

= 1.0.2 =
* Major code refactoring - CHANGED
* Docblocks added - ADDED
* Linked in sometimes does not connect because of trailing slash missing in subdomain - FIXED
* Delete social row when the user get deleted - ADDED

= 1.0.1 =
* Renamed some files - CHANGED
* Textdomain not being loaded correctly - FIXED
* Post method uses incorrect action name - FIXED
* Class names renamed from Users_WP to UsersWP for better naming and consistency - CHANGED

= 1.0.0 =
* First release.

== Upgrade Notice ==

TBA
