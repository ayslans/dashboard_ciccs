<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Administrator\Infrastructure\Planilha;

use Joomla\Database\DatabaseInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Carrega no cadastro de ações as linhas da planilha que ainda não estão lá. Idempotente: a coluna
 * Origem é única (índice idx_origem), então importar de novo não duplica nem altera o que já foi
 * importado ou editado no formulário. Tudo numa transação: ou entra a planilha inteira, ou nada.
 */
final class ImportadorPlanilha
{
    private const TABELA = '#__ciccsdashboard_acoes';

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly PlanilhaAcoesRepository $planilha,
    ) {
    }

    /**
     * @param  int  $usuarioId  Quem importou (vai em created_by)
     *
     * @return array{inseridas: int, existentes: int, ignoradas: int}
     *
     * @throws PlanilhaInvalidaException  Planilha ausente ou fora do formato
     * @throws \RuntimeException          Falha de banco (a transação é desfeita)
     */
    public function importar(int $usuarioId, \DateTimeImmutable $agora): array
    {
        $linhas = $this->planilha->linhas();
        $jaImportadas = array_flip($this->origensExistentes());
        $inseridas = 0;

        $this->db->transactionStart();

        try {
            foreach ($linhas as $linha) {
                if (isset($jaImportadas[$linha->origem])) {
                    continue;
                }

                $registro = (object) [
                    'data'          => $linha->acao->data->format('Y-m-d'),
                    'tipo'          => $linha->acao->tipo,
                    'evento'        => mb_substr($linha->acao->evento, 0, 255),
                    'carga_horaria' => $linha->acao->cargaHoraria,
                    'publico'       => $linha->acao->publico,
                    'promotor'      => mb_substr($linha->acao->promotor, 0, 150),
                    'situacao'      => mb_substr($linha->situacao, 0, 20),
                    'origem'        => mb_substr($linha->origem, 0, 100),
                    'state'         => 1,
                    'created'       => $agora->format('Y-m-d H:i:s'),
                    'created_by'    => $usuarioId,
                ];
                $this->db->insertObject(self::TABELA, $registro);
                $jaImportadas[$linha->origem] = true;
                $inseridas++;
            }

            $this->db->transactionCommit();
        } catch (\Throwable $erro) {
            $this->db->transactionRollback();

            throw new \RuntimeException('A importação foi desfeita: ' . $erro->getMessage(), 0, $erro);
        }

        return [
            'inseridas'  => $inseridas,
            'existentes' => \count($linhas) - $inseridas,
            'ignoradas'  => $this->planilha->linhasIgnoradas(),
        ];
    }

    /** @return list<string> */
    private function origensExistentes(): array
    {
        $db = $this->db;
        $consulta = $db->getQuery(true)
            ->select($db->quoteName('origem'))
            ->from($db->quoteName(self::TABELA))
            ->where($db->quoteName('origem') . ' IS NOT NULL');

        return array_map('strval', $db->setQuery($consulta)->loadColumn() ?: []);
    }
}
