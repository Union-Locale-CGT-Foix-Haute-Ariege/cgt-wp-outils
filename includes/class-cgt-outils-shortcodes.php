<?php
/**
 * Déclaration et rendu des 5 shortcodes publics de `cgt-wp-outils`.
 *
 * - `[cgt_outils_hub]`
 * - `[cgt_outil_cfeses]`
 * - `[cgt_outil_vss]`
 * - `[cgt_annuaire theme="vss" filtre_villes="1"]`
 * - `[cgt_ressources theme="" type="" limit="12"]`
 *
 * @package CGT_Outils
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CGT_Outils_Shortcodes {

	/**
	 * Enregistre les 5 shortcodes WordPress.
	 */
	public static function init(): void {
		add_shortcode( 'cgt_outils_hub', array( __CLASS__, 'render_hub' ) );
		add_shortcode( 'cgt_outil_cfeses', array( __CLASS__, 'render_cfeses' ) );
		add_shortcode( 'cgt_outil_vss', array( __CLASS__, 'render_vss' ) );
		add_shortcode( 'cgt_annuaire', array( __CLASS__, 'render_annuaire' ) );
		add_shortcode( 'cgt_ressources', array( __CLASS__, 'render_ressources' ) );
	}

	/**
	 * Shortcode `[cgt_outils_hub]`.
	 *
	 * @param array<string, mixed>|string $atts Attributs du shortcode.
	 */
	public static function render_hub( array|string $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'limit_ressources' => 12,
			),
			is_array( $atts ) ? $atts : array(),
			'cgt_outils_hub'
		);

		wp_enqueue_style( 'cgt-outils' );
		wp_enqueue_script( 'cgt-outils-vss' );
		CGT_Outils_Plugin::mark_module_rendered( 'hub' );

		$settings   = CGT_Outils_Plugin::get_settings();
		$ul_info    = CGT_Outils_Plugin::get_ul_info();
		$cfeses_url = CGT_Outils_Plugin::get_tool_page_url( 'cfeses' );
		$vss_url    = CGT_Outils_Plugin::get_tool_page_url( 'vss' );

		// Pages enfants additionnelles éventuelles sous /outils/ (futurs modules).
		$extra_child_pages = array();
		$hub_page_id       = (int) $settings['hub_page_id'];
		if ( $hub_page_id > 0 ) {
			$exclude_ids = array_values(
				array_filter(
					array(
						(int) $settings['cfeses_page_id'],
						(int) $settings['vss_page_id'],
					)
				)
			);
			$children = get_posts(
				array(
					'post_type'      => 'page',
					'post_status'    => 'publish',
					'post_parent'    => $hub_page_id,
					'post__not_in'   => $exclude_ids,
					'posts_per_page' => 24,
					'orderby'        => array(
						'menu_order' => 'ASC',
						'title'      => 'ASC',
					),
					'no_found_rows'  => true,
				)
			);
			if ( is_array( $children ) ) {
				$extra_child_pages = $children;
			}
		}

		$ressources = CGT_Outils_Post_Types::query_ressources(
			array(
				'audience' => 'public',
				'limit'    => max( 1, min( 50, (int) $atts['limit_ressources'] ) ),
			)
		);

		return self::render_template(
			'hub-outils.php',
			array(
				'settings'          => $settings,
				'ul_info'           => $ul_info,
				'cfeses_url'        => $cfeses_url,
				'vss_url'           => $vss_url,
				'extra_child_pages' => $extra_child_pages,
				'ressources'        => $ressources,
			)
		);
	}

	/**
	 * Shortcode `[cgt_outil_cfeses]`.
	 *
	 * @param array<string, mixed>|string $atts Attributs du shortcode.
	 */
	public static function render_cfeses( array|string $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'show_calendar'  => '1',
				'show_resources' => '1',
			),
			is_array( $atts ) ? $atts : array(),
			'cgt_outil_cfeses'
		);

		wp_enqueue_style( 'cgt-outils' );
		wp_enqueue_script( 'cgt-outils-cfeses' );
		CGT_Outils_Plugin::mark_module_rendered( 'cfeses' );

		$generator = CGT_Outils_Letter_Engine::get_generator( 'cfeses' );
		$settings  = CGT_Outils_Plugin::get_settings();
		$ul_info   = CGT_Outils_Plugin::get_ul_info();

		$show_calendar  = self::parse_bool_attr( $atts['show_calendar'] );
		$show_resources = self::parse_bool_attr( $atts['show_resources'] );

		$trainings        = $show_calendar ? CGT_Outils_Calendar_Bridge::get_upcoming_trainings( 6 ) : array();
		$calendar_url     = CGT_Outils_Calendar_Bridge::get_calendar_formations_url();
		$calendar_active  = CGT_Outils_Calendar_Bridge::is_calendar_active();
		$ressources       = $show_resources
			? CGT_Outils_Post_Types::query_ressources(
				array(
					'audience' => 'public',
					'theme'    => 'formation-syndicale',
					'limit'    => 12,
				)
			)
			: array();

		return self::render_template(
			'outil-cfeses.php',
			array(
				'generator'       => $generator,
				'settings'        => $settings,
				'ul_info'         => $ul_info,
				'trainings'       => $trainings,
				'calendar_url'    => $calendar_url,
				'calendar_active' => $calendar_active,
				'show_calendar'   => $show_calendar,
				'show_resources'  => $show_resources,
				'ressources'      => $ressources,
			)
		);
	}

	/**
	 * Shortcode `[cgt_outil_vss]`.
	 *
	 * @param array<string, mixed>|string $atts Attributs du shortcode.
	 */
	public static function render_vss( array|string $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'show_directory'   => '1',
				'show_definitions' => '1',
				'show_resources'   => '1',
			),
			is_array( $atts ) ? $atts : array(),
			'cgt_outil_vss'
		);

		wp_enqueue_style( 'cgt-outils' );
		wp_enqueue_script( 'cgt-outils-vss' );
		CGT_Outils_Plugin::mark_module_rendered( 'vss' );

		$tree            = CGT_Outils_Decision_Engine::get_tree( 'vss' );
		$settings        = CGT_Outils_Plugin::get_settings();
		$ul_info         = CGT_Outils_Plugin::get_ul_info();
		$directory_items = CGT_Outils_Post_Types::query_annuaire(
			array(
				'theme' => 'vss',
				'limit' => 100,
			)
		);

		$show_directory   = self::parse_bool_attr( $atts['show_directory'] );
		$show_definitions = self::parse_bool_attr( $atts['show_definitions'] );
		$show_resources   = self::parse_bool_attr( $atts['show_resources'] );

		$ressources = $show_resources
			? CGT_Outils_Post_Types::query_ressources(
				array(
					'audience' => 'public',
					'theme'    => 'vss',
					'limit'    => 12,
				)
			)
			: array();

		return self::render_template(
			'outil-vss.php',
			array(
				'tree'             => $tree,
				'settings'         => $settings,
				'ul_info'          => $ul_info,
				'directory_items'  => $directory_items,
				'show_directory'   => $show_directory,
				'show_definitions' => $show_definitions,
				'show_resources'   => $show_resources,
				'ressources'       => $ressources,
			)
		);
	}

	/**
	 * Shortcode `[cgt_annuaire theme="vss" filtre_villes="1"]`.
	 *
	 * @param array<string, mixed>|string $atts Attributs du shortcode.
	 */
	public static function render_annuaire( array|string $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'theme'           => 'vss',
				'ville'           => '',
				'filtre_villes'   => '1',
				'filtre_missions' => '1',
				'limit'           => 100,
			),
			is_array( $atts ) ? $atts : array(),
			'cgt_annuaire'
		);

		wp_enqueue_style( 'cgt-outils' );
		wp_enqueue_script( 'cgt-outils-vss' );

		$items = CGT_Outils_Post_Types::query_annuaire(
			array(
				'theme' => sanitize_title( (string) $atts['theme'] ),
				'ville' => sanitize_text_field( (string) $atts['ville'] ),
				'limit' => max( 1, min( 200, (int) $atts['limit'] ) ),
			)
		);

		return self::render_template(
			'partial-annuaire.php',
			array(
				'items'           => $items,
				'theme'           => sanitize_title( (string) $atts['theme'] ),
				'filtre_villes'   => self::parse_bool_attr( $atts['filtre_villes'] ),
				'filtre_missions' => self::parse_bool_attr( $atts['filtre_missions'] ),
			)
		);
	}

	/**
	 * Shortcode `[cgt_ressources theme="" type="" limit="12"]`.
	 *
	 * @param array<string, mixed>|string $atts Attributs du shortcode.
	 */
	public static function render_ressources( array|string $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'audience'      => 'public',
				'theme'         => '',
				'type'          => '',
				'limit'         => 12,
				'filtre_themes' => '0',
			),
			is_array( $atts ) ? $atts : array(),
			'cgt_ressources'
		);

		$requested_audience = sanitize_key( (string) $atts['audience'] );
		if ( 'militant' === $requested_audience ) {
			$can_view_militant = CGT_Outils_Plugin::is_militant_unlocked();
			if ( ! $can_view_militant ) {
				// Fail-Closed strict : aucune requête exécutée et aucun HTML émis tant que la session militante n'est pas ouverte.
				return '';
			}
			$audience = 'militant';
		} else {
			$audience = 'public';
		}

		wp_enqueue_style( 'cgt-outils' );
		wp_enqueue_script( 'cgt-outils-vss' );

		$items = CGT_Outils_Post_Types::query_ressources(
			array(
				'audience' => $audience,
				'theme'    => sanitize_title( (string) $atts['theme'] ),
				'type'     => sanitize_key( (string) $atts['type'] ),
				'limit'    => max( 1, min( 100, (int) $atts['limit'] ) ),
			)
		);

		return self::render_template(
			'partial-ressources.php',
			array(
				'items'         => $items,
				'filtre_themes' => self::parse_bool_attr( $atts['filtre_themes'] ),
			)
		);
	}

	/**
	 * Charge proprement un fichier template de `templates/` avec variables isolées.
	 *
	 * @param string               $template_name Nom du fichier dans `templates/`.
	 * @param array<string, mixed> $context       Variables transmises au template.
	 */
	public static function render_template( string $template_name, array $context = array() ): string {
		$path = CGT_OUTILS_DIR . 'templates/' . ltrim( $template_name, '/' );
		if ( ! file_exists( $path ) ) {
			return '';
		}

		ob_start();
		( static function ( string $__template_path, array $__context ): void {
			// phpcs:ignore WordPress.PHP.DontExtract.extract_extract
			extract( $__context, EXTR_SKIP );
			require $__template_path;
		} )( $path, $context );

		return (string) ob_get_clean();
	}

	/**
	 * Convertit un attribut booléen de shortcode (`1`, `true`, `yes`, `oui`).
	 */
	private static function parse_bool_attr( mixed $value ): bool {
		if ( is_bool( $value ) ) {
			return $value;
		}
		return in_array( strtolower( trim( (string) $value ) ), array( '1', 'true', 'yes', 'oui', 'on' ), true );
	}
}
