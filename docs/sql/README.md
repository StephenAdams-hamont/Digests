# SQL d’audit / maintenance (hors package phpBB.com)

Ces fichiers restent dans le dépôt Git pour le diagnostic et la maintenance locale.
Ils sont exclus des archives (`export-ignore` dans `.gitattributes`) et **ne doivent pas** être inclus dans le zip soumis sur phpBB.com / EPV.

| Fichier | Usage |
|---------|--------|
| `audit_digests_before_v340.sql` | Audit pré-migration 3.4.0 |
| `cleanup_legacy_digests.sql` | Nettoyage migrations / état legacy (après backup) |
| `phpbb334dev-digeststables.sql` | Dump de schéma de référence (dev) |
| `digests-audit.txt` | Export d’audit texte |

Pour une install depuis le clone Git, `cleanup_legacy_digests.sql` peut être exécuté manuellement si besoin (voir README racine).
