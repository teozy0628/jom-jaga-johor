<?php

namespace App\Support;

class JjjLocalizer
{
    private const CATEGORIES = [
        'Vandalism & Heritage Defacement' => [
            'ms' => 'Vandalisme & Pencemaran Warisan',
            'zh' => '古迹涂鸦与文物破坏',
            'msDesc' => 'Contengan grafiti, pencacatan fizikal, plak tercalar atau kerosakan sengaja pada monumen bersejarah, artifak budaya dan bangunan warisan.',
            'zhDesc' => '对历史纪念碑、文化艺术品及古迹建筑造成的喷漆涂鸦、刮花牌匾或蓄意物理破坏。',
        ],
        'Littering & Waste Management' => [
            'ms' => 'Pembuangan Sampah & Sisa',
            'zh' => '乱扔垃圾与卫生管理',
            'msDesc' => 'Sampah tidak dikutip, tong sampah melimpah, sisa plastik dibuang merata-rata serta laluan pantai atau hutan yang tidak bersih.',
            'zhDesc' => '景区未清运垃圾、垃圾桶满溢、塑料废弃物乱丢以及海滩或森林步道的卫生脏乱问题。',
        ],
        'Facility & Infrastructure Damage' => [
            'ms' => 'Kerosakan Kemudahan & Infrastruktur',
            'zh' => '公共设施与基础设施损坏',
            'msDesc' => 'Laluan papan kayu rosak, susur keselamatan hilang, tandas awam rosak, papan tanda rosak dan lampu jalan warisan tidak menyala.',
            'zhDesc' => '损坏的木栈道、缺失护栏、破损公厕、故障指示牌及失修不亮的景区路灯。',
        ],
        'Environmental Pollution' => [
            'ms' => 'Pencemaran Alam Sekitar',
            'zh' => '环境与水源污染',
            'msDesc' => 'Pelepasan kumbahan haram, pencemaran air di laluan air pelancongan, pembuangan bahan kimia dan pembakaran terbuka berhampiran taman alam.',
            'zhDesc' => '非法排放污水、旅游水域污染、化学废料倾倒及自然保护区周边的露天焚烧。',
        ],
        'Overcrowding & Safety Hazards' => [
            'ms' => 'Kesesakan & Bahaya Keselamatan',
            'zh' => '人潮拥挤与安全隐患',
            'msDesc' => 'Laluan kecemasan terhalang, integriti struktur terjejas, lubang longkang terbuka dan ketiadaan pengadang aliran orang ramai.',
            'zhDesc' => '消防逃生通道堵塞、建筑结构安全风险、无遮盖危险井盖及缺少人流引导护栏。',
        ],
        'Tourism Service & Pricing Malpractice' => [
            'ms' => 'Salah Laku Perkhidmatan & Harga Pelancongan',
            'zh' => '旅游欺诈与乱收费行为',
            'msDesc' => 'Ulat tiket haram, caj parkir melampau tanpa lesen, pemandu pelancong tidak berlesen dan kutipan bayaran mengelirukan.',
            'zhDesc' => '景区非法拉客宰客、未授权高价停车费、无证导游及误导性消费收费行为。',
        ],
    ];

    private const DISTRICTS_ZH = [
        'Johor Bahru' => '新山 (Johor Bahru)',
        'Batu Pahat' => '峇株巴辖 (Batu Pahat)',
        'Kluang' => '居銮 (Kluang)',
        'Kota Tinggi' => '哥打丁宜 (Kota Tinggi)',
        'Kulai' => '古来 (Kulai)',
        'Mersing' => '丰盛港 (Mersing)',
        'Muar' => '麻坡 (Muar)',
        'Pontian' => '笨珍 (Pontian)',
        'Segamat' => '昔加末 (Segamat)',
        'Tangkak' => '东甲 (Tangkak)',
    ];

