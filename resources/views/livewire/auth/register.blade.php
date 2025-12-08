<div class="flex flex-col gap-6">
    <x-auth-header :title="__('Create an account')" :description="__('Enter your details below to create your account')" />

    <!-- Session Status -->
    <x-auth-session-status class="text-center" :status="session('status')" />

    <form wire:submit="register" class="flex flex-col gap-6">
        <!-- Name -->
        @php
            $field_name = "name";
            $filed_label = __("Full Name");
            $field_placeholder = $filed_label;
            $required = "required";
        @endphp

        <x-frontend.form.input
            wire:model="{{ $field_name }}"
            type="text"
            :label="$filed_label"
            :required="$required"
        />

        <!-- Email Address -->
        @php
            $field_name = "email";
            $filed_label = __("Email Address");
            $field_placeholder = $filed_label;
            $required = "required";
        @endphp

        <x-frontend.form.input
            wire:model="{{ $field_name }}"
            type="email"
            :label="$filed_label"
            :required="$required"
        />

        <!-- Password -->
        @php
            $field_name = "password";
            $filed_label = __("Password");
            $field_placeholder = $filed_label;
            $required = "required";
        @endphp

        <x-frontend.form.input
            wire:model="{{ $field_name }}"
            type="password"
            :label="$filed_label"
            :required="$required"
        />

        <!-- Confirm Password -->
        @php
            $field_name = "password_confirmation";
            $filed_label = __("Confirm Password");
            $field_placeholder = $filed_label;
            $required = "required";
        @endphp

        <x-frontend.form.input
            wire:model="{{ $field_name }}"
            type="password"
            :label="$filed_label"
            :required="$required"
        />

        {{-- Turnstile widget and hidden token field --}}
        <input type="hidden" name="{{ config('turnstile.field') }}" id="{{ config('turnstile.field') }}" wire:model="cf_turnstile_response">

        <div class="cf-turnstile" data-sitekey="{{ config('turnstile.sitekey') }}" data-callback="onTurnstileSuccess"></div>

        <div class="flex items-center justify-end">
            <x-button class="w-full" variant="primary" type="submit">
                {{ __('Create account') }}
            </x-button>
        </div>
    </form>

    <div class="space-x-1 text-center text-sm text-zinc-600 tracking-widest dark:text-zinc-400">
        {{ __('Already have an account?') }}

        <x-frontend.link class="text-sm" :href="route('login')" wire:navigate>
            {{ __('Log in') }}
        </x-frontend.link>
    </div>
</div>

<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
<script>
    function onTurnstileSuccess(token) {
        const el = document.getElementById('{{ config('turnstile.field') }}');
        if (! el) return;
        el.value = token;
        el.dispatchEvent(new Event('input', { bubbles: true }));
    }
</script>
