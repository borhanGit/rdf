@extends('layouts.app')

@section('content')
    {{-- Render the running storefront behind the modal --}}
    @include('partials.storefront-home')

    <x-auth-modal mode="register" />
@endsection
