@extends('layouts.app')

@section('content')
    <div x-data="{ businesses: @js($businesses) }">
        <x-interactive-map businesses="businesses" closest="null" />
    </div>
@endsection
