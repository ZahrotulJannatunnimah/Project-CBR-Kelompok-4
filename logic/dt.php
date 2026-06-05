<?php
/**
 * Decision Tree C4.5 - implementasi pohon keputusan
 * Struktur pohon sesuai hasil perhitungan manual Kelompok 4
 *
 * ROOT NODE = Goout (Gain = 0.1127)
 * Node 2: Studytime (Gain = 0.2447, cabang Goout=1)
 * Node 3: Pstatus  (Gain = 0.7219, cabang Goout=1, Studytime=1)
 * Node 4: Freetime (Gain = 0.2810, cabang Goout=1, Studytime=1, Pstatus=T)
 */

/**
 * Klasifikasi menggunakan rules Decision Tree C4.5
 * Mengembalikan label dan jalur keputusan yang dilalui
 */
function dt_classify($case) {
    $path = [];

    // ── ROOT: Goout ────────────────────────────────────────────────
    $path[] = ['node' => 'Goout', 'value' => $case['goout']];

    switch ($case['goout']) {

        // ── GOOUT = 1 ──────────────────────────────────────────────
        case 1:
            $path[] = ['node' => 'Studytime', 'value' => $case['studytime']];
            switch ($case['studytime']) {
                case 2: return ['label' => 'Normal',   'path' => $path, 'leaf_reason' => 'Goout=1, Studytime=2 → Entropy=0 → Normal'];
                case 3: return ['label' => 'Waspada',  'path' => $path, 'leaf_reason' => 'Goout=1, Studytime=3 → Entropy=0 → Waspada'];
                case 4: return ['label' => 'Normal',   'path' => $path, 'leaf_reason' => 'Goout=1, Studytime=4 → Entropy=0 → Normal'];
                case 1:
                    // Node 3: Pstatus
                    $path[] = ['node' => 'Pstatus', 'value' => $case['pstatus']];
                    if ($case['pstatus'] === 'A') {
                        return ['label' => 'Waspada', 'path' => $path, 'leaf_reason' => 'Goout=1, Studytime=1, Pstatus=A → Waspada'];
                    }
                    // Pstatus = T → Node 4: Freetime
                    $path[] = ['node' => 'Freetime', 'value' => $case['freetime']];
                    if (in_array($case['freetime'], [1, 2, 3, 5])) {
                        return ['label' => 'Normal',  'path' => $path, 'leaf_reason' => 'Goout=1, Studytime=1, Pstatus=T, Freetime≠4 → Normal'];
                    }
                    return ['label' => 'Waspada', 'path' => $path, 'leaf_reason' => 'Goout=1, Studytime=1, Pstatus=T, Freetime=4 → Waspada'];
                default:
                    return ['label' => 'Normal', 'path' => $path, 'leaf_reason' => 'Goout=1, default → Normal'];
            }

        // ── GOOUT = 2 ──────────────────────────────────────────────
        case 2:
            $path[] = ['node' => 'Sex', 'value' => $case['sex']];
            if ($case['sex'] === 'F') {
                return ['label' => 'Normal', 'path' => $path, 'leaf_reason' => 'Goout=2, Sex=F → Normal'];
            }
            // Sex = M
            $path[] = ['node' => 'Studytime', 'value' => $case['studytime']];
            if ($case['studytime'] >= 2) {
                return ['label' => 'Normal',  'path' => $path, 'leaf_reason' => 'Goout=2, Sex=M, Studytime≥2 → Normal'];
            }
            $path[] = ['node' => 'Failures', 'value' => $case['failures']];
            if ($case['failures'] === 0) {
                return ['label' => 'Normal',  'path' => $path, 'leaf_reason' => 'Goout=2, Sex=M, Studytime=1, Failures=0 → Normal'];
            }
            return ['label' => 'Waspada', 'path' => $path, 'leaf_reason' => 'Goout=2, Sex=M, Studytime=1, Failures>0 → Waspada'];

        // ── GOOUT = 3 ──────────────────────────────────────────────
        case 3:
            $path[] = ['node' => 'Sex', 'value' => $case['sex']];
            if ($case['sex'] === 'F') {
                $path[] = ['node' => 'Famrel', 'value' => $case['famrel']];
                if ($case['famrel'] >= 4) {
                    return ['label' => 'Normal',  'path' => $path, 'leaf_reason' => 'Goout=3, Sex=F, Famrel≥4 → Normal'];
                }
                return ['label' => 'Waspada', 'path' => $path, 'leaf_reason' => 'Goout=3, Sex=F, Famrel<4 → Waspada'];
            }
            // Sex = M
            $path[] = ['node' => 'Failures', 'value' => $case['failures']];
            if ($case['failures'] === 0) {
                $path[] = ['node' => 'Studytime', 'value' => $case['studytime']];
                if ($case['studytime'] >= 2) {
                    return ['label' => 'Normal',  'path' => $path, 'leaf_reason' => 'Goout=3, Sex=M, Failures=0, Studytime≥2 → Normal'];
                }
                return ['label' => 'Waspada', 'path' => $path, 'leaf_reason' => 'Goout=3, Sex=M, Failures=0, Studytime=1 → Waspada'];
            }
            return ['label' => 'Waspada', 'path' => $path, 'leaf_reason' => 'Goout=3, Sex=M, Failures>0 → Waspada'];

        // ── GOOUT = 4 ──────────────────────────────────────────────
        case 4:
            $path[] = ['node' => 'Sex', 'value' => $case['sex']];
            if ($case['sex'] === 'F') {
                $path[] = ['node' => 'Absences', 'value' => $case['absences']];
                if ($case['absences'] === 0) {
                    return ['label' => 'Waspada', 'path' => $path, 'leaf_reason' => 'Goout=4, Sex=F, Absences=0 → Waspada'];
                }
                return ['label' => 'Bahaya',  'path' => $path, 'leaf_reason' => 'Goout=4, Sex=F, Absences=1 → Bahaya'];
            }
            // Sex = M
            $path[] = ['node' => 'Failures', 'value' => $case['failures']];
            if ($case['failures'] === 0) {
                $path[] = ['node' => 'Freetime', 'value' => $case['freetime']];
                if ($case['freetime'] <= 3) {
                    return ['label' => 'Waspada', 'path' => $path, 'leaf_reason' => 'Goout=4, Sex=M, Failures=0, Freetime≤3 → Waspada'];
                }
                return ['label' => 'Waspada', 'path' => $path, 'leaf_reason' => 'Goout=4, Sex=M, Failures=0, Freetime>3 → Waspada'];
            }
            return ['label' => 'Bahaya', 'path' => $path, 'leaf_reason' => 'Goout=4, Sex=M, Failures>0 → Bahaya'];

        // ── GOOUT = 5 ──────────────────────────────────────────────
        case 5:
            $path[] = ['node' => 'Sex', 'value' => $case['sex']];
            if ($case['sex'] === 'F') {
                $path[] = ['node' => 'Failures', 'value' => $case['failures']];
                if ($case['failures'] === 0) {
                    return ['label' => 'Waspada', 'path' => $path, 'leaf_reason' => 'Goout=5, Sex=F, Failures=0 → Waspada'];
                }
                return ['label' => 'Bahaya', 'path' => $path, 'leaf_reason' => 'Goout=5, Sex=F, Failures>0 → Bahaya'];
            }
            // Sex = M
            $path[] = ['node' => 'Studytime', 'value' => $case['studytime']];
            if ($case['studytime'] >= 3) {
                return ['label' => 'Waspada', 'path' => $path, 'leaf_reason' => 'Goout=5, Sex=M, Studytime≥3 → Waspada'];
            }
            $path[] = ['node' => 'Failures', 'value' => $case['failures']];
            if ($case['failures'] === 0) {
                return ['label' => 'Waspada', 'path' => $path, 'leaf_reason' => 'Goout=5, Sex=M, Studytime<3, Failures=0 → Waspada'];
            }
            return ['label' => 'Bahaya', 'path' => $path, 'leaf_reason' => 'Goout=5, Sex=M, Studytime<3, Failures>0 → Bahaya'];

        default:
            return ['label' => 'Normal', 'path' => $path, 'leaf_reason' => 'Default → Normal'];
    }
}

