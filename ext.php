<?php
/**
 *
 * @package phpBB Extension - Digests
 * @copyright (c) 2021 Mark D. Hamill (mark@phpbbservices.com)
 * @license http://opensource.org/licenses/gpl-2.0.php GNU General Public License v2
 *
 */

namespace phpbbservices\digests;

/**
 * @ignore
 */
class ext extends \phpbb\extension\base
{

	public function is_enableable()
	{
		$config = $this->container->get('config');
		$language = $this->container->get('language');
		$language->add_lang('common', 'phpbbservices/digests');

		if (version_compare(PHP_VERSION, '7.4.0', '<') || version_compare(PHP_VERSION, '9.0.0', '>='))
		{
			return [sprintf($language->lang('DIGESTS_INSTALL_PHP_REQUIREMENTS'), PHP_VERSION)];
		}

		// phpBB 3.3.x (cible 3.3.17).
		if (
			phpbb_version_compare($config['version'], '3.3.0', '>=') &&
			phpbb_version_compare($config['version'], '3.4.0', '<')
		)
		{
			return true;
		}

		return [$language->lang('DIGESTS_INSTALL_REQUIREMENTS')];
	}

}
