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
 * Um indicador do painel já recortado no período escolhido. Sem textos: a apresentação
 * traduz a chave, os detalhamentos e as métricas pelos arquivos de idioma.
 */
final readonly class Indicador
{
    public const EVENTOS_AGENDADOS = 'eventos_agendados';
    public const EVENTOS_REALIZADOS = 'eventos_realizados';
    public const PESSOAS_ATENDIDAS = 'pessoas_atendidas';
    public const ACESSOS_SITE = 'acessos_site';

    /**
     * @param  array<string, list<Parcela>>  $detalhamentos  Recortes extras (ex.: por tipo de ação)
     * @param  array<string, int|float>      $metricas       Números de apoio (ex.: ações consideradas)
     * @param  list<ResumoPromotor>          $promotores     Ficha de cada promotor (só em Eventos realizados)
     */
    public function __construct(
        public string $chave,
        public SerieMensal $serie,
        public array $detalhamentos = [],
        public array $metricas = [],
        public bool $disponivel = true,
        public array $promotores = [],
    ) {
    }

    /** Indicador cuja fonte falhou: o painel mostra o card como indisponível e segue com os demais. */
    public static function indisponivel(string $chave): self
    {
        return new self($chave, SerieMensal::vazia(), [], [], false);
    }

    public function total(): int
    {
        return $this->serie->total();
    }
}
