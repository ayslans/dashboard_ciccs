<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Administrator\Helper;

use Joomla\CMS\Factory;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/** "Hoje" no fuso do site (Configuração Global → Servidor → Fuso horário), um lugar só para painel e listas. */
final class CalendarioHelper
{
    public static function hoje(): \DateTimeImmutable
    {
        try {
            $fuso = new \DateTimeZone((string) Factory::getApplication()->get('offset', 'UTC') ?: 'UTC');
        } catch (\Exception) {
            $fuso = new \DateTimeZone('UTC');
        }

        return new \DateTimeImmutable('today', $fuso);
    }
}
