@extends('layouts.app')

@section('title', 'Reset password')

@section('content')
    <livewire:auth.reset-password :token="$token" :email="$email"/>

@endsection
