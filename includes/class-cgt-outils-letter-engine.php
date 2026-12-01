<?php
/**
 * Moteur générique de générateurs de courriers pilotés par JSON (`CGT_Outils_Letter_Engine`).
 *
 * Charge par défaut `includes/data/generator-cfeses.json` et reste extensible par
 * tout futur module via le filtre WordPress `cgt_outils_letter_generators`.
 *
 * @package CGT_Outils
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CGT_Outils_Letter_Engine {

	/** @var array<string, array<string, mixed>>|null */
	private static ?array $cached_generators = null;

	/**
	 * Retourne tous les générateurs de courriers enregistrés (JSON + filtre WP).
	 *
	 * @param bool $fresh Ignore le cache mémoire statique.
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_all_generators( bool $fresh = false ): array {
		if ( null !== self::$cached_generators && ! $fresh ) {
			return self::$cached_generators;
		}

		$generators = array();
		$cfeses     = self::load_json_schema( CGT_OUTILS_DIR . 'includes/data/generator-cfeses.json' );
		if ( null !== $cfeses ) {
			$settings = CGT_Outils_Plugin::get_settings();
			$ul_info  = CGT_Outils_Plugin::get_ul_info();

			if ( '' !== trim( (string) $settings['cfeses_organism'] ) ) {
				$cfeses['default_organism'] = (string) $settings['cfeses_organism'];
			}
			$cfeses['default_city']       = (string) $settings['cfeses_default_city'];
			$cfeses['urgent_phone']       = '' !== trim( (string) $settings['cfeses_urgent_phone'] )
				? (string) $settings['cfeses_urgent_phone']
				: (string) $ul_info['phone_display'];
			$cfeses['urgent_phone_tel']   = CGT_Outils_Post_Types::format_tel_href( (string) $cfeses['urgent_phone'] );
			$cfeses['urgent_contact_url'] = CGT_Outils_Plugin::resolve_site_url( (string) $settings['cfeses_urgent_url'], '/contact/#permanence' );

			$generators['cfeses'] = $cfeses;
		}

		/**
		 * Filtre d'extensibilité permettant d'ajouter ou enrichir des générateurs de courriers
		 * (ex. Entretien préalable, Heures de délégation, Droit d'alerte, Rupture conventionnelle).
		 *
		 * @param array<string, array<string, mixed>> $generators Générateurs indexés par identifiant.
		 */
		$filtered = apply_filters( 'cgt_outils_letter_generators', $generators );
		self::$cached_generators = is_array( $filtered ) ? $filtered : $generators;

		return self::$cached_generators;
	}

	/**
	 * Retourne un générateur spécifique par son identifiant (ex. `cfeses`).
	 *
	 * @return array<string, mixed>|null
	 */
	public static function get_generator( string $id = 'cfeses' ): ?array {
		$all = self::get_all_generators();
		return isset( $all[ $id ] ) && is_array( $all[ $id ] ) ? $all[ $id ] : null;
	}

	/**
	 * Charge et décode proprement un fichier JSON de définition.
	 *
	 * @return array<string, mixed>|null
	 */
	private static function load_json_schema( string $file_path ): ?array {
		if ( ! file_exists( $file_path ) || ! is_readable( $file_path ) ) {
			return null;
		}

		$raw = file_get_contents( $file_path );
		if ( false === $raw || '' === trim( $raw ) ) {
			return null;
		}

		$decoded = json_decode( $raw, true );
		return is_array( $decoded ) ? $decoded : null;
	}
}
