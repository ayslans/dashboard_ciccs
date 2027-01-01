<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Administrator\Model;

use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Helper\CalendarioHelper;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/** Lista de ações cadastradas, com busca, filtros (situação, tipo, agenda) e ordenação. */
class AcoesModel extends ListModel
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct($config = [], ?MVCFactoryInterface $factory = null)
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = [
                'id', 'a.id', 'data', 'a.data', 'evento', 'a.evento', 'tipo', 'a.tipo',
                'publico', 'a.publico', 'carga_horaria', 'a.carga_horaria', 'promotor', 'a.promotor',
                'state', 'a.state', 'agenda',
            ];
        }

        parent::__construct($config, $factory);
    }

    /**
     * @param  string  $ordering
     * @param  string  $direction
     */
    protected function populateState($ordering = 'a.data', $direction = 'desc'): void
    {
        parent::populateState($ordering, $direction);
    }

    /** @param string $id */
    protected function getStoreId($id = ''): string
    {
        $id .= ':' . $this->getState('filter.search')
            . ':' . $this->getState('filter.state')
            . ':' . $this->getState('filter.tipo')
            . ':' . $this->getState('filter.agenda');

        return parent::getStoreId($id);
    }

    protected function getListQuery(): QueryInterface
    {
        $db = $this->getDatabase();
        $consulta = $db->getQuery(true)
            ->select('a.*')
            ->from($db->quoteName('#__ciccsdashboard_acoes', 'a'));

        $estado = (string) $this->getState('filter.state');

        if (is_numeric($estado)) {
            $estadoInt = (int) $estado;
            $consulta->where($db->quoteName('a.state') . ' = :estado')->bind(':estado', $estadoInt, ParameterType::INTEGER);
        } elseif ($estado === '') {
            $consulta->whereIn($db->quoteName('a.state'), [0, 1]);
        }

        $tipo = (string) $this->getState('filter.tipo');

        if ($tipo !== '') {
            $consulta->where($db->quoteName('a.tipo') . ' = :tipo')->bind(':tipo', $tipo);
        }

        $agenda = (string) $this->getState('filter.agenda');

        if (\in_array($agenda, ['agendadas', 'realizadas'], true)) {
            $hoje = CalendarioHelper::hoje()->format('Y-m-d');
            $operador = $agenda === 'agendadas' ? ' >= ' : ' < ';
            $consulta->where($db->quoteName('a.data') . $operador . ':hoje')->bind(':hoje', $hoje);
        }

        $busca = trim((string) $this->getState('filter.search'));

        if (str_starts_with($busca, 'id:')) {
            $id = (int) substr($busca, 3);
            $consulta->where($db->quoteName('a.id') . ' = :id')->bind(':id', $id, ParameterType::INTEGER);
        } elseif ($busca !== '') {
            $termo = '%' . str_replace(' ', '%', $busca) . '%';
            $termoPromotor = $termo;
            $consulta->where('(' . $db->quoteName('a.evento') . ' LIKE :busca OR ' . $db->quoteName('a.promotor') . ' LIKE :buscaPromotor)')
                ->bind(':busca', $termo)
                ->bind(':buscaPromotor', $termoPromotor);
        }

        // A ordenação vem da lista branca filter_fields (o ListModel valida antes de chegar aqui)
        $ordem = (string) $this->getState('list.ordering', 'a.data');
        $direcao = strtoupper((string) $this->getState('list.direction', 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
        $consulta->order($db->escape($ordem) . ' ' . $direcao)->order($db->quoteName('a.id') . ' ' . $direcao);

        return $consulta;
    }
}
