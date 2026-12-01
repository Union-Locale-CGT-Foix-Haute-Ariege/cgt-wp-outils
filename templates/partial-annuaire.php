<?php
/**
 * Template réutilisable de l'Annuaire local Ariège (`[cgt_annuaire]`).
 *
 * Variables disponibles :
 * - array $items
 * - string $theme
 * - bool $filtre_villes
 * - bool $filtre_missions
 *
 * @package CGT_Outils
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$entries        = is_array( $items ?? null ) ? $items : array();
$ordered_villes = CGT_Outils_Seeder::get_default_villes();
$present_villes = array();
$present_badges = array();

foreach ( $entries as $entry ) {
	foreach ( (array) ( $entry['cities'] ?? array() ) as $c ) {
		$present_villes[ sanitize_title( (string) $c ) ] = (string) $c;
	}
	foreach ( (array) ( $entry['badges'] ?? array() ) as $b ) {
		$present_badges[ sanitize_title( (string) $b ) ] = (string) $b;
	}
}

$filter_villes_list = array();
foreach ( $ordered_villes as $v_name ) {
	$v_slug = sanitize_title( $v_name );
	if ( isset( $present_villes[ $v_slug ] ) ) {
		$filter_villes_list[ $v_slug ] = $present_villes[ $v_slug ];
		unset( $present_villes[ $v_slug ] );
	}
}
foreach ( $present_villes as $v_slug => $v_name ) {
	$filter_villes_list[ $v_slug ] = $v_name;
}

asort( $present_badges );
$dir_id = 'cgt-dir-' . wp_unique_id();
?>
<div class="cgt-directory-wrap" id="<?php echo esc_attr( $dir_id ); ?>" data-cgt-directory>
	<?php if ( ! empty( $entries ) && ( ! empty( $filtre_villes ) || ! empty( $filtre_missions ) ) ) : ?>
		<div class="cgt-directory-filters">
			<?php if ( ! empty( $filtre_villes ) && ! empty( $filter_villes_list ) ) : ?>
				<div class="cgt-filter-group" role="group" aria-label="<?php esc_attr_e( 'Filtrer par commune de permanence', 'cgt-wp-outils' ); ?>">
					<span class="cgt-filter-group__label"><?php esc_html_e( 'Commune :', 'cgt-wp-outils' ); ?></span>
					<div class="cgt-filter-pills">
						<button type="button" class="cgt-filter-pill is-active" data-dir-city="all" aria-pressed="true">
							<?php esc_html_e( 'Toutes les communes', 'cgt-wp-outils' ); ?>
						</button>
						<?php foreach ( $filter_villes_list as $city_slug => $city_label ) : ?>
							<button type="button" class="cgt-filter-pill" data-dir-city="<?php echo esc_attr( $city_slug ); ?>" aria-pressed="false">
								<?php echo esc_html( $city_label ); ?>
							</button>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $filtre_missions ) && ! empty( $present_badges ) ) : ?>
				<div class="cgt-filter-group" role="group" aria-label="<?php esc_attr_e( 'Filtrer par mission', 'cgt-wp-outils' ); ?>">
					<span class="cgt-filter-group__label"><?php esc_html_e( 'Mission :', 'cgt-wp-outils' ); ?></span>
					<div class="cgt-filter-pills">
						<button type="button" class="cgt-filter-pill is-active" data-dir-mission="all" aria-pressed="true">
							<?php esc_html_e( 'Toutes les missions', 'cgt-wp-outils' ); ?>
						</button>
						<?php foreach ( $present_badges as $badge_slug => $badge_label ) : ?>
							<button type="button" class="cgt-filter-pill" data-dir-mission="<?php echo esc_attr( $badge_slug ); ?>" aria-pressed="false">
								<?php echo esc_html( $badge_label ); ?>
							</button>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>

			<p class="cgt-directory-count" data-dir-count aria-live="polite">
				<?php
				echo esc_html(
					sprintf(
						/* translators: %d: number of structures */
						_n( '%d structure affichée', '%d structures affichées', count( $entries ), 'cgt-wp-outils' ),
						count( $entries )
					)
				);
				?>
			</p>
		</div>
	<?php endif; ?>

	<?php if ( empty( $entries ) ) : ?>
		<div class="cgt-callout cgt-callout--info">
			<p><?php esc_html_e( 'Aucune structure enregistrée pour ce thème pour le moment.', 'cgt-wp-outils' ); ?></p>
		</div>
	<?php else : ?>
		<div class="cgt-directory-grid" data-dir-grid>
			<?php foreach ( $entries as $entry ) : ?>
				<?php
				$city_slugs_attr    = implode( ',', array_map( 'sanitize_title', (array) ( $entry['cities'] ?? array() ) ) );
				$mission_slugs_attr = implode( ',', array_map( 'sanitize_title', (array) ( $entry['badges'] ?? array() ) ) );
				$maps_url           = '' !== (string) ( $entry['gps_query'] ?? '' )
					? 'https://www.openstreetmap.org/search?query=' . rawurlencode( (string) $entry['gps_query'] )
					: '';
				?>
				<article
					class="cgt-directory-card"
					data-dir-card
					data-cities="<?php echo esc_attr( $city_slugs_attr ); ?>"
					data-missions="<?php echo esc_attr( $mission_slugs_attr ); ?>"
				>
					<?php if ( ! empty( $entry['badges'] ) ) : ?>
						<div class="cgt-directory-card__badges">
							<?php foreach ( (array) $entry['badges'] as $badge ) : ?>
								<span class="cgt-badge cgt-badge--soft"><?php echo esc_html( (string) $badge ); ?></span>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>

					<h3 class="cgt-directory-card__title"><?php echo esc_html( (string) $entry['title'] ); ?></h3>

					<?php if ( '' !== (string) ( $entry['description'] ?? '' ) ) : ?>
						<p class="cgt-directory-card__desc"><?php echo esc_html( (string) $entry['description'] ); ?></p>
					<?php endif; ?>

					<dl class="cgt-directory-card__details">
						<?php if ( '' !== (string) ( $entry['address'] ?? '' ) ) : ?>
							<div class="cgt-directory-card__row">
								<dt><?php esc_html_e( 'Siège :', 'cgt-wp-outils' ); ?></dt>
								<dd><?php echo esc_html( (string) $entry['address'] ); ?></dd>
							</div>
						<?php endif; ?>

						<?php if ( '' !== (string) ( $entry['permanences'] ?? '' ) ) : ?>
							<div class="cgt-directory-card__row">
								<dt><?php esc_html_e( 'Permanences :', 'cgt-wp-outils' ); ?></dt>
								<dd><?php echo esc_html( (string) $entry['permanences'] ); ?></dd>
							</div>
						<?php endif; ?>
					</dl>

					<?php if ( ! empty( $entry['cities'] ) ) : ?>
						<div class="cgt-location-tags" aria-label="<?php esc_attr_e( 'Communes couvertes', 'cgt-wp-outils' ); ?>">
							<?php foreach ( (array) $entry['cities'] as $city_name ) : ?>
								<span class="cgt-location-tag"><?php echo esc_html( (string) $city_name ); ?></span>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>

					<div class="cgt-directory-card__actions">
						<?php if ( '' !== (string) ( $entry['phone'] ?? '' ) && '' !== (string) ( $entry['phone_tel'] ?? '' ) ) : ?>
							<a href="<?php echo esc_attr( 'tel:' . (string) $entry['phone_tel'] ); ?>" class="cgt-btn cgt-btn--primary cgt-directory-tel">
								<?php echo CGT_Outils_Plugin::icon( 'phone', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span><?php echo esc_html( (string) $entry['phone'] ); ?></span>
							</a>
						<?php endif; ?>

						<?php if ( '' !== (string) ( $entry['phone_secondary'] ?? '' ) && '' !== (string) ( $entry['phone_secondary_tel'] ?? '' ) ) : ?>
							<a href="<?php echo esc_attr( 'tel:' . (string) $entry['phone_secondary_tel'] ); ?>" class="cgt-btn cgt-btn--subtle cgt-directory-tel">
								<?php echo CGT_Outils_Plugin::icon( 'phone', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span><?php echo esc_html( (string) $entry['phone_secondary'] ); ?></span>
							</a>
						<?php endif; ?>

						<?php if ( '' !== (string) ( $entry['email'] ?? '' ) ) : ?>
							<a href="<?php echo esc_attr( 'mailto:' . (string) $entry['email'] ); ?>" class="cgt-btn cgt-btn--subtle cgt-directory-tel">
								<?php echo CGT_Outils_Plugin::icon( 'mail', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span><?php echo esc_html( (string) $entry['email'] ); ?></span>
							</a>
						<?php endif; ?>

						<?php if ( '' !== $maps_url ) : ?>
							<a href="<?php echo esc_url( $maps_url ); ?>" target="_blank" rel="noopener noreferrer" class="cgt-btn cgt-btn--ghost cgt-directory-tel">
								<?php echo CGT_Outils_Plugin::icon( 'map-pin', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span><?php esc_html_e( 'Itinéraire', 'cgt-wp-outils' ); ?></span>
							</a>
						<?php endif; ?>

						<?php if ( '' !== (string) ( $entry['website'] ?? '' ) ) : ?>
							<a href="<?php echo esc_url( (string) $entry['website'] ); ?>" target="_blank" rel="noopener noreferrer" class="cgt-btn cgt-btn--ghost cgt-directory-tel">
								<?php echo CGT_Outils_Plugin::icon( 'external-link', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span><?php esc_html_e( 'Site / Contact', 'cgt-wp-outils' ); ?></span>
							</a>
						<?php endif; ?>
					</div>
				</article>
			<?php endforeach; ?>
		</div>

		<div class="cgt-callout cgt-callout--info" data-dir-empty hidden>
			<p><?php esc_html_e( 'Aucune structure ne correspond exactement à ces critères. Essayez de réinitialiser le filtre de commune ou de mission.', 'cgt-wp-outils' ); ?></p>
		</div>
	<?php endif; ?>
</div>
