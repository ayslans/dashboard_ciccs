<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Version;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Fail fast: a instalação para antes de copiar qualquer arquivo se o ambiente não atende
 * ao mínimo (o mesmo do site da Cadeia Criativa: PHP 8.3 e Joomla 6.1, com a extensão zip).
 */
return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(
            InstallerScriptInterface::class,
            new class () implements InstallerScriptInterface {
                private const PHP_MINIMO = '8.3.0';
                private const JOOMLA_MINIMO = '6.1.0';

                public function install(InstallerAdapter $adapter): bool
                {
                    return true;
                }

                public function update(InstallerAdapter $adapter): bool
                {
                    return true;
                }

                public function uninstall(InstallerAdapter $adapter): bool
                {
                    return true;
                }

                public function preflight(string $type, InstallerAdapter $adapter): bool
                {
                    if ($type === 'uninstall') {
                        return true;
                    }

                    $problemas = [];

                    if (version_compare(PHP_VERSION, self::PHP_MINIMO, '<')) {
                        $problemas[] = 'PHP ' . self::PHP_MINIMO . '+ (atual: ' . PHP_VERSION . ')';
                    }

                    if (version_compare((new Version())->getShortVersion(), self::JOOMLA_MINIMO, '<')) {
                        $problemas[] = 'Joomla ' . self::JOOMLA_MINIMO . '+';
                    }

                    if (!class_exists(\ZipArchive::class)) {
                        $problemas[] = 'extensão zip do PHP';
                    }

                    if ($problemas !== []) {
                        // Texto fixo: na pré-instalação os arquivos de idioma do componente ainda não existem
                        Factory::getApplication()->enqueueMessage(
                            'Painel CICCS: requisitos não atendidos: ' . implode(', ', $problemas) . '.',
                            'error'
                        );

                        return false;
                    }

                    return true;
                }

                public function postflight(string $type, InstallerAdapter $adapter): bool
                {
                    return true;
                }
            }
        );
    }
};
