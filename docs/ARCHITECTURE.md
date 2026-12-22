# Architecture Technique & Guide d'Extension — `cgt-wp-outils`

Ce document décrit l'architecture interne de l'extension **`cgt-wp-outils`** (v1.1.0), son intégration avec **`cgt-wp-theme`**, **`cgt-wp-calendar`** et **`cgt-wp-militant`**, ainsi que la procédure pour ajouter de nouveaux outils interactifs (générateurs de courriers ou arbres d'orientation) sans réécrire le cœur du plugin.

---

## 1. Arborescence commentée

```text
cgt-wp-outils/
├── cgt-wp-outils.php                              # En-tête WP, constantes, hooks d'activation/désactivation & bootstrap
├── uninstall.php                                  # Nettoyage optionnel (préserve 100 % des données par défaut)
├── includes/
│   ├── class-cgt-outils-plugin.php                # Orchestrateur singleton, options wp_parse_args, hooks cgt-wp-theme, horodatages
│   ├── class-cgt-outils-post-types.php            # CPT cgt_ressource & cgt_annuaire, 3 taxonomies, metaboxes, requêtes sans N+1
│   ├── class-cgt-outils-seeder.php                # Seeding idempotent (taxonomies, 8 structures Ariège, fiches exemples)
│   ├── class-cgt-outils-letter-engine.php         # Moteur générique de générateurs de courriers (JSON + filtre WP)
│   ├── class-cgt-outils-decision-engine.php       # Moteur générique d'arbres de décision (JSON + filtre WP)
│   ├── class-cgt-outils-calendar-bridge.php       # Pont optionnel sécurisé vers cgt-wp-calendar (stages formation-syndicale)
│   ├── class-cgt-outils-shortcodes.php            # 5 shortcodes publics + moteur de rendu templates isolé
│   ├── class-cgt-outils-rest-api.php              # 3 routes REST /wp-json/ul-cgt/v1/ + filtre passif cgt_militant_verified_payload
│   ├── class-cgt-outils-admin.php                 # Menu « Outils CGT », tableau de bord, 4 onglets Réglages, créateur de pages 1-clic
│   ├── class-cgt-outils-github-updater.php        # Updater natif WP depuis GitHub main + renommage cgt-wp-outils-main/
│   └── data/
│       ├── generator-cfeses.json                  # Modèle CFESES (Privé, FPE, FPT, FPH, J-30, LRAR / main propre)
│       └── tree-vss.json                          # Arbre d'orientation VSS (3 étapes, danger immédiat, FP, 5 définitions)
├── templates/
│   ├── hub-outils.php                             # Rendu [cgt_outils_hub]
│   ├── outil-cfeses.php                           # Rendu [cgt_outil_cfeses]
│   ├── outil-vss.php                              # Rendu [cgt_outil_vss]
│   ├── partial-annuaire.php                       # Rendu [cgt_annuaire] filtrable par commune et mission
│   └── partial-ressources.php                     # Rendu [cgt_ressources] avec lecture intégrée et lien PDF
├── assets/
│   ├── css/cgt-outils.css                         # Héritage strict cgt-wp-theme + fallbacks autonomes + @media print A4
│   └── js/
│       ├── cgt-outils-cfeses.js                   # Moteur JS Vanilla 100 % client-side CFESES
│       ├── cgt-outils-vss.js                      # Moteur JS Vanilla 100 % client-side VSS + filtres + Quick Exit
│       └── cgt-outils-admin.js                    # Sélecteur PDF wp.media + onglets Réglages (admin uniquement)
└── docs/
    ├── ARCHITECTURE.md                            # Ce document
    └── API_REST_MOBILE.md                         # Contrat JSON complet aligné sur cgt-mobile-app
```

---

## 2. Intégration avec `cgt-wp-theme`

### A. Hooks PHP consommés

| Hook `cgt-wp-theme` | Callback `CGT_Outils_Plugin` | Comportement |
| --- | --- | --- |
| `cgt_fha_before_tool_header` | `hook_before_tool_header( int $page_id )` | Injecte la barre de sécurité supérieure « Quitter vite (Échap × 2) » sur la page VSS (et pose un verrou anti-doublon pour le template). |
| `cgt_fha_auto_render_child_tools` | `hook_auto_render_child_tools( bool $enabled, int $page_id )` | Retourne `false` sur la page Hub `/outils/` pour laisser `[cgt_outils_hub]` piloter la grille des outils sans duplication. |
| `cgt_fha_after_tool_content` | `hook_after_tool_content( int $page_id )` | Injecte automatiquement le module Hub / CFESES / VSS sur la page configurée si son shortcode n'est pas déjà présent dans `post_content`. |
| `cgt_fha_after_page_content` | `hook_after_page_content( string $page_slug )` | Repli identique si une page configurée utilise `page.php` au lieu de `page-templates/template-outil.php`. |
| `cgt_fha_after_tool_wrapper` | `hook_after_tool_wrapper( int $page_id )` | Ajoute un bandeau sobre d'orientation vers la permanence confidentielle de l'UL en bas des pages CFESES et VSS. |
| `cgt_fha_home_tools_highlight` | `hook_home_tools_highlight()` | Injecte optionnellement (case dédiée dans Réglages) deux cartes raccourcis CFESES et VSS sur la page d'accueil. |

### B. Héritage CSS & Impression A4

- `assets/css/cgt-outils.css` consomme exclusivement les tokens CSS de `cgt-wp-theme` (`--cgt-red`, `--cgt-red-dark`, `--cgt-red-soft`, `--bg-main`, `--bg-soft`, `--bg-topbar`, `--text-main`, `--text-muted`, `--border-card`, `--border-subtle`, `--radius-btn`, `--radius-card`, `--radius-panel`, `--radius-pill`, `--shadow-card`, `--shadow-float`, `--font-sans`, `--transition-fast`), chacun protégé par une valeur de repli autonome.
- **Isolation `@media print` :** `cgt-wp-theme/style.css` isole automatiquement `.cgt-printable-document` via `body:has(.cgt-printable-document)`. Pour ne jamais empêcher l'impression classique de l'annuaire VSS avant la fin du parcours, `cgt-outils-vss.js` n'ajoute la classe `.cgt-printable-document` sur la feuille de route qu'à l'étape 3.

---

## 3. Stockage, Performance & Sécurité

- **Options :**
  - `cgt_outils_settings` (`autoload = true`, léger) : toujours lue via `wp_parse_args( get_option(...), self::get_default_settings() )`.
  - `cgt_outils_secrets` (`autoload = false`) : stocke uniquement `github_token` (optionnel) afin de ne pas alourdir les requêtes publiques. Les anciennes clés `militant_code_hash` / `militant_code_updated_at` sont purgées de façon unique et idempotente par `CGT_Outils_Plugin::maybe_purge_legacy_militant_secret()` (drapeau `cgt_outils_purged_militant_secret_v1`), avec suppression des transients hérités `_transient_cgt_outils_rl_mil_*`.
  - `cgt_outils_timestamps` (`autoload = false`) : horodatages UNIX exposés sur `/sync-manifest`.
- **Requêtes CPT sans N+1 :** `CGT_Outils_Post_Types::query_ressources()` et `query_annuaire()` amorcent les caches méta et taxonomies en lot (`update_meta_cache`, `update_object_term_cache`).
- **Chargement conditionnel :** Les fichiers CSS/JS front ne sont chargés que sur les pages configurées ou contenant un shortcode `cgt-wp-outils`. `cgt-outils-admin.js` et `wp_enqueue_media()` ne se chargent que sur l'écran d'édition `cgt_ressource` ou l'écran Réglages.

### Délégation *Fail-Closed* du Code Militant vers `cgt-wp-militant`

Depuis la v1.1.0, `cgt-wp-outils` ne stocke, ne saisit, ne hache et ne vérifie aucun Code Militant et n'enregistre plus la route `POST /wp-json/ul-cgt/v1/verify-militant`. Toute la sécurité d'authentification est déléguée à **`cgt-wp-militant`** selon un couplage strictement défensif et *Fail-Closed* :

- **Helpers défensifs internes :** `CGT_Outils_Plugin::is_militant_plugin_active()` (vérifie `cgt_militant_is_active()`) et `CGT_Outils_Plugin::is_militant_unlocked()` (vérifie `cgt_militant_is_unlocked()` ; retourne `false` si `cgt-wp-militant` est inactive).
- **Injection mobile passive :** `CGT_Outils_Rest_Api::inject_militant_sheets()` écoute le filtre `cgt_militant_verified_payload` et n'injecte `militant_sheets`, `trainings` et `fcm_topic` que si `$payload['valid'] === true`.
- **Verrouillage *Fail-Closed* des fiches `cgt_ressource` d'audience `militant` :**
  - `query_ressources()` restreint toute valeur d'audience inconnue (y compris `'all'`) à `'public'` et applique une `meta_query` SQL stricte (`NOT EXISTS` ou `!= 'militant'`).
  - `GET /wp-json/ul-cgt/v1/livret-data` et les shortcodes `[cgt_outils_hub]`, `[cgt_outil_cfeses]`, `[cgt_outil_vss]` demandent exclusivement `audience = 'public'`.
  - `[cgt_ressources audience="militant"]` retourne `''` sans exécuter de requête tant que `CGT_Outils_Plugin::is_militant_unlocked()` est `false`.
  - `/wp/v2/cgt_ressource` est bloqué en `403` sans capacité `edit_posts` via `rest_request_before_callbacks` (et filtré en défense en profondeur via `rest_cgt_ressource_query`), tout en préservant l'éditeur Gutenberg en back-office (`show_in_rest => true`).
  - `wp_sitemaps_post_types` retire `cgt_ressource` et `cgt_annuaire` des sitemaps XML.
  - `pre_get_posts` exclut les fiches `militant` des requêtes publiques (recherche, archives, `'any'`) sans session militante ouverte ni `edit_posts`.
  - `template_redirect` renvoie une `404` stricte sur tout accès direct à une fiche `cgt_ressource` marquée `militant` sans session militante ouverte ni `edit_posts`.

---

## 4. Comment ajouter un futur module (Data-Driven)

Grâce aux moteurs pilotés par JSON, de nouveaux outils syndicaux (*Entretien préalable*, *Accident du travail*, *Heures de délégation*, *Rupture conventionnelle*) peuvent être ajoutés par un mini-plugin ou un module complémentaire sans modifier le cœur de `cgt-wp-outils`.

### Exemple 1 — Ajouter un générateur de courrier via `cgt_outils_letter_generators`

```php
add_filter(
	'cgt_outils_letter_generators',
	static function ( array $generators ): array {
		$generators['heures_delegation'] = array(
			'id'            => 'heures_delegation',
			'version'       => 1,
			'title'         => 'Bon de délégation CSE / Délégué Syndical',
			'client_only'   => true,
			'deadline_days' => 0,
			'statuses'      => array(
				'prive' => array(
					'id'            => 'prive',
					'label'         => 'Secteur privé (CSE / DS)',
					'law_reference' => 'Code du travail, articles L. 2315-7 et suivants',
					'subject'       => "Information d'utilisation d'heures de délégation",
				),
			),
		);

		return $generators;
	}
);
```

Ce nouveau générateur est immédiatement exposé sur `GET /wp-json/ul-cgt/v1/outils-data` sous `letter_generators.heures_delegation` pour l'application mobile `cgt-mobile-app`.

### Exemple 2 — Ajouter un arbre d'orientation via `cgt_outils_decision_trees`

```php
add_filter(
	'cgt_outils_decision_trees',
	static function ( array $trees ): array {
		$trees['accident_travail'] = array(
			'id'          => 'accident_travail',
			'version'     => 1,
			'title'       => 'Assistant Accident du travail / Trajet (24 h)',
			'client_only' => true,
			'anonymous'   => true,
			'steps'       => array(
				// Définition structurée des étapes et réflexes
			),
		);

		return $trees;
	}
);
```

### Exemple 3 — Ajouter un nouvel annuaire thématique

1. Créer ou réutiliser un terme dans `cgt_annuaire_theme` (ex. `conseillers-salarie-09`).
2. Ajouter les structures dans **Outils CGT > Annuaire Ariège** avec leurs communes (`cgt_annuaire_ville`) et téléphones.
3. Afficher la grille filtrable sur n'importe quelle page via `[cgt_annuaire theme="conseillers-salarie-09" filtre_villes="1"]`.
