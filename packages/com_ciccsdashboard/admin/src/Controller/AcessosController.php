<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Administrator\Controller;

use Joomla\CMS\MVC\Controller\AdminController;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/** Ações em lote da lista de acessos ao site. */
class AcessosController extends AdminController
{
    /** @var string */
    protected $text_prefix = 'COM_CICCSDASHBOARD_ACESSOS';

    /**
     * @param  string  $name
     * @param  string  $prefix
     * @param  array   $config
     */
    public function getModel($name = 'Acesso', $prefix = 'Administrator', $config = ['ignore_request' => true]): BaseDatabaseModel|false
    {
        return parent::getModel($name, $prefix, $config);
    }
}
