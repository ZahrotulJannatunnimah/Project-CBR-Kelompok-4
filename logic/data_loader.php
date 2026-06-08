<?php
require_once __DIR__ . '/koneksi.php';

function load_base_cases() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM basis_kasus ORDER BY id ASC");
    $cases = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $cases[] = [
            'id'        => (int)$row['id'],
            'sex'       => $row['sex'],
            'address'   => $row['address'],
            'pstatus'   => $row['pstatus'],
            'studytime' => (int)$row['studytime'],
            'failures'  => (int)$row['failures'],
            'romantic'  => $row['romantic'],
            'famrel'    => (int)$row['famrel'],
            'freetime'  => (int)$row['freetime'],
            'goout'     => (int)$row['goout'],
            'absences'  => (int)$row['absences'],
            'label'     => $row['label'],
        ];
    }
    return $cases;
}