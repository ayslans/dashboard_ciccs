<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/** Telas do componente: painel (padrão), ações e acessos ao site. */
class DisplayController extends BaseController
{
    /** @var string */
    protected $default_view = 'painel';

    /** Formulários de edição: abrir pela URL só vale para o registro que o usuário pediu para editar. */
    private const EDICOES = ['acao' => 'acoes', 'acesso' => 'acessos'];

    /**
     * @param  bool   $cachable
     * @param  array  $urlparams
     */
    public function display($cachable = false, $urlparams = []): static
    {
        $view = $this->input->get('view', $this->default_view);
        $layout = $this->input->get('layout', 'default');
        $id = $this->input->getInt('id');

        if (isset(self::EDICOES[$view]) && $layout === 'edit' && !$this->checkEditId('com_ciccsdashboard.edit.' . $view, $id)) {
            if (!\count($this->app->getMessageQueue())) {
                $this->setMessage(Text::sprintf('JLIB_APPLICATION_ERROR_UNHELD_ID', $id), 'error');
            }

            $this->setRedirect(Route::_('index.php?option=com_ciccsdashboard&view=' . self::EDICOES[$view], false));

            return $this;
        }

        return parent::display($cachable, $urlparams);
    }
}
