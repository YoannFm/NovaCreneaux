@extends('layouts.admin')
@php $pageTitle = 'Modèles des e-mails et des PDF'; @endphp
@section('content')

<p class="text-muted">Chaque e-mail et chaque PDF se construit comme une page : déplacez les blocs, changez les couleurs, les bordures, la police, mettez un mot en gras ou souligné. Un modèle non modifié garde sa présentation d'origine.</p>

@foreach($groups as $group => $types)
    <div class="card mb-4">
        <div class="card-header">{{ $group }}</div>
        <div class="list-group list-group-flush">
            @foreach($types as $type)
                <a href="{{ route('admin.documents.edit', $type->key) }}" class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-3">
                    <i class="bi {{ $type->kind === \App\Documents\DocumentType::PDF ? 'bi-file-earmark-pdf' : 'bi-envelope' }} fs-4 text-muted"></i>
                    <span class="flex-grow-1 min-w-0">
                        <span class="fw-semibold d-block">{{ $type->label }}</span>
                        <span class="small text-muted">{{ $type->description }}</span>
                    </span>
                    @if($designs->isCustomized($type))
                        <span class="badge bg-success">Personnalisé</span>
                    @endif
                    <i class="bi bi-chevron-right text-muted"></i>
                </a>
            @endforeach
        </div>
    </div>
@endforeach

@endsection
