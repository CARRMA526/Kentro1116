@php
  use App\Models\Company;
  use App\Models\Warehouse;

  $companies  = Company::orderByDesc('is_central')->orderBy('name')->get(['id','name']);
  // Trae también company_id para filtrar correctamente
  $warehouses = Warehouse::orderBy('name')->get(['id','name']);
  $ccuId      = optional($companies->firstWhere('name','CCU'))->id;
@endphp

<x-guest-layout>
  <style>[x-cloak]{display:none!important}</style>

  {{-- Factoría Alpine para evitar problemas de comillas en x-data --}}
  <script>
  window.registerForm = function(oldCompanyId, oldWarehouseId, oldCenterId, ccuId, warehouses){
    return {
      companyId: oldCompanyId ?? '',
      warehouseId: oldWarehouseId ?? '',
      centerId: oldCenterId ?? '',
      ccuId: ccuId ?? null,
      warehouses: Array.isArray(warehouses) ? warehouses : [],

      get isCCU(){ return !!this.ccuId && String(this.companyId) === String(this.ccuId); },

      // 🔽 Mostrar todos los almacenes, sin filtrar por empresa
      get filteredWarehouses(){
        return this.warehouses;
      },

      ccuCenters(){
        if(!this.ccuId) return [];
        return this.warehouses;
      },

      init(){
        this.$watch('companyId', () => { if(!this.isCCU) this.centerId = ''; });
      }
    }
  }
</script>

  <div class="w-full max-w-md mx-auto">
    

    <div class="auth-card"
         x-data="registerForm(@js(old('company_id')), @js(old('warehouse_id')), @js(old('warehouse_id')), @js($ccuId), @js($warehouses))">

      <div class="text-center mb-4">
        <h1 class="text-2xl font-bold h1-glow">Crear cuenta</h1>
        <p class="text-white/70 text-sm">Regístrate para empezar</p>
      </div>

      @if ($errors->any())
        <ul class="mb-4 text-sm text-red-400 list-disc pl-5">
          @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      @endif

      <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <div>
          <label for="name" class="label-muted">Nombre</label>
          <input id="name" type="text" name="name" class="input-primary"
                 placeholder="Tu nombre" value="{{ old('name') }}" required autofocus autocomplete="name">
        </div>

        <div>
          <label for="email" class="label-muted">Correo</label>
          <input id="email" type="email" name="email" class="input-primary"
                 placeholder="tu@correo.com" value="{{ old('email') }}" required autocomplete="username">
        </div>

        {{-- Empresa --}}
        <div>
          <label for="company_id" class="label-muted">Empresa</label>
          <select id="company_id" name="company_id" class="select-primary" required x-model="companyId">
            <option value="">— Selecciona —</option>
            @foreach($companies as $c)
              <option value="{{ $c->id }}">{{ $c->name }}</option>
            @endforeach
          </select>
        </div>

   

        {{-- Centro (solo si empresa = CCU) --}}
        <div x-show="isCCU" x-cloak>
          <label for="warehouse_id" class="label-muted">Centro (CCU)</label>
          <select id="warehouse_id" name="warehouse_id" class="select-primary" x-model="centerId" :required="isCCU">
            <option value="">— Selecciona —</option>
            <template x-for="w in ccuCenters()" :key="w.id">
              <option :value="w.id" x-text="w.name"></option>
            </template>
          </select>
        </div>

        <div>
          <label for="password" class="label-muted">Clave</label>
          <input id="password" type="password" name="password" class="input-primary"
                 placeholder="••••••••" required autocomplete="new-password">
        </div>

        <div>
          <label for="password_confirmation" class="label-muted">Confirmar clave</label>
          <input id="password_confirmation" type="password" name="password_confirmation" class="input-primary"
                 placeholder="••••••••" required autocomplete="new-password">
        </div>

        @if (Laravel\Jetstream\Jetstream::hasTermsAndPrivacyPolicyFeature())
          <label class="flex items-start gap-2 text-sm text-white/80">
            <input type="checkbox" name="terms" class="checkbox-primary" required>
            <span>
              Acepto los
              <a target="_blank" href="{{ route('terms.show') }}" class="underline text-primary-300 hover:text-primary-200">Términos</a>
              y la
              <a target="_blank" href="{{ route('policy.show') }}" class="underline text-primary-300 hover:text-primary-200">Política de Privacidad</a>.
            </span>
          </label>
        @endif

        <div class="flex justify-center">
          <button type="submit" class="btn-primary mt-2">Registrarme</button>
        </div>

        <p class="text-center text-sm text-white/70 mt-2">
          ¿Ya tienes cuenta?
          <a href="{{ route('login') }}" class="text-primary-300 hover:text-primary-200 underline">Inicia sesión</a>
        </p>
      </form>
    </div>
  </div>
</x-guest-layout>
