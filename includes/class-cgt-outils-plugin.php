<?php
/**
 * Orchestrateur singleton de l'extension cgt-wp-outils & intégration cgt-wp-theme.
 *
 * @package CGT_Outils
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CGT_Outils_Plugin {

	public const OPTION_SETTINGS           = 'cgt_outils_settings';
	public const OPTION_SECRETS            = 'cgt_outils_secrets';
	public const OPTION_TIMESTAMPS         = 'cgt_outils_timestamps';
	public const OPTION_PURGED_MILITANT_V1 = 'cgt_outils_purged_militant_secret_v1';

	private static ?self $instance = null;

	/** @var array<string, mixed>|null */
	private static ?array $settings_cache = null;

	/** @var array<string, bool> */
	private static array $rendered_modules = array();

	private static bool $quick_exit_header_rendered = false;

	private bool $initialized = false;

	/**
	 * Retourne l'instance unique de l'orchestrateur.
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Enregistre l'ensemble des modules et hooks WordPress / cgt-wp-theme.
	 */
	public function init(): void {
		if ( $this->initialized ) {
			return;
		}
		$this->initialized = true;

		CGT_Outils_Post_Types::init();
		CGT_Outils_Shortcodes::init();
		CGT_Outils_Rest_Api::init();
		CGT_Outils_GitHub_Updater::init();

		if ( is_admin() ) {
			CGT_Outils_Admin::init();
		}

		// Purge unique et idempotente des anciens secrets/transients Code Militant (délégué à cgt-wp-militant).
		add_action( 'init', array( __CLASS__, 'maybe_purge_legacy_militant_secret' ), 20 );

		// Chargement conditionnel des assets front-end.
		add_action( 'wp_enqueue_scripts', array( $this, 'register_and_maybe_enqueue_assets' ), 20 );

		// Intégration stricte avec les hooks du thème compagnon cgt-wp-theme.
		add_action( 'cgt_fha_before_tool_header', array( $this, 'hook_before_tool_header' ), 10, 1 );
		add_filter( 'cgt_fha_auto_render_child_tools', array( $this, 'hook_auto_render_child_tools' ), 10, 2 );
		add_action( 'cgt_fha_after_tool_content', array( $this, 'hook_after_tool_content' ), 10, 1 );
		add_action( 'cgt_fha_after_page_content', array( $this, 'hook_after_page_content' ), 10, 1 );
		add_action( 'cgt_fha_after_tool_wrapper', array( $this, 'hook_after_tool_wrapper' ), 10, 1 );
		add_action( 'cgt_fha_home_tools_highlight', array( $this, 'hook_home_tools_highlight' ), 10 );

		// Suivi des horodatages pour /wp-json/ul-cgt/v1/sync-manifest.
		add_action( 'save_post_' . CGT_Outils_Post_Types::CPT_RESSOURCE, array( __CLASS__, 'on_ressource_changed' ), 20 );
		add_action( 'save_post_' . CGT_Outils_Post_Types::CPT_ANNUAIRE, array( __CLASS__, 'on_annuaire_changed' ), 20 );
		add_action( 'trashed_post', array( __CLASS__, 'on_post_status_mutated' ), 20 );
		add_action( 'untrashed_post', array( __CLASS__, 'on_post_status_mutated' ), 20 );
		add_action( 'before_delete_post', array( __CLASS__, 'on_post_status_mutated' ), 20 );
		add_action( 'created_term', array( __CLASS__, 'on_term_changed' ), 20, 3 );
		add_action( 'edited_term', array( __CLASS__, 'on_term_changed' ), 20, 3 );
		add_action( 'delete_term', array( __CLASS__, 'on_term_changed' ), 20, 3 );
		add_action( 'update_option_cgt_fha_options', array( __CLASS__, 'on_ul_info_changed' ), 20 );
		add_action( 'update_option_' . self::OPTION_SETTINGS, array( __CLASS__, 'on_settings_changed' ), 20 );
	}

	/**
	 * Valeurs par défaut complètes des réglages de l'extension.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_default_settings(): array {
		return array(
			'hub_page_id'              => 0,
			'cfeses_page_id'           => 0,
			'vss_page_id'              => 0,
			'auto_inject_pages'        => 1,
			'home_highlight_enabled'   => 0,
			'cfeses_organism'          => "La Formation Syndicale CGT (organisme agréé par arrêté ministériel) — stage organisé par l'Union Locale CGT Foix Haute-Ariège / UD CGT 09",
			'cfeses_default_city'      => 'Foix',
			'cfeses_urgent_phone'      => '07 60 49 64 69',
			'cfeses_urgent_url'        => '/contact/#permanence',
			'vss_quick_exit_url'       => 'https://meteofrance.com',
			'vss_permanence_url'       => '/contact/#permanence',
			'militant_fcm_topic'       => 'syndique',
			'delete_data_on_uninstall' => 0,
		);
	}

	/**
	 * Retourne les réglages fusionnés avec les valeurs par défaut via wp_parse_args().
	 *
	 * @param bool $fresh Force la relecture en base de données.
	 * @return array<string, mixed>
	 */
	public static function get_settings( bool $fresh = false ): array {
		if ( null !== self::$settings_cache && ! $fresh ) {
			return self::$settings_cache;
		}

		$saved = get_option( self::OPTION_SETTINGS, array() );
		$saved = is_array( $saved ) ? $saved : array();

		self::$settings_cache = wp_parse_args( $saved, self::get_default_settings() );
		return self::$settings_cache;
	}

	/**
	 * Retourne une clé précise des réglages.
	 */
	public static function get_setting( string $key, mixed $fallback = '' ): mixed {
		$settings = self::get_settings();
		return array_key_exists( $key, $settings ) ? $settings[ $key ] : $fallback;
	}

	/**
	 * Met à jour partiellement les réglages sans jamais écraser les autres clés.
	 *
	 * @param array<string, mixed> $partial Clés à fusionner.
	 */
	public static function update_settings_partial( array $partial ): void {
		$current = self::get_settings( true );
		$merged  = array_merge( $current, $partial );
		update_option( self::OPTION_SETTINGS, $merged, true );
		self::$settings_cache = wp_parse_args( $merged, self::get_default_settings() );
	}

	/**
	 * Lit les secrets non-autoloadés (token GitHub optionnel).
	 *
	 * @return array<string, mixed>
	 */
	public static function get_secrets(): array {
		$secrets = get_option( self::OPTION_SECRETS, array() );
		$secrets = is_array( $secrets ) ? $secrets : array();

		return wp_parse_args(
			$secrets,
			array(
				'github_token' => '',
			)
		);
	}

	/**
	 * Enregistre les secrets avec autoload=false pour les performances.
	 *
	 * @param array<string, mixed> $partial Clés à mettre à jour.
	 */
	public static function update_secrets( array $partial ): void {
		$current = self::get_secrets();
		$merged  = array_merge( $current, $partial );
		update_option( self::OPTION_SECRETS, $merged, false );
	}

	/**
	 * Indique de façon défensive si l'extension compagnon `cgt-wp-militant` est active et prête.
	 */
	public static function is_militant_plugin_active(): bool {
		return function_exists( 'cgt_militant_is_active' ) && true === cgt_militant_is_active();
	}

	/**
	 * Indique de façon Fail-Closed si le visiteur dispose d'une session militante valide.
	 */
	public static function is_militant_unlocked(): bool {
		return function_exists( 'cgt_militant_is_unlocked' ) && true === cgt_militant_is_unlocked();
	}

	/**
	 * Purge unique et idempotente des reliquats d'ancien Code Militant en base
	 * (sans jamais toucher au token GitHub ni aux autres réglages).
	 */
	public static function maybe_purge_legacy_militant_secret(): void {
		if ( get_option( self::OPTION_PURGED_MILITANT_V1 ) ) {
			return;
		}

		$secrets = get_option( self::OPTION_SECRETS, null );
		if ( is_array( $secrets ) ) {
			$had_legacy_secret = array_key_exists( 'militant_code_hash', $secrets )
				|| array_key_exists( 'militant_code_updated_at', $secrets )
				|| array_key_exists( 'militant_code', $secrets );

			if ( $had_legacy_secret ) {
				unset(
					$secrets['militant_code_hash'],
					$secrets['militant_code_updated_at'],
					$secrets['militant_code']
				);
				update_option( self::OPTION_SECRETS, $secrets, false );
			}
		}

		$settings = get_option( self::OPTION_SETTINGS, null );
		if ( is_array( $settings ) ) {
			$had_legacy_setting = array_key_exists( 'militant_code_hash', $settings )
				|| array_key_exists( 'militant_code', $settings )
				|| array_key_exists( 'espace_militant_hash', $settings );

			if ( $had_legacy_setting ) {
				unset(
					$settings['militant_code_hash'],
					$settings['militant_code'],
					$settings['espace_militant_hash']
				);
				update_option( self::OPTION_SETTINGS, $settings, true );
				self::$settings_cache = null;
			}
		}

		global $wpdb;
		if ( isset( $wpdb ) && is_object( $wpdb ) && isset( $wpdb->options ) ) {
			$wpdb->query(
				$wpdb->prepare(
					"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
					$wpdb->esc_like( '_transient_cgt_outils_rl_mil_' ) . '%',
					$wpdb->esc_like( '_transient_timeout_cgt_outils_rl_mil_' ) . '%'
				)
			);
		}

		update_option( self::OPTION_PURGED_MILITANT_V1, time(), true );
	}

	/**
	 * Initialise l'état par défaut non destructif (horodatages de synchro mobile).
	 */
	public static function ensure_initial_state(): void {
		$now        = time();
		$timestamps = get_option( self::OPTION_TIMESTAMPS, false );
		if ( ! is_array( $timestamps ) ) {
			update_option(
				self::OPTION_TIMESTAMPS,
				array(
					'last_livret_update'   => $now,
					'last_ul_info_update'  => $now,
					'last_annuaire_update' => $now,
					'last_outils_update'   => $now,
				),
				false
			);
		}
	}

	/**
	 * Retourne les horodatages UNIX de synchronisation mobile.
	 *
	 * @return array<string, int>
	 */
	public static function get_timestamps(): array {
		$now   = time();
		$saved = get_option( self::OPTION_TIMESTAMPS, array() );
		$saved = is_array( $saved ) ? $saved : array();

		$agenda_raw = get_option( 'cgt_cal_last_changed', 0 );
		$agenda_ts  = is_numeric( $agenda_raw ) && (float) $agenda_raw > 0
			? (int) floor( (float) $agenda_raw )
			: (int) ( $saved['last_outils_update'] ?? $now );

		return array(
			'last_livret_update'   => (int) ( $saved['last_livret_update'] ?? $now ),
			'last_ul_info_update'  => (int) ( $saved['last_ul_info_update'] ?? $now ),
			'last_agenda_update'   => $agenda_ts,
			'last_annuaire_update' => (int) ( $saved['last_annuaire_update'] ?? $now ),
			'last_outils_update'   => (int) ( $saved['last_outils_update'] ?? $now ),
		);
	}

	/**
	 * Met à jour un ou plusieurs horodatages de synchronisation mobile.
	 *
	 * @param array<int, string> $keys Clés à rafraîchir.
	 */
	public static function bump_timestamp( array $keys ): void {
		$saved = get_option( self::OPTION_TIMESTAMPS, array() );
		$saved = is_array( $saved ) ? $saved : array();
		$now   = time();

		foreach ( $keys as $key ) {
			$saved[ $key ] = $now;
		}

		update_option( self::OPTION_TIMESTAMPS, $saved, false );
	}

	/**
	 * Retourne les coordonnées unifiées de l'UL CGT Foix Haute-Ariège
	 * en s'appuyant sur `cgt-wp-theme` (`cgt_fha_options`) avec repli autonome.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_ul_info(): array {
		$theme_opts = array();
		if ( function_exists( 'cgt_fha_get_options' ) ) {
			$raw = cgt_fha_get_options();
			if ( is_array( $raw ) ) {
				$theme_opts = $raw;
			}
		} else {
			$raw = get_option( 'cgt_fha_options', array() );
			if ( is_array( $raw ) ) {
				$theme_opts = $raw;
			}
		}

		$settings      = self::get_settings();
		$phone_display = trim( (string) ( $theme_opts['phone'] ?? '' ) );
		if ( '' === $phone_display ) {
			$phone_display = '07 60 49 64 69';
		}
		$phone_tel = preg_replace( '/[^0-9+]/', '', $phone_display ) ?: '0760496469';

		$email = sanitize_email( (string) ( $theme_opts['email'] ?? '' ) );
		if ( '' === $email ) {
			$email = 'union-locale@cgt-fha.fr';
		}

		$address = trim( (string) ( $theme_opts['address'] ?? '' ) );
		if ( '' === $address ) {
			$address = "Espace Sabart, 10 Avenue de l'Ayroule, 09400 Tarascon-sur-Ariège";
		}

		$hours = trim( (string) ( $theme_opts['hours'] ?? '' ) );
		if ( '' === $hours ) {
			$hours = "Permanences d'accueil et juridiques : Mardi et Jeudi de 9h30 à 12h30, et sur rendez-vous.";
		}

		$contact_url = trim( (string) ( $theme_opts['contact_url'] ?? '' ) );
		if ( '' === $contact_url ) {
			$contact_url = home_url( '/contact/' );
		}

		$permanence_url = self::resolve_site_url( (string) $settings['vss_permanence_url'], '/contact/#permanence' );
		$facebook_url   = trim( (string) ( $theme_opts['facebook_url'] ?? 'https://www.facebook.com/profile.php?id=61552410568856' ) );

		$opening_hours = array_values(
			array_filter(
				array_map( 'trim', preg_split( '/\r\n|\r|\n/', $hours ) ?: array() )
			)
		);
		if ( empty( $opening_hours ) ) {
			$opening_hours = array( $hours );
		}

		return array(
			'name'                    => 'Union Locale CGT Foix Haute-Ariège',
			'address'                 => $address,
			'gps_query'               => $address,
			'phone'                   => $phone_tel,
			'phone_display'           => $phone_display,
			'emergency_phone'         => $phone_tel,
			'emergency_phone_display' => $phone_display,
			'email'                   => $email,
			'permanence_email'        => 'permanence@cgt-fha.fr',
			'opening_hours'           => $opening_hours,
			'legal_permanences'       => $hours,
			'facebook_url'            => $facebook_url,
			'contact_url'             => $contact_url,
			'permanence_url'          => $permanence_url,
			'website'                 => home_url( '/' ),
		);
	}

	/**
	 * Résout une URL interne relative ou absolue proprement.
	 */
	public static function resolve_site_url( string $url, string $default_path = '/' ): string {
		$clean = trim( $url );
		if ( '' === $clean ) {
			return home_url( $default_path );
		}
		if ( str_starts_with( $clean, 'http://' ) || str_starts_with( $clean, 'https://' ) ) {
			return esc_url_raw( $clean );
		}
		if ( str_starts_with( $clean, '/' ) ) {
			return home_url( $clean );
		}

		return home_url( '/' . ltrim( $clean, '/' ) );
	}

	/**
	 * Retourne l'URL d'une page outil configurée (Hub, CFESES, VSS) avec repli sur le slug standard.
	 */
	public static function get_tool_page_url( string $tool ): string {
		$settings = self::get_settings();
		$map      = array(
			'hub'    => array( 'key' => 'hub_page_id', 'fallback' => '/outils/' ),
			'cfeses' => array( 'key' => 'cfeses_page_id', 'fallback' => '/outils/formation-cgt/' ),
			'vss'    => array( 'key' => 'vss_page_id', 'fallback' => '/outils/vss/' ),
		);

		if ( ! isset( $map[ $tool ] ) ) {
			return home_url( '/outils/' );
		}

		$page_id = (int) ( $settings[ $map[ $tool ]['key'] ] ?? 0 );
		if ( $page_id > 0 && 'publish' === get_post_status( $page_id ) ) {
			$permalink = get_permalink( $page_id );
			if ( is_string( $permalink ) && '' !== $permalink ) {
				return $permalink;
			}
		}

		return home_url( $map[ $tool ]['fallback'] );
	}

	/**
	 * Retourne une icône SVG inline accessible (hérite de cgt_fha_render_icon si disponible).
	 */
	public static function icon( string $name, int $size = 20 ): string {
		if ( function_exists( 'cgt_fha_render_icon' ) ) {
			$rendered = (string) cgt_fha_render_icon( $name, $size );
			if ( '' !== $rendered ) {
				return $rendered;
			}
		}

		$s     = max( 12, min( 64, $size ) );
		$paths = array(
			'phone'          => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>',
			'mail'           => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
			'map-pin'        => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
			'shield'         => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
			'book'           => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
			'file-text'      => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
			'download'       => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
			'alert-triangle' => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
			'info'           => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>',
			'lock'           => '<rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
			'external-link'  => '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>',
			'arrow-right'    => '<line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>',
			'check'          => '<polyline points="20 6 9 17 4 12"/>',
			'clock'          => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
			'printer'        => '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
			'copy'           => '<rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
		);

		$path = $paths[ $name ] ?? $paths['info'];

		return sprintf(
			'<svg width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%2$s</svg>',
			$s,
			$path
		);
	}

	/**
	 * Enregistre les assets front-end et ne les charge que sur les pages concernées.
	 */
	public function register_and_maybe_enqueue_assets(): void {
		wp_register_style(
			'cgt-outils',
			CGT_OUTILS_URL . 'assets/css/cgt-outils.css',
			array(),
			CGT_OUTILS_VERSION
		);

		wp_register_script(
			'cgt-outils-cfeses',
			CGT_OUTILS_URL . 'assets/js/cgt-outils-cfeses.js',
			array(),
			CGT_OUTILS_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		wp_register_script(
			'cgt-outils-vss',
			CGT_OUTILS_URL . 'assets/js/cgt-outils-vss.js',
			array(),
			CGT_OUTILS_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		if ( ! is_singular() ) {
			return;
		}

		$post = get_queried_object();
		if ( ! $post instanceof WP_Post ) {
			return;
		}

		$settings = self::get_settings();
		$post_id  = (int) $post->ID;
		$content  = (string) $post->post_content;

		$is_hub    = ( $post_id === (int) $settings['hub_page_id'] && $post_id > 0 ) || has_shortcode( $content, 'cgt_outils_hub' );
		$is_cfeses = ( $post_id === (int) $settings['cfeses_page_id'] && $post_id > 0 ) || has_shortcode( $content, 'cgt_outil_cfeses' );
		$is_vss    = ( $post_id === (int) $settings['vss_page_id'] && $post_id > 0 ) || has_shortcode( $content, 'cgt_outil_vss' );
		$is_dir    = has_shortcode( $content, 'cgt_annuaire' );
		$is_res    = has_shortcode( $content, 'cgt_ressources' );

		if ( $is_hub || $is_cfeses || $is_vss || $is_dir || $is_res ) {
			wp_enqueue_style( 'cgt-outils' );
		}

		if ( $is_cfeses ) {
			wp_enqueue_script( 'cgt-outils-cfeses' );
		}

		if ( $is_vss || $is_dir || $is_hub || $is_res ) {
			wp_enqueue_script( 'cgt-outils-vss' );
		}
	}

	/**
	 * Marque un module comme déjà rendu durant cette requête (anti-doublon).
	 */
	public static function mark_module_rendered( string $module ): void {
		self::$rendered_modules[ $module ] = true;
	}

	/**
	 * Indique si un module a déjà été rendu durant cette requête.
	 */
	public static function is_module_rendered( string $module ): bool {
		return ! empty( self::$rendered_modules[ $module ] );
	}

	/**
	 * Indique si la barre d'en-tête « Quitter vite » a déjà été injectée par cgt_fha_before_tool_header.
	 */
	public static function is_quick_exit_header_rendered(): bool {
		return self::$quick_exit_header_rendered;
	}

	/**
	 * Hook `cgt_fha_before_tool_header` : injecte la barre de sortie rapide sur la page VSS.
	 */
	public function hook_before_tool_header( int $page_id ): void {
		if ( ! $this->is_vss_page( $page_id ) ) {
			return;
		}

		wp_enqueue_style( 'cgt-outils' );
		wp_enqueue_script( 'cgt-outils-vss' );

		$quick_exit_url = esc_url( (string) self::get_setting( 'vss_quick_exit_url', 'https://meteofrance.com' ) );
		if ( '' === $quick_exit_url ) {
			$quick_exit_url = 'https://meteofrance.com';
		}

		self::$quick_exit_header_rendered = true;
		?>
		<div class="cgt-vss-top-guard cgt-no-print" role="region" aria-label="<?php esc_attr_e( 'Sortie rapide de sécurité', 'cgt-wp-outils' ); ?>">
			<div class="cgt-container cgt-vss-top-guard__inner">
				<span class="cgt-vss-top-guard__note">
					<?php echo self::icon( 'lock', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php esc_html_e( 'Navigation confidentielle — Appuyez deux fois sur Échap ou cliquez ci-contre pour quitter immédiatement.', 'cgt-wp-outils' ); ?></span>
				</span>
				<button
					type="button"
					class="cgt-quick-exit"
					data-cgt-quick-exit="<?php echo esc_attr( $quick_exit_url ); ?>"
				>
					<?php esc_html_e( 'Quitter vite (Échap × 2)', 'cgt-wp-outils' ); ?>
				</button>
			</div>
		</div>
		<?php
	}

	/**
	 * Filtre `cgt_fha_auto_render_child_tools` : désactive la grille automatique du thème
	 * sur la page Hub `/outils/` gérée par `[cgt_outils_hub]`.
	 */
	public function hook_auto_render_child_tools( bool $enabled, int $page_id ): bool {
		if ( $this->is_hub_page( $page_id ) ) {
			return false;
		}

		return $enabled;
	}

	/**
	 * Hook `cgt_fha_after_tool_content` : injecte automatiquement le module configuré
	 * uniquement si son shortcode n'a pas déjà été rendu dans `the_content()`.
	 */
	public function hook_after_tool_content( int $page_id ): void {
		if ( empty( self::get_setting( 'auto_inject_pages', 1 ) ) ) {
			return;
		}

		$this->maybe_auto_inject_for_page( $page_id );
	}

	/**
	 * Hook `cgt_fha_after_page_content` (repli si la page utilise `page.php` au lieu de `template-outil.php`).
	 */
	public function hook_after_page_content( string $page_slug ): void {
		if ( empty( self::get_setting( 'auto_inject_pages', 1 ) ) ) {
			return;
		}

		$page_id = (int) get_queried_object_id();
		if ( $page_id <= 0 ) {
			return;
		}

		$this->maybe_auto_inject_for_page( $page_id );
	}

	/**
	 * Hook `cgt_fha_after_tool_wrapper` : bandeau d'orientation sobre en bas des pages outils CFESES et VSS.
	 */
	public function hook_after_tool_wrapper( int $page_id ): void {
		if ( ! $this->is_cfeses_page( $page_id ) && ! $this->is_vss_page( $page_id ) ) {
			return;
		}

		$ul_info = self::get_ul_info();
		$hub_url = self::get_tool_page_url( 'hub' );
		?>
		<section class="cgt-tool-footer-band cgt-no-print" aria-label="<?php esc_attr_e( 'Accompagnement Union Locale CGT', 'cgt-wp-outils' ); ?>">
			<div class="cgt-container cgt-tool-footer-band__inner">
				<div>
					<h2 class="cgt-tool-footer-band__title"><?php esc_html_e( "Besoin d'un échange confidentiel avec l'Union Locale CGT ?", 'cgt-wp-outils' ); ?></h2>
					<p class="cgt-tool-footer-band__desc">
						<?php
						echo esc_html(
							sprintf(
								/* translators: 1: UL address, 2: UL phone */
								__( '%1$s — Permanence téléphonique : %2$s', 'cgt-wp-outils' ),
								(string) $ul_info['address'],
								(string) $ul_info['phone_display']
							)
						);
						?>
					</p>
				</div>
				<div class="cgt-tool-footer-band__actions">
					<a href="<?php echo esc_url( (string) $ul_info['permanence_url'] ); ?>" class="cgt-btn cgt-btn--primary">
						<?php esc_html_e( 'Contacter la permanence', 'cgt-wp-outils' ); ?>
					</a>
					<a href="<?php echo esc_url( $hub_url ); ?>" class="cgt-btn cgt-btn--subtle">
						<?php esc_html_e( 'Tous les outils CGT', 'cgt-wp-outils' ); ?>
					</a>
				</div>
			</div>
		</section>
		<?php
	}

	/**
	 * Hook `cgt_fha_home_tools_highlight` : raccourcis optionnels sur la page d'accueil du thème.
	 */
	public function hook_home_tools_highlight(): void {
		if ( empty( self::get_setting( 'home_highlight_enabled', 0 ) ) ) {
			return;
		}

		wp_enqueue_style( 'cgt-outils' );
		$cfeses_url = self::get_tool_page_url( 'cfeses' );
		$vss_url    = self::get_tool_page_url( 'vss' );
		$hub_url    = self::get_tool_page_url( 'hub' );
		?>
		<div class="cgt-home-tools-strip">
			<div class="cgt-tools-grid cgt-tools-grid--2cols">
				<article class="cgt-tool-card">
					<span class="cgt-badge cgt-badge--red"><?php esc_html_e( 'Générateur en ligne', 'cgt-wp-outils' ); ?></span>
					<h3 class="cgt-tool-card__title">
						<a href="<?php echo esc_url( $cfeses_url ); ?>"><?php esc_html_e( 'Demande de congé formation (CFESES)', 'cgt-wp-outils' ); ?></a>
					</h3>
					<p class="cgt-tool-card__desc"><?php esc_html_e( 'Générez votre courrier officiel (Privé, FPE, FPT, FPH) avec vérification du délai J-30, 100 % côté navigateur.', 'cgt-wp-outils' ); ?></p>
					<div class="cgt-tool-card__footer">
						<a href="<?php echo esc_url( $cfeses_url ); ?>" class="cgt-btn cgt-btn--subtle"><?php esc_html_e( 'Préparer ma demande →', 'cgt-wp-outils' ); ?></a>
					</div>
				</article>
				<article class="cgt-tool-card">
					<span class="cgt-badge cgt-badge--dark"><?php esc_html_e( 'Anonyme & Confidentiel', 'cgt-wp-outils' ); ?></span>
					<h3 class="cgt-tool-card__title">
						<a href="<?php echo esc_url( $vss_url ); ?>"><?php esc_html_e( 'Violences sexistes et sexuelles (VSS) & Annuaire 09', 'cgt-wp-outils' ); ?></a>
					</h3>
					<p class="cgt-tool-card__desc"><?php esc_html_e( "Assistant d'orientation anonyme (victime, témoin, élu·e), numéros d'urgence et associations locales en Ariège.", 'cgt-wp-outils' ); ?></p>
					<div class="cgt-tool-card__footer">
						<a href="<?php echo esc_url( $vss_url ); ?>" class="cgt-btn cgt-btn--subtle"><?php esc_html_e( "Accéder à l'espace VSS →", 'cgt-wp-outils' ); ?></a>
					</div>
				</article>
			</div>
			<p class="cgt-home-tools-strip__more">
				<a href="<?php echo esc_url( $hub_url ); ?>"><?php esc_html_e( 'Découvrir toute la boîte à outils & guides PDF →', 'cgt-wp-outils' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Injecte un module configuré s'il n'est pas déjà présent par shortcode.
	 */
	private function maybe_auto_inject_for_page( int $page_id ): void {
		$settings    = self::get_settings();
		$raw_content = (string) get_post_field( 'post_content', $page_id );

		if (
			$page_id > 0
			&& $page_id === (int) $settings['hub_page_id']
			&& ! self::is_module_rendered( 'hub' )
			&& ! has_shortcode( $raw_content, 'cgt_outils_hub' )
		) {
			echo CGT_Outils_Shortcodes::render_hub( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			return;
		}

		if (
			$page_id > 0
			&& $page_id === (int) $settings['cfeses_page_id']
			&& ! self::is_module_rendered( 'cfeses' )
			&& ! has_shortcode( $raw_content, 'cgt_outil_cfeses' )
		) {
			echo CGT_Outils_Shortcodes::render_cfeses( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			return;
		}

		if (
			$page_id > 0
			&& $page_id === (int) $settings['vss_page_id']
			&& ! self::is_module_rendered( 'vss' )
			&& ! has_shortcode( $raw_content, 'cgt_outil_vss' )
		) {
			echo CGT_Outils_Shortcodes::render_vss( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	private function is_hub_page( int $page_id ): bool {
		if ( $page_id <= 0 ) {
			return false;
		}
		if ( $page_id === (int) self::get_setting( 'hub_page_id', 0 ) ) {
			return true;
		}
		return has_shortcode( (string) get_post_field( 'post_content', $page_id ), 'cgt_outils_hub' );
	}

	private function is_cfeses_page( int $page_id ): bool {
		if ( $page_id <= 0 ) {
			return false;
		}
		if ( $page_id === (int) self::get_setting( 'cfeses_page_id', 0 ) ) {
			return true;
		}
		return has_shortcode( (string) get_post_field( 'post_content', $page_id ), 'cgt_outil_cfeses' );
	}

	private function is_vss_page( int $page_id ): bool {
		if ( $page_id <= 0 ) {
			return false;
		}
		if ( $page_id === (int) self::get_setting( 'vss_page_id', 0 ) ) {
			return true;
		}
		return has_shortcode( (string) get_post_field( 'post_content', $page_id ), 'cgt_outil_vss' );
	}

	/**
	 * Callbacks de mise à jour des horodatages pour l'API Mobile.
	 */
	public static function on_ressource_changed( int $post_id ): void {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		self::bump_timestamp( array( 'last_livret_update' ) );
	}

	public static function on_annuaire_changed( int $post_id ): void {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		self::bump_timestamp( array( 'last_annuaire_update', 'last_livret_update' ) );
	}

	public static function on_post_status_mutated( int $post_id ): void {
		$post_type = get_post_type( $post_id );
		if ( CGT_Outils_Post_Types::CPT_RESSOURCE === $post_type ) {
			self::bump_timestamp( array( 'last_livret_update' ) );
		} elseif ( CGT_Outils_Post_Types::CPT_ANNUAIRE === $post_type ) {
			self::bump_timestamp( array( 'last_annuaire_update', 'last_livret_update' ) );
		}
	}

	public static function on_term_changed( int $term_id, int $tt_id, string $taxonomy ): void {
		if ( CGT_Outils_Post_Types::TAX_RESSOURCE_THEME === $taxonomy ) {
			self::bump_timestamp( array( 'last_livret_update' ) );
		} elseif (
			CGT_Outils_Post_Types::TAX_ANNUAIRE_THEME === $taxonomy
			|| CGT_Outils_Post_Types::TAX_ANNUAIRE_VILLE === $taxonomy
		) {
			self::bump_timestamp( array( 'last_annuaire_update', 'last_livret_update' ) );
		}
	}

	public static function on_ul_info_changed(): void {
		self::bump_timestamp( array( 'last_ul_info_update' ) );
	}

	public static function on_settings_changed(): void {
		self::$settings_cache = null;
		self::bump_timestamp( array( 'last_outils_update', 'last_ul_info_update' ) );
	}
}
