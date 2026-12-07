@php
    $log = \App\Models\KodingLog::ambil($idPendaftaran, $poli);
    $waktu = $log ? \Carbon\Carbon::parse($log->dikoding_pada)->timezone(config('app.timezone')) : null;
@endphp

<div class="kb-info-koding">
    <i class="fa-solid fa-user-pen"></i>
    @if ($log)
        Dikoding oleh <b>{{ $log->dikoding_oleh }}</b>
        pada {{ $waktu->translatedFormat('d F Y') }} pukul {{ $waktu->format('H:i') }} WIB
    @else
        Belum dikoding.
    @endif
</div>

<style>
    .kb-info-koding { margin:14px 0 6px; padding:8px 12px; border-left:3px solid #c8102e; border-radius:4px; background:#fdf1f2; font-size:11px; color:#444; }
    .kb-info-koding i { margin-right:6px; color:#c8102e; }
</style>