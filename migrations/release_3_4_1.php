<?php
/**
 *
 * @package phpBB Extension - Digests (BrassageAmateur fork 3.4.1)
 * @copyright (c) 2026 Jean-Luc (BrassageAmateur.com)
 * @license http://opensource.org/licenses/gpl-2.0.php GNU General Public License v2
 *
 * Patch 3.4.1 — version marker only (Ellias UTF-8 / ACP ORDER BY; no schema change).
 */

namespace phpbbservices\digests\migrations;

class release_3_4_1 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return $this->config->offsetExists('phpbbservices_digests_version')
			&& $this->config['phpbbservices_digests_version'] === '3.4.1';
	}

	static public function depends_on()
	{
		return array(
			'\phpbbservices\digests\migrations\release_3_4_0',
		);
	}

	public function update_data()
	{
		return array(
			array('config.update', array('phpbbservices_digests_version', '3.4.1')),
		);
	}
}
