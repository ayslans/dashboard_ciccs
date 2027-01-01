<?php

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Tests\Unit\Domain;

use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Acao;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Calculo\IndicadoresDeAcoes;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Indicador;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Parcela;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\ResumoPromotor;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\TiposDeAcao;
use PHPUnit\Framework\TestCase;

/**
 * Dado o cadastro de ações e o dia 09/11/2026, Quando monto os cards, Então agendadas e realizadas se
 * separam pela data, todos os tipos contam (inclusive "Outros") e o público só conta depois que a ação aconteceu.
 */
final class IndicadoresDeAcoesTest extends TestCase
{
    private function indicadores(): IndicadoresDeAcoes
    {
        return new IndicadoresDeAcoes(new \DateTimeImmutable('2026-11-09'));
    }

    private function acao(string $data, string $tipo, int $publico, string $promotor = 'CADEIA CRIATIVA', float $carga = 2): Acao
    {
        return new Acao(new \DateTimeImmutable($data), $tipo, 'Ação de teste', $carga, $publico, $promotor);
    }

    /** @return list<Acao> */
    private function cadastro(): array
    {
        return [
            $this->acao('2025-01-15', 'REUNIÃO', 31, 'CADEIA CRIATIVA', 2),
            $this->acao('2025-01-20', 'VISITA', 22, 'PARCEIROS', 1.5),
            $this->acao('2026-02-03', 'TREINAMENTO', 19, 'PARCEIROS', 2),
            $this->acao('2026-02-10', TiposDeAcao::OUTROS, 40, 'EXTERNO', 0),
            $this->acao('2026-11-09', 'WORKSHOP', 50, 'SEBRAE', 8),             // hoje: agendada
            $this->acao('2026-12-01', 'PALESTRA', 0, 'CADEIA CRIATIVA', 3),     // futura
            $this->acao('2027-01-14', TiposDeAcao::OUTROS, 0, 'EXTERNO', 1),    // futura
        ];
    }

    /** @param list<ResumoPromotor> $resumos */
    private function nomes(array $resumos): array
    {
        return array_map(static fn (ResumoPromotor $resumo): string => $resumo->promotor, $resumos);
    }

    public function testEventosAgendadosSaoAsAcoesDeHojeEmDiante(): void
    {
        $indicador = $this->indicadores()->eventosAgendados($this->cadastro(), null);

        self::assertSame(Indicador::EVENTOS_AGENDADOS, $indicador->chave);
        self::assertSame(['2026-11' => 1, '2026-12' => 1, '2027-01' => 1], $indicador->serie->valores());
        self::assertEquals(
            [new Parcela('OUTROS', 1), new Parcela('PALESTRA', 1), new Parcela('WORKSHOP', 1)],
            $indicador->detalhamentos[IndicadoresDeAcoes::DETALHE_POR_TIPO]
        );
        self::assertSame([], $indicador->promotores);
    }

    public function testEventosRealizadosSaoAsAcoesPassadasInclusiveOutros(): void
    {
        $indicador = $this->indicadores()->eventosRealizados($this->cadastro(), null);

        self::assertSame(4, $indicador->total());
        self::assertSame(['2025-01' => 2, '2026-02' => 2], $indicador->serie->valores());
        self::assertSame(112, $indicador->metricas['pessoas']);
        self::assertSame(28.0, $indicador->metricas['media_publico']);
        self::assertSame(5.5, $indicador->metricas['carga_horaria']);
        self::assertSame(3, $indicador->metricas['promotores']);
    }

    /**
     * Dado o cadastro, Quando abro o menu de promotores de Eventos realizados, Então cada promotor traz
     * eventos, pessoas, horas, tipos e período, só com ações realizadas.
     */
    public function testMenuDePromotoresDosEventosRealizados(): void
    {
        $promotores = $this->indicadores()->eventosRealizados($this->cadastro(), null)->promotores;

        self::assertSame(['PARCEIROS', 'EXTERNO', 'CADEIA CRIATIVA'], $this->nomes($promotores), 'mais eventos; empate por mais pessoas');

        $parceiros = $promotores[0];
        self::assertSame(2, $parceiros->eventos);
        self::assertSame(41, $parceiros->pessoas);
        self::assertSame(3.5, $parceiros->horas);
        self::assertSame(20.5, $parceiros->mediaPublico());
        self::assertSame(1.8, $parceiros->mediaHoras());
        self::assertSame(50.0, $parceiros->participacao(4));
        self::assertEquals([new Parcela('TREINAMENTO', 1), new Parcela('VISITA', 1)], $parceiros->porTipo);
        self::assertSame('2025-01-20', $parceiros->primeiraAcao->format('Y-m-d'));
        self::assertSame('2026-02-03', $parceiros->ultimaAcao->format('Y-m-d'));
    }

