<?php
// embed/board.php - Master Template Board Infografis Karantina Kalsel (Format PPT Canva)
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/period_aggregation.php';
require_once __DIR__ . '/../includes/annual_comparison.php';

$assetPath = $assetPath ?? '';
$showControls = $show_controls ?? (isset($_GET['nav']) && $_GET['nav'] == 1);
$comparisonPage = $comparisonPage ?? false;
$commodityChartPage = !$comparisonPage && array_key_exists('grafik_komoditas', $_GET);
$requestedCommodityChartKey = is_string($_GET['grafik_komoditas'] ?? null)
    ? trim($_GET['grafik_komoditas'])
    : '';

$kategori = $_GET['kategori'] ?? 'hewan';
if (!in_array($kategori, ['hewan', 'ikan', 'tumbuhan'])) {
    $kategori = 'hewan';
}

$jenis = $_GET['jenis'] ?? ($_GET['kegiatan'] ?? 'domestik_masuk');
if (!in_array($jenis, ['ekspor', 'impor', 'domestik_keluar', 'domestik_masuk'])) {
    $jenis = 'domestik_masuk';
}
$isDomestik = in_array($jenis, ['domestik_keluar', 'domestik_masuk'], true);
$fieldTujuan = match ($jenis) {
    'domestik_keluar' => 'daerah_tujuan',
    'domestik_masuk' => 'daerah_asal',
    default => 'negara_tujuan',
};

// 1. Ambil Setting
$stmtSet = $pdo->prepare("SELECT * FROM ekspor_settings WHERE jenis_kegiatan = ? AND kategori = ? ORDER BY updated_at DESC, id DESC LIMIT 1");
$stmtSet->execute([$jenis, $kategori]);
$setting = $stmtSet->fetch() ?: [
    'top_n' => 5,
    'urutkan_berdasarkan' => 'nilai_ekspor',
    'filter_mode' => 'tahun',
    'tanggal_awal' => '2026-01-01',
    'tanggal_akhir' => '2026-12-31',
    'periode_label' => 'TAHUN 2026'
];

$topN = (int)($setting['top_n'] ?? 5);
$urutan = (($setting['urutkan_berdasarkan'] ?? '') === 'frekuensi') ? 'frekuensi' : 'nilai_ekspor';
$periodeStmt = $pdo->prepare("SELECT DISTINCT periode FROM ekspor_komoditas WHERE jenis_kegiatan = ? AND kategori = ? AND is_published = 1 AND periode REGEXP '^[0-9]{4}-[0-9]{2}$' ORDER BY periode ASC");
$periodeStmt->execute([$jenis, $kategori]);
$publishedPeriods = $periodeStmt->fetchAll(PDO::FETCH_COLUMN);
$periodeOptionSet = array_fill_keys($publishedPeriods, true);
$nihilPeriodsStmt = $pdo->prepare('SELECT periode FROM ekspor_nihil WHERE jenis_kegiatan = ? AND kategori = ?');
$nihilPeriodsStmt->execute([$jenis, $kategori]);
$nihilPeriods = $nihilPeriodsStmt->fetchAll(PDO::FETCH_COLUMN);
foreach ($nihilPeriods as $nihilPeriod) {
    $periodeOptionSet[$nihilPeriod] = true;
}

$tanggalAwal = (string)($setting['tanggal_awal'] ?? '');
$tanggalAkhir = (string)($setting['tanggal_akhir'] ?? '');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalAwal) && !empty($setting['tahun_awal'])) {
    $tanggalAwal = (int)$setting['tahun_awal'] . '-01-01';
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalAkhir) && !empty($setting['tahun_akhir'])) {
    $tanggalAkhir = (int)$setting['tahun_akhir'] . '-12-31';
}
$bulanAwal = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalAwal) ? substr($tanggalAwal, 0, 7) : '';
$bulanAkhir = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalAkhir) ? substr($tanggalAkhir, 0, 7) : '';
if (
    preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulanAwal)
    && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulanAkhir)
    && checkdate((int)substr($bulanAwal, 5, 2), 1, (int)substr($bulanAwal, 0, 4))
    && checkdate((int)substr($bulanAkhir, 5, 2), 1, (int)substr($bulanAkhir, 0, 4))
    && $bulanAwal <= $bulanAkhir
) {
    $bulanBerjalan = new DateTimeImmutable($bulanAwal . '-01');
    $bulanTerakhir = new DateTimeImmutable($bulanAkhir . '-01');
    $batasBulan = 0;
    while ($bulanBerjalan <= $bulanTerakhir && $batasBulan < 2400) {
        $periodeOptionSet[$bulanBerjalan->format('Y-m')] = true;
        $bulanBerjalan = $bulanBerjalan->modify('+1 month');
        $batasBulan++;
    }
}
$periodeOptions = array_keys($periodeOptionSet);
sort($periodeOptions, SORT_STRING);
$requestedPeriodeA = is_string($_GET['periode_a'] ?? null) ? trim($_GET['periode_a']) : '';
$requestedPeriodeB = is_string($_GET['periode_b'] ?? null) ? trim($_GET['periode_b']) : '';
$isValidPeriod = static function (string $period): bool {
    return preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $period, $matches)
        && checkdate((int)$matches[2], 1, (int)$matches[1]);
};
$periodeA = $requestedPeriodeA;
$currentYear = (new DateTimeImmutable('now', new DateTimeZone('Asia/Makassar')))->format('Y');
$defaultPeriodeA = $currentYear . '-01';
$defaultPeriodeCandidates = array_merge(
    $publishedPeriods,
    $nihilPeriods
);
$currentYearPeriods = array_values(array_filter(
    $defaultPeriodeCandidates,
    static function ($period) use ($currentYear) {
        return is_string($period)
            && preg_match('/^' . preg_quote($currentYear, '/') . '-(0[1-9]|1[0-2])$/', $period);
    }
));
sort($currentYearPeriods, SORT_STRING);
$defaultPeriodeB = $currentYearPeriods !== []
    ? $currentYearPeriods[count($currentYearPeriods) - 1]
    : $defaultPeriodeA;
$periodeB = $requestedPeriodeB;
if (!$isValidPeriod($periodeA)) $periodeA = $defaultPeriodeA;
if (!$isValidPeriod($periodeB)) $periodeB = $defaultPeriodeB;
$periodInputOptions = array_merge($periodeOptions, [$defaultPeriodeA, $defaultPeriodeB]);
sort($periodInputOptions, SORT_STRING);
$rentangPeriodeAwal = min($periodeA, $periodeB);
$rentangPeriodeAkhir = max($periodeA, $periodeB);
$periodeFilter = $periodeB;
$endPeriodLabel = format_label_periode_kode($rentangPeriodeAkhir) ?: $rentangPeriodeAkhir;
$nihilEndPeriodStmt = $pdo->prepare(
    'SELECT 1 FROM ekspor_nihil WHERE jenis_kegiatan = ? AND kategori = ? AND periode = ? LIMIT 1'
);
$nihilEndPeriodStmt->execute([$jenis, $kategori, $rentangPeriodeAkhir]);
$endPeriodIsNihil = (bool)$nihilEndPeriodStmt->fetchColumn();
$yearOptions = published_comparison_years($publishedPeriods);
$currentYear = (int)(new DateTimeImmutable('now', new DateTimeZone('Asia/Makassar')))->format('Y');
$defaultComparisonYearA = (string)($currentYear - 1);
$defaultComparisonYearB = (string)$currentYear;
$comparisonYearOptions = array_values(array_unique(array_merge(
    $yearOptions,
    [$defaultComparisonYearA, $defaultComparisonYearB]
)));
sort($comparisonYearOptions, SORT_STRING);
$commodityComparisonYearOptions = array_values(array_unique(array_merge($yearOptions, [(string)$currentYear])));
sort($commodityComparisonYearOptions, SORT_STRING);
$latestCommodityYear = max(
    $currentYear,
    (int)($yearOptions[count($yearOptions) - 1] ?? $currentYear)
);
$defaultCommodityComparisonYears = [(string)($latestCommodityYear - 1), (string)$latestCommodityYear];
$commodityComparisonYearOptions = array_values(array_unique(array_merge(
    $commodityComparisonYearOptions,
    $defaultCommodityComparisonYears
)));
sort($commodityComparisonYearOptions, SORT_STRING);
$requestedCommodityYearA = is_string($_GET['grafik_tahun_a'] ?? null)
    ? trim($_GET['grafik_tahun_a'])
    : '';
$requestedCommodityYearB = is_string($_GET['grafik_tahun_b'] ?? null)
    ? trim($_GET['grafik_tahun_b'])
    : '';
$commodityComparisonYears = $defaultCommodityComparisonYears;
if (
    in_array($requestedCommodityYearA, $commodityComparisonYearOptions, true)
    && in_array($requestedCommodityYearB, $commodityComparisonYearOptions, true)
) {
    $commodityComparisonYears = [$requestedCommodityYearA, $requestedCommodityYearB];
    sort($commodityComparisonYears, SORT_STRING);
}
$commodityComparisonStart = $commodityComparisonYears[0];
$commodityComparisonEnd = $commodityComparisonYears[1];
$comparisonYearA = trim($_GET['tahun_a'] ?? '');
$comparisonYearB = trim($_GET['tahun_b'] ?? '');
if (!in_array($comparisonYearA, $comparisonYearOptions, true)) {
    $comparisonYearA = $defaultComparisonYearA;
}
if (!in_array($comparisonYearB, $comparisonYearOptions, true)) {
    $comparisonYearB = $defaultComparisonYearB;
}
$comparisonYearStart = $comparisonYearA !== '' && $comparisonYearB !== ''
    ? min($comparisonYearA, $comparisonYearB)
    : '';
$comparisonYearEnd = $comparisonYearA !== '' && $comparisonYearB !== ''
    ? max($comparisonYearA, $comparisonYearB)
    : '';
$comparisonYears = $comparisonYearStart !== '' && $comparisonYearEnd !== ''
    ? range((int)$comparisonYearStart, (int)$comparisonYearEnd)
    : [];
$comparisonYears = array_map('strval', $comparisonYears);

if ($periodeB !== '') {
    $stmtPeriodSet = $pdo->prepare("SELECT * FROM ekspor_settings WHERE jenis_kegiatan = ? AND kategori = ? AND periode = ? LIMIT 1");
    $stmtPeriodSet->execute([$jenis, $kategori, $periodeB]);
    $periodSetting = $stmtPeriodSet->fetch();
    if ($periodSetting) {
        $setting = array_merge($setting, $periodSetting);
        $topN = (int)($setting['top_n'] ?? 5);
        $urutan = (($setting['urutkan_berdasarkan'] ?? '') === 'frekuensi') ? 'frekuensi' : 'nilai_ekspor';
    }
}
$requestedTopN = filter_var($_GET['top_n'] ?? null, FILTER_VALIDATE_INT);
if ($requestedTopN !== false && $requestedTopN !== null && in_array($requestedTopN, [0, 1, 3, 5, 10], true)) {
    $topN = $requestedTopN;
}
$requestedSort = $_GET['urutkan'] ?? '';
if (is_string($requestedSort) && in_array($requestedSort, ['nilai_ekspor', 'frekuensi'], true)) {
    $urutan = $requestedSort;
}
$compareMode = $comparisonPage && $comparisonYearStart !== '' && $comparisonYearEnd !== '';
$comparisonLabelA = format_label_periode_kode($periodeA) ?: $periodeA;
$comparisonLabelB = format_label_periode_kode($periodeB) ?: $periodeB;
$comparisonRangeLabel = $comparisonPage
    ? ($comparisonYearStart === $comparisonYearEnd
        ? $comparisonYearStart
        : $comparisonYearStart . ' - ' . $comparisonYearEnd)
    : ($periodeA === $periodeB
        ? $comparisonLabelA
        : (format_label_periode_kode($rentangPeriodeAwal) ?: $rentangPeriodeAwal)
            . ' - ' .
            (format_label_periode_kode($rentangPeriodeAkhir) ?: $rentangPeriodeAkhir));

$comparisonMonthly = [];
$comparisonValueMaximum = 0.0;
$comparisonVolumeMaximum = 0.0;
if ($compareMode) {
    $trendStmt = $pdo->prepare("SELECT periode, nilai_ekspor, volume, satuan, frekuensi, {$fieldTujuan} AS lokasi_tujuan
        FROM ekspor_komoditas
        WHERE jenis_kegiatan = ? AND kategori = ? AND is_published = 1
            AND periode REGEXP '^[0-9]{4}-[0-9]{2}$'
            AND periode >= ? AND periode <= ?
        ORDER BY periode");
    $trendStmt->execute([$jenis, $kategori, $comparisonYearStart . '-01', $comparisonYearEnd . '-12']);
    $trendRows = $trendStmt->fetchAll();
    $comparisonMonthly = aggregate_comparison_months($comparisonYears, $trendRows);
    foreach ($comparisonYears as $year) {
        $comparisonValueMaximum = max(
            $comparisonValueMaximum,
            array_sum($comparisonMonthly[$year]['nilai'])
        );
        $comparisonVolumeMaximum = max(
            $comparisonVolumeMaximum,
            array_sum($comparisonMonthly[$year]['volume'])
        );
    }
}
$comparisonValueScale = comparison_chart_scale('value', $comparisonValueMaximum);
$comparisonVolumeScale = comparison_chart_scale('volume', $comparisonVolumeMaximum);

// Filter kalender: utamakan parameter URL jika ada, jika tidak gunakan setting tersimpan
if (isset($_GET['bln_awal']) || isset($_GET['thn_awal']) || isset($_GET['tahun_awal']) || isset($_GET['tgl_awal']) || isset($_GET['mode'])) {
    $cal = parse_calendar_filter('bulan', $_GET);
    $tglAwal = $cal['tgl_awal'];
    $tglAkhir = $cal['tgl_akhir'];
    $labelTahunPublik = $cal['label_tahun'];
} else {
    $tglAwal = $setting['tanggal_awal'] ?? null;
    $tglAkhir = $setting['tanggal_akhir'] ?? null;
    // Selalu hitung ulang dari rentang tanggal tersimpan agar selalu sinkron dengan bulan yang dipilih di Kelola Data
    $labelTahunPublik = format_label_tahun($tglAwal, $tglAkhir, '');
}

$labelTahunPublik = $comparisonPage
    ? ($compareMode ? $comparisonRangeLabel : 'BELUM ADA PERIODE DATA')
    : ($periodeA !== '' && $periodeB !== ''
        ? ($rentangPeriodeAwal === $rentangPeriodeAkhir
            ? (format_label_periode_kode($rentangPeriodeAwal) ?: $rentangPeriodeAwal)
            : (format_label_periode_kode($rentangPeriodeAwal) ?: $rentangPeriodeAwal)
                . ' - ' .
                (format_label_periode_kode($rentangPeriodeAkhir) ?: $rentangPeriodeAkhir))
        : 'BELUM ADA PERIODE DATA');

// 2. Query Data Published
$queryParams = [$jenis, $kategori];
$sql = "SELECT * FROM ekspor_komoditas WHERE jenis_kegiatan = ? AND kategori = ? AND is_published = 1";
if ($comparisonPage && $compareMode) {
    $sql .= " AND periode REGEXP '^[0-9]{4}-[0-9]{2}$' AND periode >= ? AND periode <= ?";
    $queryParams[] = $comparisonYearStart . '-01';
    $queryParams[] = $comparisonYearEnd . '-12';
} elseif (!$comparisonPage && $periodeA !== '' && $periodeB !== '') {
    $sql .= " AND periode REGEXP '^[0-9]{4}-[0-9]{2}$' AND periode >= ? AND periode <= ?";
    $queryParams[] = $rentangPeriodeAwal;
    $queryParams[] = $rentangPeriodeAkhir;
    $sql .= " AND EXISTS (
        SELECT 1 FROM ekspor_komoditas end_period
        WHERE end_period.jenis_kegiatan = ? AND end_period.kategori = ?
            AND end_period.periode = ? AND end_period.is_published = 1
        UNION ALL
        SELECT 1 FROM ekspor_nihil end_nihil
        WHERE end_nihil.jenis_kegiatan = ? AND end_nihil.kategori = ?
            AND end_nihil.periode = ?
    )";
    $queryParams[] = $jenis;
    $queryParams[] = $kategori;
    $queryParams[] = $rentangPeriodeAkhir;
    $queryParams[] = $jenis;
    $queryParams[] = $kategori;
    $queryParams[] = $rentangPeriodeAkhir;
} else {
    $sql .= " AND 1 = 0";
}
$kolomUrutanSekunder = $urutan === 'frekuensi' ? 'nilai_ekspor' : 'frekuensi';
$sql .= " ORDER BY {$urutan} DESC, {$kolomUrutanSekunder} DESC, nama_komoditas ASC";
$stmtData = $pdo->prepare($sql);
$stmtData->execute($queryParams);
$allMonthlyData = $stmtData->fetchAll();

