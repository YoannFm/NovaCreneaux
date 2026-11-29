{{-- Choix du jour et creneaux de chaque ressource, avec le bouton Reserver. Variables : $resources, $dates, $statuses... --}}
{{-- Selecteur de date --}}
@php
    $tomorrow    = now()->addDay()->toDateString();
    $visibleDates = array_slice($dates, 0, 7);
    $hiddenDates  = array_slice($dates, 7);
@endphp
<div class="date-tabs" id="date-tabs">
    @foreach($visibleDates as $d)
    @php
        $dt = \Carbon\Carbon::parse($d)->locale('fr');
        if ($d === $today)    $label = "Aujourd'hui";
        elseif ($d === $tomorrow) $label = 'Demain';
        else                      $label = $dt->isoFormat('dddd');
    @endphp
    <a href="#" class="date-tab {{ $loop->first ? 'active' : '' }}" data-date="{{ $d }}">
        <div>
            <div class="dt-day">{{ $dt->format('d') }}</div>
        </div>
        <div>
            <div class="dt-name {{ $d === $today ? 'is-today' : '' }}">{{ $label }}</div>
            <div class="dt-label">{{ $dt->isoFormat('MMMM YYYY') }}</div>
        </div>
    </a>
    @endforeach

    @foreach($hiddenDates as $d)
    @php $dt = \Carbon\Carbon::parse($d)->locale('fr'); @endphp
    <a href="#" class="date-tab extra-date d-none" data-date="{{ $d }}">
        <div>
            <div class="dt-day">{{ $dt->format('d') }}</div>
        </div>
        <div>
            <div class="dt-name">{{ $dt->isoFormat('dddd') }}</div>
            <div class="dt-label">{{ $dt->isoFormat('MMMM YYYY') }}</div>
        </div>
    </a>
    @endforeach
</div>
@if(count($hiddenDates) > 0)
<div class="mb-3 text-center">
    <button id="show-more-dates" class="btn btn-sm btn-outline-secondary" style="font-size:.8rem;">
        <i class="bi bi-chevron-down me-1"></i> Voir plus ({{ count($hiddenDates) }} jours supplémentaires)
    </button>
</div>
@endif