    private const PRIORITIES = [
        'Critical' => ['ms' => 'Kritikal', 'zh' => '紧急 Critical'],
        'High' => ['ms' => 'Tinggi', 'zh' => '高优先级'],
        'Medium' => ['ms' => 'Sederhana', 'zh' => '中优先级'],
        'Low' => ['ms' => 'Rendah', 'zh' => '低优先级'],
    ];

    private const STATUSES = [
        'Pending' => ['en' => 'Pending Review', 'ms' => 'Menunggu Semakan', 'zh' => '待受理审核'],
        'Under Review' => ['en' => 'Under Review', 'ms' => 'Dalam Semakan', 'zh' => '核查研判中'],
        'In Progress' => ['en' => 'In Progress', 'ms' => 'Sedang Diambil Tindakan', 'zh' => '整改处理中'],
        'Resolved' => ['en' => 'Resolved', 'ms' => 'Telah Diselesaikan', 'zh' => '已整改完成'],
    ];

    private const ATTRACTIONS = [
        'Sultan Ibrahim Building (Bukit Timbalan)' => [
            'msName' => 'Bangunan Sultan Ibrahim (Bukit Timbalan)',
            'zhName' => '苏丹依布拉欣大楼（皇家山）',
            'msDesc' => 'Mercu tanda pentadbiran diraja bersejarah dibina pada tahun 1940 yang menggabungkan seni bina Saracenik dan klasik Inggeris menghadap Selat Johor.',
            'zhDesc' => '建于 1940 年的历史皇家行政地标，融合撒拉逊与英式古典建筑风格，俯瞰柔佛海峡。',
        ],
        'Istana Besar & Royal Abu Bakar Museum' => [
            'msName' => 'Istana Besar & Muzium Diraja Abu Bakar',
            'zhName' => '柔佛大皇宫与皇家阿布峇卡博物馆',
            'msDesc' => 'Dibina atas titah Sultan Sir Abu Bakar pada tahun 1866, istana agung ini menempatkan alat kebesaran diraja, artifak antik dan khazanah negeri Johor.',
            'zhDesc' => '由苏丹阿布峇卡于 1866 年下令建造的宏伟皇宫，馆内珍藏柔佛王室御用文物与历史瑰宝。',
        ],
        'Tan Hiok Nee Cultural & Heritage Street' => [
            'msName' => 'Jalan Budaya & Warisan Tan Hiok Nee',
            'zhName' => '陈旭年文化老街',
            'msDesc' => 'Jalan bersejarah yang dinamakan sempena tokoh perintis Johor, menampilkan rumah kedai pra-perang, kedai roti tradisional, galeri antik dan acara kebudayaan.',
            'zhDesc' => '以柔佛先贤命名的活力历史文化街区，保留战前南洋骑楼老店、传统古早味烘焙、古董画廊与民俗节庆活动。',
        ],
        'Sultan Abu Bakar State Mosque' => [
            'msName' => 'Masjid Negeri Sultan Abu Bakar',
            'zhName' => '苏丹阿布峇卡州立清真寺',
            'msDesc' => 'Masjid bersejarah di atas bukit yang dibina pada tahun 1900 dengan gabungan seni bina kolonial Victoria dan motif Moor klasik.',
            'zhDesc' => '建于 1900 年的山顶历史清真寺，巧妙融合维多利亚殖民风与古典摩尔式建筑艺术。',
        ],
        'Perigi Batu Pahat (Chiseled Rock Well)' => [
            'msName' => 'Perigi Batu Pahat (Perigi Terpahat)',
            'zhName' => '峇株巴辖古凿石井',
            'msDesc' => 'Perigi bersejarah abad ke-15 yang dipahat pada batu pejal oleh tentera Siam selepas gagal menyerang Melaka; asal usul nama bandar "Batu Pahat".',
            'zhDesc' => '15 世纪由退兵暹罗军队在花岗岩上凿出的历史古井，也是“峇株巴辖（凿石）”地名的由来。',
        ],
        'Minyak Beku Heritage Lighthouse & Coastal Pier' => [
            'msName' => 'Rumah Api Warisan Minyak Beku & Jeti Pantai',
            'zhName' => '米那务固百年灯塔与海滨码头',
            'msDesc' => 'Tanjung pantai indah dengan rumah api zaman kolonial menghadap Selat Melaka, terkenal untuk memancing dan penerokaan warisan budaya.',
            'zhDesc' => '俯瞰马六甲海峡的秀丽海岬与殖民时期灯塔，深受海钓客及历史古迹爱好者欢迎。',
        ],
        'Kluang Heritage Railway Station & RailCoffee' => [
            'msName' => 'Stesen Keretapi Warisan Kluang & RailCoffee',
            'zhName' => '居銮历史火车站与火车头咖啡店',
            'msDesc' => 'Stesen kereta api kolonial Tanah Melayu yang dibuka pada tahun 1915, terkenal dengan roti bakar arang asli dan kopi tradisional.',
            'zhDesc' => '1915 年启用的英殖民古迹火车站，以炭烤传统面包与百年古早味南洋咖啡闻名全马。',
        ],
        'Gunung Lambak Eco-Recreation Forest' => [
            'msName' => 'Hutan Eko-Rimba Gunung Lambak',
            'zhName' => '南峇山生态森林公园',
            'msDesc' => 'Hutan simpan gunung berkembar setinggi 510 meter dengan denai hutan hujan primer, jambatan gantung dan kepelbagaian spesies burung.',
            'zhDesc' => '海拔 510 米的双峰生态保护区，拥有原始热带雨林步道、空中吊桥与丰富鸟类生态。',
        ],
        'Kota Johor Lama Historical Defense Fort' => [
            'msName' => 'Kubu Pertahanan Sejarah Kota Johor Lama',
            'zhName' => '旧柔佛古城堡遗址',
            'msDesc' => 'Pusat pemerintahan bersejarah Kesultanan Johor yang berkubu batu (Kota Batu) selepas kejatuhan Melaka pada 1511, menghadap Sungai Johor.',
            'zhDesc' => '1511 年马六甲王朝沦陷后柔佛帝国的石砌古城都城遗址，扼守柔佛河畔。',
        ],
        'Kota Tinggi Waterfalls' => [
            'msName' => 'Air Terjun Kota Tinggi',
            'zhName' => '哥打丁宜龙望瀑布',
            'msDesc' => 'Air terjun terkenal di kaki Gunung Muntahak dengan kolam mandi semula jadi yang sejuk dan flora hutan hujan yang subur.',
            'zhDesc' => '位于蒙达哈山脚下的著名天然雨林瀑布景区，拥有清凉山泉泳池与茂密植被。',
        ],
        'Desaru Coast & Heritage Fishing Village' => [
            'msName' => 'Pantai Desaru & Kampung Nelayan Warisan',
            'zhName' => '迪沙鲁海岸与传统渔村',
            'msDesc' => 'Persisiran pantai pasir keemasan sepanjang 22 kilometer yang dipadukan dengan perkampungan nelayan Melayu tradisional serta ekosistem marin.',
            'zhDesc' => '绵延 22 公里的金色沙滩海岸线，融合传统马来渔村风情与丰富海洋生态。',
        ],
        'Gunung Pulai Nature Reserve & Cascades' => [
            'msName' => 'Hutan Simpan Alam Semula Jadi & Jeram Gunung Pulai',
            'zhName' => '蒲莱山自然保护区与溪流瀑布',
            'msDesc' => 'Kawasan tadahan air hutan dara terlindung setinggi 654 meter dengan menara telekomunikasi bersejarah dan anak sungai hutan yang jernih.',
            'zhDesc' => '海拔 654 米的原生集水雨林保护区，保留历史电信塔与清澈山间溪流。',
        ],
        'Putuo Village Bamboo Forest & Sanctuary' => [
            'msName' => 'Hutan Buluh & Pusat Budaya Kampung Putuo',
            'zhName' => '古来普陀村竹林文化园区',
            'msDesc' => 'Pusat budaya seluas 43 ekar yang mempesonakan dengan rumpun buluh yang subur, pokok hajat lama dan arca seni kerohanian.',
            'zhDesc' => '占地 43 英亩的静谧竹林人文秘境，设有翠绿竹海步道、百年许愿树与艺术装置。',
        ],
        'Mersing Harbour Centre & Pulau Tioman Jetty' => [
            'msName' => 'Pusat Pelabuhan Mersing & Jeti Pulau Tioman',
            'zhName' => '丰盛港海港中心与刁曼岛码头',
            'msDesc' => 'Pintu masuk maritim bersejarah yang menghubungkan tanah besar ke Pulau Tioman, Pulau Rawa dan Taman Laut Sultan Iskandar.',
            'zhDesc' => '连接马来半岛与刁曼岛、拉哇岛及苏丹依斯干达海洋公园的百年航运门户。',
        ],
        'Pantai Penyabong Heritage Fishermen Bay' => [
            'msName' => 'Teluk Nelayan Warisan Pantai Penyabong',
            'zhName' => '兴楼云冰柏雅梦传统渔港海湾',
            'msDesc' => 'Teluk pantai tenang yang terkenal dengan jeti kayu tradisional, formasi batu karang pantai dan makanan laut tempatan yang segar.',
            'zhDesc' => '以传统木栈桥、海岸奇岩景观与地道海鲜风味著称的宁静渔村海湾。',
        ],
        'Muar Royal Heritage Walk & Pre-War Architecture' => [
            'msName' => 'Jejak Warisan Diraja Muar & Seni Bina Pra-Perang',
            'zhName' => '麻坡香妃皇城老街与战前南洋建筑群',
            'msDesc' => 'Bandar Maharani Bandar Diraja yang menampilkan deretan rumah kedai Art Deco tahun 1920-an dan klasik Selat yang terpelihara indah serta seni mural.',
            'zhDesc' => '香妃皇城保留完好的 1920 年代装饰艺术（Art Deco）与海峡战前骑楼老街及壁画艺术区。',
        ],
        'Tanjung Emas Waterfront & Sultan Ismail Esplanade' => [
            'msName' => 'Taman Rekreasi Tanjung Emas & Persiaran Sultan Ismail',
            'zhName' => '麻坡黄金丹绒滨河公园',
            'msDesc' => 'Taman tepi sungai diraja di muara Sungai Muar menghadap Selat Melaka, lengkap dengan taman landskap indah dan perkhidmatan pelayaran sungai.',
            'zhDesc' => '麻河汇入马六甲海峡的皇家滨海公园，园林绿意盎然并设有游船观光码头。',
        ],
        'Tanjung Piai National Park (Southernmost Tip of Mainland Asia)' => [
            'msName' => 'Taman Negara Tanjung Piai (Penghujung Selatan Benua Asia)',
            'zhName' => '丹绒比艾国家公园（亚洲大陆最南端）',
            'msDesc' => 'Titik paling selatan benua Asia dengan monumen glob ikonik serta kawasan paya bakau Ramsar yang diiktiraf antarabangsa.',
            'zhDesc' => '亚洲大陆最南端地理坐标地标所在，建有地球仪纪念碑及国际拉姆萨尔红树林湿地保护区。',
        ],
        'Pulau Kukup Mangrove National Park' => [
            'msName' => 'Taman Negara Paya Bakau Pulau Kukup',
            'zhName' => '龟咯岛红树林国家公园',
            'msDesc' => 'Salah satu pulau paya bakau tidak berpenghuni terbesar di dunia, dilengkapi laluan papan kayu bertingkat dan menara pemerhati.',
            'zhDesc' => '全球最大的无人居住红树林海岛之一，建有高架木栈道与红树林观鸟瞭望塔。',
        ],
        'Air Terjun Sungai Bantang (Bekok)' => [
            'msName' => 'Air Terjun Sungai Bantang (Bekok)',
            'zhName' => '彼咯双溪班登生态瀑布',
            'msDesc' => 'Hutan lipur yang tenang dengan air terjun bertingkat yang jernih, tapak perkhemahan dan pintu masuk ke hutan hujan Endau-Rompin.',
            'zhDesc' => '溪水清澈见底的多层森林瀑布景区，设有露营营地并通往古老兴楼云冰雨林。',
        ],
        'Dataran Segamat & Historical Clock Tower' => [
            'msName' => 'Dataran Segamat & Menara Jam Bersejarah',
            'zhName' => '昔加末广场与百年纪念钟楼',
            'msDesc' => 'Dataran sivik bersejarah yang menampilkan menara jam istiadat diraja dan monumen peringatan warisan daerah Segamat.',
            'zhDesc' => '昔加末地标市民广场，矗立着见证地方历史记忆的皇家纪念钟楼与文物碑铭。',
        ],
        'Gunung Ledang National Park (Sagil Entrance)' => [
            'msName' => 'Taman Negara Gunung Ledang (Pintu Sagil)',
            'zhName' => '金山国家公园（沙吉入口）',
            'msDesc' => 'Gunung Ophir yang penuh legenda Puteri Gunung Ledang (1,276 m), kaya dengan flora hutan gunung dan air terjun yang menyegarkan.',
            'zhDesc' => '海拔 1,276 米的传奇金山（金山公主传说发源地），拥有高山植物群落与天然瀑布。',
        ],
        'Tangkak Cultural Textile & Heritage Quarter' => [
            'msName' => 'Kuarters Tekstil Budaya & Warisan Tangkak',
            'zhName' => '东甲布庄文化与传统织染街区',
            'msDesc' => 'Pekan pasar budaya terkenal di seluruh Malaysia dengan tenunan fabrik warisan, koleksi batik serta sajian tradisi tempatan.',
            'zhDesc' => '闻名全马的传统纺织布庄名镇，汇集精致娘惹与峇迪布艺及地道风味美食。',
        ],
    ];

