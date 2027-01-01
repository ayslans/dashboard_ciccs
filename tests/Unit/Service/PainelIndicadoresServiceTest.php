<?php

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Tests\Unit\Service;

use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Acao;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Calculo\IndicadoresDeAcoes;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Indicador;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Port\AcoesRepositoryInterface;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Port\SerieMensalFonteInterface;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\SerieMensal;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Service\PainelIndicadoresService;
use PHPUnit\Framework\TestCase;

final class PainelIndicadoresServiceTest extends TestCase
{
    private function acoes(?\RuntimeException $falha = null): AcoesRepositoryInterface
    {
        return new class ($falha) implements AcoesRepositoryInterface {
            public function __construct(private readonly ?\RuntimeException $falha)
            {
            }

            public function todas(): array
            {
                if ($this->falha !== null) {
                    throw $this->falha;
                }

                return [
                    new Acao(new \DateTimeImmutable('2025-06-10'), 'WORKSHOP', 'Oficina', 2, 30, 'CADEIA CRIATIVA'),
                    new Acao(new \DateTimeImmutable('2026-12-01'), 'PALESTRA', 'Palestra futura', 1, 0, 'SEBRAE'),
                ];
            }
        };
    }

    /** @param array<string, int> $valores */
    private function acessos(array $valores, bool $falha = false): SerieMensalFonteInterface
    {
        return new class ($valores, $falha) implements SerieMensalFonteInterface {
            /** @param array<string, int> $valores */
            public function __construct(private readonly array $valores, private readonly bool $falha)
            {
            }

            public function serie(): SerieMensal
            {
                return $this->falha ? throw new \RuntimeException('banco fora do ar') : new SerieMensal($this->valores);
            }
        };
    }

    private function servico(AcoesRepositoryInterface $acoes, SerieMensalFonteInterface $acessos): PainelIndicadoresService
    {
        return new PainelIndicadoresService($acoes, $acessos, new IndicadoresDeAcoes(new \DateTimeImmutable('2026-11-09')));
    }

    public function testMontaOsQuatroCardsNaOrdemDoPainel(): void
    {
        $painel = $this->servico($this->acoes(), $this->acessos(['2025-06' => 900, '2027-01' => 100]))->montar(null);

        self::assertSame(
            [Indicador::EVENTOS_AGENDADOS, Indicador::EVENTOS_REALIZADOS, Indicador::PESSOAS_ATENDIDAS, Indicador::ACESSOS_SITE],
            array_map(static fn (Indicador $i): string => $i->chave, $painel->indicadores)
        );
        self::assertSame([1, 1, 30, 1000], array_map(static fn (Indicador $i): int => $i->total(), $painel->indicadores));
        self::assertSame([2025, 2026, 2027], $painel->anosDisponiveis);
        self::assertNull($painel->ano);
    }

    public function testFiltraPeloAnoEIgnoraAnoSemDados(): void
    {
        $servico = $this->servico($this->acoes(), $this->acessos(['2025-06' => 900]));

        self::assertSame([0, 1, 30, 900], array_map(static fn (Indicador $i): int => $i->total(), $servico->montar(2025)->indicadores));
        self::assertNull($servico->montar(1999)->ano);
    }

    /**
     * Dado o cadastro, Quando escolho o promotor SEBRAE, Então os três cards de ações mostram só o que é dele,
     * os acessos ao site não mudam e as opções dos filtros continuam todas disponíveis.
     */
    public function testFiltraPeloPromotorSemEsconderAsOpcoes(): void
    {
        $painel = $this->servico($this->acoes(), $this->acessos(['2025-06' => 900]))->montar(null, 'SEBRAE');

        self::assertSame('SEBRAE', $painel->promotor);
        self::assertSame([1, 0, 0, 900], array_map(static fn (Indicador $i): int => $i->total(), $painel->indicadores));
        self::assertSame(['CADEIA CRIATIVA', 'SEBRAE'], $painel->promotoresDisponiveis);
        self::assertSame([2025, 2026], $painel->anosDisponiveis);
    }

    public function testPromotorForaDoCadastroViraTodos(): void
    {
        $painel = $this->servico($this->acoes(), $this->acessos([]))->montar(null, 'NÃO EXISTE');

        self::assertNull($painel->promotor);
        self::assertSame([1, 1, 30, 0], array_map(static fn (Indicador $i): int => $i->total(), $painel->indicadores));
    }

    public function testListaDePromotoresEmOrdemAlfabeticaDoPortugues(): void
    {
        $acoes = new class () implements AcoesRepositoryInterface {
            public function todas(): array
            {
                return array_map(
                    static fn (string $promotor): Acao => new Acao(new \DateTimeImmutable('2025-01-01'), 'VISITA', 'Visita', 1, 1, $promotor),
                    ['ZETA', 'ÁGUA VIVA', 'BETA', 'ZETA']
                );
            }
        };

        $painel = $this->servico($acoes, $this->acessos([]))->montar(null);

        self::assertSame(['ÁGUA VIVA', 'BETA', 'ZETA'], $painel->promotoresDisponiveis);
    }

    public function testFalhaNasAcoesNaoDerrubaOsAcessos(): void
    {
        $painel = $this->servico($this->acoes(new \RuntimeException('tabela ausente')), $this->acessos(['2026-10' => 50]))->montar(null);

        self::assertSame([false, false, false, true], array_map(static fn (Indicador $i): bool => $i->disponivel, $painel->indicadores));
        self::assertSame(50, $painel->indicadores[3]->total());
        self::assertTrue($painel->temIndisponivel());
    }

    public function testFalhaNosAcessosNaoDerrubaAsAcoes(): void
    {
        $painel = $this->servico($this->acoes(), $this->acessos([], true))->montar(null);

        self::assertSame([true, true, true, false], array_map(static fn (Indicador $i): bool => $i->disponivel, $painel->indicadores));
    }
}
