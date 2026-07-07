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

$work_id = 0;
// Try to get work_id from JSON payload
$input = json_decode(file_get_contents('php://input'), true);
if ($input && isset($input['work_id'])) {
    $work_id = intval($input['work_id']);
} elseif (isset($_POST['id'])) {
    $work_id = intval($_POST['id']);
}

if ($work_id <= 0) {
    http_response_code(400);
    echo json_encode([
        "status" => false,
        "message" => "Missing or invalid id",
        "error" => "Missing or invalid id"
    ]);
    exit;
}

// 1. Fetch work details (work_name and work_type) for propagation
$stmt_get = mysqli_prepare($conn, "SELECT work_name, work_type FROM talukas_school_data WHERE id = ?");
if (!$stmt_get) {
    http_response_code(500);
    echo json_encode(["status" => false, "message" => "Database error preparing statement."]);
    exit;
}
mysqli_stmt_bind_param($stmt_get, "i", $work_id);
mysqli_stmt_execute($stmt_get);
$res_get = mysqli_stmt_get_result($stmt_get);
$work = mysqli_fetch_assoc($res_get);
mysqli_stmt_close($stmt_get);

if (!$work) {
    http_response_code(404);
    echo json_encode([
        "status" => false,
        "message" => "Work record not found."
    ]);
    exit;
}

$work_name = trim($work['work_name']);
$work_type = trim($work['work_type']);

mysqli_begin_transaction($conn);
try {
    // 2. Delete progress entries for this specific work_id
    $stmt_progress = mysqli_prepare($conn, "DELETE FROM hm_work_progress WHERE work_id = ?");
    if (!$stmt_progress) {
        throw new Exception(mysqli_error($conn));
    }
    mysqli_stmt_bind_param($stmt_progress, "i", $work_id);
    if (!mysqli_stmt_execute($stmt_progress)) {
        throw new Exception(mysqli_stmt_error($stmt_progress));
    }
    mysqli_stmt_close($stmt_progress);

    // 3. Delete from amount_utilization matching work_name and work_type
    $stmt_util = mysqli_prepare($conn, "DELETE FROM amount_utilization WHERE TRIM(work_name) = ? AND TRIM(work_type) = ?");
    if ($stmt_util) {
        mysqli_stmt_bind_param($stmt_util, "ss", $work_name, $work_type);
        mysqli_stmt_execute($stmt_util);
        mysqli_stmt_close($stmt_util);
    }

    // 4. Delete from hm_fund_details matching work_name and work_type
    // Check if table exists first (just in case)
    $table_check = mysqli_query($conn, "SHOW TABLES LIKE 'hm_fund_details'");
    if ($table_check && mysqli_num_rows($table_check) > 0) {
        $stmt_fund = mysqli_prepare($conn, "DELETE FROM hm_fund_details WHERE TRIM(work_name) = ? AND TRIM(work_type) = ?");
        if ($stmt_fund) {
            mysqli_stmt_bind_param($stmt_fund, "ss", $work_name, $work_type);
            mysqli_stmt_execute($stmt_fund);
            mysqli_stmt_close($stmt_fund);
        }
    }

    // 5. Soft-delete the work in talukas_school_data by setting is_active = 0
    $stmt_deactivate = mysqli_prepare($conn, "UPDATE talukas_school_data SET is_active = 0 WHERE TRIM(work_name) = ? AND TRIM(work_type) = ?");
    if (!$stmt_deactivate) {
        throw new Exception(mysqli_error($conn));
    }
    mysqli_stmt_bind_param($stmt_deactivate, "ss", $work_name, $work_type);
    if (!mysqli_stmt_execute($stmt_deactivate)) {
        throw new Exception(mysqli_stmt_error($stmt_deactivate));
    }
    mysqli_stmt_close($stmt_deactivate);

    mysqli_commit($conn);
    echo json_encode([
        "status" => true,
        "message" => "Work record and associated data deleted successfully."
    ]);
} catch (Exception $e) {
    mysqli_rollback($conn);
    http_response_code(500);
    echo json_encode([
        "status" => false,
        "message" => "Failed to delete work: " . $e->getMessage(),
        "error" => "Failed to delete work: " . $e->getMessage()
    ]);
}

mysqli_close($conn);
?>
