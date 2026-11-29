@extends('layouts.auth')
@section('title', 'Code de récupération')

@section('page')
    @include('documents.page', ['document' => 'page.mfa_recovery'])
@endsection
