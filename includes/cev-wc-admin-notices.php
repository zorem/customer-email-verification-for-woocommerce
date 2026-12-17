<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Agents OS PRO offer shown on the Agents OS tab.
 *
 * Prints no admin notices any more; the class name is kept because other code
 * may call it.
 */
class WC_CEV_Admin_Notices_Under_WC_Admin {

	/**
	 * Instance of this class.
	 *
	 * @var object Class Instance
	 */
	private static $instance;

	/**
	 * Get the class instance
	 *
	 * @return WC_CEV_Admin_Notices_Under_WC_Admin
	*/
	public static function get_instance() {

		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Agents OS PRO offer: coupon code, discount (percent) and product link.
	 *
	 * Used by the Agents OS tab, and filterable through the plugin's established
	 * cev_agents_os_offer filter.
	 *
	 * @return array coupon (string), discount (int), url (string).
	 */
	public static function get_agents_os_offer() {
		$cev_offer_defaults = array(
			'coupon'   => 'AOS20',
			'discount' => 20,
			'url'      => 'https://www.zorem.com/product/agents-os/',
		);
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Plugin's established cev_ hook prefix (public API used by CEV PRO and integrations).
		$cev_offer = apply_filters( 'cev_agents_os_offer', $cev_offer_defaults );

		return wp_parse_args( (array) $cev_offer, $cev_offer_defaults );
	}

	/**
	 * Agents OS PRO product link with UTM tags for one placement.
	 *
	 * @param string $placement Placement slug for utm_content.
	 * @return string
	 */
	public static function get_agents_os_offer_url( $placement ) {
		$cev_offer = self::get_agents_os_offer();

		return add_query_arg(
			array(
				'utm_source'   => 'cev-free',
				'utm_medium'   => 'in-plugin',
				'utm_campaign' => 'agents-os',
				'utm_content'  => $placement,
			),
			$cev_offer['url']
		);
	}
}

/**
 * Returns an instance of WC_CEV_Admin_Notices_Under_WC_Admin.
 *
 * @since 1.6.5
 * @version 1.6.5
 *
 * @return WC_CEV_Admin_Notices_Under_WC_Admin
*/
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Established public API of this plugin; renaming breaks CEV PRO and customer code.
function WC_CEV_Admin_Notices_Under_WC_Admin() {
	static $instance;

	if ( ! isset( $instance ) ) {
		$instance = new WC_CEV_Admin_Notices_Under_WC_Admin();
	}

	return $instance;
}

/**
 * Register this class globally.
 *
 * Backward compatibility.
*/
WC_CEV_Admin_Notices_Under_WC_Admin();
