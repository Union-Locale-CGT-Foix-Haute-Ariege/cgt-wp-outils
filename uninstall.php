<?php
/**
 * Procédure de désinstallation contrôlée de cgt-wp-outils.
 *
 * Par défaut, toutes les fiches ressources, structures d'annuaire, pages créées
 * et réglages sont strictement préservés. Le nettoyage complet n'a lieu que si
 * l'administrateur a explicitement coché l'option `delete_data_on_uninstall`.
 *
 * @package CGT_Outils
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Nettoie toujours les transients éphémères de vérification GitHub.
delete_transient( 'cgt_outils_github_update_check' );
delete_transient( 'cgt_outils_github_update_error' );

$settings = get_option( 'cgt_outils_settings', array() );
if ( ! is_array( $settings ) || empty( $settings['delete_data_on_uninstall'] ) ) {
	return;
}

$post_types = array( 'cgt_ressource', 'cgt_annuaire' );
foreach ( $post_types as $post_type ) {
	$post_ids = get_posts(
		array(
			'post_type'      => $post_type,
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);

	if ( is_array( $post_ids ) ) {
		foreach ( $post_ids as $post_id ) {
			wp_delete_post( (int) $post_id, true );
		}
	}
}

$taxonomies = array( 'cgt_ressource_theme', 'cgt_annuaire_theme', 'cgt_annuaire_ville' );
foreach ( $taxonomies as $taxonomy ) {
	if ( taxonomy_exists( $taxonomy ) ) {
		$term_ids = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'fields'     => 'ids',
			)
		);

		if ( is_array( $term_ids ) ) {
			foreach ( $term_ids as $term_id ) {
				wp_delete_term( (int) $term_id, $taxonomy );
			}
		}
	}
}

delete_option( 'cgt_outils_settings' );
delete_option( 'cgt_outils_secrets' );
delete_option( 'cgt_outils_timestamps' );
delete_option( 'cgt_outils_initial_seed_done' );
delete_option( 'cgt_outils_github_last_check' );
delete_option( 'cgt_outils_purged_militant_secret_v1' );
