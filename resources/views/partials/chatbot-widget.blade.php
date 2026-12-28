@php
    $locale = app()->getLocale();
    $chatLabels = match ($locale) {
        'zh' => [
            'title' => '柔佛旅游 AI 小助理',
            'pill_cap' => '景点问答 • 拍照报修 • 5语支持',
            'subtitle' => '景点问答 • 多语言支持 • 对话式一键报修',
            'welcome' => '你好！欢迎来到 2026 柔佛旅游年。点选下方功能卡片或快捷按钮，立刻体验我的能力：',
            'q1_label' => '🏮 景点开放时间',
            'q1' => '陈旭年文化街几点关门？',
            'q2_label' => '💡 路灯/设施损坏',
            'q2' => '我在这边看到有路灯坏了',
            'q3_label' => '🎨 举报古迹涂鸦',
            'q3' => '古迹墙面上有破坏涂鸦',
            'q4_label' => '🗑️ 垃圾溢满',
            'q4' => '景点垃圾桶溢满需要清理',
            'q5_label' => '🤖 AI 能做什么',
            'q5' => '你能做什么？',
            'cap_1_t' => '🏛️ 景点历史与开放时间',
            'cap_1_d' => '查询柔佛23个热门景点历史背景与游玩建议时间（点击试问）',
            'cap_2_t' => '📸 对话式 GPS + 拍照一键报修',
            'cap_2_d' => '直接描述涂鸦、路灯损坏或垃圾，AI 自动分类并弹出定位拍照卡',
            'cap_3_t' => '🌐 5语智能识别与自动回复',
            'step_1' => '① GPS定位',
            'step_2' => '② 传现场照',
            'step_3' => '③ 一键提交',
            'placeholder' => '输入问题或现场情况（支持中/英/巫/日/韩）...',
            'gps' => '获取当前 GPS 定位',
            'loc_placeholder' => '补充位置名称或地标（可选）',
            'photo' => '上传现场照片（至少1张）',
            'submit' => '对话式生成投诉工单',
            'login_needed' => '登录后即可直接在聊天窗口提交照片和定位生成工单',
            'login_btn' => '前往登录提交',
        ],
        'ms' => [
            'title' => 'Pembantu AI Pelancongan Johor',
            'pill_cap' => 'Info Tarikan • Aduan Foto • 5 Bahasa',
            'subtitle' => 'Info Tarikan • Pelbagai Bahasa • Aduan Pantas',
            'welcome' => 'Selamat datang ke Tahun Melawat Johor 2026! Ketik kad fungsi di bawah atau butang pantas untuk mencuba:',
            'q1_label' => '🏮 Waktu Buka',
            'q1' => 'Bila Jalan Tan Hiok Nee tutup?',
            'q2_label' => '💡 Lampu Rosak',
            'q2' => 'Saya nampak lampu jalan rosak di sini',
            'q3_label' => '🎨 Contengan',
            'q3' => 'Ada vandalisme contengan di dinding warisan',
            'q4_label' => '🗑️ Sampah Penuh',
            'q4' => 'Tong sampah penuh melimpah di kawasan tarikan',
            'q5_label' => '🤖 Fungsi AI',
            'q5' => 'Apa yang anda boleh bantu?',
            'cap_1_t' => '🏛️ Sejarah & Waktu Buka Tarikan',
            'cap_1_d' => 'Semak sejarah & waktu lawatan mercu tanda Johor (Ketik untuk cuba)',
            'cap_2_t' => '📸 Aduan Pantas GPS + Foto Terus',
            'cap_2_d' => 'Ceritakan kerosakan atau vandalisme untuk buka kad GPS & muat naik foto',
            'cap_3_t' => '🌐 Sokongan Pintar 5 Bahasa',
            'step_1' => '① GPS',
            'step_2' => '② Foto',
            'step_3' => '③ Hantar',
            'placeholder' => 'Tanya soalan atau laporkan isu (EN/BM/中文/JA/KO)...',
            'gps' => 'Guna Lokasi GPS Semasa',
            'loc_placeholder' => 'Nama lokasi / mercu tanda (pilihan)',
            'photo' => 'Muat naik foto bukti (min 1)',
            'submit' => 'Jana Tiket Aduan Terus',
            'login_needed' => 'Sila log masuk untuk menghantar foto & GPS terus dari sembang ini',
            'login_btn' => 'Log Masuk Sekarang',
        ],
        default => [
            'title' => 'Johor Tourism AI Assistant',
            'pill_cap' => 'Attraction Info • Snap Report • 5 Langs',
            'subtitle' => 'Heritage Concierge • Multilingual • Instant Intake',
            'welcome' => 'Welcome to Johor Tourism Year 2026! Tap a capability card below or try a quick scenario:',
            'q1_label' => '🏮 Opening Hours',
            'q1' => 'When does Tan Hiok Nee close?',
            'q2_label' => '💡 Broken Lamp',
            'q2' => 'I see a broken streetlight here',
            'q3_label' => '🎨 Graffiti',
            'q3' => 'Graffiti vandalism on heritage wall',
            'q4_label' => '🗑️ Overflowing Bin',
            'q4' => 'Overflowing trash bin near tourist walk',
            'q5_label' => '🤖 What Can You Do?',
            'q5' => 'What can you help me with?',
            'cap_1_t' => '🏛️ Attraction Info & Visiting Hours',
            'cap_1_d' => 'Ask heritage stories & opening times across Johor (Tap to test)',
            'cap_2_t' => '📸 Chat-to-Report with GPS + Photo',
            'cap_2_d' => 'Describe defects or vandalism to launch a smart-routed GPS + photo ticket',
            'cap_3_t' => '🌐 5-Language Auto Detection',
            'step_1' => '① GPS',
            'step_2' => '② Photo',
            'step_3' => '③ Submit',
            'placeholder' => 'Ask a question or report an issue (EN/BM/中文/JA/KO)...',
            'gps' => 'Pin My Current GPS',
            'loc_placeholder' => 'Landmark or street name (optional)',
            'photo' => 'Attach site photo(s) (min 1)',
            'submit' => 'Create Ticket from Chat',
            'login_needed' => 'Sign in to attach GPS + photos and lodge a ticket directly here',
            'login_btn' => 'Sign In to Submit',
        ],
    };