    public static function category(?string $name): string
    {
        if (! $name) {
            return '';
        }
        $loc = app()->getLocale();

        return self::CATEGORIES[$name][$loc] ?? $name;
    }

    public static function categoryDesc(?string $name, ?string $fallback = null): string
    {
        $loc = app()->getLocale();
        if ($loc === 'en' || ! $name || ! isset(self::CATEGORIES[$name])) {
            return $fallback ?? '';
        }

        return $loc === 'zh' ? self::CATEGORIES[$name]['zhDesc'] : self::CATEGORIES[$name]['msDesc'];
    }

    public static function district(?string $name): string
    {
        if (! $name) {
            return '';
        }

        return app()->getLocale() === 'zh'
            ? (self::DISTRICTS_ZH[$name] ?? $name)
            : $name;
    }

    public static function attractionName(?string $name): string
    {
        if (! $name) {
            return '';
        }
        $loc = app()->getLocale();
        if ($loc === 'en' || ! isset(self::ATTRACTIONS[$name])) {
            return $name;
        }

        return $loc === 'zh' ? self::ATTRACTIONS[$name]['zhName'] : self::ATTRACTIONS[$name]['msName'];
    }

    public static function attractionDesc(?string $name, ?string $fallback = null): string
    {
        $loc = app()->getLocale();
        if ($loc === 'en' || ! $name || ! isset(self::ATTRACTIONS[$name])) {
            return $fallback ?? '';
        }

        return $loc === 'zh' ? self::ATTRACTIONS[$name]['zhDesc'] : self::ATTRACTIONS[$name]['msDesc'];
    }

