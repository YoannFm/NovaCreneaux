{{-- Chiffres du jour : creneaux et ressources encore reservables, mes reservations a venir --}}
<div class="row g-3">
    <div class="col-sm-6 col-lg-4">
        <div class="stat-card">
            <div class="stat-icon" style="background:rgba(239,183,2,.15);color:var(--accent-text);">
                <i class="bi bi-calendar-check"></i>
            </div>
            <div>
                <div class="stat-value">{{ $slotsAvailableToday }}</div>
                <div class="stat-label">Créneaux disponibles aujourd'hui</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-4">
        <div class="stat-card">
            <div class="stat-icon" style="background:rgba(34,197,94,.12);color:#22c55e;">
                <i class="bi bi-bookmark-check"></i>
            </div>
            <div>
                <div class="stat-value">{{ $totalUpcoming }}</div>
                <div class="stat-label">Mes réservations à venir</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-4">
        <div class="stat-card">
            <div class="stat-icon" style="background:rgba(99,102,241,.15);color:#818cf8;">
                <i class="bi bi-collection"></i>
            </div>
            <div>
                <div class="stat-value">{{ $bookableResources->count() }}</div>
                <div class="stat-label">Ressources disponibles aujourd'hui</div>
            </div>
        </div>
    </div>
</div>
