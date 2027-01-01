<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\Calculo\IndicadoresDeAcoes;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Extension\CiccsdashboardComponent;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Helper\CalendarioHelper;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Infrastructure\Banco\AcessosBancoFonte;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Infrastructure\Banco\AcoesBancoRepository;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Infrastructure\Planilha\ImportadorPlanilha;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Infrastructure\Planilha\PlanilhaAcoesRepository;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Infrastructure\Planilha\XlsxLeitor;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Service\PainelIndicadoresService;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\CMS\Log\Log;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Raiz de composição: o único lugar que decide qual adapter atende cada porta.
 * O painel lê o que foi cadastrado no próprio Joomla (tabelas do componente); a planilha só entra
 * pela importação, que alimenta o mesmo cadastro.
 */
return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new MVCFactory('\\CadeiaCriativa\\Component\\Ciccsdashboard'));
        $container->registerServiceProvider(new ComponentDispatcherFactory('\\CadeiaCriativa\\Component\\Ciccsdashboard'));

        $container->set(
            ComponentInterface::class,
            static function (Container $container): ComponentInterface {
                $component = new CiccsdashboardComponent($container->get(ComponentDispatcherFactoryInterface::class));
                $component->setMVCFactory($container->get(MVCFactoryInterface::class));

                $component->definirFabricaPainel(static fn (): PainelIndicadoresService => new PainelIndicadoresService(
                    new AcoesBancoRepository($container->get(DatabaseInterface::class)),
                    new AcessosBancoFonte($container->get(DatabaseInterface::class)),
                    new IndicadoresDeAcoes(CalendarioHelper::hoje()),
                    Log::createDelegatedLogger(),
                ));

                $component->definirFabricaImportador(static function () use ($container): ImportadorPlanilha {
                    // basename(): o parâmetro só escolhe um arquivo dentro de data/, nunca outro caminho
                    $arquivo = JPATH_ADMINISTRATOR . '/components/com_ciccsdashboard/data/'
                        . basename((string) ComponentHelper::getParams('com_ciccsdashboard')->get('planilha', 'acoes-padronizadas.xlsx'));

                    return new ImportadorPlanilha(
                        $container->get(DatabaseInterface::class),
                        new PlanilhaAcoesRepository(new XlsxLeitor(), $arquivo),
                    );
                });

                return $component;
            }
        );
    }
};
