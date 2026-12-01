<?php
/**
 * Interface d'administration WordPress : Menu « Outils CGT » (`dashicons-hammer`).
 *
 * - Tableau de bord (état des pages, compteurs, shortcodes, API Mobile)
 * - Fiches & Tracts (`cgt_ressource`) + Thèmes
 * - Annuaire Ariège (`cgt_annuaire`) + Thèmes & Communes
 * - Réglages (`cgt_outils_settings`) : Pages & 1-clic, CFESES, VSS, Espace Militant, GitHub Updater
 *
 * @package CGT_Outils
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CGT_Outils_Admin {

	/**
	 * Enregistre les hooks d'administration WordPress.
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'register_menus' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
		add_action( 'admin_post_cgt_outils_create_pages', array( __CLASS__, 'handle_create_pages' ) );
		add_action( 'admin_post_cgt_outils_reimport_annuaire', array( __CLASS__, 'handle_reimport_annuaire' ) );
		add_filter( 'parent_file', array( __CLASS__, 'highlight_parent_menu' ) );
		add_filter( 'submenu_file', array( __CLASS__, 'highlight_submenu' ) );
	}

	/**
	 * Déclare le menu principal « Outils CGT » et ses sous-menus.
	 */
	public static function register_menus(): void {
		add_menu_page(
			__( 'Outils CGT Foix Haute-Ariège', 'cgt-wp-outils' ),
			__( 'Outils CGT', 'cgt-wp-outils' ),
			'edit_posts',
			'cgt-outils',
			array( __CLASS__, 'render_dashboard_page' ),
			'dashicons-hammer',
			27
		);

		add_submenu_page(
			'cgt-outils',
			__( 'Tableau de bord — Outils CGT', 'cgt-wp-outils' ),
			__( 'Tableau de bord', 'cgt-wp-outils' ),
			'edit_posts',
			'cgt-outils',
			array( __CLASS__, 'render_dashboard_page' )
		);

		add_submenu_page(
			'cgt-outils',
			__( 'Fiches & Tracts PDF', 'cgt-wp-outils' ),
			__( 'Fiches & Tracts', 'cgt-wp-outils' ),
			'edit_posts',
			'edit.php?post_type=' . CGT_Outils_Post_Types::CPT_RESSOURCE
		);

		add_submenu_page(
			'cgt-outils',
			__( 'Thèmes des fiches', 'cgt-wp-outils' ),
			__( '↳ Thèmes fiches', 'cgt-wp-outils' ),
			'manage_categories',
			'edit-tags.php?taxonomy=' . CGT_Outils_Post_Types::TAX_RESSOURCE_THEME . '&post_type=' . CGT_Outils_Post_Types::CPT_RESSOURCE
		);

		add_submenu_page(
			'cgt-outils',
			__( 'Annuaire Ariège (09)', 'cgt-wp-outils' ),
			__( 'Annuaire Ariège', 'cgt-wp-outils' ),
			'edit_posts',
			'edit.php?post_type=' . CGT_Outils_Post_Types::CPT_ANNUAIRE
		);

		add_submenu_page(
			'cgt-outils',
			__( 'Communes Ariège (09)', 'cgt-wp-outils' ),
			__( '↳ Communes 09', 'cgt-wp-outils' ),
			'manage_categories',
			'edit-tags.php?taxonomy=' . CGT_Outils_Post_Types::TAX_ANNUAIRE_VILLE . '&post_type=' . CGT_Outils_Post_Types::CPT_ANNUAIRE
		);

		add_submenu_page(
			'cgt-outils',
			__( 'Réglages — Outils CGT', 'cgt-wp-outils' ),
			__( 'Réglages', 'cgt-wp-outils' ),
			'manage_options',
			'cgt-outils-settings',
			array( __CLASS__, 'render_settings_page' )
		);
	}

	/**
	 * Garde le menu « Outils CGT » déplié lors de l'édition des CPTs et taxonomies associés.
	 */
	public static function highlight_parent_menu( string $parent_file ): string {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen instanceof WP_Screen ) {
			return $parent_file;
		}

		if (
			in_array( $screen->post_type, array( CGT_Outils_Post_Types::CPT_RESSOURCE, CGT_Outils_Post_Types::CPT_ANNUAIRE ), true )
			|| in_array(
				$screen->taxonomy,
				array(
					CGT_Outils_Post_Types::TAX_RESSOURCE_THEME,
					CGT_Outils_Post_Types::TAX_ANNUAIRE_THEME,
					CGT_Outils_Post_Types::TAX_ANNUAIRE_VILLE,
				),
				true
			)
		) {
			return 'cgt-outils';
		}

		return $parent_file;
	}

	/**
	 * Met en surbrillance le sous-menu actif dans « Outils CGT ».
	 */
	public static function highlight_submenu( ?string $submenu_file ): ?string {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen instanceof WP_Screen ) {
			return $submenu_file;
		}

		if ( CGT_Outils_Post_Types::TAX_RESSOURCE_THEME === $screen->taxonomy ) {
			return 'edit-tags.php?taxonomy=' . CGT_Outils_Post_Types::TAX_RESSOURCE_THEME . '&post_type=' . CGT_Outils_Post_Types::CPT_RESSOURCE;
		}
		if ( CGT_Outils_Post_Types::TAX_ANNUAIRE_VILLE === $screen->taxonomy ) {
			return 'edit-tags.php?taxonomy=' . CGT_Outils_Post_Types::TAX_ANNUAIRE_VILLE . '&post_type=' . CGT_Outils_Post_Types::CPT_ANNUAIRE;
		}
		if ( CGT_Outils_Post_Types::CPT_RESSOURCE === $screen->post_type ) {
			return 'edit.php?post_type=' . CGT_Outils_Post_Types::CPT_RESSOURCE;
		}
		if ( CGT_Outils_Post_Types::CPT_ANNUAIRE === $screen->post_type ) {
			return 'edit.php?post_type=' . CGT_Outils_Post_Types::CPT_ANNUAIRE;
		}

		return $submenu_file;
	}

	/**
	 * Charge les scripts d'administration uniquement sur les écrans de l'extension.
	 */
	public static function enqueue_admin_assets( string $hook_suffix ): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen instanceof WP_Screen ) {
			return;
		}

		$is_ressource_edit = CGT_Outils_Post_Types::CPT_RESSOURCE === $screen->post_type && in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true );
		$is_settings_page  = 'outils-cgt_page_cgt-outils-settings' === $hook_suffix || str_contains( $hook_suffix, 'cgt-outils-settings' );

		if ( $is_ressource_edit ) {
			wp_enqueue_media();
		}

		if ( $is_ressource_edit || $is_settings_page ) {
			wp_enqueue_script(
				'cgt-outils-admin',
				CGT_OUTILS_URL . 'assets/js/cgt-outils-admin.js',
				array(),
				CGT_OUTILS_VERSION,
				true
			);
		}
	}

	/**
	 * Déclare le groupe de réglages via la Settings API de WordPress.
	 */
	public static function register_settings(): void {
		register_setting(
			'cgt_outils_settings_group',
			CGT_Outils_Plugin::OPTION_SETTINGS,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
				'default'           => CGT_Outils_Plugin::get_default_settings(),
			)
		);
	}

	/**
	 * Validation et assainissement strict des réglages (préserve les secrets hors autoload).
	 *
	 * @param mixed $input Données soumises.
	 * @return array<string, mixed>
	 */
	public static function sanitize_settings( mixed $input ): array {
		$input    = is_array( $input ) ? $input : array();
		$existing = CGT_Outils_Plugin::get_settings( true );
		$defaults = CGT_Outils_Plugin::get_default_settings();
		$is_form  = ! empty( $input['_form_submit'] );

		$clean = array();

		foreach ( array( 'hub_page_id', 'cfeses_page_id', 'vss_page_id' ) as $page_key ) {
			$clean[ $page_key ] = isset( $input[ $page_key ] )
				? absint( $input[ $page_key ] )
				: absint( $existing[ $page_key ] ?? 0 );
		}

		foreach ( array( 'auto_inject_pages', 'home_highlight_enabled', 'delete_data_on_uninstall' ) as $bool_key ) {
			if ( $is_form ) {
				$clean[ $bool_key ] = ! empty( $input[ $bool_key ] ) ? 1 : 0;
			} else {
				$clean[ $bool_key ] = array_key_exists( $bool_key, $input )
					? ( ! empty( $input[ $bool_key ] ) ? 1 : 0 )
					: (int) ( $existing[ $bool_key ] ?? $defaults[ $bool_key ] );
			}
		}

		$clean['cfeses_organism'] = isset( $input['cfeses_organism'] )
			? sanitize_textarea_field( (string) wp_unslash( $input['cfeses_organism'] ) )
			: (string) ( $existing['cfeses_organism'] ?? $defaults['cfeses_organism'] );
		if ( '' === trim( $clean['cfeses_organism'] ) ) {
			$clean['cfeses_organism'] = (string) $defaults['cfeses_organism'];
		}

		$clean['cfeses_default_city'] = isset( $input['cfeses_default_city'] )
			? sanitize_text_field( (string) wp_unslash( $input['cfeses_default_city'] ) )
			: (string) ( $existing['cfeses_default_city'] ?? $defaults['cfeses_default_city'] );

		$clean['cfeses_urgent_phone'] = isset( $input['cfeses_urgent_phone'] )
			? sanitize_text_field( (string) wp_unslash( $input['cfeses_urgent_phone'] ) )
			: (string) ( $existing['cfeses_urgent_phone'] ?? $defaults['cfeses_urgent_phone'] );

		$clean['cfeses_urgent_url'] = isset( $input['cfeses_urgent_url'] )
			? self::sanitize_relative_or_abs_url( (string) wp_unslash( $input['cfeses_urgent_url'] ), '/contact/#permanence' )
			: (string) ( $existing['cfeses_urgent_url'] ?? $defaults['cfeses_urgent_url'] );

		$quick_exit = isset( $input['vss_quick_exit_url'] )
			? esc_url_raw( trim( (string) wp_unslash( $input['vss_quick_exit_url'] ) ) )
			: (string) ( $existing['vss_quick_exit_url'] ?? $defaults['vss_quick_exit_url'] );
		if ( '' === $quick_exit || ( ! str_starts_with( $quick_exit, 'https://' ) && ! str_starts_with( $quick_exit, 'http://' ) ) ) {
			$quick_exit = 'https://meteofrance.com';
		}
		$clean['vss_quick_exit_url'] = $quick_exit;

		$clean['vss_permanence_url'] = isset( $input['vss_permanence_url'] )
			? self::sanitize_relative_or_abs_url( (string) wp_unslash( $input['vss_permanence_url'] ), '/contact/#permanence' )
			: (string) ( $existing['vss_permanence_url'] ?? $defaults['vss_permanence_url'] );

		$topic = isset( $input['militant_fcm_topic'] )
			? sanitize_key( (string) wp_unslash( $input['militant_fcm_topic'] ) )
			: (string) ( $existing['militant_fcm_topic'] ?? 'syndique' );
		$clean['militant_fcm_topic'] = '' !== $topic ? $topic : 'syndique';

		// Gestion sécurisée des secrets (jamais stockés en clair dans cgt_outils_settings).
		if ( $is_form && current_user_can( 'manage_options' ) ) {
			$new_militant_code = isset( $_POST['cgt_outils_new_militant_code'] )
				? trim( sanitize_text_field( (string) wp_unslash( $_POST['cgt_outils_new_militant_code'] ) ) )
				: '';

			if ( '' !== $new_militant_code ) {
				if ( strlen( $new_militant_code ) < 4 ) {
					add_settings_error(
						CGT_Outils_Plugin::OPTION_SETTINGS,
						'cgt_outils_code_short',
						__( 'Le code militant doit contenir au moins 4 caractères.', 'cgt-wp-outils' ),
						'error'
					);
				} else {
					CGT_Outils_Plugin::update_secrets(
						array(
							'militant_code_hash'       => password_hash( $new_militant_code, PASSWORD_DEFAULT ),
							'militant_code_updated_at' => time(),
						)
					);
					add_settings_error(
						CGT_Outils_Plugin::OPTION_SETTINGS,
						'cgt_outils_code_updated',
						__( 'Nouveau code militant enregistré sous forme hashée (jamais stocké en clair).', 'cgt-wp-outils' ),
						'updated'
					);
				}
			}

			if ( ! empty( $_POST['cgt_outils_clear_github_token'] ) ) {
				CGT_Outils_Plugin::update_secrets( array( 'github_token' => '' ) );
				CGT_Outils_GitHub_Updater::clear_caches();
			} elseif ( isset( $_POST['cgt_outils_github_token'] ) ) {
				$raw_token = trim( sanitize_text_field( (string) wp_unslash( $_POST['cgt_outils_github_token'] ) ) );
				if ( '' !== $raw_token ) {
					CGT_Outils_Plugin::update_secrets( array( 'github_token' => $raw_token ) );
					CGT_Outils_GitHub_Updater::clear_caches();
				}
			}
		}

		return $clean;
	}

	/**
	 * Action admin-post : crée/vérifie de façon non destructive les 3 pages Outils par défaut.
	 *
	 * @return array{created: int, existing: int, page_ids: array<string, int>}
	 */
	public static function create_or_verify_default_pages(): array {
		$settings = CGT_Outils_Plugin::get_settings( true );
		$created  = 0;
		$existing = 0;

		// 1. Page Hub /outils/
		$hub_id = self::ensure_page(
			(int) $settings['hub_page_id'],
			'outils',
			0,
			'Boîte à outils & Droits CGT',
			"Retrouvez nos outils interactifs gratuits et anonymes (générateur de demande de congé CFESES, espace VSS et annuaire Ariège 09), ainsi que nos guides et tracts PDF.",
			'[cgt_outils_hub]',
			$created,
			$existing
		);

		// 2. Page Formation /outils/formation-cgt/
		$cfeses_id = self::ensure_page(
			(int) $settings['cfeses_page_id'],
			'formation-cgt',
			$hub_id,
			'Formation syndicale (CFESES)',
			"Exercez votre droit légal à 12 jours de formation syndicale par an avec maintien intégral de salaire et générez votre demande officielle (Secteur privé, FPE, FPT, FPH).",
			'[cgt_outil_cfeses]',
			$created,
			$existing
		);

		// 3. Page VSS /outils/vss/
		$vss_id = self::ensure_page(
			(int) $settings['vss_page_id'],
			'vss',
			$hub_id,
			'Lutte contre les violences sexistes et sexuelles (VSS)',
			"Espace confidentiel et anonyme : numéros d'urgence, assistant d'orientation (victime, témoin, élu·e), annuaire des associations d'Ariège (09) et repères juridiques.",
			'[cgt_outil_vss]',
			$created,
			$existing
		);

		CGT_Outils_Plugin::update_settings_partial(
			array(
				'hub_page_id'    => $hub_id,
				'cfeses_page_id' => $cfeses_id,
				'vss_page_id'    => $vss_id,
			)
		);

		// Renseigne `tools_url` dans `cgt_fha_options` (cgt-wp-theme) uniquement s'il est encore vide.
		if ( $hub_id > 0 ) {
			$theme_opts = get_option( 'cgt_fha_options', array() );
			if ( is_array( $theme_opts ) && empty( $theme_opts['tools_url'] ) ) {
				$hub_url = get_permalink( $hub_id );
				if ( is_string( $hub_url ) && '' !== $hub_url ) {
					$theme_opts['tools_url'] = $hub_url;
					update_option( 'cgt_fha_options', $theme_opts );
				}
			}
		}

		return array(
			'created'  => $created,
			'existing' => $existing,
			'page_ids' => array(
				'hub'    => $hub_id,
				'cfeses' => $cfeses_id,
				'vss'    => $vss_id,
			),
		);
	}

	/**
	 * Crée une page outil avec le modèle `page-templates/template-outil.php` uniquement si elle n'existe pas déjà.
	 */
	private static function ensure_page(
		int $configured_id,
		string $slug,
		int $parent_id,
		string $title,
		string $excerpt,
		string $shortcode,
		int &$created,
		int &$existing
	): int {
		if ( $configured_id > 0 ) {
			$post = get_post( $configured_id );
			if ( $post instanceof WP_Post && 'page' === $post->post_type && 'trash' !== $post->post_status ) {
				++$existing;
				return $configured_id;
			}
		}

		$lookup_path = $parent_id > 0 ? 'outils/' . $slug : $slug;
		$found       = get_page_by_path( $lookup_path );
		if ( ! $found instanceof WP_Post ) {
			$found = get_page_by_path( $slug );
		}

		if ( $found instanceof WP_Post && 'trash' !== $found->post_status ) {
			++$existing;
			return (int) $found->ID;
		}

		$new_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $title,
				'post_name'    => $slug,
				'post_parent'  => $parent_id,
				'post_excerpt' => $excerpt,
				'post_content' => $shortcode,
			),
			true
		);

		if ( is_wp_error( $new_id ) || (int) $new_id <= 0 ) {
			return 0;
		}

		$new_id = (int) $new_id;
		update_post_meta( $new_id, '_wp_page_template', 'page-templates/template-outil.php' );
		++$created;

		return $new_id;
	}

	/**
	 * Handler admin-post pour le bouton « Créer / Vérifier les pages Outils par défaut ».
	 */
	public static function handle_create_pages(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Action non autorisée.', 'cgt-wp-outils' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'cgt_outils_create_pages' );

		$result = self::create_or_verify_default_pages();

		$redirect = add_query_arg(
			array(
				'page'               => 'cgt-outils-settings',
				'tab'                => 'pages',
				'cgt_pages_created'  => (string) $result['created'],
				'cgt_pages_existing' => (string) $result['existing'],
			),
			admin_url( 'admin.php' )
		);

		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Handler admin-post pour le bouton « Ré-importer les structures Ariège manquantes ».
	 */
	public static function handle_reimport_annuaire(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Action non autorisée.', 'cgt-wp-outils' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'cgt_outils_reimport_annuaire' );

		$result = CGT_Outils_Seeder::reimport_missing_annuaire();

		$redirect = add_query_arg(
			array(
				'page'                => 'cgt-outils-settings',
				'tab'                 => 'pages',
				'cgt_seed_created'    => (string) $result['created'],
				'cgt_seed_existing'   => (string) $result['existing'],
			),
			admin_url( 'admin.php' )
		);

		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Rendu de l'écran « Outils CGT > Tableau de bord ».
	 */
	public static function render_dashboard_page(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		$settings       = CGT_Outils_Plugin::get_settings( true );
		$res_counts     = wp_count_posts( CGT_Outils_Post_Types::CPT_RESSOURCE );
		$ann_counts     = wp_count_posts( CGT_Outils_Post_Types::CPT_ANNUAIRE );
		$res_published  = isset( $res_counts->publish ) ? (int) $res_counts->publish : 0;
		$ann_published  = isset( $ann_counts->publish ) ? (int) $ann_counts->publish : 0;
		$updater_status = CGT_Outils_GitHub_Updater::get_status();

		$pages_map = array(
			array(
				'label'     => __( 'Portail Hub Outils (/outils/)', 'cgt-wp-outils' ),
				'id'        => (int) $settings['hub_page_id'],
				'shortcode' => '[cgt_outils_hub]',
			),
			array(
				'label'     => __( 'Formation syndicale CFESES (/outils/formation-cgt/)', 'cgt-wp-outils' ),
				'id'        => (int) $settings['cfeses_page_id'],
				'shortcode' => '[cgt_outil_cfeses]',
			),
			array(
				'label'     => __( 'Espace VSS & Annuaire Ariège (/outils/vss/)', 'cgt-wp-outils' ),
				'id'        => (int) $settings['vss_page_id'],
				'shortcode' => '[cgt_outil_vss]',
			),
		);
		?>
		<div class="wrap">
			<h1 style="display:flex; align-items:center; gap:10px;">
				<span style="display:inline-block; width:14px; height:14px; background:#d20012; border-radius:3px;"></span>
				<?php esc_html_e( 'Outils CGT — Union Locale Foix Haute-Ariège', 'cgt-wp-outils' ); ?>
				<span style="font-size:13px; color:#64748b; font-weight:500;">v<?php echo esc_html( CGT_OUTILS_VERSION ); ?></span>
			</h1>
			<p><?php esc_html_e( 'Tableau de bord de la boîte à outils syndicale (CFESES, VSS, Annuaire Ariège 09, Guides PDF & API Mobile).', 'cgt-wp-outils' ); ?></p>

			<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:16px; margin:20px 0;">
				<div class="card" style="margin:0; padding:16px 20px;">
					<h2 style="margin:0 0 6px; font-size:15px;"><?php esc_html_e( 'Fiches & Tracts PDF', 'cgt-wp-outils' ); ?></h2>
					<p style="font-size:28px; font-weight:800; margin:0 0 8px; color:#d20012;"><?php echo esc_html( (string) $res_published ); ?></p>
					<a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . CGT_Outils_Post_Types::CPT_RESSOURCE ) ); ?>"><?php esc_html_e( 'Gérer les fiches', 'cgt-wp-outils' ); ?></a>
				</div>
				<div class="card" style="margin:0; padding:16px 20px;">
					<h2 style="margin:0 0 6px; font-size:15px;"><?php esc_html_e( 'Structures Annuaire (09)', 'cgt-wp-outils' ); ?></h2>
					<p style="font-size:28px; font-weight:800; margin:0 0 8px; color:#d20012;"><?php echo esc_html( (string) $ann_published ); ?></p>
					<a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . CGT_Outils_Post_Types::CPT_ANNUAIRE ) ); ?>"><?php esc_html_e( 'Gérer l\'annuaire', 'cgt-wp-outils' ); ?></a>
				</div>
				<div class="card" style="margin:0; padding:16px 20px;">
					<h2 style="margin:0 0 6px; font-size:15px;"><?php esc_html_e( 'Pont Calendrier CGT', 'cgt-wp-outils' ); ?></h2>
					<p style="margin:0 0 10px; font-weight:700; color:<?php echo CGT_Outils_Calendar_Bridge::is_calendar_active() ? '#15803d' : '#64748b'; ?>;">
						<?php
						echo CGT_Outils_Calendar_Bridge::is_calendar_active()
							? esc_html__( 'Connecté (cgt-wp-calendar actif)', 'cgt-wp-outils' )
							: esc_html__( 'Autonome (cgt-wp-calendar inactif)', 'cgt-wp-outils' );
						?>
					</p>
					<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=cgt-outils-settings' ) ); ?>"><?php esc_html_e( 'Ouvrir les réglages', 'cgt-wp-outils' ); ?></a>
				</div>
				<div class="card" style="margin:0; padding:16px 20px;">
					<h2 style="margin:0 0 6px; font-size:15px;"><?php esc_html_e( 'Mises à jour GitHub', 'cgt-wp-outils' ); ?></h2>
					<p style="margin:0 0 10px;">
						<?php if ( ! empty( $updater_status['has_update'] ) ) : ?>
							<strong style="color:#d20012;"><?php echo esc_html( sprintf( __( 'Version %s disponible', 'cgt-wp-outils' ), (string) $updater_status['remote_version'] ) ); ?></strong>
						<?php else : ?>
							<strong style="color:#15803d;"><?php esc_html_e( 'À jour', 'cgt-wp-outils' ); ?></strong>
						<?php endif; ?>
					</p>
					<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=cgt-outils-settings&tab=updates' ) ); ?>"><?php esc_html_e( 'Vérifier GitHub', 'cgt-wp-outils' ); ?></a>
				</div>
			</div>

			<h2><?php esc_html_e( 'État des pages Outils', 'cgt-wp-outils' ); ?></h2>
			<table class="widefat striped" style="max-width:960px;">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Page', 'cgt-wp-outils' ); ?></th>
						<th><?php esc_html_e( 'Statut', 'cgt-wp-outils' ); ?></th>
						<th><?php esc_html_e( 'Shortcode', 'cgt-wp-outils' ); ?></th>
						<th><?php esc_html_e( 'Actions', 'cgt-wp-outils' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $pages_map as $row ) : ?>
						<?php
						$post = $row['id'] > 0 ? get_post( $row['id'] ) : null;
						$ok   = $post instanceof WP_Post && 'publish' === $post->post_status;
						?>
						<tr>
							<td><strong><?php echo esc_html( $row['label'] ); ?></strong></td>
							<td>
								<?php if ( $ok ) : ?>
									<span style="color:#15803d; font-weight:700;"><?php esc_html_e( 'Publiée', 'cgt-wp-outils' ); ?></span>
								<?php else : ?>
									<span style="color:#b45309; font-weight:700;"><?php esc_html_e( 'Non configurée', 'cgt-wp-outils' ); ?></span>
								<?php endif; ?>
							</td>
							<td><code><?php echo esc_html( $row['shortcode'] ); ?></code></td>
							<td>
								<?php if ( $ok ) : ?>
									<a href="<?php echo esc_url( (string) get_permalink( $post->ID ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Voir', 'cgt-wp-outils' ); ?></a> |
									<a href="<?php echo esc_url( (string) get_edit_post_link( $post->ID ) ); ?>"><?php esc_html_e( 'Modifier', 'cgt-wp-outils' ); ?></a>
								<?php else : ?>
									—
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<?php if ( current_user_can( 'manage_options' ) ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:14px;">
					<input type="hidden" name="action" value="cgt_outils_create_pages" />
					<?php wp_nonce_field( 'cgt_outils_create_pages' ); ?>
					<button type="submit" class="button button-primary">
						<?php esc_html_e( 'Créer / Vérifier les pages Outils par défaut', 'cgt-wp-outils' ); ?>
					</button>
				</form>
			<?php endif; ?>

			<h2 style="margin-top:28px;"><?php esc_html_e( 'Shortcodes disponibles & Endpoints API Mobile', 'cgt-wp-outils' ); ?></h2>
			<table class="widefat striped" style="max-width:960px;">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Shortcode / Route REST', 'cgt-wp-outils' ); ?></th>
						<th><?php esc_html_e( 'Usage', 'cgt-wp-outils' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<tr><td><code>[cgt_outils_hub]</code></td><td><?php esc_html_e( 'Portail complet /outils/ (CFESES, VSS, sous-pages & guides récents filtrables).', 'cgt-wp-outils' ); ?></td></tr>
					<tr><td><code>[cgt_outil_cfeses]</code></td><td><?php esc_html_e( 'Module Formation syndicale, stages calendrier & générateur CFESES 100 % navigateur.', 'cgt-wp-outils' ); ?></td></tr>
					<tr><td><code>[cgt_outil_vss]</code></td><td><?php esc_html_e( 'Espace VSS : Quitter vite, urgences, assistant anonyme 3 étapes, annuaire Ariège & définitions.', 'cgt-wp-outils' ); ?></td></tr>
					<tr><td><code>[cgt_annuaire theme="vss" filtre_villes="1"]</code></td><td><?php esc_html_e( 'Annuaire local filtrable par commune et mission (fonctionne aussi pour conseillers-salarie-09).', 'cgt-wp-outils' ); ?></td></tr>
					<tr><td><code>[cgt_ressources theme="" type="" limit="12"]</code></td><td><?php esc_html_e( 'Grille des guides, fiches pratiques et tracts PDF publics.', 'cgt-wp-outils' ); ?></td></tr>
					<tr><td><code>GET /wp-json/ul-cgt/v1/sync-manifest</code></td><td><?php esc_html_e( 'Horodatages de synchronisation différentielle pour cgt-mobile-app.', 'cgt-wp-outils' ); ?></td></tr>
					<tr><td><code>GET /wp-json/ul-cgt/v1/livret-data</code></td><td><?php esc_html_e( 'Payload unifié Livret hors-ligne (fiches publiques, annuaire 09, conseillers, infos UL).', 'cgt-wp-outils' ); ?></td></tr>
					<tr><td><code>GET /wp-json/ul-cgt/v1/outils-data</code></td><td><?php esc_html_e( 'Schémas JSON des arbres de décision (VSS) et générateurs (CFESES).', 'cgt-wp-outils' ); ?></td></tr>
					<tr><td><code>POST /wp-json/ul-cgt/v1/verify-militant</code></td><td><?php esc_html_e( 'Vérification du code militant hashé (rate limit 10 essais / 15 min) + fiches militantes.', 'cgt-wp-outils' ); ?></td></tr>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Rendu de l'écran « Outils CGT > Réglages » (5 onglets).
	 */
	public static function render_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings       = CGT_Outils_Plugin::get_settings( true );
		$secrets        = CGT_Outils_Plugin::get_secrets();
		$updater_status = CGT_Outils_GitHub_Updater::get_status();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( (string) wp_unslash( $_GET['tab'] ) ) : 'pages';
		if ( ! in_array( $active_tab, array( 'pages', 'cfeses', 'vss', 'militant', 'updates' ), true ) ) {
			$active_tab = 'pages';
		}

		$all_pages = get_pages( array( 'sort_column' => 'post_title' ) );
		$all_pages = is_array( $all_pages ) ? $all_pages : array();
		?>
		<div class="wrap" data-cgt-outils-tabs>
			<h1><?php esc_html_e( 'Réglages — Outils CGT Foix Haute-Ariège', 'cgt-wp-outils' ); ?></h1>

			<?php
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( isset( $_GET['cgt_pages_created'] ) ) :
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$created_p  = absint( $_GET['cgt_pages_created'] );
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$existing_p = absint( $_GET['cgt_pages_existing'] ?? 0 );
				?>
				<div class="notice notice-success is-dismissible">
					<p>
						<?php
						echo esc_html(
							sprintf(
								/* translators: 1: created count, 2: existing count */
								__( 'Vérification terminée : %1$d page(s) créée(s), %2$d page(s) déjà existante(s) conservée(s).', 'cgt-wp-outils' ),
								$created_p,
								$existing_p
							)
						);
						?>
					</p>
				</div>
			<?php endif; ?>

			<?php
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( isset( $_GET['cgt_seed_created'] ) ) :
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$created_s  = absint( $_GET['cgt_seed_created'] );
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$existing_s = absint( $_GET['cgt_seed_existing'] ?? 0 );
				?>
				<div class="notice notice-success is-dismissible">
					<p>
						<?php
						echo esc_html(
							sprintf(
								/* translators: 1: created count, 2: existing count */
								__( 'Structures Ariège : %1$d ajoutée(s), %2$d déjà présente(s) et préservée(s) sans modification.', 'cgt-wp-outils' ),
								$created_s,
								$existing_s
							)
						);
						?>
					</p>
				</div>
			<?php endif; ?>

			<?php
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( isset( $_GET['cgt_outils_update_checked'] ) ) :
				if ( '' !== $updater_status['error'] ) :
					?>
					<div class="notice notice-error is-dismissible"><p><?php echo esc_html( (string) $updater_status['error'] ); ?></p></div>
				<?php elseif ( ! empty( $updater_status['has_update'] ) ) : ?>
					<div class="notice notice-warning is-dismissible">
						<p>
							<strong><?php echo esc_html( sprintf( __( 'Nouvelle version %s disponible sur GitHub !', 'cgt-wp-outils' ), (string) $updater_status['remote_version'] ) ); ?></strong>
							<a href="<?php echo esc_url( (string) $updater_status['upgrade_url'] ); ?>" class="button button-primary" style="margin-left:8px;"><?php esc_html_e( 'Installer la mise à jour', 'cgt-wp-outils' ); ?></a>
						</p>
					</div>
				<?php else : ?>
					<div class="notice notice-success is-dismissible"><p><?php echo esc_html( sprintf( __( 'Extension à jour (version %s).', 'cgt-wp-outils' ), CGT_OUTILS_VERSION ) ); ?></p></div>
				<?php endif; ?>
			<?php endif; ?>

			<?php settings_errors(); ?>

			<nav class="nav-tab-wrapper" role="tablist">
				<a href="#pages" class="nav-tab <?php echo 'pages' === $active_tab ? 'nav-tab-active' : ''; ?>" data-cgt-tab="pages" role="tab" aria-selected="<?php echo 'pages' === $active_tab ? 'true' : 'false'; ?>"><?php esc_html_e( '1. Pages & Intégration', 'cgt-wp-outils' ); ?></a>
				<a href="#cfeses" class="nav-tab <?php echo 'cfeses' === $active_tab ? 'nav-tab-active' : ''; ?>" data-cgt-tab="cfeses" role="tab" aria-selected="<?php echo 'cfeses' === $active_tab ? 'true' : 'false'; ?>"><?php esc_html_e( '2. Paramètres CFESES', 'cgt-wp-outils' ); ?></a>
				<a href="#vss" class="nav-tab <?php echo 'vss' === $active_tab ? 'nav-tab-active' : ''; ?>" data-cgt-tab="vss" role="tab" aria-selected="<?php echo 'vss' === $active_tab ? 'true' : 'false'; ?>"><?php esc_html_e( '3. Paramètres VSS', 'cgt-wp-outils' ); ?></a>
				<a href="#militant" class="nav-tab <?php echo 'militant' === $active_tab ? 'nav-tab-active' : ''; ?>" data-cgt-tab="militant" role="tab" aria-selected="<?php echo 'militant' === $active_tab ? 'true' : 'false'; ?>"><?php esc_html_e( '4. Espace Militant (Mobile)', 'cgt-wp-outils' ); ?></a>
				<a href="#updates" class="nav-tab <?php echo 'updates' === $active_tab ? 'nav-tab-active' : ''; ?>" data-cgt-tab="updates" role="tab" aria-selected="<?php echo 'updates' === $active_tab ? 'true' : 'false'; ?>">
					<?php esc_html_e( '5. Mises à jour GitHub', 'cgt-wp-outils' ); ?>
					<?php if ( ! empty( $updater_status['has_update'] ) ) : ?>
						<span style="display:inline-block;margin-left:5px;padding:0 6px;border-radius:999px;background:#d20012;color:#fff;font-size:11px;line-height:18px;">1</span>
					<?php endif; ?>
				</a>
			</nav>

			<form method="post" action="options.php" style="margin-top:20px;">
				<?php settings_fields( 'cgt_outils_settings_group' ); ?>
				<input type="hidden" name="<?php echo esc_attr( CGT_Outils_Plugin::OPTION_SETTINGS ); ?>[_form_submit]" value="1" />
				<input type="hidden" name="cgt_outils_active_tab" value="<?php echo esc_attr( $active_tab ); ?>" />

				<!-- ONGLET 1 : PAGES & INTÉGRATION -->
				<div data-cgt-panel="pages" <?php echo 'pages' !== $active_tab ? 'hidden' : ''; ?>>
					<h2><?php esc_html_e( 'Pages associées & Intégration cgt-wp-theme', 'cgt-wp-outils' ); ?></h2>
					<table class="form-table" role="presentation">
						<?php
						self::render_page_dropdown_row( 'hub_page_id', __( 'Page Hub (/outils/)', 'cgt-wp-outils' ), (int) $settings['hub_page_id'], $all_pages );
						self::render_page_dropdown_row( 'cfeses_page_id', __( 'Page Formation CFESES (/outils/formation-cgt/)', 'cgt-wp-outils' ), (int) $settings['cfeses_page_id'], $all_pages );
						self::render_page_dropdown_row( 'vss_page_id', __( 'Page Espace VSS (/outils/vss/)', 'cgt-wp-outils' ), (int) $settings['vss_page_id'], $all_pages );
						?>
						<tr>
							<th scope="row"><?php esc_html_e( 'Injection automatique via cgt-wp-theme', 'cgt-wp-outils' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( CGT_Outils_Plugin::OPTION_SETTINGS ); ?>[auto_inject_pages]" value="1" <?php checked( ! empty( $settings['auto_inject_pages'] ) ); ?> />
									<?php esc_html_e( 'Injecter automatiquement l\'outil correspondant sur les pages configurées (sans doublon si le shortcode est déjà présent dans le contenu).', 'cgt-wp-outils' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Raccourcis sur la page d\'accueil', 'cgt-wp-outils' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( CGT_Outils_Plugin::OPTION_SETTINGS ); ?>[home_highlight_enabled]" value="1" <?php checked( ! empty( $settings['home_highlight_enabled'] ) ); ?> />
									<?php esc_html_e( 'Afficher les cartes raccourcis CFESES & VSS sur la page d\'accueil via le hook cgt_fha_home_tools_highlight.', 'cgt-wp-outils' ); ?>
								</label>
							</td>
						</tr>
					</table>
					<?php submit_button( __( 'Enregistrer les réglages', 'cgt-wp-outils' ) ); ?>
				</div>

				<!-- ONGLET 2 : PARAMÈTRES CFESES -->
				<div data-cgt-panel="cfeses" <?php echo 'cfeses' !== $active_tab ? 'hidden' : ''; ?>>
					<h2><?php esc_html_e( 'Paramètres du générateur CFESES', 'cgt-wp-outils' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="cgt_cfeses_organism"><?php esc_html_e( 'Organisme agréé par défaut', 'cgt-wp-outils' ); ?></label></th>
							<td>
								<textarea id="cgt_cfeses_organism" name="<?php echo esc_attr( CGT_Outils_Plugin::OPTION_SETTINGS ); ?>[cfeses_organism]" rows="3" class="large-text"><?php echo esc_textarea( (string) $settings['cfeses_organism'] ); ?></textarea>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="cgt_cfeses_city"><?php esc_html_e( 'Ville par défaut (Fait à…)', 'cgt-wp-outils' ); ?></label></th>
							<td>
								<input type="text" id="cgt_cfeses_city" name="<?php echo esc_attr( CGT_Outils_Plugin::OPTION_SETTINGS ); ?>[cfeses_default_city]" value="<?php echo esc_attr( (string) $settings['cfeses_default_city'] ); ?>" class="regular-text" />
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="cgt_cfeses_phone"><?php esc_html_e( 'Téléphone urgence délai dépassé', 'cgt-wp-outils' ); ?></label></th>
							<td>
								<input type="text" id="cgt_cfeses_phone" name="<?php echo esc_attr( CGT_Outils_Plugin::OPTION_SETTINGS ); ?>[cfeses_urgent_phone]" value="<?php echo esc_attr( (string) $settings['cfeses_urgent_phone'] ); ?>" class="regular-text" />
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="cgt_cfeses_url"><?php esc_html_e( 'Lien contact urgence délai dépassé', 'cgt-wp-outils' ); ?></label></th>
							<td>
								<input type="text" id="cgt_cfeses_url" name="<?php echo esc_attr( CGT_Outils_Plugin::OPTION_SETTINGS ); ?>[cfeses_urgent_url]" value="<?php echo esc_attr( (string) $settings['cfeses_urgent_url'] ); ?>" class="regular-text" />
								<p class="description"><?php esc_html_e( 'Ex. /contact/#permanence ou URL complète.', 'cgt-wp-outils' ); ?></p>
							</td>
						</tr>
					</table>
					<?php submit_button( __( 'Enregistrer les réglages', 'cgt-wp-outils' ) ); ?>
				</div>

				<!-- ONGLET 3 : PARAMÈTRES VSS -->
				<div data-cgt-panel="vss" <?php echo 'vss' !== $active_tab ? 'hidden' : ''; ?>>
					<h2><?php esc_html_e( 'Paramètres de sécurité & confidentialité VSS', 'cgt-wp-outils' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="cgt_vss_exit"><?php esc_html_e( 'URL neutre du bouton « Quitter vite »', 'cgt-wp-outils' ); ?></label></th>
							<td>
								<input type="url" id="cgt_vss_exit" name="<?php echo esc_attr( CGT_Outils_Plugin::OPTION_SETTINGS ); ?>[vss_quick_exit_url]" value="<?php echo esc_url( (string) $settings['vss_quick_exit_url'] ); ?>" class="regular-text" />
								<p class="description"><?php esc_html_e( 'Par défaut : https://meteofrance.com (remplace la page dans l\'historique via window.location.replace).', 'cgt-wp-outils' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="cgt_vss_perm"><?php esc_html_e( 'Lien vers la permanence confidentielle UL', 'cgt-wp-outils' ); ?></label></th>
							<td>
								<input type="text" id="cgt_vss_perm" name="<?php echo esc_attr( CGT_Outils_Plugin::OPTION_SETTINGS ); ?>[vss_permanence_url]" value="<?php echo esc_attr( (string) $settings['vss_permanence_url'] ); ?>" class="regular-text" />
								<p class="description"><?php esc_html_e( 'Par défaut : /contact/#permanence', 'cgt-wp-outils' ); ?></p>
							</td>
						</tr>
					</table>
					<?php submit_button( __( 'Enregistrer les réglages', 'cgt-wp-outils' ) ); ?>
				</div>

				<!-- ONGLET 4 : ESPACE MILITANT (APPLI MOBILE) -->
				<div data-cgt-panel="militant" <?php echo 'militant' !== $active_tab ? 'hidden' : ''; ?>>
					<h2><?php esc_html_e( 'Espace Militant (Application Mobile cgt-mobile-app)', 'cgt-wp-outils' ); ?></h2>
					<p class="description">
						<?php esc_html_e( 'Utilisé par POST /wp-json/ul-cgt/v1/verify-militant (protégé par limitation 10 essais / 15 min par IP hashée SHA-256). Le code n\'est jamais conservé ni réaffiché en clair : seul son hash password_hash() est stocké.', 'cgt-wp-outils' ); ?>
					</p>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'État actuel du code', 'cgt-wp-outils' ); ?></th>
							<td>
								<?php if ( ! empty( $secrets['militant_code_hash'] ) ) : ?>
									<span style="color:#15803d; font-weight:700;"><?php esc_html_e( 'Configuré (hashé de façon sécurisée)', 'cgt-wp-outils' ); ?></span>
									<?php if ( ! empty( $secrets['militant_code_updated_at'] ) ) : ?>
										<span style="color:#64748b;"> — <?php echo esc_html( wp_date( 'd/m/Y à H:i', (int) $secrets['militant_code_updated_at'] ) ); ?></span>
									<?php endif; ?>
								<?php else : ?>
									<span style="color:#b45309; font-weight:700;"><?php esc_html_e( 'Aucun code configuré', 'cgt-wp-outils' ); ?></span>
								<?php endif; ?>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="cgt_outils_new_militant_code"><?php esc_html_e( 'Définir un nouveau Code Militant', 'cgt-wp-outils' ); ?></label></th>
							<td>
								<input type="password" id="cgt_outils_new_militant_code" name="cgt_outils_new_militant_code" value="" class="regular-text" autocomplete="new-password" placeholder="<?php esc_attr_e( 'Laisser vide pour conserver le code actuel', 'cgt-wp-outils' ); ?>" />
								<p class="description"><?php esc_html_e( 'Minimum 4 caractères. Lors de la première installation, le code initial est CGT09 : modifiez-le ici quand vous le souhaitez.', 'cgt-wp-outils' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="cgt_militant_topic"><?php esc_html_e( 'Topic Push FCM militant', 'cgt-wp-outils' ); ?></label></th>
							<td>
								<input type="text" id="cgt_militant_topic" name="<?php echo esc_attr( CGT_Outils_Plugin::OPTION_SETTINGS ); ?>[militant_fcm_topic]" value="<?php echo esc_attr( (string) $settings['militant_fcm_topic'] ); ?>" class="regular-text" />
							</td>
						</tr>
					</table>
					<?php submit_button( __( 'Enregistrer les réglages', 'cgt-wp-outils' ) ); ?>
				</div>

				<!-- ONGLET 5 : MISES À JOUR GITHUB & CONSERVATION -->
				<div data-cgt-panel="updates" <?php echo 'updates' !== $active_tab ? 'hidden' : ''; ?>>
					<h2><?php esc_html_e( 'Mises à jour en un clic depuis GitHub', 'cgt-wp-outils' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Dépôt GitHub cible', 'cgt-wp-outils' ); ?></th>
							<td>
								<a href="<?php echo esc_url( CGT_Outils_GitHub_Updater::REPO_URL ); ?>" target="_blank" rel="noopener noreferrer">
									<?php echo esc_html( CGT_Outils_GitHub_Updater::REPO_URL ); ?>
								</a>
								(<?php esc_html_e( 'branche', 'cgt-wp-outils' ); ?> <code>main</code>)
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Version locale installée', 'cgt-wp-outils' ); ?></th>
							<td><code><?php echo esc_html( CGT_OUTILS_VERSION ); ?></code></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Dernière version détectée sur GitHub', 'cgt-wp-outils' ); ?></th>
							<td>
								<?php if ( '' !== (string) $updater_status['remote_version'] ) : ?>
									<code><?php echo esc_html( (string) $updater_status['remote_version'] ); ?></code>
									<?php if ( ! empty( $updater_status['has_update'] ) ) : ?>
										<a href="<?php echo esc_url( (string) $updater_status['upgrade_url'] ); ?>" class="button button-primary" style="margin-left:8px;"><?php esc_html_e( 'Mettre à jour en un clic', 'cgt-wp-outils' ); ?></a>
									<?php endif; ?>
								<?php else : ?>
									<span><?php esc_html_e( 'Non vérifiée récemment', 'cgt-wp-outils' ); ?></span>
								<?php endif; ?>
								<?php if ( ! empty( $updater_status['checked_at'] ) ) : ?>
									<p class="description">
										<?php echo esc_html( sprintf( __( 'Dernière vérification : %s', 'cgt-wp-outils' ), wp_date( 'd/m/Y à H:i', (int) $updater_status['checked_at'] ) ) ); ?>
									</p>
								<?php endif; ?>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="cgt_outils_github_token"><?php esc_html_e( 'GitHub Personal Access Token (optionnel)', 'cgt-wp-outils' ); ?></label></th>
							<td>
								<input type="password" id="cgt_outils_github_token" name="cgt_outils_github_token" value="" class="regular-text" autocomplete="new-password" placeholder="<?php echo ! empty( $updater_status['has_token'] ) ? esc_attr__( 'Token configuré (laisser vide pour conserver)', 'cgt-wp-outils' ) : esc_attr__( 'Uniquement si le dépôt GitHub est privé', 'cgt-wp-outils' ); ?>" />
								<?php if ( ! empty( $updater_status['has_token'] ) ) : ?>
									<p>
										<label>
											<input type="checkbox" name="cgt_outils_clear_github_token" value="1" />
											<?php esc_html_e( 'Supprimer le token GitHub enregistré', 'cgt-wp-outils' ); ?>
										</label>
									</p>
								<?php endif; ?>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Désinstallation', 'cgt-wp-outils' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( CGT_Outils_Plugin::OPTION_SETTINGS ); ?>[delete_data_on_uninstall]" value="1" <?php checked( ! empty( $settings['delete_data_on_uninstall'] ) ); ?> />
									<?php esc_html_e( 'Supprimer définitivement les fiches, l\'annuaire et les réglages si l\'extension est désinstallée (décoché par défaut pour préserver vos données).', 'cgt-wp-outils' ); ?>
								</label>
							</td>
						</tr>
					</table>
					<?php submit_button( __( 'Enregistrer les réglages', 'cgt-wp-outils' ) ); ?>
				</div>
			</form>

			<!-- Actions rapides hors formulaire options.php -->
			<div data-cgt-panel="pages" <?php echo 'pages' !== $active_tab ? 'hidden' : ''; ?> style="margin-top:24px;">
				<hr />
				<h2><?php esc_html_e( 'Assistants non destructifs en 1 clic', 'cgt-wp-outils' ); ?></h2>
				<div style="display:flex; gap:12px; flex-wrap:wrap; margin-top:12px;">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="cgt_outils_create_pages" />
						<?php wp_nonce_field( 'cgt_outils_create_pages' ); ?>
						<button type="submit" class="button button-primary">
							<?php esc_html_e( 'Créer / Vérifier les pages Outils par défaut', 'cgt-wp-outils' ); ?>
						</button>
					</form>

					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="cgt_outils_reimport_annuaire" />
						<?php wp_nonce_field( 'cgt_outils_reimport_annuaire' ); ?>
						<button type="submit" class="button button-secondary">
							<?php esc_html_e( 'Ré-importer les structures Ariège manquantes (sans écraser l\'existant)', 'cgt-wp-outils' ); ?>
						</button>
					</form>
				</div>
			</div>

			<div data-cgt-panel="updates" <?php echo 'updates' !== $active_tab ? 'hidden' : ''; ?> style="margin-top:24px;">
				<hr />
				<a href="<?php echo esc_url( (string) $updater_status['check_settings_url'] ); ?>" class="button button-secondary">
					<?php esc_html_e( 'Vérifier les mises à jour maintenant', 'cgt-wp-outils' ); ?>
				</a>
			</div>
		</div>
		<?php
	}

	/**
	 * Affiche une ligne sélecteur de page WordPress dans l'onglet Pages & Intégration.
	 *
	 * @param array<int, WP_Post> $pages Liste des pages WordPress.
	 */
	private static function render_page_dropdown_row( string $key, string $label, int $selected_id, array $pages ): void {
		$id   = 'cgt_outils_' . $key;
		$name = CGT_Outils_Plugin::OPTION_SETTINGS . '[' . $key . ']';
		?>
		<tr>
			<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
			<td>
				<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>">
					<option value="0"><?php esc_html_e( '— Sélectionner une page —', 'cgt-wp-outils' ); ?></option>
					<?php foreach ( $pages as $page ) : ?>
						<option value="<?php echo esc_attr( (string) $page->ID ); ?>" <?php selected( $selected_id, (int) $page->ID ); ?>>
							<?php echo esc_html( $page->post_title . ' (/' . $page->post_name . '/)' ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</td>
		</tr>
		<?php
	}

	/**
	 * Assainit une URL relative (`/contact/#permanence`) ou absolue (`https://...`).
	 */
	private static function sanitize_relative_or_abs_url( string $raw, string $fallback ): string {
		$clean = trim( $raw );
		if ( '' === $clean ) {
			return $fallback;
		}
		if ( str_starts_with( $clean, '/' ) && ! str_starts_with( $clean, '//' ) ) {
			return sanitize_text_field( $clean );
		}

		$abs = esc_url_raw( $clean );
		return '' !== $abs ? $abs : $fallback;
	}
}
