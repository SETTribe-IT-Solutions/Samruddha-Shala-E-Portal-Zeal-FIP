<?php
session_start();
header("Content-Type: application/json");

// Restrict access to logged-in CEO only
$user_role = strtoupper($_SESSION['role'] ?? '');
if (empty($_SESSION['user_id']) || empty($_SESSION['username']) || $user_role !== 'CEO') {
    http_response_code(403);
    echo json_encode([
        "status" => false,
        "message" => "Unauthorized access.",
        "error" => "Unauthorized access."
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        "status" => false,
        "message" => "Method not allowed",
        "error" => "Method not allowed"
    ]);
    exit;
}

require_once __DIR__ . '/../include/dbConfig.php';

$created_by = $_SESSION['user_id']; 

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    http_response_code(400);
    echo json_encode(["status" => false, "message" => "Invalid JSON payload.", "error" => "Invalid JSON payload."]);
    exit;
}

$school_name = trim($input['school_name'] ?? '');
$assigned_to = trim($input['assigned_to'] ?? '');
$work_type_id = intval($input['work_type_id'] ?? 0);
$work_name_id = intval($input['work_name_id'] ?? 0);
$additional_notes = trim($input['additional_notes'] ?? '');
$stages = $input['stages'] ?? [];

// Validation
if (empty($school_name)) {
    http_response_code(400);
    echo json_encode(["status" => false, "message" => "School Name is required.", "error" => "School Name is required."]);
    exit;
}
if (empty($assigned_to)) {
    http_response_code(400);
    echo json_encode(["status" => false, "message" => "Assigned To is required.", "error" => "Assigned To is required."]);
    exit;
}
if (!in_array($assigned_to, ['Headmaster', 'Sachiv'], true)) {
    http_response_code(400);
    echo json_encode(["status" => false, "message" => "Invalid Assigned To selection.", "error" => "Invalid Assigned To selection."]);
    exit;
}
if ($work_type_id <= 0) {
    http_response_code(400);
    echo json_encode(["status" => false, "message" => "Work Type is required.", "error" => "Work Type is required."]);
    exit;
}
if ($work_name_id <= 0) {
    http_response_code(400);
    echo json_encode(["status" => false, "message" => "Work Name is required.", "error" => "Work Name is required."]);
    exit;
}
if (empty($stages) || !is_array($stages)) {
    http_response_code(400);
    echo json_encode(["status" => false, "message" => "At least one stage is required.", "error" => "At least one stage is required."]);
    exit;
}

$total_percentage = 0;
foreach ($stages as $stage) {
    if (empty(trim($stage['name'] ?? ''))) {
        http_response_code(400);
        echo json_encode(["status" => false, "message" => "Stage Name is required for all stages.", "error" => "Stage Name is required for all stages."]);
        exit;
    }
    if (!isset($stage['percentage']) || !is_numeric($stage['percentage']) || $stage['percentage'] <= 0) {
        http_response_code(400);
        echo json_encode(["status" => false, "message" => "Percentage must be a valid positive number for all stages.", "error" => "Percentage must be a valid positive number for all stages."]);
        exit;
    }
    $total_percentage += floatval($stage['percentage']);
}

if (abs($total_percentage - 100) > 0.01) {
    http_response_code(400);
    echo json_encode(["status" => false, "message" => "Total stage percentage must equal exactly 100%. (Currently $total_percentage%)", "error" => "Total stage percentage must equal exactly 100%."]);
    exit;
}

// Check if work_type and work_name exist and fetch their names
$stmt_chk_type = mysqli_prepare($conn, "SELECT work_type_name FROM work_type_master WHERE id = ?");
mysqli_stmt_bind_param($stmt_chk_type, "i", $work_type_id);
mysqli_stmt_execute($stmt_chk_type);
$res_type = mysqli_stmt_get_result($stmt_chk_type);
if (mysqli_num_rows($res_type) === 0) {
    http_response_code(400);
    echo json_encode(["status" => false, "message" => "Selected Work Type does not exist.", "error" => "Selected Work Type does not exist."]);
    exit;
}
$row_type = mysqli_fetch_assoc($res_type);
$work_type_name = $row_type['work_type_name'];
mysqli_stmt_close($stmt_chk_type);

$stmt_chk_name = mysqli_prepare($conn, "SELECT work_name FROM work_name_master WHERE id = ? AND work_type_id = ?");
mysqli_stmt_bind_param($stmt_chk_name, "ii", $work_name_id, $work_type_id);
mysqli_stmt_execute($stmt_chk_name);
$res_name = mysqli_stmt_get_result($stmt_chk_name);
if (mysqli_num_rows($res_name) === 0) {
    http_response_code(400);
    echo json_encode(["status" => false, "message" => "Selected Work Name does not exist for this Work Type.", "error" => "Selected Work Name does not exist for this Work Type."]);
    exit;
}
$row_name = mysqli_fetch_assoc($res_name);
$work_name_text = $row_name['work_name'];
mysqli_stmt_close($stmt_chk_name);

// Database Transaction
mysqli_begin_transaction($conn);
try {
    $stmt = mysqli_prepare($conn, "INSERT INTO work_master (school_name, assigned_to, work_type_id, work_name_id, additional_notes, created_by) VALUES (?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "ssiisi", $school_name, $assigned_to, $work_type_id, $work_name_id, $additional_notes, $created_by);
    mysqli_stmt_execute($stmt);
    $work_id = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    $stmt_stage = mysqli_prepare($conn, "INSERT INTO work_stages (work_id, stage_name, stage_percentage) VALUES (?, ?, ?)");
    
    $stage_names = [];
    $stage_pcts = [];
    
    foreach ($stages as $stage) {
        $name = trim($stage['name'] ?? '');
        $pct = floatval($stage['percentage'] ?? 0);
        
        mysqli_stmt_bind_param($stmt_stage, "isd", $work_id, $name, $pct);
        mysqli_stmt_execute($stmt_stage);

        $stage_names[] = $name;
        $stage_pcts[] = $pct;
    }
    mysqli_stmt_close($stmt_stage);

    // Prepare comma-separated strings for ceo_create_stage
    $stages_str = implode(', ', $stage_names);
    $percentages_str = implode(', ', $stage_pcts);

    // Insert into ceo_create_stage (singular)
    $stmt_ceo_stage = mysqli_prepare($conn, "INSERT INTO ceo_create_stage (work_type, work_name, stages, percentages, remarks) VALUES (?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt_ceo_stage, "sssss", $work_type_name, $work_name_text, $stages_str, $percentages_str, $additional_notes);
    mysqli_stmt_execute($stmt_ceo_stage);
    mysqli_stmt_close($stmt_ceo_stage);

    mysqli_commit($conn);
    echo json_encode(["status" => true, "message" => "Work created successfully."]);

} catch (Exception $e) {
    mysqli_rollback($conn);
    http_response_code(500);
    echo json_encode(["status" => false, "message" => "Failed to save work. Error: " . $e->getMessage()]);
}

mysqli_close($conn);
?>
