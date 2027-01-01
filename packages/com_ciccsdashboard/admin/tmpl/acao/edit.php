<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use CadeiaCriativa\Component\Ciccsdashboard\Administrator\View\Acao\HtmlView;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/** @var HtmlView $this */

$this->getDocument()->getWebAssetManager()
    ->useScript('keepalive')
    ->useScript('form.validate');
?>
<form action="<?php echo Route::_('index.php?option=com_ciccsdashboard&layout=edit&id=' . (int) $this->item->id); ?>"
	method="post" name="adminForm" id="acao-form" class="form-validate"
	aria-label="<?php echo $this->escape(Text::_(empty($this->item->id) ? 'COM_CICCSDASHBOARD_ACAO_NOVA' : 'COM_CICCSDASHBOARD_ACAO_EDITAR')); ?>">
	<div class="row">
		<div class="col-lg-8">
			<fieldset class="options-form">
				<legend><?php echo Text::_('COM_CICCSDASHBOARD_ACAO_DADOS'); ?></legend>
				<?php echo $this->form->renderFieldset('acao'); ?>
			</fieldset>
		</div>
		<div class="col-lg-4">
			<fieldset class="options-form">
				<legend><?php echo Text::_('COM_CICCSDASHBOARD_ACAO_PUBLICACAO'); ?></legend>
				<?php echo $this->form->renderFieldset('publicacao'); ?>
			</fieldset>

			<?php if (!empty($this->item->origem)) : ?>
				<p class="text-muted small">
					<span class="icon-file-alt" aria-hidden="true"></span>
					<?php echo Text::_('COM_CICCSDASHBOARD_ACAO_DA_PLANILHA'); ?>
				</p>
			<?php endif; ?>

			<div class="alert alert-info">
				<span class="icon-info-circle" aria-hidden="true"></span>
				<?php echo Text::_('COM_CICCSDASHBOARD_ACAO_AJUDA'); ?>
			</div>
		</div>
	</div>

	<input type="hidden" name="task" value="">
	<?php echo HTMLHelper::_('form.token'); ?>
</form>
