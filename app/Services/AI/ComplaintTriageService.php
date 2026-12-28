<?php

namespace App\Services\AI;

use App\Models\Authority;
use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\TouristAttraction;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ComplaintTriageService
{
    /**
     * Approximate administrative center coordinates for all 15 Johor local councils
     * used for GPS-based geospatial jurisdiction routing.
     *
     * @var array<string, array{lat: float, lng: float, keywords: list<string>}>
     */
    private const AUTHORITY_SIGNATURES = [
        'MBJB' => [
            'lat' => 1.4655,
            'lng' => 103.7578,
            'keywords' => ['johor bahru', 'jb', 'tan hiok nee', 'bukit timbalan', 'istana besar', 'danga bay', 'larkin', 'tebrau', 'stulang', 'skudai lama', 'bandar jb', 'permas', 'mbjb'],
        ],
        'MBIP' => [
            'lat' => 1.4227,
            'lng' => 103.6334,
            'keywords' => ['iskandar puteri', 'puteri harbour', 'nusajaya', 'medini', 'legoland', 'gelang patah', 'skudai', 'mutiara rini', 'kangkar pulai', 'lima kedai', 'mbip'],
        ],
        'MBPG' => [
            'lat' => 1.4726,
            'lng' => 103.9022,
            'keywords' => ['pasir gudang', 'masai', 'tanjung langsat', 'seri alam', 'kong kong', 'mbpg'],
        ],
        'MPBP' => [
            'lat' => 1.8548,
            'lng' => 102.9325,
            'keywords' => ['batu pahat', 'minyak beku', 'parit raja', 'sri gading', 'penggaram', 'senggarang', 'rengit', 'mpbp'],
        ],
        'MDYP' => [
            'lat' => 2.0136,
            'lng' => 103.0650,
            'keywords' => ['yong peng', 'ayer hitam', 'parit sulong', 'mdyp'],
        ],
        'MPK' => [
            'lat' => 2.0301,
            'lng' => 103.3185,
            'keywords' => ['kluang', 'gunung lambak', 'stesen keretapi kluang', 'kahang', 'paloh', 'mpk'],
        ],
        'MDSR' => [
            'lat' => 1.8256,
            'lng' => 103.3114,
            'keywords' => ['simpang renggam', 'machap', 'layang-layang', 'renggam', 'mdsr'],
        ],
        'MDKT' => [
            'lat' => 1.7381,
            'lng' => 103.8999,
            'keywords' => ['kota tinggi', 'desaru', 'johor lama', 'bandar penawar', 'pengerang', 'teluk sengat', 'sedili', 'waterfall', 'air terjun kota tinggi', 'mdkt'],
        ],
        'MPKu' => [
            'lat' => 1.6631,
            'lng' => 103.5998,
            'keywords' => ['kulai', 'gunung pulai', 'putuo', 'senai', 'saleng', 'kelapa sawit', 'mpku'],
        ],
        'MDM' => [
            'lat' => 2.4312,
            'lng' => 103.8364,
            'keywords' => ['mersing', 'penyabong', 'tioman', 'pulau rawa', 'pulau sibu', 'endau', 'jemaluang', 'mdm'],
        ],
        'MPM' => [
            'lat' => 2.0442,
            'lng' => 102.5689,
            'keywords' => ['muar', 'tanjung emas', 'maharani', 'bentayan', 'pagoh', 'parit jawa', 'bakri', 'mpm'],
        ],
        'MPPn' => [
            'lat' => 1.4866,
            'lng' => 103.3886,
            'keywords' => ['pontian', 'tanjung piai', 'kukup', 'pekan nanas', 'benut', 'serkat', 'mppn'],
        ],
        'MPS' => [
            'lat' => 2.5148,
            'lng' => 102.8158,
            'keywords' => ['segamat', 'dataran segamat', 'buloh kasap', 'batu anam', 'gemas', 'mps'],
        ],
        'MDL' => [
            'lat' => 2.3849,
            'lng' => 103.0211,
            'keywords' => ['labis', 'bekok', 'sungai bantang', 'chaah', 'tenang', 'mdl'],
        ],
        'MDT' => [
            'lat' => 2.2673,
            'lng' => 102.5453,
            'keywords' => ['tangkak', 'gunung ledang', 'sagil', 'bukit gambir', 'sungai mati', 'mdt'],
        ],
    ];

    /**
     * Multilingual weighted keywords mapped to canonical category name substrings.
     *
     * @var array<string, array<string, int>>
     */
    private const CATEGORY_KEYWORDS = [
        'Vandalism' => [
            'vandal' => 5, 'graffiti' => 5, 'spray paint' => 5, 'spray' => 3, 'deface' => 5,
            'scratch' => 4, 'carv' => 4, 'monument' => 3, 'heritage' => 3, 'plaque' => 4,
            'statue' => 3, 'wall' => 2, 'conteng' => 5, 'cat sembur' => 5, 'merosakkan' => 4,
            'rosakkan' => 4, 'warisan' => 3, '涂鸦' => 5, '涂鸭' => 5, '喷漆' => 5, '刻字' => 5,
            '破坏' => 4, '毁坏' => 5, '古迹' => 3, '文物' => 4,
        ],
        'Littering' => [
            'litter' => 5, 'trash' => 5, 'garbage' => 5, 'rubbish' => 5, 'bin' => 4,
            'overflow' => 4, 'plastic' => 3, 'waste' => 4, 'dirty' => 3, 'smell' => 3,
            'stink' => 3, 'sampah' => 5, 'tong sampah' => 5, 'kotor' => 4, 'busuk' => 3,
            'sisa' => 3, '垃圾' => 5, '垃极' => 5, '脏' => 4, '臭' => 3, '垃圾桶' => 5, '乱扔' => 5,
        ],
        'Facility' => [
            'broken' => 4, 'crack' => 4, 'plank' => 4, 'boardwalk' => 5, 'railing' => 5,
            'toilet' => 5, 'restroom' => 5, 'washroom' => 5, 'lamp' => 4, 'streetlight' => 5,
            'signage' => 4, 'signboard' => 4, 'bench' => 4, 'bridge' => 4, 'walkway' => 4,
            'leak' => 3, 'rosak' => 5, 'patah' => 5, 'pecah' => 4, 'lampu' => 4,
            'tandas' => 5, 'jambatan' => 4, 'papan' => 4, 'papan tanda' => 4,
            '破损' => 5, '断裂' => 5, '坏' => 3, '路灯' => 5, '厕所' => 5, '栏杆' => 5, '栈道' => 5, '设施' => 4,
        ],
        'Pollution' => [
            'pollution' => 5, 'pollut' => 5, 'sewage' => 5, 'chemical' => 5, 'toxic' => 5,
            'oil spill' => 5, 'river' => 3, 'stream' => 3, 'smoke' => 4, 'open burning' => 5,
            'dumping' => 4, 'debris' => 3, 'pencemaran' => 5, 'cemar' => 5, 'toksik' => 5,
            'kumbahan' => 5, 'asap' => 4, 'pembakaran terbuka' => 5, 'sungai' => 3,
            '污染' => 5, '污水' => 5, '排污' => 5, '焚烧' => 5, '毒' => 4, '黑烟' => 4,
        ],
        'Overcrowding' => [
            'crowd' => 5, 'overcrowd' => 5, 'hazard' => 5, 'danger' => 4, 'unsafe' => 4,
            'collapse' => 5, 'fire escape' => 5, 'blocked' => 4, 'uncovered drain' => 5,
            'sinkhole' => 5, 'slippery' => 4, 'injury' => 5, 'sesak' => 5, 'bahaya' => 5,
            'runtuh' => 5, 'longkang' => 4, 'keselamatan' => 4,
            '拥挤' => 5, '危险' => 5, '隐患' => 5, '坍塌' => 5, '井盖' => 5, '堵塞' => 4,
        ],
        'Tourism Service' => [
            'scam' => 5, 'overcharg' => 5, 'tout' => 5, 'unlicensed' => 5, 'parking fee' => 4,
            'rude' => 4, 'cheat' => 5, 'extort' => 5, 'ticket' => 3, 'misleading' => 4,
            'penipuan' => 5, 'caj melampau' => 5, 'ulat tiket' => 5, 'mahal' => 4, 'tipu' => 5,
            '宰客' => 5, '乱收费' => 5, '欺诈' => 5, '骗' => 4, '黄牛' => 5, '态度差' => 4,
        ],
    ];

    /**
     * Analyze a complaint payload and return automated category, authority routing, priority, and reasoning.
     *
     * @param  array{description: string, location?: string|null, attraction_id?: int|null, latitude?: float|null, longitude?: float|null}  $input
     * @return array{category_id: int, category_name: string, authority_id: int, authority_name: string, district_name: string, priority: string, confidence: float, reasoning: string, provider: string}
     */
    public function analyze(array $input): array
    {
        $categories = ComplaintCategory::orderBy('id')->get();
        $authorities = Authority::with('district')->orderBy('id')->get();

        $attraction = ! empty($input['attraction_id'])
            ? TouristAttraction::with('district')->find((int) $input['attraction_id'])
            : null;

        $provider = config('services.ai.provider', 'auto');

        if ($this->shouldUseGemini($provider)) {
            $llmResult = $this->analyzeWithGemini($input, $categories, $authorities, $attraction);
            if ($llmResult !== null) {
                return $llmResult;
            }
        }

        if ($this->shouldUseOpenAi($provider)) {
            $llmResult = $this->analyzeWithOpenAi($input, $categories, $authorities, $attraction);
            if ($llmResult !== null) {
                return $llmResult;
            }
        }

        return $this->analyzeWithSmartRules($input, $categories, $authorities, $attraction);
    }

    /**
     * Run AI triage on an existing Complaint model and persist the results.
     */
    public function triageComplaint(Complaint $complaint, bool $overrideCategory = false, bool $overrideAuthority = false): Complaint
    {
        $result = $this->analyze([
            'description' => $complaint->description,
            'location' => $complaint->location,
            'attraction_id' => $complaint->attraction_id,
            'latitude' => $complaint->latitude,
            'longitude' => $complaint->longitude,
        ]);

        $complaint->ai_suggested_category_id = $result['category_id'];
        $complaint->ai_suggested_authority_id = $result['authority_id'];
        $complaint->ai_priority = $result['priority'];
        $complaint->ai_confidence = $result['confidence'];
        $complaint->ai_reasoning = $result['reasoning'];
        $complaint->ai_provider = $result['provider'];
        $complaint->ai_triaged_at = now();

        if ($overrideCategory || empty($complaint->category_id)) {
            $complaint->category_id = $result['category_id'];
        }

        if ($overrideAuthority || empty($complaint->authority_id)) {
            $complaint->authority_id = $result['authority_id'];
        }

        $complaint->save();

        return $complaint->fresh(['category', 'authority.district', 'aiSuggestedCategory', 'aiSuggestedAuthority.district']);
    }

    private function shouldUseGemini(string $provider): bool
    {
        $apiKey = config('services.ai.gemini_api_key');

        return ! empty($apiKey) && in_array($provider, ['auto', 'gemini'], true);
    }

    private function shouldUseOpenAi(string $provider): bool
    {
        $apiKey = config('services.ai.openai_api_key');

        return ! empty($apiKey) && in_array($provider, ['auto', 'openai'], true);
    }

    /**
     * Call Google Gemini API with structured JSON output.
     */
    private function analyzeWithGemini(
        array $input,
        Collection $categories,
        Collection $authorities,
        ?TouristAttraction $attraction
    ): ?array {
        try {
            $apiKey = config('services.ai.gemini_api_key');
            $model = config('services.ai.gemini_model', 'gemini-2.5-flash');
            $prompt = $this->buildLlmPrompt($input, $categories, $authorities, $attraction);

            $response = Http::timeout(10)->post(
                "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
                [
                    'contents' => [
                        ['parts' => [['text' => $prompt]]],
                    ],
                    'generationConfig' => [
                        'temperature' => 0.1,
                        'responseMimeType' => 'application/json',
                    ],
                ]
            );

            if (! $response->successful()) {
                Log::warning('Gemini AI triage failed', ['status' => $response->status(), 'body' => $response->body()]);
                return null;
            }

            $text = $response->json('candidates.0.content.parts.0.text');
            $decoded = $this->decodeJsonPayload($text);

            return $this->normalizeLlmResult($decoded, $categories, $authorities, 'gemini');
        } catch (\Throwable $e) {
            Log::warning('Gemini AI triage exception: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Call OpenAI Chat Completions API with JSON response mode.
     */
    private function analyzeWithOpenAi(
        array $input,
        Collection $categories,
        Collection $authorities,
        ?TouristAttraction $attraction
    ): ?array {
        try {
            $apiKey = config('services.ai.openai_api_key');
            $model = config('services.ai.openai_model', 'gpt-4o-mini');
            $prompt = $this->buildLlmPrompt($input, $categories, $authorities, $attraction);

            $response = Http::timeout(10)
                ->withToken($apiKey)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => $model,
                    'temperature' => 0.1,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => 'You are an expert Johor Tourism triage AI dispatcher. Always return strict JSON only.'],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                ]);

            if (! $response->successful()) {
                Log::warning('OpenAI triage failed', ['status' => $response->status(), 'body' => $response->body()]);
                return null;
            }

            $text = $response->json('choices.0.message.content');
            $decoded = $this->decodeJsonPayload($text);

            return $this->normalizeLlmResult($decoded, $categories, $authorities, 'openai');
        } catch (\Throwable $e) {
            Log::warning('OpenAI triage exception: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Build structured prompt containing database categories, councils, and complaint details.
     */
    private function buildLlmPrompt(
        array $input,
        Collection $categories,
        Collection $authorities,
        ?TouristAttraction $attraction
    ): string {
        $catList = $categories->map(fn ($c) => [
            'id' => $c->id,
            'name' => $c->category_name,
            'description' => $c->description,
        ])->values()->toJson(JSON_UNESCAPED_UNICODE);

        $authList = $authorities->map(fn ($a) => [
            'id' => $a->id,
            'name' => $a->authority_name,
            'district' => $a->district?->district_name,
        ])->values()->toJson(JSON_UNESCAPED_UNICODE);

        $attractionInfo = $attraction
            ? "{$attraction->attraction_name} (District: {$attraction->district?->district_name}, Address: {$attraction->location})"
            : 'None specified';

        return <<<PROMPT
Analyze this tourism complaint for Johor Tourism Year 2026 ("Jom Jaga Johor") and perform:
1. Automated Category Classification (choose exact category_id from list)
2. Smart Municipal Council Routing (choose exact authority_id from list based on location, landmark, and GPS coordinates)
3. Urgency Priority (Low, Medium, High, Critical)

Available Categories: {$catList}
Available Local Authorities: {$authList}

Complaint Input:
- Description: {$input['description']}
- Location Address: {$input['location']}
- Attraction: {$attractionInfo}
- GPS Latitude: {$input['latitude']}
- GPS Longitude: {$input['longitude']}

Return ONLY a JSON object with keys:
{
  "category_id": <int>,
  "authority_id": <int>,
  "priority": "Low"|"Medium"|"High"|"Critical",
  "confidence": <number 0-100>,
  "reasoning": "<concise 1-2 sentence explanation>"
}
PROMPT;
    }

    /**
     * Safely parse JSON output from an LLM response (stripping markdown fences if any).
     */
    private function decodeJsonPayload(?string $raw): ?array
    {
        if (empty($raw)) {
            return null;
        }

        $clean = trim($raw);
        $clean = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $clean);
        $decoded = json_decode($clean, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Validate LLM returned IDs against persisted DB records.
     */
    private function normalizeLlmResult(
        ?array $decoded,
        Collection $categories,
        Collection $authorities,
        string $provider
    ): ?array {
        if (! $decoded) {
            return null;
        }

        $category = $categories->firstWhere('id', (int) ($decoded['category_id'] ?? 0));
        $authority = $authorities->firstWhere('id', (int) ($decoded['authority_id'] ?? 0));

        if (! $category || ! $authority) {
            return null;
        }

        $priority = in_array($decoded['priority'] ?? '', Complaint::PRIORITIES, true)
            ? $decoded['priority']
            : Complaint::PRIORITY_MEDIUM;

        $confidence = isset($decoded['confidence'])
            ? min(99.9, max(50.0, (float) $decoded['confidence']))
            : 88.0;

        return [
            'category_id' => $category->id,
            'category_name' => $category->category_name,
            'authority_id' => $authority->id,
            'authority_name' => $authority->authority_name,
            'district_name' => $authority->district?->district_name ?? 'Johor',
            'priority' => $priority,
            'confidence' => round($confidence, 2),
            'reasoning' => Str::limit((string) ($decoded['reasoning'] ?? 'Classified and routed via LLM analysis.'), 450),
            'provider' => $provider,
        ];
    }

    /**
     * Deterministic multilingual NLP + Geospatial Haversine smart routing engine.
     */
    private function analyzeWithSmartRules(
        array $input,
        Collection $categories,
        Collection $authorities,
        ?TouristAttraction $attraction
    ): array {
        $text = Str::lower(trim(($input['description'] ?? '') . ' ' . ($input['location'] ?? '')));

        [$matchedCategory, $matchedKeywords, $catConfidence] = $this->classifyCategoryByKeywords($text, $categories);
        [$matchedAuthority, $routingReason, $routeConfidence] = $this->routeAuthority($input, $text, $authorities, $attraction);
        $priority = $this->assessPriority($text, $matchedCategory->category_name);

        $confidence = round(($catConfidence * 0.5 + $routeConfidence * 0.5), 2);

        $keywordSummary = ! empty($matchedKeywords)
            ? 'Detected signals: "' . implode('", "', array_slice($matchedKeywords, 0, 4)) . '". '
            : 'Classified by contextual baseline analysis. ';

        $reasoning = "{$keywordSummary}Assigned {$priority} priority. {$routingReason}";

        return [
            'category_id' => $matchedCategory->id,
            'category_name' => $matchedCategory->category_name,
            'authority_id' => $matchedAuthority->id,
            'authority_name' => $matchedAuthority->authority_name,
            'district_name' => $matchedAuthority->district?->district_name ?? 'Johor',
            'priority' => $priority,
            'confidence' => $confidence,
            'reasoning' => $reasoning,
            'provider' => 'smart_rules',
        ];
    }

    /**
     * Score categories based on multilingual keyword matches.
     *
     * @return array{0: ComplaintCategory, 1: list<string>, 2: float}
     */
    private function classifyCategoryByKeywords(string $text, Collection $categories): array
    {
        $bestCategory = $categories->first();
        $bestScore = 0;
        $bestKeywords = [];

        $tokens = $this->extractAsciiWords($text);

        foreach ($categories as $category) {
            $score = 0;
            $hits = [];

            foreach (self::CATEGORY_KEYWORDS as $canonicalKey => $keywords) {
                if (! Str::contains($category->category_name, $canonicalKey, true)) {
                    continue;
                }

                foreach ($keywords as $word => $weight) {
                    if ($this->textMatchesTerm($text, $tokens, $word)) {
                        $score += $weight;
                        $hits[] = $word;
                    }
                }
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestCategory = $category;
                $bestKeywords = $hits;
            }
        }

        // Confidence ranges from 72% (fallback default) up to 97% on strong keyword hits
        $confidence = $bestScore > 0
            ? min(97.0, 76.0 + ($bestScore * 2.1))
            : 72.0;

        return [$bestCategory, array_values(array_unique($bestKeywords)), $confidence];
    }

    /**
     * Route to the optimal municipal council using Attraction -> Sub-area Keywords -> GPS Haversine distance.
     *
     * @return array{0: Authority, 1: string, 2: float}
     */
    private function routeAuthority(
        array $input,
        string $text,
        Collection $authorities,
        ?TouristAttraction $attraction
    ): array {
        // 1. Check explicit sub-area / council keywords across text + attraction info
        $searchCorpus = $text;
        if ($attraction) {
            $searchCorpus .= ' ' . Str::lower($attraction->attraction_name . ' ' . $attraction->location . ' ' . ($attraction->district?->district_name ?? ''));
        }

        $bestAuthority = null;
        $bestKeywordScore = 0;
        $matchedZone = null;

        foreach ($authorities as $authority) {
            $signatureKey = $this->extractAuthorityAcronym($authority->authority_name);
            $signature = self::AUTHORITY_SIGNATURES[$signatureKey] ?? null;

            if (! $signature) {
                continue;
            }

            $score = 0;
            foreach ($signature['keywords'] as $kw) {
                if (Str::contains($searchCorpus, $kw)) {
                    $score += strlen($kw) > 5 ? 3 : 2;
                    $matchedZone = $kw;
                }
            }

            // Boost if authority belongs to the selected attraction's district
            if ($attraction && $authority->district_id === $attraction->district_id) {
                $score += 4;
            }

            if ($score > $bestKeywordScore) {
                $bestKeywordScore = $score;
                $bestAuthority = $authority;
            }
        }

        if ($bestAuthority && $bestKeywordScore >= 2) {
            $reason = $attraction
                ? "Routed via landmark '{$attraction->attraction_name}' ({$attraction->district?->district_name}) to {$bestAuthority->authority_name}."
                : "Matched location context ('{$matchedZone}') to {$bestAuthority->authority_name}.";

            return [$bestAuthority, $reason, min(98.0, 84.0 + $bestKeywordScore * 1.5)];
        }

        // 2. Fallback to attraction's district primary council if present
        if ($attraction) {
            $districtAuth = $authorities->firstWhere('district_id', $attraction->district_id);
            if ($districtAuth) {
                return [
                    $districtAuth,
                    "Routed via district jurisdiction ({$attraction->district?->district_name}) to {$districtAuth->authority_name}.",
                    92.0,
                ];
            }
        }

        // 3. Geospatial Haversine routing using pinned GPS coordinates
        $lat = isset($input['latitude']) ? (float) $input['latitude'] : null;
        $lng = isset($input['longitude']) ? (float) $input['longitude'] : null;

        if ($lat !== null && $lng !== null && ($lat !== 0.0 || $lng !== 0.0)) {
            $nearestAuthority = null;
            $minDistanceKm = PHP_FLOAT_MAX;

            foreach ($authorities as $authority) {
                $acronym = $this->extractAuthorityAcronym($authority->authority_name);
                $sig = self::AUTHORITY_SIGNATURES[$acronym] ?? null;
                if (! $sig) {
                    continue;
                }

                $dist = $this->haversineKm($lat, $lng, $sig['lat'], $sig['lng']);
                if ($dist < $minDistanceKm) {
                    $minDistanceKm = $dist;
                    $nearestAuthority = $authority;
                }
            }

            if ($nearestAuthority) {
                $formattedDist = number_format($minDistanceKm, 1);
                return [
                    $nearestAuthority,
                    "Geospatial GPS routing placed pin {$formattedDist} km from {$nearestAuthority->authority_name} zone.",
                    86.0,
                ];
            }
        }

        // 4. Final default fallback
        $defaultAuthority = $authorities->first();

        return [
            $defaultAuthority,
            "Routed to primary state gateway council ({$defaultAuthority->authority_name}).",
            70.0,
        ];
    }

    /**
     * Determine urgency priority level based on safety, structural, or heritage risk terms.
     */
    private function assessPriority(string $text, string $categoryName): string
    {
        $tokens = $this->extractAsciiWords($text);

        $criticalTerms = [
            'collapse', 'fire', 'injury', 'injured', 'toxic', 'sewage', 'sinkhole', 'electrocute',
            'structural', 'imminent', 'runtuh', 'kebakaran', 'cedera', 'toksik', '坍塌', '火灾', '受伤', '漏电', '剧毒',
        ];
        foreach ($criticalTerms as $term) {
            if ($this->textMatchesTerm($text, $tokens, $term)) {
                return Complaint::PRIORITY_CRITICAL;
            }
        }

        $highTerms = [
            'vandal', 'graffiti', 'deface', 'heritage', 'monument', 'broken', 'crack', 'danger',
            'unsafe', 'hazard', 'uncovered', 'chemical', 'scam', 'extort',
            'conteng', 'bahaya', 'patah', 'rosak', '涂鸦', '破坏', '危险', '断裂', '破损', '古迹',
        ];
        foreach ($highTerms as $term) {
            if ($this->textMatchesTerm($text, $tokens, $term)) {
                return Complaint::PRIORITY_HIGH;
            }
        }

        if (Str::contains($categoryName, ['Vandalism', 'Overcrowding', 'Pollution'])) {
            return Complaint::PRIORITY_HIGH;
        }

        $mediumTerms = ['overflow', 'litter', 'garbage', 'smell', 'signage', 'lamp', 'sampah', '垃圾', '路灯'];
        foreach ($mediumTerms as $term) {
            if ($this->textMatchesTerm($text, $tokens, $term)) {
                return Complaint::PRIORITY_MEDIUM;
            }
        }

        return Complaint::PRIORITY_LOW;
    }

    /**
     * Extract lowercase ASCII words of length >= 4 for fuzzy typo matching.
     *
     * @return list<string>
     */
    private function extractAsciiWords(string $text): array
    {
        preg_match_all('/[a-z]{4,}/', $text, $matches);

        return array_values(array_unique($matches[0] ?? []));
    }

    /**
     * Match a keyword exactly by substring, or fuzzily against ASCII tokens
     * using bounded Levenshtein distance / single adjacent transposition.
     *
     * @param  list<string>  $tokens
     */
    private function textMatchesTerm(string $text, array $tokens, string $term): bool
    {
        if (Str::contains($text, $term)) {
            return true;
        }

        $termLen = strlen($term);
        if ($termLen < 4 || ! preg_match('/^[a-z]+$/', $term)) {
            return false;
        }

        $maxDistance = $termLen >= 8 ? 2 : 1;

        foreach ($tokens as $token) {
            $tokLen = strlen($token);
            if (abs($tokLen - $termLen) > $maxDistance) {
                continue;
            }

            if (levenshtein($token, $term) <= $maxDistance) {
                return true;
            }

            if ($tokLen === $termLen && $this->isSingleAdjacentSwap($token, $term)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Detect adjacent two-letter transpositions (e.g. "toliet" vs "toilet").
     */
    private function isSingleAdjacentSwap(string $a, string $b): bool
    {
        $diffs = [];
        $len = strlen($a);
        for ($i = 0; $i < $len; $i++) {
            if ($a[$i] !== $b[$i]) {
                $diffs[] = $i;
                if (count($diffs) > 2) {
                    return false;
                }
            }
        }

        return count($diffs) === 2
            && $diffs[1] === $diffs[0] + 1
            && $a[$diffs[0]] === $b[$diffs[1]]
            && $a[$diffs[1]] === $b[$diffs[0]];
    }

    /**
     * Extract short council acronym in parentheses, e.g., "Majlis Bandaraya Johor Bahru (MBJB)" -> "MBJB".
     */
    private function extractAuthorityAcronym(string $authorityName): string
    {
        if (preg_match('/\(([A-Za-z]+)\)/', $authorityName, $matches)) {
            return $matches[1];
        }

        return '';
    }

    /**
     * Calculate Haversine great-circle distance in kilometers between two GPS points.
     */
    private function haversineKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadiusKm = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLon / 2) * sin($dLon / 2);

        return $earthRadiusKm * (2 * atan2(sqrt($a), sqrt(1 - $a)));
    }
}
