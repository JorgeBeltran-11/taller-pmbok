<?php

namespace App\Services;

/**
 * Genera un PDF de texto (A4 horizontal, fuente Courier) sin dependencias externas.
 * Pensado para informes tabulares: cada línea es una fila ya formateada con columnas alineadas.
 */
class PdfService
{
    private const ANCHO = 842;

    private const ALTO = 595;

    private const MARGEN = 36;

    private const TAMANO = 8;

    private const INTERLINEADO = 11;

    private const MAX_CARACTERES = 158;

    /**
     * @param  list<string>  $lineas
     */
    public function generar(string $titulo, array $lineas): string
    {
        $porPagina = (int) floor((self::ALTO - 2 * self::MARGEN) / self::INTERLINEADO) - 3;
        $paginas = array_chunk($lineas === [] ? [''] : $lineas, max($porPagina, 1));

        $objetos = [];
        $objetos[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $ids = [];
        foreach (array_keys($paginas) as $i) {
            $ids[] = (5 + $i * 2).' 0 R';
        }
        $objetos[2] = '<< /Type /Pages /Kids ['.implode(' ', $ids).'] /Count '.count($paginas).' >>';
        $objetos[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>';
        $objetos[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Courier-Bold /Encoding /WinAnsiEncoding >>';

        foreach ($paginas as $i => $lineasPagina) {
            $pagina = 5 + $i * 2;
            $contenido = $this->contenido($titulo, $lineasPagina, $i + 1, count($paginas));
            $objetos[$pagina] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.self::ANCHO.' '.self::ALTO.'] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents '.($pagina + 1).' 0 R >>';
            $objetos[$pagina + 1] = '<< /Length '.strlen($contenido)." >>\nstream\n".$contenido."\nendstream";
        }

        ksort($objetos);
        $pdf = "%PDF-1.4\n";
        $posiciones = [];
        foreach ($objetos as $numero => $cuerpo) {
            $posiciones[$numero] = strlen($pdf);
            $pdf .= $numero." 0 obj\n".$cuerpo."\nendobj\n";
        }

        $inicioXref = strlen($pdf);
        $total = count($objetos) + 1;
        $pdf .= "xref\n0 {$total}\n0000000000 65535 f \n";
        foreach ($posiciones as $posicion) {
            $pdf .= sprintf("%010d 00000 n \n", $posicion);
        }

        return $pdf."trailer\n<< /Size {$total} /Root 1 0 R >>\nstartxref\n{$inicioXref}\n%%EOF\n";
    }

    /**
     * @param  list<string>  $lineas
     */
    private function contenido(string $titulo, array $lineas, int $numero, int $total): string
    {
        $y = self::ALTO - self::MARGEN;
        $c = 'BT /F2 11 Tf '.self::MARGEN.' '.$y.' Td ('.$this->texto($titulo).") Tj ET\n";
        $c .= 'BT /F1 '.self::TAMANO.' Tf '.self::MARGEN.' '.($y - 24).' Td '.self::INTERLINEADO." TL\n";
        foreach ($lineas as $linea) {
            $c .= '('.$this->texto($linea).") Tj T*\n";
        }
        $c .= "ET\n";
        $c .= 'BT /F1 '.self::TAMANO.' Tf '.self::MARGEN.' '.(self::MARGEN - 12).' Td ('.$this->texto("Página {$numero} de {$total}").") Tj ET\n";

        return $c;
    }

    /** Convierte a WinAnsi (para tildes y eñes) y escapa los caracteres especiales de PDF. */
    private function texto(string $texto): string
    {
        $texto = mb_substr($texto, 0, self::MAX_CARACTERES);
        $convertido = function_exists('iconv') ? @iconv('UTF-8', 'CP1252//TRANSLIT//IGNORE', $texto) : false;
        if ($convertido === false) {
            $convertido = mb_convert_encoding($texto, 'ISO-8859-1', 'UTF-8');
        }

        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $convertido);
    }
}
