<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Administrator\Table;

use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Acao;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;
use Joomla\Event\DispatcherInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Registro de #__ciccsdashboard_acoes. A validação de negócio é a da entidade Acao (a mesma usada
 * pelo painel e pela importação), então o formulário não aceita nada que o painel não saiba contar.
 *
 * @property  int|null     $id
 * @property  string       $data
 * @property  string       $tipo
 * @property  string       $evento
 * @property  float|string $carga_horaria
 * @property  int|string   $publico
 * @property  string       $promotor
 * @property  string|null  $situacao
 * @property  string|null  $origem
 */
class AcaoTable extends Table
{
    /** @var bool */
    protected $_supportNullValue = true;

    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        $this->typeAlias = 'com_ciccsdashboard.acao';
        $this->setColumnAlias('published', 'state');

        parent::__construct('#__ciccsdashboard_acoes', 'id', $db, $dispatcher);
    }

    public function check(): bool
    {
        if (!parent::check()) {
            return false;
        }

        $this->tipo = Acao::normalizarTexto((string) $this->tipo);
        $this->promotor = Acao::normalizarTexto((string) $this->promotor);
        $this->evento = trim(preg_replace('/\s+/u', ' ', (string) $this->evento) ?? '');
        $data = \DateTimeImmutable::createFromFormat('!Y-m-d', substr((string) $this->data, 0, 10));

        if ($data === false || $data->format('Y-m-d') !== substr((string) $this->data, 0, 10)) {
            $this->setError(Text::_('COM_CICCSDASHBOARD_ERRO_DATA_INVALIDA'));

            return false;
        }

        if (mb_strlen($this->evento) > 255 || mb_strlen($this->promotor) > 150) {
            $this->setError(Text::_('COM_CICCSDASHBOARD_ERRO_TEXTO_LONGO'));

            return false;
        }

        try {
            new Acao($data, $this->tipo, $this->evento, (float) $this->carga_horaria, (int) $this->publico, $this->promotor);
        } catch (\InvalidArgumentException $erro) {
            $this->setError($erro->getMessage());

            return false;
        }

        $this->data = $data->format('Y-m-d');
        $this->situacao = trim((string) $this->situacao) !== '' ? $this->situacao : 'Original';
        // Só linhas importadas têm Origem; NULL não conflita com o índice único
        $this->origem = trim((string) $this->origem) !== '' ? $this->origem : null;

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
}
