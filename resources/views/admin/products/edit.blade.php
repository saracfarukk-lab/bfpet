@extends('admin.layouts.app')

@section('title', $product->name)

@section('content')
    @include('admin.products._form')
@endsection
