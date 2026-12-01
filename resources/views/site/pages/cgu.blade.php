@extends('layouts.site')
{{-- Texte : App\Support\PagesLegales (partagé avec l'application, GET /api/v1/pages/conditions-utilisation). --}}
@php($page = \App\Support\PagesLegales::page('conditions-utilisation'))
@section('title', $page['titre_seo'])
@section('description', $page['description_seo'])

@section('content')
    @include('site.pages._legal', ['page' => $page])
@endsection
