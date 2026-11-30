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
		// Remember when the plugin was first seen, for the review notice grace period.
		add_action( 'admin_init', array( $this, 'record_first_seen' ) );

		// "Leave us a review" request (ZUI plugin notice).
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_review_notice_styles' ) );
		add_action( 'admin_notices', array( $this, 'admin_notice_review' ) );
		add_action( 'admin_init', array( $this, 'review_notice_actions' ) );

		// Black Friday 2026 CEV PRO sale (ZUI plugin notice, dismissible per user).
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_bfcm_notice_styles' ) );
		add_action( 'admin_notices', array( $this, 'admin_notice_bfcm' ) );
		add_action( 'admin_init', array( $this, 'bfcm_notice_ignore' ) );
	}

	/**
	 * First moment of the Black Friday sale (site timezone).
	 */
	const BFCM_START = '2026-11-19 00:00:00';

	/**
	 * Last moment of the Black Friday sale (site timezone, inclusive). Both the
	 * admin notice and the settings banner hide on their own after this.
	 */
	const BFCM_END = '2026-12-01 23:59:59';

	/**
	 * Black Friday coupon code.
	 */
	const BFCM_COUPON = 'BFCM40';

	/**
	 * Black Friday discount, as shown to the customer.
	 */
	const BFCM_DISCOUNT = '40%';

	/**
	 * Regular CEV PRO single-site yearly price (zorem.com).
	 */
	const BFCM_REGULAR_PRICE = '$119';

	/**
	 * CEV PRO price after the Black Friday discount.
	 */
	const BFCM_SALE_PRICE = '$71.40';

	/**
	 * User meta key set when a user dismisses the Black Friday notice.
	 */
	const BFCM_DISMISSED_META = 'cev_bfcm_2026_notice_dismissed';

	/**
	 * Black Friday sale end as a Unix timestamp.
	 *
	 * @return int
	 */
	public static function get_bfcm_end_ts() {
		return ( new DateTimeImmutable( self::BFCM_END, wp_timezone() ) )->getTimestamp();
	}

	/**
	 * Whether the Black Friday sale is running right now.
	 *
	 * @return bool
	 */
	public static function is_bfcm_running() {
		$cev_start = ( new DateTimeImmutable( self::BFCM_START, wp_timezone() ) )->getTimestamp();
		$cev_now   = time();

		return $cev_now >= $cev_start && $cev_now <= self::get_bfcm_end_ts();
	}

	/**
	 * CEV PRO product link for a Black Friday placement.
	 *
	 * @param string $placement Placement slug for utm_content.
	 * @return string
	 */
	public static function get_bfcm_url( $placement ) {
		return add_query_arg( 'utm_campaign', 'black-friday-2026', woo_customer_email_verification()->get_pro_upgrade_url( $placement ) );
	}

	/**
	 * Upgrade button label, e.g. "Upgrade → $71.40".
	 *
	 * @return string
	 */
	public static function get_bfcm_button_label() {
		/* translators: %s: CEV PRO price after the Black Friday discount, e.g. $71.40. */
		$cev_label = __( 'Upgrade → %s', 'customer-email-verification-for-woocommerce' );
		return sprintf( $cev_label, self::BFCM_SALE_PRICE );
	}

	/**
	 * Black Friday headline, e.g. "Black Friday: 40% off CEV PRO — only sale of the year".
	 *
	 * @return string
	 */
	public static function get_bfcm_title() {
		/* translators: %s: discount, e.g. 40%. */
		$cev_title = __( 'Black Friday: %s off Customer Email Verification PRO — only sale of the year', 'customer-email-verification-for-woocommerce' );
		return sprintf( $cev_title, self::BFCM_DISCOUNT );
	}

	/**
	 * Print the offer detail line: coupon, price, terms and end date.
	 */
	public static function render_bfcm_meta() {
		/* translators: %s: date the Black Friday sale ends. */
		$cev_ends = __( 'Ends %s', 'customer-email-verification-for-woocommerce' );
		$cev_ends = sprintf( $cev_ends, date_i18n( get_option( 'date_format' ), self::get_bfcm_end_ts() ) );
		?>
		<span class="cev-bfcm-meta">
			<span class="cev-bfcm-meta__item">
				<?php esc_html_e( 'Use code', 'customer-email-verification-for-woocommerce' ); ?>
				<code class="cev-bfcm-meta__code"><?php echo esc_html( self::BFCM_COUPON ); ?></code>
				<?php esc_html_e( 'at checkout', 'customer-email-verification-for-woocommerce' ); ?>
			</span>
			<span class="cev-bfcm-meta__item">
				<s class="cev-bfcm-meta__was"><?php echo esc_html( self::BFCM_REGULAR_PRICE ); ?></s>
				&rarr;
				<strong class="cev-bfcm-meta__now"><?php echo esc_html( self::BFCM_SALE_PRICE ); ?></strong>
			</span>
			<span class="cev-bfcm-meta__item"><?php esc_html_e( 'New purchases only', 'customer-email-verification-for-woocommerce' ); ?></span>
			<span class="cev-bfcm-meta__item"><?php echo esc_html( $cev_ends ); ?></span>
		</span>
		<?php
	}

	/**
	 * Whether the Black Friday notice should show on this request.
	 *
	 * Rules: only during the sale, store managers only, not when CEV PRO is
	 * active, not on the CEV settings page (it has its own banner there) and
	 * hidden for a user once they dismiss it.
	 *
	 * @return bool
	 */
	public function should_show_bfcm_notice() {
		if ( ! self::is_bfcm_running() || class_exists( 'customer_email_verification_pro' ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return false;
		}

		if ( get_user_meta( get_current_user_id(), self::BFCM_DISMISSED_META, true ) ) {
			return false;
		}

		// Read-only check of which admin screen we are on, not form processing.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended
		$cev_current_page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
		if ( 'customer-email-verification-for-woocommerce' === $cev_current_page ) {
			return false;
		}

		return true;
	}

	/**
	 * Load the ZUI plugin-notice component on screens that show the notice.
	 */
	public function enqueue_bfcm_notice_styles() {
		if ( ! $this->should_show_bfcm_notice() ) {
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
			'.zui-pnotice.cev-bfcm-notice{clear:both;width:auto;margin-inline-end:20px;--zui-pnotice-accent:#0f172a;--zui-pnotice-avatar-bg:#0f172a;--zui-pnotice-avatar-color:#fbbf24}'
			. '@media (max-width:782px){.zui-pnotice.cev-bfcm-notice{margin-inline-end:10px}}'
			. '.cev-bfcm-notice .zui-pnotice__close{text-decoration:none}'
			. '.cev-bfcm-meta{display:flex;flex-wrap:wrap;align-items:center;column-gap:6px;row-gap:4px;font-size:13px;line-height:1.6;color:var(--zui-text-muted,#64748b)}'
			. '.cev-bfcm-meta__item{display:inline-flex;align-items:center;gap:5px}'
			. '.cev-bfcm-meta__item+.cev-bfcm-meta__item:before{content:"\00b7";margin-inline-end:6px;color:var(--zui-text-muted,#94a3b8)}'
			. '.cev-bfcm-meta__code{display:inline-block;margin:0;padding:1px 8px;background:#f8fafc;border:1px dashed #cbd5e1;border-radius:4px;color:#0f172a;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:12px;font-weight:700;letter-spacing:.06em;user-select:all}'
			. '.cev-bfcm-meta__was{color:#94a3b8}'
			. '.cev-bfcm-meta__now{color:#0f172a;font-weight:700}'
		);
	}

	/**
	 * Black Friday notice - 40% off CEV PRO with coupon BFCM40.
	 */
	public function admin_notice_bfcm() {
		if ( ! $this->should_show_bfcm_notice() ) {
			return;
		}

		if ( ! function_exists( 'Zorem\UI\icon' ) ) {
			require_once woo_customer_email_verification()->get_plugin_path() . '/assets/zui/icons.php';
		}

		$cev_dismiss_url = wp_nonce_url( add_query_arg( 'cev-bfcm-notice-dismiss', '1' ), 'cev_bfcm_notice_dismiss', 'cev_bfcm_nonce' );
		?>
		<div class="zui-pnotice cev-bfcm-notice" role="status">
			<span class="zui-pnotice__avatar" aria-hidden="true">
				<?php \Zorem\UI\icon( 'zap' ); ?>
			</span>

			<div class="zui-pnotice__body">
				<strong class="zui-pnotice__title"><?php echo esc_html( self::get_bfcm_title() ); ?></strong>
				<p class="zui-pnotice__text"><?php self::render_bfcm_meta(); ?></p>

				<div class="zui-pnotice__actions">
					<a class="zui-pnotice__btn" href="<?php echo esc_url( self::get_bfcm_url( 'bfcm-admin-notice' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( self::get_bfcm_button_label() ); ?></a>
				</div>
			</div>

			<a class="zui-pnotice__close" href="<?php echo esc_url( $cev_dismiss_url ); ?>" aria-label="<?php esc_attr_e( 'Dismiss this notice.', 'customer-email-verification-for-woocommerce' ); ?>">&times;</a>
		</div>
		<?php
	}

	/**
	 * Hide the Black Friday notice for the current user after a nonce-checked dismiss.
	 */
	public function bfcm_notice_ignore() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended -- Nonce is verified below before anything is saved.
		$cev_dismiss_requested = isset( $_GET['cev-bfcm-notice-dismiss'] );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended -- This is the nonce value itself.
		$cev_notice_nonce = isset( $_GET['cev_bfcm_nonce'] ) ? sanitize_text_field( wp_unslash( $_GET['cev_bfcm_nonce'] ) ) : '';

		if ( ! $cev_dismiss_requested || '' === $cev_notice_nonce ) {
			return;
		}
		if ( ! wp_verify_nonce( $cev_notice_nonce, 'cev_bfcm_notice_dismiss' ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		update_user_meta( get_current_user_id(), self::BFCM_DISMISSED_META, time() );
		wp_safe_redirect( remove_query_arg( array( 'cev-bfcm-notice-dismiss', 'cev_bfcm_nonce' ) ) );
		exit;
	}

	/**
	 * WordPress.org page where store owners leave a review.
	 */
	const REVIEW_URL = 'https://wordpress.org/plugins/customer-email-verification-for-woocommerce/';

	/**
	 * Days after install before the review notice may appear.
	 */
	const REVIEW_GRACE_DAYS = 7;

	/**
	 * Days the review notice stays hidden after "Maybe later".
	 */
	const REVIEW_SNOOZE_DAYS = 30;

	/**
	 * Option holding the timestamp the plugin was first seen in wp-admin.
	 */
	const FIRST_SEEN_OPTION = 'cev_free_first_seen_at';

	/**
	 * Option set once the review notice is closed for good ("I already did" or the close button).
	 */
	const REVIEW_DISMISSED_OPTION = 'cev_review_notice_dismissed_at';

	/**
	 * Option holding the timestamp of the last "Maybe later".
	 */
	const REVIEW_SNOOZED_OPTION = 'cev_review_notice_snoozed_at';

	/**
	 * Store the first-seen timestamp once. Existing installs get it on the
	 * first admin page load after updating.
	 */
	public function record_first_seen() {
		if ( ! get_option( self::FIRST_SEEN_OPTION ) ) {
			update_option( self::FIRST_SEEN_OPTION, time(), false );
		}
	}

	/**
	 * Whether at least one customer has verified their email.
	 *
	 * Once true it is stored permanently; a negative answer is cached for
	 * 12 hours so the user query runs at most twice a day.
	 *
	 * @return bool
	 */
	public function has_verified_customer() {
		if ( get_option( 'cev_has_verified_customer' ) ) {
			return true;
		}
		if ( get_transient( 'cev_has_verified_customer_check' ) ) {
			return false;
		}

		$cev_verified = get_users(
			array(
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Single-row lookup, result cached in an option/transient.
				'meta_key'    => 'customer_email_verified',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Single-row lookup, result cached in an option/transient.
				'meta_value'  => 'true',
				'number'      => 1,
				'fields'      => 'ID',
				'count_total' => false,
			)
		);

		if ( ! empty( $cev_verified ) ) {
			update_option( 'cev_has_verified_customer', 1, false );
			return true;
		}

		set_transient( 'cev_has_verified_customer_check', 1, 12 * HOUR_IN_SECONDS );
		return false;
	}

	/**
	 * Whether the review notice should show on this request.
	 *
	 * Rules: store managers only, not when CEV PRO is active, not in the first
	 * 7 days, only after the first verified customer, hidden for 30 days after
	 * "Maybe later" and never shown again once closed for good.
	 *
	 * @return bool
	 */
	public function should_show_review_notice() {
		if ( class_exists( 'customer_email_verification_pro' ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return false;
		}

		if ( get_option( self::REVIEW_DISMISSED_OPTION ) ) {
			return false;
		}

		$cev_first_seen = (int) get_option( self::FIRST_SEEN_OPTION, 0 );
		if ( 0 === $cev_first_seen || ( time() - $cev_first_seen ) < self::REVIEW_GRACE_DAYS * DAY_IN_SECONDS ) {
			return false;
		}

		$cev_snoozed = (int) get_option( self::REVIEW_SNOOZED_OPTION, 0 );
		if ( 0 !== $cev_snoozed && ( time() - $cev_snoozed ) < self::REVIEW_SNOOZE_DAYS * DAY_IN_SECONDS ) {
			return false;
		}

		return $this->has_verified_customer();
	}

	/**
	 * Load the ZUI plugin-notice component on screens that show the notice.
	 */
	public function enqueue_review_notice_styles() {
		if ( ! $this->should_show_review_notice() ) {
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
			'.zui-pnotice.cev-review-notice{clear:both;width:auto;margin-inline-end:20px;--zui-pnotice-avatar-bg:#fef3c7;--zui-pnotice-avatar-color:#d97706}'
			. '@media (max-width:782px){.zui-pnotice.cev-review-notice{margin-inline-end:10px}}'
			. '.cev-review-notice .zui-pnotice__close{text-decoration:none}'
		);
	}

	/**
	 * Build a nonce-protected link for one of the review notice actions.
	 *
	 * @param string $cev_action One of 'later' or 'done'.
	 * @return string
	 */
	public function get_review_action_url( $cev_action ) {
		return wp_nonce_url( add_query_arg( 'cev-review-notice', $cev_action ), 'cev_review_notice', 'cev_review_nonce' );
	}

	/**
	 * Review request notice - links to the WordPress.org review form.
	 */
	public function admin_notice_review() {
		if ( ! $this->should_show_review_notice() ) {
			return;
		}

		if ( ! function_exists( 'Zorem\UI\icon' ) ) {
			require_once woo_customer_email_verification()->get_plugin_path() . '/assets/zui/icons.php';
		}
		?>
		<div class="zui-pnotice cev-review-notice" role="status">
			<span class="zui-pnotice__avatar" aria-hidden="true">
				<?php \Zorem\UI\icon( 'star' ); ?>
			</span>

			<div class="zui-pnotice__body">
				<strong class="zui-pnotice__title"><?php esc_html_e( 'Enjoying Customer Email Verification? Please leave us a review', 'customer-email-verification-for-woocommerce' ); ?></strong>
				<p class="zui-pnotice__text"><?php esc_html_e( 'A quick review on WordPress.org helps other store owners find the plugin and keeps us improving it. It only takes a minute.', 'customer-email-verification-for-woocommerce' ); ?></p>

				<div class="zui-pnotice__actions">
					<a class="zui-pnotice__btn" href="<?php echo esc_url( self::REVIEW_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Leave a review', 'customer-email-verification-for-woocommerce' ); ?></a>
					<a class="zui-pnotice__btn zui-pnotice__btn--ghost" href="<?php echo esc_url( $this->get_review_action_url( 'later' ) ); ?>"><?php esc_html_e( 'Maybe later', 'customer-email-verification-for-woocommerce' ); ?></a>
					<a class="zui-pnotice__link" href="<?php echo esc_url( $this->get_review_action_url( 'done' ) ); ?>"><?php esc_html_e( 'I already did', 'customer-email-verification-for-woocommerce' ); ?></a>
				</div>
			</div>

			<a class="zui-pnotice__close" href="<?php echo esc_url( $this->get_review_action_url( 'done' ) ); ?>" aria-label="<?php esc_attr_e( 'Dismiss this notice.', 'customer-email-verification-for-woocommerce' ); ?>">&times;</a>
		</div>
		<?php
	}

	/**
	 * Handle "Maybe later" (snooze 30 days) and "I already did" / close
	 * (hide for good) after a nonce check.
	 */
	public function review_notice_actions() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended -- Nonce is verified below before anything is saved.
		$cev_action = isset( $_GET['cev-review-notice'] ) ? sanitize_key( wp_unslash( $_GET['cev-review-notice'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended -- This is the nonce value itself.
		$cev_notice_nonce = isset( $_GET['cev_review_nonce'] ) ? sanitize_text_field( wp_unslash( $_GET['cev_review_nonce'] ) ) : '';

		if ( '' === $cev_action || '' === $cev_notice_nonce ) {
			return;
		}
		if ( ! wp_verify_nonce( $cev_notice_nonce, 'cev_review_notice' ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		if ( 'later' === $cev_action ) {
			update_option( self::REVIEW_SNOOZED_OPTION, time(), false );
		} elseif ( 'done' === $cev_action ) {
			update_option( self::REVIEW_DISMISSED_OPTION, time(), false );
		}

		wp_safe_redirect( remove_query_arg( array( 'cev-review-notice', 'cev_review_nonce' ) ) );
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
