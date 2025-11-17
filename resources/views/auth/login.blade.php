<x-guest-layout>
    <div class="w-full max-w-md mx-auto">
      
  
      <div class="auth-card">
        <div class="text-center mb-4">
          <h1 class="text-2xl font-bold h1-glow">Bienvenido</h1>
          <p class="text-white/70 text-sm">Ingresa a tu cuenta para continuar</p>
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
  
        <form method="POST" action="{{ route('login') }}" class="space-y-4">
          @csrf
  
          <div>
            <label for="email" class="label-muted">Correo</label>
            <input id="email" type="email" name="email" class="input-primary"
                   placeholder="tu@correo.com" value="{{ old('email') }}" required autofocus autocomplete="username">
          </div>
  
          <div>
            <label for="password" class="label-muted">Clave</label>
            <input id="password" type="password" name="password" class="input-primary"
                   placeholder="••••••••" required autocomplete="current-password">
          </div>
  
          <div class="flex items-center justify-between pt-2">
            <label class="flex items-center gap-2">
              <input type="checkbox" name="remember" class="checkbox-primary">
              <span class="text-sm text-white/70">Recordarme</span>
            </label>
  
            @if (Route::has('password.request'))
              <a href="{{ route('password.request') }}" class="link-muted">Olvidaste tu contraseña?</a>
            @endif
          </div>
  
          <div class="flex justify-center">
            <button type="submit" class="btn-primary mt-2">Ingresar</button>
          </div>
         
  
          @if (Route::has('register'))
            <p class="text-center text-sm text-white/70 mt-2">
              ¿Aún no tienes cuenta?
              <a href="{{ route('register') }}" class="text-primary-300 hover:text-primary-200 underline">Regístrate</a>
            </p>
          @endif
        </form>
      </div>
    </div>
  </x-guest-layout>
  