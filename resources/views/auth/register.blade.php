@extends('layouts.app')

@section('title', 'Register Tourist Account — Jom Jaga Johor')

@section('content')
<div class="min-h-[75vh] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-6">
        
        <!-- Header -->
        <div class="text-center">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-gradient-to-tr from-johor-red to-amber-500 text-white shadow-lg mb-3">
                <i class="fa-solid fa-user-plus text-2xl"></i>
            </div>
            <h2 class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ __('jjj.auth.register_title') }}</h2>
            <p class="mt-1 text-xs text-slate-500">{{ __('jjj.auth.register_sub') }}</p>
        </div>

        <!-- Register Card -->
        <div class="bg-white p-8 rounded-3xl shadow-xl border border-slate-100">
            <form action="{{ route('register') }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label for="name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('jjj.auth.full_name') }}</label>
                    <input id="name" name="name" type="text" required value="{{ old('name') }}"
                        class="block w-full px-3 py-2.5 text-sm rounded-xl border @error('name') border-red-500 @else border-slate-300 @enderror focus:ring-2 focus:ring-johor-blue focus:border-johor-blue transition"
                        placeholder="e.g. John Doe / Fatimah Ali">
                    @error('name')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('jjj.auth.email') }}</label>
                    <input id="email" name="email" type="email" required value="{{ old('email') }}"
                        class="block w-full px-3 py-2.5 text-sm rounded-xl border @error('email') border-red-500 @else border-slate-300 @enderror focus:ring-2 focus:ring-johor-blue focus:border-johor-blue transition"
                        placeholder="you@example.com">
                    @error('email')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="phone" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('jjj.auth.phone_optional') }}</label>
                    <input id="phone" name="phone" type="text" value="{{ old('phone') }}"
                        class="block w-full px-3 py-2.5 text-sm rounded-xl border @error('phone') border-red-500 @else border-slate-300 @enderror focus:ring-2 focus:ring-johor-blue focus:border-johor-blue transition"
                        placeholder="+6012-345 6789">
                    @error('phone')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('jjj.auth.password') }}</label>
                    <input id="password" name="password" type="password" required
                        class="block w-full px-3 py-2.5 text-sm rounded-xl border @error('password') border-red-500 @else border-slate-300 @enderror focus:ring-2 focus:ring-johor-blue focus:border-johor-blue transition"
                        placeholder="At least 6 characters">
                    @error('password')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">{{ __('jjj.auth.confirm_password') }}</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required
                        class="block w-full px-3 py-2.5 text-sm rounded-xl border border-slate-300 focus:ring-2 focus:ring-johor-blue focus:border-johor-blue transition"
                        placeholder="Re-type your password">
                </div>

                <div class="pt-2">
                    <button type="submit" class="w-full bg-gradient-to-r from-johor-red to-red-600 hover:from-red-600 hover:to-red-700 text-white font-bold py-3 px-4 rounded-xl shadow-md hover:shadow-lg transition transform hover:-translate-y-0.5 text-sm">
                        {{ __('jjj.auth.create_account') }}
                    </button>
                </div>
            </form>

            <div class="mt-6 text-center text-xs text-slate-500 border-t border-slate-100 pt-5">
                {{ __('jjj.auth.already_registered') }} 
                <a href="{{ route('login') }}" class="font-bold text-johor-blue hover:underline ml-1">{{ __('jjj.auth.sign_in_instead') }}</a>
            </div>
        </div>

    </div>
</div>
@endsection
