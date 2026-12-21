@extends('layouts.app')

@section('title', 'Lodge Tourism Complaint / Vandalism — Jom Jaga Johor')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

    <!-- Header -->
    <div class="mb-8">
        <div class="inline-flex items-center space-x-2 text-xs font-bold uppercase tracking-wider text-johor-red mb-1">
            <i class="fa-solid fa-flag text-amber-500"></i>
            <span>{{ __('jjj.create.portal_tag') }}</span>
        </div>
        <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">{{ __('jjj.create.title') }}</h1>
        <p class="text-sm text-slate-500 mt-1">{{ __('jjj.create.subtitle') }}</p>
    </div>

    <!-- Complaint Form Card -->
    <div class="bg-white rounded-3xl shadow-xl border border-slate-200 overflow-hidden">
        
        <form action="{{ route('complaints.store') }}" method="POST" enctype="multipart/form-data" class="p-6 sm:p-10 space-y-8" id="complaintForm">
            @csrf

            <!-- Section 1: Classification & Attraction -->
            <div>
                <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider flex items-center mb-4 text-johor-blue">
                    <span class="w-6 h-6 rounded-full bg-blue-100 text-johor-blue flex items-center justify-center mr-2 text-xs font-bold">1</span>
                    {{ __('jjj.create.step1') }}
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    
                    <!-- Issue Category -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="category_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                                {{ __('jjj.create.category_label') }}
                            </label>
                            <span class="inline-flex items-center space-x-1 text-[10px] font-bold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded-full border border-indigo-200">
                                <i class="fa-solid fa-wand-magic-sparkles"></i>
                                <span>{{ __('jjj.create.ai_ready') }}</span>
                            </span>
                        </div>
                        <input type="hidden" id="auto_classify" name="auto_classify" value="{{ old('category_id') ? '0' : '1' }}">
                        <select id="category_id" name="category_id"
                            onchange="document.getElementById('auto_classify').value = this.value ? '0' : '1';"
                            class="w-full text-sm rounded-xl border @error('category_id') border-red-500 @else border-slate-300 @enderror px-3 py-2.5 focus:ring-2 focus:ring-johor-blue focus:border-johor-blue">
                            <option value="">{{ __('jjj.create.auto_detect_option') }}</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>
                                    {{ $category->category_name }}
                                </option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-slate-400 mt-1">Leave on Auto-Detect or pick manually. AI will also smart-route to the nearest Johor council.</p>
                        @error('category_id')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Tourist Attraction (Optional) -->
                    <div>
                        <label for="attraction_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            {{ __('jjj.create.attraction_label') }}
                        </label>
                        <select id="attraction_id" name="attraction_id"
                            class="w-full text-sm rounded-xl border border-slate-300 px-3 py-2.5 focus:ring-2 focus:ring-johor-blue focus:border-johor-blue">
                            <option value="">{{ __('jjj.create.attraction_none') }}</option>
                            @foreach($districts as $district)
                                <optgroup label="District: {{ $district->district_name }}">
                                    @foreach($district->touristAttractions as $attraction)
                                        <option value="{{ $attraction->id }}" 
                                            data-location="{{ $attraction->location }}"
                                            data-lat="{{ $attraction->latitude }}"
                                            data-lng="{{ $attraction->longitude }}"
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
                        {{ __('jjj.create.step2') }}
                    </h2>
                    <button type="button" id="btnGeolocate" class="inline-flex items-center space-x-1.5 text-xs font-bold text-johor-blue hover:text-johor-dark bg-blue-50 hover:bg-blue-100 px-3 py-1.5 rounded-lg transition self-start sm:self-auto">
                        <i class="fa-solid fa-location-crosshairs text-blue-600"></i>
                        <span>{{ __('jjj.create.use_location') }}</span>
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
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">{{ __('jjj.create.lat_label') }}</label>
                        <input type="text" id="latitude" name="latitude" value="{{ old('latitude', '1.4927000') }}" required readonly
                            class="w-full px-3 py-2 text-xs font-mono bg-slate-50 border border-slate-300 rounded-xl text-slate-700">
                        @error('latitude') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="md:col-span-1">
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">{{ __('jjj.create.lng_label') }}</label>
                        <input type="text" id="longitude" name="longitude" value="{{ old('longitude', '103.7414000') }}" required readonly
                            class="w-full px-3 py-2 text-xs font-mono bg-slate-50 border border-slate-300 rounded-xl text-slate-700">
                        @error('longitude') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="md:col-span-1">
                        <label for="location" class="block text-[11px] font-bold uppercase text-slate-700 mb-1">
                            {{ __('jjj.create.addr_label') }} <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="location" name="location" value="{{ old('location', $selectedAttraction?->location) }}" required
                            placeholder="e.g. Jalan Tan Hiok Nee, Johor Bahru"
                            class="w-full px-3 py-2 text-xs border @error('location') border-red-500 @else border-slate-300 @enderror rounded-xl focus:ring-2 focus:ring-johor-blue focus:border-johor-blue">
                        @error('location') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <!-- Live 48h / 100m Duplicate Detection Banner -->
                <div id="duplicateAlertBox" class="hidden mt-4 bg-amber-50 border-2 border-amber-300 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-sm">
                    <div class="flex items-start space-x-3">
                        <div class="w-9 h-9 rounded-xl bg-amber-500 text-white flex items-center justify-center flex-shrink-0 mt-0.5">
                            <i class="fa-solid fa-layer-group"></i>
                        </div>
                        <div class="text-xs space-y-1">
                            <h4 class="font-extrabold text-amber-950">{{ __('jjj.duplicate.nearby_title') }} (<span id="dupComplaintNo" class="font-mono text-johor-red">CMP-XXXX</span>)</h4>
                            <p id="dupDescription" class="text-amber-900 leading-relaxed"></p>
                        </div>
                    </div>
                    <a id="dupTrackLink" href="#" target="_blank" class="inline-flex items-center space-x-1.5 bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold px-3.5 py-2 rounded-xl whitespace-nowrap transition self-start sm:self-center">
                        <span>{{ __('jjj.duplicate.view_existing') }}</span>
                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                    </a>
                </div>
            </div>

            <!-- Section 3: Evidence Photos Upload -->
            <div class="border-t border-slate-100 pt-6">
                <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider flex items-center mb-1 text-johor-blue">
                    <span class="w-6 h-6 rounded-full bg-blue-100 text-johor-blue flex items-center justify-center mr-2 text-xs font-bold">3</span>
                    {{ __('jjj.create.step3') }} <span class="text-red-500 ml-1">*</span>
                </h2>
                <p class="text-xs text-slate-500 mb-3">{{ __('jjj.create.dropzone_sub') }}</p>

                <div class="border-2 border-dashed border-slate-300 hover:border-johor-blue rounded-2xl p-6 text-center transition bg-slate-50/50 cursor-pointer" onclick="document.getElementById('evidenceInput').click()">
                    <input type="file" id="evidenceInput" name="images[]" multiple accept="image/jpeg,image/png,image/jpg,image/webp" required class="hidden" onchange="handleFilePreview(this)">
                    <div class="space-y-2">
                        <i class="fa-solid fa-cloud-arrow-up text-3xl text-johor-blue"></i>
                        <p class="text-xs font-bold text-slate-700">{{ __('jjj.create.dropzone_title') }}</p>
                        <p class="text-[11px] text-slate-400">{{ __('jjj.create.dropzone_sub') }}</p>
                    </div>
                </div>

                <!-- Preview container -->
                <div id="imagePreviewContainer" class="grid grid-cols-2 sm:grid-cols-5 gap-3 mt-4"></div>

                @error('images') <p class="text-xs text-red-500 mt-2">{{ $message }}</p> @enderror
                @error('images.*') <p class="text-xs text-red-500 mt-2">{{ $message }}</p> @enderror
            </div>

            <!-- Section 4: Incident Description -->
            <div class="border-t border-slate-100 pt-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-1 gap-2">
                    <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider flex items-center text-johor-blue">
                        <span class="w-6 h-6 rounded-full bg-blue-100 text-johor-blue flex items-center justify-center mr-2 text-xs font-bold">4</span>
                        {{ __('jjj.create.step4') }} <span class="text-red-500 ml-1">*</span>
                    </h2>
                    <button type="button" id="btnAiAnalyze"
                        class="inline-flex items-center space-x-1.5 text-xs font-bold text-white bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 px-3.5 py-1.5 rounded-xl shadow-sm transition self-start sm:self-auto">
                        <i class="fa-solid fa-wand-magic-sparkles"></i>
                        <span>{{ __('jjj.create.ai_preview_btn') }}</span>
                    </button>
                </div>
                <p class="text-xs text-slate-500 mb-3">{{ __('jjj.create.desc_hint') }}</p>

                <textarea id="description" name="description" rows="4" required minlength="10"
                    placeholder="Describe the historical defacement or maintenance defect in detail..."
                    class="w-full px-3.5 py-2.5 text-sm rounded-xl border @error('description') border-red-500 @else border-slate-300 @enderror focus:ring-2 focus:ring-johor-blue focus:border-johor-blue transition leading-relaxed">{{ old('description') }}</textarea>
                @error('description') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror

                <!-- Live AI Preview Result Box -->
                <div id="aiPreviewBox" class="hidden mt-4 bg-gradient-to-br from-indigo-50/90 to-blue-50/80 border border-indigo-200 rounded-2xl p-4 sm:p-5 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center space-x-2">
                            <span class="w-7 h-7 rounded-lg bg-indigo-600 text-white flex items-center justify-center text-xs">
                                <i class="fa-solid fa-robot"></i>
                            </span>
                            <div>
                                <h3 class="text-xs font-extrabold text-slate-900 uppercase tracking-wider">AI Smart Triage Prediction</h3>
                                <p class="text-[11px] text-slate-500">Confidence: <strong id="aiConfidenceText" class="text-indigo-700">--%</strong> • Engine: <span id="aiProviderText" class="font-mono">--</span></p>
                            </div>
                        </div>
                        <span id="aiPriorityBadge" class="inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold border">--</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs bg-white/80 rounded-xl p-3 border border-indigo-100">
                        <div>
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Detected Category</span>
                            <span id="aiCategoryText" class="font-extrabold text-slate-900">--</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Smart-Routed Municipal Council</span>
                            <span id="aiAuthorityText" class="font-extrabold text-johor-blue">--</span>
                        </div>
                    </div>

                    <p id="aiReasoningText" class="text-xs text-slate-600 leading-relaxed"></p>
                </div>
            </div>

            <!-- Submit Button Bar -->
            <div class="border-t border-slate-200 pt-6 flex flex-col sm:flex-row items-center justify-between gap-4">
                <a href="{{ route('home') }}" class="text-xs font-bold text-slate-500 hover:text-slate-800">
                    &larr; {{ __('jjj.create.cancel_home') }}
                </a>
                <button type="submit" id="btnSubmitComplaint" class="w-full sm:w-auto inline-flex items-center justify-center space-x-2 bg-gradient-to-r from-johor-red to-red-600 hover:from-red-600 hover:to-red-700 text-white font-extrabold px-8 py-3.5 rounded-xl shadow-lg hover:shadow-xl transition transform hover:-translate-y-0.5 text-sm">
                    <i class="fa-solid fa-paper-plane"></i>
                    <span>{{ __('jjj.create.submit_btn') }}</span>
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
        if (typeof scheduleDuplicateCheck === 'function') {
            scheduleDuplicateCheck();
        }
    }

    let dupCheckTimer = null;
    function scheduleDuplicateCheck() {
        clearTimeout(dupCheckTimer);
        dupCheckTimer = setTimeout(runDuplicateCheck, 350);
    }

    async function runDuplicateCheck() {
        const alertBox = document.getElementById('duplicateAlertBox');
        if (!alertBox) return;

        const lat = document.getElementById('latitude')?.value;
        const lng = document.getElementById('longitude')?.value;
        const categoryId = document.getElementById('category_id')?.value || null;
        const description = document.getElementById('description')?.value?.trim() || '';

        if (!lat || !lng || (!categoryId && description.length < 5)) {
            alertBox.classList.add('hidden');
            return;
        }

        try {
            const res = await fetch("{{ route('complaints.check_duplicates') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({
                    latitude: lat,
                    longitude: lng,
                    category_id: categoryId,
                    description: description
                })
            });

            if (!res.ok) return;
            const payload = await res.json();
            if (payload.found && payload.master) {
                const m = payload.master;
                const template = @json(__('jjj.duplicate.nearby_desc'));
                document.getElementById('dupComplaintNo').innerText = m.complaint_no;
                document.getElementById('dupDescription').innerText = template
                    .replace(':complaint_no', m.complaint_no)
                    .replace(':distance', m.distance_meters)
                    .replace(':time', m.created_at_human || '');
                document.getElementById('dupTrackLink').setAttribute('href', m.track_url);
                alertBox.classList.remove('hidden');
            } else {
                alertBox.classList.add('hidden');
            }
        } catch (e) {
            // Non-blocking UI hint
        }
    }

    // Initialize Map on page load
    document.addEventListener('DOMContentLoaded', function () {
        initLeafletMap(defaultLat, defaultLng);

        const categorySelect = document.getElementById('category_id');
        if (categorySelect) {
            categorySelect.addEventListener('change', scheduleDuplicateCheck);
        }
        const descInput = document.getElementById('description');
        if (descInput) {
            descInput.addEventListener('blur', scheduleDuplicateCheck);
        }
        scheduleDuplicateCheck();

        // Attraction select listener: update address if empty
        const attractionSelect = document.getElementById('attraction_id');
        const locationInput = document.getElementById('location');

        attractionSelect.addEventListener('change', function () {
            const selectedOption = attractionSelect.options[attractionSelect.selectedIndex];
            const loc = selectedOption.getAttribute('data-location');
            const attrLat = parseFloat(selectedOption.getAttribute('data-lat') || '');
            const attrLng = parseFloat(selectedOption.getAttribute('data-lng') || '');
            if (loc && (!locationInput.value || locationInput.value.trim() === '')) {
                locationInput.value = loc;
            }
            if (!isNaN(attrLat) && !isNaN(attrLng) && marker && map) {
                marker.setLatLng([attrLat, attrLng]);
                map.setView([attrLat, attrLng], 15);
                updateCoordinates(attrLat, attrLng);
            }
        });

        if (attractionSelect.value) {
            const initialOption = attractionSelect.options[attractionSelect.selectedIndex];
            const initLat = parseFloat(initialOption?.getAttribute('data-lat') || '');
            const initLng = parseFloat(initialOption?.getAttribute('data-lng') || '');
            const initLoc = initialOption?.getAttribute('data-location');
            if (initLoc && (!locationInput.value || locationInput.value.trim() === '')) {
                locationInput.value = initLoc;
            }
            if (!isNaN(initLat) && !isNaN(initLng) && marker && map) {
                marker.setLatLng([initLat, initLng]);
                map.setView([initLat, initLng], 15);
                updateCoordinates(initLat, initLng);
            }
        }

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

    // ----------------------------------------------------
    // AI AUTO-CLASSIFICATION & SMART ROUTING PREVIEW
    // ----------------------------------------------------
    document.addEventListener('DOMContentLoaded', function () {
        const btnAiAnalyze = document.getElementById('btnAiAnalyze');
        if (!btnAiAnalyze) return;

        btnAiAnalyze.addEventListener('click', async function () {
            const description = document.getElementById('description').value.trim();
            if (description.length < 5) {
                alert('Please enter at least a brief description (5+ characters) for AI analysis.');
                document.getElementById('description').focus();
                return;
            }

            const originalHtml = btnAiAnalyze.innerHTML;
            btnAiAnalyze.disabled = true;
            btnAiAnalyze.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>Analyzing with AI...</span>';

            try {
                const response = await fetch("{{ route('complaints.ai_analyze') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({
                        description: description,
                        location: document.getElementById('location').value.trim(),
                        attraction_id: document.getElementById('attraction_id').value || null,
                        latitude: document.getElementById('latitude').value,
                        longitude: document.getElementById('longitude').value
                    })
                });

                const payload = await response.json();
                if (!response.ok || payload.status !== 'ok') {
                    throw new Error(payload.message || 'AI preview unavailable.');
                }

                const data = payload.data;
                document.getElementById('aiCategoryText').innerText = data.category_name;
                document.getElementById('aiAuthorityText').innerText = `${data.authority_name} (${data.district_name})`;
                document.getElementById('aiConfidenceText').innerText = `${data.confidence}%`;
                document.getElementById('aiProviderText').innerText = data.provider;
                document.getElementById('aiReasoningText').innerText = data.reasoning;

                const badge = document.getElementById('aiPriorityBadge');
                const badgeStyles = {
                    'Critical': 'bg-rose-100 text-rose-800 border-rose-300',
                    'High': 'bg-orange-100 text-orange-800 border-orange-200',
                    'Medium': 'bg-amber-50 text-amber-800 border-amber-200',
                    'Low': 'bg-slate-100 text-slate-700 border-slate-200'
                };
                badge.className = `inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold border ${badgeStyles[data.priority] || badgeStyles['Medium']}`;
                badge.innerText = `${data.priority} Priority`;

                // Auto-select detected category in dropdown if user hadn't chosen manually
                const catSelect = document.getElementById('category_id');
                if (!catSelect.value) {
                    catSelect.value = data.category_id;
                    document.getElementById('auto_classify').value = '0';
                }

                document.getElementById('aiPreviewBox').classList.remove('hidden');
                scheduleDuplicateCheck();
            } catch (err) {
                alert('AI Triage Preview Error: ' + err.message);
            } finally {
                btnAiAnalyze.disabled = false;
                btnAiAnalyze.innerHTML = originalHtml;
            }
        });
    });
</script>
@endpush
@endsection
