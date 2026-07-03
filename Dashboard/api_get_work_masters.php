<?php
header("Content-Type: application/json");
require_once __DIR__ . '/../include/dbConfig.php';

$work_types = [];
$res_types = mysqli_query($conn, "SELECT id, work_type_name FROM work_type_master WHERE status = 'Active'");
if ($res_types) {
    while ($row = mysqli_fetch_assoc($res_types)) {
        $work_types[] = $row;
    }
}

$work_names = [];
$res_names = mysqli_query($conn, "SELECT id, work_type_id, work_name FROM work_name_master WHERE status = 'Active'");
if ($res_names) {
    while ($row = mysqli_fetch_assoc($res_names)) {
        $work_names[] = $row;
    }
}

echo json_encode([
    "status" => true,
    "work_types" => $work_types,
    "work_names" => $work_names
]);

mysqli_close($conn);
?>
