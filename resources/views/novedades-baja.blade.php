@extends('layouts.app')

@section('title', 'Novedades por correo — RedFPE')

@section('content')
<div class="container rf-workspace">
    <div class="rf-panel mx-auto" style="max-width: 560px;">
        <h1 class="h4 mb-3">Novedades por correo</h1>
        @if($usuario->sin_novedades)
            <p class="mb-0">Hecho: no recibirás más novedades de RedFPE. Tu cuenta sigue activa, y te seguirán llegando los correos necesarios para usarla.</p>
        @else
            <p>¿Quieres dejar de recibir las novedades de RedFPE? Tu cuenta seguirá activa.</p>
            <form method="POST" action="{{ request()->fullUrl() }}">
                @csrf
                <button type="submit" class="btn btn-primary">Darme de baja de las novedades</button>
            </form>
        @endif
    </div>
</div>
@endsection
