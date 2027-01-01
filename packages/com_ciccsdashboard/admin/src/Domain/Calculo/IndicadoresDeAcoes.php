<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Calculo;

use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Acao;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Indicador;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Parcela;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\ResumoPromotor;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\SerieMensal;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Os três cards que saem do cadastro de ações (todos os tipos contam, inclusive "Outros"):
 * - Eventos agendados: ações com data de hoje em diante;
 * - Eventos realizados: ações com data já passada, com a ficha de cada promotor;
 * - Pessoas atendidas: público das ações realizadas.
 * O dia de referência é parâmetro (sem relógio escondido), para o cálculo ser determinístico.
 */
final readonly class IndicadoresDeAcoes
{
    public const DETALHE_POR_TIPO = 'por_tipo';
    public const DETALHE_POR_PROMOTOR = 'por_promotor';

    /** Quantos promotores aparecem no ranking de Pessoas atendidas; os demais só entram no total. */
    public const LIMITE_PROMOTORES = 8;

    public function __construct(private \DateTimeImmutable $hoje)
    {
    }

    /** @param list<Acao> $acoes */
    public function eventosAgendados(array $acoes, ?int $ano): Indicador
    {
        $agendadas = array_values(array_filter($this->doPeriodo($acoes, $ano), fn (Acao $acao): bool => $acao->ehAgendada($this->hoje)));

        return $this->contagem(Indicador::EVENTOS_AGENDADOS, $agendadas);
    }

    /**
     * Eventos realizados, com as métricas do período e a ficha de cada promotor (menu de promotores).
     *
     * @param list<Acao> $acoes
     */
    public function eventosRealizados(array $acoes, ?int $ano): Indicador
    {
        $realizadas = $this->realizadas($this->doPeriodo($acoes, $ano));
        $contagem = $this->contagem(Indicador::EVENTOS_REALIZADOS, $realizadas);
        $promotores = $this->resumosPorPromotor($realizadas);
        $pessoas = $this->somarPublico($realizadas);

        return new Indicador(
            $contagem->chave,
            $contagem->serie,
            $contagem->detalhamentos,
            [
                'pessoas'       => $pessoas,
                'media_publico' => $this->media($pessoas, \count($realizadas)),
                'carga_horaria' => $this->somarHoras($realizadas),
                'promotores'    => \count($promotores),
            ],
            true,
            $promotores,
        );
    }

    /** @param list<Acao> $acoes */
    public function pessoasAtendidas(array $acoes, ?int $ano): Indicador
    {
        $realizadas = $this->realizadas($this->doPeriodo($acoes, $ano));
        $publico = static fn (Acao $acao): int => $acao->publico;
        $porPromotor = $this->ranking($this->somar($realizadas, static fn (Acao $acao): string => $acao->promotor, $publico));

        return new Indicador(
            Indicador::PESSOAS_ATENDIDAS,
            new SerieMensal($this->somar($realizadas, static fn (Acao $acao): string => $acao->anoMes(), $publico)),
            [
                self::DETALHE_POR_TIPO     => $this->ranking($this->somar($realizadas, static fn (Acao $acao): string => $acao->tipo, $publico)),
                self::DETALHE_POR_PROMOTOR => \array_slice($porPromotor, 0, self::LIMITE_PROMOTORES),
            ],
            [
                'acoes'         => \count($realizadas),
                'media_publico' => $this->media($this->somarPublico($realizadas), \count($realizadas)),
                'carga_horaria' => $this->somarHoras($realizadas),
                'promotores'    => \count($porPromotor),
            ],
        );
    }

    /**
     * @param  list<Acao>  $realizadas  Já filtradas: período e realizadas
     *
     * @return list<ResumoPromotor>  Mais eventos primeiro; empate por mais pessoas e, depois, pelo nome
     */
    private function resumosPorPromotor(array $realizadas): array
    {
        $grupos = [];

        foreach ($realizadas as $acao) {
            $grupos[$acao->promotor][] = $acao;
        }

        $resumos = [];

        foreach ($grupos as $promotor => $doPromotor) {
            $datas = array_map(static fn (Acao $acao): \DateTimeImmutable => $acao->data, $doPromotor);
            $resumos[] = new ResumoPromotor(
                (string) $promotor,
                \count($doPromotor),
                $this->somarPublico($doPromotor),
                $this->somarHoras($doPromotor),
                $this->ranking($this->somar($doPromotor, static fn (Acao $acao): string => $acao->tipo, static fn (Acao $acao): int => 1)),
                min($datas),
                max($datas),
            );
        }

        usort(
            $resumos,
            static fn (ResumoPromotor $a, ResumoPromotor $b): int => [$b->eventos, $b->pessoas, $a->promotor] <=> [$a->eventos, $a->pessoas, $b->promotor]
        );

        return $resumos;
    }

    /**
     * @param  list<Acao>  $acoes
     *
     * @return list<Acao>
     */
    private function doPeriodo(array $acoes, ?int $ano): array
    {
        return array_values(array_filter($acoes, static fn (Acao $acao): bool => $ano === null || $acao->ano() === $ano));
    }

    /**
     * @param  list<Acao>  $acoes
     *
     * @return list<Acao>
     */
    private function realizadas(array $acoes): array
    {
        return array_values(array_filter($acoes, fn (Acao $acao): bool => !$acao->ehAgendada($this->hoje)));
    }

    /** @param list<Acao> $acoes */
    private function contagem(string $chave, array $acoes): Indicador
    {
        $um = static fn (Acao $acao): int => 1;

        return new Indicador(
            $chave,
            new SerieMensal($this->somar($acoes, static fn (Acao $acao): string => $acao->anoMes(), $um)),
            [self::DETALHE_POR_TIPO => $this->ranking($this->somar($acoes, static fn (Acao $acao): string => $acao->tipo, $um))],
        );
    }

    /** @param list<Acao> $acoes */
    private function somarPublico(array $acoes): int
    {
        return array_sum(array_map(static fn (Acao $acao): int => $acao->publico, $acoes));
    }

    /** @param list<Acao> $acoes */
    private function somarHoras(array $acoes): float
    {
        return round(array_sum(array_map(static fn (Acao $acao): float => $acao->cargaHoraria, $acoes)), 2);
    }

    private function media(int $soma, int $quantidade): float
    {
        return $quantidade === 0 ? 0.0 : round($soma / $quantidade, 1);
    }

    /**
     * @param  list<Acao>              $acoes
     * @param  callable(Acao): string  $grupo
     * @param  callable(Acao): int     $valor
     *
     * @return array<array-key, int>  Atenção: um grupo "123" vira chave inteira no PHP (ranking() converte de volta)
     */
    private function somar(array $acoes, callable $grupo, callable $valor): array
    {
        $somas = [];

        foreach ($acoes as $acao) {
            $chave = $grupo($acao);
            $somas[$chave] = ($somas[$chave] ?? 0) + $valor($acao);
        }

        return $somas;
    }

    /**
     * @param  array<array-key, int>  $somas
     *
     * @return list<Parcela>  Do maior para o menor; empate em ordem alfabética
     */
    private function ranking(array $somas): array
    {
        $parcelas = [];

        foreach ($somas as $rotulo => $valor) {
            $parcelas[] = new Parcela((string) $rotulo, $valor);
        }

        usort($parcelas, static fn (Parcela $a, Parcela $b): int => [$b->valor, $a->rotulo] <=> [$a->valor, $b->rotulo]);

        return $parcelas;
    }
}
