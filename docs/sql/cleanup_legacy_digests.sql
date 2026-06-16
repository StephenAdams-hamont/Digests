-- Digests 3.4.0 (fork BrassageAmateur) — nettoyage avant activation
-- À exécuter sur DEV uniquement, après sauvegarde SQL, si une ancienne tentative
-- phpBBServices Digests ou des migrations legacy ont laissé un état incohérent.
--
-- Remplacer phpbb_ par le préfixe réel du forum si différent.

-- 1) Entrées migrator legacy (fichiers supprimés en 3.4.0)
DELETE FROM phpbb_migrations
WHERE migration_name LIKE '%phpbbservices%digests%migrations%';

-- 2) Extension partiellement enregistrée (réactivation propre)
-- DELETE FROM phpbb_ext WHERE ext_name = 'phpbbservices/digests';

-- 3) Anciennes configs MOD 3.0 (préfixe digests_ sans phpbbservices_)
-- SELECT config_name, config_value FROM phpbb_config WHERE config_name LIKE 'digests_%';
-- DELETE FROM phpbb_config WHERE config_name LIKE 'digests_%';

-- Données à CONSERVER en principe (ne pas supprimer sans audit) :
--   phpbb_users.user_digest_*          → préférences / abonnements utilisateurs (extension 3.3.x)
--   phpbb_digests_subscribed_forums    → forums sélectionnés par utilisateur
--   phpbb_config.phpbbservices_digests_* → réglages ACP existants
--
-- Tables MOD 3.0 (digests_subscriptions, digests_subscribed_forums sans préfixe) :
--   non migrées en 3.4.0 — suppression optionnelle après backup si plus utiles.

-- Audit rapide abonnés actifs :
-- SELECT user_id, username, user_digest_type
-- FROM phpbb_users
-- WHERE user_digest_type <> 'NONE';
