<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Administrator\View\Acessos;

use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Model\AcessosModel;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\GenericDataException;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Pagination\Pagination;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\Registry\Registry;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/** Lista de meses com acessos ao site cadastrados. */
class HtmlView extends BaseHtmlView
{
    /** @var list<object> */
    public array $items = [];

    public Pagination $pagination;

    public Registry $permissoes;

    /** @param string|null $tpl */
    public function display($tpl = null): void
    {
        /** @var AcessosModel $model */
        $model = $this->getModel();
        $this->items = $model->getItems() ?: [];
        $this->pagination = $model->getPagination();

        if (\count($erros = $model->getErrors())) {
            throw new GenericDataException(implode("\n", $erros), 500);
        }

        $this->permissoes = ContentHelper::getActions('com_ciccsdashboard');
        $toolbar = $this->getDocument()->getToolbar();
        ToolbarHelper::title(Text::_('COM_CICCSDASHBOARD_ACESSOS_TITULO'), 'chart');

        if ($this->permissoes->get('core.create')) {
            $toolbar->addNew('acesso.add');
        }

        if ($this->items !== [] && $this->permissoes->get('core.edit.state')) {
            $toolbar->publish('acessos.publish')->listCheck(true);
            $toolbar->unpublish('acessos.unpublish')->listCheck(true);
        }

        if ($this->items !== [] && $this->permissoes->get('core.delete')) {
            $toolbar->delete('acessos.delete', 'JTOOLBAR_DELETE')
                ->message('JGLOBAL_CONFIRM_DELETE')
                ->listCheck(true);
        }

        parent::display($tpl);
    }
}
