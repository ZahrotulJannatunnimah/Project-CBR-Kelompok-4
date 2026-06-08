<?php
require_once __DIR__ . '/weights.php';
require_once __DIR__ . '/koneksi.php';
/**
 * Hitung local similarity antara dua nilai atribut
 */
function local_similarity($key, $val1, $val2) {
    if (in_array($key, $GLOBALS['nominal_attrs'])) {
        return ($val1 === $val2) ? 1.0 : 0.0;
    }
    if (isset($GLOBALS['ordinal_ranges'][$key])) {
        $range = $GLOBALS['ordinal_ranges'][$key];
        return 1.0 - (abs($val1 - $val2) / $range);
    }
    return 0.0;
}

/**
 * Hitung weighted similarity antara kasus baru dan satu kasus basis
 * Sim(T,S) = Σ(wi × sim_i) / Σwi
 */
function weighted_similarity($input, $case) {
    $sum = 0.0;
    $details = [];

    foreach ($GLOBALS['weights'] as $key => $weight) {
        if (!isset($input[$key]) || !isset($case[$key])) continue;
        $loc = local_similarity($key, $input[$key], $case[$key]);
        $sum += $weight * $loc;
        $details[$key] = [
            'input'   => $input[$key],
            'base'    => $case[$key],
            'loc_sim' => round($loc, 4),
            'weight'  => round($weight, 6),
            'contrib' => round($weight * $loc, 6)
        ];
    }

    return [
        'similarity' => $sum / $GLOBALS['total_weight'],
        'details'    => $details
    ];
}

/**
 * CBR Retrieve: ambil K kasus paling mirip dari case base
 */
function cbr_retrieve($input_case, $base_cases, $k = 7) {
    $results = [];

    foreach ($base_cases as $idx => $case) {
        $sim = weighted_similarity($input_case, $case);
        $results[] = [
            'id'         => $idx + 1,
            'label'      => $case['label'],
            'similarity' => $sim['similarity'],
            'details'    => $sim['details'],
            'case'       => $case
        ];
    }

    usort($results, fn($a, $b) => $b['similarity'] <=> $a['similarity']);
    return array_slice($results, 0, $k);
}

/**
 * CBR Reuse: voting mayoritas dari K kasus terdekat
 */
function cbr_reuse($top_k) {
    $votes = ['Normal' => 0, 'Waspada' => 0, 'Bahaya' => 0];
    foreach ($top_k as $neighbor) {
        $votes[$neighbor['label']]++;
    }
    arsort($votes);
    return [
        'label' => key($votes),
        'votes' => $votes
    ];
}

/**
 * CBR Retain: simpan kasus baru ke database
 */
function cbr_retain($input_case, $label) {
    global $pdo;
    $sql = "INSERT INTO basis_kasus 
            (sex, address, pstatus, studytime, failures, romantic, famrel, freetime, goout, absences, label)
            VALUES 
            (:sex, :address, :pstatus, :studytime, :failures, :romantic, :famrel, :freetime, :goout, :absences, :label)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':sex'       => $input_case['sex'],
        ':address'   => $input_case['address'],
        ':pstatus'   => $input_case['pstatus'],
        ':studytime' => $input_case['studytime'],
        ':failures'  => $input_case['failures'],
        ':romantic'  => $input_case['romantic'],
        ':famrel'    => $input_case['famrel'],
        ':freetime'  => $input_case['freetime'],
        ':goout'     => $input_case['goout'],
        ':absences'  => $input_case['absences'],
        ':label'     => $label,
    ]);
    error_log("RETAIN: id baru = " . $pdo->lastInsertId());
    return $pdo->lastInsertId();
}