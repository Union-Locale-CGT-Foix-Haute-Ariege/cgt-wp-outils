<?php
/**
 * Contrôleur API REST Mobile sous `/wp-json/ul-cgt/v1/` pour `cgt-mobile-app`.
 *
 * Cohabite sans aucune collision de route avec `cgt-wp-forms` (`/forms/*`, `/submit-form`).
 * Endpoints exposés :
 * - GET  /wp-json/ul-cgt/v1/sync-manifest   (Public, Cache-Control)
 * - GET  /wp-json/ul-cgt/v1/livret-data     (Public, payload hors-ligne Room KMP)
 * - GET  /wp-json/ul-cgt/v1/outils-data     (Public, arbres JSON & générateurs)
 *
 * Passerelle passive vers `cgt-wp-militant` :
 * - Filtre `cgt_militant_verified_payload` pour injecter `militant_sheets`, `trainings` et `fcm_topic`
 *   uniquement après validation explicite du Code Militant (`valid === true`).
 *
 * @package CGT_Outils
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CGT_Outils_Rest_Api {

	public const NAMESPACE      = 'ul-cgt/v1';
	public const SCHEMA_VERSION = 1;

	/**
	 * Enregistre les routes sur `rest_api_init` et le filtre passif vers `cgt-wp-militant`.
	 */
	public static function init(): void {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
		add_filter( 'cgt_militant_verified_payload', array( __CLASS__, 'inject_militant_sheets' ), 10, 2 );
	}

	/**
	 * Déclare les 3 endpoints REST publics sur le namespace `ul-cgt/v1`.
	 */
	public static function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/sync-manifest',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_sync_manifest' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/livret-data',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_livret_data' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/outils-data',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_outils_data' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * GET /wp-json/ul-cgt/v1/sync-manifest
	 */
	public static function get_sync_manifest( WP_REST_Request $request ): WP_REST_Response {
		$timestamps = CGT_Outils_Plugin::get_timestamps();

		$payload = array(
			'schema_version'       => self::SCHEMA_VERSION,
			'last_livret_update'   => (int) $timestamps['last_livret_update'],
			'last_ul_info_update'  => (int) $timestamps['last_ul_info_update'],
			'last_agenda_update'   => (int) $timestamps['last_agenda_update'],
			'last_annuaire_update' => (int) $timestamps['last_annuaire_update'],
			'last_outils_update'   => (int) $timestamps['last_outils_update'],
		);

		$response = new WP_REST_Response( $payload, 200 );
		$response->header( 'Cache-Control', 'public, max-age=60, stale-while-revalidate=300' );

		return $response;
	}

	/**
	 * GET /wp-json/ul-cgt/v1/livret-data
	 *
	 * Retourne un payload unique prêt pour le stockage hors-ligne Room KMP,
	 * aligné simultanément sur AGENTS.md §6.2 et les DTOs Kotlin de `cgt-mobile-app`.
	 */
	public static function get_livret_data( WP_REST_Request $request ): WP_REST_Response {
		$raw_sheets = CGT_Outils_Post_Types::query_ressources(
			array(
				'audience' => 'public',
				'limit'    => 100,
			)
		);

		$sheets = array_map( array( __CLASS__, 'format_sheet_dto' ), $raw_sheets );

		$raw_directory = CGT_Outils_Post_Types::query_annuaire(
			array(
				'limit' => 200,
			)
		);

		$directory = array_map( array( __CLASS__, 'format_directory_dto' ), $raw_directory );

		$conseillers_salarie = array();
		foreach ( $raw_directory as $entry ) {
			$themes = is_array( $entry['themes'] ?? null ) ? $entry['themes'] : array();
			if ( in_array( 'conseillers-salarie-09', $themes, true ) ) {
				$conseillers_salarie[] = self::format_conseiller_dto( $entry );
			}
		}

		// Repli garanti pour la compatibilité directe `cgt-mobile-app` si aucune fiche conseillers-salarie-09 n'est publiée.
		if ( empty( $conseillers_salarie ) ) {
			$ul = CGT_Outils_Plugin::get_ul_info();
			$conseillers_salarie[] = array(
				'id'             => 'cs_ul_foix',
				'post_id'        => 0,
				'name'           => 'Permanence Conseillers du Salarié CGT 09',
				'role'           => 'Orientation & mise en relation immédiate (Foix & Haute-Ariège)',
				'sector_or_city' => 'Foix / Tarascon-sur-Ariège / Pamiers',
				'phone'          => (string) $ul['phone_display'],
				'phone_tel'      => (string) $ul['phone'],
				'address'        => (string) $ul['address'],
				'gps_query'      => (string) $ul['gps_query'],
			);
		}

		$timestamps = CGT_Outils_Plugin::get_timestamps();

		$payload = array(
			'schema_version'      => self::SCHEMA_VERSION,
			'updated_at'          => max( (int) $timestamps['last_livret_update'], (int) $timestamps['last_annuaire_update'] ),
			'ul_info'             => CGT_Outils_Plugin::get_ul_info(),
			'emergency_checklist' => self::get_emergency_checklist(),
			'sheets'              => $sheets,
			'directory'           => $directory,
			'conseillers_salarie' => $conseillers_salarie,
		);

		$response = new WP_REST_Response( $payload, 200 );
		$response->header( 'Cache-Control', 'public, max-age=120, stale-while-revalidate=600' );

		return $response;
	}

	/**
	 * GET /wp-json/ul-cgt/v1/outils-data
	 *
	 * Expose les schémas JSON structurés (`decision_trees`, `letter_generators`)
	 * pour exécution 100 % hors-ligne identique dans `cgt-mobile-app`.
	 */
	public static function get_outils_data( WP_REST_Request $request ): WP_REST_Response {
		$settings   = CGT_Outils_Plugin::get_settings();
		$timestamps = CGT_Outils_Plugin::get_timestamps();

		$payload = array(
			'schema_version'    => self::SCHEMA_VERSION,
			'updated_at'        => (int) $timestamps['last_outils_update'],
			'decision_trees'    => CGT_Outils_Decision_Engine::get_all_trees(),
			'letter_generators' => CGT_Outils_Letter_Engine::get_all_generators(),
			'public_settings'   => array(
				'vss_quick_exit_url'  => (string) $settings['vss_quick_exit_url'],
				'vss_permanence_url'  => CGT_Outils_Plugin::resolve_site_url( (string) $settings['vss_permanence_url'], '/contact/#permanence' ),
				'cfeses_organism'     => (string) $settings['cfeses_organism'],
				'cfeses_urgent_phone' => (string) $settings['cfeses_urgent_phone'],
				'cfeses_urgent_url'   => CGT_Outils_Plugin::resolve_site_url( (string) $settings['cfeses_urgent_url'], '/contact/#permanence' ),
			),
		);

		$response = new WP_REST_Response( $payload, 200 );
		$response->header( 'Cache-Control', 'public, max-age=300, stale-while-revalidate=900' );

		return $response;
	}

	/**
	 * Injecte les fiches et modèles d'audience "militant" dans la réponse de `cgt-wp-militant`
	 * après validation réussie du Code Militant pour l'application mobile.
	 *
	 * @param array<string, mixed> $payload Payload initial construit par cgt-wp-militant.
	 * @param mixed                $request Instance WP_REST_Request éventuelle.
	 * @return array<string, mixed>
	 */
	public static function inject_militant_sheets( array $payload, mixed $request = null ): array {
		// Sécurité défensive : n'injecter aucune donnée si cgt-wp-militant n'a pas validé explicitement le code.
		if ( empty( $payload['valid'] ) || true !== $payload['valid'] ) {
			return $payload;
		}

		$payload['militant_sheets'] = self::get_formatted_militant_sheets();

		if ( ! isset( $payload['trainings'] ) || ! is_array( $payload['trainings'] ) || empty( $payload['trainings'] ) ) {
			$payload['trainings'] = self::format_trainings_for_mobile( CGT_Outils_Calendar_Bridge::get_upcoming_trainings( 8 ) );
		}

		if ( empty( $payload['fcm_topic'] ) ) {
			$fcm_topic = sanitize_key( (string) CGT_Outils_Plugin::get_setting( 'militant_fcm_topic', 'syndique' ) );
			$payload['fcm_topic'] = '' !== $fcm_topic ? $fcm_topic : 'syndique';
		}

		return $payload;
	}

	/**
	 * Retourne les fiches `cgt_ressource` d'audience "militant" au format DTO exact attendu par `cgt-mobile-app`.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_formatted_militant_sheets(): array {
		$militant_raw = CGT_Outils_Post_Types::query_ressources(
			array(
				'audience' => 'militant',
				'limit'    => 100,
			)
		);

		return array_map( array( __CLASS__, 'format_sheet_dto' ), $militant_raw );
	}

	/**
	 * Formate une fiche `cgt_ressource` en DTO compatible AGENTS.md §6.2 + Kotlin `SheetDto`.
	 *
	 * @param array<string, mixed> $item Fiche hydratée.
	 * @return array<string, mixed>
	 */
	private static function format_sheet_dto( array $item ): array {
		return array(
			'id'           => (int) $item['id'],
			'title'        => (string) $item['title'],
			'theme'        => (string) $item['theme'],
			'category'     => (string) $item['category'],
			'type'         => (string) $item['type'],
			'type_label'   => (string) $item['type_label'],
			'summary'      => (string) $item['summary'],
			'content'      => (string) $item['content'],
			'content_html' => (string) $item['content_html'],
			'pdf_url'      => $item['pdf_url'],
			'pdf_size'     => (string) $item['pdf_size'],
			'order'        => (int) $item['order'],
			'updated_at'   => (int) $item['updated_at'],
		);
	}

	/**
	 * Formate une structure `cgt_annuaire` en DTO complet pour l'API Mobile.
	 *
	 * @param array<string, mixed> $entry Structure hydratée.
	 * @return array<string, mixed>
	 */
	private static function format_directory_dto( array $entry ): array {
		return array(
			'id'                  => (int) $entry['id'],
			'title'               => (string) $entry['title'],
			'themes'              => (array) $entry['themes'],
			'theme_labels'        => (array) $entry['theme_labels'],
			'cities'              => (array) $entry['cities'],
			'badges'              => (array) $entry['badges'],
			'description'         => (string) $entry['description'],
			'phone'               => (string) $entry['phone'],
			'phone_tel'           => (string) $entry['phone_tel'],
			'phone_secondary'     => (string) $entry['phone_secondary'],
			'phone_secondary_tel' => (string) $entry['phone_secondary_tel'],
			'email'               => (string) $entry['email'],
			'website'             => (string) $entry['website'],
			'address'             => (string) $entry['address'],
			'gps_query'           => (string) $entry['gps_query'],
			'permanences'         => (string) $entry['permanences'],
			'vss_tags'            => (array) $entry['vss_tags'],
			'priority'            => (int) $entry['priority'],
			'updated_at'          => (int) $entry['updated_at'],
		);
	}

	/**
	 * Formate une fiche `conseillers-salarie-09` pour compatibilité directe avec `ConseillerDto`.
	 *
	 * @param array<string, mixed> $entry Structure hydratée.
	 * @return array<string, mixed>
	 */
	private static function format_conseiller_dto( array $entry ): array {
		$cities = is_array( $entry['cities'] ?? null ) ? $entry['cities'] : array();
		$sector = ! empty( $cities ) ? implode( ' / ', $cities ) : (string) $entry['permanences'];

		return array(
			'id'             => 'cs_' . (int) $entry['id'],
			'post_id'        => (int) $entry['id'],
			'name'           => (string) $entry['title'],
			'role'           => '' !== (string) $entry['description'] ? (string) $entry['description'] : implode( ' • ', (array) $entry['badges'] ),
			'sector_or_city' => $sector,
			'phone'          => (string) $entry['phone'],
			'phone_tel'      => (string) $entry['phone_tel'],
			'address'        => (string) $entry['address'],
			'gps_query'      => (string) $entry['gps_query'],
		);
	}

	/**
	 * Formate les stages issus de `cgt-wp-calendar` au format Kotlin `TrainingDto`.
	 *
	 * @param array<int, array<string, mixed>> $trainings Stages bruts du pont calendrier.
	 * @return array<int, array<string, mixed>>
	 */
	private static function format_trainings_for_mobile( array $trainings ): array {
		$formatted = array();
		foreach ( $trainings as $stage ) {
			$formatted[] = array(
				'id'              => (int) $stage['id'],
				'title'           => (string) $stage['title'],
				'date_label'      => (string) $stage['date_label'],
				'deadline_cfeses' => (string) $stage['deadline_cfeses'],
				'location'        => (string) $stage['location'],
				'description'     => (string) $stage['description'],
				'start_date'      => (string) $stage['start_date'],
				'end_date'        => (string) $stage['end_date'],
				'url'             => (string) $stage['url'],
			);
		}

		return $formatted;
	}

	/**
	 * Retourne les 6 réflexes d'urgence employeur (alignés sur `cgt-mobile-app` `EmergencyStepDto`).
	 *
	 * @return array<int, array{step: int, title: string, detail: string}>
	 */
	private static function get_emergency_checklist(): array {
		$steps = array(
			array(
				'step'   => 1,
				'title'  => 'Ne signez rien sous la pression',
				'detail' => "Vous avez toujours le droit de prendre le temps de réfléchir et de consulter un·e militant·e ou un·e conseiller·ère avant de signer un document (avertissement, rupture, solde de tout compte, avenant).",
			),
			array(
				'step'   => 2,
				'title'  => 'Conservez toutes les preuves par écrit',
				'detail' => "Sauvegardez vos plannings, bulletins de paie, courriers remis en main propre, SMS, e-mails et captures d'écran sur votre téléphone personnel (jamais uniquement sur la messagerie de l'entreprise).",
			),
			array(
				'step'   => 3,
				'title'  => "Faites-vous assister lors d'un entretien préalable",
				'detail' => "En l'absence d'élus (CSE) dans l'entreprise, vous avez le droit légal de vous faire assister par un Conseiller du Salarié inscrit sur la liste préfectorale de l'Ariège (09). La convocation doit être remise au moins 5 jours ouvrables avant l'entretien.",
			),
			array(
				'step'   => 4,
				'title'  => 'Surveillez les délais légaux stricts',
				'detail' => "Contestation de licenciement : 12 mois. Heures supplémentaires / salaires : 3 ans. Accident du travail : prévenir l'employeur dans les 24 h et consulter un médecin le jour même (certificat médical initial).",
			),
			array(
				'step'   => 5,
				'title'  => 'Utilisez vos coordonnées personnelles',
				'detail' => "Pour préserver la confidentialité absolue vis-à-vis de votre employeur, contactez l'UL CGT uniquement avec votre téléphone et votre adresse e-mail personnels.",
			),
			array(
				'step'   => 6,
				'title'  => "Contactez l'Union Locale dès le premier doute",
				'detail' => "Appelez le 07 60 49 64 69 ou déposez une demande de permanence confidentielle via l'application ou /contact/#permanence.",
			),
		);

		$filtered = apply_filters( 'cgt_outils_emergency_checklist', $steps );
		return is_array( $filtered ) ? $filtered : $steps;
	}
}
