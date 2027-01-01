<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Administrator\Infrastructure\Planilha;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Lê uma aba de um arquivo .xlsx com as extensões zip e SimpleXML do PHP, que o Joomla já
 * exige, sem biblioteca de terceiros. Devolve os valores como estão gravados: datas chegam
 * como número de série do Excel e fórmulas chegam pelo último valor calculado.
 */
final class XlsxLeitor
{
    private const NS_PLANILHA = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    private const NS_RELACAO_DOC = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    private const NS_RELACAO_PACOTE = 'http://schemas.openxmlformats.org/package/2006/relationships';

    /** Teto para cada XML descompactado: protege contra arquivo malformado ou "zip bomb". */
    private const TAMANHO_MAXIMO_XML = 50 * 1024 * 1024;

    /**
     * @return list<array<string, string>>  Uma entrada por linha não vazia, indexada pelo cabeçalho (1ª linha)
     *
     * @throws PlanilhaInvalidaException
     */
    public function lerAba(string $arquivo, string $aba): array
    {
        if (!class_exists(\ZipArchive::class)) {
            throw new PlanilhaInvalidaException('A extensão zip do PHP é necessária para ler a planilha.');
        }

        if (!is_file($arquivo) || !is_readable($arquivo)) {
            throw new PlanilhaInvalidaException(sprintf('Planilha não encontrada: %s', basename($arquivo)));
        }

        $zip = new \ZipArchive();

        if ($zip->open($arquivo, \ZipArchive::RDONLY) !== true) {
            throw new PlanilhaInvalidaException(sprintf('O arquivo %s não é um XLSX válido.', basename($arquivo)));
        }

        try {
            $textos = $this->textosCompartilhados($zip);
            $linhas = $this->linhas($this->xml($zip, $this->caminhoDaAba($zip, $aba)), $textos);
        } finally {
            $zip->close();
        }

        return $this->comCabecalho($linhas);
    }

    /** @return list<string> */
    private function textosCompartilhados(\ZipArchive $zip): array
    {
        if ($zip->locateName('xl/sharedStrings.xml') === false) {
            return [];
        }

        $xml = $this->xml($zip, 'xl/sharedStrings.xml');
        $textos = [];

        foreach ($xml->children(self::NS_PLANILHA)->si as $item) {
            $textos[] = $this->textoDe($item);
        }

        return $textos;
    }

    private function caminhoDaAba(\ZipArchive $zip, string $aba): string
    {
        $pasta = $this->xml($zip, 'xl/workbook.xml');
        $relacaoId = null;

        foreach ($pasta->children(self::NS_PLANILHA)->sheets->children(self::NS_PLANILHA)->sheet as $folha) {
            if ($this->atributo($folha, 'name') === $aba) {
                $relacaoId = (string) $folha->attributes(self::NS_RELACAO_DOC)['id'];
                break;
            }
        }

        if ($relacaoId === null) {
            throw new PlanilhaInvalidaException(sprintf('A planilha não tem a aba "%s".', $aba));
        }

        foreach ($this->xml($zip, 'xl/_rels/workbook.xml.rels')->children(self::NS_RELACAO_PACOTE)->Relationship as $relacao) {
            if ($this->atributo($relacao, 'Id') === $relacaoId) {
                $alvo = ltrim($this->atributo($relacao, 'Target'), '/');

                return str_starts_with($alvo, 'xl/') ? $alvo : 'xl/' . $alvo;
            }
        }

        throw new PlanilhaInvalidaException(sprintf('A aba "%s" aponta para uma relação inexistente.', $aba));
    }

    /**
     * @param  list<string>  $textos
     *
     * @return list<array<int, string>>  Valores de cada linha indexados pelo número da coluna (A = 0)
     */
    private function linhas(\SimpleXMLElement $folha, array $textos): array
    {
        $linhas = [];

        foreach ($folha->children(self::NS_PLANILHA)->sheetData->children(self::NS_PLANILHA)->row as $linha) {
            $valores = [];

            foreach ($linha->children(self::NS_PLANILHA)->c as $celula) {
                $valores[$this->indiceDaColuna($this->atributo($celula, 'r'))] = $this->valorDe($celula, $textos);
            }

            $linhas[] = $valores;
        }

        return $linhas;
    }

    /** @param list<string> $textos */
    private function valorDe(\SimpleXMLElement $celula, array $textos): string
    {
        $filhos = $celula->children(self::NS_PLANILHA);

        return match ($this->atributo($celula, 't')) {
            's'         => $textos[(int) $filhos->v] ?? '',
            'inlineStr' => $this->textoDe($filhos->is),
            default     => (string) $filhos->v,
        };
    }

    /**
     * Atributo sem prefixo. Depois de children($namespace), o acesso $no['nome'] procura o atributo
     * naquele namespace e devolve vazio; attributes() sem argumento lê os atributos sem prefixo.
     */
    private function atributo(\SimpleXMLElement $no, string $nome): string
    {
        return (string) ($no->attributes()[$nome] ?? '');
    }

    /** Texto de um nó de string rica, sem a leitura fonética (rPh) que o Excel às vezes grava junto. */
    private function textoDe(\SimpleXMLElement $no): string
    {
        $no->registerXPathNamespace('p', self::NS_PLANILHA);

        return implode('', array_map('strval', $no->xpath('.//p:t[not(ancestor::p:rPh)]') ?: []));
    }

    private function indiceDaColuna(string $referencia): int
    {
        if (!preg_match('/^([A-Z]+)\d+$/', $referencia, $partes)) {
            throw new PlanilhaInvalidaException(sprintf('Referência de célula inválida: "%s".', $referencia));
        }

        $indice = 0;

        foreach (str_split($partes[1]) as $letra) {
            $indice = $indice * 26 + (\ord($letra) - 64);
        }

        return $indice - 1;
    }

    /**
     * @param  list<array<int, string>>  $linhas
     *
     * @return list<array<string, string>>
     */
    private function comCabecalho(array $linhas): array
    {
        if ($linhas === []) {
            return [];
        }

        $cabecalho = array_map('trim', array_shift($linhas));
        $registros = [];

        foreach ($linhas as $linha) {
            if (implode('', array_map('trim', $linha)) === '') {
                continue;
            }

            $registro = [];

            foreach ($cabecalho as $coluna => $nome) {
                if ($nome !== '') {
                    $registro[$nome] = $linha[$coluna] ?? '';
                }
            }

            $registros[] = $registro;
        }

        return $registros;
    }

    private function xml(\ZipArchive $zip, string $caminho): \SimpleXMLElement
    {
        $info = $zip->statName($caminho);

        if ($info === false) {
            throw new PlanilhaInvalidaException(sprintf('Parte ausente no XLSX: %s', $caminho));
        }

        if ($info['size'] > self::TAMANHO_MAXIMO_XML) {
            throw new PlanilhaInvalidaException(sprintf('Parte grande demais no XLSX: %s', $caminho));
        }

        $conteudo = $zip->getFromName($caminho);
        // LIBXML_NONET: nunca buscar nada na rede ao interpretar o XML (entidades externas já vêm desligadas)
        $xml = $conteudo === false ? false : simplexml_load_string($conteudo, \SimpleXMLElement::class, LIBXML_NONET);

        if ($xml === false) {
            throw new PlanilhaInvalidaException(sprintf('XML inválido no XLSX: %s', $caminho));
        }

        return $xml;
    }
}
