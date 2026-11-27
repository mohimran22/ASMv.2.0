<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesLicenses;
use App\Models\FinanceTarget;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinanceTargetController extends Controller
{
    use ResolvesLicenses;

    /**
     * Aturan:
     *  - Omset  : wajib nominal, jadi dasar 100%
     *  - Profit : nominal (kalau diisi dalam %, browser sudah mengubahnya ke nominal)
     *  - Cost   : SELALU dihitung ulang di server = omset - profit (tidak percaya kiriman browser)
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'year'        => ['required', 'integer', 'between:2000,2100'],
            'license_id'  => ['required', 'uuid'],
            'targets'     => ['required', 'array'],
            'targets.omset'     => ['required', 'array'],
            'targets.profit'    => ['nullable', 'array'],
            'targets.*.*'       => ['nullable', 'numeric', 'min:0'],
        ]);

        // lisensi harus yang boleh diakses user ini
        abort_if(
            !$this->allowedLicenses()->pluck('id')->contains($data['license_id']),
            403,
            'Anda tidak punya akses ke lisensi ini.'
        );

        $omset  = $data['targets']['omset'];
        $profit = $data['targets']['profit'] ?? [];

        if (array_sum(array_map('floatval', $omset)) <= 0) {
            return back()->withErrors(['targets' => 'Target omset wajib diisi dalam nominal (Rp).'])->withInput();
        }

        $baris = [];
        foreach (range(1, 12) as $m) {
            $om = (float) ($omset[$m] ?? 0);
            $pf = (float) ($profit[$m] ?? 0);

            if ($pf > $om) {
                return back()->withErrors(['targets' => "Profit bulan ke-$m melebihi omset (cost jadi minus)."])->withInput();
            }

            $baris[$m] = ['omset' => $om, 'profit' => $pf, 'cost' => $om - $pf];
        }

        DB::transaction(function () use ($data, $baris) {
            foreach ($baris as $m => $nilai) {
                foreach ($nilai as $type => $amount) {
                    FinanceTarget::updateOrCreate(
                        ['license_id' => $data['license_id'], 'year' => $data['year'], 'month' => $m, 'type' => $type],
                        ['amount' => $amount]
                    );
                }
            }
        });

        return redirect()
            ->to('/dashboard-finance?' . http_build_query(['year' => $data['year'], 'license_id' => $data['license_id']]))
            ->with('success', 'Target ' . $data['year'] . ' berhasil disimpan.');
    }
}