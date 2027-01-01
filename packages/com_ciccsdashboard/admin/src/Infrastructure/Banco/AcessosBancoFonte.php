<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Administrator\Infrastructure\Banco;

use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Port\SerieMensalFonteInterface;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\SerieMensal;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/** Acessos ao site por mês, como cadastrados no formulário (#__ciccsdashboard_acessos, um registro por mês). */
final class AcessosBancoFonte implements SerieMensalFonteInterface
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function serie(): SerieMensal
    {
        $db = $this->db;
        $publicado = 1;
        $consulta = $db->getQuery(true)
            ->select($db->quoteName(['mes', 'acessos']))
            ->from($db->quoteName('#__ciccsdashboard_acessos'))
            ->where($db->quoteName('state') . ' = :publicado')
            ->bind(':publicado', $publicado, ParameterType::INTEGER);

        $valores = [];

        foreach ($db->setQuery($consulta)->loadObjectList() as $linha) {
            $valores[(string) $linha->mes] = (int) $linha->acessos;
        }

        try {
            return new SerieMensal($valores);
        } catch (\InvalidArgumentException $erro) {
            throw new \RuntimeException('Cadastro de acessos com mês inválido: ' . $erro->getMessage(), 0, $erro);
        }
    }
}
