<?php
session_start();
header('Content-Type: application/json');

if (empty($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action_type = $_POST['action_type'] ?? '';
    $work_name = $_POST['work_name'] ?? '';
    $taluka = $_POST['taluka'] ?? '';
    $school = $_POST['school'] ?? '';
    $message = $_POST['message'] ?? '';
    $user_id = $_SESSION['user_id'];

    if (empty($action_type) || empty($work_name)) {
        echo json_encode(['status' => 'error', 'message' => 'Missing data']);
        exit();
    }

    $host = "82.25.121.144";
    $db_user = "u196817721_S_Eportal_U";
    $db_pass = "Sam_shalaEportal@2026";
    $db_name = "u196817721_S_shalaEportal";
    $conn = mysqli_connect($host, $db_user, $db_pass, $db_name);

    if (!$conn) {
        echo json_encode(['status' => 'error', 'message' => 'DB connection failed']);
        exit();
    }
    
    // Set default timezone for dates
    date_default_timezone_set('Asia/Kolkata');
    $current_date = date('Y-m-d H:i:s');
    $status = 'Unread';
    $target_user_id = 0; // Or determine target HM user ID if logic exists
    $work_id = 0; // If you have work_id, set it. Defaults to 0 since we only have work_name from frontend right now.
    $duration_days = 0;
    $stage_name = '';

    // Insert the message into the reminder_blocker table
    $stmt = $conn->prepare("INSERT INTO reminder_blocker 
        (created_date, duration_days, hm_reply, message, school_name, sender_id, stage_name, status, taluka_name, target_user_id, type, updated_date, work_id, work_name) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
    $hm_reply = '';
    
    $stmt->bind_param("sisssisssissis", 
        $current_date, $duration_days, $hm_reply, $message, $school, $user_id, $stage_name, $status, $taluka, $target_user_id, $action_type, $current_date, $work_id, $work_name
    );
    
    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Message saved successfully']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to save message: ' . $stmt->error]);
    }

    $stmt->close();
    mysqli_close($conn);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
}
?>
