<?php
session_start();

if (
    empty($_SESSION['user_id']) ||
    empty($_SESSION['username']) ||
    $_SESSION['role'] != 'SACHIV'
){
    header("Location: ../login.php");
    exit();
}

$username = $_SESSION['username'];
$role     = $_SESSION['role'];

// Fetch counts from database
$host = "82.25.121.144";
$db_user = "u196817721_S_Eportal_U";
$db_pass = "Sam_shalaEportal@2026";
$db_name = "u196817721_S_shalaEportal";
$conn = mysqli_connect($host, $db_user, $db_pass, $db_name);

$total_schools = 0;
$total_budget = 0;
$alerts_count = 0;

// HM Work Progress Variables
$total_hm_works = 0;
$completed_hm_works = 0;
$inprogress_hm_works = 0;
$pending_hm_works = 0;

if ($conn) {
    // Total Schools
    $res = mysqli_query($conn, "SELECT COUNT(DISTINCT school_name) as cnt FROM talukas_school_data WHERE is_active = 1");
    if ($res && $row = mysqli_fetch_assoc($res)) {
        $total_schools = $row['cnt'];
    }
    
    // Total Budget
    $res = mysqli_query($conn, "SELECT SUM(sanctioned_amount) as total FROM amount_utilization");
    if ($res && $row = mysqli_fetch_assoc($res)) {
        $total_budget = $row['total'];
    }

    // Alerts Count
    $res = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM work_master WHERE status IN ('Delayed', 'Blocked')");
    if ($res && $row = mysqli_fetch_assoc($res)) {
        $alerts_count = $row['cnt'];
    }

    // HM Works Progress logic
    $hm_query = "
        SELECT 
            COALESCE(SUM(p.progress_percentage), 0) as total_percent
        FROM (
            SELECT MIN(id) as id 
            FROM talukas_school_data 
            WHERE work_name IS NOT NULL AND work_name != '' 
            GROUP BY TRIM(work_name), TRIM(work_type)
        ) as unique_works
        JOIN talukas_school_data t ON t.id = unique_works.id
        LEFT JOIN hm_work_progress p ON t.id = p.work_id AND p.is_completed = 1
        GROUP BY t.id, t.work_type, t.work_name
    ";
    $hm_result = mysqli_query($conn, $hm_query);
    if ($hm_result) {
        while($row = mysqli_fetch_assoc($hm_result)) {
            $percent = (float)$row['total_percent'];
            if ($percent >= 100) {
                $completed_hm_works++;
            } elseif ($percent > 0) {
                $inprogress_hm_works++;
            } else {
                $pending_hm_works++;
            }
            $total_hm_works++;
        }
    }

    // Fetch latest Notification / HM Reply
    $notif_query = "SELECT hm_reply, message, school_name, updated_date FROM reminder_blocker WHERE hm_reply IS NOT NULL AND hm_reply != '' ORDER BY updated_date DESC LIMIT 5";
    $notif_res = mysqli_query($conn, $notif_query);
    $notifications = [];
    if ($notif_res) {
        while ($row = mysqli_fetch_assoc($notif_res)) {
            $notifications[] = $row;
        }
    }
}

