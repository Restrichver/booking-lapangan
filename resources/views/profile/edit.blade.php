@extends('layouts.member')

@section('content')

<div class="max-w-7xl mx-auto px-4 py-6 space-y-6">

    <div class="bg-white rounded-2xl shadow p-6 border-l-4 border-emerald-500">
        @include('profile.partials.update-profile-information-form')
    </div>

    <div class="bg-white rounded-2xl shadow p-6 border-l-4 border-emerald-500">
        @include('profile.partials.update-password-form')
    </div>

    <div class="bg-white rounded-2xl shadow p-6 border-l-4 border-red-500">
        @include('profile.partials.delete-user-form')
    </div>

</div>

@endsection