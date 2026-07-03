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

mysqli_begin_transaction($conn);
try {
    // Delete stages first
    $stmt_stages = mysqli_prepare($conn, "DELETE FROM work_stages WHERE work_id = ?");
    if (!$stmt_stages) {
        throw new Exception(mysqli_error($conn));
    }
    mysqli_stmt_bind_param($stmt_stages, "i", $work_id);
    if (!mysqli_stmt_execute($stmt_stages)) {
        throw new Exception(mysqli_stmt_error($stmt_stages));
    }
    mysqli_stmt_close($stmt_stages);

    // Delete work
    $stmt_work = mysqli_prepare($conn, "DELETE FROM work_master WHERE id = ?");
    if (!$stmt_work) {
        throw new Exception(mysqli_error($conn));
    }
    mysqli_stmt_bind_param($stmt_work, "i", $work_id);
    if (!mysqli_stmt_execute($stmt_work)) {
        throw new Exception(mysqli_stmt_error($stmt_work));
    }
    mysqli_stmt_close($stmt_work);

    mysqli_commit($conn);
    echo json_encode([
        "status" => true,
        "message" => "Work and its stages deleted successfully."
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
