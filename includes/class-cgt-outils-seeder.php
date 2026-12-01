<?php
/**
 * Seeding strictement idempotent des taxonomies, des 8 structures ariégeoises (09)
 * dans `cgt_annuaire` et des fiches ressources d'amorçage dans `cgt_ressource`.
 *
 * Ne modifie et n'écrase jamais une fiche ou un terme déjà existant.
 *
 * @package CGT_Outils
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CGT_Outils_Seeder {

	public const OPTION_INITIAL_SEED_DONE = 'cgt_outils_initial_seed_done';

	/**
	 * Exécuté lors de l'activation de l'extension (strictement idempotent).
	 */
	public static function seed_on_activation(): void {
		self::seed_taxonomies();

		$already_seeded = (bool) get_option( self::OPTION_INITIAL_SEED_DONE, false );
		if ( ! $already_seeded ) {
			self::seed_annuaire_structures( true );
			self::seed_starter_ressources();
			update_option( self::OPTION_INITIAL_SEED_DONE, 1, false );
		} else {
			// Sur réactivation ultérieure : ne touche pas aux fiches éventuellement mises en corbeille volontairement.
			self::seed_annuaire_structures( true );
		}
	}

	/**
	 * Action admin manuelle : ré-importe uniquement les structures ariégeoises manquantes
	 * (statuts actifs : publish, draft, pending, private, future) sans jamais écraser l'existant.
	 *
	 * @return array{created: int, existing: int, total: int}
	 */
	public static function reimport_missing_annuaire(): array {
		self::seed_taxonomies();
		$result = self::seed_annuaire_structures( false );

		if ( $result['created'] > 0 ) {
			CGT_Outils_Plugin::bump_timestamp( array( 'last_annuaire_update', 'last_livret_update' ) );
		}

		return $result;
	}

	/**
	 * Pré-crée les termes des 3 taxonomies s'ils n'existent pas encore.
	 */
	public static function seed_taxonomies(): void {
		$ressource_themes = array(
			'vss'                 => 'Lutte contre les VSS',
			'formation-syndicale' => 'Formation syndicale (CFESES)',
			'mes-droits'          => 'Mes Droits au travail',
			'urgence-employeur'   => 'Urgence face à l\'employeur',
			'vie-syndicale-elus'  => 'Vie syndicale & Élu·e·s',
		);

		foreach ( $ressource_themes as $slug => $name ) {
			if ( ! term_exists( $slug, CGT_Outils_Post_Types::TAX_RESSOURCE_THEME ) ) {
				wp_insert_term( $name, CGT_Outils_Post_Types::TAX_RESSOURCE_THEME, array( 'slug' => $slug ) );
			}
		}

		$annuaire_themes = array(
			'vss'                    => 'Violences sexistes et sexuelles (VSS)',
			'conseillers-salarie-09' => 'Conseillers du Salarié (09)',
			'defense-syndicale'      => 'Défense syndicale CGT',
			'institutions-travail'   => 'Institutions du travail',
		);

		foreach ( $annuaire_themes as $slug => $name ) {
			if ( ! term_exists( $slug, CGT_Outils_Post_Types::TAX_ANNUAIRE_THEME ) ) {
				wp_insert_term( $name, CGT_Outils_Post_Types::TAX_ANNUAIRE_THEME, array( 'slug' => $slug ) );
			}
		}

		$villes = self::get_default_villes();
		foreach ( $villes as $ville_name ) {
			$slug = sanitize_title( $ville_name );
			if ( ! term_exists( $slug, CGT_Outils_Post_Types::TAX_ANNUAIRE_VILLE ) && ! term_exists( $ville_name, CGT_Outils_Post_Types::TAX_ANNUAIRE_VILLE ) ) {
				wp_insert_term( $ville_name, CGT_Outils_Post_Types::TAX_ANNUAIRE_VILLE, array( 'slug' => $slug ) );
			}
		}
	}

	/**
	 * Liste officielle des communes de permanence en Ariège (09).
	 *
	 * @return array<int, string>
	 */
	public static function get_default_villes(): array {
		return array(
			'Foix',
			'Tarascon-sur-Ariège',
			'Pamiers',
			'Saint-Girons',
			'Lavelanet',
			'Mirepoix',
			"Laroque-d'Olmes",
			'Départemental / National',
		);
	}

	/**
	 * Retourne la définition complète des 8 structures ariégeoises officielles (AGENTS.md §4.C).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_default_annuaire_structures(): array {
		return array(
			array(
				'seed_key'        => 'vfa-pep-09',
				'slug'            => 'volonte-de-femmes-en-ariege-vfa-pep-09',
				'title'           => 'Volonté de Femmes en Ariège (VFA - Les PEP 09)',
				'description'     => "Accueil de jour inconditionnel, écoute, groupes de parole, ateliers d'estime de soi et prévention.",
				'themes'          => array( 'vss' ),
				'villes'          => array( 'Pamiers', 'Saint-Girons', 'Lavelanet' ),
				'badges'          => array( 'Écoute', 'Accueil de jour', 'Soutien' ),
				'vss_tags'        => array( 'ecoute' ),
				'address'         => '4 rue des Carmes, 09100 Pamiers',
				'gps_query'       => '4 rue des Carmes, 09100 Pamiers',
				'permanences'     => 'Pamiers, Saint-Girons et Lavelanet',
				'phone'           => '05 61 67 51 72',
				'phone_secondary' => '06 52 75 36 36',
				'email'           => '',
				'website'         => '',
				'priority'        => 10,
			),
			array(
				'seed_key'        => 'cidff-09',
				'slug'            => 'cidff-de-l-ariege',
				'title'           => "CIDFF de l'Ariège (Centre d'Information sur les Droits des Femmes et des Familles)",
				'description'     => "Accompagnement juridique, psychologique, aide à l'emploi, accueil de jour et ateliers de soutien pour les femmes victimes de VSS.",
				'themes'          => array( 'vss' ),
				'villes'          => array( 'Foix', 'Pamiers', 'Lavelanet', 'Saint-Girons' ),
				'badges'          => array( 'Juridique', 'Écoute', 'Emploi', 'Accueil de jour' ),
				'vss_tags'        => array( 'ecoute', 'judiciaire', 'travail' ),
				'address'         => 'Espace Olivier Carol, 09000 Foix',
				'gps_query'       => 'Espace Olivier Carol, 09000 Foix',
				'permanences'     => 'Foix, Pamiers (Maison des Associations, 7 bis rue Saint-Vincent), Lavelanet et Saint-Girons',
				'phone'           => '05 61 02 81 77',
				'phone_secondary' => '',
				'email'           => '',
				'website'         => '',
				'priority'        => 20,
			),
			array(
				'seed_key'        => 'asjoa-france-victimes-09',
				'slug'            => 'asjoa-france-victimes-09',
				'title'           => "ASJOA – France Victimes 09 (Association de Soutien Judiciaire et d'Orientation de l'Ariège)",
				'description'     => "Soutien psychologique, information sur les droits et accompagnement dans les démarches judiciaires pour toutes les victimes d'infractions pénales.",
				'themes'          => array( 'vss' ),
				'villes'          => array( 'Foix', 'Pamiers', 'Saint-Girons', 'Lavelanet', 'Tarascon-sur-Ariège', 'Mirepoix', "Laroque-d'Olmes" ),
				'badges'          => array( 'Judiciaire', 'Juridique', 'Soutien psychologique' ),
				'vss_tags'        => array( 'judiciaire', 'ecoute' ),
				'address'         => 'Palais de Justice, 14 boulevard du Sud, 09000 Foix',
				'gps_query'       => 'Palais de Justice, 14 boulevard du Sud, 09000 Foix',
				'permanences'     => "Foix, Pamiers (Maison France Services, 15 place Eugène Soula), Saint-Girons, Lavelanet, Tarascon-sur-Ariège, Mirepoix et Laroque-d'Olmes",
				'phone'           => '05 61 02 81 81',
				'phone_secondary' => '07 52 05 79 07',
				'email'           => '',
				'website'         => '',
				'priority'        => 30,
			),
			array(
				'seed_key'        => 'maison-des-femmes-chiva',
				'slug'            => 'maison-des-femmes-de-l-ariege-chiva',
				'title'           => "Maison des Femmes de l'Ariège (CHIVA)",
				'description'     => "Dispositif hospitalier pluridisciplinaire dédié au soin, à l'écoute et à l'accompagnement des femmes victimes de violences.",
				'themes'          => array( 'vss' ),
				'villes'          => array( 'Foix', 'Pamiers', 'Départemental / National' ),
				'badges'          => array( 'Soins', 'Écoute', 'Hospitalier', 'Urgence' ),
				'vss_tags'        => array( 'soins', 'urgence' ),
				'address'         => 'CHIVA, Chemin de Barrau, 09000 Saint-Jean-de-Verges',
				'gps_query'       => 'CHIVA Saint-Jean-de-Verges 09000',
				'permanences'     => 'CHIVA (Saint-Jean-de-Verges / Foix-Pamiers)',
				'phone'           => '05 61 60 90 15',
				'phone_secondary' => '',
				'email'           => '',
				'website'         => '',
				'priority'        => 15,
			),
			array(
				'seed_key'        => 'notre-puissant-son',
				'slug'            => 'notre-puissant-son',
				'title'           => 'Notre Puissant Son',
				'description'     => "Association ariégeoise dédiée à la prévention, au repérage et au signalement des violences sexuelles sur enfants et de l'inceste.",
				'themes'          => array( 'vss' ),
				'villes'          => array( 'Départemental / National' ),
				'badges'          => array( 'Enfance', 'Prévention', 'Signalement' ),
				'vss_tags'        => array( 'enfant' ),
				'address'         => '',
				'gps_query'       => 'Ariège 09',
				'permanences'     => "Actions de prévention, repérage et accompagnement sur l'ensemble de l'Ariège (09)",
				'phone'           => '',
				'phone_secondary' => '',
				'email'           => '',
				'website'         => '',
				'priority'        => 50,
			),
			array(
				'seed_key'        => 'collectif-svs-09',
				'slug'            => 'collectif-stop-violences-sexuelles-09-planning-familial',
				'title'           => 'Collectif Stop Violences Sexuelles 09 & Planning Familial',
				'description'     => "Mobilisations citoyennes, actions de sensibilisation et groupes d'entraide sur le département de l'Ariège.",
				'themes'          => array( 'vss' ),
				'villes'          => array( 'Départemental / National', 'Foix' ),
				'badges'          => array( 'Collectif', 'Sensibilisation', 'Entraide' ),
				'vss_tags'        => array( 'collectif', 'ecoute' ),
				'address'         => '',
				'gps_query'       => 'Foix 09000',
				'permanences'     => "Foix et actions départementales sur l'Ariège",
				'phone'           => '',
				'phone_secondary' => '',
				'email'           => '',
				'website'         => '',
				'priority'        => 60,
			),
			array(
				'seed_key'        => 'ul-cgt-fha',
				'slug'            => 'union-locale-cgt-foix-haute-ariege',
				'title'           => 'Union Locale CGT Foix Haute-Ariège (Défense & Accompagnement au travail)',
				'description'     => "Écoute confidentielle, défense des droits au travail, accompagnement dans les démarches face à l'employeur et lien avec les élus et conseillers du salarié.",
				'themes'          => array( 'vss', 'defense-syndicale', 'conseillers-salarie-09' ),
				'villes'          => array( 'Tarascon-sur-Ariège', 'Foix' ),
				'badges'          => array( 'Syndicat', 'Travail', 'Confidentialité' ),
				'vss_tags'        => array( 'travail' ),
				'address'         => "Espace Sabart, 10 Avenue de l'Ayroule, 09400 Tarascon-sur-Ariège",
				'gps_query'       => "Espace Sabart, 10 Avenue de l'Ayroule, 09400 Tarascon-sur-Ariège",
				'permanences'     => 'Tarascon-sur-Ariège et Foix',
				'phone'           => '07 60 49 64 69',
				'phone_secondary' => '',
				'email'           => 'union-locale@cgt-fha.fr',
				'website'         => 'https://cgt-fha.fr/contact/#permanence',
				'priority'        => 5,
			),
			array(
				'seed_key'        => 'ddetspp-09',
				'slug'            => 'inspection-du-travail-ariege-ddetspp-09',
				'title'           => "Inspection du travail de l'Ariège (DDETSPP 09)",
				'description'     => "Contrôle de l'application du Code du travail et de l'obligation de sécurité de l'employeur dans le secteur privé en Ariège.",
				'themes'          => array( 'vss', 'institutions-travail', 'conseillers-salarie-09' ),
				'villes'          => array( 'Foix', 'Départemental / National' ),
				'badges'          => array( 'Institution', 'Droit du travail' ),
				'vss_tags'        => array( 'travail' ),
				'address'         => '9 rue du Lieutenant Paul Delpech, 09000 Foix',
				'gps_query'       => '9 rue du Lieutenant Paul Delpech, 09000 Foix',
				'permanences'     => 'Foix — Allô Service Public (Renseignements droit du travail)',
				'phone'           => '0806 000 126',
				'phone_secondary' => '',
				'email'           => '',
				'website'         => '',
				'priority'        => 40,
			),
		);
	}

	/**
	 * Insère de manière strictement idempotente les 8 structures ariégeoises manquantes.
	 *
	 * @param bool $include_trash Si true, une fiche en corbeille compte comme existante (activation auto).
	 * @return array{created: int, existing: int, total: int}
	 */
	private static function seed_annuaire_structures( bool $include_trash ): array {
		$structures = self::get_default_annuaire_structures();
		$created    = 0;
		$existing   = 0;

		foreach ( $structures as $item ) {
			if ( self::annuaire_item_exists( (string) $item['seed_key'], (string) $item['slug'], $include_trash ) ) {
				++$existing;
				continue;
			}

			$post_id = wp_insert_post(
				array(
					'post_type'    => CGT_Outils_Post_Types::CPT_ANNUAIRE,
					'post_status'  => 'publish',
					'post_title'   => (string) $item['title'],
					'post_name'    => (string) $item['slug'],
					'post_excerpt' => (string) $item['description'],
					'post_content' => (string) $item['description'],
				),
				true
			);

			if ( is_wp_error( $post_id ) || (int) $post_id <= 0 ) {
				continue;
			}

			$post_id = (int) $post_id;
			update_post_meta( $post_id, '_cgt_annuaire_seed_key', (string) $item['seed_key'] );
			update_post_meta( $post_id, '_cgt_annuaire_badges', (array) $item['badges'] );
			update_post_meta( $post_id, '_cgt_annuaire_vss_tags', (array) $item['vss_tags'] );
			update_post_meta( $post_id, '_cgt_annuaire_address', (string) $item['address'] );
			update_post_meta( $post_id, '_cgt_annuaire_gps_query', (string) $item['gps_query'] );
			update_post_meta( $post_id, '_cgt_annuaire_permanences', (string) $item['permanences'] );
			update_post_meta( $post_id, '_cgt_annuaire_phone', (string) $item['phone'] );
			update_post_meta( $post_id, '_cgt_annuaire_phone_secondary', (string) $item['phone_secondary'] );
			update_post_meta( $post_id, '_cgt_annuaire_email', (string) $item['email'] );
			update_post_meta( $post_id, '_cgt_annuaire_website', (string) $item['website'] );
			update_post_meta( $post_id, '_cgt_annuaire_priority', (int) $item['priority'] );

			wp_set_object_terms( $post_id, (array) $item['themes'], CGT_Outils_Post_Types::TAX_ANNUAIRE_THEME, false );

			$ville_slugs = array_map( 'sanitize_title', (array) $item['villes'] );
			wp_set_object_terms( $post_id, $ville_slugs, CGT_Outils_Post_Types::TAX_ANNUAIRE_VILLE, false );

			++$created;
		}

		return array(
			'created'  => $created,
			'existing' => $existing,
			'total'    => count( $structures ),
		);
	}

	/**
	 * Vérifie si une structure pré-remplie existe déjà (par clé `_cgt_annuaire_seed_key` ou par slug).
	 */
	private static function annuaire_item_exists( string $seed_key, string $slug, bool $include_trash ): bool {
		$statuses = $include_trash
			? array( 'publish', 'draft', 'pending', 'private', 'future', 'trash' )
			: array( 'publish', 'draft', 'pending', 'private', 'future' );

		$by_meta = get_posts(
			array(
				'post_type'      => CGT_Outils_Post_Types::CPT_ANNUAIRE,
				'post_status'    => $statuses,
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_key'       => '_cgt_annuaire_seed_key',
				'meta_value'     => $seed_key,
			)
		);

		if ( ! empty( $by_meta ) ) {
			return true;
		}

		$by_slug = get_posts(
			array(
				'post_type'      => CGT_Outils_Post_Types::CPT_ANNUAIRE,
				'post_status'    => $statuses,
				'name'           => $slug,
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);

		return ! empty( $by_slug );
	}

	/**
	 * Pré-crée quelques fiches pratiques et modèles militants d'amorçage (idempotent).
	 */
	private static function seed_starter_ressources(): void {
		$starters = array(
			array(
				'seed_key' => 'guide-cfeses-droits',
				'slug'     => 'guide-pratique-conge-cfeses',
				'title'    => 'Guide pratique : Exercer son droit au congé de formation syndicale (CFESES)',
				'theme'    => 'formation-syndicale',
				'type'     => 'guide',
				'audience' => 'public',
				'order'    => 1,
				'summary'  => "12 jours par an (18 jours pour les animateurs), maintien intégral du salaire et délai impératif de 30 jours calendaires avant le début du stage.",
				'content'  => "Tout salarié du secteur privé et tout agent de la fonction publique (titulaire ou contractuel), syndiqué ou non, peut bénéficier d'un congé de formation économique, sociale, environnementale et syndicale (CFESES).\n\n• Durée : jusqu'à 12 jours ouvrables par an (18 jours pour les animateurs de stages et les salariés appelés à exercer des responsabilités syndicales).\n• Rémunération : maintien intégral du salaire ou du traitement pendant la durée du stage.\n• Délai impératif : la demande écrite doit être remise à l'employeur ou à l'administration au moins 30 jours calendaires avant le début de la formation (en recommandé avec AR ou remise en main propre contre décharge).\n• Attestation : une attestation de présence délivrée par l'organisme agréé CGT est remise à la reprise du travail.",
			),
			array(
				'seed_key' => 'fiche-vss-reflexes-travail',
				'slug'     => 'fiche-vss-premiers-reflexes-travail',
				'title'    => 'Repères & premiers réflexes face aux violences sexistes et sexuelles au travail',
				'theme'    => 'vss',
				'type'     => 'fiche',
				'audience' => 'public',
				'order'    => 2,
				'summary'  => "Conserver les preuves hors matériel professionnel, solliciter un certificat médical, alerter les représentants du personnel et connaître les recours en Ariège.",
				'content'  => "Les agissements sexistes, le harcèlement sexuel et les agressions sexuelles au travail sont interdits par la loi et engagent l'obligation de sécurité de l'employeur (art. L. 4121-1 du Code du travail et CGFP).\n\n• Se mettre en sécurité et ne jamais rester isolé·e.\n• Consigner par écrit tous les faits (dates, heures, lieux, paroles, témoins) sur un support personnel.\n• Sauvegarder SMS, e-mails et captures d'écran hors messagerie professionnelle.\n• Consulter son médecin traitant ou le service de santé au travail pour constater le retentissement sur la santé.\n• Contacter confidentiellement l'Union Locale CGT Foix Haute-Ariège (07 60 49 64 69) ou les associations spécialisées d'Ariège (CIDFF 09, VFA, ASJOA, Maison des Femmes CHIVA).",
			),
			array(
				'seed_key' => 'fiche-droits-contrat-salaires',
				'slug'     => 'fiche-contrat-travail-salaires-conges',
				'title'    => 'Contrat de travail, salaires, heures supplémentaires & congés : vos repères',
				'theme'    => 'mes-droits',
				'type'     => 'fiche',
				'audience' => 'public',
				'order'    => 3,
				'summary'  => "Mentions obligatoires, requalification CDD, majoration des heures supplémentaires, repos quotidien de 11 h et délais de réclamation.",
				'content'  => "• Tout CDD ou contrat à temps partiel doit être écrit et remis sous 48 h.\n• Notez chaque jour dans un carnet personnel vos horaires réels d'arrivée, de pause et de départ.\n• Les heures supplémentaires au-delà de 35 h ouvrent droit à majoration (+25 % puis +50 % sauf accord différent) et peuvent être réclamées jusqu'à 3 ans en arrière.\n• Repos quotidien minimal : 11 heures consécutives. Repos hebdomadaire minimal : 35 heures consécutives.\n• En cas de doute sur votre bulletin de paie ou votre convention collective, contactez la permanence de l'Union Locale CGT.",
			),
			array(
				'seed_key' => 'fiche-urgence-entretien-prealable',
				'slug'     => 'fiche-entretien-prealable-conseiller-salarie-09',
				'title'    => 'Convocation à un entretien préalable : se faire assister en Ariège (09)',
				'theme'    => 'urgence-employeur',
				'type'     => 'fiche',
				'audience' => 'public',
				'order'    => 4,
				'summary'  => "Ne rien signer sous la pression, vérifier le délai de 5 jours ouvrables et solliciter un Conseiller du Salarié CGT en Ariège.",
				'content'  => "• Ne signez jamais un document (avertissement, rupture conventionnelle, solde de tout compte) sous la pression immédiate.\n• La convocation à un entretien préalable à licenciement doit être remise au moins 5 jours ouvrables avant la date fixée.\n• En l'absence de CSE dans votre entreprise, vous avez le droit légal d'être assisté·e gratuitement par un Conseiller du Salarié inscrit sur la liste préfectorale de l'Ariège.\n• Contactez immédiatement l'Union Locale CGT Foix Haute-Ariège au 07 60 49 64 69 ou via /contact/#permanence.",
			),
			array(
				'seed_key' => 'modele-militant-bon-delegation',
				'slug'     => 'modele-bon-delegation-cse-ds',
				'title'    => 'Modèle — Bon de délégation CSE / Délégué·e Syndical·e',
				'theme'    => 'vie-syndicale-elus',
				'type'     => 'modele',
				'audience' => 'militant',
				'order'    => 10,
				'summary'  => "Information préalable d'utilisation d'heures de délégation (temps de travail effectif, motif non exigible par l'employeur).",
				'content'  => "Objet : Information d'utilisation d'heures de délégation\n\nMadame, Monsieur la Direction,\n\nJe vous informe que j'utiliserai [X] heure(s) de délégation au titre de mon mandat de [Délégué·e Syndical·e / Membre titulaire du CSE], le [JJ/MM/AAAA] de [HHhMM] à [HHhMM].\n\nConformément au Code du travail, ces heures sont de plein droit considérées comme temps de travail effectif et payées à échéance normale.\n\n[Prénom Nom — Mandat CGT]",
			),
			array(
				'seed_key' => 'modele-militant-droit-alerte-vss',
				'slug'     => 'modele-droit-alerte-atteinte-droits-personnes-vss',
				'title'    => "Modèle — Droit d'alerte atteinte aux droits des personnes & enquête VSS (art. L. 2312-59)",
				'theme'    => 'vie-syndicale-elus',
				'type'     => 'modele',
				'audience' => 'militant',
				'order'    => 11,
				'summary'  => "Saisine écrite de l'employeur par un membre du CSE ou référent harcèlement sexuel pour déclencher une enquête conjointe immédiate.",
				'content'  => "Objet : Exercice du droit d'alerte pour atteinte aux droits des personnes (art. L. 2312-59 du Code du travail)\n\nMadame, Monsieur la Direction,\n\nEn ma qualité de membre élu·e du CSE [et/ou Référent·e harcèlement sexuel et agissements sexistes], je porte formellement à votre connaissance des faits susceptibles de caractériser une atteinte aux droits des personnes, à leur santé physique et mentale ou aux libertés individuelles au sein de l'établissement.\n\nConformément à l'article L. 2312-59 du Code du travail et à votre obligation de sécurité (art. L. 4121-1), je vous demande de procéder sans délai à une enquête conjointe avec les représentants du personnel et de prendre toutes les mesures conservatoires nécessaires pour protéger la victime et faire cesser ces agissements.\n\n[Prénom Nom — Élu·e CGT]",
			),
			array(
				'seed_key' => 'modele-militant-odj-cse',
				'slug'     => 'modele-inscription-ordre-du-jour-cse',
				'title'    => "Modèle — Inscription de points à l'ordre du jour du CSE",
				'theme'    => 'vie-syndicale-elus',
				'type'     => 'modele',
				'audience' => 'militant',
				'order'    => 12,
				'summary'  => "Courrier type pour demander l'inscription de questions collectives (salaires, DUERP, prévention VSS, conditions de travail) à l'ordre du jour.",
				'content'  => "Objet : Demande d'inscription de points à l'ordre du jour de la prochaine réunion du CSE\n\nBonjour,\n\nEn qualité de membre élu·e / représentant·e syndical·e CGT au CSE, je demande l'inscription des points suivants à l'ordre du jour de la prochaine réunion plénière :\n1. Situation des salaires, primes et conditions de travail ;\n2. Mise à jour du DUERP incluant la prévention des risques psychosociaux et des VSS ;\n3. Suivi des heures supplémentaires et du respect des temps de repos.\n\nMerci de transmettre les documents préparatoires au moins 3 jours avant la séance.\n\n[Prénom Nom — Élu·e CGT]",
			),
		);

		foreach ( $starters as $item ) {
			$exists = get_posts(
				array(
					'post_type'      => CGT_Outils_Post_Types::CPT_RESSOURCE,
					'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash' ),
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'no_found_rows'  => true,
					'meta_key'       => '_cgt_ressource_seed_key',
					'meta_value'     => (string) $item['seed_key'],
				)
			);

			if ( ! empty( $exists ) ) {
				continue;
			}

			$post_id = wp_insert_post(
				array(
					'post_type'    => CGT_Outils_Post_Types::CPT_RESSOURCE,
					'post_status'  => 'publish',
					'post_title'   => (string) $item['title'],
					'post_name'    => (string) $item['slug'],
					'post_excerpt' => (string) $item['summary'],
					'post_content' => (string) $item['content'],
					'menu_order'   => (int) $item['order'],
				),
				true
			);

			if ( is_wp_error( $post_id ) || (int) $post_id <= 0 ) {
				continue;
			}

			$post_id = (int) $post_id;
			update_post_meta( $post_id, '_cgt_ressource_seed_key', (string) $item['seed_key'] );
			update_post_meta( $post_id, '_cgt_ressource_audience', (string) $item['audience'] );
			update_post_meta( $post_id, '_cgt_ressource_type', (string) $item['type'] );
			wp_set_object_terms( $post_id, array( (string) $item['theme'] ), CGT_Outils_Post_Types::TAX_RESSOURCE_THEME, false );
		}
	}
}
