<?php

namespace App\Services;

use RuntimeException;
use ZipArchive;

/**
 * Genera un libro de Excel (.xlsx) mínimo sin dependencias externas: un paquete Open XML con una hoja.
 */
class XlsxService
{
    /**
     * @param  list<list<string|int|float|null>>  $filas  la primera fila es el encabezado (se muestra en negrita)
     */
    public function generar(array $filas, string $hoja = 'CMI'): string
    {
        $ruta = tempnam(sys_get_temp_dir(), 'xlsx');
        if ($ruta === false) {
            throw new RuntimeException('No se pudo crear el archivo temporal.');
        }

        $zip = new ZipArchive;
        if ($zip->open($ruta, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('No se pudo crear el libro de Excel.');
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="'.$this->escapar($hoja).'" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>');
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->hoja($filas));
        $zip->close();

        $contenido = file_get_contents($ruta);
        @unlink($ruta);

        if ($contenido === false) {
            throw new RuntimeException('No se pudo leer el libro de Excel.');
        }

        return $contenido;
    }

    /**
     * @param  list<list<string|int|float|null>>  $filas
     */
    private function hoja(array $filas): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><cols><col min="1" max="11" width="22" customWidth="1"/></cols><sheetData>';

        foreach ($filas as $numero => $fila) {
            $xml .= '<row r="'.($numero + 1).'">';
            foreach (array_values($fila) as $columna => $valor) {
                $ref = $this->columna($columna).($numero + 1);
                $estilo = $numero === 0 ? ' s="1"' : '';
                if (is_int($valor) || is_float($valor)) {
                    $xml .= '<c r="'.$ref.'"'.$estilo.'><v>'.$valor.'</v></c>';
                } else {
                    $xml .= '<c r="'.$ref.'"'.$estilo.' t="inlineStr"><is><t xml:space="preserve">'.$this->escapar((string) $valor).'</t></is></c>';
                }
            }
            $xml .= '</row>';
        }

        return $xml.'</sheetData></worksheet>';
    }

    private function columna(int $indice): string
    {
        $letras = '';
        $indice++;
        while ($indice > 0) {
            $resto = ($indice - 1) % 26;
            $letras = chr(65 + $resto).$letras;
            $indice = intdiv($indice - 1, 26);
        }

        return $letras;
    }

    private function escapar(string $texto): string
    {
        return htmlspecialchars($texto, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
