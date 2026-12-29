<?php
/**
 * @package phpBB Extension - Digests
 * @license http://opensource.org/licenses/gpl-2.0.php GNU General Public License v2
 */

namespace phpbbservices\digests\migrations;

class unread_watermarks extends \phpbb\db\migration\migration
{
	// This migration has no dependency on other Digests migrations: it
	// adds independent state to an existing phpBB installation.
	public static function depends_on()
	{
		return array();
	}

	public function update_schema()
	{
		return array(
			'add_tables' => array(
				$this->table_prefix . 'digests_watermarks' => array(
					'COLUMNS' => array(
						'user_id' => array('UINT', 0),
						'forum_id' => array('UINT', 0),
						'last_processed_time' => array('TIMESTAMP', 0),
						'last_processed_post_id' => array('UINT', 0),
					),
					'PRIMARY_KEY' => array('user_id', 'forum_id'),
				),
			),
			'add_columns' => array(
				$this->table_prefix . 'users' => array(
					'user_digest_unread_only' => array('BOOL', 0),
				),
			),
		);
	}

	public function update_data()
	{
		return array(
			array('config.add', array('phpbbservices_digests_unread_start', time())),
		);
	}

	public function revert_schema()
	{
		return array(
			'drop_tables' => array($this->table_prefix . 'digests_watermarks'),
			'drop_columns' => array(
				$this->table_prefix . 'users' => array('user_digest_unread_only'),
			),
		);
	}
}
