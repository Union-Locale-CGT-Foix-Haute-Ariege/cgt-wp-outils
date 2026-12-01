# AGENTS.md — CAHIER DES CHARGES COMPLET : EXTENSION WORDPRESS `cgt-wp-outils`

**Projet :** Boîte à outils syndicale, Guides/Tracts, Annuaire Ariège & API Mobile pour l'Union Locale CGT Foix Haute-Ariège (`https://cgt-fha.fr/`)
**Dépôt GitHub officiel :** `https://github.com/Union-Locale-CGT-Foix-Haute-Ariege/cgt-wp-outils.git`
**Page GitHub :** `https://github.com/Union-Locale-CGT-Foix-Haute-Ariege/cgt-wp-outils`
**Chemin de déploiement VPS :** `/var/www/fastuser/data/www/cgt-fha.fr/wp-content/plugins/cgt-wp-outils/`
**Thème compagnon :** `cgt-wp-theme` (socle modulaire « Outils & Ressources » déjà déployé : `template-outil.php`, hooks `cgt_fha_*`, design system `.cgt-*`, impression `.cgt-printable-document`, bouton `data-cgt-quick-exit`).

---

## 1. PHILOSOPHIE TECHNIQUE, SÉCURITÉ & RGPD (NON NÉGOCIABLE)

Tu es l'unique développeur de cette extension WordPress sur mesure, souveraine et hautement évolutive.

