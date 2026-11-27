@props(['nama', 'bag' => 'default'])
@php $pesan = $errors->getBag($bag)->first($nama); @endphp
@if ($pesan)<p {{ $attributes->merge(['class' => 'galat']) }} role="alert">{{ $pesan }}</p>@endif
