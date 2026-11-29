@extends('layouts.app')
@php $pageTitle = 'Reserver'; @endphp

@push('header-styles')
<style>
    /* ── Page header ── */
    .reserve-header {
        display: flex; align-items: center; justify-content: space-between;
        margin-bottom: 1.75rem; gap: 1rem; flex-wrap: wrap;
    }
    .reserve-header h1 { font-size: 1.4rem; font-weight: 800; margin: 0; }
    .reserve-header .subtitle { font-size: .85rem; color: var(--text-muted); margin-top: .15rem; }

    /* ── Date tabs ── */
    .date-tabs { display: flex; gap: .5rem; margin-bottom: 1.75rem; flex-wrap: wrap; }
    .date-tab {
        flex: 1; min-width: 140px;
        background: var(--card-bg);
        border: 2px solid rgba(255,255,255,.07);
        border-radius: 10px;
        padding: .9rem 1.25rem;
        cursor: pointer; text-decoration: none; color: var(--text-primary);
        transition: border-color .15s;
        display: flex; align-items: center; gap: .75rem;
    }
    [data-bs-theme="light"] .date-tab { border-color: rgba(0,0,0,.08); }
    .date-tab:hover { border-color: var(--accent); color: var(--text-primary); text-decoration: none; }
    .date-tab.active { border-color: var(--accent); background: color-mix(in srgb, var(--accent) 8%, var(--card-bg)); }
    .date-tab .dt-day  { font-size: 1.6rem; font-weight: 800; line-height: 1; color: var(--accent-text); }
    .date-tab .dt-label{ font-size: .72rem; font-weight: 600; text-transform: uppercase; letter-spacing: .6px; color: var(--text-muted); }
    .date-tab .dt-name { font-size: .9rem; font-weight: 600; text-transform: capitalize; }
    .date-tab .dt-name.is-today { color: var(--accent-text); }

    /* ── Resource card ── */
    .resource-card {
        background: var(--card-bg);
        border: 1px solid rgba(255,255,255,.06);
        border-radius: 12px;
        overflow: hidden;
        margin-bottom: 1.25rem;
    }
    [data-bs-theme="light"] .resource-card { border-color: rgba(0,0,0,.08); }
    .resource-card-header {
        padding: 1.25rem 1.5rem 1rem;
        border-bottom: 1px solid rgba(255,255,255,.06);
        display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem;
    }
    [data-bs-theme="light"] .resource-card-header { border-bottom-color: rgba(0,0,0,.07); }
    .resource-name { font-size: 1.1rem; font-weight: 700; color: var(--accent-text); display: flex; align-items: center; gap: .5rem; }
    .resource-desc { font-size: .82rem; color: var(--text-muted); margin-top: .2rem; }
    .resource-hours { font-size: .78rem; color: var(--text-muted); white-space: nowrap; display: flex; align-items: center; gap: .3rem; flex-shrink: 0; }
    .resource-closed-badge {
        display: inline-flex; align-items: center; gap: .35rem;
        background: rgba(239,68,68,.1); color: #ef4444;
        border-radius: 6px; padding: .3rem .75rem;
        font-size: .78rem; font-weight: 600;
    }

    /* ── Slot grid ── */
    .slots-grid { padding: 1.25rem 1.5rem; display: grid; gap: .85rem; }
    @media (max-width: 575px) { .slots-grid { grid-template-columns: repeat(2, 1fr) !important; } }

    /* ── Slot card ── */
    .slot-item {
        border-radius: 10px;
        border: 1.5px solid rgba(255,255,255,.08);
        padding: 1rem 1.1rem;
        background: color-mix(in srgb, var(--card-bg) 50%, var(--body-bg));
        transition: border-color .15s, transform .1s;
        position: relative; overflow: hidden;
    }
    [data-bs-theme="light"] .slot-item { border-color: rgba(0,0,0,.08); background: var(--body-bg); }
    .slot-item.available:hover { border-color: var(--accent); transform: translateY(-2px); }
    .slot-item.full { opacity: .5; }

    .slot-time { font-size: .95rem; font-weight: 700; margin-bottom: .1rem; }
    .slot-name { font-size: .78rem; color: var(--text-muted); margin-bottom: .75rem; }

    /* Jauge */
    .slot-gauge-wrap { margin-bottom: .75rem; }
    .slot-gauge-bar {
        height: 5px; border-radius: 3px;
        background: rgba(255,255,255,.1);
        overflow: hidden;
    }
    [data-bs-theme="light"] .slot-gauge-bar { background: rgba(0,0,0,.08); }
    .slot-gauge-fill {
        height: 100%; border-radius: 3px;
        transition: width .4s ease;
    }
    .slot-gauge-labels { display: flex; justify-content: space-between; margin-top: .3rem; font-size: .72rem; }
    .slot-gauge-avail { font-weight: 700; }
    .slot-gauge-total { color: var(--text-muted); }

    /* Bouton submit dans slot */
    .slot-btn {
        width: 100%; padding: .45rem .6rem;
        border-radius: 7px; border: none; cursor: pointer;
        font-size: .8rem; font-weight: 700; letter-spacing: .3px;
        text-transform: uppercase;
        transition: filter .15s, opacity .15s;
    }
    .slot-btn.can-book { background: var(--accent); color: #212227; }
    .slot-btn.can-book:hover { filter: brightness(1.1); }
    .slot-btn.cant-book { background: rgba(255,255,255,.07); color: var(--text-muted); cursor: not-allowed; }
    [data-bs-theme="light"] .slot-btn.cant-book { background: rgba(0,0,0,.06); }

    /* ── Empty state ── */
    .empty-state { text-align: center; padding: 3rem 1rem; color: var(--text-muted); }
    .empty-state i { font-size: 3rem; opacity: .3; display: block; margin-bottom: 1rem; }

    @media (max-width: 575px) {
        .slots-grid { grid-template-columns: 1fr 1fr; gap: .6rem; padding: 1rem; }
        .resource-card-header { flex-direction: column; }
    }
</style>
@endpush

@section('content')
    @include('documents.page', ['document' => 'page.reservations'])
@endsection