@endphp

<div id="jjjChatbotRoot" class="fixed bottom-4 right-4 z-50" x-data="jjjChatbot()">
    <!-- Floating Trigger Pill (Clear AI Chatbot Identity) -->
    <button @click="open = !open" type="button"
        class="flex items-center space-x-2 bg-gradient-to-r from-indigo-600 via-johor-blue to-johor-red text-white px-3.5 py-2.5 rounded-full shadow-2xl hover:scale-105 transition transform border border-white/25">
        <span class="relative w-8 h-8 rounded-full bg-white/15 flex items-center justify-center">
            <i class="fa-solid" :class="open ? 'fa-xmark' : 'fa-robot'"></i>
            <span class="absolute -top-0.5 -right-0.5 w-2.5 h-2.5 rounded-full bg-emerald-400 ring-2 ring-indigo-700 animate-pulse"></span>
        </span>
        <div class="text-left pr-1">
            <div class="flex items-center space-x-1.5">
                <span class="bg-amber-400 text-slate-900 text-[9px] font-black px-1.5 py-0.5 rounded-md uppercase leading-none">AI</span>
                <span class="text-xs font-extrabold block leading-tight">{{ $chatLabels['title'] }}</span>
            </div>
            <span class="text-[10px] text-emerald-300 font-semibold hidden sm:block leading-tight">{{ $chatLabels['pill_cap'] }}</span>
        </div>
    </button>

    <!-- Chat Drawer Window -->
    <div x-show="open" x-transition.origin.bottom.right style="display: none;"
        class="absolute bottom-16 right-0 w-[92vw] sm:w-96 bg-white rounded-3xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[82vh]">
        
        <!-- Header -->
        <div class="bg-gradient-to-r from-johor-blue via-johor-dark to-slate-900 text-white px-4 py-3.5 flex items-center justify-between">
            <div class="flex items-center space-x-2.5">
                <div class="w-9 h-9 rounded-2xl bg-white/15 flex items-center justify-center text-amber-300">
                    <i class="fa-solid fa-sparkles"></i>
                </div>
                <div>
                    <h3 class="text-xs font-extrabold tracking-tight">{{ $chatLabels['title'] }}</h3>
                    <p class="text-[10px] text-slate-300">{{ $chatLabels['subtitle'] }}</p>
                </div>
            </div>
            <button @click="open = false" type="button" class="text-slate-300 hover:text-white p-1">
                <i class="fa-solid fa-chevron-down"></i>
            </button>
        </div>

        <!-- Quick Action Prompts (5 Scenarios) -->
        <div class="px-3 py-2 bg-slate-50 border-b border-slate-100 flex items-center gap-1.5 overflow-x-auto no-scrollbar">
            <button type="button" @click="sendQuick('{{ $chatLabels['q1'] }}')"
                class="flex-shrink-0 text-[10px] font-bold bg-white hover:bg-blue-50 text-johor-blue border border-blue-200 px-2.5 py-1 rounded-full transition">
                {{ $chatLabels['q1_label'] }}
            </button>
            <button type="button" @click="sendQuick('{{ $chatLabels['q2'] }}')"
                class="flex-shrink-0 text-[10px] font-bold bg-white hover:bg-rose-50 text-johor-red border border-rose-200 px-2.5 py-1 rounded-full transition">
                {{ $chatLabels['q2_label'] }}
            </button>
            <button type="button" @click="sendQuick('{{ $chatLabels['q3'] }}')"
                class="flex-shrink-0 text-[10px] font-bold bg-white hover:bg-amber-50 text-amber-800 border border-amber-200 px-2.5 py-1 rounded-full transition">
                {{ $chatLabels['q3_label'] }}
            </button>
            <button type="button" @click="sendQuick('{{ $chatLabels['q4'] }}')"
                class="flex-shrink-0 text-[10px] font-bold bg-white hover:bg-emerald-50 text-emerald-800 border border-emerald-200 px-2.5 py-1 rounded-full transition">
                {{ $chatLabels['q4_label'] }}
            </button>
            <button type="button" @click="sendQuick('{{ $chatLabels['q5'] }}')"
                class="flex-shrink-0 text-[10px] font-bold bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 px-2.5 py-1 rounded-full transition">
                {{ $chatLabels['q5_label'] }}
            </button>
        </div>

        <!-- Scrollable Messages Stream -->
        <div id="jjjChatMessages" class="flex-1 overflow-y-auto p-3.5 space-y-3 bg-slate-50/40 text-xs min-h-[240px] max-h-[420px]">
            <template x-for="(msg, idx) in messages" :key="idx">
                <div :class="msg.role === 'user' ? 'flex justify-end' : 'flex justify-start items-start space-x-2'">
                    <template x-if="msg.role === 'bot'">
                        <span class="w-6 h-6 rounded-lg bg-gradient-to-br from-indigo-600 to-johor-blue text-white flex items-center justify-center text-[10px] flex-shrink-0 mt-0.5 shadow-sm">
                            <i class="fa-solid fa-robot"></i>
                        </span>
                    </template>
                    <div :class="msg.role === 'user'
                        ? 'bg-johor-blue text-white rounded-2xl rounded-br-sm px-3.5 py-2.5 max-w-[85%] shadow-sm'
                        : 'bg-white text-slate-700 border border-slate-200 rounded-2xl rounded-bl-sm px-3.5 py-2.5 max-w-[88%] shadow-sm space-y-2'">
                        <template x-if="msg.role === 'bot'">
                            <span class="block text-[9px] font-extrabold uppercase tracking-wider text-indigo-600">AI Tourism Bot</span>
                        </template>
                        <p class="whitespace-pre-line leading-relaxed" x-text="msg.text"></p>

                        <!-- Interactive Capability Cards (Shown on Initial Welcome) -->
                        <template x-if="msg.isWelcome">
                            <div class="mt-2 space-y-1.5">
                                <button type="button" @click="sendQuick(@js($chatLabels['q1']))"
                                    class="w-full text-left bg-blue-50/70 hover:bg-blue-100/80 border border-blue-200 rounded-xl p-2 transition">
                                    <div class="text-[11px] font-extrabold text-johor-blue">{{ $chatLabels['cap_1_t'] }}</div>
                                    <div class="text-[10px] text-slate-600 mt-0.5 leading-snug">{{ $chatLabels['cap_1_d'] }}</div>
                                </button>
                                <button type="button" @click="sendQuick(@js($chatLabels['q2']))"
                                    class="w-full text-left bg-rose-50/70 hover:bg-rose-100/80 border border-rose-200 rounded-xl p-2 transition">
                                    <div class="text-[11px] font-extrabold text-johor-red">{{ $chatLabels['cap_2_t'] }}</div>
                                    <div class="text-[10px] text-slate-600 mt-0.5 leading-snug">{{ $chatLabels['cap_2_d'] }}</div>
                                </button>
                                <div class="bg-indigo-50/70 border border-indigo-200 rounded-xl p-2">
                                    <div class="text-[11px] font-extrabold text-indigo-800">{{ $chatLabels['cap_3_t'] }}</div>
                                    <div class="flex flex-wrap gap-1 mt-1">
                                        <span class="px-1.5 py-0.5 rounded bg-white border border-indigo-200 text-[9px] font-bold text-indigo-700">EN</span>
                                        <span class="px-1.5 py-0.5 rounded bg-white border border-indigo-200 text-[9px] font-bold text-indigo-700">BM</span>
                                        <span class="px-1.5 py-0.5 rounded bg-white border border-indigo-200 text-[9px] font-bold text-indigo-700">中文</span>
                                        <span class="px-1.5 py-0.5 rounded bg-white border border-indigo-200 text-[9px] font-bold text-indigo-700">日本語</span>
                                        <span class="px-1.5 py-0.5 rounded bg-white border border-indigo-200 text-[9px] font-bold text-indigo-700">한국어</span>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <!-- Dynamic Follow-up Action Pills -->
                        <template x-if="msg.suggestions && msg.suggestions.length > 0">
                            <div class="mt-2 pt-2 border-t border-slate-100 flex flex-wrap gap-1.5">
                                <template x-for="(sug, sIdx) in msg.suggestions" :key="sIdx">
                                    <button type="button" @click="sendQuick(sug.prompt)"
                                        class="text-[10px] font-bold bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 px-2.5 py-1 rounded-full transition"
                                        x-text="sug.label"></button>
                                </template>
                            </div>
                        </template>

                        <!-- Guided Report Submission Card -->
                        <template x-if="msg.draft">
                            <div class="mt-2 pt-2.5 border-t border-slate-100 space-y-2">
                                <div class="flex items-center justify-between text-[9px] font-extrabold text-slate-500 bg-slate-50 border border-slate-200 rounded-lg px-2 py-1">
                                    <span class="text-johor-blue">{{ $chatLabels['step_1'] }}</span>
                                    <span>&rarr;</span>
                                    <span class="text-slate-700">{{ $chatLabels['step_2'] }}</span>
                                    <span>&rarr;</span>
                                    <span class="text-johor-red">{{ $chatLabels['step_3'] }}</span>
                                </div>
                                <div class="flex items-center justify-between text-[10px]">
                                    <span class="font-extrabold text-indigo-700" x-text="msg.draft.category_name"></span>
                                    <span class="font-bold px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200" x-text="msg.draft.priority"></span>
                                </div>
                                <p class="text-[10px] text-slate-500">
                                    Council: <strong class="text-slate-800" x-text="msg.draft.authority_name"></strong>
                                </p>

                                @auth
                                    <button type="button" @click="captureGps(msg.draft)"
                                        class="w-full flex items-center justify-center space-x-1.5 bg-blue-50 hover:bg-blue-100 text-johor-blue font-bold py-1.5 px-2.5 rounded-xl border border-blue-200 text-[11px] transition">
                                        <i class="fa-solid fa-location-crosshairs"></i>
                                        <span x-text="msg.draft.gpsPinned ? `GPS: ${msg.draft.latitude}, ${msg.draft.longitude}` : @js($chatLabels['gps'])"></span>
                                    </button>

                                    <input type="text" x-model="msg.draft.location" placeholder="{{ $chatLabels['loc_placeholder'] }}"
                                        class="w-full text-[11px] px-2.5 py-1.5 rounded-xl border border-slate-300 focus:ring-1 focus:ring-johor-blue">

                                    <label class="block text-[10px] font-bold text-slate-600">
                                        <span>{{ $chatLabels['photo'] }}</span>
                                        <input type="file" multiple accept="image/jpeg,image/png,image/jpg,image/webp"
                                            @change="msg.draft.files = Array.from($event.target.files).slice(0, 5)"
                                            class="mt-1 block w-full text-[10px] text-slate-500 file:mr-2 file:py-1 file:px-2 file:rounded-lg file:border-0 file:bg-slate-800 file:text-white file:font-bold">
                                    </label>

                                    <button type="button" @click="submitDraft(msg.draft, idx)" :disabled="submitting"
                                        class="w-full bg-gradient-to-r from-johor-red to-red-600 hover:from-red-600 hover:to-red-700 disabled:opacity-50 text-white font-extrabold py-2 rounded-xl text-[11px] shadow transition">
                                        <span x-text="submitting ? 'Submitting...' : @js($chatLabels['submit'])"></span>
                                    </button>
                                @else
                                    <div class="bg-amber-50 border border-amber-200 rounded-xl p-2 text-[10px] text-amber-900 space-y-1.5">
                                        <p>{{ $chatLabels['login_needed'] }}</p>
                                        <a href="{{ route('login') }}" class="inline-block bg-johor-blue text-white font-bold px-3 py-1 rounded-lg">{{ $chatLabels['login_btn'] }} &rarr;</a>
                                    </div>
                                @endauth
                            </div>
                        </template>

                        <!-- Created Ticket Confirmation Link -->
                        <template x-if="msg.ticket">
                            <div class="mt-2 bg-emerald-50 border border-emerald-200 rounded-xl p-2.5 text-[11px] text-emerald-900 space-y-1">
                                <div class="font-mono font-extrabold text-emerald-800" x-text="msg.ticket.complaint_no"></div>
                                <div class="text-[10px]" x-text="`${msg.ticket.category_name} → ${msg.ticket.authority_name}`"></div>
                                <div class="flex space-x-2 pt-1">
                                    <a :href="msg.ticket.show_url" class="font-bold text-johor-blue hover:underline">View Case &rarr;</a>
                                    <a :href="msg.ticket.track_url" class="font-bold text-emerald-700 hover:underline">Public Track</a>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </template>

            <div x-show="loading" class="flex justify-start" style="display: none;">
                <div class="bg-white border border-slate-200 rounded-2xl px-3.5 py-2 text-slate-400 text-[11px]">
                    <i class="fa-solid fa-circle-notch fa-spin mr-1"></i> Thinking...
                </div>
            </div>
        </div>

        <!-- Composer -->
        <form @submit.prevent="sendMessage()" class="p-3 bg-white border-t border-slate-200 flex items-center space-x-2">
            <input type="text" x-model="input" placeholder="{{ $chatLabels['placeholder'] }}" required
                class="flex-1 text-xs rounded-xl border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-johor-blue focus:border-johor-blue">
            <button type="submit" :disabled="loading || !input.trim()"
                class="bg-johor-blue hover:bg-johor-dark disabled:opacity-50 text-white px-3.5 py-2 rounded-xl text-xs font-bold transition">
                <i class="fa-solid fa-paper-plane"></i>
            </button>
        </form>
    </div>
