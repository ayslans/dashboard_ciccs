<?php

/**
 * Detalhamento de um indicador: série por mês e, quando houver, recortes em abas.
 * Sem JavaScript, todas as seções ficam visíveis uma abaixo da outra.
 *
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Calculo\IndicadoresDeAcoes;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Indicador;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Helper\FormatoHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * @var array{indicador: Indicador, aparencia: array{cor: string, icone: string}, periodo: string, atalho?: string|null} $displayData
 */
$indicador = $displayData['indicador'];
$chaveIdioma = 'COM_CICCSDASHBOARD_INDICADOR_' . strtoupper($indicador->chave);
$id = 'ccd-detalhe-' . $indicador->chave;
$titulo = Text::_($chaveIdioma . '_TITULO');
$e = static fn (string $texto): string => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');

$abas = [];

// Eventos realizados: o menu de promotores é a primeira aba
if ($indicador->promotores !== []) {
    $abas['promotores'] = [
        'rotulo'   => Text::_('COM_CICCSDASHBOARD_ABA_PROMOTORES'),
        'conteudo' => LayoutHelper::render('promotores', [
            'promotores'   => $indicador->promotores,
            'totalEventos' => $indicador->total(),
            'id'           => $id . '-promotores',
        ], __DIR__),
    ];
}

$abas['mes'] = [
    'rotulo'   => Text::_('COM_CICCSDASHBOARD_ABA_POR_MES'),
    'conteudo' => LayoutHelper::render('grafico.colunas', [
        'serie'  => $indicador->serie,
        'titulo' => $titulo . ' · ' . Text::_('COM_CICCSDASHBOARD_ABA_POR_MES'),
        'id'     => $id . '-grafico',
    ], __DIR__),
];

foreach ($indicador->detalhamentos as $chave => $parcelas) {
    $abas[$chave] = [
        'rotulo'   => Text::_('COM_CICCSDASHBOARD_ABA_' . strtoupper($chave)),
        'conteudo' => LayoutHelper::render('grafico.ranking', [
            'parcelas' => $parcelas,
            'total'    => $indicador->total(),
            // Tipos com a mesma grafia da lista e do formulário ("Treinamento"); promotores como cadastrados
            'rotulo'   => $chave === IndicadoresDeAcoes::DETALHE_POR_TIPO ? [FormatoHelper::class, 'tipo'] : null,
        ], __DIR__),
    ];
}

$metricas = $indicador->metricas;

// Métricas de apoio que cada indicador pode trazer, na ordem de exibição: [chave de idioma, casas decimais]
$rotulosMetricas = [
    'acoes'         => ['COM_CICCSDASHBOARD_METRICA_ACOES', 0],
    'pessoas'       => ['COM_CICCSDASHBOARD_METRICA_PESSOAS', 0],
    'media_publico' => ['COM_CICCSDASHBOARD_METRICA_MEDIA', 1],
    'carga_horaria' => ['COM_CICCSDASHBOARD_METRICA_CARGA', 1],
    'promotores'    => ['COM_CICCSDASHBOARD_METRICA_PROMOTORES', 0],
];
$metricasVisiveis = array_intersect_key($rotulosMetricas, $metricas);
?>
<section id="<?php echo $e($id); ?>" class="ccd-detalhe ccd-acento--<?php echo $e($displayData['aparencia']['cor']); ?>"
	data-ccd-detalhe aria-labelledby="<?php echo $e($id); ?>-titulo">
	<header class="ccd-detalhe__cabeca">
		<div>
			<p class="ccd-eyebrow"><?php echo Text::_('COM_CICCSDASHBOARD_DETALHE_EYEBROW'); ?></p>
			<h2 id="<?php echo $e($id); ?>-titulo" class="ccd-detalhe__titulo">
				<?php echo $e($titulo); ?> <span class="ccd-detalhe__periodo">· <?php echo $e($displayData['periodo']); ?></span>
			</h2>
		</div>
		<div class="ccd-detalhe__convite">
			<p class="ccd-detalhe__dica"><?php echo Text::_($chaveIdioma . '_DICA'); ?></p>
			<?php if (!empty($displayData['atalho'])) : ?>
				<a class="ccd-btn ccd-btn--secundario ccd-btn--pequeno" href="<?php echo $e($displayData['atalho']); ?>">
					<?php echo Text::_($chaveIdioma . '_ATALHO'); ?> <span aria-hidden="true">→</span>
				</a>
			<?php endif; ?>
		</div>
	</header>

	<?php if (!$indicador->disponivel) : ?>
		<p class="ccd-vazio"><?php echo Text::_('COM_CICCSDASHBOARD_DETALHE_INDISPONIVEL'); ?></p>
	<?php else : ?>
		<?php if ($metricasVisiveis !== []) : ?>
			<dl class="ccd-metricas">
				<?php foreach ($metricasVisiveis as $chave => [$rotulo, $decimais]) : ?>
					<div class="ccd-metricas__item">
						<dt><?php echo Text::_($rotulo); ?></dt>
						<dd><?php echo FormatoHelper::numero($metricas[$chave], $decimais); ?></dd>
					</div>
				<?php endforeach; ?>
			</dl>
		<?php endif; ?>

		<?php if (\count($abas) === 1) : ?>
			<?php echo $abas['mes']['conteudo']; ?>
		<?php else : ?>
			<div class="ccd-abas" data-ccd-abas>
				<div class="ccd-abas__lista" role="tablist" aria-label="<?php echo $e(Text::_('COM_CICCSDASHBOARD_ABAS_ROTULO')); ?>">
					<?php $primeira = true; ?>
					<?php foreach ($abas as $chave => $aba) : ?>
						<button type="button" role="tab" class="ccd-abas__aba"
							id="<?php echo $e($id . '-aba-' . $chave); ?>"
							aria-controls="<?php echo $e($id . '-painel-' . $chave); ?>"
							aria-selected="<?php echo $primeira ? 'true' : 'false'; ?>"
							tabindex="<?php echo $primeira ? '0' : '-1'; ?>">
							<?php echo $e($aba['rotulo']); ?>
						</button>
						<?php $primeira = false; ?>
					<?php endforeach; ?>
				</div>
				<?php foreach ($abas as $chave => $aba) : ?>
					<div role="tabpanel" class="ccd-abas__painel"
						id="<?php echo $e($id . '-painel-' . $chave); ?>"
						aria-labelledby="<?php echo $e($id . '-aba-' . $chave); ?>">
						<h3 class="ccd-abas__titulo-sem-js"><?php echo $e($aba['rotulo']); ?></h3>
						<?php echo $aba['conteudo']; ?>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	<?php endif; ?>
</section>
