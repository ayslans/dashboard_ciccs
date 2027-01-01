<?php

/**
 * Bootstrap dos testes: o domínio e os adapters não dependem do Joomla; só é preciso a
 * constante que os arquivos do componente checam na primeira linha.
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

\define('_JEXEC', 1);

require \dirname(__DIR__) . '/vendor/autoload.php';