    public static function status(?string $status): string
    {
        if (! $status) {
            return '';
        }
        $loc = app()->getLocale();

        return self::STATUSES[$status][$loc] ?? $status;
    }

    public static function contactInfo(?string $raw): string
    {
        if (! $raw) {
            return '';
        }
        $loc = app()->getLocale();
        if ($loc === 'zh') {
            return str_ireplace(['Hotline:', 'Email:', 'Portal:'], ['热线电话：', '电子邮箱：', '官方门户：'], $raw);
        }
        if ($loc === 'ms') {
            return str_ireplace(['Hotline:', 'Email:', 'Portal:'], ['Talian:', 'E-mel:', 'Portal:'], $raw);
        }

        return $raw;
    }

    public static function aiReasoning(?string $raw): string
    {
        if (! $raw) {
            return '';
        }
        $loc = app()->getLocale();
        if ($loc === 'en') {
            return $raw;
        }

        if ($loc === 'zh') {
            $out = preg_replace('/Detected signals:\s*/i', '识别关键词：', $raw);
            $out = preg_replace('/Classified by contextual baseline analysis\.?\s*/i', '基于语义上下文基线分析完成分类', $out);
            $out = preg_replace_callback('/\.?\s*Assigned (Critical|High|Medium|Low) priority\.?/i', fn ($m) => '；AI 判定优先级为【' . (self::PRIORITIES[$m[1]]['zh'] ?? $m[1]) . '】', $out);
            $out = preg_replace_callback('/\s*Routed via landmark \'([^\']+)\' \(([^)]+)\) to ([^.]+)\.?/i', fn ($m) => "；已关联景区「{$m[1]}」（" . self::district($m[2]) . "），自动派单至【{$m[3]}】。", $out);
            $out = preg_replace('/\s*Matched location context \(\'([^\']+)\'\) to ([^.]+)\.?/i', '；按位置关键词（"$1"）匹配派单至【$2】。', $out);
            $out = preg_replace_callback('/\s*Routed via district jurisdiction \(([^)]+)\) to ([^.]+)\.?/i', fn ($m) => '；按所属县区管辖权（' . self::district($m[1]) . "）派单至【{$m[2]}】。", $out);
            $out = preg_replace('/\s*Geospatial GPS routing placed pin ([0-9.]+ km) from (.+?) zone\.?/i', '；GPS 空间距离匹配距【$2】辖区约 $1。', $out);
            $out = preg_replace('/\s*Routed to primary state gateway council \(([^)]+)\)\.?/i', '；按默认州属主窗口派单至【$1】。', $out);

            return ltrim((string) $out, '；');
        }

        $out = preg_replace('/Detected signals:\s*/i', 'Isyarat dikesan: ', $raw);
        $out = preg_replace('/Classified by contextual baseline analysis\.?\s*/i', 'Diklasifikasikan melalui analisis konteks asas. ', $out);
        $out = preg_replace_callback('/\.?\s*Assigned (Critical|High|Medium|Low) priority\.?/i', fn ($m) => '. Keutamaan ' . (self::PRIORITIES[$m[1]]['ms'] ?? $m[1]) . ' ditetapkan.', $out);
        $out = preg_replace('/\s*Routed via landmark \'([^\']+)\' \(([^)]+)\) to ([^.]+)\.?/i', " Dihalakan melalui mercu tanda '$1' ($2) ke $3.", $out);
        $out = preg_replace('/\s*Matched location context \(\'([^\']+)\'\) to ([^.]+)\.?/i', " Dipadankan mengikut konteks lokasi ('$1') ke $2.", $out);
        $out = preg_replace('/\s*Routed via district jurisdiction \(([^)]+)\) to ([^.]+)\.?/i', ' Dihalakan melalui bidang kuasa daerah ($1) ke $2.', $out);
        $out = preg_replace('/\s*Geospatial GPS routing placed pin ([0-9.]+ km) from (.+?) zone\.?/i', ' Penghalaan GPS memadankan pin $1 dari zon $2.', $out);
        $out = preg_replace('/\s*Routed to primary state gateway council \(([^)]+)\)\.?/i', ' Dihalakan ke majlis pintu masuk utama negeri ($1).', $out);

        return (string) $out;
    }

