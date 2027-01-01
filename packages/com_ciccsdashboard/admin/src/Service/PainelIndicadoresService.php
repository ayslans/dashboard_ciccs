<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Administrator\Service;

use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Acao;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Calculo\IndicadoresDeAcoes;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Indicador;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Painel;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Port\AcoesRepositoryInterface;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Port\SerieMensalFonteInterface;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\SerieMensal;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Caso de uso: montar o painel de um recorte (ano e promotor) a partir do que foi cadastrado
 * (ações e acessos ao site). Se uma das fontes falha, os cards dela ficam indisponíveis e os outros seguem.
 */
final class PainelIndicadoresService
{
    public function __construct(
        private readonly AcoesRepositoryInterface $acoes,
        private readonly SerieMensalFonteInterface $acessosSite,
        private readonly IndicadoresDeAcoes $indicadores,
        private readonly LoggerInterface $logger = new NullLogger(),
    ) {
    }

    /**
     * @param  int|null     $anoSolicitado       Um ano sem dados vira "todo o período"
     * @param  string|null  $promotorSolicitado  Um promotor fora do cadastro vira "todos"
     */
    public function montar(?int $anoSolicitado, ?string $promotorSolicitado = null): Painel
    {
        $todas = $this->carregar('ações', fn (): array => $this->acoes->todas());
        $acessos = $this->carregar('acessos ao site', fn (): SerieMensal => $this->acessosSite->serie());

        // Anos e promotores vêm do cadastro inteiro: escolher um filtro nunca esconde as opções do outro
        $anos = $this->anosDisponiveis($todas ?? [], $acessos ?? SerieMensal::vazia());
        $promotores = $this->promotoresDisponiveis($todas ?? []);
        $ano = \in_array($anoSolicitado, $anos, true) ? $anoSolicitado : null;
        $promotor = \in_array($promotorSolicitado, $promotores, true) ? $promotorSolicitado : null;
        $acoes = $todas === null || $promotor === null
            ? $todas
            : array_values(array_filter($todas, static fn (Acao $acao): bool => $acao->promotor === $promotor));

        return new Painel(
            [
                $acoes === null ? Indicador::indisponivel(Indicador::EVENTOS_AGENDADOS) : $this->indicadores->eventosAgendados($acoes, $ano),
                $acoes === null ? Indicador::indisponivel(Indicador::EVENTOS_REALIZADOS) : $this->indicadores->eventosRealizados($acoes, $ano),
                $acoes === null ? Indicador::indisponivel(Indicador::PESSOAS_ATENDIDAS) : $this->indicadores->pessoasAtendidas($acoes, $ano),
                // Acessos são do site inteiro: não mudam com o promotor
                $acessos === null ? Indicador::indisponivel(Indicador::ACESSOS_SITE) : new Indicador(Indicador::ACESSOS_SITE, $acessos->doAno($ano)),
            ],
            $anos,
            $ano,
            $promotores,
            $promotor,
        );
    }

    /**
     * @template T
     *
     * @param  callable(): T  $leitura
     *
     * @return T|null  null quando a fonte falhou (o motivo vai para o log)
     */
    private function carregar(string $fonte, callable $leitura): mixed
    {
        try {
            return $leitura();
        } catch (\RuntimeException $erro) {
            $this->logger->error('Falha ao ler {fonte}: {mensagem}', ['fonte' => $fonte, 'mensagem' => $erro->getMessage()]);

            return null;
        }
    }

    /**
     * @param  list<Acao>  $acoes
     *
     * @return list<int>
     */
    private function anosDisponiveis(array $acoes, SerieMensal $acessos): array
    {
        $anos = array_values(array_unique([
            ...array_map(static fn (Acao $acao): int => $acao->ano(), $acoes),
            ...$acessos->anos(),
        ]));
        sort($anos);

        return $anos;
    }

    /**
     * @param  list<Acao>  $acoes
     *
     * @return list<string>  Ordem alfabética do português (acentos não jogam o nome para o fim da lista)
     */
    private function promotoresDisponiveis(array $acoes): array
    {
        $promotores = array_values(array_unique(array_map(static fn (Acao $acao): string => $acao->promotor, $acoes)));
        $ordem = class_exists(\Collator::class) ? new \Collator('pt_BR') : null;

        usort($promotores, static fn (string $a, string $b): int => $ordem?->compare($a, $b) ?: strcmp($a, $b));

        return $promotores;
    }
}
