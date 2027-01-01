<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use CadeiaCriativa\Component\Ciccsdashboard\Administrator\View\Painel\HtmlView;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/** @var HtmlView $this */

$painel = $this->painel;
$layouts = JPATH_ADMINISTRATOR . '/components/com_ciccsdashboard/layouts';
$linkNovaAcao = Route::_('index.php?option=com_ciccsdashboard&task=acao.add');
$linkNovoAcesso = Route::_('index.php?option=com_ciccsdashboard&task=acesso.add');
?>
<div class="ccd" data-ccd-painel>
	<div class="ccd__fundo" aria-hidden="true"></div>

	<header class="ccd-hero">
		<p class="ccd-eyebrow">
			<span class="ccd-barras" aria-hidden="true"><span></span><span></span><span></span><span></span></span>
			<?php echo Text::_('COM_CICCSDASHBOARD_EYEBROW'); ?>
		</p>
		<h1 class="ccd-hero__titulo">
			<span class="ccd-gradient-text"><?php echo Text::_('COM_CICCSDASHBOARD_TITULO_A'); ?></span>
			<span class="ccd-destaque"><?php echo Text::_('COM_CICCSDASHBOARD_TITULO_B'); ?></span>
		</h1>
		<p class="ccd-hero__sub"><?php echo Text::_('COM_CICCSDASHBOARD_SUBTITULO'); ?></p>
	</header>

	<form class="ccd-filtro" method="get" action="<?php echo Route::_('index.php'); ?>">
		<input type="hidden" name="option" value="com_ciccsdashboard">
		<input type="hidden" name="view" value="painel">

		<div class="ccd-filtro__campo">
			<label class="ccd-filtro__rotulo" for="ccd-ano"><?php echo Text::_('COM_CICCSDASHBOARD_FILTRO_PERIODO'); ?></label>
			<select id="ccd-ano" name="ano" class="ccd-filtro__select" data-ccd-autoenvio>
				<option value="0"<?php echo $painel->ano === null ? ' selected' : ''; ?>>
					<?php echo Text::_('COM_CICCSDASHBOARD_FILTRO_TODOS'); ?>
				</option>
				<?php foreach ($painel->anosDisponiveis as $ano) : ?>
					<option value="<?php echo (int) $ano; ?>"<?php echo $painel->ano === $ano ? ' selected' : ''; ?>>
						<?php echo (int) $ano; ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>

		<?php if ($painel->promotoresDisponiveis !== []) : ?>
			<div class="ccd-filtro__campo">
				<label class="ccd-filtro__rotulo" for="ccd-promotor"><?php echo Text::_('COM_CICCSDASHBOARD_FILTRO_PROMOTOR'); ?></label>
				<select id="ccd-promotor" name="promotor" class="ccd-filtro__select ccd-filtro__select--largo" data-ccd-autoenvio>
					<option value=""<?php echo $painel->promotor === null ? ' selected' : ''; ?>>
						<?php echo Text::_('COM_CICCSDASHBOARD_FILTRO_TODOS_PROMOTORES'); ?>
					</option>
					<?php foreach ($painel->promotoresDisponiveis as $promotor) : ?>
						<option value="<?php echo $this->escape($promotor); ?>"<?php echo $painel->promotor === $promotor ? ' selected' : ''; ?>>
							<?php echo $this->escape($promotor); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
		<?php endif; ?>

		<button type="submit" class="ccd-btn" data-ccd-sem-js><?php echo Text::_('COM_CICCSDASHBOARD_FILTRO_APLICAR'); ?></button>

		<?php if ($painel->ano !== null || $painel->promotor !== null) : ?>
			<a class="ccd-filtro__limpar" href="<?php echo Route::_('index.php?option=com_ciccsdashboard&view=painel'); ?>">
				<?php echo Text::_('COM_CICCSDASHBOARD_FILTRO_LIMPAR'); ?>
			</a>
		<?php endif; ?>
	</form>

	<?php if ($this->semCadastro) : ?>
		<div class="ccd-inicio">
			<h2 class="ccd-inicio__titulo"><?php echo Text::_('COM_CICCSDASHBOARD_INICIO_TITULO'); ?></h2>
			<p class="ccd-inicio__texto"><?php echo Text::_('COM_CICCSDASHBOARD_INICIO_TEXTO'); ?></p>
			<?php if ($this->podeCadastrar) : ?>
				<div class="ccd-inicio__acoes">
					<a class="ccd-btn" href="<?php echo Route::_('index.php?option=com_ciccsdashboard&view=acoes'); ?>">
						<?php echo Text::_('COM_CICCSDASHBOARD_INICIO_IMPORTAR'); ?>
					</a>
					<a class="ccd-btn ccd-btn--secundario" href="<?php echo $linkNovaAcao; ?>">
						<?php echo Text::_('COM_CICCSDASHBOARD_NOVA_ACAO'); ?>
					</a>
				</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<div class="ccd-cards" role="list">
		<?php foreach ($painel->indicadores as $indicador) : ?>
			<?php echo LayoutHelper::render('card', [
				'indicador' => $indicador,
				'aparencia' => $this->aparencia($indicador),
				'inicial'   => $indicador->chave === HtmlView::INDICADOR_INICIAL,
				'periodo'   => $this->recorte($indicador),
			], $layouts); ?>
		<?php endforeach; ?>
	</div>

	<?php foreach ($painel->indicadores as $indicador) : ?>
		<?php echo LayoutHelper::render('detalhe', [
			'indicador' => $indicador,
			'aparencia' => $this->aparencia($indicador),
			'periodo'   => $this->recorte($indicador),
			'atalho'    => $this->atalho($indicador),
		], $layouts); ?>
	<?php endforeach; ?>

	<?php if ($this->podeCadastrar && !$this->semCadastro) : ?>
		<footer class="ccd-rodape">
			<p>
				<?php echo Text::sprintf(
                    'COM_CICCSDASHBOARD_RODAPE',
                    '<a href="' . $linkNovaAcao . '">' . Text::_('COM_CICCSDASHBOARD_RODAPE_NOVA_ACAO') . '</a>',
                    '<a href="' . $linkNovoAcesso . '">' . Text::_('COM_CICCSDASHBOARD_RODAPE_ACESSOS') . '</a>'
                ); ?>
			</p>
		</footer>
	<?php endif; ?>
</div>
