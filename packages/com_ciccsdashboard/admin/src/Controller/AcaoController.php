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

/** Novo, editar, salvar e cancelar de uma ação (CSRF, checkout e ACL vêm do FormController). */
class AcaoController extends FormController
{
    /** @var string O plural automático em inglês daria "acaos" */
    protected $view_list = 'acoes';

    /** @var string */
    protected $text_prefix = 'COM_CICCSDASHBOARD_ACAO';
}
