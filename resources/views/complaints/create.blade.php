@extends('layouts.app')

@section('title', 'Lodge Tourism Complaint / Vandalism — Jom Jaga Johor')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

    <!-- Header -->
    <div class="mb-8">
        <div class="inline-flex items-center space-x-2 text-xs font-bold uppercase tracking-wider text-johor-red mb-1">
            <i class="fa-solid fa-flag text-amber-500"></i>
            <span>Johor Tourism Year 2026 Intake Portal</span>
        </div>
        <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Report Historical Vandalism or Tourism Issue</h1>
        <p class="text-sm text-slate-500 mt-1">Please provide accurate photographic evidence and pinpoint the exact GPS location on the interactive map.</p>
    </div>

    <!-- Complaint Form Card -->
    <div class="bg-white rounded-3xl shadow-xl border border-slate-200 overflow-hidden">
        
        <form action="{{ route('complaints.store') }}" method="POST" enctype="multipart/form-data" class="p-6 sm:p-10 space-y-8" id="complaintForm">
            @csrf

            <!-- Section 1: Classification & Attraction -->
            <div>
                <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider flex items-center mb-4 text-johor-blue">
                    <span class="w-6 h-6 rounded-full bg-blue-100 text-johor-blue flex items-center justify-center mr-2 text-xs font-bold">1</span>
                    Issue Classification & Landmark
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    
                    <!-- Issue Category -->
                    <div>
                        <label for="category_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Complaint Category <span class="text-red-500">*</span>
                        </label>
                        <select id="category_id" name="category_id" required
                            class="w-full text-sm rounded-xl border @error('category_id') border-red-500 @else border-slate-300 @enderror px-3 py-2.5 focus:ring-2 focus:ring-johor-blue focus:border-johor-blue">
                            <option value="">-- Select Issue Category --</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>
                                    {{ $category->category_name }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Tourist Attraction (Optional) -->
                    <div>
                        <label for="attraction_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Associated Tourist Attraction (Optional)
                        </label>
                        <select id="attraction_id" name="attraction_id"
                            class="w-full text-sm rounded-xl border border-slate-300 px-3 py-2.5 focus:ring-2 focus:ring-johor-blue focus:border-johor-blue">
                            <option value="">-- General / Other Attraction in Johor --</option>
                            @foreach($districts as $district)
                                <optgroup label="District: {{ $district->district_name }}">
                                    @foreach($district->touristAttractions as $attraction)
                                        <option value="{{ $attraction->id }}" 
                                            data-location="{{ $attraction->location }}"
                                            {{ (old('attraction_id', $selectedAttraction?->id) == $attraction->id) ? 'selected' : '' }}>
                                            {{ $attraction->attraction_name }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-slate-400 mt-1">If the issue is within a registered landmark, selecting it routes the report faster.</p>
                    </div>

                </div>
            </div>

            <!-- Section 2: Interactive Geolocation Pinning -->
            <div class="border-t border-slate-100 pt-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-3 gap-2">
                    <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider flex items-center text-johor-blue">
                        <span class="w-6 h-6 rounded-full bg-blue-100 text-johor-blue flex items-center justify-center mr-2 text-xs font-bold">2</span>
                        GPS Location & Map Pinning
                    </h2>
                    <button type="button" id="btnGeolocate" class="inline-flex items-center space-x-1.5 text-xs font-bold text-johor-blue hover:text-johor-dark bg-blue-50 hover:bg-blue-100 px-3 py-1.5 rounded-lg transition self-start sm:self-auto">
                        <i class="fa-solid fa-location-crosshairs text-blue-600"></i>
                        <span>Use My Current Location</span>
                    </button>
                </div>
                
                <p class="text-xs text-slate-500 mb-3">
                    Click anywhere on the map or drag the marker to pin the exact position of the vandalized artifact or damaged facility.
                </p>

                <!-- Map Container -->
                <div class="rounded-2xl overflow-hidden border border-slate-300 shadow-inner relative">
                    <div id="interactiveMap" class="w-full h-80 sm:h-96 bg-slate-100"></div>
                    <div class="absolute bottom-2 left-2 z-[400] bg-slate-900/85 backdrop-blur text-white text-[11px] font-mono px-3 py-1 rounded-lg pointer-events-none shadow">
                        📍 Lat: <span id="displayLat">1.4927000</span> | Lng: <span id="displayLng">103.7414000</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-4">
                    <div class="md:col-span-1">
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Pinned Latitude</label>
                        <input type="text" id="latitude" name="latitude" value="{{ old('latitude', '1.4927000') }}" required readonly
                            class="w-full px-3 py-2 text-xs font-mono bg-slate-50 border border-slate-300 rounded-xl text-slate-700">
                        @error('latitude') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="md:col-span-1">
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Pinned Longitude</label>
                        <input type="text" id="longitude" name="longitude" value="{{ old('longitude', '103.7414000') }}" required readonly
                            class="w-full px-3 py-2 text-xs font-mono bg-slate-50 border border-slate-300 rounded-xl text-slate-700">
                        @error('longitude') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="md:col-span-1">
                        <label for="location" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">
                            Address / Landmark Name <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="location" name="location" value="{{ old('location', $selectedAttraction?->location) }}" required
                            placeholder="e.g. Jalan Tan Hiok Nee, Johor Bahru"
                            class="w-full px-3 py-2 text-xs border @error('location') border-red-500 @else border-slate-300 @enderror rounded-xl focus:ring-2 focus:ring-johor-blue focus:border-johor-blue">
                        @error('location') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <!-- Section 3: Evidence Photos Upload -->
            <div class="border-t border-slate-100 pt-6">
                <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider flex items-center mb-1 text-johor-blue">
                    <span class="w-6 h-6 rounded-full bg-blue-100 text-johor-blue flex items-center justify-center mr-2 text-xs font-bold">3</span>
                    Evidence Photo Uploads (Max 5 Images) <span class="text-red-500 ml-1">*</span>
                </h2>
                <p class="text-xs text-slate-500 mb-3">Upload clear photos showing the damage, context, and immediate surroundings (JPEG, PNG, WEBP — up to 5MB each).</p>

                <div class="border-2 border-dashed border-slate-300 hover:border-johor-blue rounded-2xl p-6 text-center transition bg-slate-50/50 cursor-pointer" onclick="document.getElementById('evidenceInput').click()">
                    <input type="file" id="evidenceInput" name="images[]" multiple accept="image/jpeg,image/png,image/jpg,image/webp" required class="hidden" onchange="handleFilePreview(this)">
                    <div class="space-y-2">
                        <i class="fa-solid fa-cloud-arrow-up text-3xl text-johor-blue"></i>
                        <p class="text-xs font-bold text-slate-700">Click to select photos or drag & drop files here</p>
                        <p class="text-[11px] text-slate-400">At least 1 photo required. Up to 5 photos allowed.</p>
                    </div>
                </div>

                <!-- Preview container -->
                <div id="imagePreviewContainer" class="grid grid-cols-2 sm:grid-cols-5 gap-3 mt-4"></div>

                @error('images') <p class="text-xs text-red-500 mt-2">{{ $message }}</p> @enderror
                @error('images.*') <p class="text-xs text-red-500 mt-2">{{ $message }}</p> @enderror
            </div>

            <!-- Section 4: Incident Description -->
            <div class="border-t border-slate-100 pt-6">
                <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider flex items-center mb-1 text-johor-blue">
                    <span class="w-6 h-6 rounded-full bg-blue-100 text-johor-blue flex items-center justify-center mr-2 text-xs font-bold">4</span>
                    Detailed Description & Observations <span class="text-red-500 ml-1">*</span>
                </h2>
                <p class="text-xs text-slate-500 mb-3">Provide full context (e.g. what kind of paint was used, extent of structural hazard, time of observation).</p>

                <textarea id="description" name="description" rows="4" required minlength="10"
                    placeholder="Describe the historical defacement or maintenance defect in detail..."
                    class="w-full px-3.5 py-2.5 text-sm rounded-xl border @error('description') border-red-500 @else border-slate-300 @enderror focus:ring-2 focus:ring-johor-blue focus:border-johor-blue transition leading-relaxed">{{ old('description') }}</textarea>
                @error('description') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <!-- Submit Button Bar -->
            <div class="border-t border-slate-200 pt-6 flex flex-col sm:flex-row items-center justify-between gap-4">
                <a href="{{ route('home') }}" class="text-xs font-bold text-slate-500 hover:text-slate-800">
                    &larr; Cancel and return home
                </a>
                <button type="submit" id="btnSubmitComplaint" class="w-full sm:w-auto inline-flex items-center justify-center space-x-2 bg-gradient-to-r from-johor-red to-red-600 hover:from-red-600 hover:to-red-700 text-white font-extrabold px-8 py-3.5 rounded-xl shadow-lg hover:shadow-xl transition transform hover:-translate-y-0.5 text-sm">
                    <i class="fa-solid fa-paper-plane"></i>
                    <span>Submit Tourism Complaint</span>
                </button>
            </div>

        </form>

    </div>
</div>

@push('scripts')
<script>
    // ----------------------------------------------------
    // MAP ENGINE INITIALIZATION (Google Maps or Leaflet)
    // ----------------------------------------------------
    const defaultLat = parseFloat("{{ old('latitude', '1.4927000') }}");
    const defaultLng = parseFloat("{{ old('longitude', '103.7414000') }}");
    const googleApiKey = "{{ $googleMapsApiKey }}";

    let map, marker;

    function initLeafletMap(lat, lng) {
        map = L.map('interactiveMap').setView([lat, lng], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);

        marker = L.marker([lat, lng], { draggable: true }).addTo(map);

        marker.on('dragend', function (e) {
            const pos = marker.getLatLng();
            updateCoordinates(pos.lat, pos.lng);
        });

        map.on('click', function (e) {
            marker.setLatLng(e.latlng);
            updateCoordinates(e.latlng.lat, e.latlng.lng);
        });
    }

    function updateCoordinates(lat, lng) {
        const roundedLat = parseFloat(lat).toFixed(7);
        const roundedLng = parseFloat(lng).toFixed(7);
        document.getElementById('latitude').value = roundedLat;
        document.getElementById('longitude').value = roundedLng;
        document.getElementById('displayLat').innerText = roundedLat;
        document.getElementById('displayLng').innerText = roundedLng;
    }

    // Initialize Map on page load
    document.addEventListener('DOMContentLoaded', function () {
        initLeafletMap(defaultLat, defaultLng);

        // Attraction select listener: update address if empty
        const attractionSelect = document.getElementById('attraction_id');
        const locationInput = document.getElementById('location');

        attractionSelect.addEventListener('change', function () {
            const selectedOption = attractionSelect.options[attractionSelect.selectedIndex];
            const loc = selectedOption.getAttribute('data-location');
            if (loc && (!locationInput.value || locationInput.value.trim() === '')) {
                locationInput.value = loc;
            }
        });

        // Current Location button
        document.getElementById('btnGeolocate').addEventListener('click', function () {
            if (navigator.geolocation) {
                this.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Locating...';
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        const lat = pos.coords.latitude;
                        const lng = pos.coords.longitude;
                        marker.setLatLng([lat, lng]);
                        map.setView([lat, lng], 16);
                        updateCoordinates(lat, lng);
                        this.innerHTML = '<i class="fa-solid fa-check text-emerald-600"></i> Location Pinned!';
                    },
                    (err) => {
                        alert('Could not retrieve current location: ' + err.message);
                        this.innerHTML = '<i class="fa-solid fa-location-crosshairs text-blue-600"></i> Use My Current Location';
                    }
                );
            } else {
                alert('Geolocation is not supported by your browser.');
            }
        });
    });

    // ----------------------------------------------------
    // IMAGE PREVIEW HANDLER
    // ----------------------------------------------------
    function handleFilePreview(input) {
        const previewContainer = document.getElementById('imagePreviewContainer');
        previewContainer.innerHTML = '';

        if (input.files) {
            const files = Array.from(input.files).slice(0, 5); // Limit max 5
            files.forEach((file, index) => {
                if (!file.type.startsWith('image/')) return;

                const reader = new FileReader();
                reader.onload = function (e) {
                    const card = document.createElement('div');
                    card.className = 'relative rounded-xl overflow-hidden border border-slate-200 aspect-square shadow-sm bg-slate-100';
                    card.innerHTML = `
                        <img src="${e.target.result}" class="w-full h-full object-cover">
                        <span class="absolute top-1 left-1 bg-slate-900/80 text-white text-[10px] font-bold px-1.5 py-0.5 rounded">
                            Photo #${index + 1}
                        </span>
                    `;
                    previewContainer.appendChild(card);
                };
                reader.readAsDataURL(file);
            });
        }
    }
</script>
@endpush
@endsection
