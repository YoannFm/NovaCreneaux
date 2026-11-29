@extends('layouts.auth')
@section('title', 'Mot de passe oublié')

@section('page')
    @include('documents.page', ['document' => 'page.forgot_password'])
@endsection
