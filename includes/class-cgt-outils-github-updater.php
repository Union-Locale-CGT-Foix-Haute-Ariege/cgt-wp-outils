<?php
/**
 * Mise à jour native WordPress en un clic depuis GitHub (branche `main`).
 *
 * - Dépôt cible : https://github.com/Union-Locale-CGT-Foix-Haute-Ariege/cgt-wp-outils
 * - Lecture de version : https://raw.githubusercontent.com/Union-Locale-CGT-Foix-Haute-Ariege/cgt-wp-outils/main/cgt-wp-outils.php
 * - Archive ZIP : https://github.com/Union-Locale-CGT-Foix-Haute-Ariege/cgt-wp-outils/archive/refs/heads/main.zip
 * - Renommage propre de `cgt-wp-outils-main/` vers le dossier actif de l'extension via `upgrader_source_selection`.
 * - Support optionnel d'un GitHub Personal Access Token (dépôt privé) injecté uniquement sur le dépôt cible.
 *
 * @package CGT_Outils
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CGT_Outils_GitHub_Updater {

	public const REPO_OWNER        = 'Union-Locale-CGT-Foix-Haute-Ariege';
	public const REPO_NAME         = 'cgt-wp-outils';
	public const REPO_BRANCH       = 'main';
	public const REPO_HOST         = 'github.com';
	public const REPO_URL          = 'https://github.com/Union-Locale-CGT-Foix-Haute-Ariege/cgt-wp-outils';
	public const RAW_MAIN_FILE_URL = 'https://raw.githubusercontent.com/Union-Locale-CGT-Foix-Haute-Ariege/cgt-wp-outils/main/cgt-wp-outils.php';
	public const ZIP_DOWNLOAD_URL  = 'https://github.com/Union-Locale-CGT-Foix-Haute-Ariege/cgt-wp-outils/archive/refs/heads/main.zip';

	public const TRANSIENT_CHECK   = 'cgt_outils_github_update_check';
	public const TRANSIENT_ERROR   = 'cgt_outils_github_update_error';
	public const OPTION_LAST_CHECK = 'cgt_outils_github_last_check';
	public const CACHE_TTL         = 6 * HOUR_IN_SECONDS;
	public const ERROR_TTL         = 20 * MINUTE_IN_SECONDS;

	private static bool $fetched_this_request = false;

	/** @var array<string, mixed>|null */
	private static ?array $runtime_data = null;

	/**
	 * Enregistre les hooks natifs WordPress de mise à jour d'extension.
	 */
	public static function init(): void {
		add_filter( 'update_plugins_' . self::REPO_HOST, array( __CLASS__, 'filter_update_uri' ), 10, 4 );
		add_filter( 'pre_set_site_transient_update_plugins', array( __CLASS__, 'check_for_update' ), 10, 1 );
		add_filter( 'site_transient_update_plugins', array( __CLASS__, 'inject_cached_update' ), 10, 1 );
		add_filter( 'plugins_api', array( __CLASS__, 'plugin_info' ), 20, 3 );
		add_filter( 'upgrader_source_selection', array( __CLASS__, 'fix_extracted_folder_name' ), 10, 4 );
		add_action( 'upgrader_process_complete', array( __CLASS__, 'purge_version_cache' ), 10, 2 );
		add_action( 'load-update-core.php', array( __CLASS__, 'maybe_bypass_core_throttle' ), 1 );
		add_filter( 'http_request_args', array( __CLASS__, 'maybe_inject_github_auth_header' ), 10, 2 );
		add_action( 'admin_post_cgt_outils_check_update', array( __CLASS__, 'handle_manual_check' ) );
		add_filter( 'plugin_action_links_' . CGT_OUTILS_BASENAME, array( __CLASS__, 'add_plugin_action_links' ) );
		add_action( 'admin_notices', array( __CLASS__, 'render_manual_check_notice' ) );
	}

	/**
	 * Support natif de l'en-tête WordPress 5.8+ `Update URI` (strictement filtré sur CGT_OUTILS_BASENAME).
	 *
	 * @param mixed $update      Réponse courante.
	 * @param mixed $plugin_data En-têtes du plugin.
	 * @param mixed $plugin_file Basename du plugin.
	 * @param mixed $locales     Locales.
	 * @return mixed
	 */
	public static function filter_update_uri( mixed $update, mixed $plugin_data, mixed $plugin_file, mixed $locales = array() ): mixed {
		if ( (string) $plugin_file !== CGT_OUTILS_BASENAME ) {
			return $update;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$force = ! empty( $_GET['force-check'] );
		$data  = self::get_remote_version_data( $force );
		if ( null === $data || '' === (string) ( $data['version'] ?? '' ) ) {
			return $update;
		}

		return array(
			'id'           => self::REPO_URL,
			'slug'         => self::get_plugin_slug(),
			'plugin'       => CGT_OUTILS_BASENAME,
			'version'      => (string) $data['version'],
			'new_version'  => (string) $data['version'],
			'url'          => self::REPO_URL,
			'package'      => self::ZIP_DOWNLOAD_URL,
			'requires'     => '6.4',
			'tested'       => '6.9',
			'requires_php' => '8.3',
		);
	}

	/**
	 * Hook `pre_set_site_transient_update_plugins` : injecte la mise à jour détectée.
	 */
	public static function check_for_update( mixed $transient ): mixed {
		if ( ! is_object( $transient ) ) {
			return $transient;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$force = ! empty( $_GET['force-check'] );
		$data  = self::get_remote_version_data( $force );
		if ( null === $data || '' === (string) ( $data['version'] ?? '' ) ) {
			return $transient;
		}

		return self::apply_data_to_transient( $transient, $data );
	}

	/**
	 * Hook `site_transient_update_plugins` : lecture cache seul (zéro requête HTTP bloquante).
	 */
	public static function inject_cached_update( mixed $transient ): mixed {
		if ( ! is_object( $transient ) ) {
			return $transient;
		}

		$cached = get_transient( self::TRANSIENT_CHECK );
		if ( ! is_array( $cached ) || empty( $cached['version'] ) || ! is_string( $cached['version'] ) ) {
			return $transient;
		}

		return self::apply_data_to_transient( $transient, $cached );
	}

	/**
	 * Hook `plugins_api` : alimente la fenêtre modale « Afficher les détails de la version ».
	 */
	public static function plugin_info( mixed $result, mixed $action = '', mixed $args = null ): mixed {
		if ( 'plugin_information' !== $action || ! is_object( $args ) ) {
			return $result;
		}

		$plugin_slug = self::get_plugin_slug();
		$req_slug    = isset( $args->slug ) ? (string) $args->slug : '';
		if ( '' === $req_slug || ! in_array( $req_slug, array( $plugin_slug, self::REPO_NAME ), true ) ) {
			return $result;
		}

		$data    = self::get_remote_version_data( false );
		$version = ( is_array( $data ) && ! empty( $data['version'] ) ) ? (string) $data['version'] : CGT_OUTILS_VERSION;

		return (object) array(
			'name'          => 'CGT Foix Haute-Ariège — Boîte à Outils, VSS & Annuaire',
			'slug'          => $plugin_slug,
			'version'       => $version,
			'author'        => '<a href="https://cgt-fha.fr/">Union Locale CGT Foix Haute-Ariège</a>',
			'homepage'      => self::REPO_URL,
			'requires'      => '6.4',
			'tested'        => '6.9',
			'requires_php'  => '8.3',
			'download_link' => self::ZIP_DOWNLOAD_URL,
			'trunk'         => self::ZIP_DOWNLOAD_URL,
			'sections'      => array(
				'description'  => '<p>Boîte à outils syndicale interactive de l\'Union Locale CGT Foix Haute-Ariège : générateur de demande de congé formation CFESES (100 % navigateur), espace VSS anonyme avec bouton Quitter vite, annuaire local Ariège (09), fiches &amp; tracts PDF et API REST Mobile.</p>',
				'installation' => '<p>Les mises à jour sont téléchargées directement depuis la branche <code>main</code> du dépôt GitHub officiel de l\'Union Locale CGT Foix Haute-Ariège, avec renommage automatique du dossier <code>cgt-wp-outils-main/</code> et préservation intégrale de vos réglages, fiches et structures d\'annuaire.</p>',
				'changelog'    => sprintf(
					'<p>Consultez l\'historique des commits et des versions sur <a href="%s" target="_blank" rel="noopener noreferrer">GitHub (%s)</a>.</p>',
					esc_url( self::REPO_URL . '/commits/' . self::REPO_BRANCH ),
					esc_html( self::REPO_OWNER . '/' . self::REPO_NAME )
				),
			),
		);
	}

	/**
	 * Hook `upgrader_source_selection` : détecte le dossier extrait `cgt-wp-outils-main/`
	 * (ou toute archive contenant `cgt-wp-outils.php` avec `Text Domain: cgt-wp-outils`)
	 * et le renomme proprement vers le dossier actif de l'extension sans duplication.
	 */
	public static function fix_extracted_folder_name( mixed $source, mixed $remote_source, mixed $upgrader, mixed $hook_extra ): mixed {
		if ( is_wp_error( $source ) || empty( $source ) || empty( $remote_source ) ) {
			return $source;
		}

		$source_str    = (string) $source;
		$remote_str    = (string) $remote_source;
		$basename_dir  = basename( untrailingslashit( $source_str ) );
		$plugin_slug   = self::get_plugin_slug();
		$is_extra_arr  = is_array( $hook_extra );
		$is_single     = $is_extra_arr && isset( $hook_extra['plugin'] ) && $hook_extra['plugin'] === CGT_OUTILS_BASENAME;
		$is_bulk       = $is_extra_arr && isset( $hook_extra['plugins'] ) && is_array( $hook_extra['plugins'] ) && in_array( CGT_OUTILS_BASENAME, $hook_extra['plugins'], true );
		$is_github_dir = ( self::REPO_NAME . '-' . self::REPO_BRANCH === $basename_dir );

		if ( ! $is_single && ! $is_bulk && ! $is_github_dir ) {
			return $source;
		}

		// Vérification d'intégrité indispensable (en particulier en mise à jour groupée).
		$main_file = trailingslashit( $source_str ) . basename( CGT_OUTILS_BASENAME );
		if ( ! file_exists( $main_file ) ) {
			return $source;
		}

		$header_chunk = file_get_contents( $main_file, false, null, 0, 2048 );
		if ( false === $header_chunk || ! preg_match( '/^\s*\*?\s*Text\s+Domain\s*:\s*cgt-wp-outils\b/mi', $header_chunk ) ) {
			return $source;
		}

		$corrected_source = trailingslashit( $remote_str ) . $plugin_slug . '/';
		if ( untrailingslashit( $source_str ) === untrailingslashit( $corrected_source ) ) {
			return $source;
		}

		global $wp_filesystem;
		if ( ! $wp_filesystem ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			WP_Filesystem();
		}

		if ( ! $wp_filesystem ) {
			return $source;
		}

		if ( $wp_filesystem->is_dir( $corrected_source ) ) {
			$wp_filesystem->delete( $corrected_source, true );
		}

		if ( ! $wp_filesystem->move( $source_str, $corrected_source, true ) ) {
			return new WP_Error(
				'cgt_outils_rename_failed',
				__( 'Impossible de renommer le dossier extrait cgt-wp-outils-main/ vers le dossier actif de l\'extension.', 'cgt-wp-outils' )
			);
		}

		return $corrected_source;
	}

	/**
	 * Injecte l'en-tête `Authorization: Bearer <TOKEN>` uniquement pour le dépôt cible
	 * lorsqu'un GitHub Personal Access Token est configuré (dépôt privé optionnel).
	 *
	 * @param array<string, mixed> $parsed_args Arguments HTTP WordPress.
	 * @param string               $url         URL cible de la requête HTTP.
	 * @return array<string, mixed>
	 */
	public static function maybe_inject_github_auth_header( array $parsed_args, string $url ): array {
		$token = self::get_github_token();
		if ( '' === $token ) {
			return $parsed_args;
		}

		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
			return $parsed_args;
		}

		$host          = strtolower( (string) $parts['host'] );
		$path          = (string) ( $parts['path'] ?? '' );
		$allowed_hosts = array( 'github.com', 'raw.githubusercontent.com', 'codeload.github.com', 'api.github.com' );

		if ( ! in_array( $host, $allowed_hosts, true ) ) {
			return $parsed_args;
		}

		$repo_fragment = '/' . self::REPO_OWNER . '/' . self::REPO_NAME;
		if ( false === stripos( $path, $repo_fragment ) ) {
			return $parsed_args;
		}

		if ( ! isset( $parsed_args['headers'] ) || ! is_array( $parsed_args['headers'] ) ) {
			$parsed_args['headers'] = array();
		}
		if ( empty( $parsed_args['headers']['Authorization'] ) ) {
			$parsed_args['headers']['Authorization'] = 'Bearer ' . $token;
		}

		return $parsed_args;
	}

	/**
	 * Contourne le verrou anti-rebond de 60 s sur `update-core.php?force-check=1`.
	 */
	public static function maybe_bypass_core_throttle(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( empty( $_GET['force-check'] ) || ! current_user_can( 'update_plugins' ) ) {
			return;
		}

		self::clear_caches();
		self::reset_wp_update_plugins_last_checked();
	}

	/**
	 * Purge le cache après une mise à jour d'extension.
	 */
	public static function purge_version_cache( mixed $upgrader, mixed $hook_extra ): void {
		if ( ! is_array( $hook_extra ) || 'plugin' !== ( $hook_extra['type'] ?? '' ) ) {
			return;
		}

		self::clear_caches();
		delete_option( self::OPTION_LAST_CHECK );
	}

	/**
	 * Action admin-post sécurisée pour forcer une vérification immédiate depuis Réglages ou Extensions.
	 */
	public static function handle_manual_check(): void {
		if ( ! current_user_can( 'update_plugins' ) ) {
			wp_die( esc_html__( 'Action non autorisée.', 'cgt-wp-outils' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'cgt_outils_check_update' );

		self::clear_caches();
		$data = self::get_remote_version_data( true );

		$transient = get_site_transient( 'update_plugins' );
		if ( ! is_object( $transient ) ) {
			$transient = new stdClass();
		}
		$transient->last_checked = time();
		if ( null !== $data && '' !== (string) ( $data['version'] ?? '' ) ) {
			$transient = self::apply_data_to_transient( $transient, $data );
		}
		set_site_transient( 'update_plugins', $transient );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$from = isset( $_GET['from'] ) ? sanitize_key( (string) wp_unslash( $_GET['from'] ) ) : 'settings';
		if ( 'plugins' === $from ) {
			$redirect = add_query_arg( 'cgt_outils_update_checked', '1', admin_url( 'plugins.php' ) );
		} else {
			$redirect = add_query_arg(
				array(
					'page'                      => 'cgt-outils-settings',
					'tab'                       => 'updates',
					'cgt_outils_update_checked' => '1',
				),
				admin_url( 'admin.php' )
			);
		}

		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Ajoute les liens rapides dans la liste des extensions.
	 *
	 * @param mixed $links Liens existants.
	 * @return array<int|string, string>
	 */
	public static function add_plugin_action_links( mixed $links ): array {
		$links = is_array( $links ) ? $links : array();
		$extra = array();

		if ( current_user_can( 'manage_options' ) ) {
			$extra['settings'] = sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'admin.php?page=cgt-outils-settings' ) ),
				esc_html__( 'Réglages', 'cgt-wp-outils' )
			);
		}

		if ( current_user_can( 'update_plugins' ) ) {
			$check_url             = wp_nonce_url(
				admin_url( 'admin-post.php?action=cgt_outils_check_update&from=plugins' ),
				'cgt_outils_check_update'
			);
			$extra['check_update'] = sprintf(
				'<a href="%s">%s</a>',
				esc_url( $check_url ),
				esc_html__( 'Vérifier les mises à jour', 'cgt-wp-outils' )
			);
		}

		return array_merge( $extra, $links );
	}

	/**
	 * Affiche une notice sur `plugins.php` après une vérification manuelle.
	 */
	public static function render_manual_check_notice(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( empty( $_GET['cgt_outils_update_checked'] ) || ! current_user_can( 'update_plugins' ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen instanceof WP_Screen && false !== strpos( $screen->id, 'cgt-outils-settings' ) ) {
			return;
		}

		$status = self::get_status();
		if ( '' !== $status['error'] ) {
			printf(
				'<div class="notice notice-warning is-dismissible"><p><strong>%s</strong> — %s</p></div>',
				esc_html__( 'Outils CGT Foix Haute-Ariège', 'cgt-wp-outils' ),
				esc_html( (string) $status['error'] )
			);
			return;
		}

		if ( ! empty( $status['has_update'] ) ) {
			printf(
				'<div class="notice notice-info is-dismissible"><p><strong>%s</strong> — %s <code>%s</code> (%s : <code>%s</code>). <a href="%s" class="button button-primary" style="margin-left:8px;">%s</a></p></div>',
				esc_html__( 'Outils CGT Foix Haute-Ariège', 'cgt-wp-outils' ),
				esc_html__( 'Nouvelle version disponible sur GitHub :', 'cgt-wp-outils' ),
				esc_html( (string) $status['remote_version'] ),
				esc_html__( 'installée', 'cgt-wp-outils' ),
				esc_html( (string) $status['installed_version'] ),
				esc_url( (string) $status['upgrade_url'] ),
				esc_html__( 'Mettre à jour maintenant', 'cgt-wp-outils' )
			);
			return;
		}

		printf(
			'<div class="notice notice-success is-dismissible"><p><strong>%s</strong> — %s (<code>%s</code>).</p></div>',
			esc_html__( 'Outils CGT Foix Haute-Ariège', 'cgt-wp-outils' ),
			esc_html__( 'Votre extension est à jour', 'cgt-wp-outils' ),
			esc_html( (string) $status['installed_version'] )
		);
	}

	/**
	 * Retourne l'état complet des mises à jour GitHub pour l'écran Réglages.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_status(): array {
		$last_check = get_option( self::OPTION_LAST_CHECK, array() );
		$last_check = is_array( $last_check ) ? $last_check : array();

		$cached         = get_transient( self::TRANSIENT_CHECK );
		$remote_version = ( is_array( $cached ) && ! empty( $cached['version'] ) )
			? (string) $cached['version']
			: (string) ( $last_check['remote_version'] ?? '' );

		$has_update = '' !== $remote_version && version_compare( $remote_version, CGT_OUTILS_VERSION, '>' );

		return array(
			'installed_version'  => CGT_OUTILS_VERSION,
			'remote_version'     => $remote_version,
			'has_update'         => $has_update,
			'checked_at'         => (int) ( $last_check['checked_at'] ?? 0 ),
			'error'              => (string) ( $last_check['error'] ?? '' ),
			'has_token'          => '' !== self::get_github_token(),
			'repo_url'           => self::REPO_URL,
			'package_url'        => self::ZIP_DOWNLOAD_URL,
			'check_settings_url' => wp_nonce_url(
				admin_url( 'admin-post.php?action=cgt_outils_check_update&from=settings' ),
				'cgt_outils_check_update'
			),
			'upgrade_url'        => wp_nonce_url(
				self_admin_url( 'update.php?action=upgrade-plugin&plugin=' . rawurlencode( CGT_OUTILS_BASENAME ) ),
				'upgrade-plugin_' . CGT_OUTILS_BASENAME
			),
		);
	}

	/**
	 * Interroge `raw.githubusercontent.com/.../main/cgt-wp-outils.php` (timeout 10 s, cache 6 h)
	 * et extrait l'en-tête `Version:`.
	 *
	 * @param bool $force_check Ignore le cache si true.
	 * @return array{version: string, checked_at: int}|null
	 */
	public static function get_remote_version_data( bool $force_check = false ): ?array {
		if ( self::$fetched_this_request && ! $force_check ) {
			return self::$runtime_data;
		}

		if ( ! $force_check ) {
			$cached = get_transient( self::TRANSIENT_CHECK );
			if ( is_array( $cached ) && ! empty( $cached['version'] ) && is_string( $cached['version'] ) ) {
				return array(
					'version'    => $cached['version'],
					'checked_at' => (int) ( $cached['checked_at'] ?? time() ),
				);
			}
			if ( false !== get_transient( self::TRANSIENT_ERROR ) ) {
				return null;
			}
		}

		self::$fetched_this_request = true;
		self::$runtime_data         = null;

		$headers = array(
			'Accept' => 'text/plain',
		);
		$token = self::get_github_token();
		if ( '' !== $token ) {
			$headers['Authorization'] = 'Bearer ' . $token;
		}
		if ( $force_check ) {
			$headers['Cache-Control'] = 'no-cache';
		}

		$response = wp_remote_get(
			self::RAW_MAIN_FILE_URL,
			array(
				'timeout'     => 10,
				'redirection' => 3,
				'sslverify'   => true,
				'headers'     => $headers,
				'user-agent'  => 'WordPress/' . get_bloginfo( 'version' ) . '; cgt-wp-outils/' . CGT_OUTILS_VERSION . ' (+' . home_url( '/' ) . ')',
			)
		);

		if ( is_wp_error( $response ) ) {
			self::record_error( 'Erreur réseau GitHub : ' . $response->get_error_message() );
			return null;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 404 === $code ) {
			self::record_error( 'Fichier cgt-wp-outils.php introuvable sur la branche main (HTTP 404). Vérifiez que le dépôt est public ou renseignez un token GitHub.' );
			return null;
		}
		if ( 200 !== $code ) {
			self::record_error( sprintf( 'Réponse HTTP inattendue de GitHub (%d).', $code ) );
			return null;
		}

		$body    = (string) wp_remote_retrieve_body( $response );
		$version = self::parse_version_from_header( $body );
		if ( '' === $version ) {
			self::record_error( 'En-tête Version: introuvable dans le fichier distant cgt-wp-outils.php.' );
			return null;
		}

		$data = array(
			'version'    => $version,
			'checked_at' => time(),
		);

		delete_transient( self::TRANSIENT_ERROR );
		set_transient( self::TRANSIENT_CHECK, $data, self::CACHE_TTL );
		update_option(
			self::OPTION_LAST_CHECK,
			array(
				'checked_at'     => $data['checked_at'],
				'remote_version' => $version,
				'error'          => '',
			),
			false
		);

		self::$runtime_data = $data;
		return $data;
	}

	/**
	 * Extrait la version depuis l'en-tête PHP d'un fichier plugin WordPress.
	 */
	public static function parse_version_from_header( string $source_head ): string {
		$chunk = substr( $source_head, 0, 8192 );
		if ( preg_match( '/^\s*\*?\s*Version\s*:\s*([0-9]+\.[0-9]+(?:\.[0-9]+)*(?:-[A-Za-z0-9._-]+)?)\s*$/mi', $chunk, $matches ) ) {
			return trim( $matches[1] );
		}

		return '';
	}

	/**
	 * Purge les transients de mise à jour.
	 */
	public static function clear_caches(): void {
		self::$fetched_this_request = false;
		self::$runtime_data         = null;
		delete_transient( self::TRANSIENT_CHECK );
		delete_transient( self::TRANSIENT_ERROR );
	}

	/**
	 * Applique la version distante sur le transient `update_plugins`.
	 *
	 * @param object               $transient Objet transient.
	 * @param array<string, mixed> $data      Métadonnées distantes.
	 */
	private static function apply_data_to_transient( object $transient, array $data ): object {
		$remote_version = (string) ( $data['version'] ?? '' );
		if ( '' === $remote_version ) {
			return $transient;
		}

		if ( ! isset( $transient->checked ) || ! is_array( $transient->checked ) ) {
			$transient->checked = array();
		}
		$transient->checked[ CGT_OUTILS_BASENAME ] = CGT_OUTILS_VERSION;

		if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) {
			$transient->response = array();
		}
		if ( ! isset( $transient->no_update ) || ! is_array( $transient->no_update ) ) {
			$transient->no_update = array();
		}

		$update_obj = (object) array(
			'id'            => self::REPO_URL,
			'slug'          => self::get_plugin_slug(),
			'plugin'        => CGT_OUTILS_BASENAME,
			'new_version'   => $remote_version,
			'url'           => self::REPO_URL,
			'package'       => self::ZIP_DOWNLOAD_URL,
			'icons'         => array(),
			'banners'       => array(),
			'banners_rtl'   => array(),
			'requires'      => '6.4',
			'tested'        => '6.9',
			'requires_php'  => '8.3',
			'compatibility' => new stdClass(),
		);

		if ( version_compare( $remote_version, CGT_OUTILS_VERSION, '>' ) ) {
			$transient->response[ CGT_OUTILS_BASENAME ] = $update_obj;
			unset( $transient->no_update[ CGT_OUTILS_BASENAME ] );
		} else {
			$transient->no_update[ CGT_OUTILS_BASENAME ] = $update_obj;
			unset( $transient->response[ CGT_OUTILS_BASENAME ] );
		}

		return $transient;
	}

	/**
	 * Enregistre une erreur réseau avec cache négatif.
	 */
	private static function record_error( string $message ): void {
		set_transient( self::TRANSIENT_ERROR, $message, self::ERROR_TTL );
		update_option(
			self::OPTION_LAST_CHECK,
			array(
				'checked_at'     => time(),
				'remote_version' => '',
				'error'          => $message,
			),
			false
		);
	}

	/**
	 * Réinitialise `last_checked` sur `update_plugins` sans boucle récursive.
	 */
	private static function reset_wp_update_plugins_last_checked(): void {
		$update_plugins = get_site_transient( 'update_plugins' );
		if ( ! is_object( $update_plugins ) ) {
			return;
		}

		remove_filter( 'pre_set_site_transient_update_plugins', array( __CLASS__, 'check_for_update' ), 10 );
		$update_plugins->last_checked = 0;
		set_site_transient( 'update_plugins', $update_plugins );
		add_filter( 'pre_set_site_transient_update_plugins', array( __CLASS__, 'check_for_update' ), 10, 1 );
	}

	/**
	 * Retourne le token GitHub optionnel configuré dans les secrets.
	 */
	private static function get_github_token(): string {
		$secrets = CGT_Outils_Plugin::get_secrets();
		return trim( (string) ( $secrets['github_token'] ?? '' ) );
	}

	/**
	 * Retourne le nom du dossier actif de l'extension (ex. `cgt-wp-outils`).
	 */
	public static function get_plugin_slug(): string {
		$dir = dirname( plugin_basename( CGT_OUTILS_FILE ) );
		if ( '' === $dir || '.' === $dir ) {
			return self::REPO_NAME;
		}

		return $dir;
	}
}