$completed_pct = $total_hm_works > 0 ? round(($completed_hm_works / $total_hm_works) * 100) : 0;
$inprogress_pct = $total_hm_works > 0 ? round(($inprogress_hm_works / $total_hm_works) * 100) : 0;
$pending_pct = $total_hm_works > 0 ? round(($pending_hm_works / $total_hm_works) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Samruddha Shala E-Portal - Sachiv Dashboard</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link href="../css/sidebar.css" rel="stylesheet">
<link rel="stylesheet" href="css/sachiv_dashboard.css?v=<?php echo time(); ?>">

<style>
    body {
        background-color: #f8f9fa;
        font-family: 'Outfit', sans-serif;
    }
    .main-content {
        padding: 24px;
    }
    .header-title {
        font-weight: 700;
        color: #1e293b;
        margin: 0;
    }
    
    /* Top KPI Cards (4D Style) */
    .kpi-card {
        background: linear-gradient(145deg, #ffffff, #f0f0f0);
        border: none;
        border-radius: 20px;
        padding: 16px 12px;
        box-shadow:  8px 8px 16px #e6e6e6, -8px -8px 16px #ffffff, inset 0px 2px 3px rgba(255,255,255,0.6);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: center;
        gap: 12px;
        height: 100%;
    }
    .kpi-card:hover {
        transform: translateY(-5px) scale(1.02);
        box-shadow: 12px 12px 20px #e6e6e6, -12px -12px 20px #ffffff, inset 0px 2px 3px rgba(255,255,255,0.6);
    }
    .kpi-card::before {
        content: '';
        position: absolute;
        top: 0; left: -100%; width: 50%; height: 100%;
        background: linear-gradient(to right, rgba(255,255,255,0) 0%, rgba(255,255,255,0.8) 50%, rgba(255,255,255,0) 100%);
        transform: skewX(-25deg);
        animation: shine 6s infinite;
    }
    @keyframes shine { 0% { left: -100%; } 20% { left: 200%; } 100% { left: 200%; } }
    
    .kpi-card.kpi-blue { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; box-shadow: 0 10px 20px rgba(0, 242, 254, 0.3), inset 0 2px 4px rgba(255,255,255,0.4); }
    .kpi-card.kpi-purple { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; box-shadow: 0 10px 20px rgba(118, 75, 162, 0.3), inset 0 2px 4px rgba(255,255,255,0.4); }
    .kpi-card.kpi-orange { background: linear-gradient(135deg, #f6d365 0%, #fda085 100%); color: white; box-shadow: 0 10px 20px rgba(253, 160, 133, 0.3), inset 0 2px 4px rgba(255,255,255,0.4); }
    .kpi-card.kpi-green { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white; box-shadow: 0 10px 20px rgba(56, 249, 215, 0.3), inset 0 2px 4px rgba(255,255,255,0.4); }
    .kpi-card.kpi-red { background: linear-gradient(135deg, #ff0844 0%, #ffb199 100%); color: white; box-shadow: 0 10px 20px rgba(255, 8, 68, 0.3), inset 0 2px 4px rgba(255,255,255,0.4); }
    
    .kpi-card[class*="kpi-"] .kpi-info h6, .kpi-card[class*="kpi-"] .kpi-info h3 { color: #fff; text-shadow: 0 2px 4px rgba(0,0,0,0.2); margin: 0; margin-top: 4px; }
    .kpi-card[class*="kpi-"] .kpi-info h6 { margin-top: 0; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; font-size: 11px; white-space: normal; line-height: 1.3; }
    .kpi-card[class*="kpi-"] .kpi-icon-wrap { background: rgba(255,255,255,0.2); backdrop-filter: blur(5px); color: #fff; box-shadow: 0 4px 8px rgba(0,0,0,0.1), inset 0 2px 4px rgba(255,255,255,0.3); }

    .kpi-icon-wrap {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
    }
    .kpi-info h6 {
        margin: 0;
        font-size: 11px;
        color: #64748b;
        font-weight: 500;
        white-space: normal;
        line-height: 1.3;
    }
    .kpi-info h3 {
        margin: 2px 0 0 0;
        font-size: 20px;
        font-weight: 700;
        color: #0f172a;
    }

    /* Standard Card (4D Graph view) */
    .std-card {
        background: #fff;
        border-radius: 20px;
        border: 1px solid rgba(255,255,255,0.4);
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.05), 0 5px 15px rgba(0,0,0,0.03), inset 0 2px 4px rgba(255,255,255,0.5);
        padding: 24px;
        height: 100%;
        display: flex;
        flex-direction: column;
        transition: transform 0.3s ease;
    }
    .std-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08), 0 10px 20px rgba(0,0,0,0.04), inset 0 2px 4px rgba(255,255,255,0.5);
    }
    .std-card-title {
        font-size: 16px;
        font-weight: 600;
        color: #1e293b;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /* Chart Containers */
    .chart-container {
        position: relative;
        flex-grow: 1;
        min-height: 250px;
        width: 100%;
    }
    .donut-inner-text {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        text-align: center;
    }
    .donut-inner-text h2 { margin: 0; font-weight: 700; font-size: 28px; color: #0f172a; }
    .donut-inner-text span { font-size: 12px; color: #64748b; }

    /* Legend */
    .custom-legend {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 16px;
        font-size: 12px;
        color: #64748b;
        margin-bottom: 20px;
    }
    .legend-item { display: flex; align-items: center; gap: 6px; }
    .legend-color { width: 8px; height: 8px; border-radius: 50%; }

    /* Progress & Activities */
    .activity-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 16px;
        background: #f8fafc;
        border-radius: 8px;
        margin-bottom: 12px;
    }
    .activity-dot { width: 8px; height: 8px; border-radius: 50%; background: #10b981; }
    .activity-text { flex-grow: 1; }
    .activity-text p { margin: 0; font-size: 14px; font-weight: 600; color: #1e293b; }
    .activity-text span { font-size: 12px; color: #64748b; }
    .activity-check { color: #10b981; background: #dcfce7; width: 24px; height: 24px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 12px; }

    .progress-item { margin-bottom: 20px; }
    .progress-header { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 8px; }
    .progress-header p { margin: 0; font-size: 14px; font-weight: 600; color: #1e293b; }
    .progress-header span { font-size: 12px; color: #64748b; }
    .progress-header .pct { font-size: 14px; font-weight: 600; color: #3b82f6; }
    .progress-bar-custom { height: 6px; background: #e2e8f0; border-radius: 4px; overflow: hidden; }
    .progress-fill { height: 100%; background: #3b82f6; border-radius: 4px; }

    /* Notifications & Reminders */
    .reminder-badge { color: #ea580c; display: flex; align-items: center; gap: 6px; font-weight: 600; font-size: 14px; margin-bottom: 12px; }
    .reminder-date { font-size: 12px; color: #64748b; margin-bottom: 8px; }
    .reminder-tag { color: #3b82f6; font-size: 13px; font-weight: 500; margin-bottom: 4px; display: inline-block; }
    .reminder-title { font-size: 16px; font-weight: 700; color: #1e293b; margin-bottom: 8px; }
    .reminder-desc { font-size: 13px; color: #64748b; margin-bottom: 16px; line-height: 1.5; }
    .reminder-sender { color: #ef4444; font-size: 13px; font-weight: 600; display: flex; align-items: center; gap: 4px; cursor: pointer; }

    /* Quick Links */
    .btn-quicklink {
        width: 100%;
        text-align: center;
        padding: 12px;
        border-radius: 8px;
        border: none;
        font-weight: 600;
        font-size: 14px;
        margin-bottom: 12px;
        transition: opacity 0.2s;
    }
    .btn-quicklink:hover { opacity: 0.9; }
    .ql-blue { background: #e0f2fe; color: #0284c7; }
    .ql-purple { background: #f3e8ff; color: #9333ea; }
    .ql-green { background: #dcfce7; color: #16a34a; }
    .ql-orange { background: #ffedd5; color: #ea580c; }
    
    .btn-refresh {
        background: #2563eb;
        color: white;
        font-weight: 500;
        font-size: 14px;
        padding: 8px 16px;
        border: none;
        border-radius: 6px;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .btn-refresh:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
    }

    /* Title Background Palette */
    .title-wrapper {
        background: #fff;
        padding: 12px 24px;
        border-radius: 16px;
        box-shadow: 0 4px 10px rgba(0,0,0,0.03), inset 0 2px 4px rgba(255,255,255,0.6);
        display: inline-flex;
        align-items: center;
        gap: 16px;
    }

    /* Language Toggle Switch */
    .lang-switch { position: relative; width: 100px; height: 36px; margin-right: 16px; }
    .lang-switch input { display: none; }
    .lang-slider {
        position: absolute; top: 0; left: 0; right: 0; bottom: 0;
        background: #f1f5f9; border-radius: 36px; cursor: pointer;
        display: flex; align-items: center; justify-content: space-between;
        padding: 0 10px; box-shadow: inset 0 2px 5px rgba(0,0,0,0.1); border: 1px solid #e2e8f0;
    }
    .lang-slider span { font-size: 12px; font-weight: 700; z-index: 2; color: #64748b; transition: color 0.3s; }
    .lang-slider .lang-en { color: #fff; }
    .lang-knob {
        position: absolute; height: 28px; width: 48px; left: 4px; bottom: 3px;
        background: linear-gradient(135deg, #6420a5 0%, #efbc4d 100%);
        border-radius: 28px; transition: 0.4s cubic-bezier(0.68, -0.55, 0.265, 1.55); z-index: 1;
        box-shadow: 0 2px 6px rgba(100, 32, 165, 0.4);
    }
    .lang-switch input:checked + .lang-slider .lang-knob { transform: translateX(44px); }
    .lang-switch input:checked + .lang-slider .lang-en { color: #64748b; }
    .lang-switch input:checked + .lang-slider .lang-mr { color: #fff; }

    /* Removed prevent scrolling CSS */
    .notification-list {
        max-height: 400px;
        overflow-y: auto;
    }
    .notif-item {
        padding: 12px;
        border-bottom: 1px solid #f1f5f9;
    }
    .notif-item:last-child {
        border-bottom: none;
    }
    .notif-school {
        font-size: 13px;
        font-weight: 600;
        color: #3b82f6;
        margin-bottom: 4px;
    }
    .notif-msg {
        font-size: 14px;
        color: #1e293b;
        margin-bottom: 6px;
    }
    .notif-reply {
        font-size: 13px;
        color: #10b981;
        background: #dcfce7;
        padding: 6px 10px;
        border-radius: 6px;
        display: inline-block;
    }
    .notif-date {
        font-size: 11px;
        color: #94a3b8;
        margin-top: 6px;
    }
</style>
</head>
<body class="sachiv-dashboard-page">
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<div id="wrapper">
    <!-- SIDEBAR -->
    <?php include '../include/sidebar.php'; ?>

    <!-- Page Content -->
    <div id="content">
        <!-- HEADER -->
        <div class="sachiv-fixed-header">
            <?php include '../include/website_header.php'; ?>
        </div>

        <!-- CONTENT AREA -->
        <div class="main-content">
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="title-wrapper">
                    <button class="btn btn-light d-lg-none shadow-sm border-0 d-flex justify-content-center align-items-center" style="width: 44px; height: 44px; background: linear-gradient(135deg, #6420a5 0%, #efbc4d 100%); color: white; border-radius: 12px;" type="button" id="menuToggle" aria-label="Toggle Sidebar">
                        <i class="fa-solid fa-bars fs-5"></i>
                    </button>
                    <h2 class="header-title">Dashboard</h2>
                </div>
                <div class="d-flex align-items-center">
                    <div class="lang-switch">
                        <input type="checkbox" id="langToggle">
                        <label for="langToggle" class="lang-slider">
                            <span class="lang-en">ENG</span>
                            <span class="lang-mr">मराठी</span>
                            <div class="lang-knob"></div>
                        </label>
                    </div>
                    <button class="btn-refresh shadow-sm" onclick="location.reload();"><i class="fa-solid fa-rotate me-2"></i> Refresh Data</button>
                </div>
            </div>

            <!-- Top Cards -->
            <div class="row row-cols-1 row-cols-md-2 row-cols-xl-5 g-3 mb-4">
                <div class="col">
                    <div class="kpi-card kpi-blue">
                        <div class="kpi-icon-wrap"><i class="fa-solid fa-school"></i></div>
                        <div class="kpi-info">
                            <h6>Total Schools</h6>
                            <h3><?php echo $total_schools ?: 0; ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="kpi-card kpi-purple">
                        <div class="kpi-icon-wrap"><i class="fa-solid fa-list"></i></div>
                        <div class="kpi-info">
                            <h6>Total Works</h6>
                            <h3><?php echo $total_hm_works ?: 0; ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="kpi-card kpi-orange">
                        <div class="kpi-icon-wrap"><i class="fa-solid fa-indian-rupee-sign"></i></div>
                        <div class="kpi-info">
                            <h6>Total Budget</h6>
                            <h3>₹<?php echo number_format($total_budget); ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="kpi-card kpi-red">
                        <div class="kpi-icon-wrap"><i class="fa-solid fa-bell"></i></div>
                        <div class="kpi-info">
                            <h6>Total Alerts</h6>
                            <h3><?php echo $alerts_count ?: 0; ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="kpi-card kpi-green">
                        <div class="kpi-icon-wrap"><i class="fa-solid fa-circle-check"></i></div>
                        <div class="kpi-info">
                            <h6>Completed Works</h6>
                            <h3><?php echo $completed_hm_works ?: 0; ?></h3>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4 mb-3">
                <!-- Left Main Section -->
                <div class="col-xl-8">
                    
                    <div class="row g-3">
                        <div class="col-md-7">
                            <div class="std-card">
                                <div class="custom-legend float-end mb-0">
                                    <div class="legend-item"><div class="legend-color bg-success"></div> Completed</div>
                                    <div class="legend-item"><div class="legend-color bg-primary"></div> In Progress</div>
                                    <div class="legend-item"><div class="legend-color bg-danger"></div> Pending</div>
                                </div>
                                <h5 class="std-card-title">Work Completion Overview</h5>
                                <div class="chart-container">
                                    <canvas id="barChart"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="std-card">
                                <h5 class="std-card-title">Overall Progress</h5>
                                <div class="chart-container">
                                    <canvas id="donutChart"></canvas>
                                    <div class="donut-inner-text">
                                        <h2><?php echo $completed_pct; ?>%</h2>
                                        <span>Completed</span>
                                    </div>
                                </div>
                                <div class="mt-auto">
                                    <div class="d-flex justify-content-between align-items-center mt-3 px-2">
                                        <div style="font-size: 13px; color: #1e293b; font-weight: 500;">Completed</div>
                                        <div style="font-size: 13px; color: #1e293b; font-weight: 500;"><?php echo $completed_pct; ?>%</div>
                                    </div>
                                    <div class="progress-bar-custom mx-2 mb-3" style="height: 4px; background: #e2e8f0;">
                                        <div class="progress-fill bg-success" style="width: <?php echo $completed_pct; ?>%; background: #10b981;"></div>
                                    </div>
                                    
                                    <div class="d-flex justify-content-between align-items-center px-2">
                                        <div style="font-size: 13px; color: #1e293b; font-weight: 500;">Pending & In Progress</div>
                                        <div style="font-size: 13px; color: #1e293b; font-weight: 500;"><?php echo 100 - $completed_pct; ?>%</div>
                                    </div>
                                    <div class="progress-bar-custom mx-2 mb-1" style="height: 4px; background: #e2e8f0;">
                                        <div class="progress-fill bg-orange" style="width: <?php echo 100 - $completed_pct; ?>%; background: #f97316;"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Right Sidebar -->
                <div class="col-xl-4">
                    <div class="std-card">
                        <h5 class="std-card-title" style="font-size: 15px;">Notifications & Replies (<?php echo count($notifications); ?>)</h5>
                        
                        <div class="notification-list">
                            <?php if(count($notifications) > 0): ?>
                                <?php foreach($notifications as $notif): ?>
                                    <div class="notif-item">
                                        <div class="notif-school"><i class="fa-solid fa-school me-1"></i> <?php echo htmlspecialchars($notif['school_name']); ?></div>
                                        <div class="notif-msg"><i class="fa-solid fa-circle-info text-secondary me-1"></i> <?php echo htmlspecialchars($notif['message']); ?></div>
                                        <div class="notif-reply">
                                            <i class="fa-solid fa-reply me-1"></i> HM: <?php echo htmlspecialchars($notif['hm_reply']); ?>
                                        </div>
                                        <div class="notif-date"><?php echo date('d M Y, h:i A', strtotime($notif['updated_date'])); ?></div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-4 text-muted" style="font-size: 13px;">
                                    No new notifications or blocker replies.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>
            </div>

        </div> <!-- /main-content -->
        
        <!-- FOOTER -->
        <div class="sachiv-fixed-footer">
            <?php include '../include/website_footer.php'; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const menuBtn = document.getElementById("menuToggle");
    const sidebar = document.getElementById("sidebar");
    const overlay = document.getElementById("sidebarOverlay");
    
    if(menuBtn) {
        menuBtn.addEventListener("click", function () {
            sidebar.classList.toggle("active");
            if(overlay) overlay.classList.toggle("active");
        });
    }

    if(overlay) {
        overlay.addEventListener("click", function () {
            sidebar.classList.remove("active");
            overlay.classList.remove("active");
        });
    }

    // Chart.js Default styling
    Chart.defaults.font.family = "'Outfit', sans-serif";
    Chart.defaults.color = '#64748b';

    // Bar Chart
    const barCtx = document.getElementById('barChart').getContext('2d');
    new Chart(barCtx, {
        type: 'bar',
        data: {
            labels: ['Completed', 'In Progress', 'Pending'],
            datasets: [{
                data: [<?php echo $completed_hm_works; ?>, <?php echo $inprogress_hm_works; ?>, <?php echo $pending_hm_works; ?>],
                backgroundColor: [
                    '#10b981', // green
                    '#3b82f6', // blue
                    '#ef4444'  // red
                ],
                borderRadius: 4,
                barThickness: 24
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(context) { return context.raw + ' Works'; }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1,
                        callback: function(value) { return value; }
                    },
                    border: { display: false },
                    grid: {
                        color: '#f1f5f9',
                        drawTicks: false
                    }
                },
                x: {
                    border: { display: false },
                    grid: { display: false, drawTicks: false }
                }
            }
        }
    });

    // Donut Chart
    const donutCtx = document.getElementById('donutChart').getContext('2d');
    new Chart(donutCtx, {
        type: 'doughnut',
        data: {
            labels: ['Completed', 'Pending & In Progress'],
            datasets: [{
                data: [<?php echo $completed_pct; ?>, <?php echo 100 - $completed_pct; ?>],
                backgroundColor: ['#3b82f6', '#f1f5f9'],
                borderWidth: 0,
                cutout: '80%'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: { enabled: false }
            }
        }
    });
});

document.addEventListener('DOMContentLoaded', function() {
    const langToggle = document.getElementById('langToggle');
    if(langToggle) {
        // Initialize switch based on global preference
        const currentLang = localStorage.getItem('site_lang') || 'en';
        langToggle.checked = (currentLang === 'mr');
        
        langToggle.addEventListener('change', function() {
            const newLang = this.checked ? 'mr' : 'en';
            localStorage.setItem('site_lang', newLang);
            if(typeof doGTranslate === 'function') {
                doGTranslate('en|' + newLang);
            } else {
                location.reload();
            }
        });
    }
});
</script>
</body>
</html>
