<?php
/**
 * Template du Module 2 : Espace VSS, Assistant d'orientation anonyme,
 * Annuaire Ariège (09), Définitions légales & Guides PDF (`[cgt_outil_vss]`).
 *
 * Fonctionnement 100 % côté client et anonyme : aucune réponse n'est envoyée au serveur,
 * stockée dans localStorage/sessionStorage ni inscrite dans l'historique URL.
 *
 * @package CGT_Outils
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$tree_data      = is_array( $tree ?? null ) ? $tree : array();
$quick_exit_url = esc_url( (string) ( $settings['vss_quick_exit_url'] ?? 'https://meteofrance.com' ) );
if ( '' === $quick_exit_url ) {
	$quick_exit_url = 'https://meteofrance.com';
}
$emergencies = is_array( $tree_data['emergency_numbers'] ?? null ) ? $tree_data['emergency_numbers'] : array();
$definitions = is_array( $tree_data['definitions'] ?? null ) ? $tree_data['definitions'] : array();
$dir_items   = is_array( $directory_items ?? null ) ? $directory_items : array();
$instance_id = 'cgt-vss-' . wp_unique_id();
?>
<div class="cgt-outils-app cgt-outils-vss" id="<?php echo esc_attr( $instance_id ); ?>" data-cgt-vss-root data-quick-exit-url="<?php echo esc_attr( $quick_exit_url ); ?>">
	<script type="application/json" data-cgt-vss-tree><?php echo wp_json_encode( $tree_data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></script>
	<script type="application/json" data-cgt-vss-directory><?php echo wp_json_encode( $dir_items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></script>

	<?php if ( ! CGT_Outils_Plugin::is_quick_exit_header_rendered() ) : ?>
		<div class="cgt-vss-top-guard cgt-vss-top-guard--inline cgt-no-print" role="region" aria-label="<?php esc_attr_e( 'Sortie rapide de sécurité', 'cgt-wp-outils' ); ?>">
			<div class="cgt-vss-top-guard__inner">
				<span class="cgt-vss-top-guard__note">
					<?php echo CGT_Outils_Plugin::icon( 'lock', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php esc_html_e( 'Appuyez deux fois sur Échap ou cliquez ici pour quitter cette page immédiatement.', 'cgt-wp-outils' ); ?></span>
				</span>
				<button type="button" class="cgt-quick-exit" data-cgt-quick-exit="<?php echo esc_attr( $quick_exit_url ); ?>">
					<?php esc_html_e( 'Quitter vite (Échap × 2)', 'cgt-wp-outils' ); ?>
				</button>
			</div>
		</div>
	<?php endif; ?>

	<!-- Bouton flottant permanent « Quitter vite » -->
	<button
		type="button"
		class="cgt-quick-exit cgt-quick-exit--floating cgt-no-print"
		data-cgt-quick-exit="<?php echo esc_attr( $quick_exit_url ); ?>"
		aria-label="<?php esc_attr_e( 'Quitter cette page rapidement vers un site neutre', 'cgt-wp-outils' ); ?>"
	>
		<?php esc_html_e( 'Quitter vite', 'cgt-wp-outils' ); ?>
	</button>

	<!-- A. Bandeau d'urgence immédiate -->
	<div class="cgt-callout cgt-callout--danger" role="region" aria-labelledby="cgt-vss-urgence-title">
		<h2 id="cgt-vss-urgence-title" class="cgt-callout__title">
			<?php echo CGT_Outils_Plugin::icon( 'alert-triangle', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php esc_html_e( 'Urgence immédiate — Numéros gratuits et accessibles 24h/24', 'cgt-wp-outils' ); ?>
		</h2>
		<div class="cgt-emergency-grid">
			<?php foreach ( $emergencies as $em ) : ?>
				<?php
				$num    = (string) ( $em['number'] ?? '' );
				$tel    = (string) ( $em['tel'] ?? $num );
				$action = 'sms' === (string) ( $em['action'] ?? 'tel' ) ? 'sms' : 'tel';
				$href   = $action . ':' . preg_replace( '/[^0-9+]/', '', $tel );
				?>
				<a href="<?php echo esc_attr( $href ); ?>" class="cgt-emergency-card">
					<span class="cgt-emergency-card__number"><?php echo esc_html( $num ); ?></span>
					<span class="cgt-emergency-card__label"><?php echo esc_html( (string) ( $em['label'] ?? '' ) ); ?></span>
					<span class="cgt-emergency-card__detail"><?php echo esc_html( (string) ( $em['detail'] ?? '' ) ); ?></span>
				</a>
			<?php endforeach; ?>
		</div>
	</div>

	<!-- Encart confidentialité absolue -->
	<div class="cgt-callout cgt-callout--confidential cgt-no-print" role="note">
		<h3 class="cgt-callout__title">
			<?php echo CGT_Outils_Plugin::icon( 'lock', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php esc_html_e( 'Assistant 100 % anonyme — Aucune trace enregistrée', 'cgt-wp-outils' ); ?>
		</h3>
		<p>
			<?php esc_html_e( 'Cet assistant d\'orientation fonctionne entièrement dans votre navigateur. Aucune réponse sélectionnée n\'est envoyée au serveur, loguée ni enregistrée dans votre appareil (ni cookie, ni localStorage, ni historique). Le bouton « Quitter vite » ou la touche Échap appuyée deux fois remplace immédiatement cette page par un site neutre.', 'cgt-wp-outils' ); ?>
		</p>
	</div>

	<!-- B. Assistant d'orientation interactif en 3 étapes -->
	<section class="cgt-tool-panel cgt-vss-wizard" aria-labelledby="cgt-vss-wizard-title" data-cgt-vss-wizard>
		<div class="cgt-vss-wizard__head cgt-no-print">
			<h2 id="cgt-vss-wizard-title" class="cgt-panel-heading">
				<?php esc_html_e( 'Assistant d\'orientation VSS (3 étapes anonymes)', 'cgt-wp-outils' ); ?>
			</h2>
			<ol class="cgt-stepper" data-cgt-vss-stepper>
				<li class="cgt-stepper__step is-active" data-step-indicator="1" aria-current="step"><?php esc_html_e( '1. Ma situation', 'cgt-wp-outils' ); ?></li>
				<li class="cgt-stepper__step" data-step-indicator="2"><?php esc_html_e( '2. Contexte & urgence', 'cgt-wp-outils' ); ?></li>
				<li class="cgt-stepper__step" data-step-indicator="3"><?php esc_html_e( '3. Feuille de route & contacts 09', 'cgt-wp-outils' ); ?></li>
			</ol>
		</div>

		<!-- Conteneur d'écran dynamique (rempli en Vanilla ES6, avec contenu initial accessible Étape 1) -->
		<div class="cgt-vss-wizard__stage" data-cgt-vss-stage aria-live="polite">
			<div class="cgt-vss-step" data-step-panel="1">
				<h3 class="cgt-vss-question__title"><?php esc_html_e( 'Quelle est votre situation aujourd\'hui ?', 'cgt-wp-outils' ); ?></h3>
				<div class="cgt-choice-grid">
					<?php
					$step1_choices = is_array( $tree_data['steps'][0]['choices'] ?? null ) ? $tree_data['steps'][0]['choices'] : array();
					foreach ( $step1_choices as $choice ) :
						?>
						<button
							type="button"
							class="cgt-choice-card"
							data-vss-select-role="<?php echo esc_attr( (string) ( $choice['id'] ?? '' ) ); ?>"
							aria-pressed="false"
						>
							<span class="cgt-choice-card__title"><?php echo esc_html( (string) ( $choice['title'] ?? '' ) ); ?></span>
							<span class="cgt-choice-card__desc"><?php echo esc_html( (string) ( $choice['desc'] ?? '' ) ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>
			</div>
		</div>

		<!-- Conteneur dédié à la feuille de route (ne reçoit `.cgt-printable-document` qu'à l'étape 3) -->
		<div class="cgt-vss-roadmap-wrap" data-cgt-vss-roadmap hidden></div>

		<div class="cgt-vss-wizard__nav cgt-no-print" data-cgt-vss-nav hidden>
			<button type="button" class="cgt-btn cgt-btn--subtle" data-cgt-vss-back>
				<?php esc_html_e( '← Retour', 'cgt-wp-outils' ); ?>
			</button>
			<button type="button" class="cgt-btn cgt-btn--subtle" data-cgt-vss-restart>
				<?php esc_html_e( 'Recommencer', 'cgt-wp-outils' ); ?>
			</button>
		</div>
	</section>

	<!-- C. Annuaire complet des structures locales en Ariège (09) -->
	<?php if ( ! empty( $show_directory ) ) : ?>
		<section class="cgt-outils-section cgt-no-print" id="annuaire-vss-09" aria-labelledby="cgt-vss-directory-title">
			<div class="cgt-outils-section__head">
				<h2 id="cgt-vss-directory-title" class="cgt-outils-section__title">
					<?php esc_html_e( 'Annuaire local des associations & structures d\'aide en Ariège (09)', 'cgt-wp-outils' ); ?>
				</h2>
				<p class="cgt-outils-section__lead">
					<?php esc_html_e( 'Filtrez instantanément par commune de permanence ou par mission pour trouver un accompagnement près de chez vous.', 'cgt-wp-outils' ); ?>
				</p>
			</div>

			<?php
			echo CGT_Outils_Shortcodes::render_template(
				'partial-annuaire.php',
				array(
					'items'           => $dir_items,
					'theme'           => 'vss',
					'filtre_villes'   => true,
					'filtre_missions' => true,
				)
			); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			?>
		</section>
	<?php endif; ?>

	<!-- D. Définitions légales en accordéons HTML5 natifs -->
	<?php if ( ! empty( $show_definitions ) && ! empty( $definitions ) ) : ?>
		<section class="cgt-outils-section cgt-no-print" id="definitions-vss" aria-labelledby="cgt-vss-defs-title">
			<div class="cgt-outils-section__head">
				<h2 id="cgt-vss-defs-title" class="cgt-outils-section__title">
					<?php esc_html_e( 'Repères & définitions légales clés', 'cgt-wp-outils' ); ?>
				</h2>
				<p class="cgt-outils-section__lead">
					<?php esc_html_e( 'Nommer les faits permet de faire reconnaître ses droits et d\'engager la responsabilité de l\'employeur ou de l\'auteur.', 'cgt-wp-outils' ); ?>
				</p>
			</div>

			<div class="cgt-legal-accordions">
				<?php foreach ( $definitions as $def ) : ?>
					<details class="cgt-legal-accordion">
						<summary class="cgt-legal-accordion__summary">
							<span class="cgt-legal-accordion__title"><?php echo esc_html( (string) ( $def['title'] ?? '' ) ); ?></span>
							<?php if ( ! empty( $def['law'] ) ) : ?>
								<span class="cgt-legal-accordion__law"><?php echo esc_html( (string) $def['law'] ); ?></span>
							<?php endif; ?>
						</summary>
						<div class="cgt-legal-accordion__body">
							<p><?php echo esc_html( (string) ( $def['text'] ?? '' ) ); ?></p>
						</div>
					</details>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>

	<!-- E. Guides & Tracts PDF VSS -->
	<?php if ( ! empty( $show_resources ) && ! empty( $ressources ) ) : ?>
		<section class="cgt-outils-section cgt-no-print" id="guides-vss" aria-labelledby="cgt-vss-guides-title">
			<div class="cgt-outils-section__head">
				<h2 id="cgt-vss-guides-title" class="cgt-outils-section__title">
					<?php esc_html_e( 'Guides, violentomètre & tracts PDF sur les VSS', 'cgt-wp-outils' ); ?>
				</h2>
			</div>
			<?php
			echo CGT_Outils_Shortcodes::render_template(
				'partial-ressources.php',
				array(
					'items'         => $ressources,
					'filtre_themes' => false,
				)
			); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			?>
		</section>
	<?php endif; ?>
</div>
