<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Valores inteiros não negativos por mês (chave AAAA-MM), sempre em ordem cronológica.
 */
final readonly class SerieMensal
{
    /** @var array<string, int> */
    private array $valores;

    /**
     * @param  array<string, int>  $valores  Valor de cada mês, com a chave no formato AAAA-MM
     */
    public function __construct(array $valores)
    {
        foreach ($valores as $mes => $valor) {
            if (!\is_string($mes) || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mes)) {
                throw new \InvalidArgumentException(sprintf('Mês inválido na série: "%s" (esperado AAAA-MM).', $mes));
            }

            if (!\is_int($valor) || $valor < 0) {
                throw new \InvalidArgumentException(sprintf('Valor inválido para o mês %s: deve ser um inteiro não negativo.', $mes));
            }
        }

        ksort($valores, SORT_STRING);
        $this->valores = $valores;
    }

    public static function vazia(): self
    {
        return new self([]);
    }

    public function total(): int
    {
        return array_sum($this->valores);
    }

    /** Recorte da série num ano; com null, a série inteira. */
    public function doAno(?int $ano): self
    {
        if ($ano === null) {
            return $this;
        }

        $prefixo = sprintf('%04d-', $ano);

        return new self(array_filter(
            $this->valores,
            static fn (string $mes): bool => str_starts_with($mes, $prefixo),
            ARRAY_FILTER_USE_KEY
        ));
    }

    /** @return list<int> Anos com ao menos um mês na série, em ordem crescente */
    public function anos(): array
    {
        $anos = array_values(array_unique(array_map(
            static fn (string $mes): int => (int) substr($mes, 0, 4),
            array_keys($this->valores)
        )));
        sort($anos);

        return $anos;
    }

    /**
     * A mesma série com zero nos meses sem registro entre o primeiro e o último mês,
     * para gráficos não esconderem os meses vazios (nov/26 → jan/27 mostra dez/26 = 0).
     */
    public function preenchida(): self
    {
        if (\count($this->valores) < 2) {
            return $this;
        }

        $meses = array_keys($this->valores);
        $mes = new \DateTimeImmutable($meses[0] . '-01');
        $ultimo = new \DateTimeImmutable(end($meses) . '-01');
        $completa = [];

        for (; $mes <= $ultimo; $mes = $mes->modify('+1 month')) {
            $chave = $mes->format('Y-m');
            $completa[$chave] = $this->valores[$chave] ?? 0;
        }

        return new self($completa);
    }

    public function estaVazia(): bool
    {
        return $this->valores === [];
    }

    /** @return array<string, int> */
    public function valores(): array
    {
        return $this->valores;
    }
}
