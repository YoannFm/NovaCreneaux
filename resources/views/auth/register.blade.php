@extends('layouts.auth')
@section('title', 'Inscription')

@section('page')
    @include('documents.page', ['document' => 'page.register'])
@endsection
