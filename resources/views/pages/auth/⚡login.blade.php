<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Layout('layouts.app')] #[Title('Iniciar sesión - Altokafe')] class extends Component
{
    #[Validate('required|email')]
    public string $email = '';

    #[Validate('required|string')]
    public string $password = '';

    public bool $remember = false;

    public function autenticar(): void
    {
        $this->email = trim($this->email);
        $this->validate();

        $throttleKey = Str::transliterate(Str::lower($this->email) . '|' . request()->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->addError('email', "Demasiados intentos. Intenta nuevamente en {$seconds} segundos.");
            return;
        }

        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            RateLimiter::hit($throttleKey);
            $this->addError('email', 'Las credenciales no coinciden con nuestros registros.');
            return;
        }

        RateLimiter::clear($throttleKey);
        session()->regenerate();

        $this->redirect(route('home'), navigate: true);
    }
};
?>

<div class="relative min-h-screen w-full flex items-center justify-center px-4 py-12 bg-[#142841] selection:bg-[#e5ded2] selection:text-[#490b1a]"
     style="background-image: url('{{ asset('images/fondo-login.jpg') }}'); background-size: cover; background-position: center; background-repeat: no-repeat;">

    <div class="fixed inset-0 bg-[#142841]/65 backdrop-blur-[1px]"></div>

    <div class="relative z-10 w-full max-w-md">
        <div class="overflow-hidden rounded-2xl border-2 border-[#e5ded2]/35 bg-[#490b1a]/95 text-[#e5ded2] shadow-[0_25px_65px_rgba(0,0,0,0.85)] ring-1 ring-black/40">
            <div class="px-8 py-9 sm:px-10">
                <div class="flex flex-col items-center text-center">
                    <div class="mb-4 flex h-16 w-16 items-center justify-center rounded-2xl border border-[#e5ded2]/30 bg-[#142841] shadow-lg shadow-black/50">
                        <svg class="h-10 w-10 text-[#e5ded2]" viewBox="0 0 200 200" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <circle cx="100" cy="100" r="11" fill="currentColor"/>
                            @foreach ([0, 72, 144, 216, 288] as $angle)
                                <g transform="rotate({{ $angle }} 100 100)">
                                    <path d="M100 14 C122 44, 122 76, 100 94 C78 76, 78 44, 100 14 Z"
                                          stroke="currentColor" stroke-width="8.5" stroke-linejoin="round"/>
                                    <g transform="rotate(36 100 100)">
                                        <path d="M100 44 C114 62, 114 82, 100 94 C86 82, 86 62, 100 44 Z"
                                              stroke="currentColor" stroke-width="7.5" stroke-linejoin="round"/>
                                    </g>
                                </g>
                            @endforeach
                        </svg>
                    </div>

                    <h1 class="text-3xl font-bold tracking-tight text-[#e5ded2] drop-shadow-sm">
                        Altokafe
                    </h1>
                    <p class="mt-1 text-xs font-semibold uppercase tracking-[0.2em] text-[#e5ded2]/90">
                        Almacén de café de especialidad
                    </p>
                    <span class="mt-3 inline-block rounded-full border border-[#e5ded2]/25 bg-[#360712]/80 px-3.5 py-1 text-[11px] font-medium uppercase tracking-widest text-[#e5ded2]/80">
                        Acceso al sistema
                    </span>
                </div>

                <div class="my-6 h-px w-full bg-[#e5ded2]/20"></div>

                <form wire:submit="autenticar" class="space-y-5" x-data="{ showPassword: false }">
                    <div>
                        <label for="email" class="block text-sm font-medium text-[#e5ded2]">Correo electrónico</label>
                        <div class="relative mt-1.5">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#e5ded2]/75">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <rect x="3" y="5" width="18" height="14" rx="2"/>
                                    <path d="M3 7l9 6 9-6"/>
                                </svg>
                            </span>
                            <input
                                id="email"
                                type="email"
                                wire:model="email"
                                required
                                autofocus
                                autocomplete="username"
                                placeholder="usuario@altokafe.pe"
                                class="block w-full rounded-xl border border-[#e5ded2]/35 bg-[#142841] py-2.5 pl-11 pr-4 text-sm text-[#e5ded2] placeholder-[#798da6] shadow-inner transition focus:border-[#e5ded2] focus:outline-none focus:ring-2 focus:ring-[#e5ded2]/30 [&:-webkit-autofill]:shadow-[inset_0_0_0px_1000px_#142841] [&:-webkit-autofill]:[-webkit-text-fill-color:#e5ded2]"
                            >
                        </div>
                        @error('email')
                            <p class="mt-1.5 rounded-lg border border-[#e5ded2]/30 bg-[#360712] px-3 py-1.5 text-xs font-medium text-[#e5ded2]">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-[#e5ded2]">Contraseña</label>
                        <div class="relative mt-1.5">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#e5ded2]/75">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <rect x="5" y="11" width="14" height="10" rx="2"/>
                                    <path d="M8 11V7a4 4 0 018 0v4"/>
                                </svg>
                            </span>
                            <input
                                id="password"
                                :type="showPassword ? 'text' : 'password'"
                                wire:model="password"
                                required
                                autocomplete="current-password"
                                placeholder="••••••••••••"
                                class="block w-full rounded-xl border border-[#e5ded2]/35 bg-[#142841] py-2.5 pl-11 pr-11 text-sm text-[#e5ded2] placeholder-[#798da6] shadow-inner transition focus:border-[#e5ded2] focus:outline-none focus:ring-2 focus:ring-[#e5ded2]/30 [&:-webkit-autofill]:shadow-[inset_0_0_0px_1000px_#142841] [&:-webkit-autofill]:[-webkit-text-fill-color:#e5ded2]"
                            >
                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-[#e5ded2]/75 transition hover:text-[#e5ded2]"
                                tabindex="-1"
                            >
                                <svg x-show="!showPassword" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                                <svg x-show="showPassword" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <path d="M3 3l18 18M10.6 10.6a2 2 0 002.8 2.8M9.9 5.1A10.4 10.4 0 0112 5c6.5 0 10 7 10 7a17.6 17.6 0 01-4.2 5.1M6.6 6.6A17.3 17.3 0 002 12s3.5 7 10 7a10.4 10.4 0 005.4-1.5"/>
                                </svg>
                            </button>
                        </div>
                        @error('password')
                            <p class="mt-1.5 rounded-lg border border-[#e5ded2]/30 bg-[#360712] px-3 py-1.5 text-xs font-medium text-[#e5ded2]">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-between pt-0.5">
                        <label for="remember" class="inline-flex cursor-pointer items-center gap-2 text-xs text-[#e5ded2]/90">
                            <input id="remember" type="checkbox" wire:model="remember" class="h-4 w-4 rounded border-[#e5ded2]/40 bg-[#142841] text-[#490b1a]">
                            <span>Mantener sesión iniciada</span>
                        </label>
                    </div>

                    <div class="pt-2">
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            style="background-color: #e5ded2; color: #490b1a;"
                            class="flex w-full cursor-pointer items-center justify-center rounded-xl border-2 border-[#e5ded2] px-4 py-3 text-sm font-bold uppercase tracking-wider shadow-lg shadow-black/50 transition hover:opacity-95 disabled:opacity-60"
                        >
                            <span wire:loading.remove>Ingresar al sistema</span>
                            <span wire:loading>Verificando credenciales...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
