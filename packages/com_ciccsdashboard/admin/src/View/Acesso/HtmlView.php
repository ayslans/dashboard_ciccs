<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Administrator\View\Acesso;

use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Model\AcessoModel;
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

/** Formulário dos acessos ao site de um mês. */
class HtmlView extends BaseHtmlView
{
    public Form $form;

    public object $item;

    /** @param string|null $tpl */
    public function display($tpl = null): void
    {
        /** @var AcessoModel $model */
        $model = $this->getModel();
        $this->form = $model->getForm() ?: throw new GenericDataException(Text::_('JERROR_AN_ERROR_HAS_OCCURRED'), 500);
        $this->item = $model->getItem();

        if (\count($erros = $model->getErrors())) {
            throw new GenericDataException(implode("\n", $erros), 500);
        }

        Factory::getApplication()->getInput()->set('hidemainmenu', true);
        $nova = empty($this->item->id);
        $permissoes = ContentHelper::getActions('com_ciccsdashboard');
        $toolbar = $this->getDocument()->getToolbar();

        ToolbarHelper::title(Text::_($nova ? 'COM_CICCSDASHBOARD_ACESSO_NOVO' : 'COM_CICCSDASHBOARD_ACESSO_EDITAR'), 'chart');

        if ($nova ? $permissoes->get('core.create') : $permissoes->get('core.edit')) {
            $toolbar->apply('acesso.apply');
            $toolbar->save('acesso.save');
        }

        $toolbar->cancel('acesso.cancel', $nova ? 'JTOOLBAR_CANCEL' : 'JTOOLBAR_CLOSE');

        parent::display($tpl);
    }
}
