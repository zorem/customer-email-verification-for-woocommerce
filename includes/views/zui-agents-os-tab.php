<?php
// This template is include()d from inside a class method, so the variables
// below are function-scoped, not globals. PHPCS analyses the file in isolation
// and cannot see that, hence the false positives.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
/**
 * Agents OS tab body.
 *
 * Promotes Agents OS: a hero with the coupon offer and an illustration of CEV
 * connected to Agents OS over MCP, four feature cards and a How It Works strip.
 *
 * @package Customer_Email_Verification_For_WooCommerce
 * @since 2.8.9
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Offer (coupon, discount, link) shared with the Agents OS PRO admin notice;
// filterable through cev_agents_os_offer.
$cev_aos_offer   = WC_CEV_Admin_Notices_Under_WC_Admin::get_agents_os_offer();
$cev_aos_buy_url = WC_CEV_Admin_Notices_Under_WC_Admin::get_agents_os_offer_url( 'agents-os-tab' );

/* translators: %d: discount percentage, e.g. 20. */
$cev_aos_discount_label = sprintf( __( '%d%% OFF', 'customer-email-verification-for-woocommerce' ), (int) $cev_aos_offer['discount'] );

/* translators: %s: coupon code, e.g. AOS20. */
$cev_aos_copy_label = sprintf( __( 'Copy coupon code %s', 'customer-email-verification-for-woocommerce' ), $cev_aos_offer['coupon'] );


// Agents OS state: active (either build), installed but inactive, or missing.
if ( ! function_exists( 'get_plugins' ) ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
}
$cev_aos_file = '';
foreach ( array_keys( get_plugins() ) as $cev_aos_candidate ) {
	if ( 0 === strpos( $cev_aos_candidate, 'ai-agent-os-pro/' ) || 0 === strpos( $cev_aos_candidate, 'zorem-ai-agent-connector/' ) ) {
		$cev_aos_file = $cev_aos_candidate;
		break;
	}
}
if ( defined( 'AI_AGENT_OS_FILE' ) ) {
	$cev_aos_state  = 'active';
	$cev_aos_is_pro = 'ai-agent-os-pro.php' === basename( (string) AI_AGENT_OS_FILE );
} elseif ( '' !== $cev_aos_file ) {
	$cev_aos_state  = 'installed';
	$cev_aos_is_pro = 0 === strpos( $cev_aos_file, 'ai-agent-os-pro/' );
} else {
	$cev_aos_state  = 'missing';
	$cev_aos_is_pro = false;
}
$cev_aos_settings_url = admin_url( 'admin.php?page=ai-agent-os' );
$cev_aos_activate_url = '' !== $cev_aos_file ? wp_nonce_url( self_admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $cev_aos_file ) ), 'activate-plugin_' . $cev_aos_file ) : '';
$cev_aos_cta_class = $cev_aos_is_pro ? 'cev-aos-cta' : 'cev-aos-cta cev-aos-cta--secondary';
$cev_aos_free_url  = 'https://wordpress.org/plugins/zorem-ai-agent-connector/';

$cev_aos_features = array(
	array(
		'icon'  => 'sparkles',
		'tone'  => 'tint',
		'title' => __( 'Manage CEV with AI Agents', 'customer-email-verification-for-woocommerce' ),
		'text'  => __( 'Check verification status, view unverified users, and take actions using natural language.', 'customer-email-verification-for-woocommerce' ),
	),
	array(
		'icon'  => 'mcp',
		'tone'  => 'indigo',
		'title' => __( 'Use via MCP (Model Context Protocol)', 'customer-email-verification-for-woocommerce' ),
		'text'  => __( 'Connect CEV to AI apps like ChatGPT, Claude, or Grok using MCP for a seamless experience.', 'customer-email-verification-for-woocommerce' ),
	),
	array(
		'icon'  => 'settings',
		'tone'  => 'periwinkle',
		'title' => __( 'Automate Verification Tasks', 'customer-email-verification-for-woocommerce' ),
		'text'  => __( 'Build automations to send reminders, re-verify users, or update verification status.', 'customer-email-verification-for-woocommerce' ),
	),
	array(
		'icon'  => 'zap',
		'tone'  => 'deep',
		'title' => __( 'Work Inside Your Workflow', 'customer-email-verification-for-woocommerce' ),
		'text'  => __( 'Let AI agents handle CEV tasks alongside your other WooCommerce operations.', 'customer-email-verification-for-woocommerce' ),
	),
);

