<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Administrator\Model;

use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\QueryInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/** Lista de meses com acessos ao site cadastrados (mais recentes primeiro; lixeira fora). */
class AcessosModel extends ListModel
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct($config = [], ?MVCFactoryInterface $factory = null)
    {
        $config['filter_fields'] ??= ['id', 'a.id', 'mes', 'a.mes', 'acessos', 'a.acessos', 'state', 'a.state'];

        parent::__construct($config, $factory);
    }

    /**
     * @param  string  $ordering
     * @param  string  $direction
     */
    protected function populateState($ordering = 'a.mes', $direction = 'desc'): void
    {
        parent::populateState($ordering, $direction);
    }

    protected function getListQuery(): QueryInterface
    {
        $db = $this->getDatabase();

        return $db->getQuery(true)
            ->select('a.*')
            ->from($db->quoteName('#__ciccsdashboard_acessos', 'a'))
            ->whereIn($db->quoteName('a.state'), [0, 1])
            ->order($db->quoteName('a.mes') . ' DESC');
    }
}
