<?php
session_start();
include '../include/dbConfig.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'HM' && $_SESSION['role'] != 'CEO')) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

$work_id = isset($_GET['work_id']) ? intval($_GET['work_id']) : 0;

if ($work_id > 0) {
    // Fetch the work details
    $work_query = mysqli_query($conn, "SELECT work_name, work_type FROM talukas_school_data WHERE id = $work_id");
    $work_details = mysqli_fetch_assoc($work_query);

    // Fetch the stages progress
    $query = "SELECT stage_no, stage_name, is_completed, FORMAT(progress_percentage, 2) as progress_percentage, live_image, remarks, DATE_FORMAT(updated_date, '%d-%m-%Y %H:%i') as updated_date
              FROM hm_work_progress 
              WHERE work_id = $work_id AND is_completed = 1
              ORDER BY stage_no ASC";
              
    $result = mysqli_query($conn, $query);
    $stages = [];
    
    if ($result) {
        while($row = mysqli_fetch_assoc($result)) {
            $stages[] = $row;
        }
    }
    
    echo json_encode([
        'status' => 'success', 
        'work_name' => $work_details['work_name'] ?? '',
        'work_type' => $work_details['work_type'] ?? '',
        'stages' => $stages
    ]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid Work ID']);
}
?>
