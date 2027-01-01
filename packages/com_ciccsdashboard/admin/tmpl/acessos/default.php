<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Helper\FormatoHelper;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\View\Acessos\HtmlView;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/** @var HtmlView $this */

$this->getDocument()->getWebAssetManager()->useScript('multiselect');
$podeMudarEstado = (bool) $this->permissoes->get('core.edit.state');
$podeEditar = (bool) $this->permissoes->get('core.edit');
?>
<form action="<?php echo Route::_('index.php?option=com_ciccsdashboard&view=acessos'); ?>" method="post" name="adminForm" id="adminForm">
	<div id="j-main-container" class="j-main-container">
		<?php if ($this->items === []) : ?>
			<div class="alert alert-info">
				<span class="icon-info-circle" aria-hidden="true"></span>
				<?php echo Text::_('COM_CICCSDASHBOARD_ACESSOS_VAZIO'); ?>
			</div>
		<?php else : ?>
			<table class="table" id="acessosList">
				<caption class="visually-hidden"><?php echo Text::_('COM_CICCSDASHBOARD_ACESSOS_TITULO'); ?></caption>
				<thead>
					<tr>
						<td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
						<th scope="col" class="w-1 text-center"><?php echo Text::_('JSTATUS'); ?></th>
						<th scope="col"><?php echo Text::_('COM_CICCSDASHBOARD_CAMPO_MES'); ?></th>
						<th scope="col" class="text-end"><?php echo Text::_('COM_CICCSDASHBOARD_CAMPO_ACESSOS'); ?></th>
						<th scope="col" class="w-5 d-none d-md-table-cell"><?php echo Text::_('JGRID_HEADING_ID'); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($this->items as $i => $item) : ?>
						<tr class="row<?php echo $i % 2; ?>">
							<td class="text-center"><?php echo HTMLHelper::_('grid.id', $i, $item->id, false, 'cid', 'cb', $item->mes); ?></td>
							<td class="text-center"><?php echo HTMLHelper::_('jgrid.published', $item->state, $i, 'acessos.', $podeMudarEstado); ?></td>
							<th scope="row">
								<?php $rotulo = $this->escape(FormatoHelper::mesLongo((string) $item->mes)); ?>
								<?php if ($podeEditar) : ?>
									<a href="<?php echo Route::_('index.php?option=com_ciccsdashboard&task=acesso.edit&id=' . (int) $item->id); ?>"><?php echo $rotulo; ?></a>
								<?php else : ?>
									<?php echo $rotulo; ?>
								<?php endif; ?>
							</th>
							<td class="text-end"><?php echo FormatoHelper::numero((int) $item->acessos); ?></td>
							<td class="d-none d-md-table-cell"><?php echo (int) $item->id; ?></td>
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
</form>