{{-- Ressources --}}
@forelse($resources as $resource)
<div class="resource-card">
    <div class="resource-card-header">
        <div>
            <div class="resource-name">
                <i class="bi bi-building"></i> {{ $resource->name }}
            </div>
            @if($resource->description)
                <div class="resource-desc">{{ $resource->description }}</div>
            @endif
        </div>
        @if($resource->open_time && $resource->close_time)
        <div class="resource-hours">
            <i class="bi bi-clock"></i>
            Nouveau jour à {{ substr($resource->open_time,0,5) }} · le jour même jusqu'à {{ substr($resource->close_time,0,5) }}
        </div>
        @endif
    </div>

    {{-- Panneau par date --}}
    @foreach($dates as $date)
    @php
        $check       = $resource->canReserveFor($date, $advanceDays);
        $isFirst     = $loop->first;
        $totalSlots  = $resource->activeSlots->count();
        $availSlots  = $resource->activeSlots->filter(fn($s) => ($counts[$s->id][$date] ?? $s->max_capacity) > 0)->count();
        $totalPlaces = $resource->activeSlots->sum('max_capacity');
        $takenPlaces = $resource->activeSlots->sum(fn($s) => $s->max_capacity - ($counts[$s->id][$date] ?? $s->max_capacity));
        $fillPct     = $totalPlaces > 0 ? round($takenPlaces / $totalPlaces * 100) : 0;
        $gaugeColor  = $fillPct >= 90 ? '#ef4444' : ($fillPct >= 60 ? '#f59e0b' : 'var(--accent-text)');
    @endphp
    <div class="date-panel {{ $isFirst ? '' : 'd-none' }}" data-panel="{{ $date }}">

        @if(!$check['allowed'])
        <div class="px-4 py-3 d-flex align-items-center gap-2" style="border-bottom:1px solid rgba(255,255,255,.05);">
            <span class="resource-closed-badge">
                <i class="bi bi-lock"></i> {{ $check['reason'] ?? 'Réservations fermées' }}
            </span>
        </div>
        @else
        {{-- Recap occupancy --}}
        <div style="padding:.9rem 1.5rem .6rem;border-bottom:1px solid rgba(255,255,255,.05);">
            <div class="d-flex align-items-center justify-content-between mb-1" style="font-size:.78rem;">
                <span style="color:var(--text-muted);font-weight:600;text-transform:uppercase;letter-spacing:.5px;">
                    Occupation globale
                </span>
                <span style="font-weight:700;color:{{ $gaugeColor }};">{{ $fillPct }}%</span>
            </div>
            <div style="height:6px;border-radius:3px;background:rgba(255,255,255,.08);overflow:hidden;">
                <div style="height:100%;width:{{ $fillPct }}%;background:{{ $gaugeColor }};border-radius:3px;transition:width .5s ease;"></div>
            </div>
            <div style="font-size:.72rem;color:var(--text-muted);margin-top:.35rem;">
                {{ $takenPlaces }} place{{ $takenPlaces > 1 ? 's' : '' }} occupée{{ $takenPlaces > 1 ? 's' : '' }}
                sur {{ $totalPlaces }} &middot;
                {{ $availSlots }} créneau{{ $availSlots > 1 ? 'x' : '' }} disponible{{ $availSlots > 1 ? 's' : '' }}
            </div>
        </div>
        @endif

        {{-- Grille des créneaux --}}
        @php $cols = min($resource->activeSlots->count(), 5); @endphp
        <div class="slots-grid" style="grid-template-columns: repeat({{ max($cols, 1) }}, 1fr);">

            @forelse($resource->activeSlots as $slot)
            @php
                $available  = $counts[$slot->id][$date] ?? $slot->max_capacity;
                $refusal    = $statuses[$slot->id][$date];
                $canBook    = $refusal === null;
                [$btnIcon, $btnLabel] = match ($refusal['code'] ?? null) {
                    null                          => ['check-circle', 'Réserver'],
                    'already_booked'              => ['bookmark-check', 'Réservé'],
                    'slot_full'                   => ['x-circle', 'Complet'],
                    'slot_started'                => ['hourglass-bottom', 'Commencé'],
                    'daily_limit', 'weekly_limit' => ['slash-circle', 'Limite atteinte'],
                    'banned'                      => ['person-lock', 'Suspendu'],
                    default                       => ['lock', 'Fermé'],
                };
                $slotFill   = $slot->max_capacity > 0
                    ? round(($slot->max_capacity - $available) / $slot->max_capacity * 100)
                    : 100;
                $slotColor  = $slotFill >= 90 ? '#ef4444' : ($slotFill >= 60 ? '#f59e0b' : 'var(--accent-text)');
            @endphp
            <div class="slot-item {{ $canBook ? 'available' : 'full' }}" @if($refusal) title="{{ $refusal['error'] }}" @endif>
                <div class="slot-time">
                    {{ substr($slot->start_time,0,5) }} - {{ substr($slot->end_time,0,5) }}
                </div>
                <div class="slot-name">{{ $slot->name }}</div>

                {{-- Jauge --}}
                <div class="slot-gauge-wrap">
                    <div class="slot-gauge-bar">
                        <div class="slot-gauge-fill" style="width:{{ $slotFill }}%;background:{{ $slotColor }};"></div>
                    </div>
                    <div class="slot-gauge-labels">
                        <span class="slot-gauge-avail" style="color:{{ $slotColor }};">
                            {{ $available }} libre{{ $available > 1 ? 's' : '' }}
                        </span>
                        <span class="slot-gauge-total">/ {{ $slot->max_capacity }}</span>
                    </div>
                </div>

                <form method="POST" action="{{ route('reservations.store') }}">
                    @csrf
                    <input type="hidden" name="slot_id" value="{{ $slot->id }}">
                    <input type="hidden" name="reservation_date" value="{{ $date }}">
                    <button type="submit" class="slot-btn {{ $canBook ? 'can-book' : 'cant-book' }}" @disabled(!$canBook)>
                        <i class="bi bi-{{ $btnIcon }} me-1"></i> {{ $btnLabel }}
                    </button>
                </form>
            </div>
            @empty
            <div class="empty-state" style="grid-column:1/-1">
                <i class="bi bi-calendar-x"></i>
                Aucun créneau configuré pour cette ressource.
            </div>
            @endforelse
        </div>
    </div>
    @endforeach

</div>
@empty
<div class="empty-state">
    <i class="bi bi-building-slash"></i>
    <p>Aucune ressource disponible pour le moment.</p>
</div>
@endforelse

@push('footer-scripts')
<script>
(function () {
    var tabs   = document.querySelectorAll('.date-tab');
    var panels = document.querySelectorAll('.date-panel');

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function (e) {
            e.preventDefault();
            var date = this.dataset.date;

            tabs.forEach(function (t) { t.classList.remove('active'); });
            this.classList.add('active');

            panels.forEach(function (p) {
                p.classList.toggle('d-none', p.dataset.panel !== date);
            });
        });
    });

    // Bouton "Voir plus" pour les dates au-delà de 7
    var showMoreBtn = document.getElementById('show-more-dates');
    if (showMoreBtn) {
        showMoreBtn.addEventListener('click', function () {
            var extras = document.querySelectorAll('.date-tab.extra-date');
            extras.forEach(function (t) { t.classList.remove('d-none'); });
            this.style.display = 'none';
        });
    }
})();
</script>
@endpush
