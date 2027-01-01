<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Administrator\Controller;

use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Extension\CiccsdashboardComponent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\MVC\Controller\AdminController;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Router\Route;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/** Ações em lote da lista de ações (publicar, despublicar, lixeira, excluir) e a importação da planilha. */
class AcoesController extends AdminController
{
    /** @var string */
    protected $text_prefix = 'COM_CICCSDASHBOARD_ACOES';

    /**
     * @param  string  $name
     * @param  string  $prefix
     * @param  array   $config
     */
    public function getModel($name = 'Acao', $prefix = 'Administrator', $config = ['ignore_request' => true]): BaseDatabaseModel|false
    {
        return parent::getModel($name, $prefix, $config);
    }

    /** Importa as linhas da planilha que ainda não estão no cadastro (pode ser repetido sem duplicar). */
    public function importar(): void
    {
        $this->checkToken();
        $lista = Route::_('index.php?option=com_ciccsdashboard&view=acoes', false);

        if (!$this->app->getIdentity()->authorise('core.create', 'com_ciccsdashboard')) {
            $this->setRedirect($lista, Text::_('JLIB_APPLICATION_ERROR_CREATE_RECORD_NOT_PERMITTED'), 'error');

            return;
        }

        $componente = $this->app->bootComponent('com_ciccsdashboard');

        if (!$componente instanceof CiccsdashboardComponent) {
            throw new \LogicException('com_ciccsdashboard não foi inicializado pelo próprio provider.');
        }

        try {
            $resultado = $componente->importadorPlanilha()->importar(
                (int) $this->app->getIdentity()->id,
                new \DateTimeImmutable('now', new \DateTimeZone('UTC'))
            );
        } catch (\RuntimeException $erro) {
            Log::add('Importação da planilha falhou: ' . $erro->getMessage(), Log::ERROR, 'com_ciccsdashboard');
            $this->setRedirect($lista, Text::_('COM_CICCSDASHBOARD_IMPORTACAO_FALHOU'), 'error');

            return;
        }

        $mensagem = $resultado['inseridas'] > 0
            ? Text::plural('COM_CICCSDASHBOARD_IMPORTACAO_NOVAS', $resultado['inseridas'])
            : Text::_('COM_CICCSDASHBOARD_IMPORTACAO_EM_DIA');

        if ($resultado['ignoradas'] > 0) {
            $mensagem .= ' ' . Text::plural('COM_CICCSDASHBOARD_IMPORTACAO_PULADAS', $resultado['ignoradas']);
        }

        $this->setRedirect($lista, $mensagem);
    }
}
