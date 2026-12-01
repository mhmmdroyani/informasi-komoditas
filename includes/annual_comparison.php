<?php

require_once __DIR__ . '/volume_units.php';
require_once __DIR__ . '/period_aggregation.php';

function published_comparison_years(array $periods): array
{
    $years = [];
    foreach ($periods as $period) {
        if (
            !is_string($period)
            || !preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $period, $matches)
        ) {
            continue;
        }

        $years[] = $matches[1];
    }

    $years = array_values(array_unique($years));
    sort($years, SORT_STRING);
    return $years;
}

function comparison_chart_scale(string $metric, float $maximum): array
{
    if ($metric === 'value' || $metric === 'nilai') {
        return $maximum >= 1000000000
            ? ['divisor' => 1000000000, 'unit' => 'Miliar']
            : ['divisor' => 1000000, 'unit' => 'Juta'];
    }

    if ($metric === 'volume') {
        return $maximum >= 1000
            ? ['divisor' => 1000, 'unit' => 'Ton']
            : ['divisor' => 1, 'unit' => 'kg'];
    }

    if ($metric === 'frequency' || $metric === 'frekuensi') {
        return ['divisor' => 1, 'unit' => 'kali'];
    }

    throw new InvalidArgumentException('Metrik grafik perbandingan tidak dikenal.');
}

function aggregate_comparison_months(array $years, array $rows): array
{
    $monthly = [];
    foreach ($years as $year) {
        $monthly[(string)$year] = [
            'nilai' => array_fill(1, 12, 0.0),
            'volume' => array_fill(1, 12, 0.0),
            'frekuensi' => array_fill(1, 12, 0),
            'negara' => array_fill(1, 12, [])
        ];
    }

    foreach ($rows as $row) {
        $period = (string)($row['periode'] ?? '');
        if (!preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $period, $matches)) {
            continue;
        }

        $year = $matches[1];
        $month = (int)$matches[2];
        if (!isset($monthly[$year])) {
            continue;
        }

        $monthly[$year]['nilai'][$month] += (float)($row['nilai_ekspor'] ?? 0);
        $monthly[$year]['volume'][$month] += normalize_compatible_volume_unit(
            $row['volume'] ?? 0,
            $row['satuan'] ?? ''
        )['volume'];
        $monthly[$year]['frekuensi'][$month] += (int)($row['frekuensi'] ?? 0);

        $parts = preg_split('/\s*(?:,|;|\/|\|)\s*/', (string)($row['lokasi_tujuan'] ?? ''));
        foreach ($parts as $country) {
            $country = trim($country);
            if ($country !== '') {
                $monthly[$year]['negara'][$month][strtolower($country)] = $country;
            }
        }
    }

    foreach ($monthly as &$yearMetrics) {
        foreach ($yearMetrics['negara'] as &$countriesByMonth) {
            $countriesByMonth = count($countriesByMonth);
        }
        unset($countriesByMonth);
    }
    unset($yearMetrics);

    return $monthly;
}

function aggregate_comparison_commodities(array $years, array $rows): array
{
    $commodities = [];
    foreach ($rows as $row) {
        $period = (string)($row['periode'] ?? '');
        if (
            !preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $period, $matches)
            || !in_array($matches[1], $years, true)
        ) {
            continue;
        }

        $year = $matches[1];
        $volume = normalize_compatible_volume_unit(
            $row['volume'] ?? 0,
            $row['satuan'] ?? ''
        );
        $name = normalize_commodity_group_name($row['nama_komoditas'] ?? '');
        $commodityKey = strtolower(preg_replace('/\s+/', ' ', $name));
        $unitKey = strtolower(preg_replace('/\s+/', ' ', $volume['unit']));
        $key = $commodityKey . "\0" . $unitKey;

        if (!isset($commodities[$key])) {
            $commodities[$key] = [
                'name' => $name,
                'local_name' => trim((string)($row['nama_komoditas_lokal'] ?? '')),
                'unit' => $volume['unit'],
                'frequency' => array_fill_keys($years, 0),
                'volume' => array_fill_keys($years, 0.0),
                'value' => array_fill_keys($years, 0.0),
            ];
        } elseif (
            $commodities[$key]['local_name'] !== trim((string)($row['nama_komoditas_lokal'] ?? ''))
        ) {
            $commodities[$key]['local_name'] = '';
        }

        $commodities[$key]['frequency'][$year] += (int)($row['frekuensi'] ?? 0);
        $commodities[$key]['volume'][$year] += $volume['volume'];
        $commodities[$key]['value'][$year] += (float)($row['nilai_ekspor'] ?? 0);
    }

    return array_values($commodities);
}
