<?php
/**
 * Template du Module 1 : Formation syndicale (CFESES) & Générateur de demande de congé (`[cgt_outil_cfeses]`).
 *
 * Fonctionnement 100 % côté client (navigateur) : aucune donnée saisie n'est envoyée au serveur
 * ni stockée en base de données, localStorage ou sessionStorage.
 *
 * @package CGT_Outils
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$gen_data         = is_array( $generator ?? null ) ? $generator : array();
$statuses         = is_array( $gen_data['statuses'] ?? null ) ? $gen_data['statuses'] : array();
$request_types    = is_array( $gen_data['request_types'] ?? null ) ? $gen_data['request_types'] : array();
$delivery_modes   = is_array( $gen_data['delivery_modes'] ?? null ) ? $gen_data['delivery_modes'] : array();
$stage_presets    = is_array( $gen_data['stage_presets'] ?? null ) ? $gen_data['stage_presets'] : array();
$default_organism = (string) ( $gen_data['default_organism'] ?? '' );
$default_city     = (string) ( $gen_data['default_city'] ?? 'Foix' );
$today_ymd        = wp_date( 'Y-m-d' );
$instance_id      = 'cgt-cfeses-' . wp_unique_id();
?>
<div class="cgt-outils-app cgt-outils-cfeses" id="<?php echo esc_attr( $instance_id ); ?>" data-cgt-cfeses-root>
	<script type="application/json" data-cgt-cfeses-config><?php echo wp_json_encode( $gen_data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></script>

	<!-- 1. Rappel du droit légal -->
	<div class="cgt-callout cgt-callout--info cgt-no-print" role="note">
		<h2 class="cgt-callout__title">
			<?php echo CGT_Outils_Plugin::icon( 'info', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php esc_html_e( 'Votre droit légal à la formation syndicale (CFESES)', 'cgt-wp-outils' ); ?>
		</h2>
		<ul class="cgt-callout__list">
			<li><strong><?php esc_html_e( 'Ouvert à toutes et tous :', 'cgt-wp-outils' ); ?></strong> <?php esc_html_e( 'tous les salariés du secteur privé et tous les agents publics (titulaires ou contractuels), syndiqués ou non.', 'cgt-wp-outils' ); ?></li>
			<li><strong><?php esc_html_e( 'Durée :', 'cgt-wp-outils' ); ?></strong> <?php esc_html_e( 'jusqu\'à 12 jours ouvrables par an (porté à 18 jours pour les animateurs de stages et salariés appelés à exercer des responsabilités syndicales).', 'cgt-wp-outils' ); ?></li>
			<li><strong><?php esc_html_e( 'Maintien intégral de la rémunération :', 'cgt-wp-outils' ); ?></strong> <?php esc_html_e( 'votre salaire ou traitement est intégralement maintenu par l\'employeur ou l\'administration pendant le stage.', 'cgt-wp-outils' ); ?></li>
			<li><strong><?php esc_html_e( 'Délai légal impératif :', 'cgt-wp-outils' ); ?></strong> <?php esc_html_e( 'votre demande écrite doit être remise à l\'employeur au moins 30 jours calendaires avant le début du stage.', 'cgt-wp-outils' ); ?></li>
		</ul>
	</div>

	<!-- 2. Pont dynamique vers cgt-wp-calendar -->
	<?php if ( ! empty( $show_calendar ) ) : ?>
		<section class="cgt-cfeses-calendar cgt-no-print" aria-labelledby="cgt-cfeses-stages-title">
			<div class="cgt-cfeses-calendar__head">
				<div>
					<h2 id="cgt-cfeses-stages-title" class="cgt-outils-section__title">
						<?php esc_html_e( 'Prochains stages de formation syndicale', 'cgt-wp-outils' ); ?>
					</h2>
					<p class="cgt-outils-section__lead">
						<?php esc_html_e( 'Sélectionnez une session programmée pour pré-remplir automatiquement l\'intitulé et les dates dans le générateur.', 'cgt-wp-outils' ); ?>
					</p>
				</div>
				<a href="<?php echo esc_url( $calendar_url ); ?>" class="cgt-btn cgt-btn--subtle">
					<?php esc_html_e( 'Voir le calendrier formations →', 'cgt-wp-outils' ); ?>
				</a>
			</div>

			<?php if ( ! empty( $trainings ) ) : ?>
				<div class="cgt-tools-grid cgt-cfeses-stages-grid">
					<?php foreach ( $trainings as $stage ) : ?>
						<article class="cgt-tool-card cgt-stage-card">
							<div class="cgt-stage-card__badges">
								<span class="cgt-badge cgt-badge--red"><?php echo esc_html( (string) $stage['date_label'] ); ?></span>
								<?php if ( ! empty( $stage['is_within_deadline'] ) ) : ?>
									<span class="cgt-badge cgt-badge--ok"><?php echo esc_html( (string) $stage['deadline_cfeses'] ); ?></span>
								<?php else : ?>
									<span class="cgt-badge cgt-badge--warn"><?php esc_html_e( 'Délai J-30 dépassé', 'cgt-wp-outils' ); ?></span>
								<?php endif; ?>
							</div>
							<h3 class="cgt-tool-card__title"><?php echo esc_html( (string) $stage['title'] ); ?></h3>
							<p class="cgt-tool-card__desc">
								<?php echo CGT_Outils_Plugin::icon( 'map-pin', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<?php echo esc_html( (string) $stage['location'] ); ?>
							</p>
							<?php if ( '' !== (string) $stage['description'] ) : ?>
								<p class="cgt-tool-card__desc"><?php echo esc_html( (string) $stage['description'] ); ?></p>
							<?php endif; ?>
							<div class="cgt-tool-card__footer cgt-stage-card__actions">
								<button
									type="button"
									class="cgt-btn cgt-btn--primary"
									data-cgt-prefill-stage
									data-stage-title="<?php echo esc_attr( (string) $stage['title'] ); ?>"
									data-stage-start="<?php echo esc_attr( (string) $stage['start_date'] ); ?>"
									data-stage-end="<?php echo esc_attr( (string) $stage['end_date'] ); ?>"
								>
									<?php esc_html_e( 'Pré-remplir le générateur avec ce stage', 'cgt-wp-outils' ); ?>
								</button>
								<?php if ( '' !== (string) $stage['url'] ) : ?>
									<a href="<?php echo esc_url( (string) $stage['url'] ); ?>" class="cgt-link-inline">
										<?php esc_html_e( 'Détails', 'cgt-wp-outils' ); ?>
									</a>
								<?php endif; ?>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			<?php else : ?>
				<div class="cgt-callout cgt-callout--soft">
					<p>
						<?php
						if ( ! empty( $calendar_active ) ) {
							esc_html_e( 'Aucun stage de formation syndicale à venir n\'est encore publié dans le calendrier. Vous pouvez saisir librement vos dates dans le générateur ci-dessous ou consulter l\'agenda complet.', 'cgt-wp-outils' );
						} else {
							esc_html_e( 'Consultez le calendrier de l\'Union Locale pour connaître les prochaines dates de stages ou renseignez directement vos dates ci-dessous.', 'cgt-wp-outils' );
						}
						?>
					</p>
				</div>
			<?php endif; ?>
		</section>
	<?php endif; ?>

	<!-- 3. Garantie RGPD 100 % côté client -->
	<div class="cgt-callout cgt-callout--confidential cgt-no-print" role="note">
		<h3 class="cgt-callout__title">
			<?php echo CGT_Outils_Plugin::icon( 'lock', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php esc_html_e( 'Confidentialité garantie : outil 100 % côté navigateur', 'cgt-wp-outils' ); ?>
		</h3>
		<p>
			<?php esc_html_e( 'Les informations saisies ci-dessous (nom, prénom, employeur, dates) servent uniquement à mettre en page votre lettre sur votre écran. Elles ne sont jamais envoyées au serveur ni enregistrées en base de données.', 'cgt-wp-outils' ); ?>
		</p>
	</div>

	<!-- 4. Générateur interactif 2 colonnes -->
	<section class="cgt-tool-panel cgt-tool-panel--split" aria-labelledby="cgt-cfeses-gen-title">
		<div class="cgt-tool-panel__form cgt-no-print">
			<h2 id="cgt-cfeses-gen-title" class="cgt-panel-heading">
				<?php esc_html_e( '1. Vos informations & dates de stage', 'cgt-wp-outils' ); ?>
			</h2>

			<form class="cgt-cfeses-form" data-cgt-cfeses-form autocomplete="off" novalidate>
				<fieldset class="cgt-fieldset">
					<legend class="cgt-fieldset__legend"><?php esc_html_e( 'Cadre légal & statut', 'cgt-wp-outils' ); ?></legend>

					<div class="cgt-field">
						<label class="cgt-label" for="<?php echo esc_attr( $instance_id ); ?>-status">
							<?php esc_html_e( 'Statut professionnel', 'cgt-wp-outils' ); ?>
						</label>
						<select class="cgt-select" id="<?php echo esc_attr( $instance_id ); ?>-status" data-field="status">
							<?php foreach ( $statuses as $status_key => $status_cfg ) : ?>
								<option value="<?php echo esc_attr( (string) $status_key ); ?>">
									<?php echo esc_html( (string) ( $status_cfg['label'] ?? $status_key ) ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<p class="cgt-help" data-cgt-law-hint></p>
					</div>

					<div class="cgt-field">
						<label class="cgt-label" for="<?php echo esc_attr( $instance_id ); ?>-request-type">
							<?php esc_html_e( 'Type de demande', 'cgt-wp-outils' ); ?>
						</label>
						<select class="cgt-select" id="<?php echo esc_attr( $instance_id ); ?>-request-type" data-field="request_type">
							<?php foreach ( $request_types as $rt ) : ?>
								<option value="<?php echo esc_attr( (string) ( $rt['id'] ?? 'standard' ) ); ?>">
									<?php echo esc_html( (string) ( $rt['label'] ?? '' ) ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="cgt-field">
						<label class="cgt-label" for="<?php echo esc_attr( $instance_id ); ?>-delivery">
							<?php esc_html_e( 'Mode de remise à l\'employeur / l\'administration', 'cgt-wp-outils' ); ?>
						</label>
						<select class="cgt-select" id="<?php echo esc_attr( $instance_id ); ?>-delivery" data-field="delivery_mode">
							<?php foreach ( $delivery_modes as $dm ) : ?>
								<option value="<?php echo esc_attr( (string) ( $dm['id'] ?? 'lrar' ) ); ?>">
									<?php echo esc_html( (string) ( $dm['label'] ?? '' ) ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>
				</fieldset>

				<fieldset class="cgt-fieldset">
					<legend class="cgt-fieldset__legend"><?php esc_html_e( 'Identité du demandeur', 'cgt-wp-outils' ); ?></legend>

					<div class="cgt-field-row cgt-field-row--3">
						<div class="cgt-field">
							<label class="cgt-label" for="<?php echo esc_attr( $instance_id ); ?>-civilite"><?php esc_html_e( 'Civilité (optionnel)', 'cgt-wp-outils' ); ?></label>
							<select class="cgt-select" id="<?php echo esc_attr( $instance_id ); ?>-civilite" data-field="civilite">
								<option value=""><?php esc_html_e( 'Neutre / Aucune', 'cgt-wp-outils' ); ?></option>
								<option value="Madame"><?php esc_html_e( 'Madame', 'cgt-wp-outils' ); ?></option>
								<option value="Monsieur"><?php esc_html_e( 'Monsieur', 'cgt-wp-outils' ); ?></option>
							</select>
						</div>
						<div class="cgt-field">
							<label class="cgt-label" for="<?php echo esc_attr( $instance_id ); ?>-prenom"><?php esc_html_e( 'Prénom', 'cgt-wp-outils' ); ?></label>
							<input type="text" class="cgt-input" id="<?php echo esc_attr( $instance_id ); ?>-prenom" data-field="prenom" placeholder="<?php esc_attr_e( 'Ex. Camille', 'cgt-wp-outils' ); ?>" />
						</div>
						<div class="cgt-field">
							<label class="cgt-label" for="<?php echo esc_attr( $instance_id ); ?>-nom"><?php esc_html_e( 'Nom', 'cgt-wp-outils' ); ?></label>
							<input type="text" class="cgt-input" id="<?php echo esc_attr( $instance_id ); ?>-nom" data-field="nom" placeholder="<?php esc_attr_e( 'Ex. Dupont', 'cgt-wp-outils' ); ?>" />
						</div>
					</div>

					<div class="cgt-field">
						<label class="cgt-label" for="<?php echo esc_attr( $instance_id ); ?>-adresse"><?php esc_html_e( 'Adresse personnelle', 'cgt-wp-outils' ); ?></label>
						<textarea class="cgt-textarea" rows="2" id="<?php echo esc_attr( $instance_id ); ?>-adresse" data-field="adresse" placeholder="<?php esc_attr_e( "12 rue de la République\n09000 Foix", 'cgt-wp-outils' ); ?>"></textarea>
					</div>

					<div class="cgt-field">
						<label class="cgt-label" for="<?php echo esc_attr( $instance_id ); ?>-poste" data-cgt-job-label><?php esc_html_e( 'Poste / Grade / Service', 'cgt-wp-outils' ); ?></label>
						<input type="text" class="cgt-input" id="<?php echo esc_attr( $instance_id ); ?>-poste" data-field="poste" placeholder="<?php esc_attr_e( 'Ex. Technicien·ne — Service maintenance', 'cgt-wp-outils' ); ?>" />
					</div>
				</fieldset>

				<fieldset class="cgt-fieldset">
					<legend class="cgt-fieldset__legend"><?php esc_html_e( 'Destinataire (Employeur / Administration)', 'cgt-wp-outils' ); ?></legend>

					<div class="cgt-field">
						<label class="cgt-label" for="<?php echo esc_attr( $instance_id ); ?>-employeur" data-cgt-employer-label><?php esc_html_e( 'Entreprise / Collectivité / Établissement', 'cgt-wp-outils' ); ?></label>
						<input type="text" class="cgt-input" id="<?php echo esc_attr( $instance_id ); ?>-employeur" data-field="employeur_nom" placeholder="<?php esc_attr_e( 'Ex. Entreprise Martin / Mairie de Foix', 'cgt-wp-outils' ); ?>" />
					</div>

					<div class="cgt-field">
						<label class="cgt-label" for="<?php echo esc_attr( $instance_id ); ?>-qualite"><?php esc_html_e( 'Qualité du destinataire', 'cgt-wp-outils' ); ?></label>
						<input type="text" class="cgt-input" id="<?php echo esc_attr( $instance_id ); ?>-qualite" data-field="destinataire_qualite" value="Madame, Monsieur le Directeur" />
					</div>

					<div class="cgt-field">
						<label class="cgt-label" for="<?php echo esc_attr( $instance_id ); ?>-employeur-adresse"><?php esc_html_e( 'Adresse postale du destinataire', 'cgt-wp-outils' ); ?></label>
						<textarea class="cgt-textarea" rows="2" id="<?php echo esc_attr( $instance_id ); ?>-employeur-adresse" data-field="employeur_adresse" placeholder="<?php esc_attr_e( "Zone industrielle\n09000 Foix", 'cgt-wp-outils' ); ?>"></textarea>
					</div>
				</fieldset>

				<fieldset class="cgt-fieldset">
					<legend class="cgt-fieldset__legend"><?php esc_html_e( 'Détails du stage & contrôle J-30', 'cgt-wp-outils' ); ?></legend>

					<div class="cgt-field">
						<label class="cgt-label" for="<?php echo esc_attr( $instance_id ); ?>-stage-preset"><?php esc_html_e( 'Stage CGT', 'cgt-wp-outils' ); ?></label>
						<select class="cgt-select" id="<?php echo esc_attr( $instance_id ); ?>-stage-preset" data-field="stage_preset">
							<?php foreach ( $stage_presets as $preset ) : ?>
								<option value="<?php echo esc_attr( (string) $preset ); ?>"><?php echo esc_html( (string) $preset ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="cgt-field" data-cgt-custom-stage-wrap hidden>
						<label class="cgt-label" for="<?php echo esc_attr( $instance_id ); ?>-stage-custom"><?php esc_html_e( 'Intitulé libre du stage', 'cgt-wp-outils' ); ?></label>
						<input type="text" class="cgt-input" id="<?php echo esc_attr( $instance_id ); ?>-stage-custom" data-field="stage_custom" placeholder="<?php esc_attr_e( 'Précisez l\'intitulé exact du stage', 'cgt-wp-outils' ); ?>" />
					</div>

					<div class="cgt-field-row cgt-field-row--3">
						<div class="cgt-field">
							<label class="cgt-label" for="<?php echo esc_attr( $instance_id ); ?>-start"><?php esc_html_e( 'Date de début', 'cgt-wp-outils' ); ?></label>
							<input type="date" class="cgt-input" id="<?php echo esc_attr( $instance_id ); ?>-start" data-field="date_debut" />
						</div>
						<div class="cgt-field">
							<label class="cgt-label" for="<?php echo esc_attr( $instance_id ); ?>-end"><?php esc_html_e( 'Date de fin', 'cgt-wp-outils' ); ?></label>
							<input type="date" class="cgt-input" id="<?php echo esc_attr( $instance_id ); ?>-end" data-field="date_fin" />
						</div>
						<div class="cgt-field">
							<label class="cgt-label" for="<?php echo esc_attr( $instance_id ); ?>-days"><?php esc_html_e( 'Nombre de jours', 'cgt-wp-outils' ); ?></label>
							<input type="number" class="cgt-input" id="<?php echo esc_attr( $instance_id ); ?>-days" data-field="nb_jours" min="0.5" max="18" step="0.5" placeholder="Auto" />
						</div>
					</div>

					<!-- Zone dynamique de contrôle intelligent J-30 -->
					<div class="cgt-j30-box" data-cgt-j30-status aria-live="polite"></div>

					<div class="cgt-field">
						<label class="cgt-label" for="<?php echo esc_attr( $instance_id ); ?>-organisme"><?php esc_html_e( 'Organisme agréé de formation', 'cgt-wp-outils' ); ?></label>
						<textarea class="cgt-textarea" rows="2" id="<?php echo esc_attr( $instance_id ); ?>-organisme" data-field="organisme"><?php echo esc_textarea( $default_organism ); ?></textarea>
					</div>

					<div class="cgt-field-row cgt-field-row--2">
						<div class="cgt-field">
							<label class="cgt-label" for="<?php echo esc_attr( $instance_id ); ?>-ville"><?php esc_html_e( 'Fait à (ville)', 'cgt-wp-outils' ); ?></label>
							<input type="text" class="cgt-input" id="<?php echo esc_attr( $instance_id ); ?>-ville" data-field="ville_redaction" value="<?php echo esc_attr( $default_city ); ?>" />
						</div>
						<div class="cgt-field">
							<label class="cgt-label" for="<?php echo esc_attr( $instance_id ); ?>-date-redac"><?php esc_html_e( 'Date de rédaction', 'cgt-wp-outils' ); ?></label>
							<input type="date" class="cgt-input" id="<?php echo esc_attr( $instance_id ); ?>-date-redac" data-field="date_redaction" value="<?php echo esc_attr( $today_ymd ); ?>" />
						</div>
					</div>
				</fieldset>

				<div class="cgt-form-footer-actions">
					<button type="button" class="cgt-btn cgt-btn--subtle" data-cgt-cfeses-reset>
						<?php esc_html_e( 'Réinitialiser le formulaire', 'cgt-wp-outils' ); ?>
					</button>
				</div>
			</form>
		</div>

		<div class="cgt-tool-panel__preview">
			<div class="cgt-preview-toolbar cgt-no-print">
				<h2 class="cgt-panel-heading cgt-panel-heading--sm">
					<?php esc_html_e( '2. Aperçu du courrier officiel A4', 'cgt-wp-outils' ); ?>
				</h2>
				<div class="cgt-preview-toolbar__actions">
					<button type="button" class="cgt-btn cgt-btn--primary" data-cgt-cfeses-print>
						<?php echo CGT_Outils_Plugin::icon( 'printer', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php esc_html_e( 'Imprimer / Enregistrer en PDF', 'cgt-wp-outils' ); ?>
					</button>
					<button type="button" class="cgt-btn cgt-btn--subtle" data-cgt-cfeses-copy>
						<?php echo CGT_Outils_Plugin::icon( 'copy', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span data-cgt-copy-label><?php esc_html_e( 'Copier le texte du courrier', 'cgt-wp-outils' ); ?></span>
					</button>
				</div>
			</div>

			<div class="cgt-printable-document cgt-letter-doc" data-cgt-cfeses-preview aria-live="polite">
				<p class="cgt-help"><?php esc_html_e( 'Chargement de l\'aperçu du courrier…', 'cgt-wp-outils' ); ?></p>
			</div>
		</div>
	</section>

	<!-- 5. Guides & fiches formation syndicale -->
	<?php if ( ! empty( $show_resources ) && ! empty( $ressources ) ) : ?>
		<section class="cgt-outils-section cgt-no-print" aria-labelledby="cgt-cfeses-docs-title">
			<div class="cgt-outils-section__head">
				<h2 id="cgt-cfeses-docs-title" class="cgt-outils-section__title">
					<?php esc_html_e( 'Guides, tracts & fiches sur la formation syndicale', 'cgt-wp-outils' ); ?>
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
