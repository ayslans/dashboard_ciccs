<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Administrator\View\Painel;

use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Indicador;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Painel;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Extension\CiccsdashboardComponent;
use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Toolbar\ToolbarHelper;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Tela do painel: confere a permissão, pede o painel ao caso de uso e entrega ao template
 * dados prontos (o template não consulta nada).
 */
class HtmlView extends BaseHtmlView
{
    /**
     * Aparência de cada card: cor de destaque (tokens do site), ícone e, quando faz sentido, o próximo passo
     * oferecido no detalhamento (tarefa do formulário que alimenta aquele número).
     */
    private const APARENCIA = [
        Indicador::EVENTOS_AGENDADOS  => ['cor' => 'amber', 'icone' => 'agenda', 'atalho' => 'acao.add'],
        Indicador::EVENTOS_REALIZADOS => ['cor' => 'navy', 'icone' => 'concluido', 'atalho' => null],
        Indicador::PESSOAS_ATENDIDAS  => ['cor' => 'orange', 'icone' => 'pessoas', 'atalho' => null],
        Indicador::ACESSOS_SITE       => ['cor' => 'teal', 'icone' => 'acessos', 'atalho' => 'acesso.add'],
    ];

    /** Nomes de promotor aceitos no filtro (o mesmo limite do campo no formulário). */
    private const TAMANHO_MAXIMO_PROMOTOR = 150;

    /** Card que já abre com o detalhamento visível. */
    public const INDICADOR_INICIAL = Indicador::PESSOAS_ATENDIDAS;

    public Painel $painel;

    /** Ainda não há nada cadastrado: o template mostra o caminho para o formulário e a importação. */
    public bool $semCadastro = false;

    public bool $podeCadastrar = false;

    /**
     * @param  string|null  $tpl
     */
    public function display($tpl = null): void
    {
        $app = Factory::getApplication();
        $usuario = $app->getIdentity();

        if ($usuario === null || !$usuario->authorise('core.manage', 'com_ciccsdashboard')) {
            throw new NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $componente = $app->bootComponent('com_ciccsdashboard');

        if (!$componente instanceof CiccsdashboardComponent) {
            throw new \LogicException('com_ciccsdashboard não foi inicializado pelo próprio provider.');
        }

        $ano = $app->getInput()->getInt('ano', 0);
        $promotor = mb_substr(trim($app->getInput()->getString('promotor', '')), 0, self::TAMANHO_MAXIMO_PROMOTOR);
        $this->painel = $componente->painelIndicadores()->montar($ano > 0 ? $ano : null, $promotor !== '' ? $promotor : null);
        $this->semCadastro = $this->painel->anosDisponiveis === [] && !$this->painel->temIndisponivel();
        $this->podeCadastrar = (bool) ContentHelper::getActions('com_ciccsdashboard')->get('core.create');

        if ($this->painel->temIndisponivel()) {
            $app->enqueueMessage(Text::_('COM_CICCSDASHBOARD_AVISO_INDISPONIVEL'), 'warning');
        }

        $this->adicionarBarraDeFerramentas($usuario->authorise('core.admin', 'com_ciccsdashboard'));
        $this->carregarAssets();

        parent::display($tpl);
    }

    /** @return array{cor: string, icone: string, atalho: string|null} */
    public function aparencia(Indicador $indicador): array
    {
        return self::APARENCIA[$indicador->chave] ?? ['cor' => 'navy', 'icone' => 'concluido', 'atalho' => null];
    }

    /** Link do próximo passo do detalhamento, só para quem pode cadastrar. */
    public function atalho(Indicador $indicador): ?string
    {
        $tarefa = $this->aparencia($indicador)['atalho'];

        return $tarefa !== null && $this->podeCadastrar
            ? Route::_('index.php?option=com_ciccsdashboard&task=' . $tarefa)
            : null;
    }

    /** "todo o período", "em 2025", "em 2025 · SEBRAE"... Acessos ao site não mudam com o promotor. */
    public function recorte(Indicador $indicador): string
    {
        $periodo = $this->painel->ano === null
            ? Text::_('COM_CICCSDASHBOARD_PERIODO_TODOS')
            : Text::sprintf('COM_CICCSDASHBOARD_PERIODO_ANO', $this->painel->ano);

        if ($this->painel->promotor === null) {
            return $periodo;
        }

        return $indicador->chave === Indicador::ACESSOS_SITE
            ? $periodo . ' · ' . Text::_('COM_CICCSDASHBOARD_RECORTE_SITE_TODO')
            : $periodo . ' · ' . $this->painel->promotor;
    }

    private function adicionarBarraDeFerramentas(bool $podeConfigurar): void
    {
        $toolbar = $this->getDocument()->getToolbar();
        ToolbarHelper::title(Text::_('COM_CICCSDASHBOARD_PAINEL_TITULO'), 'chart-area');

        if ($this->podeCadastrar) {
            $toolbar->linkButton('nova-acao', 'COM_CICCSDASHBOARD_NOVA_ACAO')
                ->url(Route::_('index.php?option=com_ciccsdashboard&task=acao.add', false))
                ->icon('icon-plus')
                ->buttonClass('btn btn-success');
            $toolbar->linkButton('novo-acesso', 'COM_CICCSDASHBOARD_REGISTRAR_ACESSOS')
                ->url(Route::_('index.php?option=com_ciccsdashboard&task=acesso.add', false))
                ->icon('icon-chart');
        }

        if ($podeConfigurar) {
            $toolbar->preferences('com_ciccsdashboard');
        }
    }

    private function carregarAssets(): void
    {
        $wa = $this->getDocument()->getWebAssetManager();
        $wa->getRegistry()->addExtensionRegistryFile('com_ciccsdashboard');
        $wa->useStyle('com_ciccsdashboard.painel')
            ->useScript('com_ciccsdashboard.painel');
    }
}
