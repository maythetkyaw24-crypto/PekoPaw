{{-- v6: Laravel's other error pages (403, 429, 503 …) extend errors::minimal; this file gives them the Peko Paw look too. --}}
@extends('errors.layout-peko')
@section('heading')
    @yield('message')
@endsection
@section('lead', 'Let’s get you back to somewhere familiar.')
@section('actions')
    <a class="btn btn-primary" href="{{ url('/') }}">Back to home</a>
@endsection