$commodityComparisonData = [];
if (!$comparisonPage) {
    $itemComparisonStmt = $pdo->prepare(
        "SELECT periode, nama_komoditas, volume, satuan, frekuensi, nilai_ekspor, {$fieldTujuan} AS lokasi_tujuan
         FROM ekspor_komoditas
         WHERE jenis_kegiatan = ? AND kategori = ? AND is_published = 1
             AND periode >= ? AND periode <= ?
             AND periode REGEXP '^[0-9]{4}-(0[1-9]|1[0-2])$'
         ORDER BY periode"
    );
    $itemComparisonStmt->execute([
        $jenis,
        $kategori,
        $commodityComparisonStart . '-01',
        $commodityComparisonEnd . '-12'
    ]);
    foreach ($itemComparisonStmt->fetchAll(PDO::FETCH_ASSOC) as $comparisonRow) {
        $period = (string)$comparisonRow['periode'];
        if (!preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $period, $matches)
            || !in_array($matches[1], $commodityComparisonYears, true)) {
            continue;
        }
        $normalizedVolume = normalize_compatible_volume_unit(
            $comparisonRow['volume'] ?? 0,
            $comparisonRow['satuan'] ?? ''
        );
        $commodityName = normalize_commodity_group_name($comparisonRow['nama_komoditas'] ?? '');
        $commodityKey = strtolower(preg_replace('/\s+/', ' ', $commodityName));
        $unitKey = strtolower(preg_replace('/\s+/', ' ', $normalizedVolume['unit']));
        $selectionKey = hash('sha256', $commodityKey . "\0" . $unitKey);
        $year = $matches[1];
        $month = (int)$matches[2] - 1;
        if (!isset($commodityComparisonData[$selectionKey])) {
            $commodityComparisonData[$selectionKey] = [
                'name' => $commodityName,
                'unit' => $normalizedVolume['unit'],
                'frequency' => array_fill_keys($commodityComparisonYears, array_fill(0, 12, 0)),
                'volume' => array_fill_keys($commodityComparisonYears, array_fill(0, 12, 0.0)),
                'value' => array_fill_keys($commodityComparisonYears, array_fill(0, 12, 0.0)),
                'destinations' => array_fill_keys($commodityComparisonYears, []),
            ];
        }
        $commodityComparisonData[$selectionKey]['frequency'][$year][$month] += (int)($comparisonRow['frekuensi'] ?? 0);
        $commodityComparisonData[$selectionKey]['volume'][$year][$month] += $normalizedVolume['volume'];
        $commodityComparisonData[$selectionKey]['value'][$year][$month] += (float)($comparisonRow['nilai_ekspor'] ?? 0);
        $destinations = preg_split('/\s*(?:,|;|\/|\|)\s*/', (string)($comparisonRow['lokasi_tujuan'] ?? ''));
        foreach ($destinations as $destination) {
            $destination = trim($destination);
            if ($destination !== '') {
                $commodityComparisonData[$selectionKey]['destinations'][$year][strtolower($destination)] = true;
            }
        }
    }
    foreach ($commodityComparisonData as &$comparisonItem) {
        foreach ($commodityComparisonYears as $year) {
            $comparisonItem['destinations'][$year] = count($comparisonItem['destinations'][$year]);
        }
    }
    unset($comparisonItem);
}
$allData = $allMonthlyData;
if (!$comparisonPage) {
    $allData = aggregate_commodity_rows($allMonthlyData);
    usort($allData, static function ($left, $right) use ($urutan) {
        $primary = (float)$right[$urutan] <=> (float)$left[$urutan];
        if ($primary !== 0) {
            return $primary;
        }
        $secondaryColumn = $urutan === 'frekuensi' ? 'nilai_ekspor' : 'frekuensi';
        $secondary = (float)$right[$secondaryColumn] <=> (float)$left[$secondaryColumn];
        return $secondary !== 0 ? $secondary : strcasecmp($left['nama_komoditas'], $right['nama_komoditas']);
    });
}
$comparisonTopCommodities = [];
if ($comparisonPage && $compareMode && $topN > 0) {
    $comparisonTopCommodities = aggregate_comparison_commodities($comparisonYears, $allMonthlyData);
    $primaryMetric = $urutan === 'frekuensi' ? 'frequency' : 'value';
    $secondaryMetric = $primaryMetric === 'frequency' ? 'value' : 'frequency';
    usort($comparisonTopCommodities, static function ($left, $right) use ($comparisonYears, $primaryMetric, $secondaryMetric) {
        $leftPrimary = array_sum(array_intersect_key($left[$primaryMetric], array_flip($comparisonYears)));
        $rightPrimary = array_sum(array_intersect_key($right[$primaryMetric], array_flip($comparisonYears)));
        $primary = $rightPrimary <=> $leftPrimary;
        if ($primary !== 0) {
            return $primary;
        }
        $leftSecondary = array_sum(array_intersect_key($left[$secondaryMetric], array_flip($comparisonYears)));
        $rightSecondary = array_sum(array_intersect_key($right[$secondaryMetric], array_flip($comparisonYears)));
        $secondary = $rightSecondary <=> $leftSecondary;
        return $secondary !== 0 ? $secondary : strcasecmp($left['name'], $right['name']);
    });
    $comparisonTopCommodities = array_slice($comparisonTopCommodities, 0, $topN);
}
$comparisonTopValueMaximum = 0.0;
$comparisonTopVolumeMaximum = 0.0;
foreach ($comparisonTopCommodities as $commodity) {
    $comparisonTopValueMaximum = max($comparisonTopValueMaximum, ...array_values($commodity['value']));
    $comparisonTopVolumeMaximum = max($comparisonTopVolumeMaximum, ...array_values($commodity['volume']));
}
$comparisonTopValueScale = comparison_chart_scale('value', $comparisonTopValueMaximum);
$comparisonTopVolumeScale = comparison_chart_scale('volume', $comparisonTopVolumeMaximum);
$comparisonTopValueDivisor = $comparisonTopValueScale['divisor'];
$comparisonTopValueUnit = $comparisonTopValueScale['unit'];
$comparisonTopVolumeDivisor = $comparisonTopVolumeScale['divisor'];
$comparisonTopVolumeUnit = $comparisonTopVolumeScale['unit'];

// Batasi tampilan Top N, tetapi tetap gunakan seluruh dataset yang terpilih untuk agregat KPI.
$data = $allData;
if ($topN > 0 && count($data) > $topN) {
    $data = array_slice($data, 0, $topN);
}
// 3. Hitung Metrik dari seluruh data yang dipilih, bukan hanya baris yang ditampilkan
$totalNilai = (float)array_sum(array_column($allData, 'nilai_ekspor'));
$totalFrekuensi = (int)array_sum(array_column($allData, 'frekuensi'));
$summaryTotal = $urutan === 'frekuensi' ? $totalFrekuensi : $totalNilai;
$volumeByUnit = [];
foreach ($allData as $row) {
    $unit = trim((string)($row['satuan'] ?? '')) ?: 'Kilogram';
    $volumeByUnit[$unit] = ($volumeByUnit[$unit] ?? 0) + (float)$row['volume'];
}
arsort($volumeByUnit);
$primaryVolume = (float)(reset($volumeByUnit) ?: 0);
$primaryVolumeUnit = (string)(key($volumeByUnit) ?: 'Kilogram');
$secondaryVolumes = array_slice($volumeByUnit, 1, null, true);

$kpiNilai = format_kpi_nilai($totalNilai);

// Arah & Wilayah
$countryAliases = [
    'china' => 'China', 'tiongkok' => 'China',
    'hong kong' => 'Hong Kong', 'hongkong' => 'Hong Kong',
    'taiwan' => 'Taiwan',
    'singapura' => 'Singapura', 'singapore' => 'Singapura',
    'jepang' => 'Jepang', 'japan' => 'Jepang',
    'malaysia' => 'Malaysia',
    'vietnam' => 'Vietnam',
    'thailand' => 'Thailand',
    'india' => 'India',
    'korea selatan' => 'Korea Selatan', 'south korea' => 'Korea Selatan', 'korea' => 'Korea Selatan',
    'filipina' => 'Filipina', 'philippines' => 'Filipina', 'phillipina' => 'Filipina', 'philipina' => 'Filipina',
    'brunei' => 'Brunei', 'brunei darussalam' => 'Brunei',
    'amerika serikat' => 'Amerika Serikat', 'united states' => 'Amerika Serikat', 'usa' => 'Amerika Serikat', 'america' => 'Amerika Serikat',
    'kanada' => 'Kanada', 'canada' => 'Kanada',
    'australia' => 'Australia',
    'selandia baru' => 'Selandia Baru', 'new zealand' => 'Selandia Baru',
    'belanda' => 'Belanda', 'netherlands' => 'Belanda',
    'jerman' => 'Jerman', 'germany' => 'Jerman',
    'italia' => 'Italia', 'italy' => 'Italia',
    'prancis' => 'Prancis', 'france' => 'Prancis',
    'inggris' => 'Inggris', 'united kingdom' => 'Inggris',
    'spanyol' => 'Spanyol', 'spain' => 'Spanyol',
    'rusia' => 'Rusia', 'russia' => 'Rusia',
    'uni emirat arab' => 'Uni Emirat Arab', 'united arab emirates' => 'Uni Emirat Arab', 'uae' => 'Uni Emirat Arab',
    'arab saudi' => 'Arab Saudi', 'saudi arabia' => 'Arab Saudi',
    'qatar' => 'Qatar',
    'bangladesh' => 'Bangladesh', 'banglades' => 'Bangladesh',
    'turki' => 'Turki', 'turkey' => 'Turki',
    'mesir' => 'Mesir', 'egypt' => 'Mesir',
    'afrika selatan' => 'Afrika Selatan', 'south africa' => 'Afrika Selatan',
    'brasil' => 'Brasil', 'brazil' => 'Brasil',
    'chile' => 'Chile',
    'meksiko' => 'Meksiko', 'mexico' => 'Meksiko'
];

$normalizeCountryName = function ($name) use ($countryAliases) {
    $value = trim((string)$name);
    $value = preg_replace('/\s+/', ' ', $value);
    $value = preg_replace('/[;|\/]+/', ',', $value);
    $normalized = strtolower($value);
    foreach ($countryAliases as $alias => $canonical) {
        if ($normalized === strtolower($alias)) {
            return $canonical;
        }
    }
    $normalized = preg_replace('/[^a-z0-9 ,\-]/i', '', $normalized);
    $normalized = preg_replace('/\s+/', ' ', trim($normalized));
    return ucwords(strtolower($normalized));
};

$uniqueDest = [];
$destCounts = [];
$destCountsBySelection = [];
foreach ($allMonthlyData as $r) {
    $normalizedVolume = normalize_compatible_volume_unit($r['volume'], $r['satuan'] ?? '');
    $commodityKey = strtolower(preg_replace(
        '/\s+/',
        ' ',
        normalize_commodity_group_name($r['nama_komoditas'] ?? '')
    ));
    $unitKey = strtolower(preg_replace('/\s+/', ' ', $normalizedVolume['unit']));
    $selectionKey = hash('sha256', $commodityKey . "\0" . $unitKey);
    if (!empty($r[$fieldTujuan])) {
        $parts = preg_split('/\s*(?:,|;|\/|\|)\s*/', (string)$r[$fieldTujuan]);
        $validParts = array_values(array_filter($parts, fn($x) => trim((string)$x) !== ''));
        $rowDestinations = [];
        foreach ($validParts as $p) {
            $destinationName = $isDomestik
                ? preg_replace('/\s+/', ' ', trim((string)$p))
                : $normalizeCountryName($p);
            if ($destinationName === '') {
                continue;
            }
            $destinationKey = strtolower($destinationName);
            $uniqueDest[$destinationKey] = $destinationName;
            $rowDestinations[$destinationKey] = true;
        }
        foreach ($rowDestinations as $destinationKey => $_) {
            $destCounts[$destinationKey] = ($destCounts[$destinationKey] ?? 0) + 1;
            $destCountsBySelection[$selectionKey][$destinationKey] =
                ($destCountsBySelection[$selectionKey][$destinationKey] ?? 0) + 1;
        }
    }
}
$daftarDest = array_values($uniqueDest);
$jumlahWilayah = count($daftarDest);

