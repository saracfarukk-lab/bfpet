@extends('admin.layouts.app')

@section('title', $brand->name)
@section('heading', 'Marka: '.$brand->name)

@section('content')
    @include('admin.brands._form')
@endsection
