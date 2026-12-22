<?php
/**
 * Enregistrement des Custom Post Types (`cgt_ressource`, `cgt_annuaire`),
 * taxonomies, metaboxes sécurisées, colonnes d'administration et requêtes optimisées.
 *
 * @package CGT_Outils
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CGT_Outils_Post_Types {

	public const CPT_RESSOURCE       = 'cgt_ressource';
	public const TAX_RESSOURCE_THEME = 'cgt_ressource_theme';

	public const CPT_ANNUAIRE       = 'cgt_annuaire';
	public const TAX_ANNUAIRE_THEME = 'cgt_annuaire_theme';
	public const TAX_ANNUAIRE_VILLE = 'cgt_annuaire_ville';

	/**
	 * Enregistre les hooks WordPress associés aux CPTs, metaboxes et colonnes admin.
	 */
	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register_all' ), 5 );

		// Verrouillage Fail-Closed des fiches `cgt_ressource` d'audience "militant".
		add_filter( 'rest_cgt_ressource_query', array( __CLASS__, 'filter_rest_ressource_query' ), 10, 2 );
		add_filter( 'rest_request_before_callbacks', array( __CLASS__, 'guard_wp_v2_ressource_rest' ), 10, 3 );
		add_filter( 'wp_sitemaps_post_types', array( __CLASS__, 'exclude_cpts_from_sitemaps' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'filter_public_queries' ) );
		add_action( 'template_redirect', array( __CLASS__, 'guard_singular_militant_ressource' ) );

		if ( is_admin() ) {
			add_action( 'add_meta_boxes', array( __CLASS__, 'register_meta_boxes' ) );
			add_action( 'save_post_' . self::CPT_RESSOURCE, array( __CLASS__, 'save_ressource_meta' ), 10, 2 );
			add_action( 'save_post_' . self::CPT_ANNUAIRE, array( __CLASS__, 'save_annuaire_meta' ), 10, 2 );

			add_filter( 'manage_' . self::CPT_RESSOURCE . '_posts_columns', array( __CLASS__, 'ressource_columns' ) );
			add_action( 'manage_' . self::CPT_RESSOURCE . '_posts_custom_column', array( __CLASS__, 'render_ressource_column' ), 10, 2 );

			add_filter( 'manage_' . self::CPT_ANNUAIRE . '_posts_columns', array( __CLASS__, 'annuaire_columns' ) );
			add_action( 'manage_' . self::CPT_ANNUAIRE . '_posts_custom_column', array( __CLASS__, 'render_annuaire_column' ), 10, 2 );
		}
	}

	/**
	 * Enregistre les 2 CPTs et les 3 taxonomies (appelé sur `init` et à l'activation).
	 */
	public static function register_all(): void {
		register_post_type(
			self::CPT_RESSOURCE,
			array(
				'labels'              => array(
					'name'               => __( 'Fiches & Tracts PDF', 'cgt-wp-outils' ),
					'singular_name'      => __( 'Fiche / Ressource', 'cgt-wp-outils' ),
					'menu_name'          => __( 'Fiches & Tracts', 'cgt-wp-outils' ),
					'add_new'            => __( 'Ajouter', 'cgt-wp-outils' ),
					'add_new_item'       => __( 'Ajouter une fiche ou un tract PDF', 'cgt-wp-outils' ),
					'edit_item'          => __( 'Modifier la ressource', 'cgt-wp-outils' ),
					'new_item'           => __( 'Nouvelle ressource', 'cgt-wp-outils' ),
					'view_item'          => __( 'Voir la ressource', 'cgt-wp-outils' ),
					'search_items'       => __( 'Rechercher une ressource', 'cgt-wp-outils' ),
					'not_found'          => __( 'Aucune ressource trouvée.', 'cgt-wp-outils' ),
					'not_found_in_trash' => __( 'Aucune ressource dans la corbeille.', 'cgt-wp-outils' ),
					'all_items'          => __( 'Fiches & Tracts', 'cgt-wp-outils' ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'show_ui'             => true,
				'show_in_menu'        => false,
				'show_in_rest'        => true,
				'exclude_from_search' => true,
				'has_archive'         => false,
				'rewrite'             => false,
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
				'supports'            => array( 'title', 'editor', 'excerpt', 'page-attributes' ),
			)
		);

		register_taxonomy(
			self::TAX_RESSOURCE_THEME,
			array( self::CPT_RESSOURCE ),
			array(
				'labels'            => array(
					'name'          => __( 'Thèmes des ressources', 'cgt-wp-outils' ),
					'singular_name' => __( 'Thème', 'cgt-wp-outils' ),
					'all_items'     => __( 'Tous les thèmes', 'cgt-wp-outils' ),
					'edit_item'     => __( 'Modifier le thème', 'cgt-wp-outils' ),
					'add_new_item'  => __( 'Ajouter un thème', 'cgt-wp-outils' ),
					'menu_name'     => __( 'Thèmes', 'cgt-wp-outils' ),
				),
				'hierarchical'      => true,
				'public'            => false,
				'show_ui'           => true,
				'show_in_rest'      => true,
				'show_admin_column' => false,
				'rewrite'           => false,
			)
		);

		register_post_type(
			self::CPT_ANNUAIRE,
			array(
				'labels'              => array(
					'name'               => __( 'Annuaire Ariège (09)', 'cgt-wp-outils' ),
					'singular_name'      => __( 'Structure / Contact', 'cgt-wp-outils' ),
					'menu_name'          => __( 'Annuaire Ariège', 'cgt-wp-outils' ),
					'add_new'            => __( 'Ajouter', 'cgt-wp-outils' ),
					'add_new_item'       => __( 'Ajouter une structure locale', 'cgt-wp-outils' ),
					'edit_item'          => __( 'Modifier la structure', 'cgt-wp-outils' ),
					'new_item'           => __( 'Nouvelle structure', 'cgt-wp-outils' ),
					'view_item'          => __( 'Voir la structure', 'cgt-wp-outils' ),
					'search_items'       => __( 'Rechercher dans l\'annuaire', 'cgt-wp-outils' ),
					'not_found'          => __( 'Aucune structure trouvée.', 'cgt-wp-outils' ),
					'not_found_in_trash' => __( 'Aucune structure dans la corbeille.', 'cgt-wp-outils' ),
					'all_items'          => __( 'Annuaire Ariège', 'cgt-wp-outils' ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'show_ui'             => true,
				'show_in_menu'        => false,
				'show_in_rest'        => true,
				'exclude_from_search' => true,
				'has_archive'         => false,
				'rewrite'             => false,
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
				'supports'            => array( 'title', 'editor', 'excerpt' ),
			)
		);

		register_taxonomy(
			self::TAX_ANNUAIRE_THEME,
			array( self::CPT_ANNUAIRE ),
			array(
				'labels'            => array(
					'name'          => __( 'Thèmes d\'annuaire', 'cgt-wp-outils' ),
					'singular_name' => __( 'Thème d\'annuaire', 'cgt-wp-outils' ),
					'all_items'     => __( 'Tous les thèmes', 'cgt-wp-outils' ),
					'edit_item'     => __( 'Modifier le thème', 'cgt-wp-outils' ),
					'add_new_item'  => __( 'Ajouter un thème', 'cgt-wp-outils' ),
					'menu_name'     => __( 'Thèmes d\'annuaire', 'cgt-wp-outils' ),
				),
				'hierarchical'      => true,
				'public'            => false,
				'show_ui'           => true,
				'show_in_rest'      => true,
				'show_admin_column' => false,
				'rewrite'           => false,
			)
		);

		register_taxonomy(
			self::TAX_ANNUAIRE_VILLE,
			array( self::CPT_ANNUAIRE ),
			array(
				'labels'            => array(
					'name'          => __( 'Communes de permanence (09)', 'cgt-wp-outils' ),
					'singular_name' => __( 'Commune', 'cgt-wp-outils' ),
					'all_items'     => __( 'Toutes les communes', 'cgt-wp-outils' ),
					'edit_item'     => __( 'Modifier la commune', 'cgt-wp-outils' ),
					'add_new_item'  => __( 'Ajouter une commune', 'cgt-wp-outils' ),
					'menu_name'     => __( 'Communes', 'cgt-wp-outils' ),
				),
				'hierarchical'      => false,
				'public'            => false,
				'show_ui'           => true,
				'show_in_rest'      => true,
				'show_admin_column' => false,
				'rewrite'           => false,
			)
		);
	}

	/**
	 * Construit la clause `meta_query` excluant les fiches `cgt_ressource` marquées "militant".
	 *
	 * @return array<string, mixed>
	 */
	public static function get_public_audience_meta_query(): array {
		return array(
			'relation' => 'OR',
			array(
				'key'     => '_cgt_ressource_audience',
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => '_cgt_ressource_audience',
				'value'   => 'militant',
				'compare' => '!=',
			),
		);
	}

	/**
	 * Garde-fou Fail-Closed sur les routes natives `/wp/v2/cgt_ressource`.
	 * Préserve l'éditeur Gutenberg en back-office (`edit_posts`), bloque tout accès public.
	 *
	 * @param mixed                  $response Réponse pré-calculée.
	 * @param array<string, mixed>   $handler  Callback de route.
	 * @param WP_REST_Request        $request  Requête REST courante.
	 * @return mixed
	 */
	public static function guard_wp_v2_ressource_rest( mixed $response, array $handler, WP_REST_Request $request ): mixed {
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$route = (string) $request->get_route();
		if (
			( $route === '/wp/v2/' . self::CPT_RESSOURCE || str_starts_with( $route, '/wp/v2/' . self::CPT_RESSOURCE . '/' ) )
			&& ! current_user_can( 'edit_posts' )
		) {
			return new WP_Error(
				'cgt_outils_rest_forbidden',
				__( 'Accès restreint aux rédacteurs autorisés.', 'cgt-wp-outils' ),
				array( 'status' => 403 )
			);
		}

		return $response;
	}

	/**
	 * Défense en profondeur sur les requêtes REST `/wp/v2/cgt_ressource`.
	 *
	 * @param array<string, mixed> $args    Arguments WP_Query REST.
	 * @param WP_REST_Request      $request Requête REST courante.
	 * @return array<string, mixed>
	 */
	public static function filter_rest_ressource_query( array $args, WP_REST_Request $request ): array {
		if ( current_user_can( 'edit_posts' ) ) {
			return $args;
		}

		$existing_meta = isset( $args['meta_query'] ) && is_array( $args['meta_query'] ) ? $args['meta_query'] : array();
		$existing_meta[] = self::get_public_audience_meta_query();
		if ( count( $existing_meta ) > 1 ) {
			$existing_meta['relation'] = 'AND';
		}
		$args['meta_query'] = $existing_meta;

		return $args;
	}

	/**
	 * Exclut les CPT internes `cgt_ressource` et `cgt_annuaire` des sitemaps XML natifs.
	 *
	 * @param array<string, mixed> $post_types Types de contenu exposés au sitemap.
	 * @return array<string, mixed>
	 */
	public static function exclude_cpts_from_sitemaps( array $post_types ): array {
		unset( $post_types[ self::CPT_RESSOURCE ], $post_types[ self::CPT_ANNUAIRE ] );
		return $post_types;
	}

	/**
	 * Exclut côté SQL les fiches `cgt_ressource` d'audience "militant" des requêtes publiques
	 * (recherche, archives, requêtes mixtes `'any'`) lorsque la session militante n'est pas ouverte.
	 */
	public static function filter_public_queries( WP_Query $query ): void {
		if ( is_admin() || current_user_can( 'edit_posts' ) || CGT_Outils_Plugin::is_militant_unlocked() ) {
			return;
		}

		$post_type = $query->get( 'post_type' );
		$targets_ressource = false;

		if ( $query->is_search() ) {
			$targets_ressource = true;
		} elseif ( self::CPT_RESSOURCE === $post_type || 'any' === $post_type ) {
			$targets_ressource = true;
		} elseif ( is_array( $post_type ) && ( in_array( self::CPT_RESSOURCE, $post_type, true ) || in_array( 'any', $post_type, true ) ) ) {
			$targets_ressource = true;
		}

		if ( ! $targets_ressource ) {
			return;
		}

		$meta_query = $query->get( 'meta_query' );
		$meta_query = is_array( $meta_query ) ? $meta_query : array();
		$meta_query[] = self::get_public_audience_meta_query();
		if ( count( $meta_query ) > 1 && ! isset( $meta_query['relation'] ) ) {
			$meta_query['relation'] = 'AND';
		}

		$query->set( 'meta_query', $meta_query );
	}

	/**
	 * Bloque l'accès single direct (404 stricte) à toute fiche `cgt_ressource` marquée "militant"
	 * sans session militante active ni droit d'édition.
	 */
	public static function guard_singular_militant_ressource(): void {
		if ( ! is_singular( self::CPT_RESSOURCE ) ) {
			return;
		}

		$post_id = (int) get_queried_object_id();
		if ( $post_id <= 0 ) {
			return;
		}

		$audience = (string) get_post_meta( $post_id, '_cgt_ressource_audience', true );
		if ( 'militant' !== $audience ) {
			return;
		}

		if ( current_user_can( 'edit_posts' ) || CGT_Outils_Plugin::is_militant_unlocked() ) {
			return;
		}

		global $wp_query;
		if ( isset( $wp_query ) && is_object( $wp_query ) && method_exists( $wp_query, 'set_404' ) ) {
			$wp_query->set_404();
		}
		status_header( 404 );
		nocache_headers();
	}

	/**
	 * Libellés des types de ressources.
	 *
	 * @return array<string, string>
	 */
	public static function get_ressource_types(): array {
		return array(
			'fiche'  => __( 'Fiche pratique', 'cgt-wp-outils' ),
			'guide'  => __( 'Guide complet', 'cgt-wp-outils' ),
			'tract'  => __( 'Tract / Affiche', 'cgt-wp-outils' ),
			'modele' => __( 'Modèle de courrier', 'cgt-wp-outils' ),
		);
	}

	/**
	 * Libellés des audiences.
	 *
	 * @return array<string, string>
	 */
	public static function get_audience_choices(): array {
		return array(
			'public'   => __( 'Public (Tous salariés & syndiqués)', 'cgt-wp-outils' ),
			'militant' => __( 'Militant (Réservé Espace Militant / Élus — protégé par cgt-wp-militant)', 'cgt-wp-outils' ),
		);
	}

	/**
	 * Libellés des badges de mission prédéfinis de l'annuaire.
	 *
	 * @return array<int, string>
	 */
	public static function get_default_mission_badges(): array {
		return array(
			'Écoute',
			'Soins',
			'Juridique',
			'Judiciaire',
			'Accueil de jour',
			'Soutien',
			'Soutien psychologique',
			'Emploi',
			'Hospitalier',
			'Enfance',
			'Prévention',
			'Signalement',
			'Collectif',
			'Sensibilisation',
			'Entraide',
			'Syndicat',
			'Travail',
			'Confidentialité',
			'Institution',
			'Droit du travail',
			'Urgence',
		);
	}

	/**
	 * Tags d'orientation VSS reconnus par l'assistant interactif.
	 *
	 * @return array<string, string>
	 */
	public static function get_vss_tag_choices(): array {
		return array(
			'travail'    => __( 'Travail / Défense professionnelle', 'cgt-wp-outils' ),
			'soins'      => __( 'Soins / Santé / Hospitalier', 'cgt-wp-outils' ),
			'ecoute'     => __( 'Écoute / Accueil / Soutien', 'cgt-wp-outils' ),
			'judiciaire' => __( 'Juridique / Démarches judiciaires', 'cgt-wp-outils' ),
			'enfant'     => __( 'Enfance / Mineur·e·s / Inceste', 'cgt-wp-outils' ),
			'collectif'  => __( 'Collectif / Entraide / Sensibilisation', 'cgt-wp-outils' ),
			'urgence'    => __( 'Urgence / Mise à l\'abri', 'cgt-wp-outils' ),
		);
	}

	/**
	 * Déclare les metaboxes des deux CPTs.
	 */
	public static function register_meta_boxes(): void {
		add_meta_box(
			'cgt_ressource_meta',
			__( 'Paramètres de la fiche & Document PDF', 'cgt-wp-outils' ),
			array( __CLASS__, 'render_ressource_meta_box' ),
			self::CPT_RESSOURCE,
			'normal',
			'high'
		);

		add_meta_box(
			'cgt_annuaire_meta',
			__( 'Coordonnées, Permanences & Orientation VSS', 'cgt-wp-outils' ),
			array( __CLASS__, 'render_annuaire_meta_box' ),
			self::CPT_ANNUAIRE,
			'normal',
			'high'
		);
	}

	/**
	 * Rendu de la metabox `cgt_ressource`.
	 */
	public static function render_ressource_meta_box( WP_Post $post ): void {
		wp_nonce_field( 'cgt_ressource_save_meta', 'cgt_ressource_meta_nonce' );

		$audience = (string) get_post_meta( $post->ID, '_cgt_ressource_audience', true );
		if ( ! in_array( $audience, array( 'public', 'militant' ), true ) ) {
			$audience = 'public';
		}

		$res_type = (string) get_post_meta( $post->ID, '_cgt_ressource_type', true );
		$types    = self::get_ressource_types();
		if ( ! array_key_exists( $res_type, $types ) ) {
			$res_type = 'fiche';
		}

		$pdf_id   = absint( get_post_meta( $post->ID, '_cgt_ressource_pdf_id', true ) );
		$pdf_url  = $pdf_id > 0 ? (string) wp_get_attachment_url( $pdf_id ) : (string) get_post_meta( $post->ID, '_cgt_ressource_pdf_url', true );
		$pdf_size = (string) get_post_meta( $post->ID, '_cgt_ressource_pdf_size', true );
		$pdf_name = $pdf_id > 0 ? basename( (string) get_attached_file( $pdf_id ) ) : ( '' !== $pdf_url ? basename( $pdf_url ) : '' );
		?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="cgt_ressource_audience"><?php esc_html_e( 'Audience', 'cgt-wp-outils' ); ?></label></th>
				<td>
					<select id="cgt_ressource_audience" name="cgt_ressource_audience">
						<?php foreach ( self::get_audience_choices() as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $audience, $key ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Les fiches « Militant » sont exclues par défaut de toutes les routes et vues publiques (comportement Fail-Closed) et délivrées uniquement après validation du Code Militant par cgt-wp-militant.', 'cgt-wp-outils' ); ?></p>
					<?php if ( CGT_Outils_Plugin::is_militant_plugin_active() ) : ?>
						<p class="description" style="margin-top:6px; color:#15803d;">
							<?php esc_html_e( "Le contrôle d'accès par Code Militant est actif et géré par l'extension Code Militant (cgt-wp-militant).", 'cgt-wp-outils' ); ?>
							<?php if ( current_user_can( 'manage_options' ) ) : ?>
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=cgt-militant' ) ); ?>"><?php esc_html_e( 'Gérer dans Code Militant →', 'cgt-wp-outils' ); ?></a>
							<?php endif; ?>
						</p>
					<?php else : ?>
						<p class="description" style="margin-top:6px; color:#b45309;">
							<?php esc_html_e( "Extension cgt-wp-militant non détectée : par sécurité, les ressources marquées « Militant » restent masquées au public et à l'application mobile tant que cgt-wp-militant n'est pas activée.", 'cgt-wp-outils' ); ?>
						</p>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="cgt_ressource_type"><?php esc_html_e( 'Type de ressource', 'cgt-wp-outils' ); ?></label></th>
				<td>
					<select id="cgt_ressource_type" name="cgt_ressource_type">
						<?php foreach ( $types as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $res_type, $key ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="cgt_ressource_pdf_id"><?php esc_html_e( 'Fichier PDF joint (Médiathèque)', 'cgt-wp-outils' ); ?></label></th>
				<td>
					<input type="hidden" id="cgt_ressource_pdf_id" name="cgt_ressource_pdf_id" value="<?php echo esc_attr( (string) $pdf_id ); ?>" />
					<div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin-bottom:8px;">
						<button type="button" class="button button-secondary" id="cgt_ressource_pdf_select">
							<?php esc_html_e( 'Choisir un PDF dans la Médiathèque', 'cgt-wp-outils' ); ?>
						</button>
						<button type="button" class="button" id="cgt_ressource_pdf_remove" <?php echo $pdf_id <= 0 && '' === $pdf_url ? 'style="display:none;"' : ''; ?>>
							<?php esc_html_e( 'Retirer le PDF', 'cgt-wp-outils' ); ?>
						</button>
					</div>
					<div id="cgt_ressource_pdf_preview">
						<?php if ( '' !== $pdf_url ) : ?>
							<p style="margin:0;">
								<strong><?php echo esc_html( '' !== $pdf_name ? $pdf_name : $pdf_url ); ?></strong>
								<?php if ( '' !== $pdf_size ) : ?>
									<span>(<?php echo esc_html( $pdf_size ); ?>)</span>
								<?php endif; ?>
								— <a href="<?php echo esc_url( $pdf_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Ouvrir le PDF', 'cgt-wp-outils' ); ?></a>
							</p>
						<?php else : ?>
							<p class="description" style="margin:0;"><?php esc_html_e( 'Aucun fichier PDF sélectionné (la fiche reste consultable en texte seul sur le site et l\'application mobile).', 'cgt-wp-outils' ); ?></p>
						<?php endif; ?>
					</div>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="cgt_ressource_order"><?php esc_html_e( 'Ordre d\'affichage', 'cgt-wp-outils' ); ?></label></th>
				<td>
					<input type="number" id="cgt_ressource_order" name="cgt_ressource_order" value="<?php echo esc_attr( (string) (int) $post->menu_order ); ?>" class="small-text" min="0" step="1" />
					<p class="description"><?php esc_html_e( 'Plus le nombre est petit, plus la fiche apparaît en haut (synchronisé avec l\'ordre WordPress). Utilisez aussi le champ « Extrait » pour le résumé court.', 'cgt-wp-outils' ); ?></p>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Sauvegarde sécurisée des métadonnées `cgt_ressource`.
	 */
	public static function save_ressource_meta( int $post_id, WP_Post $post ): void {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( empty( $_POST['cgt_ressource_meta_nonce'] ) ) {
			return;
		}
		$nonce = sanitize_text_field( (string) wp_unslash( $_POST['cgt_ressource_meta_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'cgt_ressource_save_meta' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$audience = isset( $_POST['cgt_ressource_audience'] ) ? sanitize_key( (string) wp_unslash( $_POST['cgt_ressource_audience'] ) ) : 'public';
		if ( ! in_array( $audience, array( 'public', 'militant' ), true ) ) {
			$audience = 'public';
		}
		update_post_meta( $post_id, '_cgt_ressource_audience', $audience );

		$valid_types = array_keys( self::get_ressource_types() );
		$res_type    = isset( $_POST['cgt_ressource_type'] ) ? sanitize_key( (string) wp_unslash( $_POST['cgt_ressource_type'] ) ) : 'fiche';
		if ( ! in_array( $res_type, $valid_types, true ) ) {
			$res_type = 'fiche';
		}
		update_post_meta( $post_id, '_cgt_ressource_type', $res_type );

		$pdf_id = isset( $_POST['cgt_ressource_pdf_id'] ) ? absint( $_POST['cgt_ressource_pdf_id'] ) : 0;
		self::sync_ressource_pdf_meta( $post_id, $pdf_id );

		if ( isset( $_POST['cgt_ressource_order'] ) ) {
			$order = max( 0, (int) $_POST['cgt_ressource_order'] );
			if ( (int) $post->menu_order !== $order ) {
				remove_action( 'save_post_' . self::CPT_RESSOURCE, array( __CLASS__, 'save_ressource_meta' ), 10 );
				wp_update_post(
					array(
						'ID'         => $post_id,
						'menu_order' => $order,
					)
				);
				add_action( 'save_post_' . self::CPT_RESSOURCE, array( __CLASS__, 'save_ressource_meta' ), 10, 2 );
			}
		}
	}

	/**
	 * Met à jour l'ID, l'URL et la taille formatée d'un PDF joint à une fiche ressource.
	 */
	public static function sync_ressource_pdf_meta( int $post_id, int $pdf_id ): void {
		if ( $pdf_id > 0 ) {
			$url = wp_get_attachment_url( $pdf_id );
			if ( is_string( $url ) && '' !== $url ) {
				$size_label = self::format_pdf_size_from_attachment( $pdf_id );
				update_post_meta( $post_id, '_cgt_ressource_pdf_id', $pdf_id );
				update_post_meta( $post_id, '_cgt_ressource_pdf_url', esc_url_raw( $url ) );
				update_post_meta( $post_id, '_cgt_ressource_pdf_size', $size_label );
				return;
			}
		}

		delete_post_meta( $post_id, '_cgt_ressource_pdf_id' );
		delete_post_meta( $post_id, '_cgt_ressource_pdf_url' );
		delete_post_meta( $post_id, '_cgt_ressource_pdf_size' );
	}

	/**
	 * Calcule la taille lisible d'une pièce jointe PDF (ex. « PDF • 420 Ko »).
	 */
	public static function format_pdf_size_from_attachment( int $attachment_id ): string {
		$file_path = get_attached_file( $attachment_id );
		if ( is_string( $file_path ) && '' !== $file_path && file_exists( $file_path ) ) {
			$bytes = (int) filesize( $file_path );
			if ( $bytes > 0 ) {
				$human = (string) size_format( $bytes, 1 );
				$human = str_replace( array( 'KB', 'MB', 'GB', 'B' ), array( 'Ko', 'Mo', 'Go', 'o' ), $human );
				return 'PDF • ' . $human;
			}
		}

		return 'PDF';
	}

	/**
	 * Rendu de la metabox `cgt_annuaire`.
	 */
	public static function render_annuaire_meta_box( WP_Post $post ): void {
		wp_nonce_field( 'cgt_annuaire_save_meta', 'cgt_annuaire_meta_nonce' );

		$badges          = get_post_meta( $post->ID, '_cgt_annuaire_badges', true );
		$badges          = is_array( $badges ) ? array_values( array_filter( array_map( 'strval', $badges ) ) ) : array();
		$default_badges  = self::get_default_mission_badges();
		$custom_badges   = array_values( array_diff( $badges, $default_badges ) );
		$phone           = (string) get_post_meta( $post->ID, '_cgt_annuaire_phone', true );
		$phone_secondary = (string) get_post_meta( $post->ID, '_cgt_annuaire_phone_secondary', true );
		$email           = (string) get_post_meta( $post->ID, '_cgt_annuaire_email', true );
		$website         = (string) get_post_meta( $post->ID, '_cgt_annuaire_website', true );
		$address         = (string) get_post_meta( $post->ID, '_cgt_annuaire_address', true );
		$gps_query       = (string) get_post_meta( $post->ID, '_cgt_annuaire_gps_query', true );
		$permanences     = (string) get_post_meta( $post->ID, '_cgt_annuaire_permanences', true );
		$vss_tags        = get_post_meta( $post->ID, '_cgt_annuaire_vss_tags', true );
		$vss_tags        = is_array( $vss_tags ) ? array_map( 'strval', $vss_tags ) : array();
		$priority_raw    = get_post_meta( $post->ID, '_cgt_annuaire_priority', true );
		$priority        = '' !== $priority_raw ? (int) $priority_raw : 50;
		?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Badges de mission', 'cgt-wp-outils' ); ?></th>
				<td>
					<div style="display:flex; flex-wrap:wrap; gap:8px 16px; margin-bottom:10px;">
						<?php foreach ( $default_badges as $badge ) : ?>
							<label style="display:inline-flex; align-items:center; gap:5px;">
								<input type="checkbox" name="cgt_annuaire_badges[]" value="<?php echo esc_attr( $badge ); ?>" <?php checked( in_array( $badge, $badges, true ) ); ?> />
								<span><?php echo esc_html( $badge ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
					<label for="cgt_annuaire_badges_custom"><?php esc_html_e( 'Badges complémentaires (séparés par des virgules) :', 'cgt-wp-outils' ); ?></label><br />
					<input type="text" id="cgt_annuaire_badges_custom" name="cgt_annuaire_badges_custom" value="<?php echo esc_attr( implode( ', ', $custom_badges ) ); ?>" class="regular-text" placeholder="Ex. Médiation, Hébergement" />
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="cgt_annuaire_phone"><?php esc_html_e( 'Téléphone principal', 'cgt-wp-outils' ); ?></label></th>
				<td>
					<input type="text" id="cgt_annuaire_phone" name="cgt_annuaire_phone" value="<?php echo esc_attr( $phone ); ?>" class="regular-text" placeholder="05 61 00 00 00" />
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="cgt_annuaire_phone_secondary"><?php esc_html_e( 'Téléphone secondaire (optionnel)', 'cgt-wp-outils' ); ?></label></th>
				<td>
					<input type="text" id="cgt_annuaire_phone_secondary" name="cgt_annuaire_phone_secondary" value="<?php echo esc_attr( $phone_secondary ); ?>" class="regular-text" placeholder="06 00 00 00 00" />
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="cgt_annuaire_email"><?php esc_html_e( 'E-mail (optionnel)', 'cgt-wp-outils' ); ?></label></th>
				<td>
					<input type="email" id="cgt_annuaire_email" name="cgt_annuaire_email" value="<?php echo esc_attr( $email ); ?>" class="regular-text" />
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="cgt_annuaire_website"><?php esc_html_e( 'Site web (optionnel)', 'cgt-wp-outils' ); ?></label></th>
				<td>
					<input type="url" id="cgt_annuaire_website" name="cgt_annuaire_website" value="<?php echo esc_attr( $website ); ?>" class="regular-text" placeholder="https://..." />
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="cgt_annuaire_address"><?php esc_html_e( 'Adresse du siège', 'cgt-wp-outils' ); ?></label></th>
				<td>
					<input type="text" id="cgt_annuaire_address" name="cgt_annuaire_address" value="<?php echo esc_attr( $address ); ?>" class="large-text" />
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="cgt_annuaire_gps_query"><?php esc_html_e( 'Requête GPS (itinéraire / Appli mobile)', 'cgt-wp-outils' ); ?></label></th>
				<td>
					<input type="text" id="cgt_annuaire_gps_query" name="cgt_annuaire_gps_query" value="<?php echo esc_attr( $gps_query ); ?>" class="large-text" placeholder="<?php esc_attr_e( 'Laissé vide : utilise automatiquement l\'adresse du siège', 'cgt-wp-outils' ); ?>" />
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="cgt_annuaire_permanences"><?php esc_html_e( 'Détail des permanences', 'cgt-wp-outils' ); ?></label></th>
				<td>
					<textarea id="cgt_annuaire_permanences" name="cgt_annuaire_permanences" rows="3" class="large-text"><?php echo esc_textarea( $permanences ); ?></textarea>
					<p class="description"><?php esc_html_e( 'Villes, adresses de permanence et horaires d\'accueil.', 'cgt-wp-outils' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Tags d\'orientation VSS', 'cgt-wp-outils' ); ?></th>
				<td>
					<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:6px 14px;">
						<?php foreach ( self::get_vss_tag_choices() as $tag_key => $tag_label ) : ?>
							<label style="display:inline-flex; align-items:center; gap:6px;">
								<input type="checkbox" name="cgt_annuaire_vss_tags[]" value="<?php echo esc_attr( $tag_key ); ?>" <?php checked( in_array( $tag_key, $vss_tags, true ) ); ?> />
								<span><?php echo esc_html( $tag_label ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
					<p class="description"><?php esc_html_e( 'Permet à l\'assistant d\'orientation VSS de faire remonter automatiquement cette structure selon la situation sélectionnée.', 'cgt-wp-outils' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="cgt_annuaire_priority"><?php esc_html_e( 'Priorité d\'affichage', 'cgt-wp-outils' ); ?></label></th>
				<td>
					<input type="number" id="cgt_annuaire_priority" name="cgt_annuaire_priority" value="<?php echo esc_attr( (string) $priority ); ?>" class="small-text" min="0" max="999" step="1" />
					<p class="description"><?php esc_html_e( 'Ordre croissant (ex. 5, 10, 20…). Plus le chiffre est bas, plus la structure apparaît en priorité.', 'cgt-wp-outils' ); ?></p>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Sauvegarde sécurisée des métadonnées `cgt_annuaire`.
	 */
	public static function save_annuaire_meta( int $post_id, WP_Post $post ): void {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( empty( $_POST['cgt_annuaire_meta_nonce'] ) ) {
			return;
		}
		$nonce = sanitize_text_field( (string) wp_unslash( $_POST['cgt_annuaire_meta_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'cgt_annuaire_save_meta' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$selected_badges = array();
		if ( isset( $_POST['cgt_annuaire_badges'] ) && is_array( $_POST['cgt_annuaire_badges'] ) ) {
			foreach ( $_POST['cgt_annuaire_badges'] as $raw_badge ) {
				$clean_badge = sanitize_text_field( (string) wp_unslash( $raw_badge ) );
				if ( '' !== $clean_badge ) {
					$selected_badges[] = $clean_badge;
				}
			}
		}

		if ( isset( $_POST['cgt_annuaire_badges_custom'] ) ) {
			$custom_raw = sanitize_text_field( (string) wp_unslash( $_POST['cgt_annuaire_badges_custom'] ) );
			if ( '' !== $custom_raw ) {
				foreach ( explode( ',', $custom_raw ) as $part ) {
					$clean_part = trim( $part );
					if ( '' !== $clean_part ) {
						$selected_badges[] = $clean_part;
					}
				}
			}
		}
		update_post_meta( $post_id, '_cgt_annuaire_badges', array_values( array_unique( $selected_badges ) ) );

		$phone           = isset( $_POST['cgt_annuaire_phone'] ) ? sanitize_text_field( (string) wp_unslash( $_POST['cgt_annuaire_phone'] ) ) : '';
		$phone_secondary = isset( $_POST['cgt_annuaire_phone_secondary'] ) ? sanitize_text_field( (string) wp_unslash( $_POST['cgt_annuaire_phone_secondary'] ) ) : '';
		$email           = isset( $_POST['cgt_annuaire_email'] ) ? sanitize_email( (string) wp_unslash( $_POST['cgt_annuaire_email'] ) ) : '';
		$website         = isset( $_POST['cgt_annuaire_website'] ) ? esc_url_raw( trim( (string) wp_unslash( $_POST['cgt_annuaire_website'] ) ) ) : '';
		$address         = isset( $_POST['cgt_annuaire_address'] ) ? sanitize_text_field( (string) wp_unslash( $_POST['cgt_annuaire_address'] ) ) : '';
		$gps_query       = isset( $_POST['cgt_annuaire_gps_query'] ) ? sanitize_text_field( (string) wp_unslash( $_POST['cgt_annuaire_gps_query'] ) ) : '';
		$permanences     = isset( $_POST['cgt_annuaire_permanences'] ) ? sanitize_textarea_field( (string) wp_unslash( $_POST['cgt_annuaire_permanences'] ) ) : '';
		$priority        = isset( $_POST['cgt_annuaire_priority'] ) ? max( 0, min( 999, (int) $_POST['cgt_annuaire_priority'] ) ) : 50;

		update_post_meta( $post_id, '_cgt_annuaire_phone', $phone );
		update_post_meta( $post_id, '_cgt_annuaire_phone_secondary', $phone_secondary );
		update_post_meta( $post_id, '_cgt_annuaire_email', $email );
		update_post_meta( $post_id, '_cgt_annuaire_website', $website );
		update_post_meta( $post_id, '_cgt_annuaire_address', $address );
		update_post_meta( $post_id, '_cgt_annuaire_gps_query', $gps_query );
		update_post_meta( $post_id, '_cgt_annuaire_permanences', $permanences );
		update_post_meta( $post_id, '_cgt_annuaire_priority', $priority );

		$allowed_vss = array_keys( self::get_vss_tag_choices() );
		$clean_vss   = array();
		if ( isset( $_POST['cgt_annuaire_vss_tags'] ) && is_array( $_POST['cgt_annuaire_vss_tags'] ) ) {
			foreach ( $_POST['cgt_annuaire_vss_tags'] as $raw_tag ) {
				$clean_tag = sanitize_key( (string) wp_unslash( $raw_tag ) );
				if ( in_array( $clean_tag, $allowed_vss, true ) ) {
					$clean_vss[] = $clean_tag;
				}
			}
		}
		update_post_meta( $post_id, '_cgt_annuaire_vss_tags', array_values( array_unique( $clean_vss ) ) );
	}

	/**
	 * Colonnes admin du CPT `cgt_ressource`.
	 *
	 * @param array<string, string> $columns Colonnes existantes.
	 * @return array<string, string>
	 */
	public static function ressource_columns( array $columns ): array {
		return array(
			'cb'              => $columns['cb'] ?? '<input type="checkbox" />',
			'title'           => __( 'Titre', 'cgt-wp-outils' ),
			'cgt_res_theme'   => __( 'Thème', 'cgt-wp-outils' ),
			'cgt_res_type'    => __( 'Type', 'cgt-wp-outils' ),
			'cgt_res_aud'     => __( 'Audience', 'cgt-wp-outils' ),
			'cgt_res_pdf'     => __( 'PDF', 'cgt-wp-outils' ),
			'cgt_res_order'   => __( 'Ordre', 'cgt-wp-outils' ),
			'date'            => $columns['date'] ?? __( 'Date', 'cgt-wp-outils' ),
		);
	}

	/**
	 * Rendu des colonnes admin du CPT `cgt_ressource`.
	 */
	public static function render_ressource_column( string $column, int $post_id ): void {
		switch ( $column ) {
			case 'cgt_res_theme':
				$terms = get_the_terms( $post_id, self::TAX_RESSOURCE_THEME );
				if ( is_array( $terms ) && ! empty( $terms ) ) {
					echo esc_html( implode( ', ', wp_list_pluck( $terms, 'name' ) ) );
				} else {
					echo '—';
				}
				break;

			case 'cgt_res_type':
				$types = self::get_ressource_types();
				$type  = (string) get_post_meta( $post_id, '_cgt_ressource_type', true );
				echo esc_html( $types[ $type ] ?? $types['fiche'] );
				break;

			case 'cgt_res_aud':
				$aud = (string) get_post_meta( $post_id, '_cgt_ressource_audience', true );
				if ( 'militant' === $aud ) {
					echo '<span style="display:inline-block;padding:2px 8px;border-radius:999px;background:#1c1e21;color:#fff;font-size:11px;font-weight:700;">' . esc_html__( 'Militant', 'cgt-wp-outils' ) . '</span>';
				} else {
					echo '<span style="display:inline-block;padding:2px 8px;border-radius:999px;background:#e2e8f0;color:#1a1a1a;font-size:11px;font-weight:700;">' . esc_html__( 'Public', 'cgt-wp-outils' ) . '</span>';
				}
				break;

			case 'cgt_res_pdf':
				$pdf_url  = (string) get_post_meta( $post_id, '_cgt_ressource_pdf_url', true );
				$pdf_size = (string) get_post_meta( $post_id, '_cgt_ressource_pdf_size', true );
				if ( '' !== $pdf_url ) {
					printf(
						'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
						esc_url( $pdf_url ),
						esc_html( '' !== $pdf_size ? $pdf_size : 'PDF' )
					);
				} else {
					echo '<span style="color:#64748b;">—</span>';
				}
				break;

			case 'cgt_res_order':
				echo esc_html( (string) (int) get_post_field( 'menu_order', $post_id ) );
				break;
		}
	}

	/**
	 * Colonnes admin du CPT `cgt_annuaire`.
	 *
	 * @param array<string, string> $columns Colonnes existantes.
	 * @return array<string, string>
	 */
	public static function annuaire_columns( array $columns ): array {
		return array(
			'cb'              => $columns['cb'] ?? '<input type="checkbox" />',
			'title'           => __( 'Structure', 'cgt-wp-outils' ),
			'cgt_ann_theme'   => __( 'Thème', 'cgt-wp-outils' ),
			'cgt_ann_villes'  => __( 'Communes', 'cgt-wp-outils' ),
			'cgt_ann_phone'   => __( 'Téléphone', 'cgt-wp-outils' ),
			'cgt_ann_prio'    => __( 'Priorité', 'cgt-wp-outils' ),
		);
	}

	/**
	 * Rendu des colonnes admin du CPT `cgt_annuaire`.
	 */
	public static function render_annuaire_column( string $column, int $post_id ): void {
		switch ( $column ) {
			case 'cgt_ann_theme':
				$terms = get_the_terms( $post_id, self::TAX_ANNUAIRE_THEME );
				if ( is_array( $terms ) && ! empty( $terms ) ) {
					echo esc_html( implode( ', ', wp_list_pluck( $terms, 'name' ) ) );
				} else {
					echo '—';
				}
				break;

			case 'cgt_ann_villes':
				$terms = get_the_terms( $post_id, self::TAX_ANNUAIRE_VILLE );
				if ( is_array( $terms ) && ! empty( $terms ) ) {
					echo esc_html( implode( ', ', wp_list_pluck( $terms, 'name' ) ) );
				} else {
					echo '—';
				}
				break;

			case 'cgt_ann_phone':
				$phone     = (string) get_post_meta( $post_id, '_cgt_annuaire_phone', true );
				$secondary = (string) get_post_meta( $post_id, '_cgt_annuaire_phone_secondary', true );
				if ( '' !== $phone ) {
					echo '<strong>' . esc_html( $phone ) . '</strong>';
					if ( '' !== $secondary ) {
						echo '<br /><span style="color:#4a5568;">' . esc_html( $secondary ) . '</span>';
					}
				} else {
					echo '—';
				}
				break;

			case 'cgt_ann_prio':
				$prio = get_post_meta( $post_id, '_cgt_annuaire_priority', true );
				echo esc_html( '' !== $prio ? (string) (int) $prio : '50' );
				break;
		}
	}

	/**
	 * Formate un numéro de téléphone pour attribut `tel:`.
	 */
	public static function format_tel_href( string $phone ): string {
		$clean = preg_replace( '/[^0-9+]/', '', trim( $phone ) );
		return is_string( $clean ) ? $clean : '';
	}

	/**
	 * Requiert et hydrate en lot les fiches `cgt_ressource` (zéro requête N+1).
	 *
	 * @param array<string, mixed> $args Filtres (audience, theme, type, limit).
	 * @return array<int, array<string, mixed>>
	 */
	public static function query_ressources( array $args = array() ): array {
		$defaults = array(
			'audience' => 'public',
			'theme'    => '',
			'type'     => '',
			'limit'    => 50,
		);
		$args = wp_parse_args( $args, $defaults );

		$filter_aud = sanitize_key( (string) $args['audience'] );
		if ( ! in_array( $filter_aud, array( 'public', 'militant' ), true ) ) {
			// Comportement Fail-Closed : toute valeur inconnue (ou 'all') est restreinte à 'public'.
			$filter_aud = 'public';
		}

		$audience_meta_query = 'militant' === $filter_aud
			? array(
				array(
					'key'     => '_cgt_ressource_audience',
					'value'   => 'militant',
					'compare' => '=',
				),
			)
			: array( self::get_public_audience_meta_query() );

		$query_args = array(
			'post_type'              => self::CPT_RESSOURCE,
			'post_status'            => 'publish',
			'posts_per_page'         => max( 1, min( 100, (int) $args['limit'] ) ),
			'orderby'                => array(
				'menu_order' => 'ASC',
				'date'       => 'DESC',
			),
			'meta_query'             => $audience_meta_query,
			'no_found_rows'          => true,
			'update_post_meta_cache' => true,
			'update_post_term_cache' => true,
		);

		$theme = sanitize_title( (string) $args['theme'] );
		if ( '' !== $theme ) {
			$query_args['tax_query'] = array(
				array(
					'taxonomy' => self::TAX_RESSOURCE_THEME,
					'field'    => 'slug',
					'terms'    => array( $theme ),
				),
			);
		}

		$posts = get_posts( $query_args );
		if ( empty( $posts ) ) {
			return array();
		}

		$post_ids = array_map( static fn( WP_Post $p ): int => (int) $p->ID, $posts );
		if ( function_exists( 'update_meta_cache' ) ) {
			update_meta_cache( 'post', $post_ids );
		}
		if ( function_exists( 'update_object_term_cache' ) ) {
			update_object_term_cache( $post_ids, self::CPT_RESSOURCE );
		}

		$types_map   = self::get_ressource_types();
		$filter_type = sanitize_key( (string) $args['type'] );
		$items       = array();

		foreach ( $posts as $post ) {
			$post_id  = (int) $post->ID;
			$audience = (string) get_post_meta( $post_id, '_cgt_ressource_audience', true );
			if ( ! in_array( $audience, array( 'public', 'militant' ), true ) ) {
				$audience = 'public';
			}

			if ( $audience !== $filter_aud ) {
				continue;
			}

			$res_type = (string) get_post_meta( $post_id, '_cgt_ressource_type', true );
			if ( ! array_key_exists( $res_type, $types_map ) ) {
				$res_type = 'fiche';
			}

			if ( '' !== $filter_type && $res_type !== $filter_type ) {
				continue;
			}

			$terms       = get_the_terms( $post_id, self::TAX_RESSOURCE_THEME );
			$theme_slug  = '';
			$theme_label = __( 'Mes Droits', 'cgt-wp-outils' );
			if ( is_array( $terms ) && ! empty( $terms ) ) {
				$first_term  = reset( $terms );
				if ( $first_term instanceof WP_Term ) {
					$theme_slug  = (string) $first_term->slug;
					$theme_label = (string) $first_term->name;
				}
			}

			$pdf_id   = absint( get_post_meta( $post_id, '_cgt_ressource_pdf_id', true ) );
			$pdf_url  = (string) get_post_meta( $post_id, '_cgt_ressource_pdf_url', true );
			if ( $pdf_id > 0 && '' === $pdf_url ) {
				$maybe_url = wp_get_attachment_url( $pdf_id );
				$pdf_url   = is_string( $maybe_url ) ? $maybe_url : '';
			}
			$pdf_size = (string) get_post_meta( $post_id, '_cgt_ressource_pdf_size', true );
			if ( $pdf_id > 0 && '' === $pdf_size ) {
				$pdf_size = self::format_pdf_size_from_attachment( $pdf_id );
			}

			$raw_content  = (string) $post->post_content;
			$content_html = '' !== trim( $raw_content ) ? wp_kses_post( wpautop( $raw_content ) ) : '';
			$content_text = trim( (string) preg_replace( "/\n{3,}/", "\n\n", html_entity_decode( wp_strip_all_tags( $raw_content ), ENT_QUOTES, 'UTF-8' ) ) );

			$summary = trim( (string) $post->post_excerpt );
			if ( '' === $summary ) {
				$summary = wp_html_excerpt( $content_text, 180, '…' );
			}

			$updated_ts = strtotime( (string) ( $post->post_modified_gmt ?: $post->post_modified ) );
			if ( false === $updated_ts || $updated_ts <= 0 ) {
				$updated_ts = time();
			}

			$items[] = array(
				'id'           => $post_id,
				'title'        => html_entity_decode( wp_strip_all_tags( (string) $post->post_title ), ENT_QUOTES, 'UTF-8' ),
				'theme'        => $theme_slug,
				'theme_label'  => $theme_label,
				'category'     => $theme_label,
				'type'         => $res_type,
				'type_label'   => $types_map[ $res_type ],
				'audience'     => $audience,
				'summary'      => $summary,
				'content'      => $content_text,
				'content_html' => $content_html,
				'pdf_id'       => $pdf_id,
				'pdf_url'      => '' !== $pdf_url ? esc_url_raw( $pdf_url ) : null,
				'pdf_size'     => $pdf_size,
				'order'        => (int) $post->menu_order,
				'updated_at'   => (int) $updated_ts,
				'updated_year' => wp_date( 'Y', (int) $updated_ts ),
			);
		}

		return $items;
	}

	/**
	 * Requiert et hydrate en lot les structures `cgt_annuaire` (zéro requête N+1).
	 *
	 * @param array<string, mixed> $args Filtres (theme, ville, vss_tag, limit).
	 * @return array<int, array<string, mixed>>
	 */
	public static function query_annuaire( array $args = array() ): array {
		$defaults = array(
			'theme'   => '',
			'ville'   => '',
			'vss_tag' => '',
			'limit'   => 100,
		);
		$args = wp_parse_args( $args, $defaults );

		$query_args = array(
			'post_type'              => self::CPT_ANNUAIRE,
			'post_status'            => 'publish',
			'posts_per_page'         => max( 1, min( 200, (int) $args['limit'] ) ),
			'orderby'                => 'title',
			'order'                  => 'ASC',
			'no_found_rows'          => true,
			'update_post_meta_cache' => true,
			'update_post_term_cache' => true,
		);

		$tax_query = array();
		$theme     = sanitize_title( (string) $args['theme'] );
		if ( '' !== $theme ) {
			$tax_query[] = array(
				'taxonomy' => self::TAX_ANNUAIRE_THEME,
				'field'    => 'slug',
				'terms'    => array( $theme ),
			);
		}

		$ville = sanitize_text_field( (string) $args['ville'] );
		if ( '' !== $ville ) {
			$tax_query[] = array(
				'taxonomy' => self::TAX_ANNUAIRE_VILLE,
				'field'    => 'slug',
				'terms'    => array( sanitize_title( $ville ) ),
			);
		}

		if ( ! empty( $tax_query ) ) {
			if ( count( $tax_query ) > 1 ) {
				$tax_query['relation'] = 'AND';
			}
			$query_args['tax_query'] = $tax_query;
		}

		$posts = get_posts( $query_args );
		if ( empty( $posts ) ) {
			return array();
		}

		$post_ids = array_map( static fn( WP_Post $p ): int => (int) $p->ID, $posts );
		if ( function_exists( 'update_meta_cache' ) ) {
			update_meta_cache( 'post', $post_ids );
		}
		if ( function_exists( 'update_object_term_cache' ) ) {
			update_object_term_cache( $post_ids, self::CPT_ANNUAIRE );
		}

		$filter_vss_tag = sanitize_key( (string) $args['vss_tag'] );
		$items          = array();

		foreach ( $posts as $post ) {
			$post_id  = (int) $post->ID;
			$vss_tags = get_post_meta( $post_id, '_cgt_annuaire_vss_tags', true );
			$vss_tags = is_array( $vss_tags ) ? array_values( array_filter( array_map( 'sanitize_key', $vss_tags ) ) ) : array();

			if ( '' !== $filter_vss_tag && ! in_array( $filter_vss_tag, $vss_tags, true ) ) {
				continue;
			}

			$badges = get_post_meta( $post_id, '_cgt_annuaire_badges', true );
			$badges = is_array( $badges ) ? array_values( array_filter( array_map( 'strval', $badges ) ) ) : array();

			$theme_terms  = get_the_terms( $post_id, self::TAX_ANNUAIRE_THEME );
			$themes       = array();
			$theme_labels = array();
			if ( is_array( $theme_terms ) ) {
				foreach ( $theme_terms as $t ) {
					if ( $t instanceof WP_Term ) {
						$themes[]       = (string) $t->slug;
						$theme_labels[] = (string) $t->name;
					}
				}
			}

			$ville_terms = get_the_terms( $post_id, self::TAX_ANNUAIRE_VILLE );
			$cities      = array();
			$city_slugs  = array();
			if ( is_array( $ville_terms ) ) {
				foreach ( $ville_terms as $v ) {
					if ( $v instanceof WP_Term ) {
						$cities[]     = (string) $v->name;
						$city_slugs[] = (string) $v->slug;
					}
				}
			}

			$phone           = trim( (string) get_post_meta( $post_id, '_cgt_annuaire_phone', true ) );
			$phone_secondary = trim( (string) get_post_meta( $post_id, '_cgt_annuaire_phone_secondary', true ) );
			$email           = sanitize_email( (string) get_post_meta( $post_id, '_cgt_annuaire_email', true ) );
			$website         = esc_url_raw( (string) get_post_meta( $post_id, '_cgt_annuaire_website', true ) );
			$address         = trim( (string) get_post_meta( $post_id, '_cgt_annuaire_address', true ) );
			$gps_query       = trim( (string) get_post_meta( $post_id, '_cgt_annuaire_gps_query', true ) );
			if ( '' === $gps_query ) {
				$gps_query = $address;
			}
			$permanences  = trim( (string) get_post_meta( $post_id, '_cgt_annuaire_permanences', true ) );
			$priority_raw = get_post_meta( $post_id, '_cgt_annuaire_priority', true );
			$priority     = '' !== $priority_raw ? (int) $priority_raw : 50;

			$description = trim( (string) $post->post_excerpt );
			if ( '' === $description ) {
				$description = trim( html_entity_decode( wp_strip_all_tags( (string) $post->post_content ), ENT_QUOTES, 'UTF-8' ) );
			}

			$updated_ts = strtotime( (string) ( $post->post_modified_gmt ?: $post->post_modified ) );
			if ( false === $updated_ts || $updated_ts <= 0 ) {
				$updated_ts = time();
			}

			$items[] = array(
				'id'                  => $post_id,
				'seed_key'            => (string) get_post_meta( $post_id, '_cgt_annuaire_seed_key', true ),
				'title'               => html_entity_decode( wp_strip_all_tags( (string) $post->post_title ), ENT_QUOTES, 'UTF-8' ),
				'themes'              => $themes,
				'theme_labels'        => $theme_labels,
				'cities'              => $cities,
				'city_slugs'          => $city_slugs,
				'badges'              => $badges,
				'description'         => $description,
				'phone'               => $phone,
				'phone_tel'           => self::format_tel_href( $phone ),
				'phone_secondary'     => $phone_secondary,
				'phone_secondary_tel' => self::format_tel_href( $phone_secondary ),
				'email'               => $email,
				'website'             => $website,
				'address'             => $address,
				'gps_query'           => $gps_query,
				'permanences'         => $permanences,
				'vss_tags'            => $vss_tags,
				'priority'            => $priority,
				'updated_at'          => (int) $updated_ts,
			);
		}

		usort(
			$items,
			static function ( array $a, array $b ): int {
				$cmp = (int) $a['priority'] <=> (int) $b['priority'];
				if ( 0 !== $cmp ) {
					return $cmp;
				}
				return strcasecmp( (string) $a['title'], (string) $b['title'] );
			}
		);

		return $items;
	}
}
