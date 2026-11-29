{{-- Acces rapides : reserver, mes reservations, mon profil, administration (administrateurs) --}}
<h5 class="mb-3 fw-bold" style="font-size:.9rem;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);">
    <i class="bi bi-lightning-charge me-1"></i> Accès rapides
</h5>
<div class="row g-3">
    <div class="col-sm-6">
        <a href="{{ route('reservations.index') }}" class="quick-card">
            <div class="qc-icon" style="background:rgba(239,183,2,.15);color:var(--accent-text);">
                <i class="bi bi-calendar-plus"></i>
            </div>
            <div class="qc-title">Réserver un créneau</div>
            <p class="qc-desc">Consultez les disponibilités et réservez votre place pour aujourd'hui ou demain.</p>
            <div class="qc-arrow"><i class="bi bi-arrow-right"></i> Voir les créneaux</div>
        </a>
    </div>
    <div class="col-sm-6">
        <a href="{{ route('reservations.my') }}" class="quick-card">
            <div class="qc-icon" style="background:rgba(34,197,94,.12);color:#22c55e;">
                <i class="bi bi-bookmark-check"></i>
            </div>
            <div class="qc-title">Mes réservations</div>
            <p class="qc-desc">Retrouvez l'historique de vos réservations et annulez si nécessaire.</p>
            <div class="qc-arrow"><i class="bi bi-arrow-right"></i> Voir mes réservations</div>
        </a>
    </div>
    <div class="col-sm-6">
        <a href="{{ route('profile.edit') }}" class="quick-card">
            <div class="qc-icon" style="background:rgba(99,102,241,.15);color:#818cf8;">
                <i class="bi bi-person-circle"></i>
            </div>
            <div class="qc-title">Mon profil</div>
            <p class="qc-desc">Modifiez vos informations personnelles et vos préférences de thème.</p>
            <div class="qc-arrow"><i class="bi bi-arrow-right"></i> Gerer mon profil</div>
        </a>
    </div>
    @if(auth()->user()->isAdmin())
    <div class="col-sm-6">
        <a href="{{ route('admin.dashboard') }}" class="quick-card">
            <div class="qc-icon" style="background:rgba(239,68,68,.1);color:#ef4444;">
                <i class="bi bi-shield-check"></i>
            </div>
            <div class="qc-title">Panel administrateur</div>
            <p class="qc-desc">Gérez les ressources, utilisateurs, réservations et paramètres du site.</p>
            <div class="qc-arrow"><i class="bi bi-arrow-right"></i> Acceder au panel</div>
        </a>
    </div>
    @endif
</div>
