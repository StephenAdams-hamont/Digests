<?php
/**
 *
 * @package phpBB Extension - Digests (BrassageAmateur fork 3.4.0)
 * @copyright (c) 2026 Jean-Luc (BrassageAmateur.com)
 * @license http://opensource.org/licenses/gpl-2.0.php GNU General Public License v2
 *
 * Installation unique 3.4.0 — pas de chaîne de migrations legacy phpBBServices.
 * Idempotente : base vide, extension 3.3.x déjà en place, ou schéma partiel.
 * N’importe pas l’ancien MOD 3.0 (digests_subscriptions / digests_subscribed_forums sans préfixe).
 */

namespace phpbbservices\digests\migrations;

use phpbbservices\digests\constants\constants;

class release_3_4_0 extends \phpbb\db\migration\migration
{
	use migration_helper;

	public function effectively_installed()
	{
		return $this->config->offsetExists('phpbbservices_digests_version')
			&& phpbb_version_compare($this->config['phpbbservices_digests_version'], '3.4.0', '>=');
	}

	static public function depends_on()
	{
		return array(
			'\phpbb\db\migration\data\v330\v330',
		);
	}

	public function update_data()
	{
		return array(
			array('custom', array(array($this, 'install_v340'))),
		);
	}

	public function install_v340()
	{
		$this->install_schema();
		$this->install_config();
		$this->ensure_acp_modules();
		$this->ensure_ucp_modules();
		$this->purge_orphan_subscribed_forums();
		$this->normalize_inactive_user_subscriptions();
		$this->config->set('phpbbservices_digests_version', '3.4.0');
	}

	protected function install_schema(): void
	{
		$this->ensure_user_columns(array(
			'user_digest_attachments'			=> array('TINT:4', 1),
			'user_digest_block_images'		=> array('TINT:4', 0),
			'user_digest_filter_type'		=> array('VCHAR:3', 'ALL'),
			'user_digest_format'			=> array('VCHAR:4', 'HTML'),
			'user_digest_has_unsubscribed'	=> array('TINT:4', 0),
			'user_digest_last_sent'			=> array('UINT:11', 0),
			'user_digest_max_display_words'	=> array('INT:4', 0),
			'user_digest_max_posts'			=> array('UINT', 0),
			'user_digest_min_words'			=> array('UINT', 0),
			'user_digest_new_posts_only'	=> array('TINT:4', 0),
			'user_digest_no_post_text'		=> array('TINT:4', 0),
			'user_digest_pm_mark_read'		=> array('TINT:4', 0),
			'user_digest_remove_foes'		=> array('TINT:4', 0),
			'user_digest_reset_lastvisit'	=> array('TINT:4', 1),
			'user_digest_send_hour_gmt'		=> array('DECIMAL', '0.00'),
			'user_digest_send_on_no_posts'	=> array('TINT:4', 0),
			'user_digest_show_mine'			=> array('TINT:4', 1),
			'user_digest_show_pms'			=> array('TINT:4', 1),
			'user_digest_sortby'			=> array('VCHAR:13', 'board'),
			'user_digest_toc'				=> array('TINT:4', 0),
			'user_digest_type'				=> array('VCHAR:4', 'NONE'),
			'user_digest_popular'			=> array('TINT:4', 0),
			'user_digest_popularity_size'	=> array('UINT', 5),
			'user_digest_last_sent_for'		=> array('UINT:11', 0),
		));

		$prefix = $this->table_prefix;

		$this->ensure_tables(array(
			$prefix . 'digests_subscribed_forums' => array(
				'COLUMNS'		=> array(
					'user_id'	=> array('UINT', 0),
					'forum_id'	=> array('UINT', 0),
				),
				'PRIMARY_KEY'	=> array('user_id', 'forum_id'),
			),
			$prefix . 'digests_report' => array(
				'COLUMNS'		=> array(
					'digests_report_id'		=> array('ULINT', null, 'auto_increment'),
					'date_hour_sent_utc'	=> array('UINT:11', 0),
					'started'				=> array('UINT:11', 0),
					'ended'					=> array('UINT:11', 0),
					'mailed'				=> array('USINT', 0),
					'skipped'				=> array('USINT', 0),
					'execution_time_secs'	=> array('DECIMAL:7', 0),
					'memory_used_mb'		=> array('DECIMAL:13', 0),
					'cron_type'				=> array('TINT:1', 0),
				),
				'PRIMARY_KEY'	=> array('digests_report_id'),
				'KEYS'			=> array(
					'date_hour_sent'	=> array('UNIQUE', 'date_hour_sent_utc'),
					'started'			=> array('INDEX', 'started'),
					'ended'				=> array('INDEX', 'ended'),
					'execution_time'		=> array('INDEX', 'execution_time_secs'),
					'memory_used'		=> array('INDEX', 'memory_used_mb'),
				),
			),
			$prefix . 'digests_report_details' => array(
				'COLUMNS'		=> array(
					'digests_report_id'	=> array('UINT', 0),
					'user_id'			=> array('UINT:10', 0),
					'digest_type'		=> array('VCHAR:4', 'NONE'),
					'posts_in_digest'	=> array('USINT', 0),
					'msgs_in_digest'	=> array('USINT', 0),
					'creation_time'		=> array('UINT:11', 0),
					'status'			=> array('TINT:1', 0),
					'sent'				=> array('TINT:1', 0),
				),
				'KEYS'			=> array(
					'report_id_user_id'	=> array('UNIQUE', 'digests_report_id,user_id'),
					'user_id'			=> array('INDEX', 'user_id'),
					'creation_time'		=> array('INDEX', 'creation_time'),
				),
			),
		));
	}

