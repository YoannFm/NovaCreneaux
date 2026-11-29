@extends('layouts.app')
@section('content')
    {{-- API 5 : contenu personnalisable dans Parametres > E-mails, PDF et pages --}}
    @include('documents.page', ['document' => 'hooks.mes_passages'])
@endsection
