# Contrat API REST Mobile (`/wp-json/ul-cgt/v1/`) — `cgt-wp-outils` & `cgt-mobile-app`

**Serveur de production :** `https://cgt-fha.fr`  
**Préfixe principal :** `https://cgt-fha.fr/wp-json/ul-cgt/v1`  
**Préfixe de repli (sans permaliens) :** `https://cgt-fha.fr/?rest_route=/ul-cgt/v1`  
**Version du schéma (`schema_version`) :** `1`  
**Application cible :** `cgt-mobile-app` (Kotlin Multiplatform / Compose Multiplatform / Ktor Client / `kotlinx.serialization`)

---

## 1. Cohabitation sur le namespace `/wp-json/ul-cgt/v1/`

Les extensions `cgt-wp-forms`, `cgt-wp-outils` et `cgt-wp-militant` partagent le namespace `ul-cgt/v1` sans aucune collision de route :

| Extension | Méthode | Route | Auth / Sécurité |
| --- | --- | --- | --- |
| `cgt-wp-forms` | `GET` | `/forms/challenge` | Public |
| `cgt-wp-forms` | `POST` | `/forms/contact`, `/forms/adhesion`, `/forms/permanence`, `/submit-form` | `X-CGT-App-Key` (mobile) ou Nonce + PoW (web) |
| **`cgt-wp-outils`** | **`GET`** | **`/sync-manifest`** | Public (`Cache-Control: public, max-age=60`) |
| **`cgt-wp-outils`** | **`GET`** | **`/livret-data`** | Public (`Cache-Control: public, max-age=120`) — audience `public` uniquement |
| **`cgt-wp-outils`** | **`GET`** | **`/outils-data`** | Public (`Cache-Control: public, max-age=300`) |
| `cgt-wp-militant` | `POST` | `/verify-militant` | Portée par `cgt-wp-militant` (`no-store`, rate-limiting IP). `cgt-wp-outils` enrichit la réponse validée via le filtre `cgt_militant_verified_payload`. |

---

## 2. Flux de synchronisation Offline-First recommandé (`cgt-mobile-app`)

1. Au lancement ou au retour au premier plan, l'application appelle `GET /wp-json/ul-cgt/v1/sync-manifest`.
2. Elle compare chaque horodatage UNIX reçu avec la dernière valeur mémorisée dans `LocalCacheStore` / Room KMP :
   - Si `last_livret_update` ou `last_annuaire_update` ou `last_ul_info_update` a progressé → appeler `GET /wp-json/ul-cgt/v1/livret-data` et mettre à jour le cache local.
   - Si `last_outils_update` a progressé → appeler `GET /wp-json/ul-cgt/v1/outils-data` et mettre à jour les définitions JSON hors-ligne (arbre VSS & générateur CFESES).
   - Si `last_agenda_update` a progressé → déclencher la synchro différentielle `cgt-wp-calendar` (`/wp-json/cgt-calendar/v1/events/sync`).
3. En l'absence de réseau, l'application continue d'utiliser le dernier cache local ou `OfflineLivretData` sans jamais bloquer l'interface.
4. **Rappel RGPD Article 9 :** La carte syndiquée virtuelle, les 13 timbres, les saisies CFESES et les sélections de l'assistant VSS restent **100 % locales sur l'appareil** et ne sont jamais envoyées au serveur WordPress.

---

## 3. Spécification détaillée des 3 endpoints directs & enrichissement `cgt-wp-militant`

### A. `GET /wp-json/ul-cgt/v1/sync-manifest`

**Authentification :** Aucune (public).  
**En-tête de réponse :** `Cache-Control: public, max-age=60, stale-while-revalidate=300`.

#### Réponse `200 OK`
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

