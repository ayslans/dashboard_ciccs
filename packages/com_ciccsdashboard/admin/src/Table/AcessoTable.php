<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Administrator\Table;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Event\DispatcherInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Registro de #__ciccsdashboard_acessos: total de acessos ao site num mês (um registro por mês).
 *
 * @property  int|null    $id
 * @property  string      $mes
 * @property  int|string  $acessos
 */
class AcessoTable extends Table
{
    /** @var bool */
    protected $_supportNullValue = true;

    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        $this->typeAlias = 'com_ciccsdashboard.acesso';
        $this->setColumnAlias('published', 'state');

        parent::__construct('#__ciccsdashboard_acessos', 'id', $db, $dispatcher);
    }

    public function check(): bool
    {
        if (!parent::check()) {
            return false;
        }

        $this->mes = trim((string) $this->mes);

        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->mes)) {
            $this->setError(Text::_('COM_CICCSDASHBOARD_ERRO_MES_INVALIDO'));

            return false;
        }

        if (filter_var($this->acessos, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) === false) {
            $this->setError(Text::_('COM_CICCSDASHBOARD_ERRO_ACESSOS_INVALIDO'));

            return false;
        }

        if ($this->mesJaCadastrado()) {
            $this->setError(Text::_('COM_CICCSDASHBOARD_ERRO_MES_DUPLICADO'));

            return false;
        }

        return true;
    }

    /** @param bool $updateNulls */
    public function store($updateNulls = true): bool
    {
        $agora = Factory::getDate()->toSql();
        $usuario = (int) (Factory::getApplication()->getIdentity()?->id ?? 0);

        if (empty($this->id)) {
            $this->created = $this->created ?: $agora;
            $this->created_by = $this->created_by ?: $usuario;
        } else {
            $this->modified = $agora;
            $this->modified_by = $usuario;
        }

        return parent::store($updateNulls);
    }

    /** Mensagem clara em vez do erro de índice único (inclui registros na lixeira). */
    private function mesJaCadastrado(): bool
    {
        $db = $this->getDatabase();
        $id = (int) $this->id;
        $consulta = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName($this->_tbl))
            ->where($db->quoteName('mes') . ' = :mes')
            ->where($db->quoteName('id') . ' <> :id')
            ->bind(':mes', $this->mes)
            ->bind(':id', $id, ParameterType::INTEGER);

        return (int) $db->setQuery($consulta)->loadResult() > 0;
    }
}
