<?php
$GLOBALS['weights'] = [
    'sex'       => 0.05715689,
    'address'   => 0.01037038,
    'pstatus'   => 0.00208364,
    'studytime' => 0.05358427,
    'failures'  => 0.01942480,
    'romantic'  => 0.00697777,
    'famrel'    => 0.03240670,
    'freetime'  => 0.03977320,
    'goout'     => 0.11276841,
    'absences'  => 0.01939174,
];

$GLOBALS['total_weight'] = array_sum($GLOBALS['weights']);

$GLOBALS['ordinal_ranges'] = [
    'studytime' => 3,
    'failures'  => 3,
    'famrel'    => 4,
    'freetime'  => 4,
    'goout'     => 4,
];

$GLOBALS['nominal_attrs'] = ['sex', 'address', 'pstatus', 'romantic', 'absences'];