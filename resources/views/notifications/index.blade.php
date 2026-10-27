@extends('layouts.app')

@section('title', 'My Notifications — Jom Jaga Johor')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

    <div class="flex items-center justify-between pb-6 border-b border-slate-200 mb-8">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Notifications & Activity</h1>
            <p class="text-xs text-slate-500 mt-1">Status changes, council assignments, and resolution alerts for your reports.</p>
        </div>

        @if($notifications->where('is_read', false)->count() > 0)
            <form action="{{ route('notifications.read_all') }}" method="POST">
                @csrf
                <button type="submit" class="text-xs font-bold text-johor-blue hover:text-johor-dark bg-blue-50 hover:bg-blue-100 px-4 py-2 rounded-xl transition">
                    Mark All as Read
                </button>
            </form>
        @endif
    </div>

    <div class="space-y-3">
        @forelse($notifications as $item)
            <div class="bg-white rounded-2xl p-4 sm:p-5 border {{ !$item->is_read ? 'border-blue-200 bg-blue-50/40 shadow-sm' : 'border-slate-200' }} flex items-start space-x-4 transition">
                <div class="w-10 h-10 rounded-xl {{ !$item->is_read ? 'bg-johor-red text-white' : 'bg-slate-100 text-slate-500' }} flex items-center justify-center flex-shrink-0 text-sm">
                    <i class="fa-solid fa-bell"></i>
                </div>
                
                <div class="flex-1 space-y-1">
                    <p class="text-xs sm:text-sm font-medium text-slate-800 leading-relaxed">{{ $item->message }}</p>
                    <div class="flex items-center space-x-3 text-[11px] text-slate-400">
                        <span><i class="fa-regular fa-clock mr-1"></i>{{ $item->created_at->diffForHumans() }}</span>
                        @if($item->complaint_id)
                            <span>•</span>
                            <a href="{{ route('complaints.show', $item->complaint_id) }}" class="text-johor-blue font-bold hover:underline">
                                View Complaint Details &rarr;
                            </a>
                        @endif
                    </div>
                </div>

                @if(!$item->is_read)
                    <form action="{{ route('notifications.read', $item) }}" method="POST">
                        @csrf
                        <button type="submit" class="text-xs text-slate-400 hover:text-slate-700 p-1" title="Mark as read">
                            <i class="fa-solid fa-check"></i>
                        </button>
                    </form>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-3xl p-12 text-center border border-slate-200">
                <i class="fa-regular fa-bell-slash text-4xl text-slate-300 mb-3"></i>
                <h3 class="text-base font-bold text-slate-700">No notifications yet</h3>
                <p class="text-xs text-slate-400 mt-1">You will receive notifications here whenever the status of your complaints changes.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-8">
        {{ $notifications->links() }}
    </div>

</div>
@endsection
