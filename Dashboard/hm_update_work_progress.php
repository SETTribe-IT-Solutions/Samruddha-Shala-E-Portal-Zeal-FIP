<?php
session_start();

if(empty($_SESSION['user_id']) || empty($_SESSION['username'])){
    header("Location: ../login.php");
    exit();
}

if($_SESSION['role'] != 'HM'){
    header("Location: ../login.php");
    exit();
}

include '../include/dbConfig.php';

$success_msg = '';
$error_msg = '';

$hm_id = $_SESSION['user_id'];
$userQuery = "SELECT taluka, school_name FROM users WHERE id = '$hm_id'";
$userRes = mysqli_query($conn, $userQuery);
$userData = mysqli_fetch_assoc($userRes) ?: [];
$hmTaluka = $userData['taluka'] ?? '';
$hmSchool = $userData['school_name'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $work_id = mysqli_real_escape_string($conn, $_POST['work_name']);
    $stages = $_POST['stage_name'] ?? [];
    $percentages = $_POST['percentage'] ?? [];
    $is_completed = $_POST['is_completed'] ?? [];

    $remarks = $_POST['remarks'] ?? [];

    if (!empty($work_id)) {
        // Resolve CEO Work ID to talukas_school_data ID
        if (strpos($work_id, 'ceo_') === 0) {
            $ceo_id = substr($work_id, 4);
            $ceo_query = mysqli_query($conn, "SELECT work_name, work_type FROM ceo_create_stage WHERE id = '$ceo_id'");
            if ($ceo_row = mysqli_fetch_assoc($ceo_query)) {
                $w_name = mysqli_real_escape_string($conn, trim($ceo_row['work_name']));
                $w_type = mysqli_real_escape_string($conn, trim($ceo_row['work_type']));
                $hmTaluka_esc = mysqli_real_escape_string($conn, $hmTaluka);
                $hmSchool_esc = mysqli_real_escape_string($conn, $hmSchool);
                
                $insert_sql = "INSERT INTO talukas_school_data (school_name, taluka_name, work_name, work_type, fund_source, is_active, created_date, updated_date) 
                               VALUES ('$hmSchool_esc', '$hmTaluka_esc', '$w_name', '$w_type', 'Not Specified', 1, NOW(), NOW())";
                mysqli_query($conn, $insert_sql);
                $work_id = mysqli_insert_id($conn);
            }
        }
        for ($i = 0; $i < 4; $i++) {
            $stage_name = mysqli_real_escape_string($conn, $stages[$i] ?? '');
            $pct = isset($percentages[$i]) && $percentages[$i] !== '' ? (float)$percentages[$i] : 0;
            $completed = isset($is_completed[$i]) ? 1 : 0;
            $stage_no = $i + 1;
            
            $remark = mysqli_real_escape_string($conn, $remarks[$i] ?? '');
            
            // Handle file upload
            $image_path = '';
            $base64_img = $_POST['live_image_base64'][$i] ?? '';
            
            if ($completed == 1 && !empty($base64_img)) {
                $base64_array = explode("|||", $base64_img);
                $uploaded_files = [];
                
                foreach ($base64_array as $single_base64) {
                    if (empty($single_base64)) continue;
                    $image_parts = explode(";base64,", $single_base64);
                    if (count($image_parts) == 2) {
                        $image_type_aux = explode("image/", $image_parts[0]);
                        $image_type = $image_type_aux[1] ?? 'jpeg';
                        $image_base64 = base64_decode($image_parts[1]);
                        
                        $target_dir = "../uploads/progress/";
                        if (!is_dir($target_dir)) {
                            mkdir($target_dir, 0777, true);
                        }
                        
                        $file_name = "work_" . $work_id . "_stage_" . $stage_no . "_" . time() . "_" . uniqid() . "." . $image_type;
                        $target_file = $target_dir . $file_name;
                        
                        if (file_put_contents($target_file, $image_base64)) {
                            $uploaded_files[] = "uploads/progress/" . $file_name;
                        }
                    }
                }
                
                if (!empty($uploaded_files)) {
                    $image_path = implode(", ", $uploaded_files);
                }
            }

            if (!empty($stage_name) && $completed == 1) {
                $sql = "INSERT INTO hm_work_progress (work_id, stage_no, stage_name, is_completed, progress_percentage, live_image, remarks, created_date, updated_date) 
                        VALUES ('$work_id', '$stage_no', '$stage_name', '$completed', '$pct', '$image_path', '$remark', NOW(), NOW())
                        ON DUPLICATE KEY UPDATE 
                        stage_name = VALUES(stage_name), 
                        is_completed = VALUES(is_completed), 
                        progress_percentage = VALUES(progress_percentage), 
                        live_image = IF('$image_path' != '', VALUES(live_image), live_image),
                        remarks = VALUES(remarks),
                        updated_date = NOW()";
                mysqli_query($conn, $sql);
            }
        }
        $success_msg = "Work progress submitted successfully!";
    } else {
        $error_msg = "Please select a work name.";
    }
}

$hmTaluka_esc = mysqli_real_escape_string($conn, $hmTaluka);
$hmSchool_esc = mysqli_real_escape_string($conn, $hmSchool);

$works = [];
$work_types = [];

// 1. Fetch works from ceo_create_stage
$ceo_query = mysqli_query($conn, "SELECT id, TRIM(work_name) as work_name, TRIM(work_type) as work_type FROM ceo_create_stage ORDER BY work_name ASC");
while($row = mysqli_fetch_assoc($ceo_query)) {
    $works['ceo_'.$row['id']] = [
        'id' => 'ceo_' . $row['id'],
        'work_name' => $row['work_name'],
        'work_type' => $row['work_type']
    ];
    $wt_normalized = strtoupper($row['work_type']) === 'CIVILIAN' ? 'Civilian' : (strtoupper($row['work_type']) === 'NON_CIVILIAN' || strtoupper($row['work_type']) === 'NON-CIVILIAN' ? 'Non-Civilian' : $row['work_type']);
    $work_types[] = $wt_normalized;
}