$cev_aos_steps = array(
	array(
		'icon' => 'download',
		'line' => __( 'Install', 'customer-email-verification-for-woocommerce' ),
		'sub'  => __( 'Agents OS', 'customer-email-verification-for-woocommerce' ),
	),
	array(
		'icon' => 'layers',
		'line' => __( 'Enable', 'customer-email-verification-for-woocommerce' ),
		'sub'  => __( 'CEV Ability', 'customer-email-verification-for-woocommerce' ),
	),
	array(
		'icon' => 'link',
		'line' => __( 'Connect via', 'customer-email-verification-for-woocommerce' ),
		'sub'  => __( 'MCP', 'customer-email-verification-for-woocommerce' ),
	),
	array(
		'icon' => 'sparkles',
		'line' => __( 'Use AI Agents to', 'customer-email-verification-for-woocommerce' ),
		'sub'  => __( 'manage CEV', 'customer-email-verification-for-woocommerce' ),
	),
);

// Inline Lucide icons (same pattern as the other CEV views).
$cev_icon = function ( $name, $size = 24 ) {
	$paths = array(
		'sparkles' => '<path d="M12 3l1.9 5.8a2 2 0 0 0 1.3 1.3L21 12l-5.8 1.9a2 2 0 0 0-1.3 1.3L12 21l-1.9-5.8a2 2 0 0 0-1.3-1.3L3 12l5.8-1.9a2 2 0 0 0 1.3-1.3z"/>',
		'rocket'   => '<path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z"/><path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z"/><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0"/><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"/>',
		'cart'     => '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>',
		'arrow'    => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
		'mcp'      => '<circle cx="12" cy="12" r="2.5"/><circle cx="4" cy="5" r="2"/><circle cx="20" cy="5" r="2"/><circle cx="4" cy="19" r="2"/><circle cx="20" cy="19" r="2"/><path d="M5.6 6.4l4.6 4M18.4 6.4l-4.6 4M5.6 17.6l4.6-4M18.4 17.6l-4.6-4"/>',
		'shield'   => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
		'link'     => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
		'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
		'zap'      => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>',
		'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
		'layers'   => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
		'check'    => '<path d="M20 6 9 17l-5-5"/>',
		'copy'     => '<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
	);
	$d = isset( $paths[ $name ] ) ? $paths[ $name ] : '';
	return '<svg class="zui-icon" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
};

$cev_print_html = function ( $html ) {
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Callers pass SVG built from constant markup with no user input; wp_kses_post would strip required SVG attributes.
	echo $html;
};

// Decorative robot for the hero illustration (constant markup).
$cev_aos_robot = '<svg class="cev-aos-robot" viewBox="0 0 210 300" fill="none" aria-hidden="true">'
	. '<defs><linearGradient id="cev-aos-robot-body" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#FFFFFF"/><stop offset="1" stop-color="#E0E3FD"/></linearGradient>'
	. '<linearGradient id="cev-aos-robot-visor" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#1E1B4B"/><stop offset="1" stop-color="#2E2A6B"/></linearGradient></defs>'
	. '<ellipse cx="105" cy="290" rx="70" ry="8" fill="#818CF8" opacity=".35"/>'
	. '<line x1="52" y1="38" x2="44" y2="10" stroke="#818CF8" stroke-width="4" stroke-linecap="round"/><circle cx="43" cy="8" r="7" fill="#4F46E5"/>'
	. '<rect x="22" y="30" width="166" height="128" rx="56" fill="url(#cev-aos-robot-body)" stroke="#E0E3FD" stroke-width="2"/>'
	. '<rect x="14" y="70" width="22" height="48" rx="11" fill="#818CF8"/><rect x="174" y="70" width="22" height="48" rx="11" fill="#818CF8"/>'
	. '<rect x="44" y="56" width="122" height="78" rx="36" fill="url(#cev-aos-robot-visor)"/>'
	. '<path d="M72 98c4-12 18-12 22 0" stroke="#818CF8" stroke-width="7" stroke-linecap="round"/><path d="M118 98c4-12 18-12 22 0" stroke="#818CF8" stroke-width="7" stroke-linecap="round"/>'
	. '<path d="M92 112c8 8 20 8 28 0" stroke="#818CF8" stroke-width="5" stroke-linecap="round"/>'
	. '<rect x="52" y="164" width="106" height="98" rx="40" fill="url(#cev-aos-robot-body)" stroke="#E0E3FD" stroke-width="2"/>'
	. '<rect x="86" y="196" width="40" height="34" rx="9" fill="#4F46E5"/>'
	. '<path d="M97 222l5-14 5 14M99 217h6M113 208v14" stroke="#FFFFFF" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>'
	. '<rect x="30" y="182" width="26" height="56" rx="13" fill="#E0E3FD" transform="rotate(14 43 210)"/>'
	. '<path d="M150 186c16-10 34-28 46-48" stroke="#E0E3FD" stroke-width="24" stroke-linecap="round"/>'
	. '<circle cx="198" cy="132" r="13" fill="#FFFFFF" stroke="#E0E3FD" stroke-width="2"/>'
	. '</svg>';

