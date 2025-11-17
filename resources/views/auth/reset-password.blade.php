<x-guest-layout>
  <div class="w-full max-w-md mx-auto">
    <div class="mb-6 flex justify-center">
      <x-authentication-card-logo />
    </div>

    <div class="auth-card">
      <div class="text-center mb-4">
        <h1 class="text-2xl font-bold h1-glow">Restablecer clave</h1>
        <p class="text-white/70 text-sm">Define una nueva contraseña para tu cuenta</p>
      </div>

      @if ($errors->any())
        <ul class="mb-4 text-sm text-red-400 list-disc pl-5">
          @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      @endif

      @if (session('status'))
        <div class="mb-4 text-sm text-green-400">{{ session('status') }}</div>
      @endif

      <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
          <label for="email" class="label-muted">Correo</label>
          <input id="email"
                 type="email"
                 name="email"
                 class="input-primary"
                 placeholder="tu@correo.com"
                 value="{{ old('email', $request->email) }}"
                 required
                 autofocus
                 autocomplete="username">
        </div>

        <div>
          <label for="password" class="label-muted">Nueva clave</label>
          <input id="password"
                 type="password"
                 name="password"
                 class="input-primary"
                 placeholder="••••••••"
                 required
                 autocomplete="new-password">
        </div>

        <div>
          <label for="password_confirmation" class="label-muted">Confirmar clave</label>
          <input id="password_confirmation"
                 type="password"
                 name="password_confirmation"
                 class="input-primary"
                 placeholder="••••••••"
                 required
                 autocomplete="new-password">
        </div>

        <div class="flex justify-center pt-2">
          <button type="submit" class="btn-primary">Restablecer clave</button>
        </div>

        @if (Route::has('login'))
          <p class="text-center text-sm text-white/70 mt-2">
            ¿Recordaste tu clave?
            <a href="{{ route('login') }}" class="text-primary-300 hover:text-primary-200 underline">
              Ir a iniciar sesión
            </a>
          </p>
        @endif
      </form>
    </div>
  </div>
</x-guest-layout>
