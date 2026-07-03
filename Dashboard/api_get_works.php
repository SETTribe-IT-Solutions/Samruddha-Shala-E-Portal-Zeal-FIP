<?php
header("Content-Type: application/json");
session_start();

// Restrict access to logged-in CEO only
if (empty($_SESSION['user_id']) || empty($_SESSION['username']) || strtoupper($_SESSION['role'] ?? '') !== 'CEO') {
    echo json_encode(["status" => false, "message" => "Unauthorized access."]);
    exit;
}

require_once '../include/dbConfig.php';

// Fetch all works
$sql_works = "SELECT wm.id, wm.school_name, wm.assigned_to, wm.work_type_id, wm.work_name_id, wm.additional_notes,
                     wtm.work_type_name, wnm.work_name
              FROM work_master wm
              LEFT JOIN work_type_master wtm ON wm.work_type_id = wtm.id
              LEFT JOIN work_name_master wnm ON wm.work_name_id = wnm.id
              ORDER BY wm.id DESC";

$res_works = mysqli_query($conn, $sql_works);
if (!$res_works) {
    echo json_encode(["status" => false, "message" => "Failed to fetch works: " . mysqli_error($conn)]);
    exit;
}

$works = [];
while ($row = mysqli_fetch_assoc($res_works)) {
    $row['id'] = intval($row['id']);
    $row['work_type_id'] = intval($row['work_type_id']);
    $row['work_name_id'] = intval($row['work_name_id']);
    $row['stages'] = [];
    $works[$row['id']] = $row;
}

// Fetch all stages
if (!empty($works)) {
    $work_ids_str = implode(',', array_keys($works));
    $sql_stages = "SELECT id, work_id, stage_name, stage_percentage 
                   FROM work_stages 
                   WHERE work_id IN ($work_ids_str)
                   ORDER BY id ASC";
    
    $res_stages = mysqli_query($conn, $sql_stages);
    if ($res_stages) {
        while ($row = mysqli_fetch_assoc($res_stages)) {
            $work_id = intval($row['work_id']);
            if (isset($works[$work_id])) {
                $works[$work_id]['stages'][] = [
                    'id' => intval($row['id']),
                    'name' => $row['stage_name'],
                    'percentage' => floatval($row['stage_percentage'])
                ];
            }
        }
    }
}

echo json_encode([
    "status" => true,
    "data" => array_values($works)
]);

mysqli_close($conn);
?>
