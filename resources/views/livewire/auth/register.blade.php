<div class="mx-auto mt-8 max-w-md">
    <div class="rounded-3xl border border-white/10 bg-night-2/60 p-6 shadow-xl shadow-black/30 sm:p-8">
        <div class="text-center">
            <span class="text-3xl">🍿</span>
            <h1 class="mt-2 font-display text-3xl font-bold">Create your account</h1>
            <p class="mt-1 text-slate-400">Save titles to your wishlist and pick up where you left off.</p>
        </div>

        <form wire:submit="register" class="mt-7 space-y-5">
            {{-- Name --}}
            <div>
                <label for="name" class="mb-1.5 block text-sm font-medium text-slate-300">Name</label>
                <input wire:model="name" id="name" type="text" required autofocus autocomplete="name"
                       class="w-full rounded-xl border border-white/10 bg-night/60 px-4 py-2.5 text-slate-100 placeholder-slate-500 outline-none transition focus:border-brand/60 focus:ring-2 focus:ring-brand/30">
                @error('name') <p class="mt-1.5 text-sm text-pop">{{ $message }}</p> @enderror
            </div>

            {{-- Email --}}
            <div>
                <label for="email" class="mb-1.5 block text-sm font-medium text-slate-300">Email</label>
                <input wire:model="email" id="email" type="email" required autocomplete="username"
                       class="w-full rounded-xl border border-white/10 bg-night/60 px-4 py-2.5 text-slate-100 placeholder-slate-500 outline-none transition focus:border-brand/60 focus:ring-2 focus:ring-brand/30">
                @error('email') <p class="mt-1.5 text-sm text-pop">{{ $message }}</p> @enderror
            </div>

            {{-- Password --}}
            <div>
                <label for="password" class="mb-1.5 block text-sm font-medium text-slate-300">Password</label>
                <input wire:model="password" id="password" type="password" required autocomplete="new-password"
                       class="w-full rounded-xl border border-white/10 bg-night/60 px-4 py-2.5 text-slate-100 placeholder-slate-500 outline-none transition focus:border-brand/60 focus:ring-2 focus:ring-brand/30">
                @error('password') <p class="mt-1.5 text-sm text-pop">{{ $message }}</p> @enderror
            </div>

            {{-- Confirm password --}}
            <div>
                <label for="password_confirmation" class="mb-1.5 block text-sm font-medium text-slate-300">Confirm password</label>
                <input wire:model="password_confirmation" id="password_confirmation" type="password" required autocomplete="new-password"
                       class="w-full rounded-xl border border-white/10 bg-night/60 px-4 py-2.5 text-slate-100 placeholder-slate-500 outline-none transition focus:border-brand/60 focus:ring-2 focus:ring-brand/30">
            </div>

            <button type="submit" wire:loading.attr="disabled" wire:target="register"
                    class="flex w-full items-center justify-center rounded-full bg-linear-to-r from-brand to-brand-2 px-5 py-2.5 font-semibold text-night shadow-lg shadow-brand/20 transition hover:brightness-110 disabled:opacity-60">
                <span wire:loading.remove wire:target="register">Create account</span>
                <span wire:loading wire:target="register">Creating…</span>
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-400">
            Already have an account?
            <a href="{{ route('login') }}" wire:navigate class="font-semibold text-brand transition hover:text-pop">Sign in</a>
        </p>
    </div>
</div>
