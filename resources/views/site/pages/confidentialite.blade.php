@extends('layouts.site')
{{-- Texte : App\Support\PagesLegales (partagé avec l'application, GET /api/v1/pages/confidentialite). --}}
@php($page = \App\Support\PagesLegales::page('confidentialite'))
@section('title', $page['titre_seo'])
@section('description', $page['description_seo'])

@section('content')
    @include('site.pages._legal', ['page' => $page])
@endsection
