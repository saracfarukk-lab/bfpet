@extends('admin.layouts.app')

@section('title', $post->title)

@section('content')
    @include('admin.posts._form')
@endsection
