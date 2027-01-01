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
 * O painel montado para um recorte (ano e promotor): os indicadores na ordem de exibição e as opções
 * que se pode escolher nos filtros.
 */
final readonly class Painel
{
    /**
     * @param  list<Indicador>  $indicadores
     * @param  list<int>        $anosDisponiveis
     * @param  int|null         $ano                     Ano aplicado; null para todo o período
     * @param  list<string>     $promotoresDisponiveis   Em ordem alfabética
     * @param  string|null      $promotor                Promotor aplicado; null para todos
     */
    public function __construct(
        public array $indicadores,
        public array $anosDisponiveis,
        public ?int $ano,
        public array $promotoresDisponiveis = [],
        public ?string $promotor = null,
    ) {
    }

    public function temIndisponivel(): bool
    {
        foreach ($this->indicadores as $indicador) {
            if (!$indicador->disponivel) {
                return true;
            }
        }

        return false;
    }
}
