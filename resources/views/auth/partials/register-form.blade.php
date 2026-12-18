<form method="POST" action="{{ route('register.store') }}" class="mt-6 space-y-5">
    @csrf

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="first_name" class="block text-sm font-medium text-slate-700">
                {{ __('messages.auth.first_name') }} <span class="text-rose-500">*</span>
            </label>
            <input id="first_name" name="first_name" type="text" value="{{ old('first_name') }}" required autofocus autocomplete="given-name"
                   class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 @error('first_name') border-rose-400 @enderror">
            @error('first_name')
                <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="last_name" class="block text-sm font-medium text-slate-700">
                {{ __('messages.auth.last_name') }} <span class="text-rose-500">*</span>
            </label>
            <input id="last_name" name="last_name" type="text" value="{{ old('last_name') }}" required autocomplete="family-name"
                   class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 @error('last_name') border-rose-400 @enderror">
            @error('last_name')
                <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div>
        <label for="email" class="block text-sm font-medium text-slate-700">
            {{ __('messages.auth.email') }} <span class="text-rose-500">*</span>
        </label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"
               class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 @error('email') border-rose-400 @enderror">
        @error('email')
            <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="phone" class="block text-sm font-medium text-slate-700">
            {{ __('messages.auth.phone') }} <span class="font-normal text-slate-400">({{ __('messages.auth.optional') }})</span>
        </label>
        <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel"
               class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 @error('phone') border-rose-400 @enderror">
        @error('phone')
            <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="password" class="block text-sm font-medium text-slate-700">
                {{ __('messages.auth.password') }} <span class="text-rose-500">*</span>
            </label>
            <input id="password" name="password" type="password" required autocomplete="new-password"
                   class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 @error('password') border-rose-400 @enderror">
            @error('password')
                <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-slate-700">
                {{ __('messages.auth.password_confirmation') }} <span class="text-rose-500">*</span>
            </label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                   class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200">
        </div>
    </div>

    <button type="submit"
            class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
        {{ __('messages.auth.register_submit') }}
    </button>
</form>
