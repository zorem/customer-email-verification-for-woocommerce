<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WC_CEV_Admin_Notices_Under_WC_Admin {

	/**
	 * Instance of this class.
	 *
	 * @var object Class Instance
	 */
	private static $instance;

	/**
	 * Initialize the main plugin function
	*/
	public function __construct() {
		$this->init();
	}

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
	 * Register the admin notice hooks.
	 */
	public function init() {
		// Agents OS PRO promotion with coupon code (ZUI plugin notice, dismissible per user).
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_agents_os_pro_notice_styles' ) );
		add_action( 'admin_notices', array( $this, 'admin_notice_agents_os_pro' ) );
		add_action( 'admin_init', array( $this, 'agents_os_pro_notice_ignore' ) );
	}

	/**
	 * Main file of the Agents OS PRO plugin, relative to the plugins folder.
	 */
	const AGENTS_OS_PRO_PLUGIN_FILE = 'ai-agent-os-pro/ai-agent-os-pro.php';

	/**
	 * User meta key set when a user dismisses the Agents OS PRO notice.
	 */
	const AGENTS_OS_PRO_DISMISSED_META = 'cev_agents_os_pro_notice_dismissed';

	/**
	 * Agents OS PRO offer: coupon code, discount (percent) and product link.
	 *
	 * Shared by the admin notice and the Agents OS tab, and filterable through
	 * the plugin's established cev_agents_os_offer filter.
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

	/**
	 * Whether Agents OS PRO is installed and active on this site.
	 *
	 * @return bool
	 */
	public function is_agents_os_pro_active() {
		if ( defined( 'AI_AGENT_OS_FILE' ) && 'ai-agent-os-pro.php' === basename( (string) AI_AGENT_OS_FILE ) ) {
			return true;
		}

		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		return is_plugin_active( self::AGENTS_OS_PRO_PLUGIN_FILE );
	}

	/**
	 * Whether the Agents OS PRO notice should show on this request.
	 *
	 * Rules: store managers only, not when Agents OS PRO is already active,
	 * not on the CEV Agents OS tab (it shows the same offer) and hidden for a
	 * user once they dismiss it.
	 *
	 * @return bool
	 */
	public function should_show_agents_os_pro_notice() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return false;
		}

		if ( get_user_meta( get_current_user_id(), self::AGENTS_OS_PRO_DISMISSED_META, true ) ) {
			return false;
		}

		// Read-only check of which admin screen we are on, not form processing.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended
		$cev_current_page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended
		$cev_current_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : '';
		if ( 'customer-email-verification-for-woocommerce' === $cev_current_page && 'agents-os' === $cev_current_tab ) {
			return false;
		}

		return ! $this->is_agents_os_pro_active();
	}

	/**
	 * Load the ZUI plugin-notice component on screens that show the notice.
	 */
	public function enqueue_agents_os_pro_notice_styles() {
		if ( ! $this->should_show_agents_os_pro_notice() ) {
			return;
		}

		$cev_zui_url = woo_customer_email_verification()->plugin_dir_url() . 'assets/zui/';
		$cev_zui_dir = woo_customer_email_verification()->get_plugin_path() . '/assets/zui/';
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local VERSION file of the bundled library.
		$cev_zui_ver = is_readable( $cev_zui_dir . 'VERSION' ) ? trim( file_get_contents( $cev_zui_dir . 'VERSION' ) ) : woo_customer_email_verification()->version;

		wp_enqueue_style( 'zui-plugin-notice', $cev_zui_url . 'css/components/plugin-notice.css', array(), $cev_zui_ver );
		wp_add_inline_style(
			'zui-plugin-notice',
			// Full width: clear the floated Screen Options / Help tabs (a flex box would
			// otherwise shrink beside them) and keep core's 20px right gutter.
			'.zui-pnotice.cev-agents-os-pro-notice{clear:both;width:auto;margin-inline-end:20px;--zui-pnotice-avatar-bg:#ede9fe;--zui-pnotice-avatar-color:#7c3aed}'
			. '@media (max-width:782px){.zui-pnotice.cev-agents-os-pro-notice{margin-inline-end:10px}}'
			. '.cev-agents-os-pro-notice .zui-pnotice__close{text-decoration:none}'
			. '.cev-aos-notice-meta{display:flex;flex-wrap:wrap;align-items:center;gap:5px;margin-top:6px;font-size:13px;line-height:1.6;color:var(--zui-text-muted,#64748b)}'
			. '.cev-aos-notice-meta__code{display:inline-block;margin:0;padding:1px 8px;background:#f8fafc;border:1px dashed #cbd5e1;border-radius:4px;color:#0f172a;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:12px;font-weight:700;letter-spacing:.06em;user-select:all}'
		);
	}

	/**
	 * Agents OS PRO notice - discount on Agents OS PRO with a coupon code.
	 */
	public function admin_notice_agents_os_pro() {
		if ( ! $this->should_show_agents_os_pro_notice() ) {
			return;
		}

		if ( ! function_exists( 'Zorem\UI\icon' ) ) {
			require_once woo_customer_email_verification()->get_plugin_path() . '/assets/zui/icons.php';
		}

		$cev_offer       = self::get_agents_os_offer();
		$cev_dismiss_url = wp_nonce_url( add_query_arg( 'cev-agents-os-pro-notice-dismiss', '1' ), 'cev_agents_os_pro_notice_dismiss', 'cev_agents_os_pro_nonce' );

		/* translators: %d: discount percentage, e.g. 20. */
		$cev_title = __( 'Manage email verification with AI — %d%% off Agents OS PRO', 'customer-email-verification-for-woocommerce' );
		$cev_title = sprintf( $cev_title, (int) $cev_offer['discount'] );

		/* translators: %d: discount percentage, e.g. 20. */
		$cev_button = __( 'Get Agents OS PRO — %d%% off', 'customer-email-verification-for-woocommerce' );
		$cev_button = sprintf( $cev_button, (int) $cev_offer['discount'] );
		?>
		<div class="zui-pnotice cev-agents-os-pro-notice" role="status">
			<span class="zui-pnotice__avatar" aria-hidden="true">
				<?php \Zorem\UI\icon( 'sparkles' ); ?>
			</span>

			<div class="zui-pnotice__body">
				<strong class="zui-pnotice__title"><?php echo esc_html( $cev_title ); ?></strong>
				<p class="zui-pnotice__text"><?php esc_html_e( 'Connect Claude, ChatGPT and other AI apps to your store over MCP. Let AI agents check verification status, find unverified users and handle your WooCommerce tasks in plain language.', 'customer-email-verification-for-woocommerce' ); ?></p>
				<p class="cev-aos-notice-meta">
					<?php esc_html_e( 'Use code', 'customer-email-verification-for-woocommerce' ); ?>
					<code class="cev-aos-notice-meta__code"><?php echo esc_html( $cev_offer['coupon'] ); ?></code>
					<?php esc_html_e( 'at checkout', 'customer-email-verification-for-woocommerce' ); ?>
				</p>

				<div class="zui-pnotice__actions">
					<a class="zui-pnotice__btn" href="<?php echo esc_url( self::get_agents_os_offer_url( 'agents-os-pro-admin-notice' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $cev_button ); ?></a>
				</div>
			</div>

			<a class="zui-pnotice__close" href="<?php echo esc_url( $cev_dismiss_url ); ?>" aria-label="<?php esc_attr_e( 'Dismiss this notice.', 'customer-email-verification-for-woocommerce' ); ?>">&times;</a>
		</div>
		<?php
	}

	/**
	 * Hide the Agents OS PRO notice for the current user after a nonce-checked dismiss.
	 */
	public function agents_os_pro_notice_ignore() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended -- Nonce is verified below before anything is saved.
		$cev_dismiss_requested = isset( $_GET['cev-agents-os-pro-notice-dismiss'] );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended -- This is the nonce value itself.
		$cev_notice_nonce = isset( $_GET['cev_agents_os_pro_nonce'] ) ? sanitize_text_field( wp_unslash( $_GET['cev_agents_os_pro_nonce'] ) ) : '';

		if ( ! $cev_dismiss_requested || '' === $cev_notice_nonce ) {
			return;
		}
		if ( ! wp_verify_nonce( $cev_notice_nonce, 'cev_agents_os_pro_notice_dismiss' ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		update_user_meta( get_current_user_id(), self::AGENTS_OS_PRO_DISMISSED_META, time() );
		wp_safe_redirect( remove_query_arg( array( 'cev-agents-os-pro-notice-dismiss', 'cev_agents_os_pro_nonce' ) ) );
		exit;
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
