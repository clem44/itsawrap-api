@extends('admin.layouts.app')

@section('title', 'Ingredients')
@section('header', 'Ingredients')

@section('content')
    @include('admin.partials.catalog-index', [
        'singular' => 'Ingredient',
        'plural' => 'Ingredients',
        'routeName' => 'ingredients',
        'relationName' => 'allergens',
        'relationLabel' => 'Allergens',
        'relationIdsField' => 'allergen_ids',
    ])
@endsection
