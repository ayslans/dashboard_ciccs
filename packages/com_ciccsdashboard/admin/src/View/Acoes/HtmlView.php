<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Administrator\View\Acoes;

use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Helper\CalendarioHelper;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Model\AcoesModel;
use Joomla\CMS\Form\Form;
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

/** Lista de ações cadastradas, com busca, filtros, lote e importação da planilha. */
class HtmlView extends BaseHtmlView
{
    /** @var list<object> */
    public array $items = [];

    public Pagination $pagination;

    public Registry $state;

    public ?Form $filterForm = null;

    /** @var array<string, mixed> */
    public array $activeFilters = [];

    /** Data de hoje (AAAA-MM-DD) no fuso do site: separa "Agendada" de "Realizada" na lista. */
    public string $hoje = '';

    public Registry $permissoes;

    /** @param string|null $tpl */
    public function display($tpl = null): void
    {
        /** @var AcoesModel $model */
        $model = $this->getModel();
        $this->items = $model->getItems() ?: [];
        $this->pagination = $model->getPagination();
        $this->state = $model->getState();
        $this->filterForm = $model->getFilterForm();
        $this->activeFilters = $model->getActiveFilters();

        if (\count($erros = $model->getErrors())) {
            throw new GenericDataException(implode("\n", $erros), 500);
        }

        $this->hoje = CalendarioHelper::hoje()->format('Y-m-d');
        $this->permissoes = ContentHelper::getActions('com_ciccsdashboard');
        $this->adicionarBarraDeFerramentas();

        parent::display($tpl);
    }

    private function adicionarBarraDeFerramentas(): void
    {
        $toolbar = $this->getDocument()->getToolbar();
        $vazia = $this->items === [] && $this->activeFilters === [];

        ToolbarHelper::title(Text::_('COM_CICCSDASHBOARD_ACOES_TITULO'), 'list');

        if ($this->permissoes->get('core.create')) {
            $toolbar->addNew('acao.add');
            $toolbar->standardButton('importar')
                ->text('COM_CICCSDASHBOARD_IMPORTAR_PLANILHA')
                ->task('acoes.importar')
                ->icon('icon-upload')
                ->listCheck(false);
        }

        if (!$vazia && $this->permissoes->get('core.edit.state')) {
            $grupo = $toolbar->dropdownButton('status-group', 'JTOOLBAR_CHANGE_STATUS')
                ->toggleSplit(false)
                ->icon('icon-ellipsis-h')
                ->buttonClass('btn btn-action')
                ->listCheck(true);
            $filhos = $grupo->getChildToolbar();
            $filhos->publish('acoes.publish')->listCheck(true);
            $filhos->unpublish('acoes.unpublish')->listCheck(true);

            if ((string) $this->state->get('filter.state') !== '-2') {
                $filhos->trash('acoes.trash')->listCheck(true);
            }
        }

        if ((string) $this->state->get('filter.state') === '-2' && $this->permissoes->get('core.delete')) {
            $toolbar->delete('acoes.delete', 'JTOOLBAR_DELETE_FROM_TRASH')
                ->message('JGLOBAL_CONFIRM_DELETE')
                ->listCheck(true);
        }

        if ($this->permissoes->get('core.admin') || $this->permissoes->get('core.options')) {
            $toolbar->preferences('com_ciccsdashboard');
        }
    }
}
