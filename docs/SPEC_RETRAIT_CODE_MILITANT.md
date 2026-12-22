# SPEC_RETRAIT_CODE_MILITANT.md — RETRAIT DE LA GESTION DU CODE MILITANT DE `cgt-wp-outils`

**Cible :** Évolution de refactorisation et découplage de l'extension `cgt-wp-outils`
**Dépôt local :** `W:\projects\cgt\cgt-wp-outils\`
**Dépôt GitHub :** `https://github.com/Union-Locale-CGT-Foix-Haute-Ariege/cgt-wp-outils.git`
**Extension partenaire :** `W:\projects\cgt\cgt-wp-militant\` (`docs/HOOKS_AND_FILTERS.md`, `docs/API_REST_CONTRACT.md`)

---

## 1. Contexte, Objectif & Périmètre exact

L'authentification par Code Militant (génération, chiffrement/hachage, rotation périodique ou d'urgence, liste blanche, récupération par e-mail, session web et propriété de la route `POST /wp-json/ul-cgt/v1/verify-militant`) est désormais centralisée dans une extension critique dédiée : **`cgt-wp-militant`**.

L'objectif de cette intervention est de **retirer toute prérogative de gestion, de stockage et de vérification du Code Militant dans `cgt-wp-outils`**, afin d'éliminer :
- toute double saisie ou désynchronisation de code dans l'administration WordPress ;
- toute collision d'enregistrement REST sur `POST /wp-json/ul-cgt/v1/verify-militant` entre les deux extensions ;
- tout reliquat d'ancien hash de code militant dans les options de `cgt-wp-outils`.

### Frontière fonctionnelle après intervention
- **Ce qui est SUPPRIMÉ de `cgt-wp-outils` :**
  - Les champs et sections de configuration du Code Militant dans *Outils CGT > Réglages*.
  - La logique de hachage (`password_hash` / `wp_hash_password`) et de vérification (`password_verify`) du code.
  - L'enregistrement de la route `POST /wp-json/ul-cgt/v1/verify-militant` et ses compteurs/transients de rate-limiting IP associés.
  - L'entrée de hash du code militant stockée dans `cgt_outils_settings` (ou option dédiée).
- **Ce qui est CONSERVÉ intact dans `cgt-wp-outils` :**
  - Tous les outils citoyens et moteurs JSON existants (CFESES, VSS, et tout autre module présent dans le dépôt), les pages, les shortcodes, le pont `cgt-wp-calendar` et l'auto-updater GitHub.
  - Le CPT `cgt_ressource` et sa distinction d'audience **`public`** vs **`militant`** (la rédaction des fiches et modèles militants reste dans `cgt-wp-outils`).
  - Le CPT `cgt_annuaire` (structures VSS 09, Conseillers du Salarié 09, etc.).
  - Les routes publiques `GET /wp-json/ul-cgt/v1/sync-manifest`, `GET /wp-json/ul-cgt/v1/livret-data` et `GET /wp-json/ul-cgt/v1/outils-data`.
- **Ce qui est AJOUTÉ dans `cgt-wp-outils` :**
  - Un branchement passif et défensif sur le filtre `cgt_militant_verified_payload` pour injecter `militant_sheets` lorsque `cgt-wp-militant` valide un code mobile.
  - Une routine unique et idempotente de purge de l'ancien hash en base.
  - Un audit et verrouillage *Fail-Closed* garantissant qu'aucune fiche `cgt_ressource` marquée `militant` ne fuite publiquement.

---

## 2. Phase 1 — Audit préalable obligatoire du code existant

Avant toute écriture, inspecter les fichiers réels de `W:\projects\cgt\cgt-wp-outils\` (et consulter si présent `W:\projects\cgt\cgt-wp-militant\docs\HOOKS_AND_FILTERS.md`) pour identifier avec exactitude :

1. **Stockage actuel du secret :** nom exact de la clé dans `cgt_outils_settings` (ex. `militant_code_hash` ou équivalent) ou d'une éventuelle option séparée dans `wp_options`.
2. **Transients de rate-limiting :** préfixe exact des transients créés par l'ancien endpoint `verify-militant` de `cgt-wp-outils`.
3. **Schéma JSON exact de `militant_sheets` :** relever dans `includes/class-cgt-outils-rest-api.php` la structure exacte de chaque objet retourné jusqu'ici dans `militant_sheets` (noms des propriétés : `id`, `title`, `theme`, `type`, `summary`, `content_html`, `pdf_url`, `pdf_size`, `order`, `updated_at`, etc.) afin de la conserver **à l'identique** pour `cgt-mobile-app`.
4. **Mode de qualification de l'audience `militant` sur `cgt_ressource` :** vérifier si le code existant utilise une post meta (ex. `_cgt_res_audience = 'militant'`), une taxonomie (ex. `cgt_outil_public` avec terme `militant`), ou les deux, et réutiliser strictement la même requête interne.
5. **Exposition WordPress native de `cgt_ressource` :** vérifier les arguments de `register_post_type( 'cgt_ressource', ... )` (`public`, `publicly_queryable`, `exclude_from_search`, `show_in_rest`).
6. **Modules additionnels éventuels :** vérifier dans `AGENTS.md` et `includes/` si d'autres outils ont été ajoutés depuis la v1.0.0 pour ne rien écraser.

---

## 3. Spécifications des modifications Back-Office & Migration SQL/Options

### 3.1 Administration (`includes/class-cgt-outils-admin.php` & templates admin éventuels)
1. **Suppression des réglages du Code Militant :**
   - Retirer la section, l'onglet ou les champs **« Espace Militant »** permettant de saisir ou modifier un Code Militant dans *Outils CGT > Réglages*.
   - Retirer du callback de sauvegarde/sanitization toute lecture de `$_POST` relative au code militant, tout appel à `password_hash()` / `wp_hash_password()`, ainsi que la clé correspondante dans le tableau `$defaults` des options.
2. **Indicateur d'état passif (lecture seule) :**
   - Dans la metabox *Audience* de `cgt_ressource` (lorsque l'option `militant` est proposée) et/ou dans un court encart informatif sur le tableau de bord *Outils CGT*, afficher un message d'état sans aucun champ de saisie :
     - Si `function_exists( 'cgt_militant_is_active' ) && cgt_militant_is_active()` :
       *« Le contrôle d'accès par Code Militant est actif et géré par l'extension Code Militant (`cgt-wp-militant`). »* (avec un lien pratique vers `admin_url( 'admin.php?page=cgt-militant' )` si `current_user_can( 'manage_options' )` et que la page existe).
     - Sinon :
       *« Extension `cgt-wp-militant` non détectée : par sécurité, les ressources marquées « Militant » restent masquées au public et à l'application mobile tant que `cgt-wp-militant` n'est pas activée. »*

### 3.2 Purge idempotente de l'ancien secret en base
Implémenter une routine légère exécutée sur `init` ou `admin_init`, gardée par une option de version de migration `cgt_outils_purged_militant_secret_v1` :

```php
if ( ! get_option( 'cgt_outils_purged_militant_secret_v1' ) ) {
    $settings = get_option( 'cgt_outils_settings', [] );
    if ( is_array( $settings ) ) {
        // Supprimer uniquement les clés liées à l'ancien code militant (adapter aux clés exactes relevées en Phase 1)
        unset(
            $settings['militant_code_hash'],
            $settings['militant_code'],
            $settings['espace_militant_hash']
        );
        update_option( 'cgt_outils_settings', $settings );
    }

    // Si une option dédiée séparée existait dans le code audité, la supprimer également via delete_option().
    // Purger proprement les anciens transients de rate-limiting militant propres à cgt-wp-outils.

    update_option( 'cgt_outils_purged_militant_secret_v1', time(), true );
}
```

Cette routine ne doit modifier aucun autre réglage de `cgt_outils_settings` (IDs des pages Hub/CFESES/VSS, organisme CFESES, URL « Quitter vite », token GitHub).

---

## 4. Spécifications API REST & Passerelle vers `cgt-wp-militant`

### 4.1 Retrait de la route `/verify-militant` dans `includes/class-cgt-outils-rest-api.php`
1. **Supprimer intégralement** l'appel `register_rest_route( 'ul-cgt/v1', '/verify-militant', ... )`.
2. **Supprimer** le callback de vérification du code et les méthodes privées de rate-limiting IP qui n'étaient utilisées que par `/verify-militant`.
3. **Conserver sans régression** les 3 routes publiques appartenant à `cgt-wp-outils` :
   - `GET /wp-json/ul-cgt/v1/sync-manifest`
   - `GET /wp-json/ul-cgt/v1/livret-data`
   - `GET /wp-json/ul-cgt/v1/outils-data`

### 4.2 Branchement passif sur `cgt_militant_verified_payload`
Dans `CGT_Outils_REST_API` (ou `CGT_Outils_Plugin`, chargé avant `rest_api_init`), enregistrer le filtre suivant :

```php
add_filter( 'cgt_militant_verified_payload', [ $this, 'inject_militant_sheets' ], 10, 2 );
```

Spécification exacte de la méthode :

```php
/**
 * Injecte les fiches et modèles d'audience "militant" dans la réponse de cgt-wp-militant
 * après validation réussie du Code Militant pour l'application mobile.
 *
 * @param array<string, mixed> $payload Payload initial construit par cgt-wp-militant.
 * @param mixed                $request Instance WP_REST_Request éventuelle.
 * @return array<string, mixed>
 */
