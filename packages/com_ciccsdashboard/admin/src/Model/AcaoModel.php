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

/** Formulário de uma ação (forms/acao.xml): os campos da planilha "Ações padronizadas". */
class AcaoModel extends AdminModel
{
    /** @var string */
    public $typeAlias = 'com_ciccsdashboard.acao';

    /**
     * @param  array<string, mixed>  $data
     * @param  bool                  $loadData
     */
    public function getForm($data = [], $loadData = true): Form|false
    {
        $form = $this->loadForm('com_ciccsdashboard.acao', 'acao', ['control' => 'jform', 'load_data' => $loadData]);

        return $form ?: false;
    }

    /** @return object|array<string, mixed> */
    protected function loadFormData(): object|array
    {
        $dados = Factory::getApplication()->getUserState('com_ciccsdashboard.edit.acao.data', []);

        if (empty($dados)) {
            $dados = $this->getItem();

            // Nova ação: já sugere a data de hoje
            if (empty($dados->id)) {
                $dados->data = CalendarioHelper::hoje()->format('Y-m-d');
                $dados->state = 1;
            }
        }

        $this->preprocessData('com_ciccsdashboard.acao', $dados);

        return $dados;
    }

    /**
     * Situação e Origem documentam de onde veio a linha importada: não são editáveis pelo formulário.
     *
     * @param  array<string, mixed>  $data
     */
    public function save($data): bool
    {
        unset($data['situacao'], $data['origem']);

        return parent::save($data);
    }
}
