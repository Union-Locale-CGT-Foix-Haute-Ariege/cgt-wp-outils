<?php
/**
 * Template du portail Hub `/outils/` (`[cgt_outils_hub]`).
 *
 * Variables disponibles :
 * - array $settings
 * - array $ul_info
 * - string $cfeses_url
 * - string $vss_url
 * - array $extra_child_pages
 * - array $ressources
 *
 * @package CGT_Outils
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="cgt-outils-app cgt-outils-hub">
	<section class="cgt-outils-section" aria-labelledby="cgt-hub-tools-title">
		<div class="cgt-outils-section__head">
			<h2 id="cgt-hub-tools-title" class="cgt-outils-section__title">
				<?php esc_html_e( 'Outils interactifs à votre service', 'cgt-wp-outils' ); ?>
			</h2>
			<p class="cgt-outils-section__lead">
				<?php esc_html_e( 'Des outils gratuits, souverains et 100 % exécutés dans votre navigateur : aucune donnée nominative n\'est transmise ni stockée sur nos serveurs.', 'cgt-wp-outils' ); ?>
			</p>
		</div>

		<div class="cgt-tools-grid cgt-tools-grid--2cols">
			<article class="cgt-tool-card">
				<div class="cgt-tool-card__top">
					<span class="cgt-tool-card__icon" aria-hidden="true">
						<?php echo CGT_Outils_Plugin::icon( 'book', 24 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</span>
					<span class="cgt-badge cgt-badge--red"><?php esc_html_e( 'Droit individuel • J-30', 'cgt-wp-outils' ); ?></span>
				</div>
				<h3 class="cgt-tool-card__title">
					<a href="<?php echo esc_url( $cfeses_url ); ?>">
						<?php esc_html_e( 'Formation syndicale (CFESES) & Générateur de congé', 'cgt-wp-outils' ); ?>
					</a>
				</h3>
				<p class="cgt-tool-card__desc">
					<?php esc_html_e( '12 jours ouvrables par an avec maintien intégral du salaire (18 jours pour les animateurs). Rédigez et imprimez votre demande officielle (Secteur privé, FPE, FPT, FPH) avec vérification automatique du délai légal de 30 jours.', 'cgt-wp-outils' ); ?>
				</p>
				<div class="cgt-tool-card__footer">
					<a href="<?php echo esc_url( $cfeses_url ); ?>" class="cgt-btn cgt-btn--primary">
						<?php esc_html_e( 'Générer ma demande CFESES →', 'cgt-wp-outils' ); ?>
					</a>
				</div>
			</article>

			<article class="cgt-tool-card">
				<div class="cgt-tool-card__top">
					<span class="cgt-tool-card__icon" aria-hidden="true">
						<?php echo CGT_Outils_Plugin::icon( 'shield', 24 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</span>
					<span class="cgt-badge cgt-badge--dark"><?php esc_html_e( '100 % Anonyme • Ariège 09', 'cgt-wp-outils' ); ?></span>
				</div>
				<h3 class="cgt-tool-card__title">
					<a href="<?php echo esc_url( $vss_url ); ?>">
						<?php esc_html_e( 'Espace VSS : Orientation anonyme & Annuaire Ariège (09)', 'cgt-wp-outils' ); ?>
					</a>
				</h3>
				<p class="cgt-tool-card__desc">
					<?php esc_html_e( "Victime, témoin ou élu·e : obtenez une feuille de route claire adaptée à votre statut (privé, fonction publique, hors travail), accédez aux numéros d'urgence et filtrez les associations et structures d'aide en Ariège par commune.", 'cgt-wp-outils' ); ?>
				</p>
				<div class="cgt-tool-card__footer">
					<a href="<?php echo esc_url( $vss_url ); ?>" class="cgt-btn cgt-btn--primary">
						<?php esc_html_e( "Ouvrir l'espace VSS & Annuaire →", 'cgt-wp-outils' ); ?>
					</a>
				</div>
			</article>

			<?php foreach ( $extra_child_pages as $child_page ) : ?>
				<?php
				if ( ! $child_page instanceof WP_Post ) {
					continue;
				}
				$child_url  = (string) get_permalink( $child_page->ID );
				$child_desc = trim( (string) $child_page->post_excerpt );
				if ( '' === $child_desc ) {
					$child_desc = wp_html_excerpt( wp_strip_all_tags( strip_shortcodes( (string) $child_page->post_content ) ), 160, '…' );
				}
				?>
				<article class="cgt-tool-card">
					<div class="cgt-tool-card__top">
						<span class="cgt-tool-card__icon" aria-hidden="true">
							<?php echo CGT_Outils_Plugin::icon( 'file-text', 24 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</span>
						<span class="cgt-badge cgt-badge--soft"><?php esc_html_e( 'Outil CGT', 'cgt-wp-outils' ); ?></span>
					</div>
					<h3 class="cgt-tool-card__title">
						<a href="<?php echo esc_url( $child_url ); ?>"><?php echo esc_html( get_the_title( $child_page->ID ) ); ?></a>
					</h3>
					<?php if ( '' !== $child_desc ) : ?>
						<p class="cgt-tool-card__desc"><?php echo esc_html( $child_desc ); ?></p>
					<?php endif; ?>
					<div class="cgt-tool-card__footer">
						<a href="<?php echo esc_url( $child_url ); ?>" class="cgt-btn cgt-btn--subtle">
							<?php esc_html_e( "Accéder à l'outil →", 'cgt-wp-outils' ); ?>
						</a>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	</section>

	<div class="cgt-callout cgt-callout--confidential" role="note">
		<h3 class="cgt-callout__title">
			<?php echo CGT_Outils_Plugin::icon( 'lock', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php esc_html_e( 'Permanence juridique & accueil confidentiel — Union Locale CGT Foix Haute-Ariège', 'cgt-wp-outils' ); ?>
		</h3>
		<p>
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: address, 2: phone */
					__( 'Besoin d\'un accompagnement personnalisé ou d\'un Conseiller du Salarié en Ariège ? Retrouvez-nous à %1$s ou appelez le %2$s.', 'cgt-wp-outils' ),
					(string) $ul_info['address'],
					(string) $ul_info['phone_display']
				)
			);
			?>
		</p>
		<p class="cgt-callout__actions">
			<a href="<?php echo esc_url( (string) $ul_info['permanence_url'] ); ?>" class="cgt-btn cgt-btn--primary">
				<?php esc_html_e( 'Demander une permanence confidentielle', 'cgt-wp-outils' ); ?>
			</a>
			<a href="<?php echo esc_url( 'tel:' . (string) $ul_info['phone'] ); ?>" class="cgt-btn cgt-btn--subtle">
				<?php echo CGT_Outils_Plugin::icon( 'phone', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php echo esc_html( (string) $ul_info['phone_display'] ); ?>
			</a>
		</p>
	</div>

	<section class="cgt-outils-section" aria-labelledby="cgt-hub-ressources-title">
		<div class="cgt-outils-section__head">
			<h2 id="cgt-hub-ressources-title" class="cgt-outils-section__title">
				<?php esc_html_e( 'Fiches pratiques, guides & tracts PDF', 'cgt-wp-outils' ); ?>
			</h2>
			<p class="cgt-outils-section__lead">
				<?php esc_html_e( 'Consultez nos repères juridiques, guides syndicaux et tracts à télécharger ou partager avec vos collègues.', 'cgt-wp-outils' ); ?>
			</p>
		</div>

		<?php
		echo CGT_Outils_Shortcodes::render_template(
			'partial-ressources.php',
			array(
				'items'         => $ressources,
				'filtre_themes' => true,
			)
		); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		?>
	</section>
</div>