// 2. Fetch works from talukas_school_data for this HM
if ($hmTaluka !== '' && $hmSchool !== '') {
    $tsd_query = mysqli_query($conn, "SELECT MIN(id) as id, TRIM(work_name) as work_name, TRIM(work_type) as work_type FROM talukas_school_data WHERE taluka_name = '$hmTaluka_esc' AND school_name = '$hmSchool_esc' GROUP BY TRIM(work_name), TRIM(work_type)");
    while($row = mysqli_fetch_assoc($tsd_query)) {
        $found_ceo = false;
        foreach ($works as $ceo_key => $w) {
            if ($w['work_name'] === $row['work_name'] && strtoupper($w['work_type']) === strtoupper($row['work_type'])) {
                $works[$ceo_key]['id'] = $row['id'];
                $found_ceo = true;
                break;
            }
        }
        
        if (!$found_ceo) {
            $works['tsd_'.$row['id']] = [
                'id' => $row['id'],
                'work_name' => $row['work_name'],
                'work_type' => $row['work_type']
            ];
            $wt_normalized = strtoupper($row['work_type']) === 'CIVILIAN' ? 'Civilian' : (strtoupper($row['work_type']) === 'NON_CIVILIAN' || strtoupper($row['work_type']) === 'NON-CIVILIAN' ? 'Non-Civilian' : $row['work_type']);
            $work_types[] = $wt_normalized;
        }
    }
}
$works = array_values($works);
$work_types = array_unique($work_types);
sort($work_types);
usort($works, function($a, $b) {
    return strcmp($a['work_name'], $b['work_name']);
});

// Fetch CEO defined stages mapped by work name
$ceo_stages = [];
$ceo_query = mysqli_query($conn, "SELECT work_name, stages, percentages FROM ceo_create_stage");
if ($ceo_query) {
    while($row = mysqli_fetch_assoc($ceo_query)) {
        $ceo_stages[trim($row['work_name'])] = [
            'stages' => array_map('trim', explode(',', $row['stages'])),
            'percentages' => array_map('trim', explode(',', $row['percentages']))
        ];
    }
}