#### Alignement Kotlin (`CgtModels.kt`)
Compatible directement avec `SyncManifestResponse` (`ignoreUnknownKeys = true`) :
```kotlin
@Serializable
data class SyncManifestResponse(
    @SerialName("schema_version") val schemaVersion: Int = 1,
    @SerialName("last_livret_update") val lastLivretUpdate: Long = 0L,
    @SerialName("last_ul_info_update") val lastUlInfoUpdate: Long = 0L,
    @SerialName("last_agenda_update") val lastAgendaUpdate: Long = 0L,
    @SerialName("last_annuaire_update") val lastAnnuaireUpdate: Long = 0L,
    @SerialName("last_outils_update") val lastOutilsUpdate: Long = 0L
)
```

---

### B. `GET /wp-json/ul-cgt/v1/livret-data`

**Authentification :** Aucune (public). Retourne uniquement les ressources `cgt_ressource` publiées avec `audience = "public"`, l'annuaire local complet `cgt_annuaire`, le sous-ensemble `conseillers_salarie`, la checklist d'urgence employeur et les coordonnées dynamiques de l'UL.

#### Réponse `200 OK`
```json
{
  "schema_version": 1,
  "updated_at": 1776350000,
  "ul_info": {
    "name": "Union Locale CGT Foix Haute-Ariège",
    "address": "Espace Sabart, 10 Avenue de l'Ayroule, 09400 Tarascon-sur-Ariège",
    "gps_query": "Espace Sabart, 10 Avenue de l'Ayroule, 09400 Tarascon-sur-Ariège",
    "phone": "0760496469",
    "phone_display": "07 60 49 64 69",
    "emergency_phone": "0760496469",
    "emergency_phone_display": "07 60 49 64 69",
    "email": "union-locale@cgt-fha.fr",
    "permanence_email": "permanence@cgt-fha.fr",
    "opening_hours": [
      "Permanences d'accueil et juridiques : Mardi et Jeudi de 9h30 à 12h30, et sur rendez-vous."
    ],
    "legal_permanences": "Permanences d'accueil et juridiques : Mardi et Jeudi de 9h30 à 12h30, et sur rendez-vous.",
    "facebook_url": "https://www.facebook.com/profile.php?id=61552410568856",
    "contact_url": "https://cgt-fha.fr/contact/",
    "permanence_url": "https://cgt-fha.fr/contact/#permanence",
    "website": "https://cgt-fha.fr/"
  },
  "emergency_checklist": [
    {
      "step": 1,
      "title": "Ne signez rien sous la pression",
      "detail": "Vous avez toujours le droit de prendre le temps de réfléchir..."
    }
  ],
  "sheets": [
    {
      "id": 101,
      "title": "Guide pratique : Exercer son droit au congé de formation syndicale (CFESES)",
      "theme": "formation-syndicale",
      "category": "Formation syndicale (CFESES)",
      "type": "guide",
      "type_label": "Guide complet",
      "summary": "12 jours par an (18 jours pour les animateurs), maintien intégral du salaire...",
      "content": "Tout salarié du secteur privé et tout agent de la fonction publique...",
      "content_html": "<p>Tout salarié du secteur privé...</p>",
      "pdf_url": "https://cgt-fha.fr/wp-content/uploads/guide-cfeses.pdf",
      "pdf_size": "PDF • 420 Ko",
      "order": 1,
      "updated_at": 1776350000
    }
  ],
  "directory": [
    {
      "id": 201,
      "title": "CIDFF de l'Ariège (Centre d'Information sur les Droits des Femmes et des Familles)",
      "themes": ["vss"],
      "theme_labels": ["Violences sexistes et sexuelles (VSS)"],
      "cities": ["Foix", "Pamiers", "Lavelanet", "Saint-Girons"],
      "badges": ["Juridique", "Écoute", "Emploi", "Accueil de jour"],
      "description": "Accompagnement juridique, psychologique, aide à l'emploi...",
      "phone": "05 61 02 81 77",
      "phone_tel": "0561028177",
      "phone_secondary": "",
      "phone_secondary_tel": "",
      "email": "",
      "website": "",
      "address": "Espace Olivier Carol, 09000 Foix",
      "gps_query": "Espace Olivier Carol, 09000 Foix",
      "permanences": "Foix, Pamiers (Maison des Associations, 7 bis rue Saint-Vincent), Lavelanet et Saint-Girons",
      "vss_tags": ["ecoute", "judiciaire", "travail"],
      "priority": 20,
      "updated_at": 1776350000
    }
  ],
  "conseillers_salarie": [
    {
      "id": "cs_207",
      "post_id": 207,
      "name": "Union Locale CGT Foix Haute-Ariège (Défense & Accompagnement au travail)",
      "role": "Écoute confidentielle, défense des droits au travail...",
      "sector_or_city": "Tarascon-sur-Ariège / Foix",
      "phone": "07 60 49 64 69",
      "phone_tel": "0760496469",
      "address": "Espace Sabart, 10 Avenue de l'Ayroule, 09400 Tarascon-sur-Ariège",
      "gps_query": "Espace Sabart, 10 Avenue de l'Ayroule, 09400 Tarascon-sur-Ariège"
    }
  ]
}
```

