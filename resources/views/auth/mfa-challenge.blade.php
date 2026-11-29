@extends('layouts.auth')
@section('title', 'Double authentification')

@section('page')
    @include('documents.page', ['document' => 'page.mfa'])
@endsection
