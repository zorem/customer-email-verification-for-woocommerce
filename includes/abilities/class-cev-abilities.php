<?php
/**
 * Agents OS / WordPress Abilities API: CEV Free's answers to the shared abilities.
 *
 * The ability contract lives in class-cev-abilities-shared.php, which is the
 * same file in CEV Free and CEV PRO. This class supplies Free's strings and
 * reads Free's own data. It is loaded only when CEV PRO is not active, because
 * CEV PRO registers the same abilities itself.
 *
 * @package Customer_Email_Verification
 * @since   2.8.9
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CEV Free implementation of the shared cev/ abilities.
 */
class CEV_Free_Abilities extends CEV_Abilities_Shared {

	/**
	 * Instance of this class.
	 *
	 * @var CEV_Free_Abilities
	 */
	private static $instance;

	/**
	 * Translated strings, built once per request.
	 *
	 * @var array|null
	 */
	private $strings = null;

	/**
	 * Get the class instance.
	 *
	 * @return CEV_Free_Abilities
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Labels, descriptions and error messages.
	 *
	 * @return array
	 */
	protected function get_strings() {
		if ( null !== $this->strings ) {
			return $this->strings;
		}

		$page_input     = __( 'Page number, starting at 1.', 'customer-email-verification-for-woocommerce' );
		$per_page_input = __( 'How many results per page, from 1 to 100. Default 20.', 'customer-email-verification-for-woocommerce' );

		$this->strings = array(
			'skill'     => array(
				'title'       => __( 'Customer email verification', 'customer-email-verification-for-woocommerce' ),
				'description' => __( "How to check customer email verification: verified, pending and unverified customers, one customer's status, settings and the verification email.", 'customer-email-verification-for-woocommerce' ),
			),
			'agent'     => array(
				'label'  => __( 'Email Verification Agent', 'customer-email-verification-for-woocommerce' ),
				'plugin' => __( 'Customer Email Verification', 'customer-email-verification-for-woocommerce' ),
			),
			'category'  => array(
				'label'       => __( 'Email verification', 'customer-email-verification-for-woocommerce' ),
				'description' => __( 'See how customer email verification is doing in Customer Email Verification: verified customers, pending signups, unverified users, settings and the verification email.', 'customer-email-verification-for-woocommerce' ),
			),
			'abilities' => array(
				'get-verification-overview'    => array(
					'label'       => __( 'See the email verification overview', 'customer-email-verification-for-woocommerce' ),
					'description' => __( 'Returns whether signup email verification is on, how many customers have verified their email in total and since the 1st of this month, how many signups are still waiting for their code, and how many registered users (not administrators) are not verified.', 'customer-email-verification-for-woocommerce' ),
					'inputs'      => array(),
				),
				'list-pending-signups'         => array(
					'label'       => __( 'See pending signups', 'customer-email-verification-for-woocommerce' ),
					'description' => __( 'Lists people who started signing up and were sent a verification code but never entered it, newest first. These are not WordPress users yet. Returns each email, when the code was last sent (site time) and how many days ago.', 'customer-email-verification-for-woocommerce' ),
					'inputs'      => array(
						'older_than_days' => __( 'Only signups whose code was last sent at least this many days ago. 0 (default) lists all.', 'customer-email-verification-for-woocommerce' ),
						'page'            => $page_input,
						'per_page'        => $per_page_input,
					),
				),
				'list-unverified-users'        => array(
					'label'       => __( 'See unverified users', 'customer-email-verification-for-woocommerce' ),
					'description' => __( 'Lists registered WordPress users whose email address is not verified, newest first. Administrators are left out unless you ask for that role. Returns user ID, email, name, roles, registration date (UTC) and how many times a code was resent.', 'customer-email-verification-for-woocommerce' ),
					'inputs'      => array(
						'registered_after' => __( 'Only users who registered on or after this date, as YYYY-MM-DD.', 'customer-email-verification-for-woocommerce' ),
						'role'             => __( 'Only users with this role slug, for example customer or subscriber.', 'customer-email-verification-for-woocommerce' ),
						'page'             => $page_input,
						'per_page'         => $per_page_input,
					),
				),
				'get-user-verification-status' => array(
					'label'       => __( 'See a customer\'s verification status', 'customer-email-verification-for-woocommerce' ),
					'description' => __( 'Checks one person by user ID or email: whether their email is verified, when it was verified, how many codes were resent, and whether verification is skipped for them. For an email with no account, says whether a signup is waiting for its code.', 'customer-email-verification-for-woocommerce' ),
					'inputs'      => array(
						'user_id' => __( 'The WordPress user ID. Give this or email.', 'customer-email-verification-for-woocommerce' ),
						'email'   => __( 'The email address. Give this or user_id.', 'customer-email-verification-for-woocommerce' ),
					),
				),
				'get-settings'                 => array(
					'label'       => __( 'See the email verification settings', 'customer-email-verification-for-woocommerce' ),
					'description' => __( 'Returns the email verification settings with their labels, current values and allowed options: whether signup verification is on, code length, code expiry, resend limit and the customer messages.', 'customer-email-verification-for-woocommerce' ),
					'inputs'      => array(
						'section' => __( 'Only this settings section. Leave it out for all sections.', 'customer-email-verification-for-woocommerce' ),
					),
				),
				'get-email-template'           => array(
					'label'       => __( 'See the verification email', 'customer-email-verification-for-woocommerce' ),
					'description' => __( 'Returns the subject, heading and body of the verification email customers receive, whether it is still the default text, and the merge tags it can use.', 'customer-email-verification-for-woocommerce' ),
					'inputs'      => array(
						'template' => __( 'Which email. Default registration, the signup verification email.', 'customer-email-verification-for-woocommerce' ),
					),
				),
			),
			'errors'    => array(
				'cev_not_ready'        => __( 'Customer Email Verification is not active on this site.', 'customer-email-verification-for-woocommerce' ),
				'cev_missing_user'     => __( 'Give a user_id or an email address.', 'customer-email-verification-for-woocommerce' ),
				'cev_unknown_section'  => __( 'Unknown settings section.', 'customer-email-verification-for-woocommerce' ),
				'cev_unknown_template' => __( 'Unknown email template.', 'customer-email-verification-for-woocommerce' ),
			),
		);

		return $this->strings;
	}

