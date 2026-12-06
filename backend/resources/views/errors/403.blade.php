@extends('layouts.autenticacion')

@section('titulo', __('interfaz.sin_acceso.titulo'))

@section('contenido')
    <div class="pt-4 pb-2">
        <h1 class="card-title text-center pb-0 fs-4">{{ __('interfaz.sin_acceso.titulo') }}</h1>
        <p class="text-center small">{{ __('interfaz.sin_acceso.texto') }}</p>
    </div>
    <a class="btn btn-primary w-100" href="/panel">{{ __('interfaz.sin_acceso.volver') }}</a>
@endsection
