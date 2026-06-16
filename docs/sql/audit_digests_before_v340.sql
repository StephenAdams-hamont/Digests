-- =============================================================================
-- Digests 3.4.0 — audit / export avant activation (DEV)
-- BrassageAmateur.com — à exécuter sur phpBB334dev après sauvegarde
--
-- Remplacer phpbb_ par le préfixe réel si différent.
-- Exporter le résultat (phpMyAdmin « Exporter », ou mysql -e … > audit.txt)
--
-- Sections E/G/I supposent les tables extension (phpbb_digests_*).
-- Sections J/K : ancien MOD 3.0 (tables sans préfixe) — diagnostic uniquement ;
-- l’extension 3.4.0 n’importe pas ces données (réabonnement UCP).
-- Si une requête échoue « table inexistante », noter la section et continuer.
-- =============================================================================

-- -----------------------------------------------------------------------------
-- A. État extension phpBB
-- -----------------------------------------------------------------------------
SELECT 'A1_ext' AS section, ext_name, ext_active, ext_state
FROM phpbb_ext
WHERE ext_name = 'phpbbservices/digests';

SELECT 'A2_migrations_legacy' AS section, migration_name, migration_depends_on, migration_schema_done, migration_data_done
FROM phpbb_migrations
WHERE migration_name LIKE '%phpbbservices%digests%migrations%'
ORDER BY migration_name;

-- -----------------------------------------------------------------------------
-- B. Schéma — colonnes user_digest_* sur phpbb_users
-- -----------------------------------------------------------------------------
SELECT 'B1_user_digest_columns' AS section,
       COLUMN_NAME,
       COLUMN_TYPE,
       IS_NULLABLE,
       COLUMN_DEFAULT
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'phpbb_users'
  AND COLUMN_NAME LIKE 'user_digest_%'
ORDER BY COLUMN_NAME;

SELECT 'B2_missing_user_columns' AS section, expected.column_name AS missing_column
FROM (
    SELECT 'user_digest_attachments' AS column_name UNION ALL
    SELECT 'user_digest_block_images' UNION ALL
    SELECT 'user_digest_filter_type' UNION ALL
    SELECT 'user_digest_format' UNION ALL
    SELECT 'user_digest_has_unsubscribed' UNION ALL
    SELECT 'user_digest_last_sent' UNION ALL
    SELECT 'user_digest_last_sent_for' UNION ALL
    SELECT 'user_digest_max_display_words' UNION ALL
    SELECT 'user_digest_max_posts' UNION ALL
    SELECT 'user_digest_min_words' UNION ALL
    SELECT 'user_digest_new_posts_only' UNION ALL
    SELECT 'user_digest_no_post_text' UNION ALL
    SELECT 'user_digest_pm_mark_read' UNION ALL
    SELECT 'user_digest_popular' UNION ALL
    SELECT 'user_digest_popularity_size' UNION ALL
    SELECT 'user_digest_remove_foes' UNION ALL
    SELECT 'user_digest_reset_lastvisit' UNION ALL
    SELECT 'user_digest_send_hour_gmt' UNION ALL
    SELECT 'user_digest_send_on_no_posts' UNION ALL
    SELECT 'user_digest_show_mine' UNION ALL
    SELECT 'user_digest_show_pms' UNION ALL
    SELECT 'user_digest_sortby' UNION ALL
    SELECT 'user_digest_toc' UNION ALL
    SELECT 'user_digest_type'
) AS expected
LEFT JOIN information_schema.COLUMNS c
    ON c.TABLE_SCHEMA = DATABASE()
   AND c.TABLE_NAME = 'phpbb_users'
   AND c.COLUMN_NAME = expected.column_name
WHERE c.COLUMN_NAME IS NULL;

-- -----------------------------------------------------------------------------
-- C. Schéma — tables Digests
-- -----------------------------------------------------------------------------
SELECT 'C1_digest_tables' AS section,
       TABLE_NAME,
       ENGINE,
       TABLE_ROWS,
       CREATE_TIME,
       UPDATE_TIME
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN (
      'phpbb_digests_subscribed_forums',
      'phpbb_digests_report',
      'phpbb_digests_report_details'
  )
ORDER BY TABLE_NAME;

