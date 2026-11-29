@extends('layouts.auth')
@section('title', 'Connexion')

@section('page')
    @include('documents.page', ['document' => 'page.login'])
@endsection