// Subteks Wilayah
$countryFlagCodes = [
    'china' => 'cn', 'tiongkok' => 'cn', 'hong kong' => 'hk', 'taiwan' => 'tw',
    'sri lanka' => 'lk', 'pakistan' => 'pk', 'kazakhstan' => 'kz',
    'singapura' => 'sg', 'singapore' => 'sg', 'jepang' => 'jp', 'japan' => 'jp',
    'malaysia' => 'my', 'vietnam' => 'vn', 'thailand' => 'th', 'india' => 'in',
    'korea selatan' => 'kr', 'south korea' => 'kr', 'filipina' => 'ph',
        'philippines' => 'ph', 'phillipina' => 'ph', 'philipina' => 'ph', 'brunei' => 'bn', 'brunei darussalam' => 'bn',
    'amerika serikat' => 'us', 'united states' => 'us', 'usa' => 'us',
    'kanada' => 'ca', 'canada' => 'ca', 'australia' => 'au',
    'selandia baru' => 'nz', 'new zealand' => 'nz', 'belanda' => 'nl',
    'netherlands' => 'nl', 'jerman' => 'de', 'germany' => 'de',
    'italia' => 'it', 'italy' => 'it', 'prancis' => 'fr', 'france' => 'fr',
    'inggris' => 'gb', 'united kingdom' => 'gb', 'spanyol' => 'es', 'spain' => 'es',
    'rusia' => 'ru', 'russia' => 'ru', 'uni emirat arab' => 'ae', 'uni emirad arab' => 'ae',
    'united arab emirates' => 'ae', 'arab saudi' => 'sa', 'saudi arabia' => 'sa',
    'qatar' => 'qa', 'bangladesh' => 'bd', 'banglades' => 'bd',
    'turki' => 'tr', 'turkey' => 'tr', 'mesir' => 'eg',
    'egypt' => 'eg', 'afrika selatan' => 'za', 'south africa' => 'za',
    'brasil' => 'br', 'brazil' => 'br', 'chile' => 'cl', 'meksiko' => 'mx',
    'mexico' => 'mx', 'venezuela' => 've', 'argentina' => 'ar',
    'portugal' => 'pt', 'belgia' => 'be', 'belgium' => 'be',
    'kolombia' => 'co', 'colombia' => 'co', 'peru' => 'pe',
    'ecuador' => 'ec', 'panama' => 'pa',
    'new caledonia' => 'nc', 'papua nugini' => 'pg', 'papua new guinea' => 'pg'
];
$locationsByCommodity = [];
foreach ($destCountsBySelection as $selectionKey => $locations) {
    arsort($locations);
    $locationsByCommodity[$selectionKey] = array_map(
        static function ($name, $count) use ($isDomestik, $countryFlagCodes) {
            $flag = null;
            if (!$isDomestik) {
                foreach ($countryFlagCodes as $countryName => $countryCode) {
                    if (strtolower(trim($name)) === $countryName || strpos(strtolower(trim($name)), $countryName) !== false) {
                        $flag = $countryCode;
                        break;
                    }
                }
            }
            return ['name' => $name, 'count' => $count, 'flag' => $flag];
        },
        array_keys($locations),
        array_values($locations)
    );
}
arsort($destCounts);

// Labels
$labelKegiatan = get_label_kegiatan($jenis);
$labelKategori = ucfirst($kategori);
$labelArah = get_label_arah($jenis);
$labelArahUpper = $labelArah;
$labelSatuanWilayah = get_label_wilayah($jenis);
$summaryMetricLabel = $urutan === 'frekuensi' ? 'Frekuensi' : 'Nilai ' . $labelKegiatan;
$boardTitle = $comparisonPage
    ? 'Mode Grafik'
    : ($topN === 0
        ? 'KOMODITAS ' . strtoupper($labelKategori) . ' (SEMUA) - ' . strtoupper($labelKegiatan)
        : 'Top ' . $topN . ' Komoditas ' . $labelKategori . ' — ' . $labelKegiatan);

// Top Commodity Name
$topKomoditasName = 'Komoditas';
if (!empty($data)) {
    if ($kategori === 'ikan' && !empty($data[0]['nama_komoditas_lokal'])) {
        $topKomoditasName = $data[0]['nama_komoditas_lokal'];
    } else {
        $topKomoditasName = $data[0]['nama_komoditas'];
    }
}

// Chart Colors
$colors = ['#0f766e', '#2563eb', '#b45309', '#64748b', '#7c3aed'];
$summaryItems = [];
foreach ($data as $idx => $row) {
    $itemKey = $row['_selection_key'] ?? '';
    $summaryItems[] = [
        'key' => $itemKey,
        'name' => ($kategori === 'ikan' && !empty($row['nama_komoditas_lokal']))
            ? $row['nama_komoditas_lokal']
            : $row['nama_komoditas'],
        'value' => (float)$row[$urutan],
        'color' => $colors[$idx % count($colors)],
    ];
    if ($itemKey !== '' && !isset($commodityComparisonData[$itemKey])) {
        $commodityComparisonData[$itemKey] = [
            'name' => $row['nama_komoditas'],
            'unit' => $row['satuan'] ?? 'Tidak diketahui',
            'frequency' => array_fill_keys($commodityComparisonYears, array_fill(0, 12, 0)),
            'volume' => array_fill_keys($commodityComparisonYears, array_fill(0, 12, 0.0)),
            'value' => array_fill_keys($commodityComparisonYears, array_fill(0, 12, 0.0)),
            'destinations' => array_fill_keys($commodityComparisonYears, 0),
        ];
    }
}
$selectedCommodityChart = $commodityComparisonData[$requestedCommodityChartKey] ?? null;
$commodityYearlyValueMaximum = 0.0;
$commodityYearlyVolumeMaximum = 0.0;
if ($selectedCommodityChart) {
    foreach ($commodityComparisonYears as $year) {
        $commodityYearlyValueMaximum = max(
            $commodityYearlyValueMaximum,
            array_sum($selectedCommodityChart['value'][$year])
        );
        $commodityYearlyVolumeMaximum = max(
            $commodityYearlyVolumeMaximum,
            array_sum($selectedCommodityChart['volume'][$year])
        );
    }
}
$commodityValueChartScale = comparison_chart_scale('value', $commodityYearlyValueMaximum);
$commodityVolumeChartScale = comparison_chart_scale('volume', $commodityYearlyVolumeMaximum);
$commodityValueChartDivisor = $commodityValueChartScale['divisor'];
$commodityValueChartUnit = $commodityValueChartScale['unit'];
$commodityVolumeChartDivisor = $commodityVolumeChartScale['divisor'];
$commodityVolumeChartUnit = $commodityVolumeChartScale['unit'];
$hiddenItems = $topN > 0 ? array_slice($allData, $topN) : [];
if ($hiddenItems !== []) {
    $otherDestinationCounts = [];
    foreach ($hiddenItems as $row) {
        foreach ($locationsByCommodity[$row['_selection_key'] ?? ''] ?? [] as $location) {
            $locationKey = strtolower($location['name']);
            if (!isset($otherDestinationCounts[$locationKey])) {
                $otherDestinationCounts[$locationKey] = $location;
            } else {
                $otherDestinationCounts[$locationKey]['count'] += $location['count'];
            }
        }
    }
    uasort($otherDestinationCounts, static function ($left, $right) {
        return $right['count'] <=> $left['count'];
    });
    $locationsByCommodity['other'] = array_values($otherDestinationCounts);
    $summaryItems[] = [
        'key' => 'other',
        'name' => 'Lainnya',
        'value' => (float)array_sum(array_column($hiddenItems, $urutan)),
        'color' => '#94a3b8',
    ];
}


