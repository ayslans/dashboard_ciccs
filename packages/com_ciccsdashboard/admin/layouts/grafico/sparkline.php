<?php

/**
 * Minigráfico de tendência do card (decorativo: o valor e o detalhamento trazem os números).
 *
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/** @var array{valores: list<int>} $displayData */
$valores = $displayData['valores'];

if (\count($valores) < 2) {
    echo '<span class="ccd-card__spark ccd-card__spark--vazio" aria-hidden="true"></span>';

    return;
}

$maximo = max(max($valores), 1);
$ultimo = \count($valores) - 1;
$pontos = [];

foreach ($valores as $indice => $valor) {
    $pontos[] = sprintf('%.2F,%.2F', $indice / $ultimo * 100, 30 - $valor / $maximo * 26);
}

$linha = implode(' ', $pontos);
?>
<svg class="ccd-card__spark" viewBox="0 0 100 32" preserveAspectRatio="none" aria-hidden="true" focusable="false">
	<polygon class="ccd-card__spark-area" points="0,32 <?php echo $linha; ?> 100,32"></polygon>
	<polyline class="ccd-card__spark-linha" points="<?php echo $linha; ?>"></polyline>
</svg>
