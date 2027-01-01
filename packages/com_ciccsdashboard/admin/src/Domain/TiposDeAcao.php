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
 * Os tipos de ação: as nove categorias da planilha (aba LEIA-ME: "grafia unificada nas nove categorias
 * da aba RESUMO"), na ordem de frequência. Fonte única da lista do formulário, dos filtros e da validação.
 *
 * A categoria que a planilha chama de "ZERO" é "Outros" aqui e conta nos totais como as demais
 * (decisão do produto: a LEIA-ME deixava a inclusão "a definir").
 */
final class TiposDeAcao
{
    public const OUTROS = 'OUTROS';

    public const TODOS = [
        'TREINAMENTO',
        'WORKSHOP',
        'PALESTRA',
        'REUNIÃO',
        'MENTORIA',
        'VISITA',
        'CONSULTORIA',
        'RODADA DE NEGÓCIO',
        self::OUTROS,
    ];

    /** Nomes da planilha que mudaram no cadastro. */
    private const DA_PLANILHA = ['ZERO' => self::OUTROS];

    public static function existe(string $tipo): bool
    {
        return \in_array($tipo, self::TODOS, true);
    }

    /** Tipo como está na planilha ("ZERO") → tipo do cadastro ("OUTROS"); os demais passam iguais. */
    public static function daPlanilha(string $tipo): string
    {
        return self::DA_PLANILHA[$tipo] ?? $tipo;
    }
}
