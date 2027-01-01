<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Administrator\Helper;

use Joomla\CMS\Language\Text;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/** Formatação pt-BR usada pelo painel, pelas listas e pelos campos (um lugar só para número, data e mês). */
final class FormatoHelper
{
    public static function numero(int|float $valor, int $decimais = 0): string
    {
        return number_format((float) $valor, $decimais, ',', '.');
    }

    /** Carga horária sem casas decimais desnecessárias: 2 → "2", 1.5 → "1,5", 0.25 → "0,25". */
    public static function horas(int|float $valor): string
    {
        return rtrim(rtrim(self::numero($valor, 2), '0'), ',');
    }

    /** "2025-01-15" → "15/01/2025". */
    public static function data(string $data): string
    {
        $data = \DateTimeImmutable::createFromFormat('!Y-m-d', substr($data, 0, 10));

        return $data === false ? '' : $data->format('d/m/Y');
    }

    /** "2025-03" → "mar/25" (abreviação do mês vinda do arquivo de idioma). */
    public static function mesCurto(string $anoMes): string
    {
        [$ano, $mes] = explode('-', $anoMes);

        return Text::_('COM_CICCSDASHBOARD_MES_CURTO_' . $mes) . '/' . substr($ano, 2);
    }

    /** "2025-03" → "Março de 2025". */
    public static function mesLongo(string $anoMes): string
    {
        [$ano, $mes] = explode('-', $anoMes);

        return Text::sprintf('COM_CICCSDASHBOARD_MES_DE_ANO', Text::_('COM_CICCSDASHBOARD_MES_LONGO_' . $mes), $ano);
    }

    /** "RODADA DE NEGÓCIO" → "Rodada de negócio"; "OUTROS" → "Outros". */
    public static function tipo(string $tipo): string
    {
        $minusculo = mb_strtolower($tipo, 'UTF-8');

        return mb_strtoupper(mb_substr($minusculo, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($minusculo, 1, null, 'UTF-8');
    }
}