public function inject_militant_sheets( array $payload, $request = null ): array {
    // Sécurité défensive : n'injecter les fiches que si cgt-wp-militant a explicitement validé le code.
    if ( empty( $payload['valid'] ) || true !== $payload['valid'] ) {
        return $payload;
    }

    $payload['militant_sheets'] = $this->get_formatted_militant_sheets();
    return $payload;
}
```

- `get_formatted_militant_sheets()` réutilise **exactement** le formatteur de fiches déjà employé par `cgt-wp-outils` afin que `cgt-mobile-app` reçoive la même structure JSON qu'auparavant.
- Si `cgt-wp-militant` est désactivée, ce filtre n'est simplement pas appelé : aucune dépendance de classe, aucun `require` inter-plugins, aucune erreur fatale.

---

## 5. Durcissement *Fail-Closed* des ressources `audience = militant`

Vérifier et verrouiller tous les vecteurs de lecture des contenus `cgt_ressource` ayant l'audience `militant` :

1. **Endpoint public `GET /wp-json/ul-cgt/v1/livret-data` :**
   - Doit retourner dans `sheets` **uniquement** les `cgt_ressource` publiées dont l'audience est explicitement `public` (exclure toute fiche `militant`).
2. **Shortcodes & Templates Web (`[cgt_outils_hub]`, `[cgt_ressources]`, `[cgt_outil_cfeses]`, `[cgt_outil_vss]`) :**
   - Par défaut, exclure côté serveur (dans `WP_Query`) les `cgt_ressource` marquées `militant`.
   - Si le code existant prévoit un affichage web optionnel des fiches militantes (ou un attribut `audience="militant"` sur `[cgt_ressources]`), n'autoriser l'exécution de la requête que si :
     ```php
     $can_view_militant = function_exists( 'cgt_militant_is_unlocked' ) && true === cgt_militant_is_unlocked();
     ```
     Dans le cas contraire, ne retourner aucune fiche militante dans le HTML (jamais de masquage purement CSS/JS).
3. **Fuite éventuelle via le cœur WordPress (`wp/v2`, recherche, permaliens directs, sitemaps) :**
   - Si `cgt_ressource` est enregistré avec `'public' => true`, `'publicly_queryable' => true` ou `'show_in_rest' => true` :
     - Soit désactiver `show_in_rest` en front public (ou restreindre `rest_cgt_ressource_query` aux seules fiches `public`) pour qu'un appel à `/wp-json/wp/v2/cgt_ressource` n'expose jamais une fiche `militant`.
     - Filtrer la recherche publique, les archives/sitemaps et l'accès single direct d'une fiche `cgt_ressource` marquée `militant` lorsque `!( function_exists( 'cgt_militant_is_unlocked' ) && cgt_militant_is_unlocked() )` et `!current_user_can( 'edit_posts' )` (retourner 404 ou écran verrouillé sans exposer le titre/contenu).

---

## 6. Documentation, Versionnement GitHub & Critères de validation

### 6.1 Mise à jour de la documentation du dépôt
Mettre à jour en cohérence avec le code modifié :
- **`AGENTS.md` :** aligner sur le format court (< 6 Ko) du workspace `W:\projects\cgt\`, sans aucune mention d'anciens chemins relatifs obsolètes, tout en conservant mention de tous les outils actifs du dépôt.
- **`README.md` :** retirer la configuration du Code Militant des instructions de `cgt-wp-outils` et documenter le rôle compagnon de `cgt-wp-militant`.
- **`docs/ARCHITECTURE.md` :** documenter le principe de délégation *Fail-Closed* vers `cgt-wp-militant`.
- **`docs/API_REST_MOBILE.md` :** documenter les 3 routes directes (`/sync-manifest`, `/livret-data`, `/outils-data`) et préciser que `POST /wp-json/ul-cgt/v1/verify-militant` est portée par `cgt-wp-militant` avec enrichissement `militant_sheets` via le filtre `cgt_militant_verified_payload`.

### 6.2 Incrémentation de version (Auto-Updater GitHub)
- Dans `cgt-wp-outils.php`, incrémenter le numéro `Version:` de l'en-tête WordPress ainsi que la constante `CGT_OUTILS_VERSION` à la version mineure suivante (ex. `1.0.x` -> `1.1.0`, selon la version actuellement présente dans le fichier) afin de permettre la mise à jour en 1 clic sur le VPS avant l'activation de `cgt-wp-militant`.

### 6.3 Checklist de validation finale
- [ ] `php -l` passe sans erreur sur tous les fichiers PHP du plugin.
- [ ] Aucune occurrence résiduelle de `verify-militant` dans `register_rest_route` côté `cgt-wp-outils`.
- [ ] Aucune saisie ni hachage de Code Militant dans l'interface d'administration de `cgt-wp-outils`.
- [ ] `apply_filters( 'cgt_militant_verified_payload', [ 'valid' => true, 'militant_sheets' => [] ] )` retourne bien les fiches `cgt_ressource` d'audience `militant` au format attendu par `cgt-mobile-app`, et ne retourne rien si `'valid' => false`.
- [ ] Aucune fiche `cgt_ressource` d'audience `militant` n'apparaît dans `GET /wp-json/ul-cgt/v1/livret-data`, dans `/wp-json/wp/v2/`, ni dans le HTML public lorsque la session militante est fermée ou que `cgt-wp-militant` est inactive.
- [ ] Le plugin fonctionne sans erreur ni notice PHP aussi bien avec `cgt-wp-militant` désactivée qu'avec `cgt-wp-militant` activée.