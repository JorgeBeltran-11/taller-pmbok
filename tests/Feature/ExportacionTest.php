<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Services\CmiService;
use App\Services\PdfService;
use App\Services\XlsxService;
use Tests\MongoTestCase;
use ZipArchive;

class ExportacionTest extends MongoTestCase
{
    private function conIndicador(): array
    {
        $gerente = $this->usuario();
        $proyecto = $this->proyecto($gerente, ['codigo' => 'PRJ-EXP', 'nombre' => 'Proyecto de exportación']);
        app(CmiService::class)->agregar($gerente, $proyecto, ['perspectiva' => 'financiera', 'nombre' => 'Presupuesto & plan', 'meta' => 100, 'actual' => 80, 'unidad' => '%']);

        return [$gerente, $proyecto];
    }

    public function test_exporta_el_cmi_a_xlsx_valido(): void
    {
        [$gerente] = $this->conIndicador();

        $respuesta = $this->actingAs($gerente)->get('/cmi/exportar.xlsx');

        $respuesta->assertOk();
        $this->assertStringContainsString('spreadsheetml.sheet', (string) $respuesta->headers->get('Content-Type'));
        $this->assertStringContainsString('cmi-portafolio.xlsx', (string) $respuesta->headers->get('Content-Disposition'));

        $ruta = tempnam(sys_get_temp_dir(), 'prueba');
        file_put_contents($ruta, $respuesta->getContent());
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($ruta));
        $hoja = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        unlink($ruta);

        $this->assertStringContainsString('PRJ-EXP', $hoja);
        $this->assertStringContainsString('Presupuesto &amp; plan', $hoja);
        $this->assertStringContainsString('Cumplimiento (%)', $hoja);
    }

    public function test_exporta_el_cmi_a_pdf_valido(): void
    {
        [$gerente] = $this->conIndicador();

        $respuesta = $this->actingAs($gerente)->get('/cmi/exportar.pdf');

        $respuesta->assertOk();
        $this->assertSame('application/pdf', $respuesta->headers->get('Content-Type'));
        $contenido = (string) $respuesta->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $contenido);
        $this->assertStringContainsString('PRJ-EXP', $contenido);
        $this->assertStringContainsString('%%EOF', $contenido);
    }

    public function test_la_exportacion_respeta_el_aislamiento(): void
    {
        $this->conIndicador();
        $otro = $this->usuario();

        $this->actingAs($otro)->get('/cmi/exportar.pdf')->assertOk()->assertDontSee('PRJ-EXP');
        $this->actingAs($this->usuario(Rol::Superadmin))->get('/cmi/exportar.pdf')->assertSee('PRJ-EXP');
    }

    public function test_exige_sesion(): void
    {
        $this->get('/cmi/exportar.xlsx')->assertRedirect('/ingresar');
        $this->get('/cmi/exportar.pdf')->assertRedirect('/ingresar');
    }

    public function test_el_pdf_pagina_y_escapa_caracteres_especiales(): void
    {
        $lineas = array_map(fn (int $i): string => "Fila {$i} (con paréntesis) \\ y ñ", range(1, 200));

        $pdf = (new PdfService)->generar('Informe', $lineas);

        $this->assertStringContainsString('\\(con', $pdf);
        $this->assertGreaterThan(1, substr_count($pdf, '/Type /Page /'));
        // El PDF usa codificación WinAnsi (CP1252): la «á» ocupa un byte (0xE1).
        $this->assertStringContainsString("P\xE1gina 2 de", $pdf);
    }

    public function test_el_xlsx_distingue_numeros_de_texto_y_columnas_largas(): void
    {
        $fila = array_merge(range(1, 30), ['fin']);
        $contenido = (new XlsxService)->generar([['A'], $fila]);

        $ruta = tempnam(sys_get_temp_dir(), 'prueba');
        file_put_contents($ruta, $contenido);
        $zip = new ZipArchive;
        $zip->open($ruta);
        $hoja = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        unlink($ruta);

        $this->assertStringContainsString('<c r="A2"><v>1</v></c>', $hoja);
        $this->assertStringContainsString('r="AE2"', $hoja);
        $this->assertStringContainsString('<t xml:space="preserve">fin</t>', $hoja);
    }
}
