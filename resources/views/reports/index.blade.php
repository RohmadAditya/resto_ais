@extends('layouts.app')

@section('title', 'Pusat Laporan')
@section('breadcrumb', 'Laporan & Keuangan / Pusat Laporan')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Pusat Laporan</h1>
            <p class="text-sm text-slate-500 mt-0.5">
                Menampilkan {{ count($cards) }} kartu laporan untuk {{ auth()->user()->roleLabel() }}.
            </p>
        </div>
    </div>

    {{-- Global Period Filter (PRD BAB 4.6) --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('reports.index', ['preset' => 'today']) }}"
               class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition-colors {{ $range['preset'] === 'today' ? 'bg-[#5D3A1A] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Hari Ini
            </a>
            <a href="{{ route('reports.index', ['preset' => '7d']) }}"
               class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition-colors {{ $range['preset'] === '7d' ? 'bg-[#5D3A1A] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                7 Hari Terakhir
            </a>
            <a href="{{ route('reports.index', ['preset' => 'month']) }}"
               class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition-colors {{ $range['preset'] === 'month' ? 'bg-[#5D3A1A] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Bulan Ini
            </a>
        </div>

        <form method="GET" action="{{ route('reports.index') }}" class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="preset" value="custom">
            <input type="date" name="start_date" value="{{ $range['start_str'] }}" class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs">
            <span class="text-xs text-slate-400">s/d</span>
            <input type="date" name="end_date" value="{{ $range['end_str'] }}" class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs">
            <button type="submit" class="rounded-xl bg-[#5D3A1A] hover:bg-[#442911] text-white px-3.5 py-1.5 text-xs font-semibold">Terapkan</button>
        </form>
    </div>

    {{-- Grid Card Laporan --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        @foreach ($cards as $card)
            @php
                $isHero = $card['slug'] === 'laba-rugi';
                $detailParams = [
                    'slug' => $card['slug'],
                    'preset' => $range['preset'],
                    'start_date' => $range['start_str'],
                    'end_date' => $range['end_str'],
                ];
                $cardUrl = match ($card['slug']) {
                    'laba-rugi' => route('reports.laba-rugi', ['dari' => $range['start_str'], 'sampai' => $range['end_str']]),
                    'neraca' => route('reports.neraca', ['sampai' => $range['end_str']]),
                    default => route('reports.show', $detailParams),
                };
            @endphp
            <a href="{{ $cardUrl }}"
               class="group relative overflow-hidden rounded-2xl p-6 transition-all border {{ $isHero ? 'bg-[#5D3A1A] border-[#5D3A1A] text-white shadow-md hover:bg-[#442911]' : 'bg-white border-slate-200/80 text-slate-900 shadow-2xs hover:border-[#5D3A1A]' }}">
                @if ($isHero)
                    <div class="absolute -right-8 -bottom-10 w-32 h-32 rounded-full bg-white/10 pointer-events-none"></div>
                @endif

                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-bold {{ $isHero ? 'text-white' : 'text-slate-900' }}">{{ $card['title'] }}</h2>
                        <p class="text-xs mt-1 {{ $isHero ? 'text-amber-200' : 'text-slate-500' }}">{{ $card['subtitle'] }}</p>
                    </div>
                    <span class="w-8 h-8 rounded-full flex items-center justify-center text-xs shrink-0 transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5 {{ $isHero ? 'bg-white/15 text-white' : 'bg-slate-100 text-slate-600' }}">
                        &#8599;
                    </span>
                </div>

                <div class="mt-5">
                    <div class="text-2xl font-bold tabular-nums">{{ $card['kpi_main'] }}</div>
                    <div class="mt-2 inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $isHero ? 'bg-emerald-400/15 text-emerald-300' : $card['accent'] }}">
                        {{ $card['kpi_sub'] }}
                    </div>
                </div>
            </a>
        @endforeach
    </div>
</div>
@endsection
