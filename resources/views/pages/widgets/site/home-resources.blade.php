{{-- Ressources ou l'on peut encore reserver aujourd'hui (4 premieres) --}}
@if($bookableResources->isNotEmpty())
<div>
    <h5 class="mb-3 fw-bold" style="font-size:.9rem;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);">
        <i class="bi bi-collection me-1"></i> Où réserver aujourd'hui
    </h5>
    <div class="d-flex flex-wrap gap-2">
        @foreach($bookableResources->take(4) as $resource)
            <a href="{{ route('reservations.index') }}" class="resource-pill" style="text-decoration:none;">
                <span class="dot"></span>
                {{ $resource->name }}
                <small style="color:var(--text-muted);">
                    @if($resource->close_time) jusqu'à {{ substr($resource->close_time,0,5) }} @endif
                </small>
            </a>
        @endforeach
    </div>
</div>
@endif
