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
 * Uma ação do hub (evento, reunião, visita, treinamento...), com os campos da planilha "Ações padronizadas".
 * Valida as regras de negócio: é usada tanto no cadastro (formulário) quanto na importação e no painel.
 */
final readonly class Acao
{
    public function __construct(
        public \DateTimeImmutable $data,
        public string $tipo,
        public string $evento,
        public float $cargaHoraria,
        public int $publico,
        public string $promotor,
    ) {
        // Mensagens mostradas no formulário: curtas e dizendo o que fazer
        if (!TiposDeAcao::existe($tipo)) {
            throw new \InvalidArgumentException('Escolha um tipo de ação da lista.');
        }

        if (trim($evento) === '') {
            throw new \InvalidArgumentException('Dê um nome para a ação.');
        }

        if (trim($promotor) === '') {
            throw new \InvalidArgumentException('Conte quem promove a ação.');
        }

        if ($publico < 0) {
            throw new \InvalidArgumentException('O público precisa ser zero ou mais.');
        }

        if ($cargaHoraria < 0) {
            throw new \InvalidArgumentException('A duração precisa ser zero ou mais.');
        }
    }

    /**
     * Agendada enquanto a data não passou (a própria data de hoje ainda conta como agendada);
     * realizada a partir do dia seguinte. Compara só o dia, sem hora nem fuso.
     */
    public function ehAgendada(\DateTimeImmutable $hoje): bool
    {
        return $this->data->format('Y-m-d') >= $hoje->format('Y-m-d');
    }

    public function ano(): int
    {
        return (int) $this->data->format('Y');
    }

    /** Mês da ação no formato AAAA-MM, a chave usada pelas séries mensais. */
    public function anoMes(): string
    {
        return $this->data->format('Y-m');
    }

    /** Normalização do cadastro: tipo e promotor em maiúsculas, como as formas canônicas da planilha. */
    public static function normalizarTexto(string $texto): string
    {
        return mb_strtoupper(trim(preg_replace('/\s+/u', ' ', $texto) ?? ''), 'UTF-8');
    }
}