    public function testMenuDePromotoresSegueORecortePorAnoEIgnoraAgendadas(): void
    {
        $de2026 = $this->indicadores()->eventosRealizados($this->cadastro(), 2026)->promotores;

        self::assertSame(['EXTERNO', 'PARCEIROS'], $this->nomes($de2026), 'SEBRAE (hoje) e as futuras ficam fora');
        self::assertSame(19, $de2026[1]->pessoas);
    }

    public function testEmpateNoMenuDePromotoresDesempataPorPessoasEDepoisPeloNome(): void
    {
        $acoes = [
            $this->acao('2025-03-01', 'MENTORIA', 10, 'BETA'),
            $this->acao('2025-03-02', 'MENTORIA', 30, 'GAMA'),
            $this->acao('2025-03-03', 'MENTORIA', 10, 'ALFA'),
        ];

        self::assertSame(['GAMA', 'ALFA', 'BETA'], $this->nomes($this->indicadores()->eventosRealizados($acoes, null)->promotores));
    }

    public function testPessoasAtendidasSomamOPublicoDasRealizadas(): void
    {
        $indicador = $this->indicadores()->pessoasAtendidas($this->cadastro(), null);

        self::assertSame(112, $indicador->total(), '31 + 22 + 19 + 40; o workshop de hoje ainda não entra');
        self::assertSame(['2025-01' => 53, '2026-02' => 59], $indicador->serie->valores());
        self::assertSame(4, $indicador->metricas['acoes']);
        self::assertSame(28.0, $indicador->metricas['media_publico']);
        self::assertSame(5.5, $indicador->metricas['carga_horaria']);
        self::assertEquals(
            [new Parcela('PARCEIROS', 41), new Parcela('EXTERNO', 40), new Parcela('CADEIA CRIATIVA', 31)],
            $indicador->detalhamentos[IndicadoresDeAcoes::DETALHE_POR_PROMOTOR]
        );
        self::assertEquals(new Parcela('OUTROS', 40), $indicador->detalhamentos[IndicadoresDeAcoes::DETALHE_POR_TIPO][0]);
    }

    public function testRecortePorAno(): void
    {
        $indicadores = $this->indicadores();

        self::assertSame(53, $indicadores->pessoasAtendidas($this->cadastro(), 2025)->total());
        self::assertSame(2, $indicadores->eventosRealizados($this->cadastro(), 2026)->total());
        self::assertSame(1, $indicadores->eventosAgendados($this->cadastro(), 2027)->total(), '"Outros" também conta na agenda');
    }

    public function testLimitaORankingDePromotores(): void
    {
        $acoes = [];

        foreach (range(1, IndicadoresDeAcoes::LIMITE_PROMOTORES + 3) as $n) {
            $acoes[] = $this->acao('2025-05-01', 'MENTORIA', $n, 'PROMOTOR ' . $n);
        }

        $indicador = $this->indicadores()->pessoasAtendidas($acoes, null);

        self::assertCount(IndicadoresDeAcoes::LIMITE_PROMOTORES, $indicador->detalhamentos[IndicadoresDeAcoes::DETALHE_POR_PROMOTOR]);
        self::assertSame(IndicadoresDeAcoes::LIMITE_PROMOTORES + 3, $indicador->metricas['promotores']);
    }

    public function testPromotorNumericoContinuaTexto(): void
    {
        $indicador = $this->indicadores()->pessoasAtendidas([$this->acao('2025-05-01', 'MENTORIA', 5, '123')], null);

        self::assertSame('123', $indicador->detalhamentos[IndicadoresDeAcoes::DETALHE_POR_PROMOTOR][0]->rotulo);
    }

    public function testCadastroVazioDaZeroEmTudo(): void
    {
        $indicadores = $this->indicadores();

        self::assertSame(0, $indicadores->eventosAgendados([], null)->total());
        self::assertSame(0, $indicadores->eventosRealizados([], null)->total());
        self::assertSame(0.0, $indicadores->eventosRealizados([], null)->metricas['media_publico']);
        self::assertSame(0, $indicadores->pessoasAtendidas([], null)->total());
    }
}
