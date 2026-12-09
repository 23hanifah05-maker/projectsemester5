<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;

class BatasiPoliDokter
{
    private const DAFTAR_POLI = ['saraf', 'obgyn', 'jantung', 'jiwa', 'radiologi'];

    private const RUTE_POLI = [
        'saraf'     => 'poli.syaraf',
        'obgyn'     => 'poli.obgyn',
        'jantung'   => 'poli.jantung',
        'jiwa'      => 'poli.jiwa',
        'radiologi' => 'radiologi.index',
    ];

    /**
     * Tabel riwayat radiologi (selain tabel pendaftaran).
     * Ganti nama tabel jika berbeda, mis. 'order_radiologi' / 'hasil_radiologi'.
     * Tabel harus punya kolom no_rm; kalau tidak ada, pengecekan ini dilewati.
     */
    private const TABEL_RIWAYAT_RADIOLOGI = 'radiologi';

    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();

        if (!$user || $user->role !== 'dokter') {
            return $next($request);
        }

        // Poli milik dokter yang sedang login
        $idPoliSaya = $user->id_poli;
        $poliSaya = $idPoliSaya
            ? DB::table('poli')->where('id_poli', $idPoliSaya)->value('slug')
            : null;

        // 1) Poli menurut URL
        $slugUrl = null;

        if ($request->segment(1) === 'poli' || $request->segment(1) === 'radiologi') {
            $slugUrl = $request->segment(2);

            if ($slugUrl === 'show') {
                $slugUrl = $request->segment(3);
            }

            if ($slugUrl === 'syaraf') {
                $slugUrl = 'saraf';
            }
        }

        $poliLain = $slugUrl
            && in_array($slugUrl, self::DAFTAR_POLI, true)
            && $slugUrl !== $poliSaya;

        $hanyaLihat = (bool) $poliLain;

        // 2) Membuka poli lain:
        //    - Tanpa no_rm (klik dari sidebar): DITOLAK
        //    - Dengan no_rm: hanya jika pasien punya riwayat di poli dokter ini
        //      DAN di poli yang dibuka. Selalu hanya lihat.
        if ($poliLain && $request->isMethodSafe()) {
            $noRm = $request->route('no_rm');

            if (!$noRm || !$this->punyaRiwayat($noRm, $idPoliSaya, $poliSaya, $slugUrl)) {
                return redirect()
                    ->route(self::RUTE_POLI[$poliSaya] ?? 'dashboard')
                    ->with('error', 'Poli ' . ucfirst($slugUrl) . ' hanya dapat dilihat dari riwayat kunjungan pasien di poli Anda.');
            }
        }

        // 3) Poli menurut data kunjungan yang dikirim (simpan/ubah)
        if (!$request->isMethodSafe()) {
            $idKunjungan = $request->input('id_pendaftaran')
                ?? $request->input('id_kunjungan')
                ?? $request->route('id');

            if ($idKunjungan) {
                $slugKunjungan = DB::table('pendaftaran')
                    ->join('poli', 'pendaftaran.id_poli', '=', 'poli.id_poli')
                    ->where('pendaftaran.id_pendaftaran', $idKunjungan)
                    ->value('poli.slug');

                if ($slugKunjungan && $slugKunjungan !== $poliSaya) {
                    $hanyaLihat = true;
                }
            }
        }

        // Dipakai di view: $poliDokterSaya dan $hanyaLihat
        View::share('poliDokterSaya', $poliSaya);
        View::share('hanyaLihat', $hanyaLihat);

        // Di poli lain, semua aksi selain melihat ditolak server
        if ($hanyaLihat && !$request->isMethodSafe()) {
            $pesan = 'Anda hanya dapat melihat data poli ini, tidak dapat mengubahnya.';

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $pesan,
                ], 403);
            }

            return back()->with('error', $pesan);
        }

        $response = $next($request);

        // Di poli lain, kunci kolom isian dan tombol aksi di tampilan
        if ($hanyaLihat
            && $request->isMethodSafe()
            && !$response->isRedirection()
            && str_contains((string) $response->headers->get('Content-Type'), 'text/html')
            && is_string($response->getContent())
        ) {
            $script = <<<'JS'
<script>
document.addEventListener('DOMContentLoaded', function () {
    var luar = 'aside, nav, header, .sidebar, #sidebar, .topbar, .navbar';

    document.querySelectorAll('textarea, input, select').forEach(function (el) {
        if (el.closest(luar)) return;
        var t = (el.type || '').toLowerCase();
        if (t === 'hidden' || t === 'search') return;
        if (el.name === 'keyword' || el.name === '_token') return;
        el.disabled = true;
    });

    document.querySelectorAll('button, input[type=submit]').forEach(function (el) {
        if (el.closest(luar)) return;
        var teks = (el.textContent || el.value || '').trim().toLowerCase();
        if (/(simpan|rujuk|selesai|kirim|hapus|edit|ubah|tambah)/.test(teks)) {
            el.disabled = true;
            el.style.opacity = '0.45';
            el.style.cursor = 'not-allowed';
        }
    });
});
</script>
JS;

            // Sisipkan hanya di </body> yang TERAKHIR
            $isi = $response->getContent();
            $pos = strripos($isi, '</body>');

            if ($pos !== false) {
                $response->setContent(substr_replace($isi, $script, $pos, 0));
            }
        }

        return $response;
    }

    // Pasien punya riwayat di poli dokter ini DAN di poli yang sedang dibuka
    private function punyaRiwayat($noRm, $idPoliSaya, ?string $slugSaya, string $slugLain): bool
    {
        if (!$idPoliSaya) {
            return false;
        }

        $idPoliLain = DB::table('poli')->where('slug', $slugLain)->value('id_poli');

        if (!$idPoliLain) {
            return false;
        }

        $adaDiPoliSaya = DB::table('pendaftaran')
            ->where('no_rm', $noRm)->where('id_poli', $idPoliSaya)->exists();

        // Khusus dokter radiologi: riwayat radiologi bisa tersimpan di tabel lain,
        // bukan sebagai baris pendaftaran dengan id_poli radiologi.
        if (!$adaDiPoliSaya
            && $slugSaya === 'radiologi'
            && Schema::hasTable(self::TABEL_RIWAYAT_RADIOLOGI)
            && Schema::hasColumn(self::TABEL_RIWAYAT_RADIOLOGI, 'no_rm')
        ) {
            $adaDiPoliSaya = DB::table(self::TABEL_RIWAYAT_RADIOLOGI)
                ->where('no_rm', $noRm)->exists();
        }

        $adaDiPoliLain = DB::table('pendaftaran')
            ->where('no_rm', $noRm)->where('id_poli', $idPoliLain)->exists();

        return $adaDiPoliSaya && $adaDiPoliLain;
    }
}