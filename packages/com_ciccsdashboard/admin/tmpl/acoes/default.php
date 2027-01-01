<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Helper\FormatoHelper;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\View\Acoes\HtmlView;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/** @var HtmlView $this */

$this->getDocument()->getWebAssetManager()
    ->useScript('table.columns')
    ->useScript('multiselect');

$ordem = $this->escape((string) $this->state->get('list.ordering'));
$direcao = $this->escape((string) $this->state->get('list.direction'));
$podeMudarEstado = (bool) $this->permissoes->get('core.edit.state');
$podeEditar = (bool) $this->permissoes->get('core.edit');
?>
<form action="<?php echo Route::_('index.php?option=com_ciccsdashboard&view=acoes'); ?>" method="post" name="adminForm" id="adminForm">
	<div class="row">
		<div class="col-md-12">
			<div id="j-main-container" class="j-main-container">
				<?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>

				<?php if ($this->items === []) : ?>
					<div class="alert alert-info">
						<span class="icon-info-circle" aria-hidden="true"></span>
						<?php echo Text::_($this->activeFilters === [] ? 'COM_CICCSDASHBOARD_ACOES_VAZIO' : 'JGLOBAL_NO_MATCHING_RESULTS'); ?>
					</div>
				<?php else : ?>
					<table class="table" id="acoesList">
						<caption class="visually-hidden">
							<?php echo Text::_('COM_CICCSDASHBOARD_ACOES_TITULO'); ?>,
							<span id="orderedBy"><?php echo Text::_('JGLOBAL_SORTED_BY'); ?> </span>,
							<span id="filteredBy"><?php echo Text::_('JGLOBAL_FILTERED_BY'); ?></span>
						</caption>
						<thead>
							<tr>
								<td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
								<th scope="col" class="w-1 text-center">
									<?php echo HTMLHelper::_('searchtools.sort', 'JSTATUS', 'a.state', $direcao, $ordem); ?>
								</th>
								<th scope="col" class="w-10">
									<?php echo HTMLHelper::_('searchtools.sort', 'COM_CICCSDASHBOARD_CAMPO_DATA', 'a.data', $direcao, $ordem); ?>
								</th>
								<th scope="col">
									<?php echo HTMLHelper::_('searchtools.sort', 'COM_CICCSDASHBOARD_CAMPO_EVENTO', 'a.evento', $direcao, $ordem); ?>
								</th>
								<th scope="col" class="w-10 d-none d-md-table-cell">
									<?php echo HTMLHelper::_('searchtools.sort', 'COM_CICCSDASHBOARD_CAMPO_TIPO', 'a.tipo', $direcao, $ordem); ?>
								</th>
								<th scope="col" class="w-10 text-end">
									<?php echo HTMLHelper::_('searchtools.sort', 'COM_CICCSDASHBOARD_CAMPO_PUBLICO', 'a.publico', $direcao, $ordem); ?>
								</th>
								<th scope="col" class="w-10 text-end d-none d-md-table-cell">
									<?php echo HTMLHelper::_('searchtools.sort', 'COM_CICCSDASHBOARD_CAMPO_CARGA', 'a.carga_horaria', $direcao, $ordem); ?>
								</th>
								<th scope="col" class="w-15 d-none d-lg-table-cell">
									<?php echo HTMLHelper::_('searchtools.sort', 'COM_CICCSDASHBOARD_CAMPO_PROMOTOR', 'a.promotor', $direcao, $ordem); ?>
								</th>
								<th scope="col" class="w-10"><?php echo Text::_('COM_CICCSDASHBOARD_COLUNA_AGENDA'); ?></th>
								<th scope="col" class="w-5 d-none d-lg-table-cell">
									<?php echo HTMLHelper::_('searchtools.sort', 'JGRID_HEADING_ID', 'a.id', $direcao, $ordem); ?>
								</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($this->items as $i => $item) : ?>
								<?php $agendada = (string) $item->data >= $this->hoje; ?>
								<tr class="row<?php echo $i % 2; ?>">
									<td class="text-center"><?php echo HTMLHelper::_('grid.id', $i, $item->id, false, 'cid', 'cb', $item->evento); ?></td>
									<td class="text-center"><?php echo HTMLHelper::_('jgrid.published', $item->state, $i, 'acoes.', $podeMudarEstado); ?></td>
									<td><?php echo $this->escape(FormatoHelper::data((string) $item->data)); ?></td>
									<th scope="row">
										<?php if ($podeEditar) : ?>
											<a href="<?php echo Route::_('index.php?option=com_ciccsdashboard&task=acao.edit&id=' . (int) $item->id); ?>">
												<?php echo $this->escape($item->evento); ?>
											</a>
										<?php else : ?>
											<?php echo $this->escape($item->evento); ?>
										<?php endif; ?>
										<?php if (!empty($item->origem)) : ?>
											<span class="badge bg-light text-dark border ms-1"><?php echo Text::_('COM_CICCSDASHBOARD_DA_PLANILHA'); ?></span>
										<?php endif; ?>
									</th>
									<td class="d-none d-md-table-cell"><?php echo $this->escape(FormatoHelper::tipo((string) $item->tipo)); ?></td>
									<td class="text-end"><?php echo FormatoHelper::numero((int) $item->publico); ?></td>
									<td class="text-end d-none d-md-table-cell"><?php echo $this->escape(FormatoHelper::horas((float) $item->carga_horaria)); ?></td>
									<td class="d-none d-lg-table-cell"><?php echo $this->escape($item->promotor); ?></td>
									<td>
										<span class="badge <?php echo $agendada ? 'bg-warning text-dark' : 'bg-success'; ?>">
											<?php echo Text::_($agendada ? 'COM_CICCSDASHBOARD_AGENDADA' : 'COM_CICCSDASHBOARD_REALIZADA'); ?>
										</span>
									</td>
									<td class="d-none d-lg-table-cell"><?php echo (int) $item->id; ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>

					<?php echo $this->pagination->getListFooter(); ?>
				<?php endif; ?>

				<input type="hidden" name="task" value="">
				<input type="hidden" name="boxchecked" value="0">
				<?php echo HTMLHelper::_('form.token'); ?>
			</div>
		</div>
	</div>
</form>