	/**
	 * Register only while WooCommerce is active, as the plugin itself does.
	 *
	 * @return bool
	 */
	protected function should_register() {
		return class_exists( 'WooCommerce' );
	}

	/**
	 * The plugin boots on init; its admin class is there once it has.
	 *
	 * @return bool
	 */
	protected function is_ready() {
		return did_action( 'init' ) && function_exists( 'woo_customer_email_verification' ) && is_object( woo_customer_email_verification()->admin );
	}

	/**
	 * Settings sections in CEV Free (names match CEV PRO's).
	 *
	 * @return string[]
	 */
	protected function get_setting_sections() {
		return array( 'signup_verification', 'general' );
	}

	/**
	 * Email templates in CEV Free (names match CEV PRO's).
	 *
	 * @return string[]
	 */
	protected function get_email_templates() {
		return array( 'registration' );
	}

	/**
	 * User query args matching users whose email is not verified.
	 *
	 * Same rule as the Users screen's "Non verified" filter: the meta is
	 * missing or anything other than 'true'.
	 *
	 * @return array
	 */
	private function unverified_meta_query() {
		return array(
			'relation' => 'OR',
			array(
				'key'     => 'customer_email_verified',
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => 'customer_email_verified',
				'value'   => 'true',
				'compare' => '!=',
			),
		);
	}

