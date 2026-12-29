@extends('layouts.app')

@section('title', "{{ $project->key }} — Attention feed — SprintLab")

@section('content')
    <div class="page-header mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <span class="badge-pill rounded-full bg-soft px-2.5 py-0.5 font-mono text-xs font-semibold text-muted">
                {{ $project->key }}
            </span>
            <h1 class="page-title">Attention feed</h1>
            <p class="muted text-sm text-muted">Warnings that need the team's attention: blocked cards, WIP limits, and open S1 bugs.</p>
        </div>
        <div class="actions flex flex-wrap items-center gap-2">
            <a href="{{ route('projects.board', $project) }}" class="rounded-lg border border-border bg-input px-4 py-2 text-sm font-semibold text-muted shadow-sm hover:bg-soft">
                Back to board
            </a>
        </div>
    </div>

    @if ($warnings->isEmpty())
        <div class="rounded-xl border border-green-200 bg-green-50 p-6 shadow-sm empty-state">
            <h2 class="mb-3 text-base font-bold text-text">No warnings</h2>
            <p class="text-sm text-muted">Everything looks clear — no blocked cards over 3 working days, no WIP limits exceeded, and no open S1 bugs.</p>
        </div>
    @else
        <div class="card rounded-xl border border-border bg-card p-5 shadow-sm mb-6">
            <h2 class="mb-4 text-base font-bold text-text">{{ $warnings->count() }} warning{{ $warnings->count() !== 1 ? 's' : '' }}</h2>

            <div class="space-y-3">
                @foreach ($warnings as $warning)
                    @php
                        $badge = match ($warning['type']) {
                            'blocked' => 'bg-red-100 text-red-800 border border-red-200',
                            'wip_exceeded' => 'bg-amber-100 text-amber-800 border border-amber-200',
                            'open_s1_bug' => 'bg-red-100 text-red-800 border border-red-200',
                            default => 'bg-soft text-muted border border-border',
                        };
                    @endphp
                    <a href="{{ $warning['url'] }}"
                       class="flex items-start justify-between gap-3 p-3 rounded-lg border {{ $badge }} bg-card hover:bg-soft transition-colors">
                        <div class="flex items-start gap-3 flex-1">
                            <span class="inline-block rounded-full px-2 py-0.5 text-xs font-bold {{ $badge }}">
                                {{ ucfirst(str_replace('_', ' ', $warning['type'])) }}
                            </span>
                            <div class="mt-0.5">
                                <div class="font-semibold text-text">{{ $warning['title'] }}</div>
                                <div class="text-sm text-muted">{{ $warning['message'] }}</div>
                            </div>
                        </div>
                        <span class="text-xs text-muted leading-none shrink-0">View →</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
@endsection
