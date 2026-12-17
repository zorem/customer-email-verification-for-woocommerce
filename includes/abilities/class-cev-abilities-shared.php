<?php
/**
 * Agents OS / WordPress Abilities API: abilities shared by CEV Free and CEV PRO.
 *
 * This file is copied unchanged into CEV Free and both CEV PRO builds. It holds
 * the ability contract (names, input and output schemas, capabilities, risk)
 * and the registration code. It holds no translatable text and no plugin-only
 * calls: each plugin extends this class, supplies its own strings (with its own
 * text domain) and answers the data methods from its own helpers.
 *
 * Abilities are registered with the core Abilities API (WordPress 6.9+). On
 * older WordPress versions nothing is registered and the plugin works as before.
 *
 * Each plugin also ships skill.md next to this file: the guide that tells an
 * AI agent how to use its cev/ tools. It is offered to Agents OS through the
 * ai_agent_os_plugin_skills filter, so it appears on the Agents OS Skills tab.
 *
 * Contract rules (keep in step with the other repos):
 * - Ability names never change once shipped. PRO may only add abilities, add
 *   optional inputs, add enum values or add output fields.
 * - Read abilities start with get- or list-, so Agents OS rates them View.
 *
 * @package Customer_Email_Verification
 * @since   2.9.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'CEV_Abilities_Shared' ) ) {

	/**
	 * Registers the shared cev/ abilities and routes each call to the plugin.
	 */
	abstract class CEV_Abilities_Shared {

		/**
		 * Ability namespace and category slug.
		 */
		const CATEGORY = 'cev';

		/**
		 * Capability every shared ability needs.
		 */
		const CAPABILITY = 'manage_woocommerce';

		/**
		 * Largest page an agent can ask for.
		 */
		const MAX_PER_PAGE = 100;

		/**
		 * Labels and descriptions, in the plugin's own text domain.
		 *
		 * Shape:
		 *   'category' => array( 'label' => '', 'description' => '' ),
		 *   'abilities' => array(
		 *       '<ability slug>' => array(
		 *           'label'       => '',
		 *           'description' => '',
		 *           'inputs'      => array( '<input name>' => '<description>' ),
		 *       ),
		 *   ),
		 *   'errors' => array( '<error code>' => '<message>' ),
		 *   'skill'  => array( 'title' => '', 'description' => '' ),
		 *   'agent'  => array( 'label' => '', 'plugin' => '' ).
		 *
		 * @return array
		 */
		abstract protected function get_strings();

		/**
		 * Whether this plugin may register abilities on this request.
		 *
		 * Called during the Abilities API init, which can run before the plugin
		 * itself has booted, so it must not rely on the plugin instance.
		 *
		 * @return bool
		 */
		abstract protected function should_register();

		/**
		 * Whether the plugin is booted and can answer a call.
		 *
		 * @return bool
		 */
		abstract protected function is_ready();

		/**
		 * Settings sections this plugin offers, for cev/get-settings.
		 *
		 * @return string[]
		 */
		abstract protected function get_setting_sections();

		/**
		 * Email templates this plugin offers, for cev/get-email-template.
		 *
		 * @return string[]
		 */
		abstract protected function get_email_templates();

		/**
		 * Answer cev/get-verification-overview.
		 *
		 * @return array
		 */
		abstract protected function data_verification_overview();

		/**
		 * Answer cev/list-pending-signups.
		 *
		 * @param int $older_than_days Only rows last sent at least this many days ago (0 = all).
		 * @param int $page            Page number, 1-based.
		 * @param int $per_page        Rows per page.
		 * @return array
		 */
		abstract protected function data_pending_signups( $older_than_days, $page, $per_page );

		/**
		 * Answer cev/list-unverified-users.
		 *
		 * @param string $registered_after Y-m-d, or '' for no limit.
		 * @param string $role             Role slug, or '' for every role but administrator.
		 * @param int    $page             Page number, 1-based.
		 * @param int    $per_page         Users per page.
		 * @return array
		 */
		abstract protected function data_unverified_users( $registered_after, $role, $page, $per_page );

		/**
		 * Answer cev/get-user-verification-status.
		 *
		 * @param int    $user_id User ID, or 0.
		 * @param string $email   Email address, or ''.
		 * @return array|WP_Error
		 */
		abstract protected function data_user_verification_status( $user_id, $email );

		/**
		 * Answer cev/get-settings.
		 *
		 * @param string $section A section from get_setting_sections(), or '' for all.
		 * @return array
		 */
		abstract protected function data_settings( $section );

		/**
		 * Answer cev/get-email-template.
		 *
		 * @param string $template A template from get_email_templates().
		 * @return array
		 */
		abstract protected function data_email_template( $template );

		/**
		 * Hook into the Abilities API and Agents OS.
		 */
		public function init() {
			add_action( 'wp_abilities_api_categories_init', array( $this, 'register_category' ) );
			add_action( 'wp_abilities_api_init', array( $this, 'register_abilities' ) );
			add_filter( 'ai_agent_os_pii_covered_abilities', array( $this, 'add_customer_data_abilities' ) );
			add_filter( 'ai_agent_os_plugin_skills', array( $this, 'add_plugin_skill' ) );
			add_filter( 'ai_agent_os_plugin_profiles', array( $this, 'name_agent_profile' ) );
		}

		/**
		 * Name this plugin's "From your plugins" card in Agents OS PRO.
		 *
		 * Agents OS PRO makes the card from the cev/ abilities and would call it
		 * after their category ("Email verification Assistant"). Only the name and
		 * the plugin it comes from change here; the tools, masking and the locked
		 * destructive tools stay as Agents OS PRO set them.
		 *
		 * @param mixed $profiles Generated profiles, keyed by slug.
		 * @return mixed
		 */
		public function name_agent_profile( $profiles ) {
			$slug = 'plugin-' . self::CATEGORY;
			if ( ! is_array( $profiles ) || ! isset( $profiles[ $slug ] ) || ! is_object( $profiles[ $slug ] ) ) {
				return $profiles;
			}

			$profile = $profiles[ $slug ];
			$strings = $this->get_strings();
			if ( empty( $strings['agent'] ) || ! method_exists( $profile, 'to_array' ) || ! method_exists( $profile, 'get_grant_entries' ) ) {
				return $profiles;
			}

			$data                  = (array) $profile->to_array();
			$data['grants']        = $profile->get_grant_entries();
			$data['label']         = $strings['agent']['label'];
			$data['source_plugin'] = $strings['agent']['plugin'];

			$class             = get_class( $profile );
			$profiles[ $slug ] = new $class( $data );

			return $profiles;
		}

		/**
		 * Key the skill is offered under. One key for Free and PRO: only one of
		 * them runs on a site, and an upgrade refreshes the same skill.
		 */
		const SKILL_KEY = 'cev/email-verification';

		/**
		 * Offer the plugin's skill.md to Agents OS (its Skills tab).
		 *
		 * Agents OS adds it once, on an administrator's admin page, when the
		 * tools exist. It keeps an administrator's edits and refreshes an
		 * unedited copy when this file changes.
		 *
		 * @param mixed $skills Skills offered by plugins, keyed "namespace/slug".
		 * @return array
		 */
		public function add_plugin_skill( $skills ) {
			$skills = (array) $skills;
			if ( ! $this->should_register() ) {
				return $skills;
			}

			$file = __DIR__ . '/skill.md';
			if ( ! is_readable( $file ) ) {
				return $skills;
			}

			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads a file shipped inside this plugin, not a URL.
			$content = (string) file_get_contents( $file );
			// Drop the YAML header (name/description); Agents OS takes those as title/description.
			$content = trim( (string) preg_replace( '/\A---\R.*?\R---\R/s', '', $content ) );
			if ( '' === $content ) {
				return $skills;
			}

			$strings = $this->get_strings();
			$text    = isset( $strings['skill'] ) ? (array) $strings['skill'] : array();

			$skills[ self::SKILL_KEY ] = array(
				'title'       => isset( $text['title'] ) ? (string) $text['title'] : 'Customer email verification',
				'description' => isset( $text['description'] ) ? (string) $text['description'] : '',
				'content'     => $content,
				'abilities'   => $this->get_skill_abilities(),
				'requires'    => array( self::CATEGORY . '/get-verification-overview' ),
			);

			return $skills;
		}

		/**
		 * Ability names the skill is about.
		 *
		 * @return string[]
		 */
		protected function get_skill_abilities() {
			$names = array();
			foreach ( array_keys( $this->get_definitions() ) as $slug ) {
				$names[] = self::CATEGORY . '/' . $slug;
			}
			return $names;
		}

		/**
		 * Ability names whose results carry customer emails or names.
		 *
		 * @return string[]
		 */
		public function get_customer_data_abilities() {
			return array(
				self::CATEGORY . '/list-pending-signups',
				self::CATEGORY . '/list-unverified-users',
				self::CATEGORY . '/get-user-verification-status',
			);
		}

		/**
		 * Tell Agents OS which abilities return customer data, so agents that
		 * mask customer data get [masked] in place of emails and names.
		 *
		 * @param mixed $abilities Ability names already covered.
		 * @return array
		 */
		public function add_customer_data_abilities( $abilities ) {
			return array_values( array_unique( array_merge( (array) $abilities, $this->get_customer_data_abilities() ) ) );
		}

		/**
		 * Register the "Email verification" ability category.
		 */
		public function register_category() {
			if ( ! function_exists( 'wp_register_ability_category' ) || ! $this->should_register() ) {
				return;
			}
			if ( function_exists( 'wp_has_ability_category' ) && wp_has_ability_category( self::CATEGORY ) ) {
				return;
			}

			$strings = $this->get_strings();
			wp_register_ability_category(
				self::CATEGORY,
				array(
					'label'       => $strings['category']['label'],
					'description' => $strings['category']['description'],
				)
			);
		}

		/**
		 * Register every shared ability.
		 */
		public function register_abilities() {
			if ( ! function_exists( 'wp_register_ability' ) || ! $this->should_register() ) {
				return;
			}

			$strings = $this->get_strings();
			foreach ( $this->get_definitions() as $slug => $definition ) {
				$name = self::CATEGORY . '/' . $slug;
				if ( function_exists( 'wp_has_ability' ) && wp_has_ability( $name ) ) {
					continue;
				}

				$text   = isset( $strings['abilities'][ $slug ] ) ? $strings['abilities'][ $slug ] : array();
				$inputs = isset( $text['inputs'] ) ? (array) $text['inputs'] : array();

				$input_schema = $definition['input'];
				foreach ( $input_schema['properties'] as $input_name => $input_def ) {
					if ( isset( $inputs[ $input_name ] ) ) {
						$input_schema['properties'][ $input_name ]['description'] = $inputs[ $input_name ];
					}
				}
				if ( empty( $input_schema['properties'] ) ) {
					// An empty PHP array would encode as a JSON list, not an object.
					unset( $input_schema['properties'] );
				}

				wp_register_ability(
					$name,
					array(
						'label'               => isset( $text['label'] ) ? $text['label'] : $name,
						'description'         => isset( $text['description'] ) ? $text['description'] : '',
						'category'            => self::CATEGORY,
						'input_schema'        => $input_schema,
						'output_schema'       => $definition['output'],
						'execute_callback'    => array( $this, $definition['callback'] ),
						'permission_callback' => array( $this, 'can_read' ),
						'meta'                => array(
							'show_in_rest' => true,
							'annotations'  => array(
								'readonly'    => true,
								'destructive' => false,
								'idempotent'  => true,
							),
							'zorem'        => array(
								'risk'          => 'read',
								'required_caps' => array( self::CAPABILITY ),
							),
							'mcp'          => array(
								'public' => true,
								'type'   => 'tool',
							),
						),
					)
				);
			}
		}

		/**
		 * Permission check for the read abilities.
		 *
		 * @return bool
		 */
		public function can_read() {
			return current_user_can( self::CAPABILITY );
		}

		/**
		 * The shared contract: input and output schemas per ability.
		 *
		 * @return array
		 */
		protected function get_definitions() {
			$paging = array(
				'page'     => array(
					'type'    => 'integer',
					'minimum' => 1,
					'default' => 1,
				),
				'per_page' => array(
					'type'    => 'integer',
					'minimum' => 1,
					'maximum' => self::MAX_PER_PAGE,
					'default' => 20,
				),
			);

			return array(
				'get-verification-overview'    => array(
					'callback' => 'execute_verification_overview',
					'input'    => array(
						'type'                 => 'object',
						'properties'           => array(),
						'additionalProperties' => false,
						'default'              => array(),
					),
					'output'   => array(
						'type'       => 'object',
						'properties' => array(
							'verification_enabled' => array( 'type' => 'boolean' ),
							'verified_total'       => array( 'type' => 'integer' ),
							'verified_this_month'  => array( 'type' => 'integer' ),
							'pending_signups'      => array( 'type' => 'integer' ),
							'unverified_users'     => array( 'type' => 'integer' ),
						),
					),
				),
				'list-pending-signups'         => array(
					'callback' => 'execute_pending_signups',
					'input'    => array(
						'type'                 => 'object',
						'properties'           => array_merge(
							array(
								'older_than_days' => array(
									'type'    => 'integer',
									'minimum' => 0,
									'default' => 0,
								),
							),
							$paging
						),
						'additionalProperties' => false,
						'default'              => array(),
					),
					'output'   => array(
						'type'       => 'object',
						'properties' => array(
							'total'    => array( 'type' => 'integer' ),
							'page'     => array( 'type' => 'integer' ),
							'per_page' => array( 'type' => 'integer' ),
							'signups'  => array(
								'type'  => 'array',
								'items' => array(
									'type'       => 'object',
									'properties' => array(
										'id'        => array( 'type' => 'integer' ),
										'email'     => array( 'type' => 'string' ),
										'last_sent' => array( 'type' => 'string' ),
										'age_days'  => array( 'type' => 'integer' ),
									),
								),
							),
						),
					),
				),
				'list-unverified-users'        => array(
					'callback' => 'execute_unverified_users',
					'input'    => array(
						'type'                 => 'object',
						'properties'           => array_merge(
							array(
								'registered_after' => array(
									'type'    => 'string',
									'pattern' => '^\d{4}-\d{2}-\d{2}$',
								),
								'role'             => array(
									'type' => 'string',
								),
							),
							$paging
						),
						'additionalProperties' => false,
						'default'              => array(),
					),
					'output'   => array(
						'type'       => 'object',
						'properties' => array(
							'total'    => array( 'type' => 'integer' ),
							'page'     => array( 'type' => 'integer' ),
							'per_page' => array( 'type' => 'integer' ),
							'users'    => array(
								'type'  => 'array',
								'items' => array(
									'type'       => 'object',
									'properties' => array(
										'user_id'      => array( 'type' => 'integer' ),
										'email'        => array( 'type' => 'string' ),
										'full_name'    => array( 'type' => 'string' ),
										'roles'        => array(
											'type'  => 'array',
											'items' => array( 'type' => 'string' ),
										),
										'registered'   => array( 'type' => 'string' ),
										'resend_count' => array( 'type' => 'integer' ),
									),
								),
							),
						),
					),
				),
				'get-user-verification-status' => array(
					'callback' => 'execute_user_verification_status',
					'input'    => array(
						'type'                 => 'object',
						'properties'           => array(
							'user_id' => array(
								'type'    => 'integer',
								'minimum' => 1,
							),
							'email'   => array(
								'type' => 'string',
							),
						),
						'additionalProperties' => false,
					),
					'output'   => array(
						'type'       => 'object',
						'properties' => array(
							'found'          => array( 'type' => 'boolean' ),
							'user_id'        => array( 'type' => 'integer' ),
							'email'          => array( 'type' => 'string' ),
							'full_name'      => array( 'type' => 'string' ),
							'status'         => array(
								'type' => 'string',
								'enum' => array( 'verified', 'pending_paid_order', 'not_verified', 'not_registered' ),
							),
							'verified_at'    => array( 'type' => 'string' ),
							'resend_count'   => array( 'type' => 'integer' ),
							'skipped'        => array( 'type' => 'boolean' ),
							'skipped_reason' => array( 'type' => 'string' ),
							'pending_signup' => array( 'type' => 'boolean' ),
						),
					),
				),
				'get-settings'                 => array(
					'callback' => 'execute_settings',
					'input'    => array(
						'type'                 => 'object',
						'properties'           => array(
							'section' => array(
								'type' => 'string',
								'enum' => $this->get_setting_sections(),
							),
						),
						'additionalProperties' => false,
						'default'              => array(),
					),
					'output'   => array(
						'type'       => 'object',
						'properties' => array(
							'settings' => array(
								'type'  => 'array',
								'items' => array(
									'type'       => 'object',
									'properties' => array(
										'section'     => array( 'type' => 'string' ),
										'key'         => array( 'type' => 'string' ),
										'label'       => array( 'type' => 'string' ),
										'value'       => array( 'type' => 'string' ),
										'value_label' => array( 'type' => 'string' ),
										'options'     => array(
											'type'  => 'array',
											'items' => array(
												'type'       => 'object',
												'properties' => array(
													'value' => array( 'type' => 'string' ),
													'label' => array( 'type' => 'string' ),
												),
											),
										),
										'read_only'   => array( 'type' => 'boolean' ),
									),
								),
							),
						),
					),
				),
				'get-email-template'           => array(
					'callback' => 'execute_email_template',
					'input'    => array(
						'type'                 => 'object',
						'properties'           => array(
							'template' => array(
								'type'    => 'string',
								'enum'    => $this->get_email_templates(),
								'default' => 'registration',
							),
						),
						'additionalProperties' => false,
						'default'              => array(),
					),
					'output'   => array(
						'type'       => 'object',
						'properties' => array(
							'template'   => array( 'type' => 'string' ),
							'subject'    => array( 'type' => 'string' ),
							'heading'    => array( 'type' => 'string' ),
							'body'       => array( 'type' => 'string' ),
							'is_default' => array( 'type' => 'boolean' ),
							'tags'       => array(
								'type'  => 'array',
								'items' => array(
									'type'       => 'object',
									'properties' => array(
										'tag'  => array( 'type' => 'string' ),
										'name' => array( 'type' => 'string' ),
									),
								),
							),
						),
					),
				),
			);
		}

		/**
		 * Build an error with the plugin's translated message for its code.
		 *
		 * @param string $code Error code, a key of get_strings()['errors'].
		 * @return WP_Error
		 */
		protected function error( $code ) {
			$strings = $this->get_strings();
			$message = isset( $strings['errors'][ $code ] ) ? $strings['errors'][ $code ] : $code;
			return new WP_Error( $code, $message );
		}

		/**
		 * Error returned when the plugin is not booted on this request.
		 *
		 * @return WP_Error
		 */
		protected function not_ready_error() {
			return $this->error( 'cev_not_ready' );
		}

		/**
		 * Read an integer input, clamped to a range.
		 *
		 * @param array  $input   Ability input.
		 * @param string $key     Input name.
		 * @param int    $default Default value.
		 * @param int    $min     Lowest allowed value.
		 * @param int    $max     Highest allowed value, or 0 for no limit.
		 * @return int
		 */
		protected function int_input( $input, $key, $default, $min, $max = 0 ) {
			$value = isset( $input[ $key ] ) ? (int) $input[ $key ] : (int) $default;
			$value = max( $min, $value );
			if ( 0 < $max ) {
				$value = min( $max, $value );
			}
			return $value;
		}

		/**
		 * Read a string input.
		 *
		 * @param array  $input Ability input.
		 * @param string $key   Input name.
		 * @return string
		 */
		protected function string_input( $input, $key ) {
			return isset( $input[ $key ] ) ? sanitize_text_field( (string) $input[ $key ] ) : '';
		}

		/**
		 * Execute cev/get-verification-overview.
		 *
		 * @param mixed $input Ability input (unused).
		 * @return array|WP_Error
		 */
		public function execute_verification_overview( $input = array() ) {
			if ( ! $this->is_ready() ) {
				return $this->not_ready_error();
			}
			return $this->data_verification_overview();
		}

		/**
		 * Execute cev/list-pending-signups.
		 *
		 * @param mixed $input Ability input.
		 * @return array|WP_Error
		 */
		public function execute_pending_signups( $input = array() ) {
			if ( ! $this->is_ready() ) {
				return $this->not_ready_error();
			}
			$input = (array) $input;
			return $this->data_pending_signups(
				$this->int_input( $input, 'older_than_days', 0, 0 ),
				$this->int_input( $input, 'page', 1, 1 ),
				$this->int_input( $input, 'per_page', 20, 1, self::MAX_PER_PAGE )
			);
		}

		/**
		 * Execute cev/list-unverified-users.
		 *
		 * @param mixed $input Ability input.
		 * @return array|WP_Error
		 */
		public function execute_unverified_users( $input = array() ) {
			if ( ! $this->is_ready() ) {
				return $this->not_ready_error();
			}
			$input            = (array) $input;
			$registered_after = $this->string_input( $input, 'registered_after' );
			if ( '' !== $registered_after && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $registered_after ) ) {
				$registered_after = '';
			}
			return $this->data_unverified_users(
				$registered_after,
				sanitize_key( $this->string_input( $input, 'role' ) ),
				$this->int_input( $input, 'page', 1, 1 ),
				$this->int_input( $input, 'per_page', 20, 1, self::MAX_PER_PAGE )
			);
		}

		/**
		 * Execute cev/get-user-verification-status.
		 *
		 * @param mixed $input Ability input.
		 * @return array|WP_Error
		 */
		public function execute_user_verification_status( $input = array() ) {
			if ( ! $this->is_ready() ) {
				return $this->not_ready_error();
			}
			$input   = (array) $input;
			$user_id = $this->int_input( $input, 'user_id', 0, 0 );
			$email   = isset( $input['email'] ) ? sanitize_email( (string) $input['email'] ) : '';
			if ( 0 === $user_id && '' === $email ) {
				return $this->error( 'cev_missing_user' );
			}
			return $this->data_user_verification_status( $user_id, $email );
		}

		/**
		 * Execute cev/get-settings.
		 *
		 * @param mixed $input Ability input.
		 * @return array|WP_Error
		 */
		public function execute_settings( $input = array() ) {
			if ( ! $this->is_ready() ) {
				return $this->not_ready_error();
			}
			$section = $this->string_input( (array) $input, 'section' );
			if ( '' !== $section && ! in_array( $section, $this->get_setting_sections(), true ) ) {
				return $this->error( 'cev_unknown_section' );
			}
			return $this->data_settings( $section );
		}

		/**
		 * Execute cev/get-email-template.
		 *
		 * @param mixed $input Ability input.
		 * @return array|WP_Error
		 */
		public function execute_email_template( $input = array() ) {
			if ( ! $this->is_ready() ) {
				return $this->not_ready_error();
			}
			$template = $this->string_input( (array) $input, 'template' );
			if ( '' === $template ) {
				$template = 'registration';
			}
			if ( ! in_array( $template, $this->get_email_templates(), true ) ) {
				return $this->error( 'cev_unknown_template' );
			}
			return $this->data_email_template( $template );
		}
	}
}