SELECT 'C2_expected_tables_missing' AS section, expected.table_name AS missing_table
FROM (
    SELECT 'phpbb_digests_subscribed_forums' AS table_name UNION ALL
    SELECT 'phpbb_digests_report' UNION ALL
    SELECT 'phpbb_digests_report_details'
) AS expected
LEFT JOIN information_schema.TABLES t
    ON t.TABLE_SCHEMA = DATABASE()
   AND t.TABLE_NAME = expected.table_name
WHERE t.TABLE_NAME IS NULL;

-- Tables legacy MOD 3.0 (souvent SANS préfixe phpbb_)
SELECT 'C3_legacy_mod_tables' AS section,
       TABLE_NAME,
       ENGINE,
       TABLE_ROWS,
       TABLE_COMMENT
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN (
      'digests_subscriptions',
      'digests_subscribed_forums',
      'phpbb_digests_subscribed_forums'
  )
ORDER BY TABLE_NAME;

-- -----------------------------------------------------------------------------
-- D. Config extension (phpbbservices_digests_* et legacy digests_*)
-- -----------------------------------------------------------------------------
SELECT 'D1_config_phpbbservices' AS section,
       config_name,
       config_value,
       is_dynamic
FROM phpbb_config
WHERE config_name LIKE 'phpbbservices_digests_%'
ORDER BY config_name;

SELECT 'D2_config_legacy_digests' AS section,
       config_name,
       config_value,
       is_dynamic
FROM phpbb_config
WHERE config_name LIKE 'digests_%'
  AND config_name NOT LIKE 'phpbbservices_%'
ORDER BY config_name;

SELECT 'D3_version_marker' AS section,
       config_name,
       config_value
FROM phpbb_config
WHERE config_name = 'phpbbservices_digests_version';

-- -----------------------------------------------------------------------------
-- E. Données abonnés — volumes (non bloquant si > 0, c’est voulu)
-- -----------------------------------------------------------------------------
SELECT 'E1_subscribers_by_type' AS section,
       user_digest_type,
       COUNT(*) AS user_count
FROM phpbb_users
WHERE user_digest_type IS NOT NULL
GROUP BY user_digest_type
ORDER BY user_count DESC;

SELECT 'E2_active_subscribers' AS section,
       COUNT(*) AS active_subscriber_count
FROM phpbb_users
WHERE user_digest_type IS NOT NULL
  AND user_digest_type <> 'NONE'
  AND user_type IN (0, 3);

SELECT 'E3_inactive_with_subscription' AS section,
       COUNT(*) AS inconsistent_count
FROM phpbb_users
WHERE user_type = 1
  AND user_digest_type IS NOT NULL
  AND user_digest_type <> 'NONE';

SELECT 'E4_subscribed_forums_rows' AS section,
       COUNT(*) AS row_count,
       COUNT(DISTINCT user_id) AS distinct_users,
       COUNT(DISTINCT forum_id) AS distinct_forums
FROM phpbb_digests_subscribed_forums;

SELECT 'E5_subscribed_forums_orphans' AS section,
       COUNT(*) AS orphan_row_count
FROM phpbb_digests_subscribed_forums d
LEFT JOIN phpbb_users u ON u.user_id = d.user_id
WHERE u.user_id IS NULL;

-- -----------------------------------------------------------------------------
-- F. Échantillon abonnés (20 lignes max) — à joindre à l’export
-- -----------------------------------------------------------------------------
SELECT 'F1_sample_subscribers' AS section,
       u.user_id,
       u.username,
       u.user_type,
       u.user_digest_type,
       u.user_digest_format,
       u.user_digest_send_hour_gmt,
       u.user_digest_filter_type,
       u.user_digest_last_sent,
       u.user_digest_has_unsubscribed
FROM phpbb_users u
WHERE u.user_digest_type IS NOT NULL
  AND u.user_digest_type <> 'NONE'
ORDER BY u.user_id
LIMIT 20;

-- -----------------------------------------------------------------------------
-- G. Échantillon forums souscrits (20 lignes max)
-- -----------------------------------------------------------------------------
SELECT 'G1_sample_forum_subscriptions' AS section,
       d.user_id,
       u.username,
       d.forum_id,
       f.forum_name
FROM phpbb_digests_subscribed_forums d
LEFT JOIN phpbb_users u ON u.user_id = d.user_id
LEFT JOIN phpbb_forums f ON f.forum_id = d.forum_id
ORDER BY d.user_id, d.forum_id
LIMIT 20;

