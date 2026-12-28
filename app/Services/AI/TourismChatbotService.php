<?php

namespace App\Services\AI;

use App\Models\TouristAttraction;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TourismChatbotService
{
    /**
     * Multilingual landmark aliases & curated Johor Tourism 2026 visitor hours/info.
     *
     * @var array<string, array{aliases: list<string>, hours_en: string, hours_zh: string, hours_ms: string, lat: float, lng: float}>
     */
    private const LANDMARK_GUIDE = [
        'Tan Hiok Nee' => [
            'aliases' => ['tan hiok nee', '陈旭年', '文化街', '老街', 'heritage street'],
            'hours_en' => 'Open 24 hours daily as a pedestrian heritage street; cafes & heritage shops generally operate 09:00 AM – 10:00 PM (weekend night bazaar Fri–Sun evenings).',
            'hours_zh' => '街道全天 24 小时开放参观；沿街百年老店、文化馆及咖啡馆一般营业时间为 09:00 – 22:00（周五至周日傍晚常有文化市集，建议傍晚前后前往最热闹）。',
            'hours_ms' => 'Jalan warisan ini dibuka 24 jam setiap hari; kafe & kedai warisan kebiasaannya beroperasi 09:00 pagi – 10:00 malam (bazar hujung minggu Jumaat–Ahad).',
            'lat' => 1.4571,
            'lng' => 103.7634,
        ],
        'Sultan Ibrahim' => [
            'aliases' => ['sultan ibrahim', 'bukit timbalan', '苏丹依布拉欣', '皇家山'],
            'hours_en' => 'Exterior heritage grounds can be viewed daily 07:00 AM – 07:00 PM; interior administration access follows Johor state working hours (Sun–Thu, 08:00 AM – 05:00 PM).',
            'hours_zh' => '古迹外观全天可打卡参观（建议 07:00 – 19:00 光线最佳）；内部办公楼区域按柔佛州政府办公时间对外限制预约开放。',
            'hours_ms' => 'Kawasan luaran bangunan warisan boleh dikunjungi setiap hari 07:00 pagi – 07:00 malam.',
            'lat' => 1.4589,
            'lng' => 103.7618,
        ],
        'Istana Besar' => [
            'aliases' => ['istana besar', 'royal abu bakar', '大皇宫', '柔佛皇宫'],
            'hours_en' => 'Palace gardens are viewable daily; Royal Abu Bakar Museum gallery hours are typically 09:00 AM – 05:00 PM (closed on public/royal gazetted days).',
            'hours_zh' => '皇宫外观花园每日开放游览，皇家博物馆展区常规开放时间为 09:00 – 17:00（特定王室活动或公假除外）。',
            'hours_ms' => 'Perkarangan istana dibuka setiap hari; galeri muzium lazimnya dibuka 09:00 pagi – 05:00 petang.',
            'lat' => 1.4547,
            'lng' => 103.7561,
        ],
        'Tanjung Piai' => [
            'aliases' => ['tanjung piai', '丹绒比艾', '亚洲大陆最南端', 'pontian'],
            'hours_en' => 'Tanjung Piai National Park is open Tuesday–Sunday 08:00 AM – 05:00 PM (closed on Mondays except school holidays).',
            'hours_zh' => '丹绒比艾国家公园（亚洲大陆最南端）常规开放时间为周二至周日 08:00 – 17:00（周一休园，公共假期/学校假期除外）。',
            'hours_ms' => 'Taman Negara Tanjung Piai dibuka Selasa–Ahad dari 08:00 pagi – 05:00 petang.',
            'lat' => 1.2643,
            'lng' => 103.5103,
        ],
        'Tanjung Emas' => [
            'aliases' => ['tanjung emas', 'muar', 'maharani', '麻坡', '黄金丹绒'],
            'hours_en' => 'Open 24 hours daily as a public waterfront promenade; sunset river cruise and food stalls peak 05:00 PM – 11:00 PM.',
            'hours_zh' => '麻坡黄金丹绒滨河公园全天 24 小时免费开放，游船与夜市摊位主要集中在 17:00 – 23:00。',
            'hours_ms' => 'Taman awam Tanjung Emas dibuka 24 jam setiap hari; aktiviti riadah dan gerai petang memuncak 05:00 petang – 11:00 malam.',
            'lat' => 2.0442,
            'lng' => 102.5689,
        ],
        'Desaru' => [
            'aliases' => ['desaru', 'kota tinggi', '迪沙鲁', '哥打丁宜'],
            'hours_en' => 'Public beach access is open 07:00 AM – 07:00 PM daily; adjacent waterpark & resort facilities operate 10:00 AM – 06:00 PM.',
            'hours_zh' => '迪沙鲁海滩公共岸线每日 07:00 – 19:00 建议游览，水上乐园等配套景区开放时间为 10:00 – 18:00。',
            'hours_ms' => 'Pantai awam Desaru dibuka setiap hari 07:00 pagi – 07:00 malam.',
            'lat' => 1.5476,
            'lng' => 104.2591,
        ],
    ];

    public function __construct(
        private readonly ComplaintTriageService $triageService,
        private readonly MultilingualTranslationService $translationService
    ) {}

    /**
     * Handle a visitor chat message: answer Johor attraction/heritage queries or launch conversational complaint reporting.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function reply(string $message, ?string $fallbackLocale = null, array $context = []): array
    {
        $cleanMessage = trim($message);
        $detectedLang = $this->translationService->detectLanguage($cleanMessage);
        if ($detectedLang === 'en' && in_array($fallbackLocale, ['zh', 'ms', 'ja', 'ko'], true) && mb_strlen($cleanMessage) < 12) {
            $detectedLang = $fallbackLocale;
        }

        $attractions = TouristAttraction::with('district')->orderBy('attraction_name')->get();
        $matchedAttraction = $this->matchAttraction($cleanMessage, $attractions);
        $guideEntry = $this->matchGuideEntry($cleanMessage, $matchedAttraction);

        if ($this->hasReportIntent($cleanMessage)) {
            $triage = $this->triageService->analyze([
                'description' => $cleanMessage,
                'location' => $matchedAttraction?->location ?? ($context['location'] ?? 'Johor Tourist Area'),
                'attraction_id' => $matchedAttraction?->id,
                'latitude' => $context['latitude'] ?? ($guideEntry['lat'] ?? 1.4927),
                'longitude' => $context['longitude'] ?? ($guideEntry['lng'] ?? 103.7414),
            ]);

            return [
                'intent' => 'report_intake',
                'language' => $detectedLang,
                'reply' => $this->buildReportGuidanceReply($detectedLang, $triage, $matchedAttraction),
                'attraction' => $matchedAttraction ? [
                    'id' => $matchedAttraction->id,
                    'name' => $matchedAttraction->attraction_name,
                    'location' => $matchedAttraction->location,
                    'district' => $matchedAttraction->district?->district_name,
                ] : null,
                'draft' => [
                    'description' => $cleanMessage,
                    'category_id' => $triage['category_id'],
                    'category_name' => $triage['category_name'],
                    'authority_name' => $triage['authority_name'],
                    'priority' => $triage['priority'],
                    'attraction_id' => $matchedAttraction?->id,
                    'location' => $matchedAttraction?->location ?? '',
                    'latitude' => $context['latitude'] ?? ($guideEntry['lat'] ?? 1.4927),
                    'longitude' => $context['longitude'] ?? ($guideEntry['lng'] ?? 103.7414),
                ],
                'suggestions' => [],
            ];
        }

        if ($matchedAttraction || $guideEntry || $this->hasTourismQueryIntent($cleanMessage)) {
            $llmReply = $this->callChatbotLlm($cleanMessage, $detectedLang, $attractions);
            $replyText = $llmReply ?? $this->buildAttractionRuleReply($detectedLang, $matchedAttraction, $guideEntry, $attractions);

            return [
                'intent' => 'attraction_info',
                'language' => $detectedLang,
                'reply' => $replyText,
                'attraction' => $matchedAttraction ? [
                    'id' => $matchedAttraction->id,
                    'name' => $matchedAttraction->attraction_name,
                    'location' => $matchedAttraction->location,
                    'district' => $matchedAttraction->district?->district_name,
                ] : null,
                'draft' => null,
                'suggestions' => $this->buildSuggestions($detectedLang, $matchedAttraction),
            ];
        }

        $llmFallback = $this->callChatbotLlm($cleanMessage, $detectedLang, $attractions);

        return [
            'intent' => 'general_help',
            'language' => $detectedLang,
            'reply' => $llmFallback ?? $this->buildWelcomeHelpReply($detectedLang),
            'attraction' => null,
            'draft' => null,
            'suggestions' => $this->buildSuggestions($detectedLang, null),
        ];
    }

    private function hasReportIntent(string $text): bool
    {
        $lower = Str::lower($text);
        $signals = [
            'broken', 'damage', 'vandal', 'graffiti', 'spray', 'dirty', 'trash', 'rubbish', 'litter',
            'smell', 'toilet', 'restroom', 'streetlight', 'lamp', 'dark', 'scam', 'overcharg',
            'collapse', 'danger', 'hazard', 'report', 'complain', 'crack', 'flood',
            '坏了', '损坏', '破损', '路灯', '涂鸦', '破坏', '刻字', '垃圾', '脏', '臭', '厕所',
            '举报', '投诉', '报修', '维修', '坍塌', '危险', '宰客', '乱收费',
            'rosak', 'patah', 'pecah', 'lampu', 'conteng', 'sampah', 'kotor', 'tandas', 'aduan', 'lapor', 'bahaya',
            '壊れ', '落書き', 'ゴミ', '汚い', '街灯', '고장', '낙서', '쓰레기', '파손', '가로등',
        ];

        foreach ($signals as $signal) {
            if (Str::contains($lower, $signal)) {
                return true;
            }
        }

        return false;
    }

    private function hasTourismQueryIntent(string $text): bool
    {
        $lower = Str::lower($text);
        $signals = [
            'open', 'close', 'hour', 'time', 'history', 'heritage', 'visit', 'where', 'recommend',
            '几点', '关门', '开放', '历史', '怎么去', '在哪里', '推荐', '景点', '介绍',
            'buka', 'tutup', 'pukul', 'jam', 'sejarah', 'lawat', 'tarikan', 'cadangan',
            '何時', '歴史', '営業時間', '몇시', '역사', '관광지',
        ];

        foreach ($signals as $signal) {
            if (Str::contains($lower, $signal)) {
                return true;
            }
        }

        return false;
    }

    private function matchAttraction(string $text, Collection $attractions): ?TouristAttraction
    {
        $lower = Str::lower($text);

        foreach ($attractions as $attraction) {
            if (Str::contains($lower, Str::lower($attraction->attraction_name))) {
                return $attraction;
            }

            foreach (self::LANDMARK_GUIDE as $canonical => $meta) {
                if (! Str::contains($attraction->attraction_name, $canonical, true)) {
                    continue;
                }
                foreach ($meta['aliases'] as $alias) {
                    if (Str::contains($lower, Str::lower($alias))) {
                        return $attraction;
                    }
                }
            }
        }

        return null;
    }

    /**
     * @return array{aliases: list<string>, hours_en: string, hours_zh: string, hours_ms: string, lat: float, lng: float}|null
     */
    private function matchGuideEntry(string $text, ?TouristAttraction $attraction): ?array
    {
        $lower = Str::lower($text . ' ' . ($attraction?->attraction_name ?? ''));
        foreach (self::LANDMARK_GUIDE as $canonical => $meta) {
            if (Str::contains($lower, Str::lower($canonical))) {
                return $meta;
            }
            foreach ($meta['aliases'] as $alias) {
                if (Str::contains($lower, Str::lower($alias))) {
                    return $meta;
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $triage
     */
    private function buildReportGuidanceReply(string $lang, array $triage, ?TouristAttraction $attraction): string
    {
        $siteNote = $attraction ? " ({$attraction->attraction_name})" : '';

        return match ($lang) {
            'zh' => "收到！我已识别出这是一条「{$triage['category_name']}」{$siteNote} 报修/投诉（{$triage['priority']} 优先级），系统将自动派单至【{$triage['authority_name']}】。请在下方卡片点击获取您的当前 GPS 定位并上传至少 1 张现场照片，即可直接生成正式投诉工单！",
            'ms' => "Baik! Saya telah mengesan aduan kategori '{$triage['category_name']}'{$siteNote} (Keutamaan {$triage['priority']}) yang akan dihantar ke {$triage['authority_name']}. Sila sahkan lokasi GPS anda dan muat naik sekurang-kurangnya 1 foto bukti pada kad di bawah untuk menjana tiket aduan terus!",
            'ja' => "承知いたしました！「{$triage['category_name']}」{$siteNote} の不具合・通報（優先度: {$triage['priority']}）として認識しました。管轄の「{$triage['authority_name']}」へ自動連携されます。下のフォームからGPS位置情報と現場写真（1枚以上）を添付して、そのまま通報チケットを作成できます！",
            'ko' => "확인했습니다! '{$triage['category_name']}'{$siteNote} 관련 신고(우선순위: {$triage['priority']})로 자동 분류되었으며 [{$triage['authority_name']}]로 배정됩니다. 아래 카드에서 GPS 위치를 확인하고 현장 사진 1장 이상을 첨부하면 즉시 정식 민원이 접수됩니다!",
            default => "Got it! I detected a '{$triage['category_name']}' issue{$siteNote} ({$triage['priority']} Priority), which will be smart-routed to {$triage['authority_name']}. Confirm your GPS pin and attach at least 1 photo in the quick-report card below to create an official ticket right here!",
        };
    }

    /**
     * @param  array{aliases: list<string>, hours_en: string, hours_zh: string, hours_ms: string, lat: float, lng: float}|null  $guideEntry
     */
    private function buildAttractionRuleReply(
        string $lang,
        ?TouristAttraction $attraction,
        ?array $guideEntry,
        Collection $attractions
    ): string {
        if ($attraction) {
            $district = $attraction->district?->district_name ?? 'Johor';
            $desc = Str::limit((string) ($attraction->description ?: $attraction->location), 220);

            if ($lang === 'zh') {
                $hours = $guideEntry['hours_zh'] ?? '景点具体开放时间以现场公告及地方市议会公示为准，白天建议 09:00 – 18:00 参观。';
                return "📍 **{$attraction->attraction_name}**（{$district} 县 | {$attraction->location}）\n\n📖 **历史与简介**：{$desc}\n🕒 **开放与游览建议**：{$hours}\n\n如在现场发现设施破损或涂鸦破坏，直接回复我（例如“这里路灯坏了”）即可拍照一键报修！";
            }

            if ($lang === 'ms') {
                $hours = $guideEntry['hours_ms'] ?? 'Waktu lawatan lazimnya 09:00 pagi – 06:00 petang setiap hari.';
                return "📍 **{$attraction->attraction_name}** (Daerah {$district} | {$attraction->location})\n\n📖 **Maklumat Warisan**: {$desc}\n🕒 **Waktu Operasi**: {$hours}\n\nJika anda ternampak kerosakan atau vandalisme di sini, beritahu saya terus untuk membuat aduan pantas!";
            }

            $hours = $guideEntry['hours_en'] ?? 'Standard visitor hours are generally 09:00 AM – 06:00 PM daily.';
            return "📍 **{$attraction->attraction_name}** ({$district} District | {$attraction->location})\n\n📖 **Heritage Overview**: {$desc}\n🕒 **Visiting Hours**: {$hours}\n\nSpot vandalism or broken facilities here? Tell me what you see and I can turn your photo + GPS pin into a report right away!";
        }

        $topNames = $attractions->take(4)->pluck('attraction_name')->implode(', ');

        return match ($lang) {
            'zh' => "柔佛拥有丰富的历史与生态景点，目前重点受保护景区包括：{$topNames} 等。\n你可以具体问我某个景点，例如：“陈旭年文化街几点关门？” 或 “苏丹依布拉欣大楼有什么历史？”。",
            'ms' => "Johor mempunyai banyak tarikan bersejarah dan eko-pelancongan termasuk: {$topNames}. Tanya saya tentang lokasi tertentu seperti 'Bila Jalan Tan Hiok Nee ditutup?'!",
            default => "Johor features iconic heritage & eco attractions including: {$topNames}. Ask me about any specific landmark (for example: 'When does Tan Hiok Nee Heritage Street close?'), or describe a defect to submit a quick report!",
        };
    }

    private function buildWelcomeHelpReply(string $lang): string
    {
        return match ($lang) {
            'zh' => "你好！我是 **2026 柔佛旅游年 AI 小助理** 🤖。\n你可以直接点选下方快捷按钮，或输入文字体验：\n1️⃣ **景点问答**：询问柔佛古迹历史或开放时间\n2️⃣ **对话报修**：描述路灯损坏、涂鸦或垃圾，我自动识别分类并打开 GPS + 拍照工单卡\n3️⃣ **多语言自动回复**：支持中文、English、Bahasa Melayu、日本語、한국어",
            'ms' => "Hai! Saya **Pembantu Digital Pelancongan Johor 2026** 🤖.\nKetik butang pantas di bawah atau taip terus:\n1️⃣ **Info Tarikan**: Tanya sejarah & waktu buka tarikan Johor\n2️⃣ **Aduan Pantas**: Nyatakan lampu rosak, vandalisme atau sampah untuk buka kad GPS + foto\n3️⃣ **Pelbagai Bahasa**: Menyokong BM, English, 中文, 日本語 & 한국어",
            'ja' => "こんにちは！**ジョホール観光2026 AIアシスタント** 🤖 です。\n下のボタンをタップするか直接入力してください：\n1️⃣ **観光案内**：歴史スポットや営業時間のご案内\n2️⃣ **チャット通報**：街灯破損・落書きなどをGPS＋写真付きで即時受付\n3️⃣ **多言語対応**：日本語・English・BM・中文・한국어 に対応",
            'ko' => "안녕하세요! **조호르 관광 2026 AI 어시스턴트** 🤖 입니다.\n아래 빠른 버튼을 누르거나 직접 입력해 보세요:\n1️⃣ **명소 안내**: 조호르 유적지 역사 및 운영 시간 질문\n2️⃣ **대화형 신고**: 가로등 파손·낙서·쓰레기 문제 GPS+사진 즉시 접수\n3️⃣ **다국어 지원**: 한국어 · English · BM · 中文 · 日本語 지원",
            default => "Hello! I'm the **Johor Tourism 2026 AI Assistant** 🤖.\nTap a quick action below or type directly:\n1️⃣ **Attraction Info**: Ask about Johor heritage sites & opening hours\n2️⃣ **Chat-to-Report**: Describe broken lights, graffiti, or litter to launch a GPS + photo ticket card\n3️⃣ **5 Languages**: Auto-replies in English, BM, 中文, 日本語 & 한국어",
        };
    }

    /**
     * Quick-action buttons returned with help/tourism replies so users always see next steps.
     *
     * @return list<array{label: string, prompt: string}>
     */
    private function buildSuggestions(string $lang, ?TouristAttraction $attraction): array
    {
        $siteName = $attraction?->attraction_name;

        if ($lang === 'zh') {
            $reportPrompt = $siteName ? "{$siteName}有设施损坏需要维修" : '我在这边看到有路灯坏了';
            $graffitiPrompt = $siteName ? "{$siteName}发现古迹墙面涂鸦" : '古迹墙面上有破坏涂鸦';

            return [
                ['label' => '🏮 问景点开放时间', 'prompt' => '陈旭年文化街几点关门？'],
                ['label' => '💡 报修设施损坏', 'prompt' => $reportPrompt],
                ['label' => '🎨 举报古迹涂鸦', 'prompt' => $graffitiPrompt],
            ];
        }

        if ($lang === 'ms') {
            $reportPrompt = $siteName ? "Lampu jalan atau kemudahan di {$siteName} rosak" : 'Saya nampak lampu jalan rosak di sini';
            $graffitiPrompt = $siteName ? "Terdapat contengan vandalisme di {$siteName}" : 'Ada vandalisme contengan di dinding warisan';

            return [
                ['label' => '🏮 Tanya Waktu Buka', 'prompt' => 'Bila Jalan Tan Hiok Nee tutup?'],
                ['label' => '💡 Lapor Kerosakan', 'prompt' => $reportPrompt],
                ['label' => '🎨 Lapor Vandalisme', 'prompt' => $graffitiPrompt],
            ];
        }

        $reportPrompt = $siteName ? "Broken facility or lamp at {$siteName}" : 'I see a broken streetlight here';
        $graffitiPrompt = $siteName ? "Graffiti vandalism spotted at {$siteName}" : 'Graffiti vandalism on heritage wall';

        return [
            ['label' => '🏮 Ask Opening Hours', 'prompt' => 'When does Tan Hiok Nee close?'],
            ['label' => '💡 Report Broken Facility', 'prompt' => $reportPrompt],
            ['label' => '🎨 Report Graffiti', 'prompt' => $graffitiPrompt],
        ];
    }

    private function callChatbotLlm(string $message, string $lang, Collection $attractions): ?string
    {
        $provider = config('services.ai.provider', 'auto');
        $catalog = $attractions->take(15)->map(fn ($a) => "{$a->attraction_name} ({$a->district?->district_name}): {$a->location} - " . Str::limit((string) $a->description, 120))->implode("\n");
        $prompt = "You are the friendly Johor Tourism Year 2026 AI Assistant ('Jom Jaga Johor'). Answer in language code '{$lang}'. Use accurate heritage info from these Johor attractions when relevant:\n{$catalog}\n\nKeep the reply concise (under 110 words) and remind visitors they can also describe vandalism/repairs here to submit a ticket.\n\nVisitor message: {$message}";

        $geminiKey = config('services.ai.gemini_api_key');
        if (! empty($geminiKey) && in_array($provider, ['auto', 'gemini'], true)) {
            try {
                $model = config('services.ai.gemini_model', 'gemini-2.5-flash');
                $res = Http::timeout(8)->post(
                    "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$geminiKey}",
                    ['contents' => [['parts' => [['text' => $prompt]]]]]
                );
                if ($res->successful() && $text = $res->json('candidates.0.content.parts.0.text')) {
                    return trim((string) $text);
                }
            } catch (\Throwable $e) {
                Log::warning('Chatbot Gemini fallback: ' . $e->getMessage());
            }
        }

        $openAiKey = config('services.ai.openai_api_key');
        if (! empty($openAiKey) && in_array($provider, ['auto', 'openai'], true)) {
            try {
                $model = config('services.ai.openai_model', 'gpt-4o-mini');
                $res = Http::timeout(8)->withToken($openAiKey)->post('https://api.openai.com/v1/chat/completions', [
                    'model' => $model,
                    'messages' => [
                        ['role' => 'system', 'content' => 'You are the helpful Johor Tourism Year 2026 AI Concierge.'],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                ]);
                if ($res->successful() && $text = $res->json('choices.0.message.content')) {
                    return trim((string) $text);
                }
            } catch (\Throwable $e) {
                Log::warning('Chatbot OpenAI fallback: ' . $e->getMessage());
            }
        }

        return null;
    }
}
