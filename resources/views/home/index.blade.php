@extends('layouts.app')
@php $pageTitle = 'Accueil'; @endphp

@push('header-styles')
<style>
    .home-hero {
        background: linear-gradient(135deg, var(--accent) 0%, color-mix(in srgb, var(--accent) 60%, #000) 100%);
        border-radius: 12px;
        padding: 2.5rem 2rem;
        color: #fff;
        margin-bottom: 2rem;
    }
    .home-hero h1 { font-size: 1.75rem; font-weight: 800; margin-bottom: .5rem; color: #fff; }
    .home-hero p  { opacity: .85; margin-bottom: 0; font-size: 1rem; }

    .quick-card {
        display: flex; flex-direction: column; align-items: flex-start;
        background: var(--card-bg);
        border: 1px solid rgba(255,255,255,.06);
        border-radius: 10px;
        padding: 1.5rem;
        text-decoration: none;
        color: var(--text-primary);
        transition: transform .15s, box-shadow .15s, border-color .15s;
        height: 100%;
    }
    [data-bs-theme="light"] .quick-card { border-color: rgba(0,0,0,.08); }
    .quick-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 6px 24px rgba(0,0,0,.2);
        border-color: var(--accent);
        color: var(--text-primary);
        text-decoration: none;
    }
    .quick-card .qc-icon {
        width: 48px; height: 48px; border-radius: 10px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.4rem;
        margin-bottom: 1rem;
        flex-shrink: 0;
    }
    .quick-card .qc-title { font-weight: 700; font-size: 1rem; margin-bottom: .25rem; }
    .quick-card .qc-desc  { font-size: .82rem; color: var(--text-muted); margin: 0; }
    .quick-card .qc-arrow {
        margin-top: auto; padding-top: 1rem;
        font-size: .78rem; font-weight: 600; text-transform: uppercase;
        letter-spacing: .5px; color: var(--accent-text);
        display: flex; align-items: center; gap: .35rem;
    }

    .stat-card {
        background: var(--card-bg);
        border: 1px solid rgba(255,255,255,.06);
        border-radius: 10px;
        padding: 1.25rem 1.5rem;
        display: flex; align-items: center; gap: 1rem;
    }
    [data-bs-theme="light"] .stat-card { border-color: rgba(0,0,0,.08); }
    .stat-icon {
        width: 44px; height: 44px; border-radius: 10px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.25rem; flex-shrink: 0;
    }
    .stat-value { font-size: 1.75rem; font-weight: 800; line-height: 1; color: #e2e8f0 !important; }
    [data-bs-theme="light"] .stat-value { color: #1a1a2e !important; }
    .stat-label { font-size: .78rem; color: var(--text-muted); margin-top: .15rem; }

    .upcoming-item {
        display: flex; align-items: center; gap: 1rem;
        padding: .75rem 0;
        border-bottom: 1px solid rgba(255,255,255,.06);
    }
    [data-bs-theme="light"] .upcoming-item { border-bottom-color: rgba(0,0,0,.07); }
    .upcoming-item:last-child { border-bottom: none; padding-bottom: 0; }
    .upcoming-date-badge {
        min-width: 52px; text-align: center;
        background: var(--accent-light, rgba(239,183,2,.12));
        border-radius: 8px; padding: .35rem .4rem;
        flex-shrink: 0;
    }
    .upcoming-date-badge .day  { font-size: 1.3rem; font-weight: 800; color: var(--accent-text); line-height: 1; }
    .upcoming-date-badge .mon  { font-size: .65rem; text-transform: uppercase; color: var(--text-muted); letter-spacing: .5px; }
    .upcoming-slot  { font-weight: 600; font-size: .9rem; }
    .upcoming-res   { font-size: .78rem; color: var(--text-muted); margin-top: .1rem; }

    .resource-pill {
        display: inline-flex; align-items: center; gap: .5rem;
        background: var(--card-bg);
        border: 1px solid rgba(255,255,255,.07);
        border-radius: 8px;
        padding: .6rem 1rem;
        font-size: .85rem; font-weight: 500;
        color: var(--text-primary);
    }
    [data-bs-theme="light"] .resource-pill { border-color: rgba(0,0,0,.08); }
    .resource-pill .dot {
        width: 8px; height: 8px; border-radius: 50%;
        background: var(--accent); flex-shrink: 0;
    }
</style>
@endpush

@section('content')
    @include('documents.page', ['document' => 'page.home'])
@endsection
