# Digests

Cette version est simplement une version **déboguée** par BrassageAmateur de l’extension Digests **officielle** développée par **phpbbservices** — ce n’est **en aucun cas un redéveloppement** de l’extension.

Base : phpBBServices Digests 3.3.17.  
Version **3.4.0** pour phpBB 3.3.x (cible **3.3.17**), PHP 8.x — maintenance BrassageAmateur.com — Jean-Luc [jean-luc@brassageamateur.com](mailto:jean-luc@brassageamateur.com)

Extension phpBB qui envoie par courriel des résumés quotidiens, hebdomadaires ou mensuels des messages aux abonnés.

## Identité extension

| Élément | Valeur actuelle | Évolution prévue |
|--------|-----------------|------------------|
| Chemin | `ext/phpbbservices/digests` | `ext/brassageamateur/digests` (avec BrewRecipes) |
| Nom Composer | `phpbbservices/digests` | `brassageamateur/digests` |
| Namespace PHP | `phpbbservices\digests` | à renommer lors du déplacement |

Pour l’instant : **remplacement direct** dans `ext/phpbbservices/digests` (même identifiant ACP `phpbbservices/digests`).

## Philosophie 3.4.0

- **Pas de chaîne de migrations legacy** (MOD 3.0, releases 3.0.x–3.3.x supprimées).
- **Une seule migration** : `release_3_4_0` — installation idempotente.
- Compatible **base vide** ou **extension 3.3.x déjà en place** (colonnes `user_digest_*`, `phpbb_digests_subscribed_forums`, configs `phpbbservices_digests_*` — données existantes conservées).
- **Hors périmètre 3.4.0** : import automatique depuis l’ancien MOD phpBB 3.0 (`digests_subscriptions`, `digests_subscribed_forums` sans préfixe). Les abonnés devront se réinscrire via l’UCP ; les tables MOD peuvent rester en base ou être supprimées manuellement plus tard.

## Prérequis

- phpBB **3.3.0** à **3.3.x** (testé visé : **3.3.17**)
- PHP **7.4** à **8.x** (`ext-dom`, `ext-libxml`)

## Schéma créé ou complété à l’activation

### Colonnes `phpbb_users` (22)

Préférences d’abonnement par utilisateur — **les valeurs existantes sont conservées** si les colonnes sont déjà là.

`user_digest_type`, `user_digest_format`, `user_digest_send_hour_gmt`, `user_digest_popular`, etc. (voir `migrations/release_3_4_0.php`).

### Tables

| Table | Rôle |
|-------|------|
| `phpbb_digests_subscribed_forums` | Forums inclus par utilisateur |
| `phpbb_digests_report` | Statistiques d’envoi (optionnel) |
| `phpbb_digests_report_details` | Détail par utilisateur / envoi |

### Config

Clés `phpbbservices_digests_*` — **seules les clés manquantes** reçoivent une valeur par défaut ; les réglages ACP existants ne sont pas écrasés.

Marqueur de version : `phpbbservices_digests_version = 3.4.0`.

## Données existantes — bloquant ou pas ?

| Donnée | Bloquant pour activer ? | Notes |
|--------|-------------------------|-------|
| Colonnes `user_digest_*` déjà en place | **Non** | Complétion des colonnes manquantes seulement |
| Lignes `phpbb_digests_subscribed_forums` | **Non** | Conservées ; orphelins (user supprimé) purgés à l’install |
| Configs `phpbbservices_digests_*` | **Non** | Valeurs existantes gardées |
| Abonnés (`user_digest_type` ≠ `NONE`) | **Non** | Conservés (extension 3.3.x déjà utilisée) |
| Tables MOD legacy (`digests_subscriptions`, `digests_subscribed_forums` sans préfixe) | **Non** | **Non importées** en 3.4.0 — informatif seulement (audit J/K) |
| Entrées `phpbb_migrations` legacy | **Oui, souvent** | Classes supprimées → nettoyer (voir SQL ci-dessous) |
| Extension `phpbb_ext` état incohérent | **Parfois** | Désactiver / supprimer la ligne puis réactiver |
| Anciennes configs `digests_*` (sans préfixe vendor) | **Non** | Obsolètes ; suppression optionnelle |

### Profils d’installation reconnus

| Profil | Signaux | Comportement 3.4.0 |
|--------|---------|-------------------|
| **Neuve** | pas de colonnes / tables Digests | schéma + config par défaut |
| **Extension 3.3.x** | abonnés dans `phpbb_users`, forums dans `phpbb_digests_subscribed_forums` | idempotent, données conservées |
| **MOD 3.0 résiduel** | tables sans préfixe avec lignes, tous les users en `NONE` | schéma + config ; **pas d’import MOD** — réabonnement manuel |

Exporte ton schéma + un échantillon des tables ci-dessus : on pourra valider avant prod.

## Installation

1. Copier ce dépôt dans `ext/phpbbservices/digests`
2. Si ancienne tentative Digests : exécuter `docs/sql/cleanup_legacy_digests.sql` (après backup)
3. ACP → Maintenance → Purger le cache
4. ACP → Extensions → **Digests** → Activer

## Origine

Mark D. Hamill (phpBBServices) — base **3.3.17** (2022-09-06).  
Licence : GPL-2.0-only.

## Cron système

Recommandé : [FAQ phpBB — cron système](https://www.phpbb.com/customise/db/extension/digests_extension/faq/2716)

## Traductions

`language/fr/` inclus. Packs communautaires : voir liens dans l’historique phpBBServices / README upstream.

## Soumission phpBB.com / EPV

- Identifiant Composer / chemin EPV : `phpbbservices/digests` — lancer EPV avec `--dir` sur le **parent** qui contient `phpbbservices/digests/` (pas sur le dossier `digests` seul).
- Fin de ligne : **UNIX LF** (`.gitattributes` force `eol=lf` pour les sources textuelles).
- **Ne pas** inclure `docs/sql/` dans le zip phpBB.com (dumps d’audit / schéma dev). Ces fichiers sont `export-ignore` ; un `git archive` les omet déjà. Zip manuel : exclure tout `docs/sql/`.
