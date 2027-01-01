<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Administrator\Infrastructure\Planilha;

use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Acao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Uma linha da aba "AÇÕES PADRONIZADAS" com a procedência: Origem (ex.: "AÇÕES 2025 · linha 4", única
 * por linha, usada para importar sem duplicar) e Situação (Original, Corrigido ou Imputado).
 */
final readonly class LinhaPlanilha
{
    public function __construct(
        public Acao $acao,
        public string $origem,
        public string $situacao,
    ) {
    }
}
