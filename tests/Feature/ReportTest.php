<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ReportService;
use Tests\TestCase;

class ReportTest extends TestCase
{
    public function test_group_pdf_downloads_with_matching_totals(): void
    {
        $ref = $this->reference();
        $from = now()->subDays(7)->toDateString();
        $to = now()->toDateString();

        $response = $this->actingAs($ref['budi'])->get("/groups/{$ref['group']->id}/report/pdf?date_from={$from}&date_to={$to}");
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString("splitbill-liburan-bali-{$from}-{$to}.pdf", $response->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF', $response->getContent());

        $data = app(ReportService::class)->groupReport($ref['group'], $from, $to);
        $this->assertSame(1150000, $data['total']);
        $this->assertSame((int) $ref['group']->expenses()->sum('amount'), $data['total']);
        $html = view('pdf.group', $data)->render();
        foreach (['Laporan Transaksi SplitBill', 'Liburan Bali', 'Total Pengeluaran', 'Rp1.150.000', 'Rp383.334', 'Budi bayar Andi Rp333.333', 'Citra bayar Andi Rp183.333'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
    }

    public function test_group_csv_downloads_expenses_and_neutralizes_formulas(): void
    {
        $ref = $this->reference();
        $ref['group']->expenses()->where('title', 'Transport')->first()->update(['title' => '=1+1']);
        $from = now()->subDays(7)->toDateString();
        $to = now()->toDateString();

        $response = $this->actingAs($ref['budi'])->get("/groups/{$ref['group']->id}/report/csv?date_from={$from}&date_to={$to}");
        $response->assertOk()->assertDownload("splitbill-liburan-bali-{$from}-{$to}.csv");

        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBFTanggal,Keterangan,Kategori,Pembayar,Jumlah (Rp)", $csv);
        $this->assertStringContainsString("'=1+1", $csv);
        $this->assertStringContainsString(',900000', $csv);
        $this->assertCount(4, array_filter(explode("\n", $csv))); // header + 3 pengeluaran

        $this->actingAs(User::factory()->create())->get("/groups/{$ref['group']->id}/report/csv?date_from={$from}&date_to={$to}")->assertForbidden();
    }

    public function test_group_pdf_period_filters_expenses_but_balance_is_current(): void
    {
        $ref = $this->reference();
        $today = now()->toDateString();

        $data = app(ReportService::class)->groupReport($ref['group'], $today, $today);
        $this->assertSame(['Transport'], $data['expenses']->pluck('title')->all());
        $this->assertSame(150000, $data['total']);
        $this->assertSame(516666, $data['balance']['members'][0]['net']);
    }

    public function test_group_pdf_validation_and_access(): void
    {
        $ref = $this->reference();
        $url = "/groups/{$ref['group']->id}/report/pdf";

        $this->actingAs($ref['andi'])->from("/groups/{$ref['group']->id}")->get("{$url}?date_from=2026-12-10&date_to=2026-12-01")
            ->assertRedirect("/groups/{$ref['group']->id}")->assertSessionHasErrors('date_to');
        $this->get($url)->assertSessionHasErrors(['date_from', 'date_to']);
        $this->actingAs(User::factory()->create())->get("{$url}?date_from=2026-12-01&date_to=2026-12-31")->assertForbidden();
    }

    public function test_admin_global_pdf(): void
    {
        $this->reference();
        $from = now()->subDays(7)->toDateString();
        $to = now()->toDateString();

        $this->actingAs(User::where('email', 'admin@splitbill.test')->first())
            ->get("/admin/reports/expenses/pdf?date_from={$from}&date_to={$to}")
            ->assertOk()->assertHeader('content-type', 'application/pdf')
            ->assertDownload("splitbill-global-{$from}-{$to}.pdf");

        $data = app(ReportService::class)->globalReport($from, $to);
        $this->assertSame(1150000, $data['total']);
        $this->assertSame(1150000, (int) $data['groups'][0]->total);
        $this->assertSame(1150000, array_sum(array_column($data['categories'], 'total')));
        $html = view('pdf.global', $data)->render();
        $this->assertStringContainsString('Grand Total', $html);
        $this->assertStringContainsString('Rp1.150.000', $html);
    }
}
