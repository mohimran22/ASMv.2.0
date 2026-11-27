<?php

namespace App\Http\Controllers\Concerns;

use App\Models\License;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * Aturan lisensi yang sama dengan AccountingJournalController:
 *  - Super-Admin     : semua lisensi
 *  - Pemilik Lisensi : $user->licenses
 *  - Akuntan/lainnya : $user->employee->licenses
 */
trait ResolvesLicenses
{
    protected function isSuperAdmin(): bool
    {
        return Auth::user()->hasRole('Super-Admin');
    }

    /** Lisensi yang boleh dilihat user yang sedang login. */
    protected function allowedLicenses(): Collection
    {
        $user = Auth::user();

        if ($this->isSuperAdmin()) {
            return License::orderBy('name')->get();
        }

        $licenses = $user->hasRole('Pemilik Lisensi')
            ? $user->licenses
            : $user->employee?->licenses;

        abort_if(!$licenses || $licenses->isEmpty(), 403, 'Lisensi tidak ditemukan untuk user ini.');

        return $licenses->sortBy('name')->values();
    }

    /**
     * Lisensi yang sedang dipilih di dashboard.
     * null = "Semua lisensi" (hanya kalau user punya lebih dari satu).
     */
    protected function activeLicenseId(Request $request, Collection $allowed): ?string
    {
        // hanya punya satu lisensi: otomatis itu
        if ($allowed->count() === 1) {
            return (string) $allowed->first()->id;
        }

        $diminta = $request->get('license_id');

        if ($diminta === 'all') {
            return null;
        }

        if ($diminta) {
            // dari URL: wajib valid, jangan bisa dimanipulasi ke lisensi orang lain
            abort_if(!$allowed->pluck('id')->contains($diminta), 403, 'Lisensi tidak valid.');
            return (string) $diminta;
        }

        // dari session (pilihan lisensi aktif di halaman lain): abaikan kalau tidak berlaku
        $session = session('active_license_id');

        return ($session && $allowed->pluck('id')->contains($session)) ? (string) $session : null;
    }

    /**
     * Daftar id untuk filter query. null = tanpa filter (Super-Admin + "Semua lisensi").
     */
    protected function licenseFilterIds(?string $activeId, Collection $allowed): ?array
    {
        if ($activeId) {
            return [$activeId];
        }

        return $this->isSuperAdmin() ? null : $allowed->pluck('id')->map(fn ($i) => (string) $i)->all();
    }
}