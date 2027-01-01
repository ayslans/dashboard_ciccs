<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Administrator\Controller;

use Joomla\CMS\MVC\Controller\FormController;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/** Novo, editar, salvar e cancelar dos acessos ao site de um mês. */
class AcessoController extends FormController
{
    /** @var string */
    protected $view_list = 'acessos';

    /** @var string */
    protected $text_prefix = 'COM_CICCSDASHBOARD_ACESSO';
}
