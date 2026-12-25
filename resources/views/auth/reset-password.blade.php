<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        @include('partials.pwa-meta')
        <title>{{ $appStoreName ?? config('app.name') }} - {{ __('storefront.reset_password') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>

    <body class="storefront h-screen overflow-hidden bg-slate-50 text-slate-800">
        <x-locale-switcher class="fixed right-4 top-4 z-20" />
        <div class="h-full flex items-center justify-center p-6">
            <div class="w-full max-w-md bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
                <h2 class="text-2xl font-bold text-slate-800">{{ __('storefront.reset_password') }}</h2>
                <p class="text-sm text-slate-500 mt-1">{{ __('storefront.reset_password_instruction') }}</p>

                @if ($errors->any())
                    <div class="mt-4 p-4 rounded-xl border border-red-200 bg-red-50">
                        <p class="text-sm font-semibold text-red-700">{{ $errors->first() }}</p>
                    </div>
                @endif

                <form action="{{ route('password.update') }}" method="POST" class="mt-4 space-y-4">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}" />

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">Email</label>
                        <input type="email" name="email" value="{{ old('email', $email) }}"
                            placeholder="you@example.com"
                            class="w-full px-4 py-2.5 text-sm border border-slate-200 rounded-xl bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-500 placeholder-slate-400" />
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">{{ __('storefront.new_password') }}</label>
                        <input type="password" name="password" placeholder="••••••••"
                            class="w-full px-4 py-2.5 text-sm border border-slate-200 rounded-xl bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-500 placeholder-slate-400" />
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">{{ __('storefront.confirm_new_password') }}</label>
                        <input type="password" name="password_confirmation" placeholder="••••••••"
                            class="w-full px-4 py-2.5 text-sm border border-slate-200 rounded-xl bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-500 placeholder-slate-400" />
                    </div>

                    <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-4 py-2.5 rounded-xl transition-colors shadow-lg shadow-blue-200">
                        {{ __('storefront.save_new_password') }}
                    </button>
                </form>
            </div>
        </div>
    </body>

</html>
