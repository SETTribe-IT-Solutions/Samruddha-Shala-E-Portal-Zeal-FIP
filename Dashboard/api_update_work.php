<?php
session_start();
header("Content-Type: application/json");

// Restrict access to logged-in CEO or HM
$user_role = strtoupper($_SESSION['role'] ?? '');
if (empty($_SESSION['user_id']) || empty($_SESSION['username']) || !in_array($user_role, ['CEO', 'HM'])) {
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

$is_json = false;
$input = [];

// Determine input content type
$contentType = isset($_SERVER["CONTENT_TYPE"]) ? trim($_SERVER["CONTENT_TYPE"]) : '';
if (strpos($contentType, 'application/json') !== false) {
    $is_json = true;
    $input = json_decode(file_get_contents('php://input'), true);
} else {
    $input = $_POST;
}

if (!$input) {
    http_response_code(400);
    echo json_encode([
        "status" => false,
        "message" => "Invalid request payload.",
        "error" => "Invalid request payload."
    ]);
    exit;
}

$work_id = 0;
if (isset($input['work_id'])) {
    $work_id = intval($input['work_id']);
} elseif (isset($input['id'])) {
    $work_id = intval($input['id']);
}

if ($work_id <= 0) {
    http_response_code(400);
    echo json_encode([
        "status" => false,
        "message" => "Invalid work ID.",
        "error" => "Invalid work ID."
    ]);
    exit;
}

$school_name = isset($input['school_name']) ? trim($input['school_name']) : null;
$assigned_to = isset($input['assigned_to']) ? trim($input['assigned_to']) : null;
$work_type_id = isset($input['work_type_id']) ? intval($input['work_type_id']) : null;
$work_name_id = isset($input['work_name_id']) ? intval($input['work_name_id']) : null;
$status = isset($input['status']) ? trim($input['status']) : null;
$additional_notes = isset($input['additional_notes']) ? trim($input['additional_notes']) : null;
$stages = isset($input['stages']) ? $input['stages'] : null;

// Validation
if ($school_name !== null && empty($school_name)) {
    http_response_code(400);
    echo json_encode(["status" => false, "message" => "School Name is required.", "error" => "School Name is required."]);
    exit;
}
if ($assigned_to !== null) {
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
}
if ($work_type_id !== null && $work_type_id <= 0) {
    http_response_code(400);
    echo json_encode(["status" => false, "message" => "Work Type is required.", "error" => "Work Type is required."]);
    exit;
}
if ($work_name_id !== null && $work_name_id <= 0) {
    http_response_code(400);
    echo json_encode(["status" => false, "message" => "Work Name is required.", "error" => "Work Name is required."]);
    exit;
}

if ($stages !== null) {
    if (!is_array($stages) || empty($stages)) {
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
}

// Check if work_type and work_name exist
if ($work_type_id !== null && $work_name_id !== null) {
    $stmt_chk_type = mysqli_prepare($conn, "SELECT work_type_name FROM work_type_master WHERE id = ?");
    mysqli_stmt_bind_param($stmt_chk_type, "i", $work_type_id);
    mysqli_stmt_execute($stmt_chk_type);
    $res_type = mysqli_stmt_get_result($stmt_chk_type);
    if (mysqli_num_rows($res_type) === 0) {
        http_response_code(400);
        echo json_encode(["status" => false, "message" => "Selected Work Type does not exist.", "error" => "Selected Work Type does not exist."]);
        exit;
    }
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
    mysqli_stmt_close($stmt_chk_name);
}

$fields = [];
$params = [];
$types = '';

if ($school_name !== null) {
    $fields[] = 'school_name = ?';
    $params[] = $school_name;
    $types .= 's';
}
if ($assigned_to !== null) {
    $fields[] = 'assigned_to = ?';
    $params[] = $assigned_to;
    $types .= 's';
}
if ($work_type_id !== null) {
    $fields[] = 'work_type_id = ?';
    $params[] = $work_type_id;
    $types .= 'i';
}
if ($work_name_id !== null) {
    $fields[] = 'work_name_id = ?';
    $params[] = $work_name_id;
    $types .= 'i';
}
if ($status !== null) {
    $fields[] = 'status = ?';
    $params[] = $status;
    $types .= 's';
}
if ($additional_notes !== null) {
    $fields[] = 'additional_notes = ?';
    $params[] = $additional_notes;
    $types .= 's';
}

if (empty($fields) && $stages === null) {
    echo json_encode(["status" => true, "message" => "Nothing to update."]);
    exit;
}

mysqli_begin_transaction($conn);
try {
    if (!empty($fields)) {
        $sql = 'UPDATE work_master SET ' . implode(', ', $fields) . ' WHERE id = ?';
        $params[] = $work_id;
        $types .= 'i';

        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) {
            throw new Exception("Prepare update failed: " . mysqli_error($conn));
        }

        $stmt->bind_param($types, ...$params);
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception(mysqli_stmt_error($stmt));
        }
        mysqli_stmt_close($stmt);
    }

    if ($stages !== null) {
        $stmt_del = mysqli_prepare($conn, "DELETE FROM work_stages WHERE work_id = ?");
        if (!$stmt_del) {
            throw new Exception("Prepare delete stages failed: " . mysqli_error($conn));
        }
        mysqli_stmt_bind_param($stmt_del, "i", $work_id);
        if (!mysqli_stmt_execute($stmt_del)) {
            throw new Exception(mysqli_stmt_error($stmt_del));
        }
        mysqli_stmt_close($stmt_del);

        $stmt_stage = mysqli_prepare($conn, "INSERT INTO work_stages (work_id, stage_name, stage_percentage) VALUES (?, ?, ?)");
        if (!$stmt_stage) {
            throw new Exception("Prepare insert stages failed: " . mysqli_error($conn));
        }
        foreach ($stages as $stage) {
            $name = trim($stage['name'] ?? '');
            $pct = floatval($stage['percentage'] ?? 0);
            mysqli_stmt_bind_param($stmt_stage, "isd", $work_id, $name, $pct);
            if (!mysqli_stmt_execute($stmt_stage)) {
                throw new Exception(mysqli_stmt_error($stmt_stage));
            }
        }
        mysqli_stmt_close($stmt_stage);
    }

    mysqli_commit($conn);
    echo json_encode(["status" => true, "message" => "Work updated successfully."]);

} catch (Exception $e) {
    mysqli_rollback($conn);
    http_response_code(500);
    echo json_encode([
        "status" => false,
        "message" => "Failed to update work: " . $e->getMessage(),
        "error" => "Failed to update work: " . $e->getMessage()
    ]);
}

mysqli_close($conn);
?>
