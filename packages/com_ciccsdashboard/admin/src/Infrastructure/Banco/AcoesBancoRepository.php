<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Administrator\Infrastructure\Banco;

use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Acao;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Port\AcoesRepositoryInterface;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/** Ações publicadas do cadastro (#__ciccsdashboard_acoes), na forma do domínio. */
final class AcoesBancoRepository implements AcoesRepositoryInterface
{
    /** @var list<Acao>|null */
    private ?array $acoes = null;

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function todas(): array
    {
        if ($this->acoes !== null) {
            return $this->acoes;
        }

        $db = $this->db;
        $publicado = 1;
        $consulta = $db->getQuery(true)
            ->select($db->quoteName(['data', 'tipo', 'evento', 'carga_horaria', 'publico', 'promotor']))
            ->from($db->quoteName('#__ciccsdashboard_acoes'))
            ->where($db->quoteName('state') . ' = :publicado')
            ->bind(':publicado', $publicado, ParameterType::INTEGER);

        $acoes = [];

        foreach ($db->setQuery($consulta)->loadObjectList() as $linha) {
            try {
                $acoes[] = new Acao(
                    new \DateTimeImmutable((string) $linha->data, new \DateTimeZone('UTC')),
                    (string) $linha->tipo,
                    (string) $linha->evento,
                    (float) $linha->carga_horaria,
                    (int) $linha->publico,
                    (string) $linha->promotor,
                );
            } catch (\Exception) {
                // Registro fora das regras (ex.: alterado direto no banco): fica fora do painel
                continue;
            }
        }

        return $this->acoes = $acoes;
    }
}
