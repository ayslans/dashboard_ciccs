<?php

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Tests\Contract;

use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Calculo\IndicadoresDeAcoes;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\TiposDeAcao;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Infrastructure\Planilha\LinhaPlanilha;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Infrastructure\Planilha\PlanilhaAcoesRepository;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Infrastructure\Planilha\XlsxLeitor;
use PHPUnit\Framework\TestCase;

/**
 * Teste de contrato com a planilha real em data/: importada para o cadastro, ela tem de produzir os
 * mesmos números que as fórmulas da aba LEIA-ME. Se a planilha for atualizada, confira a LEIA-ME e
 * atualize os valores esperados: uma divergência indica mudança de estrutura ou de critério.
 */
final class PlanilhaAcoesPadronizadasTest extends TestCase
{
    private const PLANILHA = __DIR__ . '/../../data/CADEIA CRIATIVA - AÇÕES PADRONIZADAS.xlsx';

    private PlanilhaAcoesRepository $planilha;

    protected function setUp(): void
    {
        if (!is_file(self::PLANILHA)) {
            self::markTestSkipped('Planilha real ausente em data/.');
        }

        $this->planilha = new PlanilhaAcoesRepository(new XlsxLeitor(), self::PLANILHA);
    }

    public function testBateComAsFormulasDaAbaLeiaMe(): void
    {
        $acoes = $this->planilha->todas();
        // Todas as ações da planilha são até out/2026: com "hoje" depois disso, todas estão realizadas
        $indicadores = new IndicadoresDeAcoes(new \DateTimeImmutable('2026-11-09'));
        $pessoas = $indicadores->pessoasAtendidas($acoes, null);

        self::assertCount(671, $acoes, 'Registros padronizados');
        self::assertSame(0, $this->planilha->linhasIgnoradas());
        // "Outros" (o ZERO da planilha) conta nos totais: valem as fórmulas "com ZERO" da LEIA-ME
        self::assertSame(671, $indicadores->eventosRealizados($acoes, null)->total(), 'Registros padronizados');
        self::assertSame(0, $indicadores->eventosAgendados($acoes, null)->total());
        self::assertSame(18320, $pessoas->total(), 'Pessoas atendidas (com ZERO)');
    }

    public function testMenuDePromotoresFechaComOsTotaisDaPlanilha(): void
    {
        $realizados = (new IndicadoresDeAcoes(new \DateTimeImmutable('2026-11-09')))->eventosRealizados($this->planilha->todas(), null);
        $somar = static fn (string $campo): int|float => array_sum(array_map(static fn ($resumo) => $resumo->{$campo}, $realizados->promotores));

        self::assertSame(671, $somar('eventos'), 'a soma dos eventos por promotor fecha com os registros da planilha');
        self::assertSame(18320, $somar('pessoas'), 'e a das pessoas, com "Pessoas atendidas (com ZERO)"');
        self::assertEqualsWithDelta($realizados->metricas['carga_horaria'], $somar('horas'), 0.001);
        self::assertSame(\count($realizados->promotores), $realizados->metricas['promotores']);
    }

    public function testOFormularioAceitaTodasAsLinhasDaPlanilha(): void
    {
        $tipos = array_unique(array_map(static fn (LinhaPlanilha $linha): string => $linha->acao->tipo, $this->planilha->linhas()));

        self::assertEqualsCanonicalizing(TiposDeAcao::TODOS, array_values($tipos), 'Tipos de evento = as nove categorias');

        foreach ($this->planilha->linhas() as $linha) {
            self::assertLessThanOrEqual(255, mb_strlen($linha->acao->evento));
            self::assertLessThanOrEqual(150, mb_strlen($linha->acao->promotor));
            self::assertLessThanOrEqual(100, mb_strlen($linha->origem));
        }
    }

    public function testOrigemEUnicaPorLinhaParaImportarSemDuplicar(): void
    {
        $origens = array_map(static fn (LinhaPlanilha $linha): string => $linha->origem, $this->planilha->linhas());
        $situacoes = array_count_values(array_map(static fn (LinhaPlanilha $linha): string => $linha->situacao, $this->planilha->linhas()));

        self::assertSame(\count($origens), \count(array_unique($origens)));
        self::assertSame(['Corrigido' => 245, 'Imputado' => 2, 'Original' => 424], (static function (array $s): array {
            ksort($s);

            return $s;
        })($situacoes));
    }

    public function testDatasDoExcelViramDatasDoCalendario(): void
    {
        $primeira = $this->planilha->linhas()[0];

        // ID 1 da planilha: série 45672, registrada no log de correções como 15/01/2025
        self::assertSame('2025-01-15', $primeira->acao->data->format('Y-m-d'));
        self::assertSame('REUNIÃO', $primeira->acao->tipo);
        self::assertSame(31, $primeira->acao->publico);
        self::assertSame('AÇÕES 2025 · linha 4', $primeira->origem);
    }
}
