@extends('admin.layouts.app')

@section('title', $tag->name)
@section('heading', 'Etiket: '.$tag->name)

@section('content')
    @include('admin.product-tags._form')
@endsection
