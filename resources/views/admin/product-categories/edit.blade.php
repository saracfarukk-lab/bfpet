@extends('admin.layouts.app')

@section('title', $category->name)
@section('heading', 'Kategori: '.$category->name)

@section('content')
    @include('admin.product-categories._form')
@endsection
