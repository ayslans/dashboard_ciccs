<?php

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Tests\Unit\Domain;

use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\SerieMensal;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SerieMensalTest extends TestCase
{
    public function testOrdenaOsMesesESomaOTotal(): void
    {
        $serie = new SerieMensal(['2026-02' => 5, '2025-12' => 3, '2026-01' => 2]);

        self::assertSame(['2025-12' => 3, '2026-01' => 2, '2026-02' => 5], $serie->valores());
        self::assertSame(10, $serie->total());
    }

    public function testRecortaPorAnoSemAlterarAOriginal(): void
    {
        $serie = new SerieMensal(['2025-12' => 3, '2026-01' => 2, '2026-02' => 5]);

        self::assertSame(['2026-01' => 2, '2026-02' => 5], $serie->doAno(2026)->valores());
        self::assertTrue($serie->doAno(2024)->estaVazia());
        self::assertSame($serie, $serie->doAno(null));
        self::assertSame(10, $serie->total());
    }

    public function testPreencheOsMesesVaziosEntreOPrimeiroEOUltimo(): void
    {
        $serie = new SerieMensal(['2026-11' => 2, '2027-01' => 1]);

        self::assertSame(['2026-11' => 2, '2026-12' => 0, '2027-01' => 1], $serie->preenchida()->valores());
        self::assertSame($serie->total(), $serie->preenchida()->total());
        self::assertSame(['2025-03' => 4], (new SerieMensal(['2025-03' => 4]))->preenchida()->valores());
    }

    public function testListaOsAnosEmOrdem(): void
    {
        self::assertSame([2025, 2026, 2027], (new SerieMensal(['2027-01' => 1, '2025-05' => 1, '2026-03' => 1]))->anos());
        self::assertSame([], SerieMensal::vazia()->anos());
    }

    /** @return iterable<string, array{array<mixed>}> */
    public static function seriesInvalidas(): iterable
    {
        yield 'mês 13' => [['2025-13' => 1]];
        yield 'formato errado' => [['01/2025' => 1]];
        yield 'valor negativo' => [['2025-01' => -1]];
        yield 'valor não inteiro' => [['2025-01' => 1.5]];
    }

    /** @param array<mixed> $valores */
    #[DataProvider('seriesInvalidas')]
    public function testRejeitaSerieInvalida(array $valores): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new SerieMensal($valores);
    }
}
