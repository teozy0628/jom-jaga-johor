@extends('layouts.app')

@section('title', 'Profile Settings — Jom Jaga Johor')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="bg-white rounded-3xl shadow-xl border border-slate-100 p-8">
        
        <div class="flex items-center space-x-4 border-b border-slate-100 pb-6 mb-6">
            <div class="w-16 h-16 rounded-2xl bg-gradient-to-tr from-johor-blue to-sky-600 text-white flex items-center justify-center font-bold text-2xl shadow-md">
                {{ strtoupper(substr($user->name, 0, 1)) }}
            </div>
            <div>
                <h2 class="text-xl font-extrabold text-slate-800">{{ $user->name }}</h2>
                <p class="text-xs text-slate-500">{{ $user->email }}</p>
                <span class="inline-block mt-1 text-[11px] font-bold uppercase px-2.5 py-0.5 rounded-full {{ $user->isAdmin() ? 'bg-indigo-100 text-indigo-700' : 'bg-emerald-100 text-emerald-700' }}">
                    {{ $user->isAdmin() ? __('jjj.nav.role_admin') : __('jjj.nav.role_user') }}
                </span>
            </div>
        </div>

        <form action="{{ route('profile.update') }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">{{ __('jjj.auth.full_name') }}</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                        class="w-full px-3 py-2.5 text-sm rounded-xl border border-slate-300 focus:ring-2 focus:ring-johor-blue focus:border-johor-blue transition">
                    @error('name') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">{{ __('jjj.auth.email') }}</label>
                    <input type="email" value="{{ $user->email }}" disabled
                        class="w-full px-3 py-2.5 text-sm rounded-xl border border-slate-200 bg-slate-50 text-slate-500 cursor-not-allowed">
                    <p class="text-[10px] text-slate-400 mt-1">{{ __('jjj.auth.email_locked') }}</p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">{{ __('jjj.auth.phone') }}</label>
                    <input type="text" name="phone" value="{{ old('phone', $user->phone) }}"
                        class="w-full px-3 py-2.5 text-sm rounded-xl border border-slate-300 focus:ring-2 focus:ring-johor-blue focus:border-johor-blue transition"
                        placeholder="+6012-345 6789">
                    @error('phone') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="border-t border-slate-100 pt-6">
                <h3 class="text-sm font-bold text-slate-800 mb-3">{{ __('jjj.auth.change_password') }}</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">{{ __('jjj.auth.current_password') }}</label>
                        <input type="password" name="current_password"
                            class="w-full px-3 py-2.5 text-sm rounded-xl border border-slate-300 focus:ring-2 focus:ring-johor-blue focus:border-johor-blue transition">
                        @error('current_password') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">{{ __('jjj.auth.new_password') }}</label>
                        <input type="password" name="new_password"
                            class="w-full px-3 py-2.5 text-sm rounded-xl border border-slate-300 focus:ring-2 focus:ring-johor-blue focus:border-johor-blue transition">
                        @error('new_password') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div class="flex justify-end pt-4">
                <button type="submit" class="bg-johor-blue hover:bg-johor-dark text-white font-bold py-2.5 px-6 rounded-xl shadow transition text-sm">
                    {{ __('jjj.common.save_changes') }}
                </button>
            </div>
        </form>

    </div>
</div>
@endsection
