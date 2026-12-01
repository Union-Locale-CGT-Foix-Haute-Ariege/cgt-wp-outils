<?php
/**
 * Template réutilisable de la grille Guides, Fiches & Tracts PDF (`[cgt_ressources]`).
 *
 * Variables disponibles :
 * - array $items
 * - bool $filtre_themes
 *
 * @package CGT_Outils
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$resources     = is_array( $items ?? null ) ? $items : array();
$themes_avail  = array();
foreach ( $resources as $res ) {
	$t_slug = (string) ( $res['theme'] ?? '' );
	$t_name = (string) ( $res['theme_label'] ?? '' );
	if ( '' !== $t_slug && '' !== $t_name ) {
		$themes_avail[ $t_slug ] = $t_name;
	}
}
$list_id = 'cgt-res-' . wp_unique_id();
?>
<div class="cgt-ressources-wrap" id="<?php echo esc_attr( $list_id ); ?>" data-cgt-resources>
	<?php if ( ! empty( $filtre_themes ) && count( $themes_avail ) > 1 ) : ?>
		<div class="cgt-filter-group cgt-ressources-filters" role="group" aria-label="<?php esc_attr_e( 'Filtrer les ressources par thème', 'cgt-wp-outils' ); ?>">
			<div class="cgt-filter-pills">
				<button type="button" class="cgt-filter-pill is-active" data-res-theme="all" aria-pressed="true">
					<?php esc_html_e( 'Tous les thèmes', 'cgt-wp-outils' ); ?>
				</button>
				<?php foreach ( $themes_avail as $t_slug => $t_label ) : ?>
					<button type="button" class="cgt-filter-pill" data-res-theme="<?php echo esc_attr( $t_slug ); ?>" aria-pressed="false">
						<?php echo esc_html( $t_label ); ?>
					</button>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>

	<?php if ( empty( $resources ) ) : ?>
		<div class="cgt-callout cgt-callout--info">
			<p><?php esc_html_e( 'Aucune fiche ni tract PDF publié dans cette rubrique pour le moment.', 'cgt-wp-outils' ); ?></p>
		</div>
	<?php else : ?>
		<div class="cgt-resource-list cgt-resource-list--grid">
			<?php foreach ( $resources as $res ) : ?>
				<?php
				$has_pdf    = ! empty( $res['pdf_url'] );
				$type_slug  = (string) ( $res['type'] ?? 'fiche' );
				$badge_map  = array(
					'fiche'  => 'FICHE',
					'guide'  => 'GUIDE',
					'tract'  => 'TRACT',
					'modele' => 'MODÈLE',
				);
				$icon_txt   = $has_pdf ? 'PDF' : ( $badge_map[ $type_slug ] ?? 'DOC' );
				$meta_bits = array();
				if ( $has_pdf && '' !== (string) ( $res['pdf_size'] ?? '' ) ) {
					$meta_bits[] = (string) $res['pdf_size'];
				} else {
					$meta_bits[] = (string) ( $res['type_label'] ?? __( 'Fiche pratique', 'cgt-wp-outils' ) );
				}
				if ( '' !== (string) ( $res['theme_label'] ?? '' ) ) {
					$meta_bits[] = (string) $res['theme_label'];
				}
				if ( '' !== (string) ( $res['updated_year'] ?? '' ) ) {
					$meta_bits[] = sprintf(
						/* translators: %s: year */
						__( 'Mise à jour %s', 'cgt-wp-outils' ),
						(string) $res['updated_year']
					);
				}
				?>
				<article class="cgt-pdf-card cgt-pdf-card--expandable" data-res-card data-theme="<?php echo esc_attr( (string) ( $res['theme'] ?? '' ) ); ?>">
					<div class="cgt-pdf-card__top">
						<div class="cgt-pdf-card__icon" aria-hidden="true"><?php echo esc_html( $icon_txt ); ?></div>
						<div class="cgt-pdf-card__body">
							<h3 class="cgt-pdf-card__title"><?php echo esc_html( (string) $res['title'] ); ?></h3>
							<?php if ( '' !== (string) ( $res['summary'] ?? '' ) ) : ?>
								<p class="cgt-pdf-card__desc"><?php echo esc_html( (string) $res['summary'] ); ?></p>
							<?php endif; ?>
							<p class="cgt-pdf-card__meta"><?php echo esc_html( implode( ' · ', $meta_bits ) ); ?></p>
						</div>
						<div class="cgt-pdf-card__action">
							<?php if ( $has_pdf ) : ?>
								<a href="<?php echo esc_url( (string) $res['pdf_url'] ); ?>" class="cgt-btn cgt-btn--primary" download target="_blank" rel="noopener noreferrer">
									<?php echo CGT_Outils_Plugin::icon( 'download', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									<?php esc_html_e( 'Télécharger', 'cgt-wp-outils' ); ?>
								</a>
							<?php endif; ?>
						</div>
					</div>

					<?php if ( '' !== trim( (string) ( $res['content_html'] ?? '' ) ) ) : ?>
						<details class="cgt-pdf-card__details">
							<summary class="cgt-pdf-card__toggle">
								<?php esc_html_e( 'Lire la fiche complète', 'cgt-wp-outils' ); ?>
							</summary>
							<div class="cgt-pdf-card__content">
								<?php echo wp_kses_post( (string) $res['content_html'] ); ?>
							</div>
						</details>
					<?php endif; ?>
				</article>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
