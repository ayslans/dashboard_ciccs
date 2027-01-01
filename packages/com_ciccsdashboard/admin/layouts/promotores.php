<?php

/**
 * Menu de promotores de "Eventos realizados": lista com busca e ordenação à esquerda e a ficha do promotor
 * escolhido à direita (eventos, pessoas, horas, médias, participação, tipos de ação e período).
 * Sem JavaScript, a busca some e todas as fichas ficam visíveis em sequência.
 *
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\ResumoPromotor;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Helper\FormatoHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/** @var array{promotores: list<ResumoPromotor>, totalEventos: int, id: string} $displayData */
$promotores = $displayData['promotores'];
$total = $displayData['totalEventos'];
$id = $displayData['id'];
$e = static fn (string $texto): string => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');

if ($promotores === []) {
    echo '<p class="ccd-vazio">' . Text::_('COM_CICCSDASHBOARD_GRAFICO_SEM_DADOS') . '</p>';

    return;
}

$maisEventos = max(array_map(static fn (ResumoPromotor $resumo): int => $resumo->eventos, $promotores));
?>
<div class="ccd-promotores" data-ccd-promotores>
	<div class="ccd-promotores__menu">
		<div class="ccd-promotores__controles">
			<div class="ccd-promotores__campo">
				<label for="<?php echo $e($id); ?>-busca"><?php echo Text::_('COM_CICCSDASHBOARD_PROMOTORES_BUSCA'); ?></label>
				<input type="search" id="<?php echo $e($id); ?>-busca" autocomplete="off"
					placeholder="<?php echo $e(Text::_('COM_CICCSDASHBOARD_PROMOTORES_BUSCA_HINT')); ?>"
					aria-controls="<?php echo $e($id); ?>-lista" data-ccd-promotores-busca>
			</div>
			<div class="ccd-promotores__campo">
				<label for="<?php echo $e($id); ?>-ordem"><?php echo Text::_('COM_CICCSDASHBOARD_PROMOTORES_ORDEM'); ?></label>
				<select id="<?php echo $e($id); ?>-ordem" aria-controls="<?php echo $e($id); ?>-lista" data-ccd-promotores-ordem>
					<option value="eventos"><?php echo Text::_('COM_CICCSDASHBOARD_PROMOTORES_ORDEM_EVENTOS'); ?></option>
					<option value="pessoas"><?php echo Text::_('COM_CICCSDASHBOARD_PROMOTORES_ORDEM_PESSOAS'); ?></option>
					<option value="horas"><?php echo Text::_('COM_CICCSDASHBOARD_PROMOTORES_ORDEM_HORAS'); ?></option>
					<option value="nome"><?php echo Text::_('COM_CICCSDASHBOARD_PROMOTORES_ORDEM_NOME'); ?></option>
				</select>
			</div>
		</div>

		<ul class="ccd-promotores__lista" id="<?php echo $e($id); ?>-lista"
			aria-label="<?php echo $e(Text::sprintf('COM_CICCSDASHBOARD_PROMOTORES_LISTA', count($promotores))); ?>">
			<?php foreach ($promotores as $indice => $resumo) : ?>
				<li data-nome="<?php echo $e($resumo->promotor); ?>" data-eventos="<?php echo $resumo->eventos; ?>"
					data-pessoas="<?php echo $resumo->pessoas; ?>" data-horas="<?php printf('%.2F', $resumo->horas); ?>">
					<button type="button" class="ccd-promotores__item" data-ccd-promotor
						aria-controls="<?php echo $e($id . '-p' . $indice); ?>"
						aria-pressed="<?php echo $indice === 0 ? 'true' : 'false'; ?>">
						<span class="ccd-promotores__nome"><?php echo $e($resumo->promotor); ?></span>
						<span class="ccd-promotores__qtd">
							<?php echo Text::plural('COM_CICCSDASHBOARD_PROMOTORES_N_EVENTOS', $resumo->eventos); ?>
						</span>
						<span class="ccd-promotores__barra" aria-hidden="true">
							<span style="width: <?php printf('%.1F', $resumo->eventos / $maisEventos * 100); ?>%"></span>
						</span>
					</button>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="ccd-promotores__vazio" role="status" hidden data-ccd-promotores-vazio>
			<?php echo Text::_('COM_CICCSDASHBOARD_PROMOTORES_NENHUM'); ?>
		</p>
	</div>

	<div class="ccd-promotores__fichas" aria-live="polite">
		<?php foreach ($promotores as $indice => $resumo) : ?>
			<?php $fichaId = $id . '-p' . $indice; ?>
			<section class="ccd-promotor" id="<?php echo $e($fichaId); ?>" aria-labelledby="<?php echo $e($fichaId); ?>-titulo"
				data-ccd-promotor-ficha>
				<h3 class="ccd-promotor__titulo" id="<?php echo $e($fichaId); ?>-titulo"><?php echo $e($resumo->promotor); ?></h3>
				<p class="ccd-promotor__periodo">
					<?php echo Text::sprintf(
                        $resumo->eventos === 1 ? 'COM_CICCSDASHBOARD_PROMOTOR_PERIODO_UNICO' : 'COM_CICCSDASHBOARD_PROMOTOR_PERIODO',
                        $e(FormatoHelper::data($resumo->primeiraAcao->format('Y-m-d'))),
                        $e(FormatoHelper::data($resumo->ultimaAcao->format('Y-m-d')))
                    ); ?>
				</p>

				<dl class="ccd-metricas">
					<div class="ccd-metricas__item">
						<dt><?php echo Text::_('COM_CICCSDASHBOARD_METRICA_EVENTOS'); ?></dt>
						<dd><?php echo FormatoHelper::numero($resumo->eventos); ?></dd>
					</div>
					<div class="ccd-metricas__item">
						<dt><?php echo Text::_('COM_CICCSDASHBOARD_METRICA_PESSOAS'); ?></dt>
						<dd><?php echo FormatoHelper::numero($resumo->pessoas); ?></dd>
					</div>
					<div class="ccd-metricas__item">
						<dt><?php echo Text::_('COM_CICCSDASHBOARD_METRICA_HORAS'); ?></dt>
						<dd><?php echo $e(FormatoHelper::horas($resumo->horas)); ?></dd>
					</div>
					<div class="ccd-metricas__item">
						<dt><?php echo Text::_('COM_CICCSDASHBOARD_METRICA_MEDIA'); ?></dt>
						<dd><?php echo FormatoHelper::numero($resumo->mediaPublico(), 1); ?></dd>
					</div>
					<div class="ccd-metricas__item">
						<dt><?php echo Text::_('COM_CICCSDASHBOARD_METRICA_MEDIA_HORAS'); ?></dt>
						<dd><?php echo FormatoHelper::numero($resumo->mediaHoras(), 1); ?></dd>
					</div>
					<div class="ccd-metricas__item">
						<dt><?php echo Text::_('COM_CICCSDASHBOARD_METRICA_PARTICIPACAO'); ?></dt>
						<dd><?php echo FormatoHelper::numero($resumo->participacao($total), 1); ?>%</dd>
					</div>
				</dl>

				<h4 class="ccd-promotor__subtitulo"><?php echo Text::_('COM_CICCSDASHBOARD_PROMOTOR_TIPOS'); ?></h4>
				<?php echo LayoutHelper::render('grafico.ranking', [
                    'parcelas' => $resumo->porTipo,
                    'total'    => $resumo->eventos,
                    'rotulo'   => [FormatoHelper::class, 'tipo'],
                ], __DIR__); ?>
			</section>
		<?php endforeach; ?>
	</div>
</div>
