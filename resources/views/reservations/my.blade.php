@extends('layouts.app')
@php $pageTitle = 'Mes reservations'; @endphp
@section('content')
    @include('documents.page', ['document' => 'page.my_reservations'])
@endsection
