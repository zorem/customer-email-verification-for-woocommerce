<?php
// This template is include()d from inside a class method, so the variables
// below are function-scoped, not globals. PHPCS analyses the file in isolation
// and cannot see that, hence the false positives.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
/**
 * Agents OS tab body.
 *
 * Presents the plugin as the Email Verification Agent in Agents OS: a banner
 * with the coupon offer, how it works in four steps, what the agent can and
 * will not do, an example chat and a closing call to action.
 *
 * Every line here must match what the plugin's cev/ abilities really do; see
 * includes/abilities/skill.md before changing the lists.
 *
 * @package Customer_Email_Verification_For_WooCommerce
 * @since 2.8.9
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Offer (coupon, discount, link), filterable through cev_agents_os_offer.
$cev_aos_offer   = WC_CEV_Admin_Notices_Under_WC_Admin::get_agents_os_offer();
$cev_aos_buy_url = WC_CEV_Admin_Notices_Under_WC_Admin::get_agents_os_offer_url( 'agents-os-tab' );

/* translators: %d: discount percentage, e.g. 20. */
$cev_aos_offer_text = sprintf( __( '%d%% off PRO with code', 'customer-email-verification-for-woocommerce' ), (int) $cev_aos_offer['discount'] );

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
$cev_aos_free_url     = 'https://wordpress.org/plugins/zorem-ai-agent-connector/';
$cev_aos_docs_url     = $cev_aos_is_pro ? 'https://docs.zorem.com/docs/ai-agent-os/' : 'https://docs.zorem.com/docs/zorem-ai-agent-connector/';

$cev_aos_steps = array(
	array(
		'title' => __( 'Install Agents OS', 'customer-email-verification-for-woocommerce' ),
		'text'  => __( 'Free from WordPress.org. Agents OS PRO adds an agent for each job, approvals for big changes and the Activity Log.', 'customer-email-verification-for-woocommerce' ),
	),
	array(
		'title' => __( 'Add the Email Verification Agent', 'customer-email-verification-for-woocommerce' ),
		'text'  => __( 'Once the plugin is active, its tools get a section of their own on an agent\'s Permissions page. With Agents OS PRO you can also pick it under From your plugins when you add an agent.', 'customer-email-verification-for-woocommerce' ),
	),
	array(
		'title' => __( 'Connect your AI app', 'customer-email-verification-for-woocommerce' ),
		'text'  => __( 'Add the agent to Claude, ChatGPT, Grok or Codex. Nothing is connected until you do.', 'customer-email-verification-for-woocommerce' ),
	),
	array(
		'title' => __( 'Ask in plain words', 'customer-email-verification-for-woocommerce' ),
		'text'  => __( 'Ask who has not verified yet, or how many customers verified this month.', 'customer-email-verification-for-woocommerce' ),
	),
);

// What the agent can do: text and whether the tool changes things.
$cev_aos_can = array(
	array(
		'text'    => __( 'Check whether a customer\'s email is verified', 'customer-email-verification-for-woocommerce' ),
		'changes' => false,
	),
	array(
		'text'    => __( 'List unverified accounts', 'customer-email-verification-for-woocommerce' ),
		'changes' => false,
	),
	array(
		'text'    => __( 'List abandoned signups', 'customer-email-verification-for-woocommerce' ),
		'changes' => false,
	),
	array(
		'text'    => __( 'See verification totals', 'customer-email-verification-for-woocommerce' ),
		'changes' => false,
	),
	array(
		'text'    => __( 'Review plugin settings', 'customer-email-verification-for-woocommerce' ),
		'changes' => false,
	),
	array(
		'text'    => __( 'Read the verification email', 'customer-email-verification-for-woocommerce' ),
		'changes' => false,
	),
);

$cev_aos_will_not = array(
	__( 'Verify a customer, send an email or change a setting.', 'customer-email-verification-for-woocommerce' ),
	__( 'Refund, cancel or delete orders with these tools.', 'customer-email-verification-for-woocommerce' ),
	__( 'Use a tool you have switched off.', 'customer-email-verification-for-woocommerce' ),
);

