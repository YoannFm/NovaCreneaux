{{-- Mes prochaines reservations (3 premieres) et lien vers toutes --}}
<h5 class="mb-3 fw-bold" style="font-size:.9rem;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);">
    <i class="bi bi-clock me-1"></i> A venir
</h5>
<div class="stat-card" style="flex-direction:column;align-items:stretch;padding:1.25rem;">
    @forelse($upcoming as $resa)
    <div class="upcoming-item">
        <div class="upcoming-date-badge">
            <div class="day">{{ \Carbon\Carbon::parse($resa->reservation_date)->format('d') }}</div>
            <div class="mon">{{ \Carbon\Carbon::parse($resa->reservation_date)->translatedFormat('M') }}</div>
        </div>
        <div>
            <div class="upcoming-slot">{{ $resa->slot->name ?? '-' }}</div>
            <div class="upcoming-res">
                {{ $resa->slot->resource->name ?? '' }}
                @if($resa->slot)
                    &middot; {{ substr($resa->slot->start_time,0,5) }} - {{ substr($resa->slot->end_time,0,5) }}
                @endif
            </div>
        </div>
    </div>
    @empty
    <div class="text-center py-3" style="color:var(--text-muted);">
        <i class="bi bi-calendar-x d-block mb-2" style="font-size:2rem;opacity:.4;"></i>
        <span style="font-size:.85rem;">Aucune réservation à venir</span>
    </div>
    @endforelse

    @if($totalUpcoming > 3)
    <a href="{{ route('reservations.my') }}" class="d-block text-center mt-3"
       style="font-size:.8rem;font-weight:600;color:var(--accent-text);text-decoration:none;">
        Voir toutes les réservations ({{ $totalUpcoming }})
    </a>
    @elseif($upcoming->isEmpty())
    <a href="{{ route('reservations.index') }}" class="btn btn-primary btn-sm w-100 mt-2">
        <i class="bi bi-calendar-plus me-1"></i> Faire une réservation
    </a>
    @endif
</div>
