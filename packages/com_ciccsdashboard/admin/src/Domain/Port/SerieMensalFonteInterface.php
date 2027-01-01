<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Port;

use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\SerieMensal;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/** Fonte de um indicador que é só um valor por mês (hoje: acessos ao site, cadastrados no formulário). */
interface SerieMensalFonteInterface
{
    /**
     * @throws \RuntimeException  Quando a fonte não pode ser lida
     */
    public function serie(): SerieMensal;
}