/**
 * Struktur pohon untuk visualisasi D3.js
 * Mengembalikan JSON tree structure
 */
function get_tree_structure() {
    return [
        'name' => 'Goout',
        'type' => 'node',
        'gain' => 0.1127,
        'children' => [
            [
                'name' => 'Goout = 1',
                'edge' => '1',
                'type' => 'node',
                'children' => [
                    [
                        'name' => 'Studytime',
                        'type' => 'node',
                        'gain' => 0.2447,
                        'children' => [
                            ['name' => 'Normal',  'type' => 'leaf', 'edge' => '2', 'label' => 'Normal'],
                            ['name' => 'Waspada', 'type' => 'leaf', 'edge' => '3', 'label' => 'Waspada'],
                            ['name' => 'Normal',  'type' => 'leaf', 'edge' => '4', 'label' => 'Normal'],
                            [
                                'name' => 'Studytime = 1',
                                'edge' => '1',
                                'type' => 'node',
                                'children' => [
                                    [
                                        'name' => 'Pstatus',
                                        'type' => 'node',
                                        'gain' => 0.7219,
                                        'children' => [
                                            ['name' => 'Waspada', 'type' => 'leaf', 'edge' => 'A', 'label' => 'Waspada'],
                                            [
                                                'name' => 'Pstatus = T',
                                                'edge' => 'T',
                                                'type' => 'node',
                                                'children' => [
                                                    [
                                                        'name' => 'Freetime',
                                                        'type' => 'node',
                                                        'gain' => 0.2810,
                                                        'children' => [
                                                            ['name' => 'Normal',  'type' => 'leaf', 'edge' => '1,2,3,5', 'label' => 'Normal'],
                                                            ['name' => 'Waspada', 'type' => 'leaf', 'edge' => '4', 'label' => 'Waspada']
                                                        ]
                                                    ]
                                                ]
                                            ]
                                        ]
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ],
            [
                'name' => 'Goout = 2',
                'edge' => '2',
                'type' => 'node',
                'children' => [
                    ['name' => 'Normal', 'type' => 'leaf', 'edge' => 'F', 'label' => 'Normal'],
                    [
                        'name' => 'Sex = M',
                        'edge' => 'M',
                        'type' => 'node',
                        'children' => [
                            ['name' => 'Normal',  'type' => 'leaf', 'edge' => 'Study≥2', 'label' => 'Normal'],
                            ['name' => 'Normal',  'type' => 'leaf', 'edge' => 'Fail=0',  'label' => 'Normal'],
                            ['name' => 'Waspada', 'type' => 'leaf', 'edge' => 'Fail>0',  'label' => 'Waspada']
                        ]
                    ]
                ]
            ],
            [
                'name' => 'Goout = 3',
                'edge' => '3',
                'type' => 'node',
                'children' => [
                    ['name' => 'Normal',  'type' => 'leaf', 'edge' => 'F,Famrel≥4', 'label' => 'Normal'],
                    ['name' => 'Waspada', 'type' => 'leaf', 'edge' => 'F,Famrel<4', 'label' => 'Waspada'],
                    ['name' => 'Normal',  'type' => 'leaf', 'edge' => 'M,Fail=0',   'label' => 'Normal'],
                    ['name' => 'Waspada', 'type' => 'leaf', 'edge' => 'M,Fail>0',   'label' => 'Waspada']
                ]
            ],
            [
                'name' => 'Goout = 4',
                'edge' => '4',
                'type' => 'node',
                'children' => [
                    ['name' => 'Waspada', 'type' => 'leaf', 'edge' => 'F,Abs=0', 'label' => 'Waspada'],
                    ['name' => 'Bahaya',  'type' => 'leaf', 'edge' => 'F,Abs=1', 'label' => 'Bahaya'],
                    ['name' => 'Waspada', 'type' => 'leaf', 'edge' => 'M,Fail=0','label' => 'Waspada'],
                    ['name' => 'Bahaya',  'type' => 'leaf', 'edge' => 'M,Fail>0','label' => 'Bahaya']
                ]
            ],
            [
                'name' => 'Goout = 5',
                'edge' => '5',
                'type' => 'node',
                'children' => [
                    ['name' => 'Waspada', 'type' => 'leaf', 'edge' => 'F,Fail=0', 'label' => 'Waspada'],
                    ['name' => 'Bahaya',  'type' => 'leaf', 'edge' => 'F,Fail>0', 'label' => 'Bahaya'],
                    ['name' => 'Waspada', 'type' => 'leaf', 'edge' => 'M,Study≥3','label' => 'Waspada'],
                    ['name' => 'Waspada', 'type' => 'leaf', 'edge' => 'M,Fail=0', 'label' => 'Waspada'],
                    ['name' => 'Bahaya',  'type' => 'leaf', 'edge' => 'M,Fail>0', 'label' => 'Bahaya']
                ]
            ]
        ]
    ];
}
