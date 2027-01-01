<?php

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Tests\Unit\Domain;

use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Acao;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\TiposDeAcao;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** As regras que o formulário, a importação e o painel compartilham. */
final class AcaoTest extends TestCase
{
    private function acao(string $data = '2026-11-09', string $tipo = 'WORKSHOP', string $evento = 'Oficina', float $carga = 2, int $publico = 10, string $promotor = 'SEBRAE'): Acao
    {
        return new Acao(new \DateTimeImmutable($data), $tipo, $evento, $carga, $publico, $promotor);
    }

    public function testAgendadaAteADataERealizadaDepois(): void
    {
        $hoje = new \DateTimeImmutable('2026-11-09 08:00', new \DateTimeZone('America/Fortaleza'));

        self::assertTrue($this->acao('2026-11-09')->ehAgendada($hoje), 'o próprio dia ainda é agendado');
        self::assertTrue($this->acao('2026-12-01')->ehAgendada($hoje));
        self::assertFalse($this->acao('2026-11-08')->ehAgendada($hoje));
    }

    public function testOsTiposSaoAsNoveCategoriasDaPlanilha(): void
    {
        self::assertCount(9, TiposDeAcao::TODOS);
        self::assertContains('RODADA DE NEGÓCIO', TiposDeAcao::TODOS);
        self::assertSame(TiposDeAcao::OUTROS, TiposDeAcao::daPlanilha('ZERO'));
        self::assertSame('WORKSHOP', TiposDeAcao::daPlanilha('WORKSHOP'));
    }

    public function testNormalizaComoAsFormasCanonicasDaPlanilha(): void
    {
        self::assertSame('CADEIA CRIATIVA', Acao::normalizarTexto("  Cadeia   criativa \n"));
        self::assertSame('REUNIÃO', Acao::normalizarTexto('reunião'));
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function acoesInvalidas(): iterable
    {
        yield 'tipo fora da lista' => [['tipo' => 'FESTA']];
        yield 'tipo em minúsculas (não normalizado)' => [['tipo' => 'workshop']];
        yield 'evento vazio' => [['evento' => '   ']];
        yield 'promotor vazio' => [['promotor' => '']];
        yield 'público negativo' => [['publico' => -1]];
        yield 'carga negativa' => [['carga' => -0.5]];
    }

    /** @param array<string, mixed> $campos */
    #[DataProvider('acoesInvalidas')]
    public function testRejeitaAcaoForaDasRegras(array $campos): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->acao(...$campos);
    }
}
