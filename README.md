# `cgt-wp-outils` — Boîte à Outils Syndicale, VSS, Annuaire Ariège & API Mobile

**Organisation :** Union Locale CGT Foix Haute-Ariège (`https://cgt-fha.fr/`)  
**Dépôt GitHub officiel :** `https://github.com/Union-Locale-CGT-Foix-Haute-Ariege/cgt-wp-outils`  
**Version :** `1.1.0`  
**Prérequis :** WordPress 6.4+, PHP 8.3+, zéro dépendance externe (aucun jQuery, aucun build Node/Webpack/React, aucun CDN).  
**Licence :** GPL-2.0-or-later

---

## Présentation

`cgt-wp-outils` est l'extension WordPress sur mesure qui porte la boîte à outils citoyenne et syndicale de l'Union Locale CGT Foix Haute-Ariège :

1. **Module 1 — Formation syndicale (CFESES) & Générateur de demande de congé (`[cgt_outil_cfeses]`) :**
   - Rappel du droit légal (12 j/an ou 18 j/an animateurs/responsables, maintien intégral de salaire/traitement, délai légal impératif J-30).
   - Pont automatique et sans erreur fatale vers `cgt-wp-calendar` pour afficher les prochains stages `formation-syndicale` avec pré-remplissage en un clic.
   - Générateur **100 % côté navigateur** (Secteur privé, FPE, FPT, FPH ; LRAR ou remise en main propre contre décharge ; contrôle temps réel J-30 ; aperçu A4 ; impression PDF ; copie presse-papiers).
2. **Module 2 — Espace VSS, Assistant d'orientation anonyme & Annuaire Ariège 09 (`[cgt_outil_vss]`) :**
   - Bouton **« Quitter vite »** permanent (en-tête + flottant + raccourci clavier `Double Échap`) exécutant `window.location.replace('https://meteofrance.com')`.
   - Bandeau d'urgence 24h/24 (**17**, **114** SMS, **3919**, **119**, **15/112**).
   - Assistant d'orientation en 3 étapes **100 % anonyme côté client** (Victime / Témoin / Élu·e, urgence immédiate, Privé / Fonction publique / Hors travail / Cadre militant) croisé dynamiquement avec les structures ariégeoises.
   - Annuaire local Ariège (09) pré-rempli de façon **idempotente** avec les **8 structures de référence** et filtrable sans rechargement par commune et par mission.
   - Définitions légales clés en accordéons HTML5 natifs (`<details>/<summary>`) et guides/tracts PDF.
3. **Gestion éditoriale (`cgt_ressource` & `cgt_annuaire`) & API REST Mobile (`/wp-json/ul-cgt/v1/`) :**
   - Alimente à la fois le site Web et le Livret hors-ligne de `cgt-mobile-app` (`/sync-manifest`, `/livret-data`, `/outils-data`).
   - La gestion du **Code Militant** (génération, chiffrement, rotation, liste blanche, récupération par e-mail et route `POST /wp-json/ul-cgt/v1/verify-militant`) est entièrement déléguée à l'extension compagnon **`cgt-wp-militant`**.
   - `cgt-wp-outils` injecte passivement les fiches `cgt_ressource` d'audience `militant` (`militant_sheets`), les stages (`trainings`) et le `fcm_topic` via le filtre `cgt_militant_verified_payload`, avec verrouillage **Fail-Closed** sur tout le site public et `/wp/v2/` tant que `cgt-wp-militant` n'est pas active ou que la session militante n'est pas déverrouillée.

---

## Confidentialité & RGPD (Article 9)

- **Générateur CFESES :** 100 % exécuté dans le navigateur (`assets/js/cgt-outils-cfeses.js`). Aucun nom, prénom, employeur ou date n'est transmis au serveur ni enregistré en base, cookie ou `localStorage`/`sessionStorage`.
- **Assistant VSS :** 100 % anonyme côté client (`assets/js/cgt-outils-vss.js`). Aucune réponse n'est transmise, loguée, ni stockée localement, et l'URL / l'historique ne sont jamais modifiés.
- **Préservation stricte des données :** La désactivation ou la mise à jour de l'extension ne supprime jamais les réglages (`cgt_outils_settings`), les fiches `cgt_ressource`, les structures `cgt_annuaire` ni les pages créées.

