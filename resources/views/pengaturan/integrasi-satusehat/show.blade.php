@extends('layouts.app')

@section('title', 'Detail Log SATUSEHAT - Klinik Utama Merah Putih')

@section('header-title', 'Detail Integrasi SATUSEHAT')

@section('header-icon')
    <i class="fa-solid fa-circle-info"></i>
@endsection

@section('extra-css')
    <link rel="stylesheet" href="{{ asset('css/satusehat.css') }}">
@endsection

@section('content')

<div class="satusehat-card">

    <h3 class="satusehat-title">Detail Log Integrasi SATUSEHAT</h3>

    <div class="detail-satusehat">

        <div class="detail-row-satusehat">
            <span>Resource</span>
            <strong>{{ $log->resource_type }}</strong>
        </div>

        <div class="detail-row-satusehat">
            <span>ID Lokal</span>
            <strong>{{ $log->local_id ?? '-' }}</strong>
        </div>

        <div class="detail-row-satusehat">
            <span>IHS ID</span>
            <strong>{{ $log->ihs_id ?? '-' }}</strong>
        </div>

        <div class="detail-row-satusehat">
            <span>Status</span>
            <strong>{{ ucfirst($log->status) }}</strong>
        </div>

        <div class="detail-row-satusehat">
            <span>HTTP Status</span>
            <strong>{{ $log->http_status ?? '-' }}</strong>
        </div>

        <div class="detail-row-satusehat">
            <span>Waktu</span>
            <strong>{{ $log->created_at?->format('d/m/Y H:i:s') ?? '-' }}</strong>
        </div>

        <div class="detail-row-satusehat">
            <span>Pesan</span>
            <strong>{{ $log->message ?? '-' }}</strong>
        </div>

    </div>

    <h3 class="satusehat-title response-title">Response SATUSEHAT</h3>

    <pre class="response-box">{{ $log->response ? json_encode($log->response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : 'Belum ada response.' }}</pre>

    <a href="{{ route('pengaturan.integrasi-satusehat.index') }}"
       class="btn-kembali">
        <i class="fa-solid fa-arrow-left"></i>
        Kembali
    </a>

</div>

@endsection