$cev_aos_sparks = '<svg class="cev-aos-ticket__sparks" width="48" height="44" viewBox="0 0 48 44" fill="none" stroke="#818CF8" stroke-width="4" stroke-linecap="round" aria-hidden="true"><path d="M6 4l4 12"/><path d="M22 14l10-8"/><path d="M20 30l18-4"/></svg>';

$cev_aos_step_arrow = '<svg class="cev-aos-how__arrow" width="30" height="16" viewBox="0 0 30 16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M1 8h26"/><path d="m21 2 6 6-6 6"/></svg>';
?>
<div class="cev-aos-page">

	<section class="cev-aos-hero">
		<div class="cev-aos-hero__copy">
			<span class="cev-aos-chip">
				<?php $cev_print_html( $cev_icon( 'rocket', 20 ) ); ?>
				<?php esc_html_e( 'Agents OS', 'customer-email-verification-for-woocommerce' ); ?>
			</span>
			<h2 class="cev-aos-hero__title"><?php esc_html_e( 'Supercharge CEV with Agents OS', 'customer-email-verification-for-woocommerce' ); ?></h2>
			<p class="cev-aos-hero__text"><?php esc_html_e( 'Connect CEV with Agents OS and use powerful AI agents via MCP to manage and automate your email verification tasks in WooCommerce.', 'customer-email-verification-for-woocommerce' ); ?></p>

			<?php if ( 'active' === $cev_aos_state ) : ?>
				<div class="cev-aos-status">
					<span class="cev-aos-status__icon"><?php $cev_print_html( $cev_icon( 'check', 22 ) ); ?></span>
					<span class="cev-aos-status__body">
						<strong class="cev-aos-status__title"><?php esc_html_e( 'Agents OS is active', 'customer-email-verification-for-woocommerce' ); ?></strong>
						<span class="cev-aos-status__text"><?php esc_html_e( 'Create an agent, turn on the CEV tools for it, and connect it to your AI app.', 'customer-email-verification-for-woocommerce' ); ?></span>
					</span>
				</div>
			<?php elseif ( 'installed' === $cev_aos_state ) : ?>
				<div class="cev-aos-status cev-aos-status--warning">
					<span class="cev-aos-status__icon"><?php $cev_print_html( $cev_icon( 'zap', 22 ) ); ?></span>
					<span class="cev-aos-status__body">
						<strong class="cev-aos-status__title"><?php esc_html_e( 'Agents OS is installed but not active', 'customer-email-verification-for-woocommerce' ); ?></strong>
						<span class="cev-aos-status__text"><?php esc_html_e( 'Activate it to let your AI agents use the CEV tools.', 'customer-email-verification-for-woocommerce' ); ?></span>
					</span>
				</div>
			<?php endif; ?>

			<?php if ( ! $cev_aos_is_pro ) : ?>
				<?php if ( 'missing' !== $cev_aos_state ) : ?>
					<p class="cev-aos-offer-lead"><?php esc_html_e( 'Using the free connector? Upgrade to Agents OS Pro and save with this coupon.', 'customer-email-verification-for-woocommerce' ); ?></p>
				<?php endif; ?>
				<button type="button" class="cev-aos-ticket" data-cev-copy="<?php echo esc_attr( $cev_aos_offer['coupon'] ); ?>" aria-label="<?php echo esc_attr( $cev_aos_copy_label ); ?>">
					<span class="cev-aos-ticket__code">
						<span class="cev-aos-ticket__label"><?php esc_html_e( 'Use Coupon Code', 'customer-email-verification-for-woocommerce' ); ?></span>
						<span class="cev-aos-ticket__value"><?php echo esc_html( $cev_aos_offer['coupon'] ); ?></span>
					</span>
					<span class="cev-aos-ticket__off"><span><?php echo esc_html( $cev_aos_discount_label ); ?></span></span>
					<span class="cev-aos-ticket__copied"><?php esc_html_e( 'Copied!', 'customer-email-verification-for-woocommerce' ); ?></span>
					<?php $cev_print_html( $cev_aos_sparks ); ?>
				</button>
			<?php endif; ?>

			<div class="cev-aos-actions">
				<?php if ( ! $cev_aos_is_pro ) : ?>
					<a class="cev-aos-cta" href="<?php echo esc_url( $cev_aos_buy_url ); ?>" target="_blank" rel="noopener noreferrer">
						<?php $cev_print_html( $cev_icon( 'cart', 20 ) ); ?>
						<?php if ( 'missing' === $cev_aos_state ) : ?>
							<?php esc_html_e( 'Get Agents OS Now', 'customer-email-verification-for-woocommerce' ); ?>
						<?php else : ?>
							<?php esc_html_e( 'Get Agents OS Pro', 'customer-email-verification-for-woocommerce' ); ?>
						<?php endif; ?>
						<?php $cev_print_html( $cev_icon( 'arrow', 18 ) ); ?>
					</a>
				<?php endif; ?>
				<?php if ( 'active' === $cev_aos_state ) : ?>
					<a class="<?php echo esc_attr( $cev_aos_cta_class ); ?>" href="<?php echo esc_url( $cev_aos_settings_url ); ?>">
						<?php $cev_print_html( $cev_icon( 'settings', 20 ) ); ?>
						<?php esc_html_e( 'Open Agents OS Settings', 'customer-email-verification-for-woocommerce' ); ?>
						<?php $cev_print_html( $cev_icon( 'arrow', 18 ) ); ?>
					</a>
				<?php elseif ( 'installed' === $cev_aos_state && current_user_can( 'activate_plugins' ) ) : ?>
					<a class="<?php echo esc_attr( $cev_aos_cta_class ); ?>" href="<?php echo esc_url( $cev_aos_activate_url ); ?>">
						<?php $cev_print_html( $cev_icon( 'zap', 20 ) ); ?>
						<?php esc_html_e( 'Activate Agents OS', 'customer-email-verification-for-woocommerce' ); ?>
						<?php $cev_print_html( $cev_icon( 'arrow', 18 ) ); ?>
					</a>
				<?php endif; ?>
			</div>

			<?php if ( 'installed' === $cev_aos_state && ! current_user_can( 'activate_plugins' ) ) : ?>
				<p class="cev-aos-cta-note"><?php esc_html_e( 'Ask a site administrator to activate it.', 'customer-email-verification-for-woocommerce' ); ?></p>
			<?php endif; ?>
			<?php if ( ! $cev_aos_is_pro ) : ?>
				<p class="cev-aos-cta-note"><?php esc_html_e( 'Click the coupon to copy it, then apply it at checkout.', 'customer-email-verification-for-woocommerce' ); ?></p>
			<?php endif; ?>
			<?php if ( 'missing' === $cev_aos_state ) : ?>
				<p class="cev-aos-cta-note cev-aos-upgrade">
					<?php esc_html_e( 'Just trying it out?', 'customer-email-verification-for-woocommerce' ); ?>
					<a href="<?php echo esc_url( $cev_aos_free_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Install the free Zorem AI Agent Connector', 'customer-email-verification-for-woocommerce' ); ?></a>
				</p>
			<?php endif; ?>
		</div>

		<div class="cev-aos-art" aria-hidden="true">
			<span class="cev-aos-art__dash"></span>
			<span class="cev-aos-art__mcp">
				<?php $cev_print_html( $cev_icon( 'mcp', 30 ) ); ?>
				<?php esc_html_e( 'MCP', 'customer-email-verification-for-woocommerce' ); ?>
			</span>
			<div class="cev-aos-laptop">
				<div class="cev-aos-laptop__screen">
					<div class="cev-aos-laptop__inner">
						<span class="cev-aos-laptop__dots"><i></i><i></i><i></i></span>
						<div class="cev-aos-laptop__pair">
							<span class="cev-aos-tile">
								<span class="cev-aos-tile__icon cev-aos-tile__icon--cev"><?php $cev_print_html( $cev_icon( 'shield', 30 ) ); ?></span>
								<?php esc_html_e( 'CEV', 'customer-email-verification-for-woocommerce' ); ?>
							</span>
							<span class="cev-aos-laptop__link"><?php $cev_print_html( $cev_icon( 'link', 22 ) ); ?></span>
							<span class="cev-aos-tile">
								<span class="cev-aos-tile__icon cev-aos-tile__icon--aos"><?php $cev_print_html( $cev_icon( 'sparkles', 28 ) ); ?></span>
								<?php esc_html_e( 'Agents OS', 'customer-email-verification-for-woocommerce' ); ?>
							</span>
						</div>
					</div>
				</div>
				<div class="cev-aos-laptop__base"></div>
			</div>
			<?php $cev_print_html( $cev_aos_robot ); ?>
		</div>
	</section>

	<h3 class="cev-aos-features__title"><?php esc_html_e( 'What You Can Do with Agents OS + CEV', 'customer-email-verification-for-woocommerce' ); ?></h3>
	<div class="cev-aos-features">
		<?php foreach ( $cev_aos_features as $cev_aos_feature ) : ?>
			<div class="cev-aos-feature">
				<div class="cev-aos-feature__top">
					<span class="cev-aos-feature__icon cev-aos-feature__icon--<?php echo esc_attr( $cev_aos_feature['tone'] ); ?>"><?php $cev_print_html( $cev_icon( $cev_aos_feature['icon'] ) ); ?></span>
					<h4 class="cev-aos-feature__name"><?php echo esc_html( $cev_aos_feature['title'] ); ?></h4>
				</div>
				<p class="cev-aos-feature__text"><?php echo esc_html( $cev_aos_feature['text'] ); ?></p>
			</div>
		<?php endforeach; ?>
	</div>

	<div class="cev-aos-how">
		<h3 class="cev-aos-how__title"><?php esc_html_e( 'How It Works', 'customer-email-verification-for-woocommerce' ); ?></h3>
		<?php foreach ( $cev_aos_steps as $cev_aos_index => $cev_aos_step ) : ?>
			<?php
			if ( 0 < $cev_aos_index ) {
				$cev_print_html( $cev_aos_step_arrow );
			}
			?>
			<div class="cev-aos-how__step">
				<span class="cev-aos-how__icon"><?php $cev_print_html( $cev_icon( $cev_aos_step['icon'] ) ); ?></span>
				<span class="cev-aos-how__text"><?php echo esc_html( $cev_aos_step['line'] ); ?><br><?php echo esc_html( $cev_aos_step['sub'] ); ?></span>
			</div>
		<?php endforeach; ?>
	</div>

</div>

<script>
// Copy the coupon code when the ticket is clicked. No user-facing strings here:
// the "Copied!" label is rendered (translated) in the markup and shown via CSS.
( function () {
	var ticket = document.querySelector( '.cev-aos-ticket[data-cev-copy]' );
	if ( ! ticket ) {
		return;
	}
	ticket.addEventListener( 'click', function () {
		var code = ticket.getAttribute( 'data-cev-copy' );
		var done = function () {
			ticket.classList.add( 'is-copied' );
			setTimeout( function () {
				ticket.classList.remove( 'is-copied' );
			}, 1800 );
		};
		if ( navigator.clipboard && window.isSecureContext ) {
			navigator.clipboard.writeText( code ).then( done );
			return;
		}
		var field = document.createElement( 'textarea' );
		field.value = code;
		field.setAttribute( 'readonly', '' );
		field.style.position = 'absolute';
		field.style.left = '-9999px';
		document.body.appendChild( field );
		field.select();
		try {
			document.execCommand( 'copy' );
			done();
		} catch ( err ) {}
		document.body.removeChild( field );
	} );
} )();
</script>
