{{-- Messages de la page Reserver : erreur de la derniere reservation, suspension du compte. Variable : $statuses --}}
@if($errors->any())
<div class="alert alert-danger mb-3 py-2 px-3" style="font-size:.85rem;">
    <i class="bi bi-exclamation-circle me-1"></i> {{ $errors->first() }}
</div>
@endif

@php $suspension = collect($statuses)->flatten(1)->first(fn ($refusal) => ($refusal['code'] ?? null) === 'banned'); @endphp
@if($suspension)
<div class="alert alert-warning d-flex align-items-start gap-2 mb-4">
    <i class="bi bi-person-lock mt-1"></i><div>{{ $suspension['error'] }}</div>
</div>
@endif
