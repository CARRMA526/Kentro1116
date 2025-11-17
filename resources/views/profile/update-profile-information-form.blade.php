<x-form-section submit="updateProfileInformation">
    <x-slot name="title">
        Información de Perfil
    </x-slot>

    <x-slot name="description">
        Administra la información de tu perfil
    </x-slot>

    <x-slot name="form">
        <!-- Profile Photo -->
        @if (Laravel\Jetstream\Jetstream::managesProfilePhotos())
            <div x-data="{photoName: null, photoPreview: null}" class="col-span-6 sm:col-span-4">
                <!-- Profile Photo File Input -->
                <input type="file" id="photo" class="hidden"
                            wire:model.live="photo"
                            x-ref="photo"
                            x-on:change="
                                    photoName = $refs.photo.files[0].name;
                                    const reader = new FileReader();
                                    reader.onload = (e) => {
                                        photoPreview = e.target.result;
                                    };
                                    reader.readAsDataURL($refs.photo.files[0]);
                            " />

                <x-label for="photo" value="Foto de Perfil" />

                <!-- Current Profile Photo -->
                <div class="mt-2" x-show="! photoPreview">
                    <img src="{{ $this->user->profile_photo_url }}" alt="{{ $this->user->name }}" class="rounded-full size-20 object-cover">
                </div>

                <!-- New Profile Photo Preview -->
                <div class="mt-2" x-show="photoPreview" style="display: none;">
                    <span class="block rounded-full size-20 bg-cover bg-no-repeat bg-center"
                          x-bind:style="'background-image: url(\'' + photoPreview + '\');'">
                    </span>
                </div>

                <x-secondary-button class="mt-2 me-2" type="button" x-on:click.prevent="$refs.photo.click()">
                   Seleccionar Foto
                </x-secondary-button>

                @if ($this->user->profile_photo_path)
                    <x-secondary-button type="button" class="mt-2" wire:click="deleteProfilePhoto">
                        Eliminar Foto
                    </x-secondary-button>
                @endif

                <x-input-error for="photo" class="mt-2" />
            </div>
        @endif

        <!-- Name -->
        <div class="col-span-6 sm:col-span-4">
            <x-label for="name" value="{{ __('Name') }}" />
            <x-input id="name" type="text" class="mt-1 block w-full" wire:model="state.name" required autocomplete="name" />
            <x-input-error for="name" class="mt-2" />
        </div>

        
        <div class="col-span-6 sm:col-span-4">
  <x-label for="wants_notifications" value="¿Quieres recibir notificaciones?" />

  <div class="mt-2 flex items-center gap-3">
    {{-- asegura envío de 0 cuando se desmarca (también ligado al state) --}}
    <input type="hidden" wire:model.defer="state.wants_notifications" name="wants_notifications" value="0">

    {{-- todo el switch es clickeable y está ligado al state --}}
    <label for="wants_notifications" class="inline-flex items-center cursor-pointer select-none">
      <input
        id="wants_notifications"
        name="wants_notifications"
        type="checkbox"
        value="1"
        class="sr-only peer"
        wire:model.defer="state.wants_notifications"
      />
      <div class="relative w-11 h-6 rounded-full bg-slate-300 transition-colors
                  peer-checked:bg-emerald-500
                  peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-emerald-300
                  after:content-[''] after:absolute after:top-0.5 after:left-0.5
                  after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow
                  after:transition-all peer-checked:after:translate-x-5">
      </div>
    </label>

    <label for="wants_notifications" class="text-sm text-slate-700 select-none cursor-pointer">
      Activar correos de la plataforma
    </label>
  </div>

  <p class="mt-1 text-xs text-slate-500">
    Si lo apagas, no recibirás correos aunque existas en las reglas de notificación.
  </p>

  <x-input-error for="wants_notifications" class="mt-2" />
</div>


        <!-- Email -->
        <div class="col-span-6 sm:col-span-4">
            <x-label for="email" value="{{ __('Email') }}" />
            <x-input id="email" type="email" class="mt-1 block w-full" wire:model="state.email" required autocomplete="username" disabled/>
            <x-input-error for="email" class="mt-2" />

            @if (Laravel\Fortify\Features::enabled(Laravel\Fortify\Features::emailVerification()) && ! $this->user->hasVerifiedEmail())
                <p class="text-sm mt-2">
                    Tu correo no ha sido verificado.

                    <button type="button" class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" wire:click.prevent="sendEmailVerification">
                        {{ __('Click aquí para reenviar el correo de verificación.') }}
                    </button>
                </p>

                @if ($this->verificationLinkSent)
                    <p class="mt-2 font-medium text-sm text-green-600">
                        Un nuevo enlace de verificación ha sido enviado a tu correo electrónico.
                    </p>
                @endif
            @endif
        </div>
        
    </x-slot>

    <x-slot name="actions">
        <x-action-message class="me-3" on="saved">
            Guardado
        </x-action-message>

        <x-button wire:loading.attr="disabled" wire:target="photo">
            Guardado
        </x-button>
    </x-slot>
</x-form-section>
