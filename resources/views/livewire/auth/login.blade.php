<div class="mx-auto mt-8 max-w-md">
    <div class="rounded-3xl border border-white/10 bg-night-2/60 p-6 shadow-xl shadow-black/30 sm:p-8">
        <div class="text-center">
            <span class="text-3xl">🥔</span>
            <h1 class="mt-2 font-display text-3xl font-bold">Welcome back</h1>
            <p class="mt-1 text-slate-400">Sign in to pick up your wishlist.</p>
        </div>

        <form wire:submit="login" class="mt-7 space-y-5">
            {{-- Email --}}
            <div>
                <label for="email" class="mb-1.5 block text-sm font-medium text-slate-300">Email</label>
                <input wire:model="email" id="email" type="email" required autofocus autocomplete="username"
                       class="w-full rounded-xl border border-white/10 bg-night/60 px-4 py-2.5 text-slate-100 placeholder-slate-500 outline-none transition focus:border-brand/60 focus:ring-2 focus:ring-brand/30">
                @error('email') <p class="mt-1.5 text-sm text-pop">{{ $message }}</p> @enderror
            </div>

            {{-- Password --}}
            <div>
                <label for="password" class="mb-1.5 block text-sm font-medium text-slate-300">Password</label>
                <input wire:model="password" id="password" type="password" required autocomplete="current-password"
                       class="w-full rounded-xl border border-white/10 bg-night/60 px-4 py-2.5 text-slate-100 placeholder-slate-500 outline-none transition focus:border-brand/60 focus:ring-2 focus:ring-brand/30">
                @error('password') <p class="mt-1.5 text-sm text-pop">{{ $message }}</p> @enderror
            </div>

            {{-- Remember me --}}
            <label class="flex items-center gap-2 text-sm text-slate-300">
                <input wire:model="remember" type="checkbox"
                       class="h-4 w-4 rounded border-white/20 bg-night/60 text-brand focus:ring-brand/40">
                Remember me
            </label>

            <button type="submit" wire:loading.attr="disabled" wire:target="login"
                    class="flex w-full items-center justify-center rounded-full bg-linear-to-r from-brand to-brand-2 px-5 py-2.5 font-semibold text-night shadow-lg shadow-brand/20 transition hover:brightness-110 disabled:opacity-60">
                <span wire:loading.remove wire:target="login">Sign in</span>
                <span wire:loading wire:target="login">Signing in…</span>
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-400">
            New to CouchPotato?
            <a href="{{ route('register') }}" wire:navigate class="font-semibold text-brand transition hover:text-pop">Create an account</a>
        </p>
    </div>
</div>
