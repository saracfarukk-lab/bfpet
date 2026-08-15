@extends('admin.layouts.app')

@section('title', $attribute->name)
@section('heading', 'Özellik: '.$attribute->name)

@section('content')
    @include('admin.attributes._form')
@endsection
