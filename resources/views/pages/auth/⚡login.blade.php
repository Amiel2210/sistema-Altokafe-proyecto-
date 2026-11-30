<?php

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Layout('layouts.app')] class extends Component
{
    #[Validate('required|email')]
    public string $email = '';

    #[Validate('required|string')]
    public string $password = '';

    public bool $remember = false;

    public function autenticar(): void
    {
        $this->validate();

        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            $this->addError('email', 'Las credenciales no coinciden con nuestros registros.');
            return;
        }

        session()->regenerate();
        $this->redirectIntended(route('inventario.index'), navigate: true);
    }
};
?>

<div class="max-w-md mx-auto mt-16 bg-white p-8 rounded-xl shadow border border-stone-200">
    <h1 class="text-2xl font-bold text-stone-800 mb-6">Ingreso a Altokafe</h1>

    <form wire:submit="autenticar" class="space-y-4">
        <div>
            <label class="block text-sm font-medium text-stone-700">Correo electrónico</label>
            <input type="email" wire:model="email" class="mt-1 w-full rounded-lg border-stone-300" required autofocus>
            @error('email') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-stone-700">Contraseña</label>
            <input type="password" wire:model="password" class="mt-1 w-full rounded-lg border-stone-300" required>
            @error('password') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
        </div>

        <button type="submit" class="w-full py-2.5 px-4 bg-amber-800 hover:bg-amber-900 text-white font-semibold rounded-lg">
            Iniciar sesión
        </button>
    </form>
</div>