function formatVolumeOtomatis($volume, $satuan) {
    $volume = (float) $volume;
    $satuanAsli = trim((string) $satuan);
    $satuanLower = strtolower($satuanAsli);

    // Konversi Kg menjadi Ton jika mencapai 1.000 Kg
    if (
        in_array($satuanLower, ['kg', 'kilogram', 'kilograms'])
        && $volume >= 1000
    ) {
        $volumeTon = $volume / 1000;
        $tonDecimals = abs($volumeTon - round($volumeTon)) < 0.000001 ? 0 : 2;
        return [
            'angka' => format_angka($volumeTon, $tonDecimals),
            'satuan' => 'Ton'
        ];
    }

    return [
        'angka' => format_angka(
            $volume,
            fmod($volume, 1) == 0.0 ? 0 : 2
        ),
        'satuan' => $satuanAsli !== '' ? $satuanAsli : 'Kilogram'
    ];
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $commodityChartPage && $selectedCommodityChart
        ? 'Grafik ' . htmlspecialchars($selectedCommodityChart['name'], ENT_QUOTES, 'UTF-8')
        : $labelKegiatan . ' Komoditas Karantina ' . $labelKategori ?> - Balai Karantina Kalimantan Selatan</title>
    <link rel="stylesheet" href="<?= $assetPath ?>embed.css?v=<?= @filemtime(__DIR__ . '/embed.css') ?: time() ?>">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script>
    (() => {
        const key = 'boardFilterScroll';
        window.navigateBoardPeriod = function(changedPeriod) {
            const periodA = document.getElementById('boardPeriodeA');
            const periodB = document.getElementById('boardPeriodeB');
            if (!periodA || !periodB || !periodA.value || !periodB.value) return;
            if (changedPeriod === 'a') {
                periodB.value = periodA.value;
            }
            const params = new URLSearchParams(window.location.search);
            params.set('periode_a', periodA.value);
            params.set('periode_b', periodB.value);
            window.navigateBoardFilter(window.location.pathname + '?' + params.toString());
        };
        window.navigateBoardFilter = function(url) {
            try {
                sessionStorage.setItem(key, JSON.stringify({
                    path: window.location.pathname,
                    y: window.scrollY,
                    savedAt: Date.now()
                }));
            } catch (error) {
                console.warn('Posisi board tidak dapat disimpan.', error);
            }
            window.location.href = url;
        };
        window.navigateCommodityYearFilter = function(control) {
            const form = control.form;
            if (!form) return;
            const params = new URLSearchParams(new FormData(form));
            window.navigateBoardFilter(form.action + '?' + params.toString());
        };
        window.addEventListener('pageshow', () => {
            try {
                const saved = JSON.parse(sessionStorage.getItem(key) || 'null');
                sessionStorage.removeItem(key);
                if (saved && saved.path === window.location.pathname && Date.now() - saved.savedAt < 15000) {
                    requestAnimationFrame(() => window.scrollTo(0, saved.y));
                }
            } catch (error) {
                console.warn('Posisi board sebelumnya tidak dapat dipulihkan.', error);
            }
        });
    })();
    </script>
    <link rel="stylesheet"href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body>

<?php
$filterParams = [
    'top_n' => $topN,
    'urutkan' => $urutan,
    'periode_a' => $periodeA,
    'periode_b' => $periodeB
];
$boardFilterParams = array_merge(['jenis' => $jenis, 'kategori' => $kategori], $filterParams);
$activeFilterParams = $comparisonPage
    ? array_merge($filterParams, [
        'tahun_a' => $comparisonYearA,
        'tahun_b' => $comparisonYearB
    ])
    : $filterParams;
$comparisonFilterParams = array_merge(['jenis' => $jenis, 'kategori' => $kategori], $activeFilterParams);
$comparisonPageUrl = $assetPath . 'perbandingan.php?' . http_build_query($comparisonFilterParams);
$commodityChartPageUrl = $assetPath . '../index.php?' . http_build_query($boardFilterParams);
$urlParamsExtra = '&' . http_build_query($activeFilterParams);
$topFilterUrls = [];
foreach ([1, 3, 5, 10, 0] as $topOption) {
    $params = $comparisonPage ? $comparisonFilterParams : $boardFilterParams;
    $params['top_n'] = $topOption;
    $topFilterUrls[$topOption] = '?' . http_build_query($params);
}
$sortFilterUrls = [];
foreach (['nilai_ekspor', 'frekuensi'] as $sortOption) {
    $params = $comparisonPage ? $comparisonFilterParams : $boardFilterParams;
    $params['urutkan'] = $sortOption;
    $sortFilterUrls[$sortOption] = '?' . http_build_query($params);
}
$comparisonYearAUrls = [];
foreach ($comparisonYearOptions as $yearOption) {
    $params = $comparisonFilterParams;
    $params['tahun_a'] = $yearOption;
    $comparisonYearAUrls[$yearOption] = '?' . http_build_query($params);
}
$comparisonYearBUrls = [];
foreach ($comparisonYearOptions as $yearOption) {
    $params = $comparisonFilterParams;
    $params['tahun_b'] = $yearOption;
    $comparisonYearBUrls[$yearOption] = '?' . http_build_query($params);
}
?>

<!-- Top Bar -->
<header class="board-topbar">
    <div class="board-topbar-inner">
        <div class="header-left">
            <img src="<?= $assetPath ?>logo-barantin.png" alt="Logo Barantin" class="barantin-logo-img">
            <div class="header-unit-text">
                <span class="hut-karantina">Badan Karantina Indonesia</span>
                <span class="hut-kalsel">Balai Karantina Kalimantan Selatan</span>
            </div>
        </div>

        <?php if ($showControls): ?>
        <div class="board-topbar-actions">
            <a href="<?= $assetPath ?>../admin/index.php" class="board-login-btn">Login</a>
        </div>
        <?php endif; ?>
    </div>
</header>

<div class="board-print-header" aria-hidden="true">
    <img src="<?= $assetPath ?>logo-barantin.png" alt="">
    <div>
        <strong>Badan Karantina Indonesia — Balai Karantina Kalimantan Selatan</strong>
        <span><?= htmlspecialchars(($commodityChartPage
            ? 'Grafik Komoditas • ' . ($selectedCommodityChart['name'] ?? 'Tidak tersedia') . ' • ' . implode(' – ', $commodityComparisonYears)
            : ($comparisonPage ? 'Mode Grafik' : 'Board Publik') . ' • ' . $labelKategori . ' • ' . $labelKegiatan . ' • ' . str_replace(' - ', ' – ', $labelTahunPublik))) ?></span>
    </div>
</div>

<div class="board-container">

    <?php if ($commodityChartPage): ?>
        <section class="commodity-chart-page" aria-labelledby="commodityChartTitle">
            <section class="board-hero commodity-chart-hero">
                <img class="board-print-sigma-logo" src="<?= htmlspecialchars($assetPath . 'sigma-logo.png', ENT_QUOTES, 'UTF-8') ?>" alt="SIGMA — Sistem Infografis Komoditas Karantina">
                <h1 class="board-hero-title" id="commodityChartTitle">
                    Grafik <?= $selectedCommodityChart
                        ? htmlspecialchars($selectedCommodityChart['name'], ENT_QUOTES, 'UTF-8')
                        : 'Komoditas' ?>
                    — <?= htmlspecialchars($labelKegiatan, ENT_QUOTES, 'UTF-8') ?>
                </h1>
                <div class="board-periode-wrap">
                    <span class="board-periode-badge"><?= htmlspecialchars($commodityComparisonYears[0] . ' – ' . $commodityComparisonYears[1], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <form class="board-hero-controls commodity-year-controls" method="get" action="<?= htmlspecialchars($assetPath . '../index.php', ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="jenis" value="<?= htmlspecialchars($jenis, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="kategori" value="<?= htmlspecialchars($kategori, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="grafik_komoditas" value="<?= htmlspecialchars($requestedCommodityChartKey, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="top_n" value="<?= $topN ?>">
                    <input type="hidden" name="urutkan" value="<?= htmlspecialchars($urutan, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="periode_a" value="<?= htmlspecialchars($periodeA, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="periode_b" value="<?= htmlspecialchars($periodeB, ENT_QUOTES, 'UTF-8') ?>">
                    <label class="hero-select-field">
                        <span class="hero-filter-label">Tahun Awal</span>
                        <select name="grafik_tahun_a" aria-label="Pilih tahun awal grafik komoditas" onchange="navigateCommodityYearFilter(this)">
                            <?php foreach ($commodityComparisonYearOptions as $yearOption): ?>
                                <option value="<?= htmlspecialchars($yearOption, ENT_QUOTES, 'UTF-8') ?>" <?= $commodityComparisonYears[0] === $yearOption ? 'selected' : '' ?>><?= htmlspecialchars($yearOption, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="hero-select-field">
                        <span class="hero-filter-label">Tahun Akhir</span>
                        <select name="grafik_tahun_b" aria-label="Pilih tahun akhir grafik komoditas" onchange="navigateCommodityYearFilter(this)">
                            <?php foreach ($commodityComparisonYearOptions as $yearOption): ?>
                                <option value="<?= htmlspecialchars($yearOption, ENT_QUOTES, 'UTF-8') ?>" <?= $commodityComparisonYears[1] === $yearOption ? 'selected' : '' ?>><?= htmlspecialchars($yearOption, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <a href="<?= htmlspecialchars($commodityChartPageUrl, ENT_QUOTES, 'UTF-8') ?>" class="board-compare-btn">Kembali ke Board Publik</a>
                </form>
                <button class="board-download-btn" type="button" onclick="openPrintBoard()">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v7H6z"/></svg>
                    Cetak
                </button>
            </section>
            <?php if ($selectedCommodityChart): ?>
                <?php
                $commodityMetricCards = [
                    ['title' => 'Nilai Komoditas', 'class' => 'value', 'icon' => '<path d="M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2H4v2h1v11a3 3 0 003 3h8a3 3 0 003-3V8h1V6h-4zm-6-2h4v2h-4V4zm7 15a1 1 0 01-1 1H8a1 1 0 01-1-1V8h10v11z"/><path d="M9 10h2v2H9v1h2v1H9v1h3v-1h-1v-1h1a1 1 0 001-1v-1a1 1 0 00-1-1H9z"/>', 'values' => []],
                    ['title' => 'Volume (Netto)', 'class' => 'volume', 'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/>', 'values' => []],
                    ['title' => 'Frekuensi Sertifikasi', 'class' => 'frequency', 'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>', 'values' => []],
                ];
                foreach ($commodityComparisonYears as $year) {
                    $yearlyCommodityValue = array_sum($selectedCommodityChart['value'][$year]);
                    $valueYearScale = comparison_chart_scale('value', $yearlyCommodityValue);
                    $displayValue = $yearlyCommodityValue / $valueYearScale['divisor'];
                    $valueKpi = [
                        'angka' => 'Rp ' . format_angka(
                            $displayValue,
                            floor($displayValue) === $displayValue ? 0 : 2
                        ),
                        'satuan' => $valueYearScale['unit'],
                    ];
                    $volumeTotal = array_sum($selectedCommodityChart['volume'][$year]);
                    $commodityMetricCards[0]['values'][$year] = [
                        'value' => $valueKpi['angka'],
                        'unit' => $valueKpi['satuan'],
                    ];
                    $volumeYearScale = comparison_chart_scale('volume', $volumeTotal);
                    $displayVolume = $volumeTotal / $volumeYearScale['divisor'];
                    $commodityMetricCards[1]['values'][$year] = [
                        'value' => format_angka($displayVolume, floor($displayVolume) === $displayVolume ? 0 : 2),
                        'unit' => $volumeYearScale['unit'],
                    ];
                    $commodityMetricCards[2]['values'][$year] = [
                        'value' => format_angka(array_sum($selectedCommodityChart['frequency'][$year])),
                        'unit' => 'kali',
                    ];
                }
                ?>
                <section class="commodity-summary-grid" aria-label="Ringkasan tahunan komoditas">
                    <?php foreach ($commodityMetricCards as $metricCard): ?>
                        <?php
                        $kpiColor = match ($metricCard['class']) {
                            'value' => 'blue',
                            'volume' => 'teal',
                            'frequency' => 'lime',
                            default => 'orange',
                        };
                        ?>
                        <article class="kpi-card-canva commodity-summary-card commodity-summary-card--<?= htmlspecialchars($metricCard['class'], ENT_QUOTES, 'UTF-8') ?>">
                            <span class="kpi-icon-circle <?= $kpiColor ?>" aria-hidden="true">
                                <svg width="70" height="70" viewBox="0 0 24 24" fill="<?= $metricCard['class'] === 'value' ? 'currentColor' : 'none' ?>" <?= $metricCard['class'] === 'value' ? '' : 'stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"' ?>><?= $metricCard['icon'] ?></svg>
                            </span>
                            <div class="kpi-content-canva commodity-summary-content">
                                <h2 class="kpi-title-canva"><?= htmlspecialchars($metricCard['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                                <div class="commodity-summary-years">
                                    <?php foreach ($commodityComparisonYears as $year): ?>
                                        <div class="commodity-summary-year">
                                            <span class="commodity-summary-year-label commodity-summary-year-label--<?= $year === $commodityComparisonYears[0] ? 'previous' : 'latest' ?>"><?= htmlspecialchars($year, ENT_QUOTES, 'UTF-8') ?></span>
                                            <strong class="kpi-number-canva <?= $kpiColor ?>"><?= htmlspecialchars($metricCard['values'][$year]['value'], ENT_QUOTES, 'UTF-8') ?></strong>
                                            <?php if ($metricCard['values'][$year]['unit'] !== ''): ?>
                                                <span class="kpi-unit-canva <?= $kpiColor ?> commodity-summary-unit"><?= htmlspecialchars($metricCard['values'][$year]['unit'], ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </section>
                <div class="commodity-chart-grid">
                    <div class="commodity-chart-card">
                        <div class="commodity-chart-card-header">
                            <h2>Frekuensi (kali)</h2>
                            <button type="button" class="commodity-chart-download" data-download-chart="commodityFrequencyChart" data-download-metric="frekuensi" data-download-title="Frekuensi Sertifikasi (kali)">Unduh PNG</button>
                        </div>
                        <div class="commodity-chart-canvas"><canvas id="commodityFrequencyChart"></canvas></div>
                    </div>
                    <div class="commodity-chart-card">
                        <div class="commodity-chart-card-header">
                            <h2>Volume (<?= htmlspecialchars($commodityVolumeChartUnit, ENT_QUOTES, 'UTF-8') ?>)</h2>
                            <button type="button" class="commodity-chart-download" data-download-chart="commodityVolumeChart" data-download-metric="volume" data-download-title="Volume (<?= htmlspecialchars($commodityVolumeChartUnit, ENT_QUOTES, 'UTF-8') ?>)">Unduh PNG</button>
                        </div>
                        <div class="commodity-chart-canvas"><canvas id="commodityVolumeChart"></canvas></div>
                    </div>
                    <div class="commodity-chart-card">
                        <div class="commodity-chart-card-header">
                            <h2>Nilai Komoditas (<?= htmlspecialchars($commodityValueChartUnit, ENT_QUOTES, 'UTF-8') ?> Rp)</h2>
                            <button type="button" class="commodity-chart-download" data-download-chart="commodityValueChart" data-download-metric="nilai" data-download-title="Nilai Komoditas (<?= htmlspecialchars($commodityValueChartUnit, ENT_QUOTES, 'UTF-8') ?> Rp)">Unduh PNG</button>
                        </div>
                        <div class="commodity-chart-canvas"><canvas id="commodityValueChart"></canvas></div>
                    </div>
                </div>
                <script>
                const commodityComparison = <?= json_encode($selectedCommodityChart, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                const commodityComparisonYears = <?= json_encode($commodityComparisonYears) ?>;
                const commodityChartName = <?= json_encode($selectedCommodityChart['name'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                const commodityValueChartDivisor = <?= $commodityValueChartDivisor ?>;
                const commodityValueChartUnit = <?= json_encode($commodityValueChartUnit) ?>;
                const commodityVolumeChartDivisor = <?= $commodityVolumeChartDivisor ?>;
                const commodityVolumeChartUnit = <?= json_encode($commodityVolumeChartUnit) ?>;
                const monthLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                const datasetsFor = function(metric) {
                    return commodityComparisonYears.map(function(year, index) {
                        const color = index === 0 ? '#dc2626' : '#2563eb';
                        const divisor = metric === 'value'
                            ? commodityValueChartDivisor
                            : (metric === 'volume' ? commodityVolumeChartDivisor : 1);
                        return {
                            label: year,
                            data: commodityComparison[metric][year].map(function(value) {
                                return value / divisor;
                            }),
                            borderColor: color,
                            backgroundColor: color,
                            tension: 0.25
                        };
                    });
                };
                const optionsFor = function(metric) {
                    const axisUnit = metric === 'value'
                        ? commodityValueChartUnit + ' Rp'
                        : (metric === 'volume' ? commodityVolumeChartUnit : 'kali');
                    return {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { intersect: false, mode: 'index' },
                        plugins: {
                            legend: { position: 'bottom' },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        const year = context.dataset.label;
                                        const rawValue = Number(commodityComparison[metric][year][context.dataIndex] || 0);
                                        if (metric === 'value' || metric === 'volume') {
                                            const yearTotal = commodityComparison[metric][year].reduce(function(total, value) {
                                                return total + Number(value || 0);
                                            }, 0);
                                            const divisor = metric === 'value'
                                                ? (yearTotal >= 1000000000 ? 1000000000 : 1000000)
                                                : (yearTotal >= 1000 ? 1000 : 1);
                                            const unit = metric === 'value'
                                                ? (yearTotal >= 1000000000 ? 'Miliar Rp' : 'Juta Rp')
                                                : (yearTotal >= 1000 ? 'Ton' : 'kg');
                                            return year + ': ' + (metric === 'value' ? 'Rp ' : '')
                                                + (rawValue / divisor).toLocaleString('id-ID', { maximumFractionDigits: 2 })
                                                + ' ' + unit;
                                        }
                                        return year + ': ' + Number(context.raw).toLocaleString('id-ID');
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                title: { display: true, text: axisUnit },
                                ticks: {
                                    callback: metric === 'value'
                                        ? function(value) {
                                            return 'Rp ' + Number(value).toLocaleString('id-ID', {
                                                maximumFractionDigits: 2
                                            });
                                        }
                                        : function(value) { return Number(value).toLocaleString('id-ID'); }
                                }
                            }
                        }
                    };
                };
                [
                    ['commodityFrequencyChart', 'frequency'],
                    ['commodityVolumeChart', 'volume'],
                    ['commodityValueChart', 'value']
                ].forEach(function(chartConfig) {
                    new Chart(document.getElementById(chartConfig[0]), {
                        type: 'line',
                        data: { labels: monthLabels, datasets: datasetsFor(chartConfig[1]) },
                        options: optionsFor(chartConfig[1])
                    });
                });
                document.querySelectorAll('.commodity-chart-download').forEach(function(button) {
                    button.addEventListener('click', function() {
                        const canvas = document.getElementById(this.dataset.downloadChart);
                        const metric = this.dataset.downloadMetric;
                        const exportCanvas = document.createElement('canvas');
                        const scale = canvas.width / Math.max(canvas.clientWidth, 1);
                        const headerHeight = Math.round(68 * scale);
                        exportCanvas.width = canvas.width;
                        exportCanvas.height = canvas.height + headerHeight;
                        const context = exportCanvas.getContext('2d');
                        if (!context) {
                            console.error('Kanvas ekspor grafik tidak dapat dibuat.');
                            return;
                        }
                        context.fillStyle = '#ffffff';
                        context.fillRect(0, 0, exportCanvas.width, exportCanvas.height);
                        context.fillStyle = '#17365d';
                        context.font = '700 ' + Math.round(18 * scale) + 'px Arial, sans-serif';
                        context.textBaseline = 'top';
                        context.fillText(this.dataset.downloadTitle, 20 * scale, 12 * scale);
                        context.fillStyle = '#52606d';
                        context.font = '400 ' + Math.round(13 * scale) + 'px Arial, sans-serif';
                        context.fillText(
                            commodityChartName + ' | ' + <?= json_encode($labelKegiatan, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> + ' | ' + commodityComparisonYears.join(' – '),
                            20 * scale,
                            39 * scale
                        );
                        context.drawImage(canvas, 0, headerHeight);
                        const safeName = commodityChartName.normalize('NFKD')
                            .replace(/[\u0300-\u036f]/g, '')
                            .replace(/[^a-zA-Z0-9]+/g, '-')
                            .replace(/^-|-$/g, '')
                            .toLowerCase();
                        exportCanvas.toBlob(function(blob) {
                            if (!blob) {
                                console.error('Grafik gagal dikonversi menjadi PNG.');
                                return;
                            }
                            const url = URL.createObjectURL(blob);
                            const link = document.createElement('a');
                            link.href = url;
                            link.download = safeName + '-' + metric + '-' + commodityComparisonYears.join('-') + '.png';
                            link.click();
                            window.setTimeout(function() { URL.revokeObjectURL(url); }, 1000);
                        }, 'image/png');
                    });
                });
                </script>
            <?php else: ?>
                <div class="commodity-chart-unavailable">
                    <h2>Grafik tidak tersedia</h2>
                    <p>Data komoditas tidak ditemukan atau belum tersedia untuk perbandingan <?= htmlspecialchars(implode(' dan ', $commodityComparisonYears), ENT_QUOTES, 'UTF-8') ?>.</p>
                </div>
            <?php endif; ?>
        </section>
    <?php else: ?>
    <!-- Hero -->
    <section class="board-hero">
        <img class="board-print-sigma-logo" src="<?= htmlspecialchars($assetPath . 'sigma-logo.png', ENT_QUOTES, 'UTF-8') ?>" alt="SIGMA — Sistem Infografis Komoditas Karantina">
        <h1 class="board-hero-title"><?= htmlspecialchars($boardTitle, ENT_QUOTES, 'UTF-8') ?></h1>

        <div class="board-periode-wrap">
            <span class="board-periode-badge"><?= htmlspecialchars(str_replace(' - ', ' – ', $labelTahunPublik)) ?></span>
                <button class="board-download-btn" type="button" onclick="openPrintBoard()">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v7H6z"/></svg>
                Cetak
                </button>
        </div>

        <?php if ($showControls): ?>
        <div class="board-hero-controls">
            <label class="hero-select-field">
                <span class="hero-filter-label">Lalu Lintas</span>
                <select name="jenis" id="selectJenis" onchange="navigateBoardFilter(this.value)" aria-label="Pilih lalu lintas">
                    <option value="?jenis=domestik_masuk&kategori=<?= $kategori ?><?= $urlParamsExtra ?>" <?= $jenis === 'domestik_masuk' ? 'selected' : '' ?>>Domestik Masuk</option>
                    <option value="?jenis=domestik_keluar&kategori=<?= $kategori ?><?= $urlParamsExtra ?>" <?= $jenis === 'domestik_keluar' ? 'selected' : '' ?>>Domestik Keluar</option>
                    <option value="?jenis=ekspor&kategori=<?= $kategori ?><?= $urlParamsExtra ?>" <?= $jenis === 'ekspor' ? 'selected' : '' ?>>Ekspor</option>
                    <option value="?jenis=impor&kategori=<?= $kategori ?><?= $urlParamsExtra ?>" <?= $jenis === 'impor' ? 'selected' : '' ?>>Impor</option>
                </select>
            </label>

            <label class="hero-select-field">
                <span class="hero-filter-label">Komoditas</span>
                <select name="kategori" id="selectKategori" onchange="navigateBoardFilter(this.value)" aria-label="Pilih komoditas">
                    <option value="?jenis=<?= $jenis ?>&kategori=hewan<?= $urlParamsExtra ?>" <?= $kategori === 'hewan' ? 'selected' : '' ?>>Hewan</option>
                    <option value="?jenis=<?= $jenis ?>&kategori=ikan<?= $urlParamsExtra ?>" <?= $kategori === 'ikan' ? 'selected' : '' ?>>Ikan</option>
                    <option value="?jenis=<?= $jenis ?>&kategori=tumbuhan<?= $urlParamsExtra ?>" <?= $kategori === 'tumbuhan' ? 'selected' : '' ?>>Tumbuhan</option>
                </select>
            </label>

            <?php if ($comparisonPage): ?>
                <label class="hero-select-field">
                    <span class="hero-filter-label">Tahun Awal</span>
                    <select name="tahun_a" aria-label="Pilih tahun awal grafik" onchange="navigateBoardFilter(this.value)">
                        <?php foreach ($comparisonYearOptions as $yearOption): ?>
                            <option value="<?= htmlspecialchars($comparisonYearAUrls[$yearOption], ENT_QUOTES, 'UTF-8') ?>" <?= $comparisonYearA === $yearOption ? 'selected' : '' ?>><?= htmlspecialchars($yearOption) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label class="hero-select-field">
                    <span class="hero-filter-label">Tahun Akhir</span>
                    <select name="tahun_b" aria-label="Pilih tahun akhir grafik" onchange="navigateBoardFilter(this.value)">
                        <?php foreach ($comparisonYearOptions as $yearOption): ?>
                            <option value="<?= htmlspecialchars($comparisonYearBUrls[$yearOption], ENT_QUOTES, 'UTF-8') ?>" <?= $comparisonYearB === $yearOption ? 'selected' : '' ?>><?= htmlspecialchars($yearOption) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            <?php else: ?>
                <div class="board-period-fields">
                    <label class="hero-select-field">
                        <span class="hero-filter-label">Periode A</span>
                        <input type="month" id="boardPeriodeA" value="<?= htmlspecialchars($periodeA) ?>" min="<?= htmlspecialchars($periodInputOptions[0] ?? '') ?>" max="<?= htmlspecialchars($periodInputOptions[count($periodInputOptions) - 1] ?? '') ?>" aria-label="Pilih bulan dan tahun periode A" onchange="navigateBoardPeriod('a')">
                    </label>

                    <label class="hero-select-field">
                        <span class="hero-filter-label">Periode B</span>
                        <input type="month" id="boardPeriodeB" value="<?= htmlspecialchars($periodeB) ?>" min="<?= htmlspecialchars($periodInputOptions[0] ?? '') ?>" max="<?= htmlspecialchars($periodInputOptions[count($periodInputOptions) - 1] ?? '') ?>" aria-label="Pilih bulan dan tahun periode B" onchange="navigateBoardPeriod('b')">
                    </label>
                </div>
            <?php endif; ?>

            <?php if (!$comparisonPage): ?>
                <label class="hero-select-field">
                    <span class="hero-filter-label">Tampilkan</span>
                    <select name="top_n" aria-label="Jumlah komoditas" onchange="navigateBoardFilter(this.value)">
                        <option value="<?= htmlspecialchars($topFilterUrls[1], ENT_QUOTES, 'UTF-8') ?>" <?= $topN === 1 ? 'selected' : '' ?>>Top 1</option>
                        <option value="<?= htmlspecialchars($topFilterUrls[3], ENT_QUOTES, 'UTF-8') ?>" <?= $topN === 3 ? 'selected' : '' ?>>Top 3</option>
                        <option value="<?= htmlspecialchars($topFilterUrls[5], ENT_QUOTES, 'UTF-8') ?>" <?= $topN === 5 ? 'selected' : '' ?>>Top 5</option>
                        <option value="<?= htmlspecialchars($topFilterUrls[10], ENT_QUOTES, 'UTF-8') ?>" <?= $topN === 10 ? 'selected' : '' ?>>Top 10</option>
                        <option value="<?= htmlspecialchars($topFilterUrls[0], ENT_QUOTES, 'UTF-8') ?>" <?= $topN === 0 ? 'selected' : '' ?>>Semua Data</option>
                    </select>
                </label>

                <div class="board-sort-mode">
                <label class="hero-select-field">
                    <span class="hero-filter-label">Urutkan</span>
                    <select name="urutkan" aria-label="Urutkan komoditas" onchange="navigateBoardFilter(this.value)">
                        <option value="<?= htmlspecialchars($sortFilterUrls['nilai_ekspor'], ENT_QUOTES, 'UTF-8') ?>" <?= $urutan === 'nilai_ekspor' ? 'selected' : '' ?>>Nilai Barang</option>
                        <option value="<?= htmlspecialchars($sortFilterUrls['frekuensi'], ENT_QUOTES, 'UTF-8') ?>" <?= $urutan === 'frekuensi' ? 'selected' : '' ?>>Frekuensi</option>
                    </select>
                </label>
                <a
                    href="<?= htmlspecialchars($comparisonPageUrl, ENT_QUOTES, 'UTF-8') ?>"
                    class="board-compare-btn"
                    aria-label="Buka Mode Grafik"
                >Mode Grafik</a>
                </div>
            <?php else: ?>
                <label class="hero-select-field">
                    <span class="hero-filter-label">Tampilkan</span>
                    <select name="top_n" aria-label="Jumlah komoditas" onchange="navigateBoardFilter(this.value)">
                        <option value="<?= htmlspecialchars($topFilterUrls[1], ENT_QUOTES, 'UTF-8') ?>" <?= $topN === 1 ? 'selected' : '' ?>>Top 1</option>
                        <option value="<?= htmlspecialchars($topFilterUrls[3], ENT_QUOTES, 'UTF-8') ?>" <?= $topN === 3 ? 'selected' : '' ?>>Top 3</option>
                        <option value="<?= htmlspecialchars($topFilterUrls[5], ENT_QUOTES, 'UTF-8') ?>" <?= $topN === 5 ? 'selected' : '' ?>>Top 5</option>
                        <option value="<?= htmlspecialchars($topFilterUrls[10], ENT_QUOTES, 'UTF-8') ?>" <?= $topN === 10 ? 'selected' : '' ?>>Top 10</option>
                        <option value="<?= htmlspecialchars($topFilterUrls[0], ENT_QUOTES, 'UTF-8') ?>" <?= $topN === 0 ? 'selected' : '' ?>>Semua Data</option>
                    </select>
                </label>
                <a
                    href="<?= htmlspecialchars($assetPath . '../index.php?' . http_build_query($boardFilterParams), ENT_QUOTES, 'UTF-8') ?>"
                    class="board-compare-btn"
                    aria-label="Kembali ke ringkasan Board Publik"
                >Kembali ke Ringkasan</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </section>

    <?php if ($comparisonPage && $compareMode): ?>
        <section class="board-comparison" aria-label="Perbandingan periode">
            <div class="board-comparison-chart">
                <h2><?= $topN > 0 ? 'Perbandingan Tahunan Top ' . (int)$topN . ' Komoditas' : 'Grafik Perbandingan Bulanan' ?></h2>
                <p><?= htmlspecialchars($comparisonRangeLabel) ?></p>
                <?php if ($topN > 0): ?>
                    <?php if (empty($comparisonTopCommodities)): ?>
                        <div class="board-empty-state">
                            <h3>Grafik Tidak Tersedia</h3>
                            <p>Belum ada komoditas terpublikasi untuk rentang tahun yang dipilih.</p>
                        </div>
                    <?php else: ?>
                        <div class="comparison-top-chart-grid">
                            <div class="commodity-chart-card">
                                <div class="commodity-chart-card-header">
                                    <div>
                                        <h2>Frekuensi</h2>
                                        <p class="comparison-top-chart-subtitle">Satuan: kali</p>
                                    </div>
                                    <button type="button" class="commodity-chart-download top-chart-download" data-download-chart="topComparisonFrequencyChart" data-download-metric="frekuensi" data-download-title="Frekuensi (kali)">Unduh PNG</button>
                                </div>
                                <div class="comparison-top-chart-canvas"><canvas id="topComparisonFrequencyChart"></canvas></div>
                            </div>
                            <div class="commodity-chart-card">
                                <div class="commodity-chart-card-header">
                                    <div>
                                        <h2>Volume</h2>
                                        <p class="comparison-top-chart-subtitle">Satuan: <?= htmlspecialchars($comparisonTopVolumeUnit, ENT_QUOTES, 'UTF-8') ?></p>
                                    </div>
                                    <button type="button" class="commodity-chart-download top-chart-download" data-download-chart="topComparisonVolumeChart" data-download-metric="volume" data-download-title="Volume (<?= htmlspecialchars($comparisonTopVolumeUnit, ENT_QUOTES, 'UTF-8') ?>)">Unduh PNG</button>
                                </div>
                                <div class="comparison-top-chart-canvas"><canvas id="topComparisonVolumeChart"></canvas></div>
                            </div>
                            <div class="commodity-chart-card">
                                <div class="commodity-chart-card-header">
                                    <div>
                                        <h2>Nilai Komoditas</h2>
                                        <p class="comparison-top-chart-subtitle">Satuan: <?= htmlspecialchars($comparisonTopValueUnit, ENT_QUOTES, 'UTF-8') ?> Rp</p>
                                    </div>
                                    <button type="button" class="commodity-chart-download top-chart-download" data-download-chart="topComparisonValueChart" data-download-metric="nilai" data-download-title="Nilai Komoditas (<?= htmlspecialchars($comparisonTopValueUnit, ENT_QUOTES, 'UTF-8') ?> Rp)">Unduh PNG</button>
                                </div>
                                <div class="comparison-top-chart-canvas"><canvas id="topComparisonValueChart"></canvas></div>
                            </div>
                        </div>
                        <script>
                        const annualTopItems = <?= json_encode($comparisonTopCommodities, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                        const annualTopYears = <?= json_encode($comparisonYears) ?>;
                        const annualTopValueDivisor = <?= $comparisonTopValueDivisor ?>;
                        const annualTopValueUnit = <?= json_encode($comparisonTopValueUnit) ?>;
                        const annualTopVolumeDivisor = <?= $comparisonTopVolumeDivisor ?>;
                        const annualTopVolumeUnit = <?= json_encode($comparisonTopVolumeUnit) ?>;
                        const annualTopLatestYear = annualTopYears[annualTopYears.length - 1];
                        const annualTopPreviousYear = annualTopYears[annualTopYears.length - 2];
                        const logSuperscriptDigits = { '-': '⁻', '0': '⁰', '1': '¹', '2': '²', '3': '³', '4': '⁴', '5': '⁵', '6': '⁶', '7': '⁷', '8': '⁸', '9': '⁹' };
                        [
                            ['topComparisonFrequencyChart', 'frequency', 1],
                            ['topComparisonVolumeChart', 'volume', annualTopVolumeDivisor],
                            ['topComparisonValueChart', 'value', annualTopValueDivisor]
                        ].forEach(function(chartConfig) {
                            const metric = chartConfig[1];
                            const divisor = chartConfig[2];
                            const hasPositiveValues = annualTopItems.some(function(item) {
                                return annualTopYears.some(function(year) {
                                    return Number(item[metric][year] || 0) > 0;
                                });
                            });
                            if (!hasPositiveValues) {
                                const canvas = document.getElementById(chartConfig[0]);
                                canvas.parentElement.innerHTML = '<p class="comparison-top-chart-empty">Tidak ada nilai positif untuk ditampilkan pada skala logaritmik.</p>';
                                const downloadButton = document.querySelector('.top-chart-download[data-download-chart="' + chartConfig[0] + '"]');
                                if (downloadButton) downloadButton.hidden = true;
                                return;
                            }
                            new Chart(document.getElementById(chartConfig[0]), {
                                type: 'bar',
                                data: {
                                    labels: annualTopItems.map(function(item) {
                                        const name = item.local_name || item.name;
                                        return name;
                                    }),
                                    datasets: annualTopYears.map(function(year) {
                                        const color = year === annualTopLatestYear
                                            ? '#2563eb'
                                            : (year === annualTopPreviousYear ? '#dc2626' : '#94a3b8');
                                        return {
                                            label: year,
                                            data: annualTopItems.map(function(item) {
                                                const value = Number(item[metric][year] || 0);
                                                return value > 0 ? value / divisor : null;
                                            }),
                                            backgroundColor: color,
                                            borderColor: color
                                        };
                                    })
                                },
                                plugins: [{
                                    id: 'topComparisonValueLabels',
                                    afterDatasetsDraw: function(chart) {
                                        const context = chart.ctx;
                                        context.save();
                                        context.font = '600 10px Inter, Arial, sans-serif';
                                        context.fillStyle = '#334155';
                                        context.textAlign = 'left';
                                        context.textBaseline = 'middle';
                                        chart.data.datasets.forEach(function(dataset, datasetIndex) {
                                            const meta = chart.getDatasetMeta(datasetIndex);
                                            meta.data.forEach(function(bar, dataIndex) {
                                                const chartValue = dataset.data[dataIndex];
                                                if (chartValue === null || chartValue === undefined) return;
                                                const year = dataset.label;
                                                const rawValue = Number(annualTopItems[dataIndex][metric][year] || 0);
                                                const divisor = metric === 'value'
                                                    ? (rawValue >= 1000000000 ? 1000000000 : 1000000)
                                                    : (metric === 'volume' ? (rawValue >= 1000 ? 1000 : 1) : 1);
                                                const unit = metric === 'value'
                                                    ? (rawValue >= 1000000000 ? ' M' : ' Juta')
                                                    : (metric === 'volume' ? (rawValue >= 1000 ? ' Ton' : ' kg') : '');
                                                const label = (rawValue / divisor).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + unit;
                                                context.save();
                                                context.translate(bar.x, Math.max(14, bar.y - 5));
                                                context.rotate(-Math.PI / 2);
                                                context.fillText(label, 0, 0);
                                                context.restore();
                                            });
                                        });
                                        context.restore();
                                    }
                                }],
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    layout: { padding: { top: 46, right: 12, bottom: 8 } },
                                    plugins: {
                                        legend: { position: 'top', align: 'end' },
                                        tooltip: {
                                            callbacks: {
                                                title: function(items) {
                                                    const item = annualTopItems[items[0].dataIndex];
                                                    return item.local_name || item.name;
                                                },
                                                label: function(context) {
                                                    const item = annualTopItems[context.dataIndex];
                                                    const year = context.dataset.label;
                                                    const rawValue = Number(item[metric][year] || 0);
                                                    const divisor = metric === 'value'
                                                        ? (rawValue >= 1000000000 ? 1000000000 : 1000000)
                                                        : (metric === 'volume' ? (rawValue >= 1000 ? 1000 : 1) : 1);
                                                    const unit = metric === 'value'
                                                        ? (rawValue >= 1000000000 ? ' Miliar' : ' Juta')
                                                        : (metric === 'volume' ? (rawValue >= 1000 ? ' Ton' : ' kg') : ' kali');
                                                    const amount = (rawValue / divisor).toLocaleString('id-ID', { maximumFractionDigits: 2 });
                                                    return context.dataset.label + ': ' + (metric === 'value' ? 'Rp ' : '') + amount + unit;
                                                }
                                            }
                                        }
                                    },
                                    scales: {
                                        x: {
                                            ticks: {
                                                minRotation: 45,
                                                maxRotation: 45,
                                                autoSkip: false,
                                                align: 'end'
                                            }
                                        },
                                        y: {
                                            type: 'logarithmic',
                                            title: {
                                                display: true,
                                                text: metric === 'value'
                                                    ? 'Nilai (' + annualTopValueUnit + ' Rp)'
                                                    : (metric === 'frequency'
                                                        ? 'Frekuensi (kali)'
                                                        : 'Volume (' + annualTopVolumeUnit + ')')
                                            },
                                            grid: { color: '#dbe3ee', borderDash: [3, 3] },
                                            ticks: {
                                                callback: function(value) {
                                                    const exponent = Math.log10(Number(value));
                                                    const roundedExponent = Math.round(exponent);
                                                    if (Math.abs(exponent - roundedExponent) > 0.000001) return '';
                                                    return '10' + String(roundedExponent).split('').map(digit => logSuperscriptDigits[digit]).join('');
                                                }
                                            }
                                        }
                                    }
                                }
                            });
                        });
                        document.querySelectorAll('.top-chart-download').forEach(function(button) {
                            button.addEventListener('click', function() {
                                const canvas = document.getElementById(this.dataset.downloadChart);
                                const exportCanvas = document.createElement('canvas');
                                const scale = canvas.width / Math.max(canvas.clientWidth, 1);
                                const headerHeight = Math.round(68 * scale);
                                exportCanvas.width = canvas.width;
                                exportCanvas.height = canvas.height + headerHeight;
                                const context = exportCanvas.getContext('2d');
                                if (!context) {
                                    console.error('Kanvas ekspor grafik tidak dapat dibuat.');
                                    return;
                                }
                                context.fillStyle = '#ffffff';
                                context.fillRect(0, 0, exportCanvas.width, exportCanvas.height);
                                context.fillStyle = '#17365d';
                                context.font = '700 ' + Math.round(18 * scale) + 'px Arial, sans-serif';
                                context.textBaseline = 'top';
                                context.fillText(this.dataset.downloadTitle, 20 * scale, 12 * scale);
                                context.fillStyle = '#52606d';
                                context.font = '400 ' + Math.round(13 * scale) + 'px Arial, sans-serif';
                                context.fillText(
                                    'Top ' + <?= (int)$topN ?> + ' | ' + <?= json_encode($labelKegiatan, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> + ' | ' + annualTopYears.join(' – '),
                                    20 * scale,
                                    39 * scale
                                );
                                context.drawImage(canvas, 0, headerHeight);
                                exportCanvas.toBlob(function(blob) {
                                    if (!blob) {
                                        console.error('Grafik gagal dikonversi menjadi PNG.');
                                        return;
                                    }
                                    const url = URL.createObjectURL(blob);
                                    const link = document.createElement('a');
                                    link.href = url;
                                    link.download = 'top-<?= (int)$topN ?>-' + button.dataset.downloadMetric + '-' + annualTopYears.join('-') + '.png';
                                    link.click();
                                    window.setTimeout(function() { URL.revokeObjectURL(url); }, 1000);
                                }, 'image/png');
                            });
                        });
                        </script>
                    <?php endif; ?>
                <?php else: ?>
                <div class="comparison-chart-grid">
                    <div class="comparison-chart-card"><span>Nilai <?= htmlspecialchars($labelKegiatan) ?> (<?= htmlspecialchars($comparisonValueScale['unit'], ENT_QUOTES, 'UTF-8') ?> Rp)</span><div class="comparison-chart-canvas"><canvas id="comparisonChartNilai"></canvas></div></div>
                    <div class="comparison-chart-card"><span>Volume (<?= htmlspecialchars($comparisonVolumeScale['unit'], ENT_QUOTES, 'UTF-8') ?>)</span><div class="comparison-chart-canvas"><canvas id="comparisonChartVolume"></canvas></div></div>
                    <div class="comparison-chart-card"><span>Frekuensi</span><div class="comparison-chart-canvas"><canvas id="comparisonChartFrekuensi"></canvas></div></div>
                    <div class="comparison-chart-card"><span><?= htmlspecialchars($isDomestik ? get_label_arah($jenis) : 'Negara Tujuan') ?></span><div class="comparison-chart-canvas"><canvas id="comparisonChartNegara"></canvas></div></div>
                </div>
            <script>
            const comparisonLabels = <?= json_encode(array_map('nama_bulan_indo', range(1, 12))) ?>;
            const comparisonYears = <?= json_encode($comparisonYears) ?>;
            const comparisonYearData = <?= json_encode(array_intersect_key($comparisonMonthly, array_flip($comparisonYears))) ?>;
            const comparisonColors = ['#dc2626', '#d97706', '#7c3aed', '#db2777', '#0891b2'];
            const latestComparisonYear = comparisonYears[comparisonYears.length - 1];
            const previousComparisonYear = comparisonYears[comparisonYears.length - 2];
            const comparisonCharts = [
                ['comparisonChartNilai', 'nilai', <?= $comparisonValueScale['divisor'] ?>],
                ['comparisonChartVolume', 'volume', <?= $comparisonVolumeScale['divisor'] ?>],
                ['comparisonChartFrekuensi', 'frekuensi', 1],
                ['comparisonChartNegara', 'negara', 1]
            ];
            comparisonCharts.forEach(function(chartItem) {
                new Chart(document.getElementById(chartItem[0]), {
                    type: 'line',
                    data: {
                        labels: comparisonLabels,
                        datasets: comparisonYears.map(function(year, index) {
                            const color = year === latestComparisonYear
                                ? '#2563eb'
                                : (year === previousComparisonYear
                                    ? '#dc2626'
                                    : comparisonColors[index % comparisonColors.length]);
                            const values = comparisonYearData[year][chartItem[1]] || {};
                            return {
                                label: year,
                                data: Object.values(values).map(value => (chartItem[1] === 'negara' ? value : value / chartItem[2])),
                                borderColor: color,
                                backgroundColor: color,
                                tension: 0.25
                            };
                        })
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: true },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        const metric = chartItem[1];
                                        if (metric !== 'nilai' && metric !== 'volume') {
                                            return context.dataset.label + ': ' + Number(context.raw).toLocaleString('id-ID');
                                        }
                                        const yearData = comparisonYearData[context.dataset.label][metric] || {};
                                        const annualTotal = Object.values(yearData).reduce(function(total, value) {
                                            return total + Number(value || 0);
                                        }, 0);
                                        const divisor = metric === 'nilai'
                                            ? (annualTotal >= 1000000000 ? 1000000000 : 1000000)
                                            : (annualTotal >= 1000 ? 1000 : 1);
                                        const unit = metric === 'nilai'
                                            ? (annualTotal >= 1000000000 ? 'Miliar Rp' : 'Juta Rp')
                                            : (annualTotal >= 1000 ? 'Ton' : 'kg');
                                        const rawValue = Number(yearData[context.dataIndex + 1] || 0);
                                        return context.dataset.label + ': '
                                            + (metric === 'nilai' ? 'Rp ' : '')
                                            + (rawValue / divisor).toLocaleString('id-ID', { maximumFractionDigits: 2 })
                                            + ' ' + unit;
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                title: {
                                    display: chartItem[1] === 'nilai' || chartItem[1] === 'volume',
                                    text: chartItem[1] === 'nilai'
                                        ? 'Nilai (' + <?= json_encode($comparisonValueScale['unit']) ?> + ' Rp)'
                                        : (chartItem[1] === 'volume'
                                            ? 'Volume (' + <?= json_encode($comparisonVolumeScale['unit']) ?> + ')'
                                            : '')
                                },
                                grid: { color: '#e5e7eb' }
                            },
                            x: {
                                grid: { display: false },
                                ticks: {
                                    font: {
                                        size: 9
                                    }
                                }
                            }
                        }
                    }
                });
            });
            </script>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if (empty($data)): ?>
        <div class="board-empty-state">
            <?php if (!$comparisonPage && $rentangPeriodeAkhir !== '' && $endPeriodIsNihil): ?>
                <h3>Periode Ditandai Nihil</h3>
                <p>Periode <?= htmlspecialchars($endPeriodLabel) ?> ditandai Nihil; tidak ada data komoditas untuk ditampilkan.</p>
            <?php elseif (!$comparisonPage && $rentangPeriodeAkhir !== ''): ?>
                <h3>Data Belum Dipublikasikan</h3>
                <p>Data pada bulan <?= htmlspecialchars($endPeriodLabel) ?> Belum di Upload.</p>
            <?php else: ?>
                <h3>Data Belum Dipublikasikan</h3>
                <p><?= $periodeB === '' ? 'Belum tersedia data bulanan yang dipublikasikan.' : 'Belum ada data yang dipublikasikan untuk ' . htmlspecialchars($comparisonRangeLabel) . '.' ?></p>
            <?php endif; ?>
        </div>
    <?php elseif (!$comparisonPage): ?>

        <?php if ($compareMode): ?>
            <div class="board-detail-period">
                <h2>Rincian Komoditas — <?= htmlspecialchars($comparisonLabelB) ?></h2>
                <p>Daftar dan ringkasan berikut menggunakan bulan Periode B.</p>
            </div>
        <?php endif; ?>

        <!-- Kartu Ringkasan -->
        <div class="kpi-row-canva">
            <!-- 1. Nilai -->
            <div class="kpi-card-canva">
                <div class="kpi-icon-circle blue">
                    <svg width="70" height="70" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2H4v2h1v11a3 3 0 003 3h8a3 3 0 003-3V8h1V6h-4zm-6-2h4v2h-4V4zm7 15a1 1 0 01-1 1H8a1 1 0 01-1-1V8h10v11z"/>
                        <path d="M9 10h2v2H9v1h2v1H9v1h3v-1h-1v-1h1a1 1 0 001-1v-1a1 1 0 00-1-1H9z"/>
                    </svg>
                </div>
                <div class="kpi-content-canva">
                    <div class="kpi-title-canva">Nilai <?= $labelKegiatan ?></div>
                    <div class="kpi-number-canva blue"><?= $kpiNilai['angka'] ?></div>
                    <div class="kpi-unit-canva blue"><?= $kpiNilai['satuan'] ?></div>
                </div>
            </div>

            <!-- 2. Volume -->
            <div class="kpi-card-canva">
                <div class="kpi-icon-circle teal">
                    <svg width="70" height="70" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/>
                    </svg>
                </div>
                <div class="kpi-content-canva">
                    <div class="kpi-title-canva">Volume (Netto)</div>                   
                    <?php
                    $volumeTampilan = formatVolumeOtomatis(
                        $primaryVolume,
                        $primaryVolumeUnit
                    );
                    ?>

                    <div class="kpi-number-canva teal">
                        <?= $volumeTampilan['angka'] ?>
                    </div>
                    <div class="kpi-unit-canva teal">
                        <?= htmlspecialchars($volumeTampilan['satuan']) ?>
                    </div>
                    <div class="kpi-volume-secondary">
                        <?php foreach ($secondaryVolumes as $unit => $volume): ?>
                            <?php $volumeSekunderTampilan = formatVolumeOtomatis($volume, $unit); ?>
                            <span class="kpi-volume-row">
                                <strong><?= $volumeSekunderTampilan['angka'] ?></strong>
                                <small><?= htmlspecialchars(ucwords(strtolower($volumeSekunderTampilan['satuan']), " \t\r\n\f\v/-")) ?></small>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- 3. Frekuensi sertifikasi -->
            <div class="kpi-card-canva">
                <div class="kpi-icon-circle lime">
                    <svg width="70" height="70" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                    </svg>
                </div>
                <div class="kpi-content-canva">
                    <div class="kpi-title-canva">Frekuensi Sertifikasi</div>
                    <div class="kpi-number-canva lime"><?= format_angka($totalFrekuensi) ?></div>
                    <div class="kpi-unit-canva lime">Kali</div>
                </div>
            </div>

            <!-- 4. Negara / daerah -->
            <div class="kpi-card-canva">
                <div class="kpi-icon-circle orange">
                    <svg width="70" height="70" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2 12h20M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/>
                    </svg>
                </div>
                <div class="kpi-content-canva">
                    <div class="kpi-title-canva"><?= $labelArahUpper ?></div>
                    <div class="kpi-number-canva orange"><?= $jumlahWilayah ?></div>
                    <div class="kpi-unit-canva orange"><?= $labelSatuanWilayah ?></div>
                </div>
            </div>
        </div>

        <!-- Panel Ringkasan -->
        <div class="panels-row-canva">
            
            <!-- Panel 1: Kontribusi berdasarkan metrik terpilih -->
            <div class="panel-canva">
                <div class="panel-header-canva">
                    <h3>Kontribusi <?= htmlspecialchars($summaryMetricLabel) ?> berdasarkan Komoditas</h3>
                </div>
                <div class="panel-body-canva donut-panel-body">
                    <div class="donut-layout">
                        <div class="donut-chart-box">
                            <canvas id="donutChartMaster"></canvas>
                            <div class="donut-center-overlay">
                                <span class="dco-label">Total</span>
                                <?php if ($urutan === 'frekuensi'): ?>
                                    <span class="dco-val"><?= format_angka($summaryTotal) ?></span>
                                    <span class="dco-unit">Kali</span>
                                <?php else: ?>
                                    <span class="dco-val"><?= $kpiNilai['angka'] ?></span>
                                    <span class="dco-unit"><?= $kpiNilai['satuan'] ?></span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="donut-legend-list">
                            <?php foreach ($summaryItems as $item):
                                $pct = $summaryTotal > 0 ? round(($item['value'] / $summaryTotal) * 100, 1) : 0;
                            ?>
                                <div class="legend-item-canva">
                                    <span class="legend-dot-canva" style="background-color: <?= htmlspecialchars($item['color'], ENT_QUOTES, 'UTF-8') ?>;"></span>
                                    <div class="legend-item-info">
                                        <div class="legend-com-name"><?= htmlspecialchars($item['name']) ?></div>
                                        <div class="legend-row">
                                            <span class="legend-val-badge"><?= $urutan === 'frekuensi' ? format_angka($item['value']) . ' kali' : format_rupiah_singkat($item['value']) ?></span>
                                            <span class="legend-pct"><?= $pct ?>%</span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Sorotan Komoditas Teratas -->
                    <div class="panel-highlight-box">
                        <div class="ph-icon-box">
                            <?php if ($kategori === 'ikan'): ?>
                                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 12c-3 4-8 5-12 2l-4 4 1-5c-1.5-2-1.5-5 0-7l-1-5 4 4c4-3 9-2 12 2z"/>
                                </svg>
                            <?php elseif ($kategori === 'tumbuhan'): ?>
                                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9 9 0 009-9c0-4.97-4.03-9-9-9s-9 4.03-9 9a9 9 0 009 9zm0 0v-8m0 0l-3 3m3-3l3 3"/>
                                </svg>
                            <?php else: ?>
                                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                                </svg>
                            <?php endif; ?>
                        </div>
                        <div class="ph-text">
                            <strong><?= htmlspecialchars($topKomoditasName) ?></strong> mendominasi arus <?= strtolower($labelKegiatan) ?> komoditas <?= $kategori ?> di Kalimantan Selatan
                        </div>
                    </div>
                </div>
            </div>

            <!-- Panel 2: Top Komoditas -->
            <div class="panel-canva">
                <div class="panel-header-canva">
                    <h3>Top Komoditas berdasarkan <?= htmlspecialchars($summaryMetricLabel) ?></h3>
                </div>
                <div class="panel-body-canva top-commodity-panel-body">
                    <?php if ($topN === 0): ?>
                        <label class="commodity-search">
                            <span>Cari komoditas</span>
                            <input type="search" id="commoditySearch" placeholder="Ketik nama komoditas..." autocomplete="off">
                        </label>
                        <p class="commodity-search-empty" id="commoditySearchEmpty" hidden>Komoditas tidak ditemukan.</p>
                    <?php endif; ?>
                    <div class="top-bar-items">
                        <?php foreach ($summaryItems as $i => $item):
                            $pct = $summaryTotal > 0 ? round(($item['value'] / $summaryTotal) * 100, 1) : 0;
                            $hasComparisonChart = isset($commodityComparisonData[$item['key']]);
                        ?>
                            <div class="top-bar-row" data-selection-key="<?= htmlspecialchars($item['key'], ENT_QUOTES, 'UTF-8') ?>">
                                <button type="button" class="top-bar-select" aria-pressed="false" aria-label="Tampilkan <?= htmlspecialchars($labelArahUpper . ' untuk ' . $item['name'], ENT_QUOTES, 'UTF-8') ?>">
                                    <span class="tbr-badge"><?= $i + 1 ?></span>
                                    <span class="tbr-label"><?= htmlspecialchars($item['name']) ?></span>
                                    <span class="tbr-val"><?= $urutan === 'frekuensi' ? format_angka($item['value']) . ' kali' : format_rupiah_singkat($item['value']) ?></span>
                                    <span class="tbr-pct"><?= $pct ?>%</span>
                                </button>
                                <?php if ($hasComparisonChart): ?>
                                    <a
                                        class="commodity-chart-button"
                                        href="<?= htmlspecialchars($assetPath . '../index.php?' . http_build_query(array_merge($boardFilterParams, ['grafik_komoditas' => $item['key']])), ENT_QUOTES, 'UTF-8') ?>"
                                        aria-label="Buka grafik <?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?>"
                                        title="Bandingkan data <?= htmlspecialchars($commodityComparisonYears[0] . '–' . $commodityComparisonYears[1], ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19V5m0 14h17M8 15l4-4 3 2 5-6"></path></svg>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="bar-chart-container-canva">
                        <canvas id="barChartMaster"></canvas>
                    </div>
                </div>
            </div>

            <!-- Panel 3: Top Negara / Daerah -->
            <div class="panel-canva">
                <div class="panel-header-canva">
                    <h3 id="destinationPanelTitle">Top <?= $labelArahUpper ?></h3>
                </div>
                <div class="panel-body-canva">
                    <div class="map-canvas-container">
                        <div class="dest-list" id="destinationList">
                            <?php 
                            $dIdx = 0;
                            foreach (array_slice($destCounts, 0, $topN > 0 ? $topN : count($destCounts), true) as $dName => $destinationCount):
                                $flagCode = null;
                                if (!$isDomestik) {
                                    $destinationKey = strtolower(trim($dName));
                                    foreach ($countryFlagCodes as $countryName => $countryCode) {
                                        if ($destinationKey === $countryName || strpos($destinationKey, $countryName) !== false) {
                                            $flagCode = $countryCode;
                                            break;
                                        }
                                    }
                                }
                            ?>
                                <div class="dest-row" title="<?= htmlspecialchars($dName . ' — muncul ' . $destinationCount . ' kali') ?>">
                                    <?php if ($flagCode): ?><img class="dest-flag" src="https://flagcdn.com/w40/<?= $flagCode ?>.png" alt="Bendera <?= htmlspecialchars($dName) ?>"><?php endif; ?>
                                    <?php if (!$flagCode): ?><span class="dest-dot" style="background-color: <?= $colors[$dIdx % count($colors)] ?>;"></span><?php endif; ?>
                                    <span class="dest-name"><?= htmlspecialchars(strtoupper($dName)) ?></span>
                                    <span class="dest-count" aria-label="Muncul <?= number_format($destinationCount, 0, ',', '.') ?> kali"><?= number_format($destinationCount, 0, ',', '.') ?> kali</span>
                                </div>
                            <?php $dIdx++; endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <script>
        const summaryLabels = <?= json_encode(array_column($summaryItems, 'name'), JSON_UNESCAPED_UNICODE) ?>;
        const summaryValues = <?= json_encode(array_map('floatval', array_column($summaryItems, 'value'))) ?>;
        const summaryColors = <?= json_encode(array_column($summaryItems, 'color')) ?>;
        const summaryUsesFrequency = <?= json_encode($urutan === 'frekuensi') ?>;
        const locationsByCommodity = <?= json_encode($locationsByCommodity, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const destinationLabel = <?= json_encode($labelArahUpper, JSON_UNESCAPED_UNICODE) ?>;
        const destinationList = document.getElementById('destinationList');
        const destinationPanelTitle = document.getElementById('destinationPanelTitle');
        const defaultDestinationTitle = destinationPanelTitle.textContent;
        const defaultDestinationRows = Array.from(destinationList.children).map(function(item) {
            return item.cloneNode(true);
        });
        let masterBarChart = null;

        function showCommodityDestinations(row) {
            const selectButton = row.querySelector('.top-bar-select');
            if (selectButton.getAttribute('aria-pressed') === 'true') {
                destinationPanelTitle.textContent = defaultDestinationTitle;
                destinationList.replaceChildren(...defaultDestinationRows.map(function(item) {
                    return item.cloneNode(true);
                }));
                row.classList.remove('is-selected');
                selectButton.setAttribute('aria-pressed', 'false');
                return;
            }

            const selectionKey = row.dataset.selectionKey;
            const locations = locationsByCommodity[selectionKey] || [];
            destinationPanelTitle.textContent = destinationLabel + ' — ' + row.querySelector('.tbr-label').textContent;
            destinationList.replaceChildren();
            if (locations.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'dest-row';
                empty.textContent = 'Tidak ada data daerah/negara untuk komoditas ini.';
                destinationList.appendChild(empty);
            }
            locations.forEach(function(location, index) {
                const item = document.createElement('div');
                item.className = 'dest-row';
                item.title = location.name;
                if (location.flag) {
                    const flag = document.createElement('img');
                    flag.className = 'dest-flag';
                    flag.src = 'https://flagcdn.com/w40/' + encodeURIComponent(location.flag) + '.png';
                    flag.alt = 'Bendera ' + location.name;
                    item.appendChild(flag);
                } else {
                    const dot = document.createElement('span');
                    dot.className = 'dest-dot';
                    dot.style.backgroundColor = summaryColors[index % summaryColors.length] || '#0f766e';
                    item.appendChild(dot);
                }
                const name = document.createElement('span');
                name.className = 'dest-name';
                name.textContent = location.name.toLocaleUpperCase('id-ID');
                item.appendChild(name);
                const count = document.createElement('span');
                count.className = 'dest-count';
                count.textContent = Number(location.count).toLocaleString('id-ID') + ' kali';
                count.setAttribute(
                    'aria-label',
                    'Muncul ' + Number(location.count).toLocaleString('id-ID') + ' kali'
                );
                item.appendChild(count);
                destinationList.appendChild(item);
            });

            document.querySelectorAll('.top-bar-row[data-selection-key]').forEach(function(candidate) {
                candidate.classList.toggle('is-selected', candidate === row);
                candidate.querySelector('.top-bar-select').setAttribute('aria-pressed', candidate === row ? 'true' : 'false');
            });
        }

        document.querySelectorAll('.top-bar-row[data-selection-key]').forEach(function(row) {
            row.querySelector('.top-bar-select').addEventListener('click', function() {
                showCommodityDestinations(row);
            });
        });

        const commoditySearch = document.getElementById('commoditySearch');
        if (commoditySearch) {
            commoditySearch.addEventListener('input', function() {
                const searchTerm = this.value.trim().toLocaleLowerCase('id-ID');
                let visibleCount = 0;
                document.querySelectorAll('.top-bar-row').forEach(function(row) {
                    const matches = row.querySelector('.tbr-label').textContent.toLocaleLowerCase('id-ID').includes(searchTerm);
                    row.hidden = !matches;
                    if (matches) visibleCount++;
                });
                document.getElementById('commoditySearchEmpty').hidden = visibleCount > 0;
                if (masterBarChart) {
                    const matchedIndexes = summaryLabels
                        .map(function(label, index) {
                            return label.toLocaleLowerCase('id-ID').includes(searchTerm) ? index : -1;
                        })
                        .filter(function(index) { return index >= 0; });
                    masterBarChart.data.labels = matchedIndexes.map(function(index) {
                        const label = summaryLabels[index];
                        return label.length > 15 ? label.substring(0, 15) + '...' : label;
                    });
                    masterBarChart.data.datasets[0].data = matchedIndexes.map(function(index) {
                        return summaryUsesFrequency ? summaryValues[index] : summaryValues[index] / 1e9;
                    });
                    masterBarChart.update();
                }
            });
        }

        // 1. Donut Chart
        new Chart(document.getElementById('donutChartMaster'), {
            type: 'doughnut',
            data: {
                labels: summaryLabels,
                datasets: [{
                    data: summaryValues,
                    backgroundColor: summaryColors,
                    borderWidth: 2,
                    borderColor: '#ffffff',
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(ctx) {
                            return summaryUsesFrequency
                                ? ' ' + ctx.label + ': ' + Number(ctx.raw || 0).toLocaleString('id-ID') + ' kali'
                                : ' ' + ctx.label + ': Rp ' + Number(ctx.raw || 0).toLocaleString('id-ID');
                            }
                        }
                    }
                }
            }
        });

        // 2. Bar Chart
        const barLabels = summaryLabels.map(l => l.length > 15 ? l.substring(0, 15) + '...' : l);
        masterBarChart = new Chart(document.getElementById('barChartMaster'), {
            type: 'bar',
            data: {
                labels: barLabels,
                datasets: [{
                    label: summaryUsesFrequency ? 'Frekuensi' : 'Nilai',
                    data: summaryUsesFrequency ? summaryValues : summaryValues.map(v => v / 1e9),
                    backgroundColor: '#1d4ed8',
                    borderWidth: 0,
                    borderRadius: 4,
                    barPercentage: 0.6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(ctx) {
                                return summaryUsesFrequency
                                    ? ' Frekuensi: ' + Number(ctx.raw).toLocaleString('id-ID') + ' kali'
                                    : ' Nilai: Rp ' + Number(ctx.raw).toFixed(2) + ' Miliar';
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        ticks: {
                            font: {
                                size: 9
                            },
                            callback: function(v) {
                                return summaryUsesFrequency
                                    ? Number(v).toLocaleString('id-ID')
                                    : v + ' M';
                            }
                        },
                        grid: { color: '#f1f5f9' }
                    },
                    y: {
                        ticks: { font: { size: 9, weight: 'bold' } },
                        grid: { display: false }
                    }
                }
            }
        });
        </script>
    <?php endif; ?>

    <?php endif; ?>
</div>

<footer class="footer-komoditas">
    <div class="footer-container">

        <!-- Kolom 1: Identitas -->
        <div class="footer-brand">
            <div class="brand-header">
                <div class="brand-logo">
                    <img src="embed/logo-barantin.png" alt="Logo Karantina">
                </div>

                <div>
                    <h2>Informasi Komoditas</h2>
                    <span>Balai Karantina Kalimantan Selatan</span>
                </div>
            </div>

            <p>
                Penyajian data dan informasi komoditas ekspor, impor,
                dan lalu lintas karantina secara akurat, transparan,
                dan mudah diakses.
            </p>
        </div>


        <!-- Kolom 2: Kontak -->
        <div class="footer-contact">
            <h3>KONTAK</h3>

            <div class="footer-line"></div>

            <a href="mailto:karantinakalsel@karantinaindonesia.go.id"
               class="contact-item">

                <div class="contact-icon">
                    <i class="fa-regular fa-envelope"></i>
                </div>

                <span>
                    karantinakalsel@karantinaindonesia.go.id
                </span>
            </a>

            <a href="https://wa.me/628115100909"
               target="_blank"
               class="contact-item">

                <div class="contact-icon">
                    <i class="fa-brands fa-whatsapp"></i>
                </div>

                <span>+62 811-5100-909</span>
            </a>
        </div>


        <!-- Kolom 3: Social Media -->
        <div class="footer-social">
            <h3>IKUTI KAMI</h3>

            <div class="footer-line"></div>

            <div class="social-list">

                <a href="https://www.instagram.com/karantinakalimantanselatan/" class="social-btn" aria-label="Instagram">
                    <i class="fa-brands fa-instagram"></i>
                </a>

                <a href="https://www.facebook.com/karantinakalimantanselatan/" class="social-btn" aria-label="Facebook">
                    <i class="fa-brands fa-facebook-f"></i>
                </a>

                <a href="https://x.com/karantinakalsel" class="social-btn" aria-label="X">
                    <i class="fa-brands fa-x-twitter"></i>
                </a>

                <a href="https://www.tiktok.com/@karantinakalsel" class="social-btn" aria-label="TikTok">
                    <i class="fa-brands fa-tiktok"></i>
                </a>

                <a href="https://www.youtube.com/@karantinakalimantanselatan" class="social-btn" aria-label="YouTube">
                    <i class="fa-brands fa-youtube"></i>
                </a>

            </div>
        </div>

    </div>


    <!-- Footer Bottom -->
    <div class="footer-bottom">
        <div class="footer-bottom-container">

            <p>
                © 2026 Balai Karantina Hewan Ikan dan Tumbuhan
                Kalimantan Selatan. Semua hak dilindungi.
            </p>

            <p>
                Created By
                <a href="https://www.instagram.com/mhmmdrroyani/" style="text-decoration: none; color: #ffffff;">@mhmmdrroyani</a> &
                <a href="https://www.instagram.com/elionagths/" style="text-decoration: none; color: #ffffff;">Novia Aulianty</a> 
            </p>

        </div>
    </div>

</footer>

<div class="accessibility-widget" id="accessibilityWidget">
    <button
        class="accessibility-trigger"
        id="accessibilityTrigger"
        type="button"
        aria-label="Buka pengaturan aksesibilitas"
        aria-controls="accessibilityPanel"
        aria-expanded="false"
    >
        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10"></circle>
            <circle cx="12" cy="6.5" r="1.25"></circle>
            <path d="M5.5 9.5 12 11l6.5-1.5M12 11v4m0 0-3 4m3-4 3 4"></path>
        </svg>
    </button>

    <section class="accessibility-panel" id="accessibilityPanel" aria-labelledby="accessibilityTitle" hidden>
        <header class="accessibility-panel-header">
            <div class="accessibility-panel-heading">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"></circle>
                    <circle cx="12" cy="6.5" r="1.25"></circle>
                    <path d="M5.5 9.5 12 11l6.5-1.5M12 11v4m0 0-3 4m3-4 3 4"></path>
                </svg>
                <h2 id="accessibilityTitle">Aksesibilitas</h2>
            </div>
            <button class="accessibility-close" id="accessibilityClose" type="button" aria-label="Tutup pengaturan aksesibilitas">
                <span aria-hidden="true">&times;</span>
            </button>
        </header>

        <div class="accessibility-panel-content">
            <section class="accessibility-group" aria-labelledby="accessibilityTextLabel">
                <div class="accessibility-group-heading">
                    <h3 id="accessibilityTextLabel">Ukuran Teks</h3>
                    <output id="accessibilityTextValue" aria-live="polite">100%</output>
                </div>
                <div class="accessibility-button-row">
                    <button class="accessibility-option" id="accessibilityTextDown" type="button" aria-label="Kecilkan teks">
                        <span class="accessibility-option-icon" aria-hidden="true">A−</span>
                        <span>Kecilkan</span>
                    </button>
                    <button class="accessibility-option" id="accessibilityTextUp" type="button" aria-label="Besarkan teks">
                        <span class="accessibility-option-icon" aria-hidden="true">A+</span>
                        <span>Besarkan</span>
                    </button>
                </div>
            </section>

            <section class="accessibility-group" aria-labelledby="accessibilityContrastLabel">
                <h3 class="accessibility-section-title" id="accessibilityContrastLabel">Kontras</h3>
                <div class="accessibility-button-row accessibility-button-row--three">
                    <button class="accessibility-option" type="button" data-contrast="normal" aria-pressed="true">
                        <span class="accessibility-option-icon" aria-hidden="true">☼</span>
                        <span>Normal</span>
                    </button>
                    <button class="accessibility-option" type="button" data-contrast="high" aria-pressed="false">
                        <span class="accessibility-option-icon" aria-hidden="true">◐</span>
                        <span>Tinggi</span>
                    </button>
                    <button class="accessibility-option" type="button" data-contrast="gray" aria-pressed="false">
                        <span class="accessibility-option-icon" aria-hidden="true">☾</span>
                        <span>Abu-abu</span>
                    </button>
                </div>
            </section>

            <section class="accessibility-group" aria-labelledby="accessibilityColorBlindLabel">
                <h3 class="accessibility-section-title" id="accessibilityColorBlindLabel">Warna</h3>
                <button class="accessibility-option accessibility-option--wide" id="accessibilityColorBlind" type="button" aria-pressed="false">
                    <span class="accessibility-option-icon accessibility-colorblind-swatches" aria-hidden="true">
                        <span></span><span></span><span></span><span></span>
                    </span>
                    <span>Ramah Buta Warna</span>
                </button>
            </section>

            <div class="accessibility-settings-grid">
                <section class="accessibility-group" aria-labelledby="accessibilitySpacingLabel">
                    <h3 class="accessibility-section-title accessibility-section-title--small" id="accessibilitySpacingLabel">Jarak Baris</h3>
                    <button class="accessibility-option accessibility-option--large" id="accessibilitySpacing" type="button" aria-pressed="false">
                        <span class="accessibility-option-icon" aria-hidden="true">A̲</span>
                        <span>Lebar</span>
                    </button>
                </section>
                <section class="accessibility-group" aria-labelledby="accessibilityFontLabel">
                    <h3 class="accessibility-section-title accessibility-section-title--small" id="accessibilityFontLabel">Jenis Huruf</h3>
                    <button class="accessibility-option accessibility-option--large" id="accessibilityFont" type="button" aria-pressed="false">
                        <span class="accessibility-option-icon" aria-hidden="true">Aa</span>
                        <span>Mudah Baca</span>
                    </button>
                </section>
            </div>
        </div>

        <footer class="accessibility-panel-footer">
            <button class="accessibility-reset" id="accessibilityReset" type="button">
                <span aria-hidden="true">↶</span>
                Reset Semua
            </button>
        </footer>
    </section>
</div>

<script>
(() => {
    const widget = document.getElementById('accessibilityWidget');
    const trigger = document.getElementById('accessibilityTrigger');
    const panel = document.getElementById('accessibilityPanel');
    const closeButton = document.getElementById('accessibilityClose');
    const textValue = document.getElementById('accessibilityTextValue');
    const storageKey = 'boardAccessibilityPreferences';
    const defaults = {
        textScale: 100,
        contrast: 'normal',
        colorBlind: false,
        wideSpacing: false,
        readableFont: false
    };
    const allowedScales = [80, 90, 100, 110, 120, 130, 140, 150];
    const colorBlindPalette = ['#0072B2', '#E69F00', '#009E73', '#CC79A7', '#56B4E9', '#D55E00', '#F0E442'];
    const highContrastPalette = ['#000000', '#404040', '#666666', '#8c8c8c', '#b3b3b3', '#d9d9d9', '#f2f2f2'];
    let preferences = { ...defaults };

    try {
        const savedPreferences = JSON.parse(localStorage.getItem(storageKey) || '{}');
        if (savedPreferences && typeof savedPreferences === 'object') {
            preferences = {
                textScale: allowedScales.includes(savedPreferences.textScale) ? savedPreferences.textScale : defaults.textScale,
                contrast: ['normal', 'high', 'gray'].includes(savedPreferences.contrast) ? savedPreferences.contrast : defaults.contrast,
                colorBlind: savedPreferences.colorBlind === true,
                wideSpacing: savedPreferences.wideSpacing === true,
                readableFont: savedPreferences.readableFont === true
            };
        }
    } catch (error) {
        console.warn('Preferensi aksesibilitas tidak dapat dibaca dari penyimpanan browser.', error);
    }

    function savePreferences() {
        try {
            localStorage.setItem(storageKey, JSON.stringify(preferences));
        } catch (error) {
            console.warn('Preferensi aksesibilitas tidak dapat disimpan di browser ini.', error);
        }
    }

    function scaleText(root) {
        const selector = 'h1,h2,h3,h4,h5,h6,p,span,a,button,label,select,option,li,td,th,strong,small,div';
        const elements = [];
        if (root instanceof Element && root.matches(selector)) {
            elements.push(root);
        }
        if (root.querySelectorAll) {
            elements.push(...root.querySelectorAll(selector));
        }

        elements.forEach((element) => {
            if (!Array.from(element.childNodes).some((node) => node.nodeType === Node.TEXT_NODE && node.textContent.trim() !== '')) {
                return;
            }
            if (!element.hasAttribute('data-a11y-font-size')) {
                element.dataset.a11yFontSize = getComputedStyle(element).fontSize;
                element.dataset.a11yInlineFontSize = element.style.fontSize;
            }
            const originalSize = Number.parseFloat(element.dataset.a11yFontSize);
            if (preferences.textScale === defaults.textScale || !Number.isFinite(originalSize)) {
                element.style.fontSize = element.dataset.a11yInlineFontSize;
            } else {
                element.style.fontSize = `${originalSize * preferences.textScale / 100}px`;
            }
        });
    }

    function applyPreferences() {
        document.body.classList.toggle('accessibility-high-contrast', preferences.contrast === 'high');
        document.body.classList.toggle('accessibility-grayscale', preferences.contrast === 'gray');
        document.body.classList.toggle('accessibility-colorblind', preferences.colorBlind);
        document.body.classList.toggle('accessibility-wide-spacing', preferences.wideSpacing);
        document.body.classList.toggle('accessibility-readable-font', preferences.readableFont);
        scaleText(document.querySelector('.board-topbar'));
        scaleText(document.querySelector('.board-container'));
        scaleText(document.querySelector('.footer-komoditas'));
        textValue.textContent = `${preferences.textScale}%`;
        document.querySelectorAll('[data-contrast]').forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.contrast === preferences.contrast));
        });
        document.getElementById('accessibilityColorBlind').setAttribute('aria-pressed', String(preferences.colorBlind));
        document.getElementById('accessibilitySpacing').setAttribute('aria-pressed', String(preferences.wideSpacing));
        document.getElementById('accessibilityFont').setAttribute('aria-pressed', String(preferences.readableFont));
        applyColorBlindPalette();
        savePreferences();
    }

    function applyColorBlindPalette() {
        document.querySelectorAll('canvas').forEach((canvas) => {
            const chart = window.Chart && typeof window.Chart.getChart === 'function'
                ? window.Chart.getChart(canvas)
                : null;
            if (!chart) {
                return;
            }

            const highContrast = preferences.contrast === 'high';
            const accessibilityEnabled = preferences.colorBlind || highContrast;
            const palette = highContrast
                ? highContrastPalette
                : colorBlindPalette;

            chart.data.datasets.forEach((dataset, index) => {
                if (!dataset._accessibilityColors) {
                    dataset._accessibilityColors = {
                        backgroundColor: canvas.id === 'donutChartMaster'
                            ? summaryColors
                            : (canvas.id === 'barChartMaster' ? '#1d4ed8' : dataset.backgroundColor),
                        borderColor: canvas.id === 'donutChartMaster'
                            ? '#ffffff'
                            : (canvas.id === 'barChartMaster' ? undefined : dataset.borderColor),
                        borderWidth: canvas.id === 'donutChartMaster'
                            ? 2
                            : (canvas.id === 'barChartMaster' ? 0 : dataset.borderWidth)
                    };
                }
                const color = palette[index % palette.length];
                if (chart.config.type === 'line') {
                    dataset.borderColor = accessibilityEnabled ? color : dataset._accessibilityColors.borderColor;
                    dataset.backgroundColor = accessibilityEnabled ? color : dataset._accessibilityColors.backgroundColor;
                    return;
                }

                if (accessibilityEnabled) {
                    if (['bar', 'doughnut', 'pie', 'polarArea'].includes(chart.config.type)) {
                        dataset.backgroundColor = dataset.data.map((_, colorIndex) => palette[colorIndex % palette.length]);
                    } else {
                        dataset.backgroundColor = color;
                    }
                    if (['doughnut', 'pie', 'polarArea'].includes(chart.config.type)) {
                        dataset.borderColor = dataset.data.map(() => '#000000');
                        dataset.borderWidth = 2;
                    } else if (chart.config.type === 'bar') {
                        dataset.borderColor = dataset.data.map(() => '#000000');
                        dataset.borderWidth = 1;
                    }
                } else if (canvas.id === 'barChartMaster') {
                    dataset.backgroundColor = dataset.data.map(() => '#1d4ed8');
                    dataset.borderColor = dataset.data.map(() => '#1d4ed8');
                    dataset.borderWidth = 0;
                } else {
                    dataset.backgroundColor = dataset._accessibilityColors.backgroundColor;
                    dataset.borderColor = dataset._accessibilityColors.borderColor;
                    dataset.borderWidth = dataset._accessibilityColors.borderWidth;
                }
            });
            chart.update('none');
        });

        document.querySelectorAll('.legend-dot-canva').forEach((dot, index) => {
            if (!dot.hasAttribute('data-a11y-original-color')) {
                dot.dataset.a11yOriginalColor = dot.style.backgroundColor;
            }
            const palette = preferences.contrast === 'high'
                ? highContrastPalette
                : (preferences.colorBlind ? colorBlindPalette : null);
            if (palette) {
                dot.style.setProperty('background-color', palette[index % palette.length], 'important');
                dot.style.setProperty('border', '1px solid #000000', 'important');
            } else {
                dot.style.removeProperty('background-color');
                dot.style.removeProperty('border');
                dot.style.backgroundColor = dot.dataset.a11yOriginalColor;
            }
        });

        applyDestinationColors();
    }

    function applyDestinationColors(root = document) {
        const dots = [];
        if (root instanceof Element && root.matches('.dest-dot')) {
            dots.push(root);
        }
        if (root.querySelectorAll) {
            dots.push(...root.querySelectorAll('.dest-dot'));
        }
        dots.forEach((dot) => {
            if (!dot.hasAttribute('data-a11y-original-color')) {
                dot.dataset.a11yOriginalColor = dot.style.backgroundColor;
            }
            dot.style.backgroundColor = preferences.colorBlind
                ? colorBlindPalette[Array.from(document.querySelectorAll('.dest-dot')).indexOf(dot) % colorBlindPalette.length]
                : dot.dataset.a11yOriginalColor;
        });
    }

    function setPanelOpen(isOpen) {
        panel.hidden = !isOpen;
        trigger.setAttribute('aria-expanded', String(isOpen));
        if (isOpen) {
            closeButton.focus();
        } else {
            trigger.focus();
        }
    }

    trigger.addEventListener('click', () => setPanelOpen(panel.hidden));
    closeButton.addEventListener('click', () => setPanelOpen(false));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !panel.hidden) {
            setPanelOpen(false);
        }
    });

    document.getElementById('accessibilityTextDown').addEventListener('click', () => {
        const currentIndex = allowedScales.indexOf(preferences.textScale);
        preferences.textScale = allowedScales[Math.max(0, currentIndex - 1)];
        applyPreferences();
    });
    document.getElementById('accessibilityTextUp').addEventListener('click', () => {
        const currentIndex = allowedScales.indexOf(preferences.textScale);
        preferences.textScale = allowedScales[Math.min(allowedScales.length - 1, currentIndex + 1)];
        applyPreferences();
    });
    document.querySelectorAll('[data-contrast]').forEach((button) => {
        button.addEventListener('click', () => {
            preferences.contrast = button.dataset.contrast;
            applyPreferences();
        });
    });
    document.getElementById('accessibilitySpacing').addEventListener('click', () => {
        preferences.wideSpacing = !preferences.wideSpacing;
        applyPreferences();
    });
    document.getElementById('accessibilityColorBlind').addEventListener('click', () => {
        preferences.colorBlind = !preferences.colorBlind;
        applyPreferences();
    });
    document.getElementById('accessibilityFont').addEventListener('click', () => {
        preferences.readableFont = !preferences.readableFont;
        applyPreferences();
    });
    document.getElementById('accessibilityReset').addEventListener('click', () => {
        preferences = { ...defaults };
        applyPreferences();
    });

    new MutationObserver((mutations) => {
        mutations.forEach((mutation) => {
            mutation.addedNodes.forEach((node) => {
                if (node instanceof Element && !widget.contains(node)) {
                    scaleText(node);
                    if (preferences.colorBlind) {
                        applyDestinationColors(node);
                    }
                }
            });
        });
    }).observe(document.querySelector('.board-container'), { childList: true, subtree: true });

    applyPreferences();
})();

function prepareBoardForPrint() {
    if (!window.Chart || typeof window.Chart.getChart !== 'function') {
        return;
    }

    document.querySelectorAll('canvas').forEach(function(canvas) {
        const chart = window.Chart.getChart(canvas);
        if (chart) {
            chart.stop();
            chart.resize();
            chart.update('none');
        }
    });
}

window.addEventListener('beforeprint', prepareBoardForPrint);

function openPrintBoard() {
    prepareBoardForPrint();
    window.print();
}
</script>

</body>
</html>