### A. Stack technique stricte
- **PHP :** 8.3+ (`declare(strict_types=1);`), architecture orientée objet propre, préfixe strict `CGT_Outils_` / `cgt_outils_`.
- **Front-End :** CSS natif héritant automatiquement des variables de `cgt-wp-theme` (`--cgt-red`, `--cgt-red-dark`, `--bg-main`, `--bg-soft`, `--text-main`, `--text-muted`, `--border-card`, `--radius-card`) avec **valeurs de repli autonomes** si le thème n'est pas actif. JavaScript **Vanilla ES6** pur.
- **Zéro dépendance externe :** Aucun jQuery, aucun React/Webpack/Build Node.js, aucun Bootstrap/Tailwind CDN, aucune police Google Fonts, aucun traceur tiers.
- **Sécurité WordPress :** Échappement systématique (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`), validation/assainissement de toutes les entrées (`sanitize_*`), nonces sur toutes les actions admin, capacités strictes (`manage_options` / `edit_posts`), requêtes préparées si SQL.

### B. Confidentialité & RGPD Article 9 (Données syndicales & VSS)
- **Zéro stockage serveur sur les outils citoyens :**
  - Le **Générateur de demande de congé CFESES** fonctionne **100 % côté client** (navigateur) : les noms, prénoms, employeurs et dates saisis ne sont jamais envoyés au serveur ni enregistrés en base de données.
  - L'**Assistant d'orientation VSS** fonctionne **100 % côté client et de manière anonyme** : aucune réponse sélectionnée dans l'arbre de décision n'est transmise, loguée ou stockée côté serveur (ni dans `localStorage` / `sessionStorage`, afin de ne laisser aucune trace sur un ordinateur partagé).
- **Bouton « Quitter vite » obligatoire sur l'espace VSS :** Utilise `window.location.replace('https://meteofrance.com')` (URL neutre configurable) afin de remplacer l'entrée courante de l'historique du navigateur.
- **Préservation stricte des données :** Aucune mise à jour ou désactivation ne doit supprimer les réglages (`cgt_outils_settings`), les fiches ressources, les structures d'annuaire ou les pages créées. Toutes les options sont lues via `wp_parse_args( get_option(...), $defaults )`. Le pré-remplissage initial (seeding) est strictement idempotent.

### C. Sources de référence locales (si présentes dans le workspace parent)
Avant de coder, vérifie la présence dans le dossier parent de :
- `../ressources/` (notamment `HOOKS_AND_TOOLS.md` de `cgt-wp-theme` ou un exemple d'updater GitHub existant pour t'aligner strictement sur les conventions en place).
- `../skills/` (`wp-plugin-development`, `wp-performance`).

---

## 2. ARCHITECTURE MODULAIRE & TYPES DE CONTENUS (DATA-DRIVEN)

L'extension est conçue pour héberger aujourd'hui **Formation syndicale (CFESES)** et **VSS + Annuaire Ariège**, puis accueillir facilement de futurs modules (ex. *Entretien préalable*, *Accident du travail*, *Heures de délégation*, *Rupture conventionnelle*) sans réécrire le cœur du plugin.

### A. Custom Post Type 1 — Fiches Droits, Guides & Tracts PDF (`cgt_ressource`)
Permet d'alimenter à la fois les pages thématiques du site Web et le Livret hors-ligne de `cgt-mobile-app` :
- **Taxonomie :** `cgt_ressource_theme` (termes pré-créés à l'activation : `vss`, `formation-syndicale`, `mes-droits`, `urgence-employeur`, `vie-syndicale-elus`).
- **Metaboxes propres :**
  - *Audience* : `public` (Tous salariés & syndiqués) ou `militant` (Réservé Espace Militant / Élus sur l'appli mobile).
  - *Type de ressource* : `fiche` (Fiche pratique), `guide` (Guide complet), `tract` (Tract / Affiche), `modele` (Modèle de courrier).
  - *Fichier PDF joint* : Sélecteur Médiathèque WordPress (`wp_enqueue_media()`) stockant l'ID d'attachement + calcul automatique de la taille affichable (ex. `PDF • 420 Ko`).
  - *Ordre d'affichage* (`menu_order` / entier) et *Résumé court* (extrait).

### B. Custom Post Type 2 — Annuaire Local & Structures d'Aide (`cgt_annuaire`)
Un moteur d'annuaire unique réutilisable sur VSS, Urgence juridique et Appli mobile :
- **Taxonomies :**
  - `cgt_annuaire_theme` : `vss`, `conseillers-salarie-09`, `defense-syndicale`, `institutions-travail`.
  - `cgt_annuaire_ville` (Communes de permanence en Ariège) : `Foix`, `Tarascon-sur-Ariège`, `Pamiers`, `Saint-Girons`, `Lavelanet`, `Mirepoix`, `Laroque-d'Olmes`, `Départemental / National`.
- **Metaboxes structurées :**
  - *Badges de mission* (ex. `Écoute`, `Soins`, `Juridique`, `Judiciaire`, `Accueil de jour`, `Enfance`, `Syndicat`, `Urgence`).
  - *Téléphone principal* + *Téléphone secondaire* (formatés en liens `tel:` cliquables).
  - *E-mail* & *Site web* (optionnels).
  - *Adresse du siège* + *Requête GPS* (pour le bouton itinéraire / Appli mobile).
  - *Détail des permanences* (texte court structuré : villes, adresses de permanence, horaires).
  - *Tags d'orientation VSS* (cases à cocher : `travail`, `soins`, `ecoute`, `judiciaire`, `enfant`, `collectif`, `urgence`) permettant à l'assistant VSS de faire remonter automatiquement les bons contacts locaux selon les choix de la personne.
  - *Priorité d'affichage* (entier).

### C. Moteurs génériques pilotés par JSON (`includes/data/`)
Pour garantir l'évolutivité Web + Mobile sans duplication de logique :
1. **Moteur de générateurs de courriers (`CGT_Outils_Letter_Engine`) :**
   - Lit une définition structurée (par défaut `includes/data/generator-cfeses.json`, extensible par filtre WordPress `cgt_outils_letter_generators`).
   - Rend le formulaire en 2 colonnes (`.cgt-tool-panel` : saisie à gauche, aperçu temps réel à droite dans `.cgt-printable-document`), gère les règles de calcul (nombre de jours, alerte J-30), la copie presse-papiers et l'impression PDF A4 (`window.print()`).
2. **Moteur d'arbres de décision d'orientation (`CGT_Outils_Decision_Engine`) :**
   - Lit un arbre JSON structuré (par défaut `includes/data/tree-vss.json`, extensible par filtre `cgt_outils_decision_trees`).
   - Affiche un parcours étape par étape (`.cgt-stepper`, `.cgt-choice-grid`, `.cgt-choice-card`), avec bouton *Retour*, *Recommencer*, bandeau d'urgence prioritaire si danger immédiat, puis feuille de route personnalisée croisée dynamiquement avec les fiches `cgt_annuaire` correspondantes.

---

## 3. MODULE 1 : FORMATION SYNDICALE (CFESES) & GÉNÉRATEUR DE DEMANDE DE CONGÉ

Exposé via le shortcode `[cgt_outil_cfeses]` (et injecté automatiquement sur la page configurée comme page Formation).

### A. Volet informatif & Calendrier dynamique
1. **Encart rappel du droit (`.cgt-callout--info`) :**
   - Droit ouvert à **tous les salariés et agents publics** (syndiqués ou non) : jusqu'à **12 jours ouvrables par an** (18 jours pour les animateurs de stages et salariés appelés à exercer des responsabilités syndicales).
   - **Maintien intégral du salaire / traitement**.
   - **Délai légal impératif :** la demande doit être transmise à l'employeur **au moins 30 jours calendaires avant le début du stage**.
2. **Pont automatique vers `cgt-wp-calendar` :**
   - Si l'extension `cgt-wp-calendar` est active, interroge proprement les prochains événements de type formation (ou propose un lien vers `/calendrier/` avec filtre formation), sans jamais générer d'erreur fatale si `cgt-wp-calendar` est désactivé.
   - Si des stages à venir sont trouvés dans `cgt-wp-calendar`, proposer un bouton **« Pré-remplir le générateur avec ce stage »** (intitulé + dates de début/fin).

### B. Générateur interactif de demande de congé (100 % Client-Side JS)
- **Critères du formulaire :**
  1. **Statut professionnel (adapte automatiquement le destinataire, la formule et les articles de loi) :**
     - *Secteur privé* → Référence : **Code du travail, articles L. 2145-5 à L. 2145-13 et R. 2145-1 à R. 2145-6** (Congé de formation économique, sociale, environnementale et syndicale — CFESES).
     - *Fonction publique d'État (FPE)* → Référence : **Code général de la fonction publique, articles L. 215-1 à L. 215-2 et décret n° 84-474 du 15 juin 1984**.
     - *Fonction publique Territoriale (FPT)* → Référence : **Code général de la fonction publique, articles L. 215-1 à L. 215-2 et décret n° 85-552 du 22 mai 1985**.
     - *Fonction publique Hospitalière (FPH)* → Référence : **Code général de la fonction publique, articles L. 215-1 à L. 215-2 et décret n° 88-676 du 6 mai 1988**.
  2. **Type de demande :** *Congé standard (12 j/an)* ou *Animateur / Responsable syndical (18 j/an)*.
  3. **Identité du demandeur :** Civilité (optionnelle / neutre), Prénom, Nom, Adresse personnelle, Poste / Grade / Service.
  4. **Destinataire (Employeur / Administration) :** Nom de l'entreprise ou de la collectivité/établissement, Qualité du destinataire (ex. *Monsieur/Madame le Directeur*, *Monsieur/Madame le Maire*, *Autorité territoriale*), Adresse postale.
  5. **Mode de remise :** *Lettre recommandée avec accusé de réception (LRAR)* ou *Lettre remise en main propre contre décharge* (adapte la mention en haut du courrier et ajoute un bloc « Reçu en main propre le ... Signature et cachet » en bas si remise en main propre).
  6. **Détails du stage :**
     - Sélecteur des stages CGT courants (*Accueil syndical / Niveau 1*, *S'impliquer dans la CGT*, *Participer à la vie de la CGT*, *Formation Élus CSE / CSSCT*, *Santé, sécurité et conditions de travail*, *Autre stage — saisie libre*).
     - Date de début et date de fin du stage (avec calcul automatique du nombre de jours).
     - Organisme agréé pré-rempli et modifiable : **« La Formation Syndicale CGT (organisme agréé par arrêté ministériel) — stage organisé par l'Union Locale CGT Foix Haute-Ariège / UD CGT 09 »**.
     - Ville et date de rédaction (pré-remplies par défaut avec la date du jour).
- **Contrôle intelligent du délai J-30 :**
  - Calcule en temps réel la différence entre la date du jour et la date de début du stage.
  - Affiche un indicateur clair :
    - **Délai respecté (>= 30 jours) :** badge vert + date limite d'envoi recommandée (`date_debut - 30 jours`).
    - **Délai dépassé (< 30 jours) :** encart `.cgt-callout--warning` expliquant que l'employeur est légalement en droit de refuser pour demande hors délai, mais qu'un accord amiable reste possible et invitant à contacter l'UL (`07 60 49 64 69` ou `/contact/`).
- **Actions sur le courrier généré (`.cgt-printable-document`) :**
  - Aperçu fidèle au format lettre administrative française (expéditeur haut gauche, destinataire haut droite, lieu/date, mode d'envoi, objet, corps juridique précis, formule de politesse, signature).
  - Bouton **« Imprimer / Enregistrer en PDF »** (exploite `@media print` de `cgt-wp-theme` + fallback CSS intégré).
  - Bouton **« Copier le texte du courrier »** (avec feedback visuel *Copié !*).
  - Bouton **« Réinitialiser le formulaire »** (efface toutes les données de l'écran).

### C. Guides & Fiches Formation
Affiche en bas de page les ressources `cgt_ressource` rattachées au thème `formation-syndicale` (tracts, catalogue de stages, guide CFESES).

---

## 4. MODULE 2 : ESPACE THÉMATIQUE VSS, ASSISTANT D'ORIENTATION & ANNUAIRE ARIÈGE (09)

Exposé via le shortcode `[cgt_outil_vss]` (et injecté automatiquement sur la page configurée comme page VSS).

### A. Dispositif de sécurité & confidentialité
1. **Bouton « Quitter vite » permanent :** Injecté via `cgt_fha_before_tool_header` (ou flottant discret en bas à droite) utilisant `data-cgt-quick-exit="https://meteofrance.com"` + raccourci clavier `Double Échap`.
2. **Bandeau d'urgence immédiate (`.cgt-callout--danger`) :** Toujours accessible en un coup d'œil : **17** (Police/Gendarmerie), **114** (Urgence par SMS pour les personnes ne pouvant pas parler), **3919** (Violences Femmes Info — anonyme, gratuit, 24h/24), **119** (Enfance en danger).
3. **Encart confidentialité (`.cgt-callout--confidential`) :** Indique explicitement que l'outil d'orientation est 100 % anonyme et qu'aucune réponse n'est enregistrée.

### B. Assistant d'orientation interactif VSS (Arbre de décision en 3 temps)
1. **Étape 1 — Ma situation :**
   - *Je suis victime de violences sexistes ou sexuelles*
   - *Je suis témoin d'une situation de VSS*
   - *Je suis élu·e CSE / CST, mandaté·e ou militant·e CGT*
2. **Étape 2 — Contexte & Urgence :**
   - *Y a-t-il un danger immédiat pour vous ou une autre personne ?* → Si **Oui**, affichage immédiat et prioritaire des secours (17, 114 par SMS, 15/112, Maison des Femmes CHIVA) avant tout autre écran.
   - *Dans quel cadre les faits ont-ils lieu ?* → *Secteur privé* / *Fonction publique (FPE, FPT, FPH)* / *Hors travail ou sphère privée* / *Cadre militant ou syndical*.
   - *Lien avec l'auteur (si au travail) :* *Collègue*, *Supérieur hiérarchique / Employeur*, *Usager, client ou patient*.
3. **Étape 3 — Feuille de route personnalisée & Interlocuteurs locaux Ariège :**
   - **Réflexes immédiats adaptés au rôle et au statut :**
     - *Victime :* se mettre en sécurité, consigner les faits par écrit avec dates/heures/témoins hors matériel professionnel, sauvegarder SMS/e-mails/captures sur support personnel, consulter son médecin traitant ou la médecine du travail/prévention (certificat médical initial, constat, possibilité d'accident du travail / CITIS), ne pas rester seule.
     - *Spécificités Fonction publique :* saisie de la **cellule de signalement obligatoire** de l'administration/collectivité, demande de **protection fonctionnelle** (art. L. 134-1 et suivants du CGFP), représentants du personnel au CST / F3SCT.
     - *Témoin :* écouter sans juger ni minimiser, noter précisément ce que l'on a vu/entendu, proposer d'accompagner la victime, utiliser son droit d'alerte ou prévenir les représentants du personnel / l'Inspection du travail (rappel de la protection légale des témoins de harcèlement sexuel).
     - *Élu·e / Militant·e :* déclenchement de l'obligation de sécurité de l'employeur, rôle du référent harcèlement sexuel CSE / F3SCT, demande d'enquête paritaire, droit d'alerte atteinte aux droits des personnes (art. L. 2312-59), accompagnement vers la cellule syndicale / UL.
   - **Interlocuteurs locaux mis en avant dynamiquement :** remonte automatiquement en haut les 2 à 4 structures `cgt_annuaire` correspondant aux besoins détectés (`travail`, `soins`, `ecoute`, `judiciaire`, `enfant`, `collectif`) + bouton direct vers la permanence confidentielle de l'UL (`/contact/#permanence`).
   - **Bouton « Imprimer ma feuille de route »** (optionnel, format sobre).

### C. Annuaire complet des associations & structures locales en Ariège (09)
Affiché sur la page VSS (et utilisable seul via `[cgt_annuaire theme="vss"]`), avec **filtres dynamiques sans rechargement par commune** (*Toutes les communes*, *Foix*, *Tarascon-sur-Ariège*, *Pamiers*, *Saint-Girons*, *Lavelanet*, *Mirepoix*, *Laroque-d'Olmes*) et par mission.

**Jeu de données pré-rempli automatiquement à la première activation (seeding idempotent) :**
1. **Volonté de Femmes en Ariège (VFA - Les PEP 09)**
   - Missions : `Écoute`, `Accueil de jour`, `Soutien` | Tags VSS : `ecoute`
   - Description : Accueil de jour inconditionnel, écoute, groupes de parole, ateliers d'estime de soi et prévention.
   - Siège : `4 rue des Carmes, 09100 Pamiers`
   - Permanences : `Pamiers, Saint-Girons et Lavelanet` (villes : `Pamiers`, `Saint-Girons`, `Lavelanet`)
   - Téléphones : `05 61 67 51 72` / `06 52 75 36 36`
2. **CIDFF de l'Ariège (Centre d'Information sur les Droits des Femmes et des Familles)**
   - Missions : `Juridique`, `Écoute`, `Emploi`, `Accueil de jour` | Tags VSS : `ecoute`, `judiciaire`, `travail`
   - Description : Accompagnement juridique, psychologique, aide à l'emploi, accueil de jour et ateliers de soutien pour les femmes victimes de VSS.
   - Siège : `Espace Olivier Carol, 09000 Foix`
   - Permanences : `Foix, Pamiers (Maison des Associations, 7 bis rue Saint-Vincent), Lavelanet et Saint-Girons` (villes : `Foix`, `Pamiers`, `Lavelanet`, `Saint-Girons`)
   - Téléphone : `05 61 02 81 77`
3. **ASJOA – France Victimes 09 (Association de Soutien Judiciaire et d'Orientation de l'Ariège)**
   - Missions : `Judiciaire`, `Juridique`, `Soutien psychologique` | Tags VSS : `judiciaire`, `ecoute`
   - Description : Soutien psychologique, information sur les droits et accompagnement dans les démarches judiciaires pour toutes les victimes d'infractions pénales.
   - Siège : `Palais de Justice, 14 boulevard du Sud, 09000 Foix`
   - Permanences : `Foix, Pamiers (Maison France Services, 15 place Eugène Soula), Saint-Girons, Lavelanet, Tarascon-sur-Ariège, Mirepoix et Laroque-d'Olmes` (villes : `Foix`, `Pamiers`, `Saint-Girons`, `Lavelanet`, `Tarascon-sur-Ariège`, `Mirepoix`, `Laroque-d'Olmes`)
   - Téléphones : `05 61 02 81 81` / `07 52 05 79 07`
4. **Maison des Femmes de l'Ariège (CHIVA)**
   - Missions : `Soins`, `Écoute`, `Hospitalier` | Tags VSS : `soins`, `urgence`
   - Description : Dispositif hospitalier pluridisciplinaire dédié au soin, à l'écoute et à l'accompagnement des femmes victimes de violences.
   - Permanences / Lieu : `CHIVA (Saint-Jean-de-Verges / Foix-Pamiers)` (villes : `Foix`, `Pamiers`, `Départemental / National`)
   - Téléphone : `05 61 60 90 15`
5. **Notre Puissant Son**
   - Missions : `Enfance`, `Prévention`, `Signalement` | Tags VSS : `enfant`
   - Description : Association ariégeoise dédiée à la prévention, au repérage et au signalement des violences sexuelles sur enfants et de l'inceste.
   - Villes : `Départemental / National`
6. **Collectif Stop Violences Sexuelles 09 & Planning Familial**
   - Missions : `Collectif`, `Sensibilisation`, `Entraide` | Tags VSS : `collectif`, `ecoute`
   - Description : Mobilisations citoyennes, actions de sensibilisation et groupes d'entraide sur le département de l'Ariège.
   - Villes : `Départemental / National`, `Foix`
7. **Union Locale CGT Foix Haute-Ariège (Défense & Accompagnement au travail)**
   - Missions : `Syndicat`, `Travail`, `Confidentialité` | Tags VSS : `travail`
   - Description : Écoute confidentielle, défense des droits au travail, accompagnement dans les démarches face à l'employeur et lien avec les élus et conseillers du salarié.
   - Siège : `Espace Sabart, 10 Avenue de l'Ayroule, 09400 Tarascon-sur-Ariège`
   - Permanences : `Tarascon-sur-Ariège et Foix` (villes : `Tarascon-sur-Ariège`, `Foix`)
   - Téléphone : `07 60 49 64 69` | E-mail : `union-locale@cgt-fha.fr`
8. **Inspection du travail de l'Ariège (DDETSPP 09)**
   - Missions : `Institution`, `Droit du travail` | Tags VSS : `travail`
   - Description : Contrôle de l'application du Code du travail et de l'obligation de sécurité de l'employeur dans le secteur privé en Ariège.
   - Siège : `9 rue du Lieutenant Paul Delpech, 09000 Foix` (villes : `Foix`, `Départemental / National`)
   - Téléphone : `0806 000 126` (Allô Service Public — Renseignements droit du travail)

### D. Volet Définitions, Guides & Tracts PDF VSS
- Bloc accordéon pédagogique (HTML natif `<details>/<summary>` accessible, zéro dépendance) rappelant les définitions légales clés : *Agissement sexiste*, *Harcèlement sexuel*, *Outrage sexiste*, *Agression sexuelle*, *Obligation de sécurité de l'employeur*.
- Liste des guides et tracts PDF `cgt_ressource` du thème `vss` (ex. violentomètre au travail, guide CGT VSS — facilement ajoutables/remplaçables dans l'admin WordPress).

---

## 5. HUB OUTILS, SHORTCODES & INTÉGRATION `cgt-wp-theme`

1. **Shortcodes disponibles :**
   - `[cgt_outils_hub]` : Affiche la page portail complète (les outils interactifs en vedette : *Formation CGT & Générateur CFESES*, *Espace VSS & Orientation*, puis les guides/fiches récents filtrables par thème).
   - `[cgt_outil_cfeses]` : Module complet Formation syndicale & Générateur de congé.
   - `[cgt_outil_vss]` : Module complet VSS (Urgences, Assistant d'orientation, Annuaire Ariège, Définitions & Guides).
   - `[cgt_annuaire theme="vss" filtre_villes="1"]` : Annuaire local filtrable réutilisable sur n'importe quelle page (fonctionne aussi pour `theme="conseillers-salarie-09"`).
   - `[cgt_ressources theme="" type="" limit="12"]` : Grille de guides, fiches et tracts PDF.
2. **Styles complémentaires de l'annuaire (`.cgt-directory-grid`, `.cgt-directory-card`, `.cgt-location-tags`) :**
   - Inclus dans `assets/css/cgt-outils.css` en utilisant strictement les variables de `cgt-wp-theme` (boutons d'appel `tel:` haute visibilité `min-height: 44px`, tags de communes lisibles, filtres pilules accessibles).
3. **Assistant d'installation des pages en 1 clic (Admin > Outils CGT > Réglages) :**
   - Propose un bouton non destructif **« Créer / Vérifier les pages Outils par défaut »** qui crée (uniquement si elles n'existent pas déjà) :
     - `/outils/` (modèle `page-templates/template-outil.php`, shortcode `[cgt_outils_hub]`)
     - `/outils/formation-cgt/` (parent : `/outils/`, modèle `page-templates/template-outil.php`, shortcode `[cgt_outil_cfeses]`)
     - `/outils/vss/` (parent : `/outils/`, modèle `page-templates/template-outil.php`, shortcode `[cgt_outil_vss]`)
   - Enregistre leurs IDs dans `cgt_outils_settings` et permet d'injecter automatiquement le bouton « Quitter vite » sur la page VSS via `cgt_fha_before_tool_header`.

---

## 6. API REST MOBILE (`/wp-json/ul-cgt/v1/`) POUR `cgt-mobile-app`

Cette extension comble les endpoints prévus dans le contrat de `cgt-mobile-app` (en cohabitant proprement sur le namespace `/wp-json/ul-cgt/v1/` déjà utilisé par `cgt-wp-forms`, sans aucune collision de route) :

1. **`GET /wp-json/ul-cgt/v1/sync-manifest`** (Public, en-têtes cache propres)
   - Retourne les horodatages UNIX de dernière modification (compatible avec le contrat existant `cgt-mobile-app`) :
     ```json
     {
       "schema_version": 1,
       "last_livret_update": 1776350000,
       "last_ul_info_update": 1776350000,
       "last_agenda_update": 1776350000,
       "last_annuaire_update": 1776350000,
       "last_outils_update": 1776350000
     }
     ```
2. **`GET /wp-json/ul-cgt/v1/livret-data`** (Public)
   - Retourne en un seul payload optimisé pour le stockage hors-ligne Room KMP :
     - `sheets` : toutes les fiches `cgt_ressource` publiées avec `audience = "public"` (`id`, `title`, `theme`, `type`, `summary`, `content_html`, `pdf_url`, `pdf_size`, `order`, `updated_at`).
     - `directory` : toutes les structures `cgt_annuaire` publiées (groupables par thème : `vss`, `conseillers-salarie-09`, `defense-syndicale`, `institutions-travail`, avec villes, téléphones, adresses, GPS, tags VSS).
     - `conseillers_salarie` : sous-ensemble filtré des fiches `cgt_annuaire` du thème `conseillers-salarie-09` pour compatibilité directe.
     - `ul_info` : coordonnées officielles de l'UL (lues dynamiquement depuis `cgt_fha_options` de `cgt-wp-theme` si disponibles, avec valeurs de repli Espace Sabart / `07 60 49 64 69` / `union-locale@cgt-fha.fr`).
3. **`GET /wp-json/ul-cgt/v1/outils-data`** (Public)
   - Expose les schémas JSON structurés des outils interactifs (`decision_trees` dont `vss`, `letter_generators` dont `cfeses`) afin que l'application mobile Compose Multiplatform exécute **exactement la même logique métier hors-ligne**.
4. **`POST /wp-json/ul-cgt/v1/verify-militant`** (Protégé par Rate Limiting IP hashée SHA-256 : max 10 essais / 15 min)
   - Body JSON : `{"code": "..."}`.
   - Compare le code saisi via `password_verify()` contre le hash (`password_hash()`) configuré dans **Outils CGT > Réglages > Espace Militant**.
   - Si valide : retourne `{"valid": true, "militant_sheets": [...]}` contenant les fiches et modèles `cgt_ressource` marqués `audience = "militant"`.
   - Si invalide : HTTP `401` `{"valid": false, "message": "Code militant incorrect."}`.

---

## 7. BACK-OFFICE WORDPRESS & MISE À JOUR GITHUB EN UN CLIC

### A. Menu d'administration « Outils CGT » (`dashicons-hammer`)
1. **Tableau de bord / Outils** : État des pages créées, rappel des shortcodes, lien rapide vers les fiches et l'annuaire.
2. **Fiches & Tracts (`cgt_ressource`)** : Gestion des guides, fiches droits et PDF (colonnes admin : Thème, Type, Audience, PDF).
3. **Annuaire Ariège (`cgt_annuaire`)** : Gestion des associations VSS, Conseillers du Salarié 09 et institutions (colonnes admin : Thème, Communes, Téléphone, Priorité).
4. **Réglages (`cgt_outils_settings`)** :
   - **Pages & Intégration :** sélection des pages Hub / CFESES / VSS + bouton *« Créer les pages par défaut »* + bouton *« Ré-importer les structures Ariège manquantes (sans écraser l'existant) »*.
   - **Paramètres CFESES :** nom par défaut de l'organisme agréé, lien contact urgence délai dépassé.
   - **Paramètres VSS :** URL de redirection du bouton « Quitter vite » (défaut `https://meteofrance.com`), lien permanence UL (défaut `/contact/#permanence`).
   - **Espace Militant (Appli Mobile) :** saisie d'un nouveau Code Militant (jamais réaffiché en clair, stocké uniquement hashé via `password_hash()`).
   - **Mises à jour GitHub :** affichage de la version locale, dernière version détectée sur GitHub, champ optionnel *GitHub Personal Access Token* (uniquement si dépôt privé), bouton **« Vérifier les mises à jour maintenant »**.

### B. Mise à jour native WordPress depuis GitHub (`includes/class-cgt-outils-github-updater.php`)
- Utilise les hooks `pre_set_site_transient_update_plugins`, `plugins_api` (popup *Afficher les détails*) et `upgrader_source_selection`.
- **Dépôt cible :** `Union-Locale-CGT-Foix-Haute-Ariege/cgt-wp-outils` (branche `main`).
- **Lecture de version :** interroge `https://raw.githubusercontent.com/Union-Locale-CGT-Foix-Haute-Ariege/cgt-wp-outils/main/cgt-wp-outils.php` via `wp_remote_get()` (timeout 10 s, cache Transient `cgt_outils_github_update_check` de 6 heures) et compare l'en-tête `Version:` avec `CGT_OUTILS_VERSION` via `version_compare()`.
- **Téléchargement :** `https://github.com/Union-Locale-CGT-Foix-Haute-Ariege/cgt-wp-outils/archive/refs/heads/main.zip`.
- **Renommage du dossier extrait (`upgrader_source_selection`) :** détecte le dossier extrait `cgt-wp-outils-main/` et le renomme proprement vers le dossier actif de l'extension (`dirname( plugin_basename( CGT_OUTILS_FILE ) )`, ex. `cgt-wp-outils`) pour éviter toute duplication d'extension dans WordPress.
- **Support dépôt privé optionnel :** si un token GitHub est renseigné dans les réglages, injecte l'en-tête `Authorization: Bearer <TOKEN>` sur les requêtes vers `github.com` et `raw.githubusercontent.com`.
- **Règle de livraison :** Pour chaque mise à jour, incrémenter `Version:` dans l'en-tête et la constante `CGT_OUTILS_VERSION` dans `cgt-wp-outils.php`, puis pousser sur `main`.

---

## 8. ARBORESCENCE DES FICHIERS À GÉNÉRER

```text
/
├── AGENTS.md                                      # Ce cahier des charges
├── README.md                                      # Présentation, shortcodes, API mobile & déploiement GitHub
├── .gitignore
├── cgt-wp-outils.php                              # Fichier principal + constantes + activation/seeding
├── uninstall.php                                  # Nettoyage optionnel contrôlé (préserve par défaut)
├── includes/
│   ├── class-cgt-outils-plugin.php                # Orchestrateur singleton & hooks cgt-wp-theme
│   ├── class-cgt-outils-post-types.php            # CPT cgt_ressource & cgt_annuaire + taxonomies + metaboxes
│   ├── class-cgt-outils-seeder.php                # Seeding idempotent (structures Ariège VSS, thèmes, fiches exemples)
│   ├── class-cgt-outils-shortcodes.php            # [cgt_outils_hub], [cgt_outil_cfeses], [cgt_outil_vss], [cgt_annuaire], [cgt_ressources]
│   ├── class-cgt-outils-calendar-bridge.php       # Pont optionnel sans erreur vers cgt-wp-calendar (stages formation)
│   ├── class-cgt-outils-rest-api.php              # API REST /wp-json/ul-cgt/v1/ (sync-manifest, livret-data, outils-data, verify-militant)
│   ├── class-cgt-outils-admin.php                 # Menu Admin « Outils CGT », onglets Réglages, créateur de pages
│   ├── class-cgt-outils-github-updater.php        # Mise à jour WordPress en un clic depuis GitHub
│   └── data/
│       ├── generator-cfeses.json                  # Modèle structuré CFESES (Privé / FPE / FPT / FPH)
│       └── tree-vss.json                          # Arbre d'orientation VSS (Victime / Témoin / Élu·e + FP) + définitions
├── templates/
│   ├── hub-outils.php                             # Rendu du portail /outils/
│   ├── outil-cfeses.php                           # Rendu Formation syndicale + générateur de courrier
│   ├── outil-vss.php                              # Rendu Espace VSS + assistant + annuaire + guides
│   ├── partial-annuaire.php                       # Grille annuaire local filtrable par commune
│   └── partial-ressources.php                     # Grille fiches & tracts PDF
├── assets/
│   ├── css/cgt-outils.css                         # Styles complémentaires (.cgt-directory-*, générateur, assistant, @media print fallback)
│   └── js/
│       ├── cgt-outils-cfeses.js                   # Moteur JS Vanilla du générateur CFESES + contrôle J-30 + copie/print
│       ├── cgt-outils-vss.js                      # Moteur JS Vanilla de l'arbre VSS + filtres communes + Quick Exit
│       └── cgt-outils-admin.js                    # Sélecteur PDF médiathèque WP (admin uniquement)
└── docs/
    ├── ARCHITECTURE.md                            # Extension vers de nouveaux outils/arbres/générateurs
    └── API_REST_MOBILE.md                         # Contrat JSON complet pour cgt-mobile-app