	/**
	 * Overview counts.
	 *
	 * @return array
	 */
	protected function data_verification_overview() {
		$counts = cev_verification_stats()->get_counts();

		$unverified = new WP_User_Query(
			array(
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Count only, run on demand by an admin agent.
				'meta_query'   => $this->unverified_meta_query(),
				'role__not_in' => array( 'administrator' ),
				'number'       => 1,
				'fields'       => 'ID',
				'count_total'  => true,
			)
		);

		return array(
			'verification_enabled' => 1 === (int) get_option( 'cev_enable_email_verification', 1 ),
			'verified_total'       => (int) $counts['total'],
			'verified_this_month'  => (int) $counts['this_month'],
			'pending_signups'      => $this->count_pending_signups(),
			'unverified_users'     => (int) $unverified->get_total(),
		);
	}

	/**
	 * Pending signups: people who were sent a code and never entered it.
	 *
	 * Rows with verified = 'true' entered their code (for example a guest
	 * verified at checkout) and are not pending, so they are left out, the same
	 * way the maintenance cleanup counts them.
	 *
	 * @return int
	 */
	protected function count_pending_signups() {
		global $wpdb;
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQLPlaceholders.UnquotedComplexPlaceholder
		$count = $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}cev_user_log WHERE ( verified IS NULL OR verified <> 'true' )" );
		// phpcs:enable
		return (int) $count;
	}

	/**
	 * Pending signup rows from cev_user_log.
	 *
	 * @param int $older_than_days Only rows last sent at least this many days ago (0 = all).
	 * @param int $page            Page number, 1-based.
	 * @param int $per_page        Rows per page.
	 * @return array
	 */
	protected function data_pending_signups( $older_than_days, $page, $per_page ) {
		global $wpdb;

		// cev_user_log.last_updated is stored in site time (current_time( 'mysql' )).
		$now    = strtotime( current_time( 'mysql' ) );
		$cutoff = 0 < $older_than_days ? gmdate( 'Y-m-d H:i:s', $now - ( $older_than_days * DAY_IN_SECONDS ) ) : '9999-12-31 23:59:59';
		$offset = ( $page - 1 ) * $per_page;

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQLPlaceholders.UnquotedComplexPlaceholder
		$total = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}cev_user_log WHERE last_updated <= %s AND ( verified IS NULL OR verified <> 'true' )", $cutoff ) );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT id, email, last_updated FROM {$wpdb->prefix}cev_user_log WHERE last_updated <= %s AND ( verified IS NULL OR verified <> 'true' ) ORDER BY last_updated DESC LIMIT %d OFFSET %d", $cutoff, $per_page, $offset ) );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQLPlaceholders.UnquotedComplexPlaceholder

		$signups = array();
		foreach ( (array) $rows as $row ) {
			$sent_at   = strtotime( $row->last_updated );
			$signups[] = array(
				'id'        => (int) $row->id,
				'email'     => (string) $row->email,
				'last_sent' => (string) $row->last_updated,
				'age_days'  => $sent_at ? (int) floor( max( 0, $now - $sent_at ) / DAY_IN_SECONDS ) : 0,
			);
		}

		return array(
			'total'    => (int) $total,
			'page'     => $page,
			'per_page' => $per_page,
			'signups'  => $signups,
		);
	}

	/**
	 * Full name of a user, falling back to the display name.
	 *
	 * @param WP_User $user User.
	 * @return string
	 */
	private function full_name( $user ) {
		$name = trim( $user->first_name . ' ' . $user->last_name );
		return '' !== $name ? $name : (string) $user->display_name;
	}

	/**
	 * Registered users whose email is not verified.
	 *
	 * @param string $registered_after Y-m-d, or '' for no limit.
	 * @param string $role             Role slug, or '' for every role but administrator.
	 * @param int    $page             Page number, 1-based.
	 * @param int    $per_page         Users per page.
	 * @return array
	 */
	protected function data_unverified_users( $registered_after, $role, $page, $per_page ) {
		$args = array(
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Paged admin lookup, run on demand by an admin agent.
			'meta_query'  => $this->unverified_meta_query(),
			'number'      => $per_page,
			'paged'       => $page,
			'orderby'     => 'registered',
			'order'       => 'DESC',
			'count_total' => true,
		);
		if ( '' !== $role ) {
			$args['role'] = $role;
		} else {
			$args['role__not_in'] = array( 'administrator' );
		}
		if ( '' !== $registered_after ) {
			$args['date_query'] = array(
				array(
					'column'    => 'user_registered',
					'after'     => $registered_after,
					'inclusive' => true,
				),
			);
		}

		$query = new WP_User_Query( $args );
		$users = array();
		foreach ( (array) $query->get_results() as $user ) {
			$users[] = array(
				'user_id'      => (int) $user->ID,
				'email'        => (string) $user->user_email,
				'full_name'    => $this->full_name( $user ),
				'roles'        => array_values( array_map( 'strval', (array) $user->roles ) ),
				'registered'   => (string) $user->user_registered,
				'resend_count' => (int) get_user_meta( $user->ID, 'cev_user_resend_times', true ),
			);
		}

		return array(
			'total'    => (int) $query->get_total(),
			'page'     => $page,
			'per_page' => $per_page,
			'users'    => $users,
		);
	}

	/**
	 * Verification status of one person.
	 *
	 * @param int    $user_id User ID, or 0.
	 * @param string $email   Email address, or ''.
	 * @return array
	 */
	protected function data_user_verification_status( $user_id, $email ) {
		$user = 0 < $user_id ? get_user_by( 'id', $user_id ) : get_user_by( 'email', $email );

		$result = array(
			'found'          => false,
			'user_id'        => 0,
			'email'          => (string) $email,
			'full_name'      => '',
			'status'         => 'not_registered',
			'verified_at'    => '',
			'resend_count'   => 0,
			'skipped'        => false,
			'skipped_reason' => '',
			'pending_signup' => false,
		);

		if ( $user ) {
			$plugin      = woo_customer_email_verification();
			$verified_at = (int) get_user_meta( $user->ID, WC_CEV_Verification_Stats::VERIFIED_AT_META, true );

			$result['found']        = true;
			$result['user_id']      = (int) $user->ID;
			$result['email']        = (string) $user->user_email;
			$result['full_name']    = $this->full_name( $user );
			$result['status']       = 'true' === get_user_meta( $user->ID, 'customer_email_verified', true ) ? 'verified' : 'not_verified';
			$result['verified_at']  = $verified_at ? gmdate( 'c', $verified_at ) : '';
			$result['resend_count'] = (int) get_user_meta( $user->ID, 'cev_user_resend_times', true );

			if ( $plugin->is_admin_user( $user->ID ) ) {
				$result['skipped']        = true;
				$result['skipped_reason'] = 'administrator';
			} elseif ( $plugin->is_verification_skip_for_user( $user->ID ) ) {
				$result['skipped']        = true;
				$result['skipped_reason'] = 'role';
			}
		}

		if ( '' !== $result['email'] ) {
			global $wpdb;
			// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQLPlaceholders.UnquotedComplexPlaceholder
			$pending = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}cev_user_log WHERE email = %s AND ( verified IS NULL OR verified <> 'true' )", $result['email'] ) );
			// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQLPlaceholders.UnquotedComplexPlaceholder

			$result['pending_signup'] = 0 < (int) $pending;
		}

		return $result;
	}

	/**
	 * One setting row for cev/get-settings.
	 *
	 * @param string $section Section name.
	 * @param string $key     Option name.
	 * @param array  $field   Field definition from the admin settings schema.
	 * @return array
	 */
	private function setting_row( $section, $key, $field ) {
		$default = isset( $field['Default'] ) ? $field['Default'] : '';
		$value   = (string) get_option( $key, $default );
		$options = array();
		$label   = $value;

		if ( 'toogel' === $field['type'] ) {
			$options = array(
				array(
					'value' => '1',
					'label' => __( 'On', 'customer-email-verification-for-woocommerce' ),
				),
				array(
					'value' => '0',
					'label' => __( 'Off', 'customer-email-verification-for-woocommerce' ),
				),
			);
			$label   = '1' === $value ? $options[0]['label'] : $options[1]['label'];
		} elseif ( ! empty( $field['options'] ) ) {
			foreach ( (array) $field['options'] as $option_value => $option_label ) {
				$options[] = array(
					'value' => (string) $option_value,
					'label' => (string) $option_label,
				);
				if ( (string) $option_value === $value ) {
					$label = (string) $option_label;
				}
			}
		}

		return array(
			'section'     => $section,
			'key'         => $key,
			'label'       => isset( $field['title'] ) ? (string) $field['title'] : $key,
			'value'       => $value,
			'value_label' => $label,
			'options'     => $options,
			'read_only'   => false,
		);
	}

	/**
	 * The Free settings, with labels and allowed options.
	 *
	 * @param string $section A section name, or '' for all.
	 * @return array
	 */
	protected function data_settings( $section ) {
		$admin   = woo_customer_email_verification()->admin;
		$allowed = $admin->get_cev_free_field_keys();
		$schemas = array(
			'signup_verification' => $admin->get_cev_signup_verification_settings_data(),
			'general'             => $admin->get_cev_general_settings_data(),
		);

		$rows = array();
		foreach ( $schemas as $section_name => $fields ) {
			if ( '' !== $section && $section !== $section_name ) {
				continue;
			}
			foreach ( $fields as $key => $field ) {
				if ( isset( $allowed[ $key ] ) && empty( $field['pro'] ) ) {
					$rows[] = $this->setting_row( $section_name, $key, $field );
				}
			}

			if ( 'general' === $section_name ) {
				// Read by the plugin but has no settings field in CEV Free.
				$skip_roles = array();
				foreach ( (array) get_option( 'cev_skip_verification_for_selected_roles', array() ) as $role => $enabled ) {
					if ( 1 === (int) $enabled ) {
						$skip_roles[] = (string) $role;
					}
				}
				$skip_value = implode( ', ', $skip_roles );
				$rows[]     = array(
					'section'     => 'general',
					'key'         => 'cev_skip_verification_for_selected_roles',
					'label'       => __( 'Skip verification for these roles', 'customer-email-verification-for-woocommerce' ),
					'value'       => $skip_value,
					'value_label' => '' !== $skip_value ? $skip_value : __( 'None (administrators are always skipped)', 'customer-email-verification-for-woocommerce' ),
					'options'     => array(),
					'read_only'   => true,
				);
			}
		}

		return array( 'settings' => $rows );
	}

	/**
	 * The verification email as it is set now.
	 *
	 * @param string $template Template name (Free has only 'registration').
	 * @return array
	 */
	protected function data_email_template( $template ) {
		// The customizer class's constructor adds hooks, so read its defaults without running it.
		$reflection = new ReflectionClass( 'Cev_Initialise_Customizer_Settings' );
		$defaults   = $reflection->newInstanceWithoutConstructor()->cev_generate_defaults();

		// Same reads as the email senders in the signup and email-common classes.
		$subject = (string) get_option( 'cev_verification_email_subject', $defaults['cev_verification_email_subject'] );
		$heading = (string) get_option( 'cev_verification_email_heading', $defaults['cev_verification_email_heading'] );
		$body    = (string) get_option( 'cev_verification_email_body', $defaults['cev_verification_email_body'] );

		$tags = array();
		foreach ( WC_customer_email_verification_email_Common()->get_all_tags() as $tag ) {
			$tags[] = array(
				'tag'  => '{' . $tag['tag'] . '}',
				'name' => (string) $tag['name'],
			);
		}

		return array(
			'template'   => $template,
			'subject'    => $subject,
			'heading'    => $heading,
			'body'       => $body,
			'is_default' => $subject === $defaults['cev_verification_email_subject'] && $heading === $defaults['cev_verification_email_heading'] && $body === $defaults['cev_verification_email_body'],
			'tags'       => $tags,
		);
	}
}

/**
 * Accessor for CEV Free's abilities.
 *
 * @since 2.8.9
 *
 * @return CEV_Free_Abilities
 */
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Follows the plugin's existing accessor naming.
function cev_free_abilities() {
	return CEV_Free_Abilities::get_instance();
}
