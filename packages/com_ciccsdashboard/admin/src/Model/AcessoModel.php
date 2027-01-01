<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Administrator\Model;

use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Helper\CalendarioHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\MVC\Model\AdminModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/** Formulário de acessos ao site de um mês (forms/acesso.xml). */
class AcessoModel extends AdminModel
{
    /** @var string */
    public $typeAlias = 'com_ciccsdashboard.acesso';

    /**
     * @param  array<string, mixed>  $data
     * @param  bool                  $loadData
     */
    public function getForm($data = [], $loadData = true): Form|false
    {
        $form = $this->loadForm('com_ciccsdashboard.acesso', 'acesso', ['control' => 'jform', 'load_data' => $loadData]);

        return $form ?: false;
    }

    /** @return object|array<string, mixed> */
    protected function loadFormData(): object|array
    {
        $dados = Factory::getApplication()->getUserState('com_ciccsdashboard.edit.acesso.data', []);

        if (empty($dados)) {
            $dados = $this->getItem();

            // Novo registro: sugere o mês passado, o último mês fechado
            if (empty($dados->id)) {
                $dados->mes = CalendarioHelper::hoje()->modify('first day of last month')->format('Y-m');
                $dados->state = 1;
            }
        }

        $this->preprocessData('com_ciccsdashboard.acesso', $dados);

        return $dados;
    }
}
