<?php
/**
 * Pont optionnel sans erreur fatale vers l'extension compagnon `cgt-wp-calendar`.
 *
 * Permet d'afficher les prochains stages de formation syndicale (taxonomie `cgt_event_type`,
 * terme `formation-syndicale`) dans le module CFESES et dans l'enrichissement API Mobile
 * (filtre `cgt_militant_verified_payload` de `cgt-wp-militant`),
 * avec pré-remplissage en un clic du générateur (intitulé + dates début/fin).
 *
 * @package CGT_Outils
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CGT_Outils_Calendar_Bridge {

	/**
	 * Indique si l'extension `cgt-wp-calendar` est active et exploitable.
	 */
	public static function is_calendar_active(): bool {
		return class_exists( 'CGT_Cal_Event_Service' ) && post_type_exists( 'cgt_event' );
	}

	/**
	 * Retourne l'URL du calendrier filtrée sur les formations syndicales.
	 */
	public static function get_calendar_formations_url(): string {
		$base = home_url( '/calendrier/' );

		if ( function_exists( 'cgt_fha_get_options' ) ) {
			$opts = cgt_fha_get_options();
			if ( is_array( $opts ) && ! empty( $opts['calendar_url'] ) ) {
				$base = (string) $opts['calendar_url'];
			}
		} elseif ( class_exists( 'CGT_Cal_Settings' ) && method_exists( 'CGT_Cal_Settings', 'get' ) ) {
			$page_id = absint( CGT_Cal_Settings::get( 'calendar_page_id', 0 ) );
			if ( $page_id > 0 ) {
				$permalink = get_permalink( $page_id );
				if ( is_string( $permalink ) && '' !== $permalink ) {
					$base = $permalink;
				}
			}
		}

		return add_query_arg( 'type', 'formation-syndicale', $base );
	}

	/**
	 * Retourne les prochains stages de formation syndicale issus de `cgt-wp-calendar`.
	 * Ne lève jamais d'erreur si `cgt-wp-calendar` est désactivé ou vide.
	 *
	 * @param int $limit Nombre maximal de stages retournés.
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_upcoming_trainings( int $limit = 6 ): array {
		if ( ! self::is_calendar_active() ) {
			return array();
		}

		$limit = max( 1, min( 20, $limit ) );
		$items = array();

		try {
			$result = CGT_Cal_Event_Service::query_events(
				array(
					'include_past' => false,
					'type'         => 'formation-syndicale',
					'per_page'     => $limit,
					'page'         => 1,
					'order'        => 'ASC',
				)
			);

			$raw_events = is_array( $result['items'] ?? null ) ? $result['items'] : array();

			// Repli sur tout terme `cgt_event_type` contenant « formation » si le slug exact est vide.
			if ( empty( $raw_events ) && taxonomy_exists( 'cgt_event_type' ) ) {
				$terms = get_terms(
					array(
						'taxonomy'   => 'cgt_event_type',
						'hide_empty' => true,
					)
				);
				if ( is_array( $terms ) ) {
					foreach ( $terms as $term ) {
						if ( $term instanceof WP_Term && false !== stripos( $term->slug . ' ' . $term->name, 'formation' ) ) {
							$alt = CGT_Cal_Event_Service::query_events(
								array(
									'include_past' => false,
									'type'         => (string) $term->slug,
									'per_page'     => $limit,
									'page'         => 1,
									'order'        => 'ASC',
								)
							);
							if ( ! empty( $alt['items'] ) && is_array( $alt['items'] ) ) {
								$raw_events = $alt['items'];
								break;
							}
						}
					}
				}
			}

			$tz        = wp_timezone();
			$today_ymd = ( new DateTimeImmutable( 'today', $tz ) )->format( 'Y-m-d' );
			$today_dt  = new DateTimeImmutable( $today_ymd . ' 00:00:00', $tz );

			foreach ( $raw_events as $ev ) {
				if ( ! is_array( $ev ) ) {
					continue;
				}
				if ( isset( $ev['status']['code'] ) && 'cancelled' === (string) $ev['status']['code'] ) {
					continue;
				}

				$start_date = substr( (string) ( $ev['start_local'] ?? '' ), 0, 10 );
				$end_date   = substr( (string) ( $ev['end_local'] ?? '' ), 0, 10 );
				if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $start_date ) ) {
					continue;
				}
				if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $end_date ) || $end_date < $start_date ) {
					$end_date = $start_date;
				}

				$start_dt        = new DateTimeImmutable( $start_date . ' 00:00:00', $tz );
				$deadline_dt     = $start_dt->modify( '-30 days' );
				$diff_days       = (int) $today_dt->diff( $start_dt )->format( '%r%a' );
				$within_deadline = $diff_days >= 30;

				$location_parts = array_filter(
					array(
						trim( (string) ( $ev['location']['name'] ?? '' ) ),
						trim( (string) ( $ev['location']['address'] ?? '' ) ),
					)
				);
				$location_str   = ! empty( $location_parts )
					? implode( ' — ', $location_parts )
					: 'Ariège (voir fiche événement)';

				$date_label = trim( (string) ( $ev['formatted_date_box']['date_label'] ?? '' ) );
				if ( '' === $date_label ) {
					$date_label = $start_date === $end_date
						? wp_date( 'd/m/Y', $start_dt->getTimestamp() )
						: sprintf(
							'Du %s au %s',
							wp_date( 'd/m/Y', $start_dt->getTimestamp() ),
							wp_date( 'd/m/Y', ( new DateTimeImmutable( $end_date . ' 00:00:00', $tz ) )->getTimestamp() )
						);
				}

				$items[] = array(
					'id'                 => (int) ( $ev['id'] ?? 0 ),
					'title'              => (string) ( $ev['title'] ?? '' ),
					'start_date'         => $start_date,
					'end_date'           => $end_date,
					'date_label'         => $date_label,
					'deadline_date'      => $deadline_dt->format( 'Y-m-d' ),
					'deadline_cfeses'    => sprintf( 'À demander au plus tard le %s', $deadline_dt->format( 'd/m/Y' ) ),
					'days_remaining'     => $diff_days,
					'is_within_deadline' => $within_deadline,
					'location'           => $location_str,
					'url'                => (string) ( $ev['url'] ?? '' ),
					'description'        => (string) ( $ev['excerpt'] ?? $ev['description_plain'] ?? '' ),
				);
			}
		} catch ( Throwable $e ) {
			return array();
		}

		return $items;
	}
}
