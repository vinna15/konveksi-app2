<?php

namespace Tests\Feature;

use App\Exports\LaporanExport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

/** Unduh laporan PDF & Excel: hanya Admin/Owner. */
class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_pelanggan_dan_tamu_tidak_bisa_mengunduh_laporan(): void
    {
        $this->get(route('reports.pdf'))->assertRedirect('/login');
        $this->get(route('reports.excel'))->assertRedirect('/login');

        $pelanggan = User::factory()->create();
        $this->actingAs($pelanggan)->get(route('reports.pdf'))->assertForbidden();
        $this->actingAs($pelanggan)->get(route('reports.excel'))->assertForbidden();
    }

    public function test_admin_dan_owner_bisa_mengunduh_pdf(): void
    {
        foreach ([User::factory()->admin()->create(), User::factory()->owner()->create()] as $user) {
            $res = $this->actingAs($user)->get(route('reports.pdf'));
            $res->assertOk();
            $this->assertStringContainsString('application/pdf', $res->headers->get('content-type'));
            $this->assertStringContainsString('laporan-konveksi-', $res->headers->get('content-disposition'));
        }
    }

    public function test_admin_bisa_mengunduh_excel_dengan_empat_sheet(): void
    {
        Excel::fake();

        $nama = 'laporan-konveksi-'.now()->startOfMonth()->format('Ymd').'-'.now()->endOfMonth()->format('Ymd').'.xlsx';

        $this->actingAs(User::factory()->admin()->create())->get(route('reports.excel'))->assertOk();

        Excel::assertDownloaded($nama, fn (LaporanExport $e) => count($e->sheets()) === 4);
    }

    public function test_periode_custom_tidak_valid_ditolak(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('reports.pdf', ['periode' => 'custom', 'dari' => '2026-12-10', 'sampai' => '2026-12-01']))
            ->assertSessionHasErrors('sampai');
    }
}