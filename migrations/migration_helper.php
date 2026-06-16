<?php
/**
 *
 * @package phpBB Extension - Digests (BrassageAmateur fork 3.4.0)
 * @copyright (c) 2026 Jean-Luc (BrassageAmateur.com)
 * @license http://opensource.org/licenses/gpl-2.0.php GNU General Public License v2
 *
 */

namespace phpbbservices\digests\migrations;

/**
 * Helpers idempotents — install 3.4.0 sur base vide ou schéma Digests déjà partiellement présent.
 */
trait migration_helper
{
	protected function column_exists(string $table, string $column): bool
	{
		return $this->db_tools->sql_column_exists($table, $column);
	}

	protected function table_exists(string $table): bool
	{
		return $this->db_tools->sql_table_exists($table);
	}

	protected function ensure_config_value(string $key, $value, bool $is_dynamic = false): void
	{
		if (isset($this->config[$key]))
		{
			return;
		}

		$this->config->set($key, $value, $is_dynamic);
	}

	/**
	 * @return \phpbb\db\migration\tool\module
	 */
	protected function module_tool()
	{
		global $phpbb_container;

		if (isset($phpbb_container) && is_object($phpbb_container) && method_exists($phpbb_container, 'get'))
		{
			return $phpbb_container->get('migrator.tool.module');
		}

		throw new \RuntimeException('migrator.tool.module unavailable (phpBB container missing during migration)');
	}

	/**
	 * @param array<string, array{0: string, 1: mixed}> $columns
	 */
	protected function ensure_user_columns(array $columns): void
	{
		$users_table = $this->table_prefix . 'users';

		foreach ($columns as $column => $definition)
		{
			if ($this->column_exists($users_table, $column))
			{
				continue;
			}

			$this->db_tools->sql_column_add($users_table, $column, $definition);
		}
	}

	/**
	 * @param array<string, array<string, mixed>> $tables
	 */
	protected function ensure_tables(array $tables): void
	{
		$schema_changes = array(
			'add_tables' => array(),
		);

		foreach ($tables as $table_name => $table_schema)
		{
			if ($this->table_exists($table_name))
			{
				continue;
			}

			$schema_changes['add_tables'][$table_name] = $table_schema;
		}

		if ($schema_changes['add_tables'] !== array())
		{
			$this->db_tools->perform_schema_changes($schema_changes);
		}
	}

	public function ensure_acp_modules(): void
	{
		$module_tool = $this->module_tool();

		if (!$module_tool->exists('acp', 'ACP_CAT_DOT_MODS', 'ACP_CAT_DIGESTS'))
		{
			$module_tool->add('acp', 'ACP_CAT_DOT_MODS', 'ACP_CAT_DIGESTS');
		}

		if (!$module_tool->exists('acp', 'ACP_CAT_DIGESTS', 'ACP_DIGESTS_GENERAL_SETTINGS'))
		{
			$module_tool->add('acp', 'ACP_CAT_DIGESTS', array(
				'module_basename'	=> '\phpbbservices\digests\acp\main_module',
				'modes'				=> array(
					'digests_general',
					'digests_user_defaults',
					'digests_edit_subscribers',
					'digests_balance_load',
					'digests_mass_subscribe_unsubscribe',
					'digests_test',
					'digests_reset_cron_run_time',
					'digests_clear_cached',
					'digests_report',
				),
			));
		}
	}

	public function ensure_ucp_modules(): void
	{
		$module_tool = $this->module_tool();

		if (!$module_tool->exists('ucp', false, 'UCP_DIGESTS'))
		{
			$module_tool->add('ucp', false, 'UCP_DIGESTS');
		}

		if (!$module_tool->exists('ucp', 'UCP_DIGESTS', 'UCP_DIGESTS_BASICS'))
		{
			$module_tool->add('ucp', 'UCP_DIGESTS', array(
				'module_basename'	=> '\phpbbservices\digests\ucp\main_module',
				'modes'				=> array(
					'basics',
					'forums_selection',
					'post_filters',
					'additional_criteria',
				),
			));
		}
	}

	public function purge_orphan_subscribed_forums(): void
	{
		$table = $this->table_prefix . 'digests_subscribed_forums';

		if (!$this->table_exists($table))
		{
			return;
		}

		$this->db->sql_query(
			'DELETE FROM ' . $table . '
			WHERE user_id NOT IN (SELECT user_id FROM ' . $this->table_prefix . 'users)'
		);
	}

	public function normalize_inactive_user_subscriptions(): void
	{
		if (!$this->column_exists($this->table_prefix . 'users', 'user_digest_type'))
		{
			return;
		}

		$this->db->sql_query(
			'UPDATE ' . $this->table_prefix . 'users
			SET user_digest_type = \'' . $this->db->sql_escape(\phpbbservices\digests\constants\constants::DIGESTS_NONE_VALUE) . '\'
			WHERE user_type = 1'
		);
	}
}
