<?php

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Tests\Unit\Infrastructure;

use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Infrastructure\Planilha\PlanilhaInvalidaException;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Infrastructure\Planilha\XlsxLeitor;
use PHPUnit\Framework\TestCase;

/** Monta um XLSX mínimo em memória para testar o leitor sem depender da planilha real. */
final class XlsxLeitorTest extends TestCase
{
    private string $arquivo;

    protected function setUp(): void
    {
        $this->arquivo = tempnam(sys_get_temp_dir(), 'ccd') . '.xlsx';
        $zip = new \ZipArchive();
        $zip->open($this->arquivo, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('xl/workbook.xml', <<<'XML'
            <workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"
                      xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
              <sheets><sheet name="LEIA-ME" sheetId="1" r:id="rId1"/><sheet name="AÇÕES" sheetId="2" r:id="rId2"/></sheets>
            </workbook>
            XML);
        $zip->addFromString('xl/_rels/workbook.xml.rels', <<<'XML'
            <Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
              <Relationship Id="rId1" Target="worksheets/sheet1.xml"/>
              <Relationship Id="rId2" Target="/xl/worksheets/sheet2.xml"/>
            </Relationships>
            XML);
        $zip->addFromString('xl/sharedStrings.xml', <<<'XML'
            <sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
              <si><t>Nome</t></si><si><t>Público</t></si><si><r><t>Ofi</t></r><r><t>cina</t></r></si>
            </sst>
            XML);
        $zip->addFromString('xl/worksheets/sheet1.xml', '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData/></worksheet>');
        $zip->addFromString('xl/worksheets/sheet2.xml', <<<'XML'
            <worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>
              <row r="1"><c r="A1" t="s"><v>0</v></c><c r="C1" t="s"><v>1</v></c></row>
              <row r="2"><c r="A2" t="s"><v>2</v></c><c r="C2"><v>31</v></c></row>
              <row r="3"><c r="A3" t="inlineStr"><is><t>Visita</t></is></c><c r="C3"><f>10+12</f><v>22</v></c></row>
              <row r="4"><c r="A4"><v></v></c></row>
            </sheetData></worksheet>
            XML);
        $zip->close();
    }

    protected function tearDown(): void
    {
        @unlink($this->arquivo);
    }

    public function testLeAAbaPeloNomeIndexandoPeloCabecalho(): void
    {
        self::assertSame(
            [['Nome' => 'Oficina', 'Público' => '31'], ['Nome' => 'Visita', 'Público' => '22']],
            (new XlsxLeitor())->lerAba($this->arquivo, 'AÇÕES')
        );
    }

    public function testFalhaComAbaInexistente(): void
    {
        $this->expectException(PlanilhaInvalidaException::class);
        $this->expectExceptionMessage('não tem a aba "OUTRA"');

        (new XlsxLeitor())->lerAba($this->arquivo, 'OUTRA');
    }

    public function testFalhaComArquivoInexistenteOuInvalido(): void
    {
        $this->expectException(PlanilhaInvalidaException::class);

        (new XlsxLeitor())->lerAba(__FILE__, 'AÇÕES');
    }
}
