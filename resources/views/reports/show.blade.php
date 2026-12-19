@extends('layouts.app')

@section('title', $detail['title'])
@section('breadcrumb', 'Pusat Laporan / ' . $detail['title'])

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="text-xs text-slate-400 mb-1">
                <a href="{{ route('reports.index', ['preset' => $range['preset'], 'start_date' => $range['start_str'], 'end_date' => $range['end_str']]) }}" class="hover:text-[#1E1B4B]">Pusat Laporan</a> / Detail
            </div>
            <h1 class="text-2xl font-bold text-slate-900">{{ $detail['title'] }}</h1>
            <p class="text-xs text-slate-500 mt-0.5">Periode: {{ $range['start']->format('d/m/Y') }} s/d {{ $range['end']->format('d/m/Y') }}</p>
        </div>

        <a href="{{ route('reports.export', ['slug' => $slug, 'preset' => $range['preset'], 'start_date' => $range['start_str'], 'end_date' => $range['end_str']]) }}"
           class="inline-flex items-center justify-center rounded-full bg-[#1E1B4B] hover:bg-[#27245C] text-white px-5 py-2.5 text-xs font-semibold transition-colors">
            Ekspor Laporan (CSV)
        </a>
    </div>

    {{-- Summary KPIs --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        @foreach ($detail['kpis'] as $idx => $kpi)
            <div class="rounded-2xl p-5 {{ $idx === 0 ? 'bg-[#1E1B4B] text-white' : 'bg-white border border-slate-200/80 text-slate-900' }}">
                <div class="text-xs {{ $idx === 0 ? 'text-indigo-200' : 'text-slate-500' }}">{{ $kpi['label'] }}</div>
                <div class="text-2xl font-bold mt-2 tabular-nums">{{ $kpi['value'] }}</div>
            </div>
        @endforeach
    </div>

    {{-- Detail Table --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-100 text-slate-400 font-semibold">
                        @foreach ($detail['columns'] as $col)
                            <th class="py-3">{{ $col }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($detail['rows'] as $row)
                        <tr class="hover:bg-slate-50/70">
                            @foreach ($row as $cell)
                                <td class="py-3.5 text-slate-700 font-medium tabular-nums">{{ $cell }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($detail['columns']) }}" class="py-8 text-center text-slate-400">Tidak ada data pada periode terpilih.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
