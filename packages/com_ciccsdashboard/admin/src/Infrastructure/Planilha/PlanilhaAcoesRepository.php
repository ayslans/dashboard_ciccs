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
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Port\AcoesRepositoryInterface;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\TiposDeAcao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ações lidas da aba "AÇÕES PADRONIZADAS" do arquivo "CADEIA CRIATIVA - AÇÕES PADRONIZADAS.xlsx".
 * As colunas são localizadas pelo nome do cabeçalho, não pela posição. Usado pela importação.
 */
final class PlanilhaAcoesRepository implements AcoesRepositoryInterface
{
    public const ABA = 'AÇÕES PADRONIZADAS';

    private const COLUNA_DATA = 'Data';
    private const COLUNA_TIPO = 'Tipo de evento';
    private const COLUNA_EVENTO = 'Evento';
    private const COLUNA_CARGA = 'Carga horária (h)';
    private const COLUNA_PUBLICO = 'Público';
    private const COLUNA_PROMOTOR = 'Promotor';
    private const COLUNA_SITUACAO = 'Situação';
    private const COLUNA_ORIGEM = 'Origem';

    /** Dia zero das datas do Excel (sistema 1900, já descontado o falso 29/02/1900). */
    private const EPOCA_EXCEL = '1899-12-30';

    /** @var list<LinhaPlanilha>|null */
    private ?array $linhas = null;

    private int $linhasIgnoradas = 0;

    public function __construct(
        private readonly XlsxLeitor $leitor,
        private readonly string $arquivo,
    ) {
    }

    public function todas(): array
    {
        return array_map(static fn (LinhaPlanilha $linha): Acao => $linha->acao, $this->linhas());
    }

    /**
     * @return list<LinhaPlanilha>
     *
     * @throws PlanilhaInvalidaException
     */
    public function linhas(): array
    {
        if ($this->linhas !== null) {
            return $this->linhas;
        }

        $registros = $this->leitor->lerAba($this->arquivo, self::ABA);

        if ($registros === []) {
            throw new PlanilhaInvalidaException(sprintf('A aba "%s" está vazia.', self::ABA));
        }

        $ausentes = array_diff(
            [
                self::COLUNA_DATA, self::COLUNA_TIPO, self::COLUNA_EVENTO, self::COLUNA_CARGA,
                self::COLUNA_PUBLICO, self::COLUNA_PROMOTOR, self::COLUNA_SITUACAO, self::COLUNA_ORIGEM,
            ],
            array_keys($registros[0])
        );

        if ($ausentes !== []) {
            throw new PlanilhaInvalidaException(sprintf('Colunas ausentes na aba "%s": %s.', self::ABA, implode(', ', $ausentes)));
        }

        $linhas = [];
        $this->linhasIgnoradas = 0;

        foreach ($registros as $registro) {
            $linha = $this->paraLinha($registro);

            if ($linha === null) {
                $this->linhasIgnoradas++;
                continue;
            }

            $linhas[] = $linha;
        }

        return $this->linhas = $linhas;
    }

    /** Linhas descartadas na última leitura por data, tipo, público ou carga horária inválidos. */
    public function linhasIgnoradas(): int
    {
        return $this->linhasIgnoradas;
    }

    /** @param array<string, string> $registro */
    private function paraLinha(array $registro): ?LinhaPlanilha
    {
        $data = $this->dataDoExcel($registro[self::COLUNA_DATA]);
        $publico = $this->numero($registro[self::COLUNA_PUBLICO]);
        $origem = trim($registro[self::COLUNA_ORIGEM]);

        if ($data === null || $publico === null || $origem === '') {
            return null;
        }

        $promotor = Acao::normalizarTexto($registro[self::COLUNA_PROMOTOR]);

        try {
            return new LinhaPlanilha(
                new Acao(
                    $data,
                    TiposDeAcao::daPlanilha(Acao::normalizarTexto($registro[self::COLUNA_TIPO])),
                    trim($registro[self::COLUNA_EVENTO]),
                    $this->numero($registro[self::COLUNA_CARGA]) ?? 0.0,
                    (int) round($publico),
                    $promotor !== '' ? $promotor : 'NÃO INFORMADO',
                ),
                $origem,
                trim($registro[self::COLUNA_SITUACAO]) ?: 'Original',
            );
        } catch (\InvalidArgumentException) {
            return null;
        }
    }

    private function dataDoExcel(string $valor): ?\DateTimeImmutable
    {
        $dias = $this->numero($valor);

        if ($dias === null || $dias < 1) {
            return null;
        }

        return (new \DateTimeImmutable(self::EPOCA_EXCEL, new \DateTimeZone('UTC')))
            ->modify(sprintf('+%d days', (int) floor($dias)));
    }

    private function numero(string $valor): ?float
    {
        $valor = trim($valor);

        return is_numeric($valor) ? (float) $valor : null;
    }
}
