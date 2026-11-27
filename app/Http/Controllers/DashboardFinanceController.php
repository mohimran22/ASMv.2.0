<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesLicenses;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardFinanceController extends Controller
{
    use ResolvesLicenses;

    /**
     * Akun dianggap Omset / Cost kalau category-nya cocok (tanpa peduli huruf besar/kecil)
     * ATAU kode akunnya diawali salah satu awalan di bawah. Sesuaikan dengan bagan akun.
     */
    private const OMSET_CATEGORY = ['PENDAPATAN'];
    private const OMSET_PREFIX   = ['4'];
    private const COST_CATEGORY  = ['BEBAN'];
    private const COST_PREFIX    = ['5', '6'];   // HPP + beban

    public function index(Request $request)
    {
        $year = (int) $request->get('year', now()->year);

        $licenses  = $this->allowedLicenses();
        $licenseId = $this->activeLicenseId($request, $licenses);
        $ids       = $this->licenseFilterIds($licenseId, $licenses);

        $omsetLalu = $this->nilaiPerBulan($year - 1, $ids, self::OMSET_CATEGORY, self::OMSET_PREFIX, 'kredit');
        $omsetIni  = $this->nilaiPerBulan($year,     $ids, self::OMSET_CATEGORY, self::OMSET_PREFIX, 'kredit');
        $costLalu  = $this->nilaiPerBulan($year - 1, $ids, self::COST_CATEGORY,  self::COST_PREFIX,  'debit');
        $costIni   = $this->nilaiPerBulan($year,     $ids, self::COST_CATEGORY,  self::COST_PREFIX,  'debit');

        // Profit = omset - cost (per bulan)
        $profitLalu = [];
        $profitIni  = [];
        for ($m = 1; $m <= 12; $m++) {
            $profitLalu[$m] = ($omsetLalu[$m] ?? 0) - ($costLalu[$m] ?? 0);
            $profitIni[$m]  = ($omsetIni[$m] ?? 0)  - ($costIni[$m] ?? 0);
        }

        // Target per jenis. "Semua lisensi" = target tiap lisensi dijumlahkan.
        $targets = DB::table('finance_targets')
            ->where('year', $year)
            ->when($ids, fn ($q) => $q->whereIn('license_id', $ids))
            ->selectRaw('type, month, SUM(amount) as target')
            ->groupBy('type', 'month')
            ->get()
            ->groupBy('type')
            ->map(fn ($g) => $g->pluck('target', 'month'));

        return view('dashboard.finance', [
            'year'        => $year,
            'licenses'    => $licenses,
            'licenseId'   => $licenseId,
            'licenseName' => $licenseId ? $licenses->firstWhere('id', $licenseId)?->name : null,
            'tabel'       => [
                'omset'  => $this->bangunTabel($year, $omsetLalu,  $omsetIni,  $targets['omset']  ?? collect()),
                'cost'   => $this->bangunTabel($year, $costLalu,   $costIni,   $targets['cost']   ?? collect()),
                'profit' => $this->bangunTabel($year, $profitLalu, $profitIni, $targets['profit'] ?? collect()),
            ],
        ]);
    }

    /**
     * Susunan tabel yang sama untuk Omset, Cost, dan Profit.
     * Tiap baris: label, lalu (tahun lalu), target, real (realisasi), progress, tumbuh.
     */
    private function bangunTabel(int $year, $lalu, $ini, $target): array
    {
        $now  = now();
        $rows = [];

        for ($m = 1; $m <= 12; $m++) {
            $masaDepan = Carbon::create($year, $m, 1)->startOfMonth()->gt($now);

            $l = (float) ($lalu[$m] ?? 0);
            $t = (float) ($target[$m] ?? 0);
            $r = $masaDepan ? null : (float) ($ini[$m] ?? 0);

            $rows[$m] = $this->hitung($l, $t, $r);
            $rows[$m]['label'] = Carbon::create($year, $m, 1)->translatedFormat('M Y');
        }

        // Kolom total tahun
        $terisi = collect($rows)->whereNotNull('real');          // bulan yang sudah berjalan
        $real   = $terisi->isEmpty() ? null : $terisi->sum('real');

        $total = $this->hitung(
            collect($rows)->sum('lalu'),
            collect($rows)->sum('target'),
            $real,
            $terisi->sum('lalu')   // pertumbuhan dibanding bulan yang sama tahun lalu
        );

        return ['rows' => $rows, 'total' => $total];
    }

    /**
     *  Progress    = realisasi / target * 100
     *  Pertumbuhan = realisasi / tahun lalu * 100
     */
    private function hitung(float $lalu, float $target, ?float $real, ?float $pembanding = null): array
    {
        $banding = $pembanding ?? $lalu;

        return [
            'lalu'     => $lalu,
            'target'   => $target,
            'real'     => $real,
            'progress' => ($real !== null && $target > 0)  ? $real / $target  * 100 : null,
            'tumbuh'   => ($real !== null && $banding > 0) ? $real / $banding * 100 : null,
        ];
    }

    /**
     * Nilai akun per bulan (key 1..12), difilter lisensi lewat accounting_journals.license_id.
     * $sisi 'kredit' => kredit - debit (pendapatan) | 'debit' => debit - kredit (beban)
     */
    private function nilaiPerBulan(int $year, ?array $licenseIds, array $category, array $prefix, string $sisi)
    {
        $nilai = $sisi === 'kredit' ? 'SUM(d.credit - d.debit)' : 'SUM(d.debit - d.credit)';

        return DB::table('accounting_journal_details as d')
            ->join('accounting_journals as j', 'j.id', '=', 'd.journal_id')
            ->join('accounting_accounts as a', 'a.id', '=', 'd.account_id')
            ->where(function ($q) use ($category, $prefix) {
                foreach ($category as $c) {
                    $q->orWhereRaw('UPPER(a.category) = ?', [strtoupper($c)]);
                }
                foreach ($prefix as $p) {
                    $q->orWhere('a.account_code', 'like', $p . '%');
                }
            })
            ->when($licenseIds, fn ($q) => $q->whereIn('j.license_id', $licenseIds))
            ->where('j.transaction_date', '>=', "$year-01-01")
            ->where('j.transaction_date', '<', ($year + 1) . '-01-01')
            ->selectRaw("EXTRACT(MONTH FROM j.transaction_date)::int as bulan, $nilai as total")
            ->groupByRaw('EXTRACT(MONTH FROM j.transaction_date)')
            ->pluck('total', 'bulan')
            ->map(fn ($v) => (float) $v);
    }
}