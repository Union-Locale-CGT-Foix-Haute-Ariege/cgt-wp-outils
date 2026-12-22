# AGENTS.md — RÈGLES PROJET : `cgt-wp-outils`

- **Dépôt local :** `W:\projects\cgt\cgt-wp-outils\`
- **Dépôt GitHub :** `https://github.com/Union-Locale-CGT-Foix-Haute-Ariege/cgt-wp-outils.git`
- **Déploiement VPS :** `/var/www/fastuser/data/www/cgt-fha.fr/wp-content/plugins/cgt-wp-outils/`
- **Rôle :** Boîte à outils syndicale pilotée par les données (générateur CFESES, assistant d'orientation VSS, futurs parcours), gestion éditoriale des fiches/tracts (`cgt_ressource`), annuaire local Ariège 09 (`cgt_annuaire`) et synchronisation API REST hors-ligne pour `cgt-mobile-app`.
- **Héritage :** Hérite implicitement des règles globales `workspace-core` (`W:\projects\_ai\plugins\core\rules\AGENTS.md`) et des conventions d'écosystème `W:\projects\cgt\AGENTS.md`.

---

## 1. Stack locale & Invariants non négociables

- **Stack :** PHP 8.3+ (`declare(strict_types=1);`, POO modulaire), JS Vanilla ES6 pur, CSS natif héritant des variables `--cgt-*` et classes `.cgt-*` de `cgt-wp-theme` avec valeurs de repli autonomes. Zéro jQuery, zéro build requis sur le VPS, zéro CDN tiers.
- **Préfixes réservés :** PHP `CGT_Outils_` / `cgt_outils_`, CPT `cgt_ressource` et `cgt_annuaire`, option `cgt_outils_settings`.
- **Confidentialité des outils citoyens (RGPD Art. 9) :**
  - Le générateur CFESES et l'assistant VSS s'exécutent intégralement dans le navigateur : aucune identité, date ou réponse d'orientation n'est envoyée au serveur ni conservée dans `localStorage` ou `sessionStorage`.
  - Maintien obligatoire du dispositif « Quitter vite » (`window.location.replace()`) et des numéros d'urgence sur l'espace VSS.
- **Délégation stricte du Code Militant à `cgt-wp-militant` :**
  - `cgt-wp-outils` ne stocke, ne saisit, ne hache et ne vérifie **aucun** Code Militant, et n'enregistre **pas** la route `POST /wp-json/ul-cgt/v1/verify-militant`.
  - `cgt-wp-outils` conserve uniquement la gestion éditoriale des fiches `cgt_ressource` (y compris l'audience `public` vs `militant`) et les injecte passivement via le filtre `cgt_militant_verified_payload`.
  - **Fail-Closed :** Toute fiche `cgt_ressource` marquée `militant` est exclue par défaut de `/livret-data`, des shortcodes publics, de la recherche WordPress, des sitemaps et de `wp/v2`. Tout affichage web conditionnel passe exclusivement par `function_exists('cgt_militant_is_unlocked') && cgt_militant_is_unlocked()`.
- **Non-destructivité :** Lecture des options via `wp_parse_args()`, seeding initial des structures ariégeoises et pages strictement idempotent, préservation des contenus et réglages existants à chaque mise à jour.

---

## 2. Projets voisins liés (lecture seule) & Ressources

- **Thème compagnon :** `W:\projects\cgt\cgt-wp-theme\docs\HOOKS_AND_TOOLS.md` (`template-outil.php`, hooks `cgt_fha_*`, `.cgt-printable-document`, `data-cgt-quick-exit`).
- **Autorité Code Militant :** `W:\projects\cgt\cgt-wp-militant\docs\SPEC.md` et `includes/functions-cgt-militant-api.php` (filtre `cgt_militant_verified_payload`, helpers `cgt_militant_is_active()` et `cgt_militant_is_unlocked()`).
- **Calendrier (pont optionnel stages formation) :** `W:\projects\cgt\cgt-wp-calendar\docs\`.
- **Application mobile :** `W:\projects\cgt\cgt-mobile-app\api-contract.json` et `W:\projects\cgt\cgt-mobile-app\docs\` (consommateur de `/sync-manifest`, `/livret-data`, `/outils-data` et du payload `militant_sheets`).
- **Ressources hors Git :** `W:\projects\_resources\_shared\cgt-brand\` et `W:\projects\_resources\cgt-wp-outils\`.

---

## 3. Pointeurs documentaires

- **Documentation permanente à maintenir dans `docs/` :**
  - `docs/ARCHITECTURE.md` (moteurs JSON data-driven, CPT, couplage défensif *Fail-Closed* avec `cgt-wp-militant` et `cgt-wp-calendar`)
  - `docs/API_REST_MOBILE.md` (contrats JSON `/sync-manifest`, `/livret-data`, `/outils-data` et injection `militant_sheets` via `cgt_militant_verified_payload`)
- **Historique de référence :** `docs/SPEC_RETRAIT_CODE_MILITANT.md` (intervention réalisée en `v1.1.0`).

---

## 4. État de la migration & règles de maintenance

- **v1.1.0 (réalisée) :** Retrait complet du Code Militant (admin, hash, route `/verify-militant`, rate-limiter), purge unique idempotente (`cgt_outils_purged_militant_secret_v1`), branchement passif sur `cgt_militant_verified_payload` (schéma `militant_sheets` 13 clés + `trainings` + `fcm_topic`), et verrouillage *Fail-Closed* (`query_ressources`, shortcodes, `/wp/v2/cgt_ressource`, sitemaps, `pre_get_posts`, `template_redirect`).
- **Maintenance continue :** Préserver l'absence de stockage/vérification de secret militant, maintenir la compatibilité JSON de `cgt-mobile-app` et mettre à jour `docs/` + `CGT_OUTILS_VERSION` à chaque évolution.