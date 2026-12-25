<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        @include('partials.pwa-meta')
        <script>
            (function() {
                const html = document.documentElement;
                const saved = localStorage.getItem('theme');
                // Toko selalu terang; mode gelap hanya bila dipilih sendiri (pengguna admin).
                if (saved === 'dark') html.classList.add('dark');
            })();
        </script>
        <title>{{ $appStoreName ?? config('app.name') }} - {{ __('storefront.sign_in') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>

    <body class="storefront h-screen overflow-hidden bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-slate-100">
        <x-locale-switcher class="fixed right-4 top-4 z-20" />
        <div class="min-h-screen grid lg:grid-cols-2">
            <section class="hidden lg:flex flex-col justify-between text-white relative overflow-hidden"
                style="background: url('{{ asset('imgs/auth/fastener-workshop-auth.png') }}') center center / cover no-repeat;">

                <!-- Dark overlay -->
                <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/20 to-black/30"></div>

                <!-- Logo -->
                <div class="relative flex items-center gap-3 z-10 p-10">

                    <div class="w-10 h-10 rounded-xl bg-white/15 backdrop-blur-sm flex items-center justify-center overflow-hidden">
                        @if (!empty($appStoreLogoUrl))
                            <img src="{{ $appStoreLogoUrl }}" alt="{{ $appStoreName }}" class="w-full h-full object-contain bg-white p-1">
                        @else
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="white"
                                stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2" />
                            </svg>
                        @endif
                    </div>
                    <span class="text-xl font-extrabold tracking-tight">{{ $appStoreName ?? config('app.name') }}</span>
                </div>

                <!-- Bottom text + dots -->
                <div class="relative z-10 p-10">
                    <h1 class="text-3xl font-bold leading-tight">{{ __('storefront.project_fasteners') }}</h1>
                    <p class="mt-2 text-sm text-white/70">{{ __('storefront.nationwide_fasteners') }}</p>
                    <!-- Slider dots -->
                    <div class="flex items-center gap-2 mt-6">
                        <div class="w-7 h-2 rounded-full bg-white"></div>
                        <div class="w-2 h-2 rounded-full bg-white/40"></div>
                        <div class="w-2 h-2 rounded-full bg-white/40"></div>
                    </div>
                </div>
            </section>

            <section class="flex items-center justify-center p-6 sm:p-10">
                <div class="w-full max-w-md">
                    <div class="mb-6">
                        <div>
                            <h2 class="text-2xl font-bold text-slate-800 dark:text-white">{{ __('storefront.sign_in') }}</h2>
                            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">{{ __('storefront.sign_in_instruction') }}</p>
                        </div>
                    </div>

                    @if ($errors->any())
                        <div
                            class="mb-4 p-4 rounded-xl border border-red-200 bg-red-50 dark:bg-red-900/20 dark:border-red-900/50">
                            <p class="text-sm font-semibold text-red-700 dark:text-red-300">{{ $errors->first() }}</p>
                        </div>
                    @endif
                    @if (session('status'))
                        <div
                            class="mb-4 p-4 rounded-xl border border-green-200 bg-green-50 dark:bg-green-900/20 dark:border-green-900/50">
                            <p class="text-sm font-semibold text-green-700 dark:text-green-300">{{ session('status') }}
                            </p>
                        </div>
                    @endif
                    <div
                        class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl p-6 shadow-sm">

                        <form action="{{ route('login.attempt') }}" method="POST" class="space-y-4">
                            @csrf
                            <div>
                                <label
                                    class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Email</label>
                                <input type="email" name="email" value="{{ old('email') }}"
                                    placeholder="you@example.com"
                                    class="w-full px-4 py-2.5 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-slate-50 dark:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:text-slate-200 placeholder-slate-400" />
                            </div>
                            <div>
                                <label
                                    class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('storefront.password') }}</label>
                                <input type="password" name="password" placeholder="••••••••"
                                    class="w-full px-4 py-2.5 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-slate-50 dark:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:text-slate-200 placeholder-slate-400" />
                            </div>
                            <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
                                <input type="checkbox" name="remember"
                                    class="rounded border-slate-300 dark:border-slate-600 text-blue-600 focus:ring-blue-500" />
                                {{ __('storefront.remember_me') }}
                            </label>
                            <div class="text-right -mt-2">
                                <a href="{{ route('password.request') }}"
                                    class="text-sm text-blue-600 hover:text-blue-700 font-semibold">{{ __('storefront.forgot_password') }}</a>
                            </div>

                            <button type="submit"
                                class="w-full inline-flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-4 py-2.5 rounded-xl transition-colors shadow-lg shadow-blue-200 dark:shadow-blue-900/40">
                                {{ __('storefront.sign_in') }}
                            </button>
                        </form>

                        <div class="flex items-center gap-3 my-4">
                            <div class="flex-1 h-px bg-slate-200 dark:bg-slate-600"></div>
                            <span class="text-xs font-medium text-slate-400 dark:text-slate-500 whitespace-nowrap">{{ __('storefront.or_sign_in_with') }}</span>
                            <div class="flex-1 h-px bg-slate-200 dark:bg-slate-600"></div>
                        </div>

                        <a href="{{ route('auth.google.redirect') }}"
                            class="w-full inline-flex items-center justify-center gap-2 border border-slate-200 dark:border-slate-600 text-slate-700 dark:text-slate-200 text-sm font-semibold px-4 py-2.5 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                                <path
                                    d="M21.805 10.023h-9.56v3.957h5.478c-.236 1.272-.952 2.35-2.025 3.072v2.55h3.283c1.922-1.77 3.024-4.378 3.024-7.463 0-.704-.063-1.38-.2-2.116z"
                                    fill="#4285F4" />
                                <path
                                    d="M12.245 22c2.735 0 5.029-.907 6.706-2.448l-3.283-2.55c-.906.61-2.066.972-3.423.972-2.64 0-4.88-1.782-5.68-4.185H3.174v2.625A10.13 10.13 0 0012.245 22z"
                                    fill="#34A853" />
                                <path
                                    d="M6.565 13.79a6.082 6.082 0 010-3.58V7.586H3.174a10.13 10.13 0 000 9.829l3.391-2.625z"
                                    fill="#FBBC05" />
                                <path
                                    d="M12.245 6.026c1.486 0 2.825.51 3.874 1.511l2.907-2.907C17.27 2.999 14.976 2 12.245 2A10.13 10.13 0 003.174 7.586l3.391 2.625c.8-2.404 3.04-4.185 5.68-4.185z"
                                    fill="#EA4335" />
                            </svg>
                            {{ __('storefront.sign_in_with_google') }}
                        </a>

                        <p class="text-sm text-slate-600 dark:text-slate-300 mt-4 text-center">
                            {{ __('storefront.no_account') }}
                            <a href="{{ route('register') }}"
                                class="text-blue-600 hover:text-blue-700 font-semibold">{{ __('storefront.register') }}</a>
                        </p>
                    </div>
                </div>
            </section>
        </div>

        <script>
            function toggleDark() {
                const html = document.documentElement;
                html.classList.toggle('dark');
                localStorage.setItem('theme', html.classList.contains('dark') ? 'dark' : 'light');
            }
        </script>
    </body>

</html>