    public static function systemRemarks(?string $raw): string
    {
        if (! $raw) {
            return '';
        }
        $loc = app()->getLocale();
        if ($loc === 'en') {
            return $raw;
        }

        if (preg_match(
            '/^Complaint lodged via ([^.]+)\.\s*(AI auto-classified as \'([^\']+)\'|Submitted under selected category \(AI suggested \'([^\']+)\'\))(?:\s+and smart-routed to ([^[]+))?\s*\[(Critical|High|Medium|Low) Priority,\s*([0-9.]+)% confidence\]\.(.*)$/i',
            $raw,
            $m
        )) {
            $channel = trim($m[1]);
            $autoCat = $m[3] ?? '';
            $suggCat = $m[4] ?? '';
            $council = isset($m[5]) ? trim($m[5]) : '';
            $prio = $m[6];
            $conf = $m[7];
            $tail = trim($m[8] ?? '');

            if ($loc === 'zh') {
                $ch = preg_match('/Mobile/i', $channel) ? '手机 App' : (preg_match('/Chatbot|AI/i', $channel) ? 'AI 对话助手' : 'Web 网页端');
                $catTxt = $autoCat !== ''
                    ? 'AI 自动分类为「' . self::category($autoCat) . '」'
                    : '用户自选分类（AI 建议「' . self::category($suggCat) . '」）';
                $councilTxt = $council !== '' ? "，智能派单至【{$council}】" : '';
                $tailTxt = '';
                if (preg_match('/Linked to master ticket ([\w-]+) \(([0-9.]+m) away within 48h\)/i', $tail, $tm)) {
                    $tailTxt = " 已自动关联 48 小时内半径 100m 主工单 {$tm[1]}（相距 {$tm[2]}），避免重复派单。";
                }

                return "通过 {$ch} 提交工单。{$catTxt}{$councilTxt}【" . (self::PRIORITIES[$prio]['zh'] ?? $prio) . "，置信度 {$conf}%】。{$tailTxt}";
            }

            $chMs = preg_match('/Mobile/i', $channel) ? 'Aplikasi Mudah Alih' : (preg_match('/Chatbot|AI/i', $channel) ? 'Pembantu AI' : 'Portal Web');
            $catMs = $autoCat !== ''
                ? "diklasifikasikan secara automatik oleh AI sebagai '" . self::category($autoCat) . "'"
                : "dihantar di bawah kategori pilihan (AI mencadangkan '" . self::category($suggCat) . "')";
            $councilMs = $council !== '' ? " dan diagihkan ke {$council}" : '';
            $tailMs = '';
            if (preg_match('/Linked to master ticket ([\w-]+) \(([0-9.]+m) away within 48h\)/i', $tail, $tm)) {
                $tailMs = " Dipautkan ke tiket induk {$tm[1]} (jarak {$tm[2]} dalam 48 jam).";
            }

            return "Aduan dihantar melalui {$chMs}. Aduan {$catMs}{$councilMs} [Keutamaan " . (self::PRIORITIES[$prio]['ms'] ?? $prio) . ", keyakinan {$conf}%].{$tailMs}";
        }

        if (preg_match('/^Clustered citizen report ([\w-]+) \(([0-9.]+m) away\) linked to this master ticket\.$/i', $raw, $m)) {
            return $loc === 'zh'
                ? "已将附近同类别重复举报 {$m[1]}（相距 {$m[2]}）合并关联到此主工单。"
                : "Laporan berulang {$m[1]} (jarak {$m[2]}) telah dipautkan ke tiket induk ini.";
        }

        if ($loc === 'zh' && preg_match('/^Assigned to ([^.]+)\.(.*)$/i', $raw, $m)) {
            return "已指派给【{$m[1]}】处理。{$m[2]}";
        }

        return $raw;
    }
}
