@extends('layouts.admin')

@section('title', 'Manage Complaint Categories — JJJ Admin')

@section('content')
<div class="space-y-6" x-data="{ createModal: false, editModal: false, editData: {} }">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ __('jjj.admin.categories_title') }}</h1>
            <p class="text-xs text-slate-500 mt-0.5">{{ __('jjj.admin.categories_sub') }}</p>
        </div>
        <button @click="createModal = true" class="inline-flex items-center space-x-1.5 bg-johor-blue hover:bg-johor-dark text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow transition">
            <i class="fa-solid fa-plus-circle"></i>
            <span>{{ __('jjj.admin.add_category') }}</span>
        </button>
    </div>

    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-100 text-slate-600 font-bold uppercase text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-6">{{ __('jjj.admin.col_category') }}</th>
                        <th class="py-3 px-4">{{ __('jjj.admin.col_description') }}</th>
                        <th class="py-3 px-4 text-center">{{ __('jjj.admin.col_complaints') }}</th>
                        <th class="py-3 px-6 text-right">{{ __('jjj.admin.col_actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($categories as $category)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-3.5 px-6 font-bold text-slate-900">
                                {{ \App\Support\JjjLocalizer::category($category->category_name) }}
                            </td>
                            <td class="py-3.5 px-4 text-slate-600 leading-relaxed max-w-md">
                                {{ \App\Support\JjjLocalizer::categoryDesc($category->category_name, $category->description) }}
                            </td>
                            <td class="py-3.5 px-4 text-center font-bold">
                                <span class="bg-slate-100 px-2.5 py-0.5 rounded-full text-xs text-slate-700">
                                    {{ $category->complaints_count }}
                                </span>
                            </td>
                            <td class="py-3.5 px-6 text-right space-x-2">
                                <button type="button" @click="editData = @js($category); editModal = true" class="text-johor-blue hover:underline font-bold">
                                    {{ __('jjj.admin.edit') }}
                                </button>
                                <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" class="inline" onsubmit="return confirm('Delete this category?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-500 hover:underline font-bold">{{ __('jjj.admin.delete') }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-6 text-center text-slate-400">No categories defined.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Create Category Modal -->
    <div x-show="createModal" class="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4" style="display: none;" @click.self="createModal = false">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl">
            <h3 class="text-base font-extrabold text-slate-900">Add New Complaint Category</h3>
            <form action="{{ route('admin.categories.store') }}" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Category Name</label>
                    <input type="text" name="category_name" required placeholder="e.g. Wildlife Disturbance" class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Description</label>
                    <textarea name="description" rows="3" placeholder="Context and scope of this category..." class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2"></textarea>
                </div>
                <div class="flex justify-end space-x-2 pt-2">
                    <button type="button" @click="createModal = false" class="px-4 py-2 text-xs font-bold text-slate-500">Cancel</button>
                    <button type="submit" class="bg-johor-blue text-white text-xs font-bold px-4 py-2 rounded-xl">Save Category</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Category Modal -->
    <div x-show="editModal" class="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4" style="display: none;" @click.self="editModal = false">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl">
            <h3 class="text-base font-extrabold text-slate-900">Edit Complaint Category</h3>
            <form :action="'{{ url('admin/categories') }}/' + editData.id" method="POST" class="space-y-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Category Name</label>
                    <input type="text" name="category_name" x-model="editData.category_name" required class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Description</label>
                    <textarea name="description" x-model="editData.description" rows="3" class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2"></textarea>
                </div>
                <div class="flex justify-end space-x-2 pt-2">
                    <button type="button" @click="editModal = false" class="px-4 py-2 text-xs font-bold text-slate-500">Cancel</button>
                    <button type="submit" class="bg-johor-blue text-white text-xs font-bold px-4 py-2 rounded-xl">Update Category</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