$cev_aos_cards = array(
	array(
		'icon'  => 'eye-off',
		'title' => __( 'You control customer details', 'customer-email-verification-for-woocommerce' ),
		/* translators: %s: the placeholder an agent sees in place of customer details, [masked]. */
		'text'  => sprintf( __( 'With masking on, names, emails, phone numbers and addresses reach the agent as %s, and the tools still work.', 'customer-email-verification-for-woocommerce' ), '<code>[masked]</code>' ),
	),
	array(
		'icon'  => 'toggle',
		'title' => __( 'You set the permissions', 'customer-email-verification-for-woocommerce' ),
		'text'  => __( 'Switch any tool off on the agent\'s Permissions page. The agent uses only the tools you leave on.', 'customer-email-verification-for-woocommerce' ),
	),
	array(
		'icon'  => 'activity',
		'title' => __( 'Every request is logged', 'customer-email-verification-for-woocommerce' ),
		'text'  => __( 'Agents OS PRO records each request, change and refusal in plain words, with CSV export.', 'customer-email-verification-for-woocommerce' ),
	),
);

// Inline Lucide icons (same pattern as the other CEV views).
$cev_icon = function ( $name, $size = 24 ) {
	$paths = array(
		'shield'   => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
		'sparkles' => '<path d="M12 3l1.9 5.8a2 2 0 0 0 1.3 1.3L21 12l-5.8 1.9a2 2 0 0 0-1.3 1.3L12 21l-1.9-5.8a2 2 0 0 0-1.3-1.3L3 12l5.8-1.9a2 2 0 0 0 1.3-1.3z"/>',
		'bot'      => '<path d="M12 8V4H8"/><rect width="16" height="12" x="4" y="8" rx="2"/><path d="M2 14h2"/><path d="M20 14h2"/><path d="M15 13v2"/><path d="M9 13v2"/>',
		'arrow'    => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
		'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
		'zap'      => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>',
		'copy'     => '<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
		'check'    => '<path d="M20 6 9 17l-5-5"/>',
		'x'        => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
		'eye-off'  => '<path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/>',
		'toggle'   => '<rect width="20" height="12" x="2" y="6" rx="6"/><circle cx="16" cy="12" r="2"/>',
		'activity' => '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
	);
	$d     = isset( $paths[ $name ] ) ? $paths[ $name ] : '';
	return '<svg class="zui-icon" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
};

$cev_print_html = function ( $html ) {
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Callers pass SVG built from constant markup with no user input; wp_kses_post would strip required SVG attributes.
	echo $html;
};

// The buttons for this site's Agents OS state: 'all' in the banner, 'own' or 'pro' on the cards at the bottom.
$cev_aos_print_buttons = function ( $show = 'all' ) use ( $cev_icon, $cev_print_html, $cev_aos_state, $cev_aos_is_pro, $cev_aos_free_url, $cev_aos_settings_url, $cev_aos_activate_url, $cev_aos_buy_url ) {
	$main_class = $cev_aos_is_pro ? 'zui-btn-primary' : 'zui-btn-secondary';
	?>
	<div class="cev-aos-actions">
		<?php if ( 'pro' === $show ) : ?>
			<?php // Only the PRO button, printed below. ?>
		<?php elseif ( 'missing' === $cev_aos_state ) : ?>
			<a class="zui-btn-secondary cev-aos-btn" href="<?php echo esc_url( $cev_aos_free_url ); ?>" target="_blank" rel="noopener noreferrer">
				<?php $cev_print_html( $cev_icon( 'download', 16 ) ); ?>
				<?php esc_html_e( 'Download free version', 'customer-email-verification-for-woocommerce' ); ?>
			</a>
		<?php elseif ( 'active' === $cev_aos_state ) : ?>
			<a class="<?php echo esc_attr( $main_class ); ?> cev-aos-btn" href="<?php echo esc_url( $cev_aos_settings_url ); ?>">
				<?php $cev_print_html( $cev_icon( 'sparkles', 16 ) ); ?>
				<?php esc_html_e( 'Open Agents OS', 'customer-email-verification-for-woocommerce' ); ?>
			</a>
		<?php elseif ( current_user_can( 'activate_plugins' ) ) : ?>
			<a class="<?php echo esc_attr( $main_class ); ?> cev-aos-btn" href="<?php echo esc_url( $cev_aos_activate_url ); ?>">
				<?php $cev_print_html( $cev_icon( 'zap', 16 ) ); ?>
				<?php esc_html_e( 'Activate Agents OS', 'customer-email-verification-for-woocommerce' ); ?>
			</a>
		<?php endif; ?>
		<?php if ( 'own' !== $show && ! $cev_aos_is_pro ) : ?>
			<a class="zui-btn-primary cev-aos-btn" href="<?php echo esc_url( $cev_aos_buy_url ); ?>" target="_blank" rel="noopener noreferrer">
				<?php esc_html_e( 'Get Agents OS PRO', 'customer-email-verification-for-woocommerce' ); ?>
				<?php $cev_print_html( $cev_icon( 'arrow', 16 ) ); ?>
			</a>
		<?php endif; ?>
	</div>
	<?php
};

