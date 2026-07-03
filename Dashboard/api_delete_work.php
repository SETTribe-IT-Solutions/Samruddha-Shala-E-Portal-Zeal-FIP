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
if ($work_id <= 0) {
    echo json_encode(["status" => false, "message" => "Invalid work ID."]);
    exit;
}

mysqli_begin_transaction($conn);
try {
    // Delete stages first
    $stmt_stages = mysqli_prepare($conn, "DELETE FROM work_stages WHERE work_id = ?");
    mysqli_stmt_bind_param($stmt_stages, "i", $work_id);
    mysqli_stmt_execute($stmt_stages);
    mysqli_stmt_close($stmt_stages);

    // Delete work
    $stmt_work = mysqli_prepare($conn, "DELETE FROM work_master WHERE id = ?");
    mysqli_stmt_bind_param($stmt_work, "i", $work_id);
    mysqli_stmt_execute($stmt_work);
    mysqli_stmt_close($stmt_work);

    mysqli_commit($conn);
    echo json_encode(["status" => true, "message" => "Work and its stages deleted successfully."]);
} catch (Exception $e) {
    mysqli_rollback($conn);
    echo json_encode(["status" => false, "message" => "Failed to delete work: " . $e->getMessage()]);
}

mysqli_close($conn);
?>
