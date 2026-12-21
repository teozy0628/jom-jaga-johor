@php
    $currentLocale = app()->getLocale();
    $locales = [
        'en' => 'EN',
        'ms' => 'BM',
        'zh' => '中文',
    ];
    $dark = $dark ?? false;
@endphp

<div class="inline-flex items-center rounded-xl p-0.5 border {{ $dark ? 'bg-slate-800 border-slate-700' : 'bg-slate-100 border-slate-200' }}" role="group" aria-label="{{ __('jjj.portal.language') }}">
    <span class="px-1.5 text-[10px] {{ $dark ? 'text-slate-400' : 'text-slate-400' }} hidden sm:inline">
        <i class="fa-solid fa-globe"></i>
    </span>
    @foreach($locales as $code => $label)
        <a href="{{ route('locale.switch', $code) }}"
            class="px-2 py-1 rounded-lg text-[11px] font-extrabold transition {{ $currentLocale === $code
                ? 'bg-johor-blue text-white shadow-sm'
                : ($dark ? 'text-slate-300 hover:text-white' : 'text-slate-600 hover:text-johor-blue') }}">
            {{ $label }}
        </a>
    @endforeach
</div>
