<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Administrator\View\Acao;

use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Model\AcaoModel;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\GenericDataException;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/** Formulário de cadastro/edição de uma ação. */
class HtmlView extends BaseHtmlView
{
    public Form $form;

    public object $item;

    /** @param string|null $tpl */
    public function display($tpl = null): void
    {
        /** @var AcaoModel $model */
        $model = $this->getModel();
        $this->form = $model->getForm() ?: throw new GenericDataException(Text::_('JERROR_AN_ERROR_HAS_OCCURRED'), 500);
        $this->item = $model->getItem();

        if (\count($erros = $model->getErrors())) {
            throw new GenericDataException(implode("\n", $erros), 500);
        }

        $this->adicionarBarraDeFerramentas();

        parent::display($tpl);
    }

    private function adicionarBarraDeFerramentas(): void
    {
        Factory::getApplication()->getInput()->set('hidemainmenu', true);

        $nova = empty($this->item->id);
        $permissoes = ContentHelper::getActions('com_ciccsdashboard');
        $toolbar = $this->getDocument()->getToolbar();

        ToolbarHelper::title(Text::_($nova ? 'COM_CICCSDASHBOARD_ACAO_NOVA' : 'COM_CICCSDASHBOARD_ACAO_EDITAR'), 'pencil-alt');

        if ($nova ? $permissoes->get('core.create') : $permissoes->get('core.edit')) {
            $toolbar->apply('acao.apply');
            $grupo = $toolbar->dropdownButton('save-group');
            $filhos = $grupo->getChildToolbar();
            $filhos->save('acao.save');

            if ($permissoes->get('core.create')) {
                $filhos->save2new('acao.save2new');
            }
        }

        $toolbar->cancel('acao.cancel', $nova ? 'JTOOLBAR_CANCEL' : 'JTOOLBAR_CLOSE');
    }
}
