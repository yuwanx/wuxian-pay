<?php
error_reporting(0);
header('Content-Type: application/json; charset=UTF-8');

echo json_encode([
    'installed' => function_exists('sg_load')
]);
