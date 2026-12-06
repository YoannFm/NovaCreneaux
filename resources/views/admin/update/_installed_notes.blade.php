{{-- Notes de la version installee (UpdateController::notes), chargees dans l'onglet de la page Mise a jour --}}
@if($notes && trim($notes['changelog']) !== '')
    @if($notes['published_at'])
        <p class="text-muted small">Publiée le {{ \Illuminate\Support\Carbon::parse($notes['published_at'])->translatedFormat('j F Y') }}</p>
    @endif
    <div class="update-changelog">{!! \App\Support\SafeMarkdown::toHtml($notes['changelog']) !!}</div>
    <a href="{{ $notes['url'] }}" class="small d-inline-block mt-3" target="_blank" rel="noopener noreferrer">Voir la version {{ $version }} sur GitHub</a>
@else
    <p class="text-muted mb-0">Les notes de la version {{ $version }} ne sont pas disponibles pour l'instant (GitHub injoignable ou version sans notes).</p>
@endif
