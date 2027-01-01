<?php

/**
 * Gera o pacote instalável dist/com_ciccsdashboard-<versão>.zip a partir de packages/com_ciccsdashboard,
 * incluindo a planilha de data/ como administrator/components/com_ciccsdashboard/data/acoes-padronizadas.xlsx.
 *
 * Uso: php build/build.php
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

$raiz = dirname(__DIR__);
$origem = $raiz . '/packages/com_ciccsdashboard';
$planilha = $raiz . '/data/CADEIA CRIATIVA - AÇÕES PADRONIZADAS.xlsx';

$falhar = static function (string $mensagem): never {
    fwrite(STDERR, "ERRO: {$mensagem}\n");
    exit(1);
};

$manifesto = simplexml_load_file($origem . '/ciccsdashboard.xml');
$versao = $manifesto === false ? '' : (string) $manifesto->version;

if (!preg_match('/^\d+\.\d+\.\d+$/', $versao)) {
    $falhar('versão SemVer não encontrada em ciccsdashboard.xml.');
}

if (!is_file($planilha)) {
    $falhar("planilha não encontrada: {$planilha}");
}

if (!is_dir($raiz . '/dist') && !mkdir($raiz . '/dist', 0775, true)) {
    $falhar('não foi possível criar dist/.');
}

$destino = sprintf('%s/dist/com_ciccsdashboard-%s.zip', $raiz, $versao);
$zip = new ZipArchive();

if ($zip->open($destino, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    $falhar("não foi possível criar {$destino}.");
}

$arquivos = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($origem, FilesystemIterator::SKIP_DOTS));

foreach ($arquivos as $arquivo) {
    /** @var SplFileInfo $arquivo */
    $relativo = str_replace('\\', '/', substr($arquivo->getPathname(), strlen($origem) + 1));
    $zip->addFile($arquivo->getPathname(), $relativo);
}

$zip->addFile($planilha, 'admin/data/acoes-padronizadas.xlsx');
$total = $zip->numFiles;
$zip->close();

printf("Pacote gerado: dist/%s (%d arquivos)\n", basename($destino), $total);
