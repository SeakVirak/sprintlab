@extends('layouts.app')

@section('title', "{{ $project->key }} — Attention feed — SprintLab")

@section('content')
    <div class="page-header mb-5 flex flex-wrap items-start justify-between gap-4">
        <div>
            <span class="badge badge-slate mono inline-block rounded-full bg-slate-200 px-2.5 py-0.5 font-mono text-xs font-semibold text-slate-700">
                {{ $project->key }}
            </span>
            <h1 class="page-title text-2xl font-bold text-slate-900">Attention feed</h1>
            <p class="muted text-sm text-slate-500">Warnings that need the team's attention: blocked cards, WIP limits, and open S1 bugs.</p>
        </div>
        <div class="actions flex flex-wrap items-center gap-2">
            <a href="{{ route('projects.board', $project) }}" class="btn btn-outline inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Back to board
            </a>
        </div>
    </div>

    @include('projects._nav', ['project' => $project])

    @if ($warnings->isEmpty())
        <div class="card rounded-xl border border-green-200 bg-green-50 p-6 shadow-sm">
            <h2 class="mb-3 text-base font-bold text-slate-900">No warnings</h2>
            <p class="text-sm text-slate-700">Everything looks clear — no blocked cards over 3 working days, no WIP limits exceeded, and no open S1 bugs.</p>
        </div>
    @else
        <div class="card rounded-xl border border-slate-200 bg-white p-5 shadow-sm mb-6">
            <h2 class="mb-4 text-base font-bold text-slate-900">{{ $warnings->count() }} warning{{ $warnings->count() !== 1 ? 's' : '' }}</h2>

            <div class="space-y-3">
                @foreach ($warnings as $warning)
                    @php
                        $badge = match ($warning['type']) {
                            'blocked' => 'bg-red-100 text-red-800 border border-red-200',
                            'wip_exceeded' => 'bg-amber-100 text-amber-800 border border-amber-200',
                            'open_s1_bug' => 'bg-red-100 text-red-800 border border-red-200',
                            default => 'bg-slate-100 text-slate-600 border border-slate-200',
                        };
                    @endphp
                    <a href="{{ $warning['url'] }}"
                       class="flex items-start justify-between gap-3 p-3 rounded-lg border {{ $badge }} bg-white hover:bg-slate-50 transition-colors">
                        <div class="flex items-start gap-3 flex-1">
                            <span class="inline-block rounded-full px-2 py-0.5 text-xs font-bold {{ $badge }}">
                                {{ ucfirst(str_replace('_', ' ', $warning['type'])) }}
                            </span>
                            <div class="mt-0.5">
                                <div class="font-semibold text-slate-900">{{ $warning['title'] }}</div>
                                <div class="text-sm text-slate-600">{{ $warning['message'] }}</div>
                            </div>
                        </div>
                        <span class="text-xs text-slate-400 leading-none shrink-0">View →</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
@endsection