> **Compatibilité double garantie :** Chaque élément de `sheets` expose à la fois `theme`, `type`, `content_html`, `pdf_url`, `pdf_size` (contrat complet) **et** `category`, `content` (texte propre directement consommable par le `SheetDto` Compose existant de `cgt-mobile-app`). De même, `conseillers_salarie` expose `id` en `String` (`"cs_<id>"`), `name`, `role`, `sector_or_city`, `phone` pour `ConseillerDto`.

---

### C. `GET /wp-json/ul-cgt/v1/outils-data`

**Authentification :** Aucune (public).  
Expose exactement les mêmes définitions JSON (`decision_trees.vss` et `letter_generators.cfeses`) que le site Web, afin que l'application Compose Multiplatform exécute une logique métier rigoureusement identique hors-ligne.

#### Réponse `200 OK` (structure synthétique)
```json
{
  "schema_version": 1,
  "updated_at": 1776350000,
  "decision_trees": {
    "vss": {
      "id": "vss",
      "version": 1,
      "client_only": true,
      "anonymous": true,
      "quick_exit_url": "https://meteofrance.com",
      "permanence_url": "https://cgt-fha.fr/contact/#permanence",
      "emergency_numbers": [ "..." ],
      "steps": [ "..." ],
      "immediate_danger_screen": { "..." },
      "roadmaps": {
        "roles": { "victime": {}, "temoin": {}, "elu": {} },
        "cadres": { "prive": {}, "fonction_publique": {}, "hors_travail": {}, "militant": {} },
        "auteurs": { "collegue": {}, "hierarchie": {}, "usager": {} }
      },
      "definitions": [ "..." ]
    }
  },
  "letter_generators": {
    "cfeses": {
      "id": "cfeses",
      "version": 1,
      "deadline_days": 30,
      "client_only": true,
      "statuses": {
        "prive": { "law_reference": "Code du travail, articles L. 2145-5 à L. 2145-13 et R. 2145-1 à R. 2145-6" },
        "fpe": { "law_reference": "Code général de la fonction publique, articles L. 215-1 à L. 215-2 et décret n° 84-474 du 15 juin 1984" },
        "fpt": { "law_reference": "Code général de la fonction publique, articles L. 215-1 à L. 215-2 et décret n° 85-552 du 22 mai 1985" },
        "fph": { "law_reference": "Code général de la fonction publique, articles L. 215-1 à L. 215-2 et décret n° 88-676 du 6 mai 1988" }
      },
      "request_types": [ "..." ],
      "delivery_modes": [ "..." ],
      "stage_presets": [ "..." ],
      "default_organism": "La Formation Syndicale CGT (organisme agréé par arrêté ministériel) — stage organisé par l'Union Locale CGT Foix Haute-Ariège / UD CGT 09"
    }
  },
  "public_settings": {
    "vss_quick_exit_url": "https://meteofrance.com",
    "vss_permanence_url": "https://cgt-fha.fr/contact/#permanence",
    "cfeses_organism": "La Formation Syndicale CGT (organisme agréé par arrêté ministériel) — stage organisé par l'Union Locale CGT Foix Haute-Ariège / UD CGT 09",
    "cfeses_urgent_phone": "07 60 49 64 69",
    "cfeses_urgent_url": "https://cgt-fha.fr/contact/#permanence"
  }
}
```

