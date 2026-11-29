{{-- Messages de la page (confirmation, erreur de session, premiere erreur du formulaire) --}}
@if(session('status'))
<div class="auth-success">
    <i class="bi bi-check-circle-fill"></i> {{ session('status') }}
</div>
@endif

@if(session('error'))
<div class="auth-error">
    <i class="bi bi-exclamation-circle-fill flex-shrink-0" style="margin-top:.1rem;"></i>
    <span>{{ session('error') }}</span>
</div>
@endif

@if($errors->any())
<div class="auth-error">
    <i class="bi bi-exclamation-circle-fill flex-shrink-0" style="margin-top:.1rem;"></i>
    <span>{{ $errors->first() }}</span>
</div>
@endif
