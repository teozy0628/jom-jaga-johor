<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MultilingualTranslationService
{
    private const LANGUAGE_LABELS = [
        'zh' => ['en' => 'Chinese', 'ms' => 'Bahasa Cina', 'native' => '中文'],
        'ja' => ['en' => 'Japanese', 'ms' => 'Bahasa Jepun', 'native' => '日本語'],
        'ko' => ['en' => 'Korean', 'ms' => 'Bahasa Korea', 'native' => '한국어'],
        'ms' => ['en' => 'Bahasa Melayu', 'ms' => 'Bahasa Melayu', 'native' => 'Bahasa Melayu'],
        'en' => ['en' => 'English', 'ms' => 'Bahasa Inggeris', 'native' => 'English'],
    ];

    /**
     * Domain glossary mapping multilingual complaint phrases to Standard Bahasa Melayu.
     *
     * @var array<string, string>
     */
    private const TO_MALAY_GLOSSARY = [
        // Chinese
        '涂鸦' => 'contengan grafiti',
        '喷漆' => 'cat sembur',
        '刻字' => 'ukiran haram pada dinding',
        '破坏' => 'merosakkan harta benda',
        '古迹' => 'tapak warisan bersejarah',
        '文物' => 'monumen bersejarah',
        '路灯坏了' => 'lampu jalan rosak dan tidak menyala',
        '路灯' => 'lampu jalan',
        '坏了' => 'rosak / tidak berfungsi',
        '破损' => 'pecah dan rosak',
        '断裂' => 'patah',
        '坍塌' => 'runtuh / berisiko runtuh',
        '栏杆' => 'susur keselamatan',
        '栈道' => 'laluan papan pejalan kaki',
        '厕所' => 'tandas awam',
        '垃圾桶' => 'tong sampah',
        '垃圾' => 'longgokan sampah sarap',
        '脏臭' => 'kotor dan berbau busuk',
        '污水' => 'pencemaran air kumbahan',
        '危险' => 'berbahaya kepada pengunjung',
        '宰客' => 'caj melampau terhadap pelancong',
        '乱收费' => 'caj bayaran tidak sah',
        '井盖' => 'penutup longkang / lurang terbuka',
        // Japanese
        '落書き' => 'contengan grafiti',
        '街灯が壊れ' => 'lampu jalan rosak',
        '街灯' => 'lampu jalan',
        '壊れ' => 'rosak / pecah',
        'ゴミ' => 'sampah sarap',
        'トイレ' => 'tandas awam',
        '汚い' => 'kotor',
        '危険' => 'berbahaya',
        'ぼったくり' => 'caj melampau terhadap pelancong',
        '文化財' => 'tapak warisan bersejarah',
        // Korean
        '낙서' => 'contengan grafiti',
        '가로등' => 'lampu jalan',
        '고장' => 'rosak / tidak berfungsi',
        '쓰레기' => 'sampah sarap',
        '화장실' => 'tandas awam',
        '파손' => 'kerosakan struktur',
        '위험' => 'berbahaya',
        '바가지' => 'caj melampau terhadap pelancong',
        '문화재' => 'tapak warisan bersejarah',
        // English
        'spray paint' => 'cat sembur',
        'graffiti' => 'contengan grafiti',
        'vandalism' => 'perbuatan vandalisme',
        'heritage plaque' => 'plak warisan bersejarah',
        'monument' => 'monumen bersejarah',
        'broken streetlight' => 'lampu jalan rosak',
        'streetlight' => 'lampu jalan',
        'boardwalk' => 'laluan papan pelancong',
        'collapse' => 'berisiko runtuh',
        'overflowing' => 'melimpah',
        'garbage' => 'sampah sarap',
        'rubbish' => 'sampah sarap',
        'littering' => 'pembuangan sampah merata-rata',
        'restroom' => 'tandas awam',
        'toilet' => 'tandas awam',
        'sewage' => 'air kumbahan tercemar',
        'overcharging' => 'caj bayaran melampau',
        'scam' => 'penipuan pelancong',
    ];

    /**
     * Domain glossary mapping official Bahasa Melayu / English officer phrases to tourist languages.
     *
     * @var array<string, array<string, string>>
     */
    private const OFFICIAL_REPLY_PHRASES = [
        'dibersihkan' => [
            'zh' => '已清理干净',
            'ja' => '清掃を完了しました',
            'ko' => '청소가 완료되었습니다',
            'en' => 'has been thoroughly cleaned',
        ],
        'dibaiki' => [
            'zh' => '已完成修复',
            'ja' => '修理を完了しました',
            'ko' => '수리가 완료되었습니다',
            'en' => 'has been repaired',
        ],
        'dicat semula' => [
            'zh' => '已重新粉刷修复',
            'ja' => '再塗装が完了しました',
            'ko' => '재도색 작업이 완료되었습니다',
            'en' => 'has been repainted and restored',
        ],
        'dipulihkan' => [
            'zh' => '已恢复原貌',
            'ja' => '原状回復が完了しました',
            'ko' => '원상 복구가 완료되었습니다',
            'en' => 'has been restored',
        ],
        'pasukan' => [
            'zh' => '市议会执法与维护团队已出勤',
            'ja' => '自治体メンテナンスチームが対応しました',
            'ko' => '지방의회 정비팀이 현장에 출동했습니다',
            'en' => 'municipal enforcement team has acted',
        ],
        'siasatan' => [
            'zh' => '正在开展现场核查与技术评估',
            'ja' => '現地調査および技術確認を実施しています',
            'ko' => '현장 조사 및 기술 점검을 진행 중입니다',
            'en' => 'on-site inspection is underway',
        ],
        'selesai' => [
            'zh' => '该案件已处理完结',
            'ja' => '本件の対応は完了しました',
            'ko' => '해당 민원이 최종 처리 완료되었습니다',
            'en' => 'case resolution is complete',
        ],
        'cleaned' => [
            'zh' => '已清理干净',
            'ja' => '清掃を完了しました',
            'ko' => '청소가 완료되었습니다',
            'en' => 'cleaned and restored',
        ],
        'repaired' => [
            'zh' => '已修复完成',
            'ja' => '修理を完了しました',
            'ko' => '수리가 완료되었습니다',
            'en' => 'repaired and verified',
        ],
        'dispatched' => [
            'zh' => '维护团队已派往现场',
            'ja' => '担当チームを現地に派遣しました',
            'ko' => '담당 팀이 현장에 파견되었습니다',
            'en' => 'team dispatched on-site',
        ],
    ];

    /**
     * Detect primary language of input text ('zh', 'ja', 'ko', 'ms', or 'en').
     */
    public function detectLanguage(string $text): string
    {
        $trimmed = trim($text);
        if ($trimmed === '') {
            return 'en';
        }

        // Check Kana first because Japanese sentences also include Han/Kanji characters.
        // Use explicit codepoint ranges rather than \p{Hiragana} so shared punctuation like "。" stays neutral.
        if (preg_match('/[\x{3041}-\x{3096}\x{30A1}-\x{30FA}]/u', $trimmed)) {
            return 'ja';
        }

        if (preg_match('/[\x{AC00}-\x{D7AF}\x{1100}-\x{11FF}\x{3130}-\x{318F}]/u', $trimmed)) {
            return 'ko';
        }

        if (preg_match('/[\x{4E00}-\x{9FFF}\x{3400}-\x{4DBF}]/u', $trimmed)) {
            return 'zh';
        }

        $lower = ' ' . Str::lower($trimmed) . ' ';
        $malayMarkers = [
            ' yang ', ' dan ', ' tidak ', ' telah ', ' sudah ', ' rosak', ' sampah',
            ' conteng', ' tandas', ' lampu ', ' patah', ' kotor', ' pelancong',
            ' warisan', ' ulat tiket', ' caj melampau', ' sila ', ' terima kasih',
            ' pihak ', ' majlis ', ' dibersihkan', ' dibaiki', ' siasatan',
            ' bila ', ' buka', ' tutup', ' pukul ', ' berapa', ' sejarah',
            ' di mana', ' cadangan', ' tolong', ' apa khabar', ' hai ',
            ' nampak ', ' sini', ' dekat ',
        ];

        $malayHits = 0;
        foreach ($malayMarkers as $marker) {
            if (Str::contains($lower, $marker)) {
                $malayHits++;
            }
        }

        return $malayHits >= 1 ? 'ms' : 'en';
    }

    /**
     * Translate international tourist complaint text into Standard Bahasa Melayu for Johor councils.
     *
     * @return array{source_language: string, translated_text: string, provider: string}
     */
    public function translateToMalay(string $text, ?string $sourceLang = null): array
    {
        $detected = $sourceLang ?? $this->detectLanguage($text);

        if ($detected === 'ms') {
            return [
                'source_language' => 'ms',
                'translated_text' => $text,
                'provider' => 'native_ms',
            ];
        }

        $llmTranslation = $this->callLlmTranslation(
            $text,
            self::LANGUAGE_LABELS[$detected]['en'] ?? 'International Language',
            'Standard Bahasa Melayu (formal municipal enforcement register in Johor, Malaysia)'
        );

        if ($llmTranslation !== null) {
            return [
                'source_language' => $detected,
                'translated_text' => $llmTranslation['text'],
                'provider' => $llmTranslation['provider'],
            ];
        }

        // Deterministic rule-based translation fallback
        $lower = Str::lower($text);
        $matchedConcepts = [];
        foreach (self::TO_MALAY_GLOSSARY as $term => $bmPhrase) {
            if (Str::contains($lower, Str::lower($term))) {
                $matchedConcepts[] = $bmPhrase;
            }
        }

        $matchedConcepts = array_values(array_unique($matchedConcepts));
        $langLabelMs = self::LANGUAGE_LABELS[$detected]['ms'] ?? 'Antarabangsa';

        if (! empty($matchedConcepts)) {
            $summary = implode(', ', array_slice($matchedConcepts, 0, 5));
            $translated = "Laporan pelancong ({$langLabelMs}): Isu melibatkan {$summary}. Sila rujuk butiran asal pengadu dan koordinat GPS untuk tindakan penguatkuasaan PBT.";
        } else {
            $translated = "Laporan pelancong ({$langLabelMs}): Aduan kerosakan/perkhidmatan pelancongan telah direkodkan — \"{$text}\". Mohon semakan pegawai PBT bertugas.";
        }

        return [
            'source_language' => $detected,
            'translated_text' => $translated,
            'provider' => 'smart_dictionary',
        ];
    }

    /**
     * Translate council officer remarks (Bahasa Melayu / English) into the tourist's mother tongue.
     *
     * @return array{target_language: string, translated_text: string, provider: string}
     */
    public function translateFromMalay(string $remarks, string $targetLang): array
    {
        if (! isset(self::LANGUAGE_LABELS[$targetLang])) {
            $targetLang = 'en';
        }

        // No need to translate if officer wrote in same language already
        $remarkLang = $this->detectLanguage($remarks);
        if ($remarkLang === $targetLang) {
            return [
                'target_language' => $targetLang,
                'translated_text' => $remarks,
                'provider' => 'native_match',
            ];
        }

        $targetLabel = self::LANGUAGE_LABELS[$targetLang]['en'];
        $llmTranslation = $this->callLlmTranslation(
            $remarks,
            'Bahasa Melayu / English (Johor municipal officer official reply)',
            $targetLabel
        );

        if ($llmTranslation !== null) {
            return [
                'target_language' => $targetLang,
                'translated_text' => $llmTranslation['text'],
                'provider' => $llmTranslation['provider'],
            ];
        }

        // Deterministic multilingual official reply fallback
        $lower = Str::lower($remarks);
        $translatedParts = [];
        foreach (self::OFFICIAL_REPLY_PHRASES as $keyword => $translations) {
            if (Str::contains($lower, $keyword) && isset($translations[$targetLang])) {
                $translatedParts[] = $translations[$targetLang];
            }
        }
        $translatedParts = array_values(array_unique($translatedParts));

        $translatedText = match ($targetLang) {
            'zh' => ! empty($translatedParts)
                ? '【市议会处理回复译文】' . implode('；', array_slice($translatedParts, 0, 4)) . '。（原文：' . $remarks . '）'
                : '【市议会处理回复译文】官方人员已更新您的投诉处理进展：' . $remarks,
            'ja' => ! empty($translatedParts)
                ? '【自治体対応の自動翻訳】' . implode('。', array_slice($translatedParts, 0, 4)) . '。（原文: ' . $remarks . '）'
                : '【自治体対応の自動翻訳】担当部署より対応状況が更新されました：' . $remarks,
            'ko' => ! empty($translatedParts)
                ? '[지자체 처리 답변 번역] ' . implode('. ', array_slice($translatedParts, 0, 4)) . '. (원문: ' . $remarks . ')'
                : '[지자체 처리 답변 번역] 담당 기관에서 민원 처리 상태를 업데이트했습니다: ' . $remarks,
            'ms' => '[Maklum Balas Rasmi PBT] ' . $remarks,
            default => ! empty($translatedParts)
                ? '[Officer Update Translation] ' . ucfirst(implode('; ', array_slice($translatedParts, 0, 4))) . ". (Original: {$remarks})"
                : "[Officer Update Translation] Municipal update recorded: {$remarks}",
        };

        return [
            'target_language' => $targetLang,
            'translated_text' => $translatedText,
            'provider' => 'smart_dictionary',
        ];
    }

    /**
     * Format status-change notification in the complainant's native language.
     */
    public function formatNativeStatusNotification(
        string $complaintNo,
        string $newStatus,
        string $targetLang,
        ?string $translatedRemarks = null
    ): string {
        $remarksSuffix = $translatedRemarks ? " — {$translatedRemarks}" : '';

        return match ($targetLang) {
            'zh' => "【进度更新】您的投诉工单 {$complaintNo} 状态已更新为「{$newStatus}」{$remarksSuffix}",
            'ja' => "【対応状況のお知らせ】ご報告いただいた案件 {$complaintNo} のステータスが「{$newStatus}」に更新されました{$remarksSuffix}",
            'ko' => "[처리 상태 알림] 접수하신 민원 {$complaintNo}의 상태가 '{$newStatus}'(으)로 변경되었습니다{$remarksSuffix}",
            'ms' => "Status aduan anda {$complaintNo} telah dikemas kini kepada '{$newStatus}'{$remarksSuffix}",
            default => "Your complaint {$complaintNo} status was updated to {$newStatus}{$remarksSuffix}",
        };
    }

    /**
     * Use configured Gemini or OpenAI endpoint for high-accuracy translation when API keys are configured.
     *
     * @return array{text: string, provider: string}|null
     */
    private function callLlmTranslation(string $text, string $fromDesc, string $toDesc): ?array
    {
        $provider = config('services.ai.provider', 'auto');
        $prompt = "Translate the following tourism complaint / municipal enforcement message from {$fromDesc} into {$toDesc}. Keep council acronyms (e.g. MBJB, MBIP) intact. Return ONLY JSON: {\"translated_text\": \"...\"}.\n\nText:\n{$text}";

        $geminiKey = config('services.ai.gemini_api_key');
        if (! empty($geminiKey) && in_array($provider, ['auto', 'gemini'], true)) {
            try {
                $model = config('services.ai.gemini_model', 'gemini-2.5-flash');
                $response = Http::timeout(8)->post(
                    "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$geminiKey}",
                    [
                        'contents' => [['parts' => [['text' => $prompt]]]],
                        'generationConfig' => ['temperature' => 0.1, 'responseMimeType' => 'application/json'],
                    ]
                );
                if ($response->successful()) {
                    $decoded = json_decode((string) $response->json('candidates.0.content.parts.0.text'), true);
                    if (! empty($decoded['translated_text'])) {
                        return ['text' => trim((string) $decoded['translated_text']), 'provider' => 'gemini'];
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('Gemini translation fallback triggered: ' . $e->getMessage());
            }
        }

        $openAiKey = config('services.ai.openai_api_key');
        if (! empty($openAiKey) && in_array($provider, ['auto', 'openai'], true)) {
            try {
                $model = config('services.ai.openai_model', 'gpt-4o-mini');
                $response = Http::timeout(8)
                    ->withToken($openAiKey)
                    ->post('https://api.openai.com/v1/chat/completions', [
                        'model' => $model,
                        'temperature' => 0.1,
                        'response_format' => ['type' => 'json_object'],
                        'messages' => [
                            ['role' => 'system', 'content' => 'You are an official Johor Tourism translator. Output valid JSON only.'],
                            ['role' => 'user', 'content' => $prompt],
                        ],
                    ]);
                if ($response->successful()) {
                    $decoded = json_decode((string) $response->json('choices.0.message.content'), true);
                    if (! empty($decoded['translated_text'])) {
                        return ['text' => trim((string) $decoded['translated_text']), 'provider' => 'openai'];
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('OpenAI translation fallback triggered: ' . $e->getMessage());
            }
        }

        return null;
    }
}
