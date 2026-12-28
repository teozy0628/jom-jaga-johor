@extends('layouts.admin')

@section('title', 'Manage Tourist Attractions — JJJ Admin')

@section('content')
<div class="space-y-6" x-data="{ createModal: false, editModal: false, editData: {} }">

    <!-- Header & Action -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ __('jjj.admin.attractions_title') }}</h1>
            <p class="text-xs text-slate-500 mt-0.5">{{ __('jjj.admin.attractions_sub') }}</p>
        </div>
        <button @click="createModal = true" class="inline-flex items-center space-x-1.5 bg-johor-blue hover:bg-johor-dark text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow transition">
            <i class="fa-solid fa-plus-circle"></i>
            <span>{{ __('jjj.admin.add_attraction') }}</span>
        </button>
    </div>

    <!-- Filter & Table -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 bg-slate-50 border-b border-slate-100 flex flex-col sm:flex-row gap-3">
            <form action="{{ route('admin.attractions.index') }}" method="GET" class="flex flex-col sm:flex-row gap-3 flex-1">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('jjj.admin.search_landmark_ph') }}"
                    class="px-3 py-2 text-xs rounded-xl border border-slate-300 flex-1">
                
                <select name="district_id" onchange="this.form.submit()" class="text-xs rounded-xl border border-slate-300 px-3 py-2">
                    <option value="">{{ __('jjj.admin.all_districts_count') }}</option>
                    @foreach($districts as $d)
                        <option value="{{ $d->id }}" {{ request('district_id') == $d->id ? 'selected' : '' }}>{{ \App\Support\JjjLocalizer::district($d->district_name) }}</option>
                    @endforeach
                </select>

                <button type="submit" class="bg-slate-800 text-white font-bold text-xs px-4 py-2 rounded-xl">{{ __('jjj.admin.filter_btn') }}</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-100 text-slate-600 font-bold uppercase text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-6">{{ __('jjj.admin.col_landmark') }}</th>
                        <th class="py-3 px-4">{{ __('jjj.admin.col_district') }}</th>
                        <th class="py-3 px-4">{{ __('jjj.admin.col_location') }}</th>
                        <th class="py-3 px-4 text-center">{{ __('jjj.admin.col_complaints') }}</th>
                        <th class="py-3 px-6 text-right">{{ __('jjj.admin.col_actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($attractions as $attraction)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-3.5 px-6 font-bold text-slate-900">
                                {{ \App\Support\JjjLocalizer::attractionName($attraction->attraction_name) }}
                            </td>
                            <td class="py-3.5 px-4 font-semibold text-slate-600">
                                {{ \App\Support\JjjLocalizer::district($attraction->district->district_name) }}
                            </td>
                            <td class="py-3.5 px-4 text-slate-500 max-w-xs truncate">
                                {{ $attraction->location }}
                            </td>
                            <td class="py-3.5 px-4 text-center font-bold">
                                <span class="bg-slate-100 px-2 py-0.5 rounded text-slate-700">
                                    {{ $attraction->complaints_count }}
                                </span>
                            </td>
                            <td class="py-3.5 px-6 text-right space-x-2">
                                <button type="button" @click="editData = @js($attraction); editModal = true" class="text-johor-blue hover:underline font-bold">
                                    {{ __('jjj.admin.edit') }}
                                </button>
                                <form action="{{ route('admin.attractions.destroy', $attraction) }}" method="POST" class="inline" onsubmit="return confirm('Delete attraction?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-500 hover:underline font-bold">{{ __('jjj.admin.delete') }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-center text-slate-400">No attractions found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-100">
            {{ $attractions->links() }}
        </div>
    </div>

    <!-- Create Modal -->
    <div x-show="createModal" class="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4" style="display: none;" @click.self="createModal = false">
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 space-y-4 shadow-2xl">
            <h3 class="text-base font-extrabold text-slate-900">Add New Tourist Landmark</h3>
            <form action="{{ route('admin.attractions.store') }}" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">District</label>
                    <select name="district_id" required class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2">
                        @foreach($districts as $d)
                            <option value="{{ $d->id }}">{{ $d->district_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Attraction Name</label>
                    <input type="text" name="attraction_name" required placeholder="e.g. Sultan Ibrahim Building" class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Location Address</label>
                    <input type="text" name="location" required placeholder="Full physical address or coordinates description" class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Latitude</label>
                        <input type="number" step="0.0000001" name="latitude" placeholder="1.4571400" class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Longitude</label>
                        <input type="number" step="0.0000001" name="longitude" placeholder="103.7634200" class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Image URL (Optional)</label>
                    <input type="url" name="image_url" placeholder="https://..." class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Description</label>
                    <textarea name="description" rows="3" class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2"></textarea>
                </div>
                <div class="flex justify-end space-x-2 pt-2">
                    <button type="button" @click="createModal = false" class="px-4 py-2 text-xs font-bold text-slate-500">Cancel</button>
                    <button type="submit" class="bg-johor-blue text-white text-xs font-bold px-4 py-2 rounded-xl">Save Landmark</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Modal -->
    <div x-show="editModal" class="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4" style="display: none;" @click.self="editModal = false">
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 space-y-4 shadow-2xl">
            <h3 class="text-base font-extrabold text-slate-900">Edit Tourist Landmark</h3>
            <form :action="'{{ url('admin/attractions') }}/' + editData.id" method="POST" class="space-y-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">District</label>
                    <select name="district_id" x-model="editData.district_id" required class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2">
                        @foreach($districts as $d)
                            <option value="{{ $d->id }}">{{ $d->district_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Attraction Name</label>
                    <input type="text" name="attraction_name" x-model="editData.attraction_name" required class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Location Address</label>
                    <input type="text" name="location" x-model="editData.location" required class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Latitude</label>
                        <input type="number" step="0.0000001" name="latitude" x-model="editData.latitude" class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Longitude</label>
                        <input type="number" step="0.0000001" name="longitude" x-model="editData.longitude" class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Image URL (Optional)</label>
                    <input type="url" name="image_url" x-model="editData.image_url" class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Description</label>
                    <textarea name="description" x-model="editData.description" rows="3" class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2"></textarea>
                </div>
                <div class="flex justify-end space-x-2 pt-2">
                    <button type="button" @click="editModal = false" class="px-4 py-2 text-xs font-bold text-slate-500">Cancel</button>
                    <button type="submit" class="bg-johor-blue text-white text-xs font-bold px-4 py-2 rounded-xl">Update Landmark</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