// The coupon line: click the code to copy it.
$cev_aos_print_coupon = function () use ( $cev_icon, $cev_print_html, $cev_aos_offer, $cev_aos_offer_text, $cev_aos_copy_label ) {
	?>
	<p class="cev-aos-coupon">
		<span><?php echo esc_html( $cev_aos_offer_text ); ?></span>
		<button type="button" class="cev-aos-code" data-cev-copy="<?php echo esc_attr( $cev_aos_offer['coupon'] ); ?>" aria-label="<?php echo esc_attr( $cev_aos_copy_label ); ?>">
			<?php echo esc_html( $cev_aos_offer['coupon'] ); ?>
			<?php $cev_print_html( $cev_icon( 'copy', 14 ) ); ?>
		</button>
		<span class="cev-aos-copied" role="status" data-cev-copied="<?php esc_attr_e( 'Copied', 'customer-email-verification-for-woocommerce' ); ?>"></span>
	</p>
	<?php
};
?>
<div class="cev-aos-page">

	<section class="cev-aos-banner">
		<div class="cev-aos-banner__icons" aria-hidden="true">
			<span class="cev-aos-tile"><?php $cev_print_html( $cev_icon( 'shield', 26 ) ); ?></span>
			<span class="cev-aos-banner__plus">+</span>
			<span class="cev-aos-tile cev-aos-tile--solid"><?php $cev_print_html( $cev_icon( 'sparkles', 26 ) ); ?></span>
		</div>
		<div class="cev-aos-banner__copy">
			<div class="cev-aos-chips">
				<span class="cev-aos-chip cev-aos-chip--caps"><?php esc_html_e( 'Works with Agents OS', 'customer-email-verification-for-woocommerce' ); ?></span>
				<span class="cev-aos-chip cev-aos-chip--solid">
					<?php $cev_print_html( $cev_icon( 'bot', 14 ) ); ?>
					<?php esc_html_e( 'Email Verification Agent', 'customer-email-verification-for-woocommerce' ); ?>
				</span>
			</div>
			<h2 class="cev-aos-banner__title"><?php esc_html_e( 'Ask the Email Verification Agent who hasn\'t verified', 'customer-email-verification-for-woocommerce' ); ?></h2>
			<p class="cev-aos-text"><?php esc_html_e( 'With Agents OS, Customer Email Verification works as your Email Verification Agent. Connect Claude or ChatGPT to check who is unverified, find abandoned signups and see your verification totals. These tools only view.', 'customer-email-verification-for-woocommerce' ); ?></p>
		</div>
		<div class="cev-aos-offer">
			<?php if ( 'active' === $cev_aos_state ) : ?>
				<p class="cev-aos-offer__label cev-aos-offer__label--on"><?php esc_html_e( 'Agents OS is active', 'customer-email-verification-for-woocommerce' ); ?></p>
			<?php elseif ( 'installed' === $cev_aos_state ) : ?>
				<p class="cev-aos-offer__label"><?php esc_html_e( 'Agents OS is installed but not active', 'customer-email-verification-for-woocommerce' ); ?></p>
			<?php else : ?>
				<p class="cev-aos-offer__label"><?php esc_html_e( 'Special offer', 'customer-email-verification-for-woocommerce' ); ?></p>
			<?php endif; ?>

			<?php if ( ! $cev_aos_is_pro ) : ?>
				<?php $cev_aos_print_coupon(); ?>
			<?php elseif ( 'active' === $cev_aos_state ) : ?>
				<p class="cev-aos-text"><?php esc_html_e( 'Add an agent and pick the Email Verification Agent under From your plugins.', 'customer-email-verification-for-woocommerce' ); ?></p>
			<?php else : ?>
				<p class="cev-aos-text"><?php esc_html_e( 'Activate it to give your agents the email verification tools.', 'customer-email-verification-for-woocommerce' ); ?></p>
			<?php endif; ?>

			<?php $cev_aos_print_buttons(); ?>

			<?php if ( 'installed' === $cev_aos_state && ! current_user_can( 'activate_plugins' ) ) : ?>
				<p class="cev-aos-text"><?php esc_html_e( 'Ask a site administrator to activate it.', 'customer-email-verification-for-woocommerce' ); ?></p>
			<?php endif; ?>
		</div>
	</section>

	<header class="cev-aos-intro">
		<p class="cev-aos-intro__eyebrow"><?php esc_html_e( 'How it works', 'customer-email-verification-for-woocommerce' ); ?></p>
		<h2 class="cev-aos-intro__title"><?php esc_html_e( 'How Customer Email Verification works as the Email Verification Agent', 'customer-email-verification-for-woocommerce' ); ?></h2>
		<p class="cev-aos-text"><?php esc_html_e( 'Customer Email Verification connects to Agents OS, and the Email Verification Agent is the agent that uses it. It can check verification, list unverified accounts and find abandoned signups. It does not change anything.', 'customer-email-verification-for-woocommerce' ); ?></p>
	</header>

	<ol class="cev-aos-steps">
		<?php foreach ( $cev_aos_steps as $cev_aos_index => $cev_aos_step ) : ?>
			<li class="zui-card cev-aos-card">
				<span class="cev-aos-num" aria-hidden="true"><?php echo esc_html( number_format_i18n( $cev_aos_index + 1 ) ); ?></span>
				<h3 class="cev-aos-card__title"><?php echo esc_html( $cev_aos_step['title'] ); ?></h3>
				<p class="cev-aos-text"><?php echo esc_html( $cev_aos_step['text'] ); ?></p>
			</li>
		<?php endforeach; ?>
	</ol>

	<div class="cev-aos-main">
		<section class="zui-card cev-aos-card">
			<h3 class="cev-aos-card__title cev-aos-card__title--lg"><?php esc_html_e( 'What the Email Verification Agent can do', 'customer-email-verification-for-woocommerce' ); ?></h3>
			<p class="cev-aos-text"><?php esc_html_e( 'All of these tools only view.', 'customer-email-verification-for-woocommerce' ); ?></p>
			<ul class="cev-aos-list">
				<?php foreach ( $cev_aos_can as $cev_aos_item ) : ?>
					<li class="cev-aos-list__item">
						<span class="cev-aos-mark cev-aos-mark--yes"><?php $cev_print_html( $cev_icon( 'check', 13 ) ); ?></span>
						<span class="cev-aos-list__text">
							<?php echo esc_html( $cev_aos_item['text'] ); ?>
							<?php if ( $cev_aos_item['changes'] ) : ?>
								<span class="cev-aos-tag cev-aos-tag--change"><?php esc_html_e( 'Change', 'customer-email-verification-for-woocommerce' ); ?></span>
							<?php else : ?>
								<span class="cev-aos-tag cev-aos-tag--view"><?php esc_html_e( 'View', 'customer-email-verification-for-woocommerce' ); ?></span>
							<?php endif; ?>
						</span>
					</li>
				<?php endforeach; ?>
			</ul>
			<hr class="cev-aos-line">
			<h3 class="cev-aos-card__title cev-aos-card__title--lg"><?php esc_html_e( 'What it will not do', 'customer-email-verification-for-woocommerce' ); ?></h3>
			<ul class="cev-aos-list">
				<?php foreach ( $cev_aos_will_not as $cev_aos_item ) : ?>
					<li class="cev-aos-list__item">
						<span class="cev-aos-mark cev-aos-mark--no"><?php $cev_print_html( $cev_icon( 'x', 13 ) ); ?></span>
						<span class="cev-aos-list__text cev-aos-list__text--plain"><?php echo esc_html( $cev_aos_item ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>

		<section class="zui-card cev-aos-chat">
			<div class="cev-aos-chat__head">
				<span class="cev-aos-chat__name"><?php esc_html_e( 'Email Verification Agent', 'customer-email-verification-for-woocommerce' ); ?></span>
				<span class="cev-aos-tag"><?php esc_html_e( 'Example · demo data', 'customer-email-verification-for-woocommerce' ); ?></span>
			</div>
			<div class="cev-aos-chat__body">
				<p class="cev-aos-bubble cev-aos-bubble--me"><?php esc_html_e( 'Who hasn\'t verified their email yet?', 'customer-email-verification-for-woocommerce' ); ?></p>
				<div class="cev-aos-bubble">
					<?php esc_html_e( '14 accounts are unverified:', 'customer-email-verification-for-woocommerce' ); ?>
					<ul class="cev-aos-rows">
						<li><span><?php esc_html_e( 'Signed up today', 'customer-email-verification-for-woocommerce' ); ?></span><span>6</span></li>
						<li><span><?php esc_html_e( '1 to 7 days ago', 'customer-email-verification-for-woocommerce' ); ?></span><span>5</span></li>
						<li><span><?php esc_html_e( 'Over a week ago', 'customer-email-verification-for-woocommerce' ); ?></span><span>3</span></li>
					</ul>
				</div>
				<p class="cev-aos-bubble cev-aos-bubble--me"><?php esc_html_e( 'How many customers verified this month?', 'customer-email-verification-for-woocommerce' ); ?></p>
				<p class="cev-aos-bubble"><?php esc_html_e( '38 customers verified their email this month.', 'customer-email-verification-for-woocommerce' ); ?></p>
			</div>
			<p class="cev-aos-chat__foot"><?php esc_html_e( 'You choose whether the agent sees customer details or gets them masked.', 'customer-email-verification-for-woocommerce' ); ?></p>
		</section>
	</div>

	<div class="cev-aos-cards">
		<?php foreach ( $cev_aos_cards as $cev_aos_card ) : ?>
			<div class="zui-card cev-aos-card cev-aos-card--row">
				<span class="cev-aos-tile cev-aos-tile--sm" aria-hidden="true"><?php $cev_print_html( $cev_icon( $cev_aos_card['icon'], 20 ) ); ?></span>
				<div>
					<h3 class="cev-aos-card__title"><?php echo esc_html( $cev_aos_card['title'] ); ?></h3>
					<p class="cev-aos-text"><?php echo wp_kses( $cev_aos_card['text'], array( 'code' => array() ) ); ?></p>
				</div>
			</div>
		<?php endforeach; ?>
	</div>

	<?php if ( $cev_aos_is_pro ) : ?>
		<section class="zui-card cev-aos-card cev-aos-plan cev-aos-plan--row">
			<div class="cev-aos-plan__copy">
				<h2 class="cev-aos-card__title cev-aos-card__title--lg"><?php esc_html_e( 'Set up your Email Verification Agent', 'customer-email-verification-for-woocommerce' ); ?></h2>
				<p class="cev-aos-text"><?php esc_html_e( 'Add the agent in Agents OS PRO, choose its tools and connect it to your AI app.', 'customer-email-verification-for-woocommerce' ); ?></p>
			</div>
			<div class="cev-aos-plan__foot">
				<?php $cev_aos_print_buttons( 'own' ); ?>
				<a class="cev-aos-link" href="<?php echo esc_url( $cev_aos_docs_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Documentation', 'customer-email-verification-for-woocommerce' ); ?></a>
			</div>
		</section>
	<?php else : ?>
		<section class="cev-aos-plans">
			<div class="zui-card cev-aos-card cev-aos-plan">
				<h2 class="cev-aos-card__title cev-aos-card__title--lg"><?php esc_html_e( 'Agents OS', 'customer-email-verification-for-woocommerce' ); ?></h2>
				<p class="cev-aos-text"><?php esc_html_e( 'One agent, a masking switch, and destructive actions locked until you allow them.', 'customer-email-verification-for-woocommerce' ); ?></p>
				<div class="cev-aos-plan__foot">
					<?php $cev_aos_print_buttons( 'own' ); ?>
					<a class="cev-aos-link" href="<?php echo esc_url( $cev_aos_docs_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Documentation', 'customer-email-verification-for-woocommerce' ); ?></a>
				</div>
			</div>
			<div class="zui-card cev-aos-card cev-aos-plan cev-aos-plan--pro">
				<div class="cev-aos-plan__head">
					<h2 class="cev-aos-card__title cev-aos-card__title--lg"><?php esc_html_e( 'Agents OS PRO', 'customer-email-verification-for-woocommerce' ); ?></h2>
					<?php $cev_aos_print_coupon(); ?>
				</div>
				<p class="cev-aos-text"><?php esc_html_e( 'Unlimited agents, ready-made agent profiles, approvals for big changes, change limits, alerts and the Activity Log.', 'customer-email-verification-for-woocommerce' ); ?></p>
				<div class="cev-aos-plan__foot">
					<?php $cev_aos_print_buttons( 'pro' ); ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

</div>

<script>
// Copy the coupon code when it is clicked. No user-facing strings here: the
// translated "Copied" text comes from the markup.
( function () {
	document.querySelectorAll( '.cev-aos-code[data-cev-copy]' ).forEach( function ( button ) {
		button.addEventListener( 'click', function () {
			var code = button.getAttribute( 'data-cev-copy' );
			var note = button.parentNode.querySelector( '.cev-aos-copied' );
			var done = function () {
				note.textContent = note.getAttribute( 'data-cev-copied' );
				setTimeout( function () {
					note.textContent = '';
				}, 1800 );
			};
			if ( navigator.clipboard && window.isSecureContext ) {
				navigator.clipboard.writeText( code ).then( done, function () {} );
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
				if ( document.execCommand( 'copy' ) ) {
					done();
				}
			} catch ( err ) {}
			document.body.removeChild( field );
			button.focus();
		} );
	} );
} )();
</script>