---

## Installation & Création des pages en 1 clic

1. Déployer le dossier `cgt-wp-outils/` dans `/var/www/fastuser/data/www/cgt-fha.fr/wp-content/plugins/cgt-wp-outils/`.
2. Activer l'extension dans **Extensions > Extensions installées**. À la première activation, les taxonomies, les **8 structures ariégeoises** et les fiches d'amorçage sont pré-remplies de façon idempotente.
3. Aller dans **Outils CGT > Réglages > 1. Pages & Intégration** et cliquer sur **« Créer / Vérifier les pages Outils par défaut »** :
   - `/outils/` (gabarit `page-templates/template-outil.php`, shortcode `[cgt_outils_hub]`)
   - `/outils/formation-cgt/` (parent `/outils/`, gabarit `template-outil.php`, shortcode `[cgt_outil_cfeses]`)
   - `/outils/vss/` (parent `/outils/`, gabarit `template-outil.php`, shortcode `[cgt_outil_vss]`)

---

## Shortcodes disponibles

| Shortcode | Attributs par défaut | Rôle |
| --- | --- | --- |
| `[cgt_outils_hub]` | `limit_ressources="12"` | Portail complet `/outils/` (CFESES, VSS, autres sous-pages & guides récents filtrables). |
| `[cgt_outil_cfeses]` | `show_calendar="1" show_resources="1"` | Module Formation syndicale, stages calendrier & générateur de demande de congé. |
| `[cgt_outil_vss]` | `show_directory="1" show_definitions="1" show_resources="1"` | Espace VSS complet : Quitter vite, urgences, assistant 3 étapes, annuaire 09, définitions & guides. |
| `[cgt_annuaire]` | `theme="vss" ville="" filtre_villes="1" filtre_missions="1" limit="100"` | Grille annuaire local filtrable (réutilisable pour `theme="conseillers-salarie-09"`). |
| `[cgt_ressources]` | `audience="public" theme="" type="" limit="12" filtre_themes="0"` | Grille des guides, fiches pratiques et tracts PDF. Avec `audience="militant"`, n'affiche aucun contenu (Fail-Closed) sauf si `cgt_militant_is_unlocked()` retourne `true`. |

---

## Mise à jour en un clic depuis GitHub

L'extension intègre `CGT_Outils_GitHub_Updater` connecté à la branche `main` de `Union-Locale-CGT-Foix-Haute-Ariege/cgt-wp-outils` :

1. Incrémenter `Version:` dans l'en-tête et la constante `CGT_OUTILS_VERSION` dans `cgt-wp-outils.php`.
2. Pousser sur `main`.
3. Dans WordPress (**Outils CGT > Réglages > 4. Mises à jour GitHub** ou **Extensions**), cliquer sur **« Vérifier les mises à jour maintenant »** puis **« Mettre à jour »**.
4. Le filtre `upgrader_source_selection` détecte automatiquement `cgt-wp-outils-main/` dans l'archive GitHub et le renomme vers le dossier actif (`cgt-wp-outils/`) sans aucune duplication ni perte de données.

---

## Documentation détaillée

- [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) — Architecture PHP/JS/CSS, intégration `cgt-wp-theme`, moteurs JSON extensibles (`cgt_outils_letter_generators` / `cgt_outils_decision_trees`).
- [docs/API_REST_MOBILE.md](docs/API_REST_MOBILE.md) — Contrat JSON complet `/wp-json/ul-cgt/v1/` aligné sur `cgt-mobile-app` (Kotlin Multiplatform / Room KMP) et passerelle `cgt-wp-militant`.
