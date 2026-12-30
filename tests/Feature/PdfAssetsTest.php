<?php

namespace Tests\Feature;

use Barryvdh\DomPDF\Facade\Pdf;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PdfAssetsTest extends TestCase
{
    /** @return array<string, array{string, array<string, mixed>}> */
    public static function reports(): array
    {
        $period = ['start_date' => '01/12/2026', 'end_date' => '02/12/2026'];
        $doctor = [
            ...$period, 'doctorName' => 'Ana', 'totalServices' => 0, 'patients' => collect(), 'studiesCount' => collect(),
            'branchesCount' => collect(), 'lastPatientDate' => 'N/A', 'lastPatientBranch' => 'N/A', 'branchName' => null,
        ];

        return [
            'cierre' => ['daily-closures', ['closures' => collect(), 'date' => '2026-12-01']],
            'ingresos' => ['index', [...$period, 'services' => collect(), 'expenses' => collect(), 'servicesPerPayments' => collect(), 'serviceswithinCash' => collect()]],
            'gastos' => ['indexExpenses', [...$period, 'expenses' => collect()]],
            'tipo de gasto' => ['indexGastos', [...$period, 'groupedExpenses' => collect()]],
            'doctor' => ['doctorservice', $doctor],
            'doctor periodo' => ['doctorservices', $doctor],
            'doctores' => ['exportdoctors', [...$period, 'withServices' => collect(), 'withoutServices' => collect(), 'search' => null, 'sort_by' => 'name', 'sort_dir' => 'asc']],
            'carrera' => ['race', ['registers' => collect()]],
        ];
    }

    #[DataProvider('reports')]
    public function test_logo_y_estilos_no_dependen_de_la_carpeta_publica(string $view, array $data): void
    {
        $this->app->usePublicPath('/no/existe');

        $html = view("pdf.{$view}", $data)->render();
        $this->assertStringContainsString('.table-bordered', $html);
        $this->assertStringContainsString('src="data:image/png;base64,', $html);
        $this->assertStringContainsString('/Subtype /Image', Pdf::loadHTML($html)->output());
    }

    public function test_la_nota_lleva_su_formato_de_fondo(): void
    {
        $this->app->usePublicPath('/no/existe');

        $service = (object) [
            'id' => 1, 'folio' => null, 'day' => '01', 'month' => '12', 'year' => '2026', 'patient' => 'Ana',
            'list_studies' => 'Panorámica', 'cost' => 100, 'letter' => 'CIEN PESOS',
        ];

        $this->assertStringContainsString('/Subtype /Image', Pdf::loadView('pdf.note', ['service' => $service])->output());
    }
}
