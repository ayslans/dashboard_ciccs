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
 * Uma fatia de um detalhamento (ex.: o público de um tipo de ação ou de um promotor).
 */
final readonly class Parcela
{
    public function __construct(
        public string $rotulo,
        public int $valor,
    ) {
    }
}
