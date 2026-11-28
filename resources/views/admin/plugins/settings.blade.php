@extends('layouts.admin')
@php $pageTitle = 'Extensions - ' . $plugin->name(); @endphp
@section('content')

<p class="mb-3"><a href="{{ route('admin.plugins.index') }}" class="small"><i class="bi bi-arrow-left"></i> Extensions</a></p>

<div class="card">
    <div class="card-header">Réglages de {{ $plugin->name() }}</div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.plugins.settings.update', $plugin->id) }}">
            @csrf @method('PUT')

            @foreach($plugin->settings() as $key => $spec)
                @php
                    $id = "setting_{$key}";
                    $value = old("settings.{$key}", $values[$key]);
                @endphp
                <div class="mb-4 pb-4 {{ $loop->last ? '' : 'border-bottom' }}">
                    @if($spec['type'] === 'boolean')
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <label class="fw-medium" for="{{ $id }}">{{ $spec['label'] }}</label>
                                @if($spec['help'])<div class="form-text mt-0">{{ $spec['help'] }}</div>@endif
                            </div>
                            <div class="form-check form-switch mb-0">
                                {{-- Une case decochee n'envoie rien : le champ cache envoie 0 --}}
                                <input type="hidden" name="settings[{{ $key }}]" value="0">
                                <input class="form-check-input" type="checkbox" id="{{ $id }}" name="settings[{{ $key }}]" value="1"
                                       style="width:2.5rem;height:1.25rem;cursor:pointer;" @checked((bool) $value)>
                            </div>
                        </div>
                    @else
                        <label class="form-label fw-semibold" for="{{ $id }}">{{ $spec['label'] }}</label>
                        @if($spec['help'])<div class="form-text mb-2">{{ $spec['help'] }}</div>@endif
                        @if($spec['type'] === 'select')
                            <select id="{{ $id }}" name="settings[{{ $key }}]" class="form-select @error("settings.{$key}") is-invalid @enderror">
                                @foreach($spec['options'] as $option => $label)
                                    <option value="{{ $option }}" @selected((string) $value === (string) $option)>{{ $label }}</option>
                                @endforeach
                            </select>
                        @elseif($spec['type'] === 'number')
                            <input type="number" id="{{ $id }}" name="settings[{{ $key }}]" value="{{ $value }}" step="1"
                                   @if($spec['min'] !== null) min="{{ $spec['min'] }}" @endif @if($spec['max'] !== null) max="{{ $spec['max'] }}" @endif
                                   class="form-control @error("settings.{$key}") is-invalid @enderror" style="max-width:12rem">
                        @else
                            <input type="text" id="{{ $id }}" name="settings[{{ $key }}]" value="{{ $value }}" maxlength="{{ \App\Plugins\Manifest::SETTING_TEXT_MAX }}"
                                   class="form-control @error("settings.{$key}") is-invalid @enderror">
                        @endif
                    @endif
                    @error("settings.{$key}")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
            @endforeach

            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Enregistrer</button>
        </form>
    </div>
</div>

@endsection
