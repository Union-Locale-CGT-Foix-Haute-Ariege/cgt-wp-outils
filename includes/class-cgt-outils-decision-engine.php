<?php
/**
 * Moteur générique d'arbres de décision d'orientation pilotés par JSON (`CGT_Outils_Decision_Engine`).
 *
 * Charge par défaut `includes/data/tree-vss.json` et reste extensible pour de futurs
 * parcours (ex. Entretien préalable, Accident du travail) via `cgt_outils_decision_trees`.
 *
 * @package CGT_Outils
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CGT_Outils_Decision_Engine {

	/** @var array<string, array<string, mixed>>|null */
	private static ?array $cached_trees = null;

	/**
	 * Retourne l'ensemble des arbres de décision enregistrés (JSON + filtre WP).
	 *
	 * @param bool $fresh Ignore le cache mémoire statique.
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_all_trees( bool $fresh = false ): array {
		if ( null !== self::$cached_trees && ! $fresh ) {
			return self::$cached_trees;
		}

		$trees = array();
		$vss   = self::load_json_schema( CGT_OUTILS_DIR . 'includes/data/tree-vss.json' );
		if ( null !== $vss ) {
			$settings = CGT_Outils_Plugin::get_settings();
			$ul_info  = CGT_Outils_Plugin::get_ul_info();

			$vss['quick_exit_url'] = esc_url_raw( (string) $settings['vss_quick_exit_url'] );
			$vss['permanence_url'] = CGT_Outils_Plugin::resolve_site_url( (string) $settings['vss_permanence_url'], '/contact/#permanence' );
			$vss['ul_phone']       = (string) $ul_info['phone_display'];
			$vss['ul_phone_tel']   = (string) $ul_info['phone'];

			$trees['vss'] = $vss;
		}

		/**
		 * Filtre d'extensibilité permettant d'ajouter de nouveaux arbres d'orientation
		 * (ex. Accident du travail, Sanction disciplinaire, Entretien préalable).
		 *
		 * @param array<string, array<string, mixed>> $trees Arbres indexés par identifiant.
		 */
		$filtered           = apply_filters( 'cgt_outils_decision_trees', $trees );
		self::$cached_trees = is_array( $filtered ) ? $filtered : $trees;

		return self::$cached_trees;
	}

	/**
	 * Retourne un arbre d'orientation spécifique par son identifiant (ex. `vss`).
	 *
	 * @return array<string, mixed>|null
	 */
	public static function get_tree( string $id = 'vss' ): ?array {
		$all = self::get_all_trees();
		return isset( $all[ $id ] ) && is_array( $all[ $id ] ) ? $all[ $id ] : null;
	}

	/**
	 * Charge et décode proprement un fichier JSON d'arbre de décision.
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
