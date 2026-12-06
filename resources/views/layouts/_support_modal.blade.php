{{-- Fenetre du bouton Support de l'administration : rejoindre le Discord, ecrire un e-mail au support ou ouvrir le depot public --}}
<div class="modal fade" id="supportModal" tabindex="-1" aria-labelledby="supportModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="supportModalLabel"><i class="bi bi-question-circle me-2"></i>Support</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <p class="mb-3">Une question, un problème, une idée ? Choisissez comment nous joindre.</p>
                <div class="d-grid gap-2">
                    <a href="{{ config('nova.support_discord') }}" class="btn btn-primary" target="_blank" rel="noopener noreferrer">
                        <i class="bi bi-discord me-2"></i>Rejoindre le Discord
                    </a>
                    <a href="{{ \App\Support\SupportMail::url() }}" class="btn btn-outline-primary">
                        <i class="bi bi-envelope me-2"></i>Envoyer un e-mail
                    </a>
                    <a href="https://github.com/{{ config('nova.repo') }}" class="btn btn-outline-secondary" target="_blank" rel="noopener noreferrer">
                        <i class="bi bi-github me-2"></i>Voir le projet sur GitHub
                    </a>
                </div>
                <p class="small text-muted mt-3 mb-0">L'e-mail s'ouvre dans votre messagerie, avec l'adresse du site et sa version déjà indiquées.</p>
            </div>
        </div>
    </div>
</div>
