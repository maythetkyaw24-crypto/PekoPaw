@extends('errors.layout-peko')
@section('title', 'Page expired')
@section('code', '419')
@section('heading')
    This page took a little <em>nap</em>
@endsection
@section('lead', 'For your safety, forms expire after a while. Go back, refresh the page and try again. You may need to type your details once more.')
@section('actions')
    <a class="btn btn-primary" href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}">Go back and try again</a>
    <a class="btn btn-ghost" href="{{ url('/') }}">Back to home</a>
@endsection
