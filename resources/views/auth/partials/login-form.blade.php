<form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-5">
    @csrf

    <div>
        <label for="email" class="block text-sm font-medium text-slate-700">
            {{ __('messages.auth.email') }} <span class="text-rose-500">*</span>
        </label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email"
               class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 @error('email') border-rose-400 @enderror"
               placeholder="ime@primer.rs">
        @error('email')
            <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="password" class="block text-sm font-medium text-slate-700">
            {{ __('messages.auth.password') }} <span class="text-rose-500">*</span>
        </label>
        <input id="password" name="password" type="password" required autocomplete="current-password"
               class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 @error('password') border-rose-400 @enderror">
        @error('password')
            <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex items-center justify-between gap-3">
        <label for="remember" class="inline-flex cursor-pointer items-center gap-2 text-sm text-slate-600">
            <input id="remember" name="remember" type="checkbox" value="1" @checked(old('remember'))
                   class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
            {{ __('messages.auth.remember') }}
        </label>

        <a href="{{ route('password.request') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">
            {{ __('messages.auth.forgot_password') }}
        </a>
    </div>

    <button type="submit"
            class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
        {{ __('messages.auth.login_submit') }}
    </button>
</form>
