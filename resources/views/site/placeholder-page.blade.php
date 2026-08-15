@extends('site.layouts.app')

@section('content')
    <div class="sf-wrap max-w-xl py-16 text-center">
        <h1 class="text-3xl font-medium text-gray-950">{{ $heading }}</h1>
        <p class="mt-4 text-gray-600">{{ $message }}</p>
        <a href="/" class="sf-btn-primary mt-8">Alışverişe dön</a>
    </div>
@endsection
