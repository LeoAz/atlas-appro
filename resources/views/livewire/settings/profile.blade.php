<?php

use App\Models\Administration\User;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Volt\Component;

new class extends Component {
    public string $name = '';
    public string $email = '';

    // Password update fields
    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],

            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($user->id)
            ],
        ]);

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        $this->dispatch('profile-updated', name: $user->name);
    }

    /**
     * Update the password for the currently authenticated user.
     */
    public function updatePassword(): void
    {
        $this->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = Auth::user();
        // With password cast => 'hashed', assigning will hash automatically
        $user->password = $this->password;
        $user->save();

        // Reset fields for security
        $this->reset(['current_password', 'password', 'password_confirmation']);

        $this->dispatch('password-updated');
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function resendVerificationNotification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }
}; ?>

@section('breadcrumbs')
    <x-ui.breadcrumbs :items="[
        ['label' => 'Paramètres', 'url' => route('settings.profile')],
        ['label' => 'Profil', 'url' => ''],
    ]"/>
@endsection

<section class="w-full">
    @include('partials.settings-heading')

    <x-settings.layout>
        <x-ui.card>
            <x-slot name="header">
                <div>
                    <div class="text-sm text-gray-700 font-bold font-mono uppercase">
                        Informations du profil
                    </div>
                    <p class="text-sm text-zinc-700">Mettez à jour votre nom et votre adresse e-mail</p>
                </div>
            </x-slot>

            <form wire:submit="updateProfileInformation" class="my-6 w-full space-y-6">
                <flux:input wire:model="name" :label="__('Nom')" type="text" required autofocus autocomplete="name"/>

                <div>
                    <flux:input wire:model="email" :label="__('E-mail')" type="email" required autocomplete="email"/>

                    @if (auth()->user() instanceof MustVerifyEmail &&! auth()->user()->hasVerifiedEmail())
                        <div>
                            <flux:text class="mt-4">
                                {{ __('Votre adresse e-mail n\'est pas vérifiée.') }}

                                <flux:link class="text-sm cursor-pointer"
                                           wire:click.prevent="resendVerificationNotification">
                                    {{ __('Cliquez ici pour renvoyer l\'e-mail de vérification.') }}
                                </flux:link>
                            </flux:text>

                            @if (session('status') === 'verification-link-sent')
                                <flux:text class="mt-2 font-medium !dark:text-green-400 !text-green-600">
                                    {{ __('Un nouveau lien de vérification a été envoyé à votre adresse e-mail.') }}
                                </flux:text>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="flex items-center gap-4">
                    <div class="flex items-center justify-end">
                        <flux:button variant="primary" type="submit"
                                     class="w-full">{{ __('Enregistrer') }}</flux:button>
                    </div>

                    <x-action-message class="me-3" on="profile-updated">
                        {{ __('Enregistré.') }}
                    </x-action-message>
                </div>
            </form>
        </x-ui.card>

        <!-- Update Password Section -->
        <div class="mt-10">
            <x-ui.card>
                <x-slot name="header">
                    <div>
                        <div class="text-sm text-gray-700 font-bold font-mono uppercase">
                            Mettre à jour le mot de passe
                        </div>
                        <p class="text-sm text-zinc-700">Assurez-vous que votre compte utilise un mot de passe long et aléatoire pour rester sécurisé</p>
                    </div>
                </x-slot>

                <form wire:submit="updatePassword" class="my-6 w-full space-y-6">
                    <flux:input
                        wire:model="current_password"
                        :label="__('Mot de passe actuel')"
                        type="password"
                        autocomplete="current-password"
                        required
                    />

                    <flux:input
                        wire:model="password"
                        :label="__('Nouveau mot de passe')"
                        type="password"
                        autocomplete="new-password"
                        required
                    />

                    <flux:input
                        wire:model="password_confirmation"
                        :label="__('Confirmer le mot de passe')"
                        type="password"
                        autocomplete="new-password"
                        required
                    />

                    <div class="flex items-center gap-4">
                        <div class="flex items-center justify-end">
                            <flux:button variant="primary" type="submit"
                                         class="w-full">{{ __('Enregistrer') }}</flux:button>
                        </div>

                        <x-action-message class="me-3" on="password-updated">
                            {{ __('Enregistré.') }}
                        </x-action-message>
                    </div>
                </form>
            </x-ui.card>
        </div>

        <!-- Delete Account Section -->
        <div class="mt-10">
            <livewire:settings.delete-user-form/>
        </div>
    </x-settings.layout>
</section>
