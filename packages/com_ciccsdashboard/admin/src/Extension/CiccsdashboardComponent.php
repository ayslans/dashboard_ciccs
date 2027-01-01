<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Administrator\Extension;

use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Infrastructure\Planilha\ImportadorPlanilha;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Service\PainelIndicadoresService;
use Joomla\CMS\Extension\MVCComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Componente do painel de indicadores. Expõe os serviços já montados pelo container de DI
 * (services/provider.php), para views e controllers não conhecerem adapters nem configuração.
 */
final class CiccsdashboardComponent extends MVCComponent
{
    /** @var (\Closure(): PainelIndicadoresService)|null */
    private ?\Closure $fabricaPainel = null;

    /** @var (\Closure(): ImportadorPlanilha)|null */
    private ?\Closure $fabricaImportador = null;

    /** @param \Closure(): PainelIndicadoresService $fabrica Montada só quando o painel é aberto */
    public function definirFabricaPainel(\Closure $fabrica): void
    {
        $this->fabricaPainel = $fabrica;
    }

    /** @param \Closure(): ImportadorPlanilha $fabrica Montada só quando alguém pede a importação */
    public function definirFabricaImportador(\Closure $fabrica): void
    {
        $this->fabricaImportador = $fabrica;
    }

    public function painelIndicadores(): PainelIndicadoresService
    {
        return ($this->fabricaPainel ?? throw new \LogicException('Fábrica do painel não registrada em services/provider.php.'))();
    }

    public function importadorPlanilha(): ImportadorPlanilha
    {
        return ($this->fabricaImportador ?? throw new \LogicException('Fábrica do importador não registrada em services/provider.php.'))();
    }
}
