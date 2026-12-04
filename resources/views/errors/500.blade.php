@extends('errors.layout-peko')
@section('title', 'Something went wrong')
@section('code', '500')
@section('heading')
    Oops, something went wrong on <em>our side</em>
@endsection
@section('lead', 'It’s not you, it’s us. Please try again in a moment. If it keeps happening, call us and we’ll sort it out.')
@section('actions')
    <a class="btn btn-primary" href="javascript:location.reload()">Try again</a>
    <a class="btn btn-ghost" href="{{ url('/') }}">Back to home</a>
@endsection
