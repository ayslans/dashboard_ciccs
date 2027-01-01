<?php

/**
 * Gráfico de colunas por mês, em SVG gerado no servidor. Cada coluna traz o valor escrito e um <title>
 * (lido por leitores de tela e mostrado ao passar o mouse).
 *
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\SerieMensal;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Helper\FormatoHelper;
use Joomla\CMS\Language\Text;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/** @var array{serie: SerieMensal, titulo: string, id: string} $displayData */
$valores = $displayData['serie']->preenchida()->valores();
$e = static fn (string $texto): string => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');

if ($valores === []) {
    echo '<p class="ccd-vazio">' . Text::_('COM_CICCSDASHBOARD_GRAFICO_SEM_DADOS') . '</p>';

    return;
}

$quantidade = \count($valores);
$faixa = 40;
$largura = max($quantidade * $faixa, 320);
$faixa = $largura / $quantidade;
$altura = 240;
$topo = 22;
$base = $altura - 30;
$maximo = max(max($valores), 1);
$coluna = min($faixa * 0.62, 34);
?>
<figure class="ccd-colunas">
	<div class="ccd-colunas__rolagem">
		<svg class="ccd-colunas__svg" viewBox="0 0 <?php echo (int) $largura; ?> <?php echo $altura; ?>"
			style="min-width: <?php echo (int) ($quantidade * 30); ?>px; max-width: <?php echo (int) ($largura * 1.25); ?>px"
			role="img" aria-labelledby="<?php echo $e($displayData['id']); ?>-titulo">
			<title id="<?php echo $e($displayData['id']); ?>-titulo"><?php echo $e($displayData['titulo']); ?></title>
			<?php foreach ([0.25, 0.5, 0.75, 1] as $fracao) : ?>
				<line class="ccd-colunas__grade" x1="0" x2="<?php echo (int) $largura; ?>"
					y1="<?php printf('%.1F', $base - ($base - $topo) * $fracao); ?>"
					y2="<?php printf('%.1F', $base - ($base - $topo) * $fracao); ?>"></line>
			<?php endforeach; ?>
			<line class="ccd-colunas__eixo" x1="0" x2="<?php echo (int) $largura; ?>" y1="<?php echo $base; ?>" y2="<?php echo $base; ?>"></line>
			<?php $indice = 0; ?>
			<?php foreach ($valores as $mes => $valor) : ?>
				<?php
                $alturaColuna = ($base - $topo) * $valor / $maximo;
                $centro = $faixa * $indice + $faixa / 2;
                $indice++;
                ?>
				<g class="ccd-colunas__item">
					<title><?php echo $e(FormatoHelper::mesLongo($mes) . ': ' . FormatoHelper::numero($valor)); ?></title>
					<rect class="ccd-colunas__barra" rx="4"
						x="<?php printf('%.1F', $centro - $coluna / 2); ?>" y="<?php printf('%.1F', $base - $alturaColuna); ?>"
						width="<?php printf('%.1F', $coluna); ?>" height="<?php printf('%.1F', max($alturaColuna, 0)); ?>"></rect>
					<text class="ccd-colunas__valor" x="<?php printf('%.1F', $centro); ?>" y="<?php printf('%.1F', $base - $alturaColuna - 6); ?>"
						text-anchor="middle"><?php echo $e(FormatoHelper::numero($valor)); ?></text>
					<text class="ccd-colunas__mes" x="<?php printf('%.1F', $centro); ?>" y="<?php echo $base + 18; ?>"
						text-anchor="middle"><?php echo $e(FormatoHelper::mesCurto($mes)); ?></text>
				</g>
			<?php endforeach; ?>
		</svg>
	</div>
</figure>