	protected function install_config(): void
	{
		$defaults = array(
			'phpbbservices_digests_block_images'					=> 0,
			'phpbbservices_digests_contact_user_id'				=> 3,
			'phpbbservices_digests_cron_task_gc'						=> 60 * 60,
			'phpbbservices_digests_custom_stylesheet_path'			=> '',
			'phpbbservices_digests_enable_auto_subscriptions'		=> 0,
			'phpbbservices_digests_enable_custom_stylesheets'		=> 0,
			'phpbbservices_digests_enable_log'						=> 1,
			'phpbbservices_digests_enable_subscribe_unsubscribe'	=> 0,
			'phpbbservices_digests_exclude_forums'					=> 0,
			'phpbbservices_digests_from_email_name'					=> '',
			'phpbbservices_digests_from_email_address'				=> '',
			'phpbbservices_digests_host'							=> 'phpbbservices.com',
			'phpbbservices_digests_include_admins'					=> 0,
			'phpbbservices_digests_include_forums'					=> 0,
			'phpbbservices_digests_max_items'						=> 0,
			'phpbbservices_digests_notify_on_admin_changes'			=> 1,
			'phpbbservices_digests_page_url'						=> 'https://www.phpbbservices.com/my-software/digests_wp/digests-extension/',
			'phpbbservices_digests_registration_field'				=> 0,
			'phpbbservices_digests_reply_to_email_address'			=> '',
			'phpbbservices_digests_show_email'						=> 0,
			'phpbbservices_digests_subscribe_all'					=> 1,
			'phpbbservices_digests_test_clear_spool'				=> 1,
			'phpbbservices_digests_test_email_address'				=> '',
			'phpbbservices_digests_test_send_to_admin'				=> 0,
			'phpbbservices_digests_test_spool'						=> 0,
			'phpbbservices_digests_test_date_hour'					=> '',
			'phpbbservices_digests_user_digest_attachments'			=> 1,
			'phpbbservices_digests_user_digest_block_images'		=> 0,
			'phpbbservices_digests_user_digest_filter_type'			=> constants::DIGESTS_ALL,
			'phpbbservices_digests_user_digest_format'				=> constants::DIGESTS_HTML_VALUE,
			'phpbbservices_digests_user_digest_max_display_words'	=> -1,
			'phpbbservices_digests_user_digest_max_posts'			=> 0,
			'phpbbservices_digests_user_digest_min_words'			=> 0,
			'phpbbservices_digests_user_digest_new_posts_only'		=> 0,
			'phpbbservices_digests_user_digest_no_post_text'		=> 0,
			'phpbbservices_digests_user_digest_pm_mark_read'		=> 0,
			'phpbbservices_digests_user_digest_registration'		=> 0,
			'phpbbservices_digests_user_digest_remove_foes'			=> 0,
			'phpbbservices_digests_user_digest_reset_lastvisit'		=> 0,
			'phpbbservices_digests_user_digest_send_hour_gmt'		=> -1,
			'phpbbservices_digests_user_digest_send_on_no_posts'	=> 0,
			'phpbbservices_digests_user_digest_show_mine'			=> 1,
			'phpbbservices_digests_user_digest_show_pms'			=> 1,
			'phpbbservices_digests_user_digest_sortby'				=> constants::DIGESTS_SORTBY_BOARD,
			'phpbbservices_digests_user_digest_toc'					=> 0,
			'phpbbservices_digests_user_digest_type'				=> constants::DIGESTS_DAILY_VALUE,
			'phpbbservices_digests_weekly_digest_day'				=> 0,
			'phpbbservices_digests_max_cron_hrs'					=> 0,
			'phpbbservices_digests_lowercase_digest_type'			=> 0,
			'phpbbservices_digests_show_forum_path'					=> 0,
			'phpbbservices_digests_strip_tags'						=> '',
			'phpbbservices_digests_min_popularity_size'				=> 5,
			'phpbbservices_digests_user_digest_popular'				=> 0,
			'phpbbservices_digests_user_digest_popularity_size'		=> 5,
			'phpbbservices_digests_saluation_fields'				=> '',
			'phpbbservices_digests_debug'							=> 0,
			'phpbbservices_digests_foreign_urls'						=> 0,
			'phpbbservices_digests_reset_cron_run_time'				=> 0,
			'phpbbservices_digests_clear_report'						=> '0',
			'phpbbservices_digests_reporting_days'					=> '30',
			'phpbbservices_digests_reporting_enable'					=> '1',
			'phpbbservices_digests_rows_per_page'					=> 20,
		);

		foreach ($defaults as $key => $value)
		{
			$this->ensure_config_value($key, $value);
		}

		// Horodatage dernier cron : config dynamique (non mise en cache).
		if (!isset($this->config['phpbbservices_digests_cron_task_last_gc']))
		{
			$this->config->set('phpbbservices_digests_cron_task_last_gc', 0, true);
		}
		else
		{
			$last_gc = (int) $this->config['phpbbservices_digests_cron_task_last_gc'];
			$this->config->delete('phpbbservices_digests_cron_task_last_gc');
			$this->config->set('phpbbservices_digests_cron_task_last_gc', $last_gc, true);
		}

		// Renommage users_per_page → rows_per_page (legacy) sans écraser rows_per_page existant.
		if (isset($this->config['phpbbservices_digests_users_per_page'])
			&& !isset($this->config['phpbbservices_digests_rows_per_page']))
		{
			$rows = (int) $this->config['phpbbservices_digests_users_per_page'];
			if ($rows <= 0)
			{
				$rows = 20;
			}
			$this->config->set('phpbbservices_digests_rows_per_page', $rows);
		}

		if (isset($this->config['phpbbservices_digests_users_per_page']))
		{
			$this->config->delete('phpbbservices_digests_users_per_page');
		}
	}
}