---

### D. `POST /wp-json/ul-cgt/v1/verify-militant` *(portée par `cgt-wp-militant` + enrichissement passif `cgt-wp-outils`)*

> **Migration v1.1.0 :** Cette route n'est **plus** enregistrée par `cgt-wp-outils`. Elle appartient exclusivement à **`cgt-wp-militant`** (qui assure le chiffrement, la rotation, le rate-limiting IP et l'en-tête `Cache-Control: no-store`).

Lorsque `cgt-wp-militant` valide le code (`$payload['valid'] === true`), elle applique le filtre WordPress `cgt_militant_verified_payload`. `cgt-wp-outils` s'y branche passivement (`CGT_Outils_Rest_Api::inject_militant_sheets`) pour injecter :
- `militant_sheets` : fiches `cgt_ressource` publiées d'audience `militant` au format DTO exact (13 clés inchangées pour `cgt-mobile-app`) ;
- `trainings` : prochains stages de formation syndicale issus de `cgt-wp-calendar` (si non déjà fournis dans `$payload`) ;
- `fcm_topic` : topic Push FCM militant (si non déjà fourni dans `$payload`, défaut `syndique`).

Si `$payload['valid'] !== true`, `cgt-wp-outils` retourne `$payload` intact sans rien exposer.

#### Requête
```json
{
  "code": "CGT-7K4M-9P2X"
}
```

#### Réponse `200 OK` (code valide, payload combiné `cgt-wp-militant` + `cgt-wp-outils`)
```json
{
  "valid": true,
  "grace_period": false,
  "grace_until": null,
  "fcm_topic": "syndique",
  "militant_sheets": [
    {
      "id": 110,
      "title": "Modèle — Bon de délégation CSE / Délégué·e Syndical·e",
      "theme": "vie-syndicale-elus",
      "category": "Vie syndicale & Élu·e·s",
      "type": "modele",
      "type_label": "Modèle de courrier",
      "summary": "Information préalable d'utilisation d'heures de délégation...",
      "content": "Objet : Information d'utilisation d'heures de délégation...",
      "content_html": "<p>Objet : Information d'utilisation d'heures de délégation...</p>",
      "pdf_url": null,
      "pdf_size": "",
      "order": 10,
      "updated_at": 1776350000
    }
  ],
  "trainings": [
    {
      "id": 45,
      "title": "Formation Accueil syndical Niveau 1",
      "date_label": "Du 14 au 16 octobre 2026",
      "deadline_cfeses": "À demander au plus tard le 14/09/2026",
      "location": "Espace Sabart — Tarascon-sur-Ariège",
      "description": "Découvrir la CGT et ses droits...",
      "start_date": "2026-10-14",
      "end_date": "2026-10-16",
      "url": "https://cgt-fha.fr/evenement/formation-accueil-syndical/"
    }
  ]
}
```

#### Réponses d'erreur (`401` / `429`)
Émises directement par `cgt-wp-militant` (voir `cgt-wp-militant/docs/SPEC.md` §5.1).

---

## 4. Ajout recommandé dans `ApiConfig.kt` (`cgt-mobile-app`)

```kotlin
// Extension cgt-wp-outils (namespace partagé ul-cgt/v1)
const val OUTILS_SYNC_MANIFEST = "$FORMS_V1_BASE_URL/sync-manifest"
const val OUTILS_LIVRET_DATA = "$FORMS_V1_BASE_URL/livret-data"
const val OUTILS_SCHEMAS_DATA = "$FORMS_V1_BASE_URL/outils-data"

// Extension cgt-wp-militant (enrichie passivement par cgt-wp-outils via cgt_militant_verified_payload)
const val OUTILS_VERIFY_MILITANT = "$FORMS_V1_BASE_URL/verify-militant"
```
