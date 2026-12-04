@extends('errors.layout-peko')
@section('title', 'Page not found')
@section('code', '404')
@section('heading')
    Looks like this pup got <em>lost</em>
@endsection
@section('lead', 'We sniffed everywhere but couldn’t find this page. It may have moved, or the link has a small typo.')
@section('actions')
    <a class="btn btn-primary" href="{{ url('/') }}">Back to home</a>
    <a class="btn btn-ghost" href="{{ url('/shop') }}">Go to the shop</a>
@endsection
