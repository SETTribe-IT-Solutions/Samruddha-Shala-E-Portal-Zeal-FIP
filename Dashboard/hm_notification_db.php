<?php
session_start();

if(empty($_SESSION['user_id']) || empty($_SESSION['username']) || $_SESSION['role'] != 'HM'){
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized Access']);
    exit();
}

include '../include/dbConfig.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $notif_id = isset($_POST['notif_id']) ? intval($_POST['notif_id']) : 0;
    $hm_reply = isset($_POST['hm_reply']) ? trim($_POST['hm_reply']) : '';
    $hm_id = $_SESSION['user_id'];
    
    if($notif_id <= 0 || empty($hm_reply)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid input data']);
        exit();
    }
    
    // Check if notification exists
    $checkQuery = "SELECT id FROM reminder_blocker WHERE id = ?";
    $stmt = $conn->prepare($checkQuery);
    if($stmt) {
        $stmt->bind_param("i", $notif_id);
        $stmt->execute();
        $res = $stmt->get_result();
        if($res->num_rows === 0) {
            echo json_encode(['status' => 'error', 'message' => 'Notification not found or access denied']);
            $stmt->close();
            exit();
        }
        $stmt->close();
    }
    
    // Update the hm_reply column
    $updateQuery = "UPDATE reminder_blocker SET hm_reply = ?, updated_date = NOW() WHERE id = ?";
    $stmtUpdate = $conn->prepare($updateQuery);
    if($stmtUpdate) {
        $stmtUpdate->bind_param("si", $hm_reply, $notif_id);
        if($stmtUpdate->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Your response has been saved successfully.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Database error. Could not save response.']);
        }
        $stmtUpdate->close();
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database preparation error.']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
}
?>
