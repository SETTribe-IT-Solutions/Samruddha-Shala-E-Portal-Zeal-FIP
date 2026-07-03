<?php
header("Content-Type: application/json");
session_start();

// Restrict access to logged-in CEO only
if (empty($_SESSION['user_id']) || empty($_SESSION['username']) || strtoupper($_SESSION['role'] ?? '') !== 'CEO') {
    echo json_encode(["status" => false, "message" => "Unauthorized access."]);
    exit;
}

require_once '../include/dbConfig.php';

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    echo json_encode(["status" => false, "message" => "Invalid JSON payload."]);
    exit;
}

$work_id = intval($input['work_id'] ?? 0);
$school_name = trim($input['school_name'] ?? '');
$assigned_to = trim($input['assigned_to'] ?? '');
$work_type_id = intval($input['work_type_id'] ?? 0);
$work_name_id = intval($input['work_name_id'] ?? 0);
$additional_notes = trim($input['additional_notes'] ?? '');
$stages = $input['stages'] ?? [];

// Validation
if ($work_id <= 0) {
    echo json_encode(["status" => false, "message" => "Invalid work ID."]);
    exit;
}
if (empty($school_name)) {
    echo json_encode(["status" => false, "message" => "School Name is required."]);
    exit;
}
if (empty($assigned_to)) {
    echo json_encode(["status" => false, "message" => "Assigned To is required."]);
    exit;
}
if (!in_array($assigned_to, ['Headmaster', 'Sachiv'], true)) {
    echo json_encode(["status" => false, "message" => "Invalid Assigned To selection."]);
    exit;
}
if ($work_type_id <= 0) {
    echo json_encode(["status" => false, "message" => "Work Type is required."]);
    exit;
}
if ($work_name_id <= 0) {
    echo json_encode(["status" => false, "message" => "Work Name is required."]);
    exit;
}
if (empty($stages) || !is_array($stages)) {
    echo json_encode(["status" => false, "message" => "At least one stage is required."]);
    exit;
}

$total_percentage = 0;
foreach ($stages as $stage) {
    if (empty(trim($stage['name']))) {
        echo json_encode(["status" => false, "message" => "Stage Name is required for all stages."]);
        exit;
    }
    if (!is_numeric($stage['percentage']) || $stage['percentage'] <= 0) {
        echo json_encode(["status" => false, "message" => "Percentage must be a valid positive number for all stages."]);
        exit;
    }
    $total_percentage += floatval($stage['percentage']);
}

if (abs($total_percentage - 100) > 0.01) {
    echo json_encode(["status" => false, "message" => "Total stage percentage must equal exactly 100%. (Currently $total_percentage%)"]);
    exit;
}

// Check if work_type and work_name exist and fetch their names
$res_type = mysqli_query($conn, "SELECT work_type_name FROM work_type_master WHERE id = $work_type_id");
if (mysqli_num_rows($res_type) === 0) {
    echo json_encode(["status" => false, "message" => "Selected Work Type does not exist."]);
    exit;
}
$row_type = mysqli_fetch_assoc($res_type);
$work_type_name = $row_type['work_type_name'];

$res_name = mysqli_query($conn, "SELECT work_name FROM work_name_master WHERE id = $work_name_id AND work_type_id = $work_type_id");
if (mysqli_num_rows($res_name) === 0) {
    echo json_encode(["status" => false, "message" => "Selected Work Name does not exist for this Work Type."]);
    exit;
}
$row_name = mysqli_fetch_assoc($res_name);
$work_name_text = $row_name['work_name'];

// Database Transaction
mysqli_begin_transaction($conn);
try {
    // 1. Update work_master
    $stmt = mysqli_prepare($conn, "UPDATE work_master SET school_name = ?, assigned_to = ?, work_type_id = ?, work_name_id = ?, additional_notes = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "ssiisi", $school_name, $assigned_to, $work_type_id, $work_name_id, $additional_notes, $work_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // 2. Delete existing stages
    $stmt_del = mysqli_prepare($conn, "DELETE FROM work_stages WHERE work_id = ?");
    mysqli_stmt_bind_param($stmt_del, "i", $work_id);
    mysqli_stmt_execute($stmt_del);
    mysqli_stmt_close($stmt_del);

    // 3. Insert new stages
    $stmt_stage = mysqli_prepare($conn, "INSERT INTO work_stages (work_id, stage_name, stage_percentage) VALUES (?, ?, ?)");
    foreach ($stages as $stage) {
        $name = trim($stage['name']);
        $pct = floatval($stage['percentage']);
        mysqli_stmt_bind_param($stmt_stage, "isd", $work_id, $name, $pct);
        mysqli_stmt_execute($stmt_stage);
    }
    mysqli_stmt_close($stmt_stage);

    mysqli_commit($conn);
    echo json_encode(["status" => true, "message" => "Work updated successfully."]);

} catch (Exception $e) {
    mysqli_rollback($conn);
    echo json_encode(["status" => false, "message" => "Failed to update work: " . $e->getMessage()]);
}

mysqli_close($conn);
?>
