<x-guest-layout>
    <div class="w-full max-w-md mx-auto">
      <div class="mb-6 flex justify-center">
        <x-authentication-card-logo />
      </div>
  
      <div class="auth-card">
        <div class="text-center mb-4">
          <h1 class="text-2xl font-bold h1-glow">¿Olvidaste tu Clave?</h1>
          <p class="text-white/70 text-sm">
            Ingresa tu correo y te enviaremos un enlace para restablecerla.
          </p>
        </div>
  
        @if (session('status'))
          <div class="mb-4 text-sm text-green-400">{{ session('status') }}</div>
        @endif
  
        @if ($errors->any())
          <ul class="mb-4 text-sm text-red-400 list-disc pl-5">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        @endif
  
        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
          @csrf
  
          <div>
            <label for="email" class="label-muted">Correo</label>
            <input id="email" type="email" name="email" class="input-primary"
                   placeholder="tu@correo.com" value="{{ old('email') }}" required autofocus>
          </div>
  
          <button type="submit" class="btn-primary btn-block mt-2">
            Enviar enlace
          </button>
  
          <p class="text-center text-sm text-white/70 mt-3">
            ¿Recordaste tu clave?
            <a href="{{ route('login') }}" class="text-primary-300 hover:text-primary-200 underline">Volver a ingresar</a>
          </p>
        </form>
      </div>
    </div>
  </x-guest-layout>
  