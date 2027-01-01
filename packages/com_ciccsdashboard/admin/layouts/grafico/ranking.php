<?php

/**
 * Ranking em barras horizontais (lista ordenada: legível por leitor de tela sem o gráfico).
 *
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Parcela;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Helper\FormatoHelper;
use Joomla\CMS\Language\Text;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/** @var array{parcelas: list<Parcela>, total: int, rotulo?: callable(string): string|null} $displayData */
$parcelas = $displayData['parcelas'];
$rotular = $displayData['rotulo'] ?? null ?: static fn (string $rotulo): string => $rotulo;

if ($parcelas === []) {
    echo '<p class="ccd-vazio">' . Text::_('COM_CICCSDASHBOARD_GRAFICO_SEM_DADOS') . '</p>';

    return;
}

$maior = max(array_map(static fn (Parcela $parcela): int => $parcela->valor, $parcelas)) ?: 1;
$total = max($displayData['total'], 1);
?>
<ol class="ccd-ranking">
	<?php foreach ($parcelas as $parcela) : ?>
		<li class="ccd-ranking__item">
			<span class="ccd-ranking__rotulo"><?php echo htmlspecialchars($rotular($parcela->rotulo), ENT_QUOTES, 'UTF-8'); ?></span>
			<span class="ccd-ranking__barra" aria-hidden="true">
				<span style="width: <?php printf('%.1F', $parcela->valor / $maior * 100); ?>%"></span>
			</span>
			<span class="ccd-ranking__valor">
				<?php echo FormatoHelper::numero($parcela->valor); ?>
				<small>(<?php echo FormatoHelper::numero($parcela->valor / $total * 100, 1); ?>%)</small>
			</span>
		</li>
	<?php endforeach; ?>
</ol>
