@extends('admin.layouts.app')

@section('title', 'Allergens')
@section('header', 'Allergens')

@section('content')
    @include('admin.partials.catalog-index', [
        'singular' => 'Allergen',
        'plural' => 'Allergens',
        'routeName' => 'allergens',
        'relationName' => 'ingredients',
        'relationLabel' => 'Ingredients',
        'relationIdsField' => 'ingredient_ids',
    ])
@endsection
