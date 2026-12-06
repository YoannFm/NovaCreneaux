{{--
    Gabarit de l'assistant d'installation. Chaque page donne son etape : @extends('install.layout', ['step' => 'database']),
    puis les sections title (titre de la page), lead (phrase d'explication) et content.
    Aucune lecture en base ni en reglage : sur un site neuf, la base n'est pas encore configuree. Theme clair ou sombre :
    choix du visiteur (localStorage "nc-theme", partage avec le reste du site), sinon celui de l'appareil.
--}}
@php
    $steps = [
        'welcome' => ['Bienvenue', 'bi-stars'],
        'prerequisites' => ['Prérequis', 'bi-clipboard-check'],
        'database' => ['Base de données', 'bi-database'],
        'site' => ['Votre site', 'bi-globe2'],
        'admin' => ['Administrateur', 'bi-person-lock'],
    ];
    $position = array_search($step, array_keys($steps), true);
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>@yield('title') - Installation de NovaCreneaux</title>
    @include('partials.favicon', ['fixed' => true])
    <script>
    (function () {
        var pref = localStorage.getItem('nc-theme') || 'system';
        var dark = pref === 'dark' || (pref === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
    })();
    </script>
    {{-- Fichiers servis par le site : aucune ressource tierce (CDN, polices en ligne) ne voit l'adresse IP de l'installateur --}}
    <link href="{{ asset('assets/vendor/admin.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
    <style>
        :root {
            --accent: #efb703; --accent-text: #8a6500; --on-solid: #1a1a1a;
            --page-bg: #eef0f4; --card-bg: #ffffff; --card-border: #e3e6ec; --soft-bg: #f6f7f9;
            --text: #1a1a2e; --text-muted: #6b7280; --ok: #16a34a; --ko: #dc2626;
            --glow-1: rgba(239, 183, 3, .28); --glow-2: rgba(41, 120, 255, .18);
        }
        [data-bs-theme="dark"] {
            --accent-text: #efb703;
            --page-bg: #0f1014; --card-bg: #1b1c21; --card-border: #2c2d34; --soft-bg: #23242a;
            --text: #e5e7eb; --text-muted: #9ca3af; --ok: #22c55e; --ko: #f87171;
            --glow-1: rgba(239, 183, 3, .16); --glow-2: rgba(41, 120, 255, .16);
        }
        body {
            min-height: 100vh; margin: 0; padding: 2.5rem 1rem; color: var(--text);
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            background: var(--page-bg);
        }
        body::before { /* halos fixes : background-attachment: fixed n'est pas gere par tous les telephones */
            content: ''; position: fixed; inset: 0; z-index: -1; pointer-events: none;
            background:
                radial-gradient(40rem 30rem at 0% 0%, var(--glow-1), transparent 70%),
                radial-gradient(45rem 35rem at 100% 100%, var(--glow-2), transparent 70%);
        }
        .installer { max-width: 680px; margin: 0 auto; }
        .installer-card {
            position: relative; background: var(--card-bg); border: 1px solid var(--card-border); border-radius: 1rem;
            box-shadow: 0 1.5rem 3rem rgba(15, 16, 20, .12); padding: 2.5rem 2.75rem;
        }
        .installer-brand { text-align: center; }
        .installer-logo { font-size: 1.9rem; font-weight: 800; letter-spacing: -.02em; color: var(--accent-text); }
        .installer-logo .bi { color: var(--accent); }
        .installer-heading { font-size: 2.4rem; font-weight: 800; margin: .25rem 0 1.75rem; color: var(--text); }

        .installer-steps { display: flex; list-style: none; padding: 0; margin: 0 0 2rem; counter-reset: step; }
        .installer-steps li { flex: 1; position: relative; text-align: center; font-size: .78rem; color: var(--text-muted); }
        .installer-steps li::before {
            content: ''; position: absolute; top: 1.05rem; left: -50%; width: 100%; height: 2px; background: var(--card-border);
        }
        .installer-steps li:first-child::before { display: none; }
        .installer-steps .step-dot {
            position: relative; z-index: 1; display: flex; align-items: center; justify-content: center; margin: 0 auto .4rem;
            width: 2.2rem; height: 2.2rem; border-radius: 50%; background: var(--soft-bg); border: 2px solid var(--card-border);
            font-size: 1rem;
        }
        .installer-steps .is-done { color: var(--text); }
        .installer-steps .is-done::before, .installer-steps .is-current::before { background: var(--accent); }
        .installer-steps .is-done .step-dot { background: var(--accent); border-color: var(--accent); color: var(--on-solid); }
        .installer-steps .is-current { color: var(--text); font-weight: 600; }
        .installer-steps .is-current .step-dot { border-color: var(--accent); color: var(--accent-text); box-shadow: 0 0 0 4px var(--glow-1); }

        .installer-title { font-size: 1.35rem; font-weight: 700; margin-bottom: .35rem; }
        .installer-lead { color: var(--text-muted); margin-bottom: 1.5rem; }
        .installer-card .form-label { font-weight: 600; font-size: .875rem; }
        .installer-card .form-control, .installer-card .form-select { padding: .6rem .8rem; background-color: var(--soft-bg); border-color: var(--card-border); color: var(--text); }
        .installer-card .form-control:focus, .installer-card .form-select:focus { border-color: var(--accent); box-shadow: 0 0 0 3px var(--glow-1); }
        .installer-card .form-text { color: var(--text-muted); }

        .installer-actions { display: flex; gap: .75rem; justify-content: space-between; align-items: center; margin-top: 2rem; }
        .btn-install { background: var(--accent); border: 0; color: var(--on-solid); font-weight: 600; padding: .65rem 1.4rem; }
        .btn-install:hover, .btn-install:focus { background: color-mix(in srgb, var(--accent) 85%, black); color: var(--on-solid); }
        .btn-back { color: var(--text-muted); text-decoration: none; }
        .btn-back:hover { color: var(--text); }

        .installer-list { border: 1px solid var(--card-border); border-radius: .75rem; overflow: hidden; margin: 0; padding: 0; list-style: none; }
        .installer-list li { padding: .8rem 1rem; border-top: 1px solid var(--card-border); }
        .installer-list li:first-child { border-top: 0; }
        .installer-check { display: flex; justify-content: space-between; align-items: center; gap: 1rem; }
        .installer-check .bi-check-circle-fill { color: var(--ok); }
        .installer-check .bi-x-circle-fill { color: var(--ko); }
        .installer-hint { margin-top: .5rem; font-size: .85rem; color: var(--text-muted); }
        .installer-hint code { display: inline-block; margin-top: .25rem; padding: .15rem .45rem; border-radius: .3rem; background: var(--soft-bg); color: var(--text); word-break: break-all; }
        .installer-notice { display: flex; gap: .75rem; align-items: flex-start; padding: .9rem 1rem; border-radius: .75rem; margin: 1.25rem 0 0; }
        .installer-notice .bi { font-size: 1.2rem; line-height: 1.2; }
        .installer-notice.is-ok { background: color-mix(in srgb, var(--ok) 12%, transparent); color: var(--ok); }
        .installer-notice.is-ko { background: color-mix(in srgb, var(--ko) 12%, transparent); color: var(--ko); }
        .installer-notice.is-info { background: var(--soft-bg); color: var(--text-muted); }

        .installer-choices { display: grid; grid-template-columns: 1fr 1fr; gap: .75rem; }
        .installer-choice { position: relative; display: block; padding: .9rem 1rem; border: 1px solid var(--card-border); border-radius: .75rem; background: var(--soft-bg); cursor: pointer; }
        .installer-choice input { position: absolute; opacity: 0; }
        .installer-choice small { display: block; color: var(--text-muted); }
        .installer-choice:has(input:checked) { border-color: var(--accent); box-shadow: 0 0 0 3px var(--glow-1); }
        .installer-choice:has(input:focus-visible) { outline: 2px solid var(--accent); }

        .installer-done { text-align: center; padding: 1rem 0 .5rem; }
        .installer-done .bi { font-size: 3.5rem; color: var(--ok); }

        .installer-theme { position: absolute; top: 1rem; right: 1rem; color: var(--text-muted); }
        .installer-footer { text-align: center; font-size: .8rem; color: var(--text-muted); margin-top: 1.25rem; }

        @media (max-width: 575.98px) {
            body { padding: 1rem .75rem; }
            .installer-card { padding: 1.75rem 1.25rem; }
            .installer-brand { padding-top: 1.25rem; }
            .installer-logo { font-size: 1.6rem; }
            .installer-heading { font-size: 1.9rem; margin-bottom: 1.25rem; }
            .installer-steps .step-label { display: none; }
            .installer-steps .is-current .step-label { display: block; position: absolute; left: 50%; transform: translateX(-50%); white-space: nowrap; }
            .installer-steps { margin-bottom: 2.75rem; }
            .installer-choices { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<main class="installer">
    <div class="installer-card">
        <button type="button" class="btn btn-sm installer-theme" data-theme-toggle title="Changer de thème" aria-label="Changer de thème">
            <i class="bi bi-circle-half"></i>
        </button>
        <div class="installer-brand">
            <div class="installer-logo"><i class="bi bi-calendar-check"></i> NovaCreneaux</div>
            <h1 class="installer-heading">Installation</h1>
        </div>

        <ol class="installer-steps" aria-label="Étapes de l'installation">
            @foreach($steps as $key => [$label, $icon])
                @php $index = $loop->index; @endphp
                <li @class(['is-done' => $index < $position, 'is-current' => $index === $position]) @if($index === $position) aria-current="step" @endif>
                    <span class="step-dot"><i class="bi {{ $index < $position ? 'bi-check-lg' : $icon }}"></i></span>
                    <span class="step-label">{{ $label }}</span>
                </li>
            @endforeach
        </ol>

        <h2 class="installer-title">@yield('title')</h2>
        <p class="installer-lead">@yield('lead')</p>

        @if($errors->any())
            <div class="installer-notice is-ko mt-0 mb-4" role="alert"><i class="bi bi-exclamation-triangle-fill"></i><div>{{ $errors->first() }}</div></div>
        @endif

        @yield('content')
    </div>
    <p class="installer-footer">NovaCreneaux {{ config('nova.version') }} · logiciel libre sous licence MIT</p>
</main>
<script>
// Theme : clair, sombre, puis celui de l'appareil. Mot de passe : bouton pour l'afficher.
document.querySelector('[data-theme-toggle]').addEventListener('click', function () {
    var next = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
    localStorage.setItem('nc-theme', next);
    document.documentElement.setAttribute('data-bs-theme', next);
});
document.querySelectorAll('[data-reveal]').forEach(function (button) {
    button.addEventListener('click', function () {
        var input = document.getElementById(button.dataset.reveal);
        var shown = input.type === 'text';
        input.type = shown ? 'password' : 'text';
        button.querySelector('.bi').className = 'bi ' + (shown ? 'bi-eye' : 'bi-eye-slash');
        button.setAttribute('aria-label', shown ? 'Afficher le mot de passe' : 'Masquer le mot de passe');
    });
});
</script>
</body>
</html>
