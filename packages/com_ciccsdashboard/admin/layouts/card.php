<?php

/**
 * Card de um indicador: botão que abre e fecha o detalhamento correspondente.
 *
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Indicador;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Helper\FormatoHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * @var array{indicador: Indicador, aparencia: array{cor: string, icone: string}, inicial: bool, periodo: string} $displayData
 */
$indicador = $displayData['indicador'];
$aparencia = $displayData['aparencia'];
$chaveIdioma = 'COM_CICCSDASHBOARD_INDICADOR_' . strtoupper($indicador->chave);
$idDetalhe = 'ccd-detalhe-' . $indicador->chave;
$e = static fn (string $texto): string => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');

$classes = 'ccd-card ccd-acento--' . $aparencia['cor'] . ($indicador->disponivel ? '' : ' ccd-card--indisponivel');
?>
<div class="ccd-cards__item" role="listitem">
	<button type="button" class="<?php echo $e($classes); ?>" data-ccd-card
		aria-controls="<?php echo $e($idDetalhe); ?>"
		aria-expanded="<?php echo $displayData['inicial'] ? 'true' : 'false'; ?>"
		<?php echo $displayData['inicial'] ? 'data-ccd-inicial' : ''; ?>>
		<span class="ccd-card__topo">
			<span class="ccd-card__icone">
				<?php echo LayoutHelper::render('icone', ['nome' => $aparencia['icone']], __DIR__); ?>
			</span>
		</span>

		<span class="ccd-card__rotulo"><?php echo Text::_($chaveIdioma . '_TITULO'); ?></span>

		<?php if ($indicador->disponivel) : ?>
			<span class="ccd-card__valor" data-count-to="<?php echo (int) $indicador->total(); ?>">
				<?php echo FormatoHelper::numero($indicador->total()); ?>
			</span>
		<?php else : ?>
			<span class="ccd-card__valor ccd-card__valor--vazio"><?php echo Text::_('COM_CICCSDASHBOARD_CARD_INDISPONIVEL'); ?></span>
		<?php endif; ?>

		<span class="ccd-card__desc">
			<?php echo Text::_($chaveIdioma . '_DESC'); ?> · <?php echo $e($displayData['periodo']); ?>
		</span>

		<?php echo LayoutHelper::render('grafico.sparkline', ['valores' => array_values($indicador->serie->preenchida()->valores())], __DIR__); ?>

		<span class="ccd-card__acao">
			<span class="ccd-card__acao-abrir"><?php echo Text::_('COM_CICCSDASHBOARD_CARD_VER_DETALHES'); ?></span>
			<span class="ccd-card__acao-fechar"><?php echo Text::_('COM_CICCSDASHBOARD_CARD_OCULTAR_DETALHES'); ?></span>
			<span class="ccd-card__seta" aria-hidden="true">→</span>
		</span>
	</button>
</div>
