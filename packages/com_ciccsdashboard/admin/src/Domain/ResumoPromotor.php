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
 * O que um promotor realizou no período: eventos, pessoas atendidas, horas de atividade,
 * tipos de ação e a primeira e a última ação. Alimenta o menu de promotores de "Eventos realizados".
 */
final readonly class ResumoPromotor
{
    /**
     * @param  list<Parcela>  $porTipo  Eventos por tipo de ação, do mais frequente ao menos
     */
    public function __construct(
        public string $promotor,
        public int $eventos,
        public int $pessoas,
        public float $horas,
        public array $porTipo,
        public \DateTimeImmutable $primeiraAcao,
        public \DateTimeImmutable $ultimaAcao,
    ) {
        if ($eventos < 1) {
            throw new \InvalidArgumentException('Um promotor no resumo tem ao menos um evento realizado.');
        }

        if ($pessoas < 0 || $horas < 0) {
            throw new \InvalidArgumentException('Pessoas e horas não podem ser negativas.');
        }

        if ($ultimaAcao < $primeiraAcao) {
            throw new \InvalidArgumentException('A última ação não pode ser anterior à primeira.');
        }
    }

    public function mediaPublico(): float
    {
        return round($this->pessoas / $this->eventos, 1);
    }

    public function mediaHoras(): float
    {
        return round($this->horas / $this->eventos, 1);
    }

    /** Fatia (0 a 100) dos eventos realizados do período que são deste promotor. */
    public function participacao(int $totalEventos): float
    {
        return $totalEventos > 0 ? round($this->eventos / $totalEventos * 100, 1) : 0.0;
    }
}
