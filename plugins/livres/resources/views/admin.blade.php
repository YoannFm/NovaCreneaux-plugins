@extends('layouts.admin')
@php $pageTitle = 'Livres'; @endphp
@section('content')

@if($resources->isEmpty())
    <div class="alert alert-info">Créez d'abord une ressource (le CDI, une salle) : chaque ressource peut avoir son catalogue de livres.</div>
@else
    @if($resources->count() > 1)
        <ul class="nav nav-pills mb-3 flex-wrap gap-1">
            @foreach($resources as $item)
                <li class="nav-item">
                    <a class="nav-link {{ $item->is($resource) ? 'active' : '' }}" href="{{ route('admin.plugin.livres.index', ['ressource' => $item->id]) }}">
                        {{ $item->name }}
                        @unless($catalogs->get($item->id)?->is_active)<span class="badge bg-secondary ms-1">sans catalogue</span>@endunless
                    </a>
                </li>
            @endforeach
        </ul>
    @endif

    @if($catalog->is_active)
        <div class="row g-4 mb-4">
            <div class="col-xl-8">@include('livres::admin._loans')</div>
            <div class="col-xl-4">@include('livres::admin._lend')</div>
        </div>
        @include('livres::admin._catalog')
        <div class="row g-4 mb-4">
            <div class="col-xl-7">@include('livres::admin._book_form')</div>
            <div class="col-xl-5">@include('livres::admin._transfer')</div>
        </div>
    @else
        <div class="alert alert-info">
            {{ $resource->name }} n'a pas de catalogue de livres{{ $catalogs->has($resource->id) ? ' ouvert' : '' }} :
            ouvrez-le dans les réglages ci-dessous.{{ $catalogs->has($resource->id) ? ' Ses livres sont gardés.' : '' }}
        </div>
    @endif

    @include('livres::admin._setup')
    @if($roles)
        @include('livres::admin._limits')
    @endif
@endif

@endsection