// Fetch existing progress
$existing_progress = [];
if ($hmTaluka !== '' && $hmSchool !== '') {
    $prog_sql = "
        SELECT p.work_id, p.stage_no, p.is_completed, p.live_image, p.remarks 
        FROM hm_work_progress p
        JOIN talukas_school_data t ON p.work_id = t.id
        WHERE t.taluka_name = '" . mysqli_real_escape_string($conn, $hmTaluka) . "' 
          AND t.school_name = '" . mysqli_real_escape_string($conn, $hmSchool) . "'
          AND p.is_completed = 1
    ";
} else {
    $prog_sql = "SELECT work_id, stage_no, is_completed, live_image, remarks FROM hm_work_progress WHERE is_completed = 1";
}
$prog_query = mysqli_query($conn, $prog_sql);
if ($prog_query) {
    while($row = mysqli_fetch_assoc($prog_query)) {
        $existing_progress[$row['work_id']][$row['stage_no']] = [
            'is_completed' => $row['is_completed'],
            'live_image' => $row['live_image'],
            'remarks' => $row['remarks']
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Samruddha Shala E-Portal - Update Work Progress</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- CSS -->
    <link href="../css/sidebar.css" rel="stylesheet">
    <link href="css/hm_dashboard.css?v=2.1.4" rel="stylesheet">

    <style>
        #content, .hm-main-content {
            overflow-y: auto !important;
            min-height: 0 !important;
        }
        .title-underline {
            height: 3px; 
            background-color: #6a1b9a; 
            margin: 0 auto; 
            border-radius: 2px;
        }
        .stage-circle {
            width: 28px; 
            height: 28px; 
            border-radius: 50%; 
            background: linear-gradient(135deg, #6a1b9a 0%, #8e44ad 100%); 
            font-weight: 700; 
            font-size: 14px;
            display: flex;
            justify-content: center;
            align-items: center;
            color: white;
        }
        .btn-save {
            background: linear-gradient(135deg, #6a1b9a 0%, #8e44ad 100%);
            color: white;
            border: none;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px rgba(106, 27, 154, 0.2);
        }
        .btn-save:hover {
            background: linear-gradient(135deg, #5b1689 0%, #7d3c98 100%);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(106, 27, 154, 0.3);
        }
        
        /* Mobile View Overrides for Stage Row Layout */
        @media (max-width: 576px) {
            .stage-row .input-group {
                width: 80px !important;
            }
            .stage-row .me-3 {
                margin-right: 6px !important;
            }
            .stage-row .form-control {
                padding-left: 6px !important;
                padding-right: 6px !important;
                font-size: 12px !important;
            }
            .stage-row .input-group-text {
                padding-left: 6px !important;
                padding-right: 6px !important;
                font-size: 12px !important;
            }
            .stage-row .stage-circle {
                width: 22px;
                height: 22px;
                font-size: 11px;
            }
            .stage-row .form-check-input {
                width: 18px !important;
                height: 18px !important;
            }
        }
    </style>
</head>

<body class="hm-dashboard-page">

<div id="wrapper">

    <!-- Sidebar -->
    <?php include '../include/sidebar.php'; ?>

    <!-- Main Content -->
    <div id="content">

        <!-- Fixed Header -->
        <div class="hm-fixed-header">
            <?php include '../include/website_header.php'; ?>
        </div>
        
        <div class="hm-main-content">
            <!-- Header Top Bar (Page Title Banner) -->
            <div class="page-title-banner m-3">
                <div class="d-flex align-items-center">
                    <!-- Mobile Sidebar Toggle -->
                    <button class="btn btn-menu d-lg-none me-3" type="button" onclick="toggleSidebar()" aria-label="Toggle Sidebar">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <h4 class="mb-0 fw-bold" data-i18n="spTitle">Update Stage Progress</h4>
                </div>
                
                <div class="hm-lang-switch-wrapper">
                    <span class="lang-label eng-label active">EN</span>
                    <label class="hm-switch">
                        <input type="checkbox" id="hmLangToggle" onchange="window.switchLanguage(this.checked ? 'mar' : 'eng')">
                        <span class="hm-slider"></span>
                    </label>
                    <span class="lang-label mar-label">मराठी</span>
                </div>
            </div>

            <?php if(!empty($success_msg)): ?>
                <div class="alert alert-success alert-dismissible fade show m-3 mb-0" role="alert">
                    <i class="fa-solid fa-circle-check me-2"></i> <?php echo $success_msg; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            <?php if(!empty($error_msg)): ?>
                <div class="alert alert-danger alert-dismissible fade show m-3 mb-0" role="alert">
                    <i class="fa-solid fa-circle-exclamation me-2"></i> <?php echo $error_msg; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="container-fluid p-0 flex-grow-1 d-flex flex-column" style="overflow: hidden;">
                
                <div class="pt-1 pb-2 px-4 flex-grow-1 d-flex flex-column">
                    
                    <div class="hm-card p-4" style="width: 100%; border-radius: 20px;">
                        <form id="progressForm" action="" method="POST" enctype="multipart/form-data" onsubmit="return validateForm(event)">

                        <!-- General Information -->
                        <div class="mb-3 border rounded-4 p-3" style="border-color: #e2e8f0 !important;">
                            <div class="text-center mb-3">
                                <h5 class="fw-bold mb-2" style="color: #1e293b;" data-i18n="spGeneralInfo">General Information</h5>
                                <div class="title-underline" style="width: 150px;"></div>
                            </div>

                            <div class="row g-4">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold" style="color: #334155; font-size: 14px;" data-i18n="spWorkType">Work Type <span class="text-danger">*</span></label>
                                    <select name="work_type" id="work_type" class="form-select py-2" style="border-radius: 8px; border: 1px solid #cbd5e1;" required onchange="filterWorkNames()">
                                        <option value="" data-i18n="spSelectWorkType">-- Select Work Type --</option>
                                        <?php foreach($work_types as $wt): ?>
                                            <option value="<?php echo htmlspecialchars($wt); ?>"><?php echo htmlspecialchars($wt); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold" style="color: #334155; font-size: 14px;" data-i18n="spWorkName">Work Name <span class="text-danger">*</span></label>
                                    <select name="work_name" id="work_name" class="form-select py-2" style="border-radius: 8px; border: 1px solid #cbd5e1;" required onchange="autofillStages()">
                                        <option value="" data-i18n="spSelectWorkName">-- Select Work Name --</option>
                                        <?php foreach($works as $work): ?>
                                            <option value="<?php echo htmlspecialchars($work['id']); ?>" data-type="<?php echo htmlspecialchars($work['work_type']); ?>"><?php echo htmlspecialchars($work['work_name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Stage Progress Area -->
                        <div class="p-3 flex-grow-1" style="background-color: #f8fafc; border-radius: 16px; border: 1px solid #e2e8f0;">
                            <div class="text-center mb-3">
                                <h5 class="fw-bold mb-2" style="color: #1e293b;" data-i18n="spStageProgress">Stage Progress</h5>
                                <div class="title-underline" style="width: 100px;"></div>
                            </div>

                            <!-- Row 1 -->
                            <div class="stage-row" id="stage_row_0">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="stage-circle me-3 flex-shrink-0">1</div>
                                    <input name="is_completed[0]" class="form-check-input me-3 flex-shrink-0" type="checkbox" value="1" style="width: 22px; height: 22px; margin-top: 0;" onchange="toggleExtraFields(0)">
                                    <input name="stage_name[0]" type="text" class="form-control me-3 flex-grow-1 py-2" placeholder="Stage Name" data-i18n="dbStageName" style="border-radius: 8px; border: 1px solid #cbd5e1;">
                                    <div class="input-group flex-shrink-0" style="width: 140px;">
                                        <input name="percentage[0]" type="number" step="0.01" class="form-control py-2" placeholder="Enter" style="border-radius: 8px 0 0 8px; border: 1px solid #cbd5e1;">
                                        <span class="input-group-text bg-white fw-bold" style="border-radius: 0 8px 8px 0; border: 1px solid #cbd5e1; border-left: none; color: #475569;">%</span>
                                    </div>
                                </div>
                                <div class="d-none mb-4 ps-5 ms-3" id="extra_fields_0">
                                    <div class="row g-3">
                                        <div class="col-md-5">
                                            <label class="form-label fw-bold" style="color: #475569; font-size: 13px;" data-i18n="spUploadLiveImage">Upload Live Image <span class="text-danger">*</span></label>
                                            
                                            <!-- Hidden base64 input -->
                                            <input type="hidden" name="live_image_base64[0]" id="live_image_base64_0" value="">
                                            
                                            <!-- Actual File Inputs -->
                                            <input type="file" id="gallery_input_0" accept="image/*" style="display: none;" multiple onchange="handleImageSelection(event, 0)">
                                            
                                            <div class="d-flex gap-2" id="btn_group_0">
                                                <button type="button" class="btn btn-sm btn-primary flex-grow-1 py-2" style="border-radius: 8px; background: linear-gradient(135deg, #7f2ab3 0%, #f3be46 100%); border: none;" onclick="openCamera(0)" data-i18n="spCamera"><i class="fa-solid fa-camera me-1"></i> Camera</button>
                                                <button type="button" class="btn btn-sm btn-secondary flex-grow-1 py-2" style="border-radius: 8px;" onclick="document.getElementById('gallery_input_0').click()" data-i18n="spGallery"><i class="fa-solid fa-image me-1"></i> Gallery</button>
                                            </div>
                                            
                                            <div id="preview_container_0" class="position-relative d-none" style="width: 0; height: 0; overflow: hidden; visibility: hidden; pointer-events: none;">
                                                <canvas id="canvas_0" style="display: none;"></canvas>
                                            </div>
                                            <div id="image_gallery_0" class="d-flex flex-wrap gap-2 mt-2"></div>
                                        </div>
                                        <div class="col-md-7">
                                            <label class="form-label fw-bold" style="color: #475569; font-size: 13px;" data-i18n="spRemarks">Remarks <span class="text-danger">*</span></label>
                                            <input type="text" name="remarks[0]" class="form-control" placeholder="Enter Remarks" data-i18n="spEnterRemarks" style="border-radius: 8px; border: 1px solid #cbd5e1;">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Row 2 -->
                            <div class="stage-row" id="stage_row_1">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="stage-circle me-3 flex-shrink-0">2</div>
                                    <input name="is_completed[1]" class="form-check-input me-3 flex-shrink-0" type="checkbox" value="1" style="width: 22px; height: 22px; margin-top: 0;" onchange="toggleExtraFields(1)">
                                    <input name="stage_name[1]" type="text" class="form-control me-3 flex-grow-1 py-2" placeholder="Stage Name" data-i18n="dbStageName" style="border-radius: 8px; border: 1px solid #cbd5e1;">
                                    <div class="input-group flex-shrink-0" style="width: 140px;">
                                        <input name="percentage[1]" type="number" step="0.01" class="form-control py-2" placeholder="Enter" style="border-radius: 8px 0 0 8px; border: 1px solid #cbd5e1;">
                                        <span class="input-group-text bg-white fw-bold" style="border-radius: 0 8px 8px 0; border: 1px solid #cbd5e1; border-left: none; color: #475569;">%</span>
                                    </div>
                                </div>
                                <div class="d-none mb-4 ps-5 ms-3" id="extra_fields_1">
                                    <div class="row g-3">
                                        <div class="col-md-5">
                                            <label class="form-label fw-bold" style="color: #475569; font-size: 13px;" data-i18n="spUploadLiveImage">Upload Live Image <span class="text-danger">*</span></label>
                                            
                                            <!-- Hidden base64 input -->
                                            <input type="hidden" name="live_image_base64[1]" id="live_image_base64_1" value="">
                                            
                                            <!-- Actual File Inputs -->
                                            <input type="file" id="gallery_input_1" accept="image/*" style="display: none;" multiple onchange="handleImageSelection(event, 1)">
                                            
                                            <div class="d-flex gap-2" id="btn_group_1">
                                                <button type="button" class="btn btn-sm btn-primary flex-grow-1 py-2" style="border-radius: 8px; background: linear-gradient(135deg, #7f2ab3 0%, #f3be46 100%); border: none;" onclick="openCamera(1)" data-i18n="spCamera"><i class="fa-solid fa-camera me-1"></i> Camera</button>
                                                <button type="button" class="btn btn-sm btn-secondary flex-grow-1 py-2" style="border-radius: 8px;" onclick="document.getElementById('gallery_input_1').click()" data-i18n="spGallery"><i class="fa-solid fa-image me-1"></i> Gallery</button>
                                            </div>
                                            
                                            <div id="preview_container_1" class="position-relative d-none" style="width: 0; height: 0; overflow: hidden; visibility: hidden; pointer-events: none;">
                                                <canvas id="canvas_1" style="display: none;"></canvas>
                                            </div>
                                            <div id="image_gallery_1" class="d-flex flex-wrap gap-2 mt-2"></div>
                                        </div>
                                        <div class="col-md-7">
                                            <label class="form-label fw-bold" style="color: #475569; font-size: 13px;" data-i18n="spRemarks">Remarks <span class="text-danger">*</span></label>
                                            <input type="text" name="remarks[1]" class="form-control" placeholder="Enter Remarks" data-i18n="spEnterRemarks" style="border-radius: 8px; border: 1px solid #cbd5e1;">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Row 3 -->
                            <div class="stage-row" id="stage_row_2">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="stage-circle me-3 flex-shrink-0">3</div>
                                    <input name="is_completed[2]" class="form-check-input me-3 flex-shrink-0" type="checkbox" value="1" style="width: 22px; height: 22px; margin-top: 0;" onchange="toggleExtraFields(2)">
                                    <input name="stage_name[2]" type="text" class="form-control me-3 flex-grow-1 py-2" placeholder="Stage Name" data-i18n="dbStageName" style="border-radius: 8px; border: 1px solid #cbd5e1;">
                                    <div class="input-group flex-shrink-0" style="width: 140px;">
                                        <input name="percentage[2]" type="number" step="0.01" class="form-control py-2" placeholder="Enter" style="border-radius: 8px 0 0 8px; border: 1px solid #cbd5e1;">
                                        <span class="input-group-text bg-white fw-bold" style="border-radius: 0 8px 8px 0; border: 1px solid #cbd5e1; border-left: none; color: #475569;">%</span>
                                    </div>
                                </div>
                                <div class="d-none mb-4 ps-5 ms-3" id="extra_fields_2">
                                    <div class="row g-3">
                                        <div class="col-md-5">
                                            <label class="form-label fw-bold" style="color: #475569; font-size: 13px;" data-i18n="spUploadLiveImage">Upload Live Image <span class="text-danger">*</span></label>
                                            
                                            <!-- Hidden base64 input -->
                                            <input type="hidden" name="live_image_base64[2]" id="live_image_base64_2" value="">
                                            
                                            <!-- Actual File Inputs -->
                                            <input type="file" id="gallery_input_2" accept="image/*" style="display: none;" multiple onchange="handleImageSelection(event, 2)">
                                            
                                            <div class="d-flex gap-2" id="btn_group_2">
                                                <button type="button" class="btn btn-sm btn-primary flex-grow-1 py-2" style="border-radius: 8px; background: linear-gradient(135deg, #7f2ab3 0%, #f3be46 100%); border: none;" onclick="openCamera(2)" data-i18n="spCamera"><i class="fa-solid fa-camera me-1"></i> Camera</button>
                                                <button type="button" class="btn btn-sm btn-secondary flex-grow-1 py-2" style="border-radius: 8px;" onclick="document.getElementById('gallery_input_2').click()" data-i18n="spGallery"><i class="fa-solid fa-image me-1"></i> Gallery</button>
                                            </div>
                                            
                                            <div id="preview_container_2" class="position-relative d-none" style="width: 0; height: 0; overflow: hidden; visibility: hidden; pointer-events: none;">
                                                <canvas id="canvas_2" style="display: none;"></canvas>
                                            </div>
                                            <div id="image_gallery_2" class="d-flex flex-wrap gap-2 mt-2"></div>
                                        </div>
                                        <div class="col-md-7">
                                            <label class="form-label fw-bold" style="color: #475569; font-size: 13px;" data-i18n="spRemarks">Remarks <span class="text-danger">*</span></label>
                                            <input type="text" name="remarks[2]" class="form-control" placeholder="Enter Remarks" data-i18n="spEnterRemarks" style="border-radius: 8px; border: 1px solid #cbd5e1;">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Row 4 -->
                            <div class="stage-row" id="stage_row_3">
                                <div class="d-flex align-items-center mb-2">
                                    <div class="stage-circle me-3 flex-shrink-0">4</div>
                                    <input name="is_completed[3]" class="form-check-input me-3 flex-shrink-0" type="checkbox" value="1" style="width: 22px; height: 22px; margin-top: 0;" onchange="toggleExtraFields(3)">
                                    <input name="stage_name[3]" type="text" class="form-control me-3 flex-grow-1 py-2" placeholder="Stage Name" data-i18n="dbStageName" style="border-radius: 8px; border: 1px solid #cbd5e1;">
                                    <div class="input-group flex-shrink-0" style="width: 140px;">
                                        <input name="percentage[3]" type="number" step="0.01" class="form-control py-2" placeholder="Enter" style="border-radius: 8px 0 0 8px; border: 1px solid #cbd5e1;">
                                        <span class="input-group-text bg-white fw-bold" style="border-radius: 0 8px 8px 0; border: 1px solid #cbd5e1; border-left: none; color: #475569;">%</span>
                                    </div>
                                </div>
                                <div class="d-none mb-4 ps-5 ms-3" id="extra_fields_3">
                                    <div class="row g-3">
                                        <div class="col-md-5">
                                            <label class="form-label fw-bold" style="color: #475569; font-size: 13px;" data-i18n="spUploadLiveImage">Upload Live Image <span class="text-danger">*</span></label>
                                            
                                            <!-- Hidden base64 input -->
                                            <input type="hidden" name="live_image_base64[3]" id="live_image_base64_3" value="">
                                            
                                            <!-- Actual File Inputs -->
                                            <input type="file" id="gallery_input_3" accept="image/*" style="display: none;" multiple onchange="handleImageSelection(event, 3)">
                                            
                                            <div class="d-flex gap-2" id="btn_group_3">
                                                <button type="button" class="btn btn-sm btn-primary flex-grow-1 py-2" style="border-radius: 8px; background: linear-gradient(135deg, #7f2ab3 0%, #f3be46 100%); border: none;" onclick="openCamera(3)" data-i18n="spCamera"><i class="fa-solid fa-camera me-1"></i> Camera</button>
                                                <button type="button" class="btn btn-sm btn-secondary flex-grow-1 py-2" style="border-radius: 8px;" onclick="document.getElementById('gallery_input_3').click()" data-i18n="spGallery"><i class="fa-solid fa-image me-1"></i> Gallery</button>
                                            </div>
                                            
                                            <div id="preview_container_3" class="position-relative d-none" style="width: 0; height: 0; overflow: hidden; visibility: hidden; pointer-events: none;">
                                                <canvas id="canvas_3" style="display: none;"></canvas>
                                            </div>
                                            <div id="image_gallery_3" class="d-flex flex-wrap gap-2 mt-2"></div>
                                        </div>
                                        <div class="col-md-7">
                                            <label class="form-label fw-bold" style="color: #475569; font-size: 13px;" data-i18n="spRemarks">Remarks <span class="text-danger">*</span></label>
                                            <input type="text" name="remarks[3]" class="form-control" placeholder="Enter Remarks" data-i18n="spEnterRemarks" style="border-radius: 8px; border: 1px solid #cbd5e1;">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <div class="d-flex justify-content-center gap-4 mt-4 mb-1">
                            <button type="reset" class="btn btn-light py-2 fw-bold shadow-sm" style="border-radius: 8px; font-size: 16px; width: 200px; border: 1px solid #cbd5e1; color: #475569;" data-i18n="btnReset">Reset</button>
                            <button type="submit" class="btn btn-save py-2 fw-bold shadow-sm" style="border-radius: 8px; font-size: 16px; width: 200px;" data-i18n="btnSave">Save</button>
                        </div>
                        
                        </form>
                    </div>
                </div>

            </div> <!-- End container-fluid -->
        </div> <!-- End hm-main-content -->

        <div class="hm-fixed-footer">
            <?php include '../include/website_footer.php'; ?>
        </div>

    </div>

</div>

<!-- Camera Modal -->
<div class="modal fade" id="cameraModal" tabindex="-1" aria-labelledby="cameraModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius: 16px; overflow: hidden;">
      <div class="modal-header bg-dark text-white" style="border-radius: 16px 16px 0 0;">
        <h5 class="modal-title" id="cameraModalLabel" data-i18n="spTakeLivePhoto"><i class="fa-solid fa-camera"></i> Take Live Photo</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body text-center p-0 bg-black position-relative" style="min-height: 300px; display: flex; align-items: center; justify-content: center;">
        <video id="camera_video" autoplay playsinline style="width: 100%; max-height: 70vh; display: block; object-fit: contain;"></video>
      </div>
      <div class="modal-footer justify-content-center bg-dark">
        <button type="button" class="btn btn-secondary py-2 px-4" data-bs-dismiss="modal" data-i18n="btnCancel">Cancel</button>
        <button type="button" class="btn btn-primary py-2 px-4" onclick="captureFromVideo()" style="background: linear-gradient(135deg, #7f2ab3 0%, #f3be46 100%); border: none;" data-i18n="btnCapture"><i class="fa-solid fa-camera me-1"></i> Capture</button>
      </div>
    </div>
  </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('active');
    }

    const ceoDefinedStages = <?php echo json_encode($ceo_stages, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    const existingProgress = <?php echo json_encode($existing_progress, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

    var stageImages = {
        0: [],
        1: [],
        2: [],
        3: []
    };

    function renderStageImages(index) {
        var gallery = document.getElementById('image_gallery_' + index);
        if (!gallery) return;
        
        gallery.innerHTML = '';
        
        stageImages[index].forEach((imgData, imgIdx) => {
            var item = document.createElement('div');
            item.className = 'position-relative d-inline-block border rounded overflow-hidden';
            item.style.width = '80px';
            item.style.height = '80px';
            item.style.boxShadow = '0 2px 5px rgba(0,0,0,0.1)';
            
            item.innerHTML = `
                <img src="${imgData}" style="width: 100%; height: 100%; object-fit: cover;">
                <button type="button" class="btn btn-danger btn-xs position-absolute top-0 end-0 p-0 d-flex justify-content-center align-items-center" 
                        style="width: 20px; height: 20px; border-radius: 50%; margin: 2px; font-size: 10px; line-height: 1;" 
                        onclick="removeStageImage(${index}, ${imgIdx})">
                    <i class="fa-solid fa-times"></i>
                </button>
            `;
            gallery.appendChild(item);
        });
        
        document.getElementById('live_image_base64_' + index).value = stageImages[index].join('|||');
    }

    function removeStageImage(index, imgIdx) {
        stageImages[index].splice(imgIdx, 1);
        renderStageImages(index);
    }

    function validateForm(event) {
        var isValid = true;
        var hasCheckedStage = false;
        const lang = localStorage.getItem('hmLang') || 'eng';

        for (var i = 0; i < 4; i++) {
            var checkbox = document.querySelector('input[name="is_completed[' + i + ']"]');
            var base64Input = document.getElementById('live_image_base64_' + i);
            
            // Only validate stages that are checked and NOT disabled (meaning they are NEW)
            if (checkbox && checkbox.checked && !checkbox.disabled) {
                hasCheckedStage = true;
                if (!base64Input || base64Input.value === "") {
                    isValid = false;
                    break;
                }
            }
        }

        if (!isValid) {
            event.preventDefault();
            Swal.fire({
                icon: 'error',
                title: lang === 'mar' ? 'छायाचित्र आवश्यक' : 'Missing Image',
                text: lang === 'mar' ? 'कृपया सबमिट करण्यापूर्वी निवडलेल्या टप्प्यासाठी थेट छायाचित्र अपलोड करा.' : 'Please upload a Live Image for the selected stage before submitting.'
            });
            return false;
        }

        if (!hasCheckedStage) {
            // Make sure they aren't just submitting an empty form if they have uncompleted stages
            var anyDisabled = false;
            for (var i = 0; i < 4; i++) {
                var checkbox = document.querySelector('input[name="is_completed[' + i + ']"]');
                if (checkbox && checkbox.checked && checkbox.disabled) {
                    anyDisabled = true;
                }
            }
            if(!anyDisabled){
                event.preventDefault();
                Swal.fire({
                    icon: 'warning',
                    title: lang === 'mar' ? 'कोणताही टप्पा निवडला नाही' : 'No Stage Selected',
                    text: lang === 'mar' ? 'कृपया कामाची प्रगती अपडेट करण्यासाठी किमान एक टप्पा निवडा.' : 'Please check at least one stage to update its progress.'
                });
                return false;
            }
        }

        return true;
    }

    function filterWorkNames() {
        var typeSelect = document.getElementById('work_type');
        var nameSelect = document.getElementById('work_name');
        var selectedType = typeSelect.value;
        
        // Reset selection
        nameSelect.value = '';
        autofillStages(); // Clear out stages if resetting work name
        
        var options = nameSelect.getElementsByTagName('option');
        for (var i = 0; i < options.length; i++) {
            var opt = options[i];
            if (opt.value === '') {
                continue; // Always show the default placeholder
            }
            if (selectedType === '' || opt.getAttribute('data-type') === selectedType) {
                opt.style.display = '';
            } else {
                opt.style.display = 'none';
            }
        }
    }

    function toggleExtraFields(index) {
        var checkbox = document.querySelector('input[name="is_completed[' + index + ']"]');
        var extraFields = document.getElementById('extra_fields_' + index);
        var base64Input = document.getElementById('live_image_base64_' + index);
        var remarksInput = document.querySelector('input[name="remarks[' + index + ']"]');
        
        if (checkbox && checkbox.checked) {
            if (extraFields) {
                extraFields.classList.remove('d-none');
                extraFields.classList.add('d-block');
            }
            if (base64Input) base64Input.required = true;
            if (remarksInput) remarksInput.required = true;
        } else {
            if (extraFields) {
                extraFields.classList.add('d-none');
                extraFields.classList.remove('d-block');
            }
            if (base64Input) base64Input.required = false;
            if (remarksInput) remarksInput.required = false;
        }
    }

    // --- Webcam Capture Logic ---
    let currentCameraIndex = null;
    let cameraStream = null;

    function openCamera(index) {
        currentCameraIndex = index;
        const video = document.getElementById('camera_video');
        
        // Open Bootstrap Modal
        var cameraModalEl = document.getElementById('cameraModal');
        var myModal = new bootstrap.Modal(cameraModalEl, {
            backdrop: 'static',
            keyboard: false
        });
        myModal.show();
        
        // Request Camera Access
        if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
            navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })
            .then(function(stream) {
                cameraStream = stream;
                video.srcObject = stream;
                video.play();
            })
            .catch(function(err) {
                console.error("Error accessing camera: ", err);
                alert("Could not access the camera. Please ensure you have granted camera permissions.");
                myModal.hide();
            });
        } else {
            alert("Your browser does not support accessing the camera directly.");
            myModal.hide();
        }
    }

    function stopCamera() {
        if (cameraStream) {
            cameraStream.getTracks().forEach(track => track.stop());
            cameraStream = null;
        }
    }

    // Stop camera when modal is hidden
    document.getElementById('cameraModal').addEventListener('hidden.bs.modal', function () {
        stopCamera();
    });

    function captureFromVideo() {
        if (currentCameraIndex === null) return;
        
        const video = document.getElementById('camera_video');
        if (!video.videoWidth) return; // Not ready
        
        // Create a temporary canvas to extract the frame
        const tempCanvas = document.createElement('canvas');
        tempCanvas.width = video.videoWidth;
        tempCanvas.height = video.videoHeight;
        const tempCtx = tempCanvas.getContext('2d');
        tempCtx.drawImage(video, 0, 0, tempCanvas.width, tempCanvas.height);
        
        // Convert to data URL
        const dataUrl = tempCanvas.toDataURL('image/jpeg', 0.9);
        
        // Close Modal
        var modalEl = document.getElementById('cameraModal');
        var modal = bootstrap.Modal.getInstance(modalEl);
        modal.hide();
        
        // Convert dataURL to Blob/File to pass to the existing processImage function
        fetch(dataUrl)
        .then(res => res.blob())
        .then(blob => {
            const file = new File([blob], "camera_capture.jpg", { type: "image/jpeg" });
            
            // Ask for geolocation
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        processImage(file, currentCameraIndex, position.coords.latitude, position.coords.longitude);
                    },
                    function(error) {
                        console.log("Geolocation error:", error);
                        processImage(file, currentCameraIndex, null, null); // Proceed without location if denied
                    },
                    { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
                );
            } else {
                processImage(file, currentCameraIndex, null, null);
            }
        });
    }
    // --- End Webcam Capture Logic ---

    function handleImageSelection(event, index) {
        var files = event.target.files;
        if (!files || files.length === 0) return;
        
        // Ask for geolocation
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    for (let i = 0; i < files.length; i++) {
                        processImage(files[i], index, position.coords.latitude, position.coords.longitude);
                    }
                },
                function(error) {
                    console.log("Geolocation error:", error);
                    for (let i = 0; i < files.length; i++) {
                        processImage(files[i], index, null, null);
                    }
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
            );
        } else {
            for (let i = 0; i < files.length; i++) {
                processImage(files[i], index, null, null);
            }
        }
        event.target.value = '';
    }

    function processImage(file, index, lat, lng) {
        var reader = new FileReader();
        reader.onload = function(e) {
            var img = new Image();
            img.onload = function() {
                var canvas = document.getElementById('canvas_' + index);
                var ctx = canvas.getContext('2d');
                
                // Set canvas size matching image (or scaled down if too large)
                var MAX_WIDTH = 1200;
                var scale = 1;
                if (img.width > MAX_WIDTH) {
                    scale = MAX_WIDTH / img.width;
                }
                
                canvas.width = img.width * scale;
                canvas.height = img.height * scale;
                
                // Draw image
                ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                
                // Draw watermark
                if (lat !== null && lng !== null) {
                    ctx.fillStyle = 'rgba(0, 0, 0, 0.5)';
                    ctx.fillRect(0, canvas.height - 80, canvas.width, 80);
                    
                    ctx.font = '24px Arial';
                    ctx.fillStyle = 'white';
                    
                    var dateStr = new Date().toLocaleString('en-IN');
                    ctx.fillText('Lat: ' + lat.toFixed(6) + ', Lng: ' + lng.toFixed(6), 20, canvas.height - 50);
                    ctx.fillText('Time: ' + dateStr, 20, canvas.height - 20);
                }
                
                // Save to base64 input
                var base64Data = canvas.toDataURL('image/jpeg', 0.8);
                stageImages[index].push(base64Data);
                renderStageImages(index);
            };
            img.src = e.target.result;
        };
        reader.readAsDataURL(file);
    }
    
    function retakePhoto(index) {
        stageImages[index] = [];
        renderStageImages(index);
        document.getElementById('gallery_input_' + index).value = '';
    }

    function autofillStages() {
        var nameSelect = document.getElementById('work_name');
        
        // Clear all existing stage inputs first and show all rows by default
        for (var i = 0; i < 4; i++) {
            var stageInput = document.querySelector('input[name="stage_name[' + i + ']"]');
            var percentInput = document.querySelector('input[name="percentage[' + i + ']"]');
            var row = document.getElementById('stage_row_' + i);
            
            var checkbox = document.querySelector('input[name="is_completed[' + i + ']"]');
            var remarksInput = document.querySelector('input[name="remarks[' + i + ']"]');
            var extraFields = document.getElementById('extra_fields_' + i);
            var btnGroup = document.getElementById('btn_group_' + i);
            var previewContainer = document.getElementById('preview_container_' + i);
            var gallery = document.getElementById('image_gallery_' + i);
            
            stageImages[i] = [];
            if (gallery) gallery.innerHTML = '';
            
            if (stageInput) { stageInput.value = ''; stageInput.readOnly = false; }
            if (percentInput) { percentInput.value = ''; percentInput.readOnly = false; }
            if (checkbox) { checkbox.checked = false; checkbox.disabled = false; }
            if (remarksInput) { remarksInput.value = ''; remarksInput.readOnly = false; }
            
            if (extraFields) { extraFields.classList.add('d-none'); extraFields.classList.remove('d-block'); }
            if (btnGroup) { btnGroup.classList.remove('d-none'); }
            if (previewContainer) {
                previewContainer.classList.add('d-none');
                previewContainer.innerHTML = '<canvas id="canvas_' + i + '" style="display: none;"></canvas>';
            }
            if (row) row.classList.remove('d-none'); // show by default
        }
        
        if (nameSelect.selectedIndex <= 0) return;
        
        var selectedWorkName = nameSelect.options[nameSelect.selectedIndex].text.trim();
        var selectedWorkId = nameSelect.value;
        
        if (ceoDefinedStages.hasOwnProperty(selectedWorkName)) {
            var data = ceoDefinedStages[selectedWorkName];
            var stages = data.stages || [];
            var percentages = data.percentages || [];
            
            for (var i = 0; i < 4; i++) {
                var row = document.getElementById('stage_row_' + i);
                var stageInput = document.querySelector('input[name="stage_name[' + i + ']"]');
                var percentInput = document.querySelector('input[name="percentage[' + i + ']"]');
                
                if (i < stages.length) {
                    if (row) row.classList.remove('d-none'); // Show row
                    if (stageInput && stages[i]) stageInput.value = stages[i];
                    if (percentInput && percentages[i]) percentInput.value = percentages[i];
                    
            // Check if already submitted
            if (existingProgress[selectedWorkId] && existingProgress[selectedWorkId][i + 1]) {
                var p = existingProgress[selectedWorkId][i + 1];
                if (p.is_completed == "1") {
                    var checkbox = document.querySelector('input[name="is_completed[' + i + ']"]');
                    if (checkbox) { checkbox.checked = true; checkbox.disabled = true; }
                    if (percentInput) percentInput.readOnly = true;
                    if (stageInput) stageInput.readOnly = true;
                    
                    var extraFields = document.getElementById('extra_fields_' + i);
                    if (extraFields) { extraFields.classList.remove('d-none'); extraFields.classList.add('d-block'); }
                    
                    var btnGroup = document.getElementById('btn_group_' + i);
                    if (btnGroup) btnGroup.classList.add('d-none');
                    
                    var gallery = document.getElementById('image_gallery_' + i);
                    if (gallery) gallery.innerHTML = '';
                    
                    var previewContainer = document.getElementById('preview_container_' + i);
                    if (previewContainer) {
                        previewContainer.classList.remove('d-none');
                        const submittedText = lang === 'mar' ? 'टप्पा आधीच सबमिट केला आहे' : 'Stage Already Submitted';
                        previewContainer.innerHTML = '<div class="alert alert-success m-0 py-2 text-center" style="border-radius: 8px;"><i class="fa-solid fa-check-circle me-2"></i> ' + submittedText + '</div>';
                    }
                    
                    var remarksInput = document.querySelector('input[name="remarks[' + i + ']"]');
                    if (remarksInput) {
                        remarksInput.value = p.remarks || (lang === 'mar' ? 'कोणताही शेरा दिला नाही' : 'No remarks provided');
                        remarksInput.readOnly = true;
                    }
                }
            }
        } else {
            if (row) row.classList.add('d-none'); // Hide unconfigured row
        }
    }
} else {
    // Not configured by CEO yet
    for (var i = 0; i < 4; i++) {
        var row = document.getElementById('stage_row_' + i);
        if (row) row.classList.add('d-none'); // hide all if not configured
    }
    
    Swal.fire({
        icon: 'warning',
        title: lang === 'mar' ? 'कॉन्फिगर केलेले नाही' : 'Not Configured',
        text: lang === 'mar' ? 'या कामाचे टप्पे अद्याप मुख्य कार्यकारी अधिकाऱ्यांनी (CEO) तयार केलेले नाहीत.' : 'The stages for this work have not been created by the CEO yet.',
        confirmButtonColor: '#6a1b9a'
    });
}
    }
</script>
</body>
</html>