</div>

<script>
    function jjjChatbot() {
        return {
            open: false,
            loading: false,
            submitting: false,
            input: '',
            messages: [
                { role: 'bot', text: @json($chatLabels['welcome']), isWelcome: true }
            ],
            scrollBottom() {
                this.$nextTick(() => {
                    const el = document.getElementById('jjjChatMessages');
                    if (el) el.scrollTop = el.scrollHeight;
                });
            },
            sendQuick(text) {
                this.input = text;
                this.sendMessage();
            },
            async sendMessage() {
                const text = this.input.trim();
                if (!text || this.loading) return;

                this.messages.push({ role: 'user', text });
                this.input = '';
                this.loading = true;
                this.scrollBottom();

                try {
                    const res = await fetch("{{ route('chatbot.message') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        },
                        body: JSON.stringify({ message: text })
                    });
                    const data = await res.json();
                    if (res.ok && data.status === 'ok') {
                        const draft = data.draft ? { ...data.draft, files: [], gpsPinned: false } : null;
                        const suggestions = Array.isArray(data.suggestions) ? data.suggestions : [];
                        this.messages.push({ role: 'bot', text: data.reply, draft, suggestions });
                    } else {
                        this.messages.push({ role: 'bot', text: 'Sorry, the AI assistant is temporarily busy. Please try again.' });
                    }
                } catch (e) {
                    this.messages.push({ role: 'bot', text: 'Network error while reaching AI assistant.' });
                } finally {
                    this.loading = false;
                    this.scrollBottom();
                }
            },
            captureGps(draft) {
                if (!navigator.geolocation) {
                    alert('Geolocation is not supported in this browser.');
                    return;
                }
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        draft.latitude = parseFloat(pos.coords.latitude.toFixed(7));
                        draft.longitude = parseFloat(pos.coords.longitude.toFixed(7));
                        draft.gpsPinned = true;
                    },
                    (err) => alert('Unable to get GPS: ' + err.message)
                );
            },
            async submitDraft(draft, msgIdx) {
                if (!draft.files || draft.files.length === 0) {
                    alert('Please attach at least 1 photo first.');
                    return;
                }
                this.submitting = true;
                try {
                    const fd = new FormData();
                    fd.append('description', draft.description);
                    fd.append('location', draft.location || '');
                    if (draft.category_id) fd.append('category_id', draft.category_id);
                    if (draft.attraction_id) fd.append('attraction_id', draft.attraction_id);
                    fd.append('latitude', draft.latitude);
                    fd.append('longitude', draft.longitude);
                    draft.files.forEach((f) => fd.append('images[]', f));

                    const res = await fetch("{{ route('chatbot.report') }}", {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        },
                        body: fd
                    });
                    const payload = await res.json();
                    if (!res.ok || payload.status !== 'ok') {
                        throw new Error(payload.message || 'Submission failed.');
                    }

                    this.messages[msgIdx].draft = null;
                    const dupNote = payload.duplicate_master
                        ? `\nLinked with nearby open case ${payload.duplicate_master.complaint_no} (${payload.duplicate_master.distance_meters}m away).`
                        : '';
                    this.messages.push({
                        role: 'bot',
                        text: `✅ Ticket ${payload.complaint_no} created and routed to ${payload.authority_name}!${dupNote}`,
                        ticket: payload
                    });
                } catch (e) {
                    alert(e.message);
                } finally {
                    this.submitting = false;
                    this.scrollBottom();
                }
            }
        };
    }
</script>
