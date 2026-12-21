@extends('layouts.app')

@section('title', 'Log In — Jom Jaga Johor')

@section('content')
<div class="min-h-[75vh] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-6">
        
        <!-- Header -->
        <div class="text-center">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-gradient-to-tr from-johor-blue to-johor-red text-white shadow-lg mb-3">
                <i class="fa-solid fa-lock text-2xl"></i>
            </div>
            <h2 class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ __('jjj.auth.login_title') }}</h2>
            <p class="mt-1 text-xs text-slate-500">{{ __('jjj.auth.login_sub') }}</p>
        </div>

        <!-- Quick Demo Switcher (Testing Helper) -->
        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 text-xs text-amber-900">
            <div class="flex items-center space-x-1.5 font-bold mb-2 text-amber-800">
                <i class="fa-solid fa-bolt text-amber-500"></i>
                <span>{{ __('jjj.auth.demo_title') }}</span>
            </div>
            <div class="grid grid-cols-3 gap-2">
                <button type="button" onclick="fillCreds('admin@johortourism.gov.my', 'password')" class="bg-white hover:bg-amber-100 border border-amber-300 font-semibold py-1.5 px-2 rounded-lg text-center transition">
                    👑 Admin
                </button>
                <button type="button" onclick="fillCreds('officer.mbjb@johortourism.gov.my', 'password')" class="bg-white hover:bg-amber-100 border border-amber-300 font-semibold py-1.5 px-2 rounded-lg text-center transition">
                    🏛️ Officer
                </button>
                <button type="button" onclick="fillCreds('ahmad@example.com', 'password')" class="bg-white hover:bg-amber-100 border border-amber-300 font-semibold py-1.5 px-2 rounded-lg text-center transition">
                    👤 Tourist
                </button>
            </div>
        </div>

        <!-- Login Card -->
        <div class="bg-white p-8 rounded-3xl shadow-xl border border-slate-100">
            <form action="{{ route('login') }}" method="POST" class="space-y-5">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">{{ __('jjj.auth.email') }}</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <i class="fa-regular fa-envelope text-sm"></i>
                        </div>
                        <input id="email" name="email" type="email" required autocomplete="email" value="{{ old('email') }}"
                            class="block w-full pl-10 pr-3 py-2.5 text-sm rounded-xl border @error('email') border-red-500 ring-1 ring-red-500 @else border-slate-300 @enderror focus:ring-2 focus:ring-johor-blue focus:border-johor-blue transition"
                            placeholder="you@example.com">
                    </div>
                    @error('email')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">{{ __('jjj.auth.password') }}</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <i class="fa-solid fa-key text-sm"></i>
                        </div>
                        <input id="password" name="password" type="password" required autocomplete="current-password"
                            class="block w-full pl-10 pr-3 py-2.5 text-sm rounded-xl border @error('password') border-red-500 ring-1 ring-red-500 @else border-slate-300 @enderror focus:ring-2 focus:ring-johor-blue focus:border-johor-blue transition"
                            placeholder="••••••••">
                    </div>
                    @error('password')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="flex items-center space-x-2 text-slate-600">
                        <input type="checkbox" name="remember" class="rounded text-johor-blue focus:ring-johor-blue border-slate-300">
                        <span>{{ __('jjj.auth.remember') }}</span>
                    </label>
                    <a href="{{ route('complaints.track') }}" class="font-semibold text-johor-blue hover:underline">{{ __('jjj.auth.track_without_login') }}</a>
                </div>

                <button type="submit" class="w-full bg-gradient-to-r from-johor-blue to-johor-dark hover:from-johor-dark hover:to-slate-900 text-white font-bold py-3 px-4 rounded-xl shadow-md hover:shadow-lg transition transform hover:-translate-y-0.5 text-sm">
                    {{ __('jjj.auth.sign_in') }}
                </button>
            </form>

            <div class="mt-6 text-center text-xs text-slate-500 border-t border-slate-100 pt-5">
                {{ __('jjj.auth.no_account') }} 
                <a href="{{ route('register') }}" class="font-bold text-johor-red hover:underline ml-1">{{ __('jjj.auth.register_here') }}</a>
            </div>
        </div>

    </div>
</div>

<script>
    function fillCreds(email, password) {
        document.getElementById('email').value = email;
        document.getElementById('password').value = password;
    }
</script>
@endsection