-- Échantillon depuis table legacy sans préfixe (MOD 3.0) — ignorer si erreur « table inexistante »
SELECT 'G2_sample_legacy_forum_subscriptions' AS section,
       d.user_id,
       u.username,
       d.forum_id,
       f.forum_name
FROM digests_subscribed_forums d
LEFT JOIN phpbb_users u ON u.user_id = d.user_id
LEFT JOIN phpbb_forums f ON f.forum_id = d.forum_id
ORDER BY d.user_id, d.forum_id
LIMIT 20;

-- -----------------------------------------------------------------------------
-- H. Modules ACP / UCP Digests
-- -----------------------------------------------------------------------------
SELECT 'H1_acp_modules' AS section,
       module_id,
       module_enabled,
       module_langname,
       module_basename,
       module_auth
FROM phpbb_modules
WHERE module_class = 'acp'
  AND (
      module_langname LIKE '%DIGEST%'
      OR module_basename LIKE '%digests%'
  )
ORDER BY left_id;

SELECT 'H2_ucp_modules' AS section,
       module_id,
       module_enabled,
       module_langname,
       module_basename
FROM phpbb_modules
WHERE module_class = 'ucp'
  AND (
      module_langname LIKE '%DIGEST%'
      OR module_basename LIKE '%digests%'
  )
ORDER BY left_id;

-- -----------------------------------------------------------------------------
-- J. Ancien MOD — digests_subscriptions vs phpbb_users.user_digest_*
-- (ignorer cette section si la table digests_subscriptions n’existe pas)
-- -----------------------------------------------------------------------------
SELECT 'J1_legacy_mod_subscriber_count' AS section,
       COUNT(*) AS legacy_mod_subscriber_count
FROM digests_subscriptions;

SELECT 'J2_mod_vs_users_crosscheck' AS section,
       s.user_id,
       u.username,
       u.user_type,
       s.digest_type AS mod_digest_type,
       s.format AS mod_format,
       s.send_hour AS mod_send_hour,
       u.user_digest_type AS ext_user_digest_type,
       u.user_digest_format AS ext_user_digest_format,
       u.user_digest_send_hour_gmt AS ext_send_hour_gmt,
       CASE
           WHEN u.user_id IS NULL THEN 'user_missing'
           WHEN u.user_digest_type IS NULL OR u.user_digest_type = '' OR u.user_digest_type = 'NONE' THEN 'needs_import_from_mod'
           ELSE 'already_on_users_columns'
       END AS migration_status
FROM digests_subscriptions s
LEFT JOIN phpbb_users u ON u.user_id = s.user_id
ORDER BY migration_status, s.user_id
LIMIT 30;

SELECT 'J3_mod_import_summary' AS section,
       CASE
           WHEN u.user_id IS NULL THEN 'user_missing'
           WHEN u.user_digest_type IS NULL OR u.user_digest_type = '' OR u.user_digest_type = 'NONE' THEN 'needs_import_from_mod'
           ELSE 'already_on_users_columns'
       END AS migration_status,
       COUNT(*) AS user_count
FROM digests_subscriptions s
LEFT JOIN phpbb_users u ON u.user_id = s.user_id
GROUP BY migration_status
ORDER BY migration_status;

-- -----------------------------------------------------------------------------
-- K. Volumes tables forums souscrits (préfixée vs legacy)
-- -----------------------------------------------------------------------------
SELECT 'K1_prefixed_forum_subscriptions' AS section,
       COUNT(*) AS row_count,
       COUNT(DISTINCT user_id) AS distinct_users
FROM phpbb_digests_subscribed_forums;

SELECT 'K2_legacy_forum_subscriptions' AS section,
       COUNT(*) AS row_count,
       COUNT(DISTINCT user_id) AS distinct_users
FROM digests_subscribed_forums;

-- -----------------------------------------------------------------------------
-- I. Rapports d’envoi (optionnel — table peut être absente)
-- -----------------------------------------------------------------------------
SELECT 'I1_report_stats' AS section,
       COUNT(*) AS report_count,
       MIN(date_hour_sent_utc) AS oldest_utc,
       MAX(date_hour_sent_utc) AS newest_utc
FROM phpbb_digests_report;

SELECT 'I2_report_details_stats' AS section,
       COUNT(*) AS detail_count,
       SUM(sent) AS sent_flag_sum
FROM phpbb_digests_report_details;
