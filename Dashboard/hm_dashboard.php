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

$hm_id = $_SESSION['user_id'];

// Get HM's assigned taluka and school
$userQuery = "SELECT taluka, school_name FROM users WHERE id = '$hm_id'";
$userRes = mysqli_query($conn, $userQuery);
$userData = mysqli_fetch_assoc($userRes) ?: [];
$hmTaluka = $userData['taluka'] ?? '';
$hmSchool = $userData['school_name'] ?? '';

// Total Works KPI calculated from talukas_school_data & hm_work_progress
$totalWorks = 0;
$pendingWorks = 0;
$completedWorks = 0;
$inProgressWorks = 0;

$whereClause = "WHERE work_name IS NOT NULL AND work_name != ''";
if ($hmTaluka !== '' && $hmSchool !== '') {
    $whereClause .= " AND taluka_name = '" . mysqli_real_escape_string($conn, $hmTaluka) . "' AND school_name = '" . mysqli_real_escape_string($conn, $hmSchool) . "'";
}

$workSql = "
    SELECT 
        t.id,
        COALESCE(SUM(p.progress_percentage), 0) as total_percent
    FROM (
        SELECT MIN(id) as id 
        FROM talukas_school_data 
        $whereClause
        GROUP BY TRIM(work_name), TRIM(work_type)
    ) as unique_works
    JOIN talukas_school_data t ON t.id = unique_works.id
    LEFT JOIN hm_work_progress p ON t.id = p.work_id AND p.is_completed = 1
    GROUP BY t.id
";
$workResult = mysqli_query($conn, $workSql);
if ($workResult) {
    while($row = mysqli_fetch_assoc($workResult)) {
        $totalWorks++;
        $percent = (float)$row['total_percent'];
        if ($percent >= 100) {
            $completedWorks++;
        } elseif ($percent > 0) {
            $inProgressWorks++;
        } else {
            $pendingWorks++;
        }
    }
}

if ($totalWorks == 0) {
    $completionPercent = 0;
} else {
    $completionPercent = round(($completedWorks / $totalWorks) * 100);
}

// Fund Overview
$fundSql = "SELECT SUM(sanctioned_amount) as total_sanctioned, SUM(amount_spent) as total_spent FROM amount_utilization WHERE hm_id = '$hm_id'";
$fundResult = mysqli_query($conn, $fundSql);
$fundData = mysqli_fetch_assoc($fundResult) ?: [];
$totalSanctioned = (float)($fundData['total_sanctioned'] ?? 0);
$totalSpent = (float)($fundData['total_spent'] ?? 0);
$totalRemaining = $totalSanctioned - $totalSpent;
if ($totalRemaining < 0) $totalRemaining = 0;

// Recent Updates
$recentUpdates = [];
$updatesWhere = "";
if ($hmTaluka !== '' && $hmSchool !== '') {
    $updatesWhere = " WHERE t.taluka_name = '" . mysqli_real_escape_string($conn, $hmTaluka) . "' AND t.school_name = '" . mysqli_real_escape_string($conn, $hmSchool) . "'";
}
$updatesSql = "SELECT t.work_name, p.stage_name, p.progress_percentage, p.updated_date, p.live_image 
               FROM hm_work_progress p 
               LEFT JOIN talukas_school_data t ON p.work_id = t.id 
               $updatesWhere
               ORDER BY p.updated_date DESC LIMIT 2";
$updatesResult = mysqli_query($conn, $updatesSql);
if ($updatesResult) {
    while($row = mysqli_fetch_assoc($updatesResult)){
        $recentUpdates[] = $row;
    }
}

// Notifications
$notifications = [];
$notifWhere = "";
if ($hmTaluka !== '' && $hmSchool !== '') {
    $notifWhere = " WHERE taluka_name = '" . mysqli_real_escape_string($conn, $hmTaluka) . "' AND school_name = '" . mysqli_real_escape_string($conn, $hmSchool) . "'";
}
$notifSql = "SELECT * FROM reminder_blocker $notifWhere ORDER BY created_date DESC LIMIT 2";
$notifResult = mysqli_query($conn, $notifSql);
if ($notifResult) {
    while($row = mysqli_fetch_assoc($notifResult)){
        $notifications[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Samruddha Shala E-Portal - Head Master Dashboard</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- CSS -->
    <link href="../css/sidebar.css" rel="stylesheet">
    <link href="css/hm_dashboard.css?v=2.1.3" rel="stylesheet">

    <!-- Chart JS -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* CSS adjustments for fixed layout based on request */
        body.hm-dashboard-page {
            overflow: hidden; /* Hide window scrolling */
        }
        #content {
            height: 100vh;
            display: flex;
            flex-direction: column;
            padding: 0; /* Reset padding to manage it inside main content */
        }
        .hm-fixed-header {
            position: sticky;
            top: 0;
            z-index: 1050;
            left: 0;
            right: 0;
        }
        .hm-fixed-footer {
            position: sticky;
            bottom: 0;
            z-index: 1050;
            left: 0;
            right: 0;
        }
        .hm-main-content-scrollable {
            flex: 1;
            overflow-y: auto;
            padding: 16px 24px;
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
        
        <div class="hm-main-content-scrollable hm-main-content">
            <!-- Header Top Bar (Page Title Banner) -->
            <div class="page-title-banner">
                <div class="d-flex align-items-center">
                    <!-- Mobile Sidebar Toggle -->
                    <button class="btn btn-menu d-lg-none me-3" type="button" onclick="toggleSidebar()" aria-label="Toggle Sidebar">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <h4 class="mb-0 fw-bold" data-i18n="dbTitle">Dashboard</h4>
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

            <div class="container-fluid p-0 flex-grow-1">
                <!-- KPI Cards Row -->
            <div class="row g-4 mb-4">
                <!-- Card 1 -->
                <div class="col-md-3">
                    <div class="kpi-card kpi-bg-purple">
                        <div class="kpi-icon-box">
                            <i class="fa-solid fa-layer-group"></i>
                        </div>
                        <div class="kpi-details">
                            <h6 data-i18n="dbTotalWorks">Total Works</h6>
                            <h2><?php echo $totalWorks; ?></h2>
                        </div>
                    </div>
                </div>
                <!-- Card 2 -->
                <div class="col-md-3">
                    <div class="kpi-card kpi-bg-green">
                        <div class="kpi-icon-box">
                            <i class="fa-solid fa-circle-check"></i>
                        </div>
                        <div class="kpi-details">
                            <h6 data-i18n="dbCompletedWorks">Completed Works</h6>
                            <h2><?php echo $completedWorks; ?></h2>
                        </div>
                    </div>
                </div>
                <!-- Card 3 -->
                <div class="col-md-3">
                    <div class="kpi-card kpi-bg-orange">
                        <div class="kpi-icon-box">
                            <i class="fa-solid fa-clock"></i>
                        </div>
                        <div class="kpi-details">
                            <h6 data-i18n="dbInProgressWorks">In Progress Works</h6>
                            <h2><?php echo $inProgressWorks; ?></h2>
                        </div>
                    </div>
                </div>
                <!-- Card 4 -->
                <div class="col-md-3">
                    <div class="kpi-card kpi-bg-pink">
                        <div class="kpi-icon-box">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                        </div>
                        <div class="kpi-details">
                            <h6 data-i18n="dbPendingWorks">Pending Works</h6>
                            <h2><?php echo $pendingWorks; ?></h2>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="row g-4 mb-4 align-items-stretch">
                <div class="col-md-6 d-flex">
                    <div class="hm-card w-100 d-flex flex-column">
                        <h5 class="hm-card-title" data-i18n="dbCompletionProgress">Completion Progress</h5>
                        <div class="chart-container d-flex justify-content-center align-items-center">
                            <div style="width: 220px; position: relative;">
                                <canvas id="donutChart"></canvas>
                                <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); text-align: center;">
                                    <h2 class="fw-bold mb-0" style="font-size: 32px;"><?php echo $completionPercent; ?>%</h2>
                                    <small class="text-muted" data-i18n="dbCompletedText">Completed</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 d-flex">
                    <div class="hm-card w-100 d-flex flex-column">
                        <h5 class="hm-card-title"><i class="fa-solid fa-chart-simple text-primary me-2"></i> <span data-i18n="dbFundsOverview">Funds Overview (Fund)</span></h5>
                        <div class="d-flex justify-content-center mb-3 gap-4" style="font-size: 13px;">
                            <div><span style="display:inline-block; width:12px; height:12px; background:#3b82f6; border-radius:50%; margin-right:6px;"></span><span data-i18n="dbTotalSanctioned">Total Sanctioned</span></div>
                            <div><span style="display:inline-block; width:12px; height:12px; background:#22c55e; border-radius:50%; margin-right:6px;"></span><span data-i18n="dbTotalRemaining">Total Remaining</span></div>
                        </div>
                        <div class="chart-container">
                            <canvas id="barChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
 
            <!-- Lists Row -->
            <div class="row g-4 mb-4 align-items-stretch">
                <div class="col-md-6 d-flex">
                    <div class="hm-card w-100 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5 class="hm-card-title mb-0"><i class="fa-solid fa-clock-rotate-left me-2" style="color: #6420a5;"></i> <span data-i18n="dbRecentUpdates">Recent Updates</span></h5>
                            <a href="hm_update_work_progress.php" class="view-all-link" data-i18n="lblViewAll">View All <i class="fa-solid fa-arrow-right ms-1"></i></a>
                        </div>
                        <div class="update-list">
                            <?php if (empty($recentUpdates)): ?>
                                <p class="text-muted" data-i18n="dbNoRecentUpdates">No recent updates found.</p>
                            <?php else: ?>
                                <?php foreach($recentUpdates as $index => $update): ?>
                                    <div class="update-item">
                                        <div class="update-icon" style="width: 50px; height: 50px; border-radius: 50%; background: #f3e8ff; display: flex; align-items: center; justify-content: center; margin-right: 15px; flex-shrink: 0; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
                                            <i class="fa-solid fa-list-check" style="color: #6420a5; font-size: 20px;"></i>
                                        </div>
                                        <div class="update-info">
                                            <h6><?php echo htmlspecialchars($update['work_name'] ?: 'New Entry'); ?></h6>
                                            <p>Type: <?php echo htmlspecialchars($update['stage_name']); ?> (<?php echo htmlspecialchars($update['progress_percentage']); ?>%)<br><i><?php echo htmlspecialchars($update['work_name']); ?></i></p>
                                        </div>
                                        <div class="update-meta">
                                            <span class="date mb-2"><?php echo date('n/j/Y', strtotime($update['updated_date'])); ?></span>
                                            <a href="#" class="view-link" onclick="event.preventDefault(); viewUpdateDetails(<?php echo $index; ?>);" data-i18n="btnView">View <i class="fa-solid fa-arrow-right"></i></a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 d-flex">
                    <div class="hm-card w-100 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5 class="hm-card-title mb-0"><i class="fa-solid fa-bell me-2" style="color: #efbc4d;"></i> <span data-i18n="dbNotifications">Notifications</span></h5>
                            <a href="hm_notification.php" class="view-all-link" data-i18n="lblViewAll">View All <i class="fa-solid fa-arrow-right ms-1"></i></a>
                        </div>
                        <div class="notif-list mt-3">
                            <?php if (empty($notifications)): ?>
                                <p class="text-muted" data-i18n="dbNoNotifications">No new notifications.</p>
                            <?php else: ?>
                                <?php foreach($notifications as $notif): ?>
                                    <div class="notif-item">
                                        <i class="fa-solid <?php echo ($notif['type'] == 'BLOCKER') ? 'fa-triangle-exclamation text-danger' : 'fa-bell'; ?> notif-icon" <?php if($notif['type'] != 'BLOCKER') echo 'style="color: #efbc4d;"'; ?>></i>
                                        <div class="notif-info">
                                            <h6><?php echo htmlspecialchars($notif['work_name'] ?: 'New Notification'); ?></h6>
                                            <p><?php echo date('h:i A', strtotime($notif['created_date'])); ?></p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            </div> <!-- End container-fluid -->
        </div> <!-- End hm-main-content-scrollable -->

        <div class="hm-fixed-footer">
            <?php include '../include/website_footer.php'; ?>
        </div>

    </div>

</div>

<!-- Modal for Viewing Update Details -->
<div class="modal fade" id="updateDetailsModal" tabindex="-1" aria-labelledby="updateDetailsModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-md modal-dialog-centered">
    <div class="modal-content" style="border-radius: 16px; border: none; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
      <div class="modal-header" style="background: linear-gradient(135deg, #6420a5 0%, #9034d6 100%); color: white; border-bottom: none; padding: 20px 24px;">
        <h5 class="modal-title" id="updateDetailsModalLabel" style="font-weight: 700; font-family: 'Outfit', sans-serif;"><i class="fa-solid fa-circle-info me-2"></i> <span data-i18n="dbUpdateDetails">Update Details</span></h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" style="padding: 24px;">
        <div class="text-center mb-4">
            <div style="width: 70px; height: 70px; border-radius: 50%; background: #f3e8ff; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 15px; box-shadow: 0 4px 10px rgba(100, 32, 165, 0.1);">
                <i class="fa-solid fa-list-check" style="color: #6420a5; font-size: 30px;"></i>
            </div>
            <h4 id="modal-update-work" style="font-weight: 700; color: #1e293b; font-family: 'Outfit', sans-serif;"></h4>
        </div>
        
        <div class="p-3" style="background: #f8fafc; border-radius: 12px; border: 1px solid #e2e8f0;">
            <div class="d-flex justify-content-between mb-3 border-bottom pb-2">
                <span style="color: #64748b; font-weight: 500;" data-i18n="dbStageName">Stage Name</span>
                <strong id="modal-update-stage" style="color: #0f172a;"></strong>
            </div>
            <div class="d-flex justify-content-between mb-3 border-bottom pb-2">
                <span style="color: #64748b; font-weight: 500;" data-i18n="dbProgress">Progress</span>
                <strong id="modal-update-progress" style="color: #10b981;"></strong>
            </div>
            <div class="d-flex justify-content-between mb-3 border-bottom pb-2">
                <span style="color: #64748b; font-weight: 500;" data-i18n="dbStatus">Status</span>
                <strong id="modal-update-status" style="color: #0f172a;"></strong>
            </div>
            <div class="d-flex justify-content-between">
                <span style="color: #64748b; font-weight: 500;" data-i18n="dbDateUpdated">Date Updated</span>
                <strong id="modal-update-date" style="color: #0f172a;"></strong>
            </div>
        </div>
      </div>
      <div class="modal-footer" style="border-top: none; padding: 16px 24px;">
        <button type="button" class="btn btn-secondary w-100" data-bs-dismiss="modal" style="border-radius: 8px; font-weight: 600; padding: 10px;" data-i18n="btnClose">Close</button>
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

    // Pass PHP values to JS
    const recentUpdatesData = <?php echo json_encode($recentUpdates ?: []); ?>;
    const completedWorks = <?php echo $completedWorks; ?>;
    const pendingWorks = <?php echo $totalWorks - $completedWorks; ?>;
    const totalSanctioned = <?php echo $totalSanctioned; ?>;
    const totalRemaining = <?php echo $totalRemaining; ?>;

    // View Update Details Modal logic
    function viewUpdateDetails(index) {
        if (!recentUpdatesData || !recentUpdatesData[index]) return;
        
        const update = recentUpdatesData[index];
        
        document.getElementById('modal-update-work').innerText = update.work_name || 'N/A';
        document.getElementById('modal-update-stage').innerText = update.stage_name || 'N/A';
        document.getElementById('modal-update-progress').innerText = (update.progress_percentage || '0') + '%';
        
        // Handle undefined work_status robustly
        let statusText = update.work_status ? update.work_status : 'In Progress';
        document.getElementById('modal-update-status').innerText = statusText;
        
        const dateObj = new Date(update.updated_date);
        document.getElementById('modal-update-date').innerText = isNaN(dateObj.getTime()) ? update.updated_date : dateObj.toLocaleDateString('en-US');
        
        const updateModal = new bootstrap.Modal(document.getElementById('updateDetailsModal'));
        updateModal.show();
    }

    // Initialize Charts to match design
    document.addEventListener("DOMContentLoaded", function() {
        const lang = localStorage.getItem('hmLang') || 'eng';
        const completedLabel = lang === 'mar' ? 'पूर्ण' : 'Completed';
        const pendingLabel = lang === 'mar' ? 'प्रलंबित' : 'Pending';
        const schoolFundLabel = lang === 'mar' ? 'शाळा निधी' : 'School Fund';
        const sanctionedLabel = lang === 'mar' ? 'एकूण मंजूर निधी' : 'Total Sanctioned';
        const remainingLabel = lang === 'mar' ? 'एकूण उर्वरित निधी' : 'Total Remaining';

        // Donut Chart
        const ctxDonut = document.getElementById('donutChart');
        if (ctxDonut) {
            const ctxDonut2D = ctxDonut.getContext('2d');
            const donutGradient = ctxDonut2D.createLinearGradient(0, 0, 0, 400);
            donutGradient.addColorStop(0, '#8b5cf6');
            donutGradient.addColorStop(1, '#3b82f6');
            
            // Custom shadow plugin for 4D effect
            const shadowPlugin = {
                id: 'shadowPlugin',
                beforeDraw: (chart) => {
                    const ctx = chart.ctx;
                    ctx.save();
                    ctx.shadowColor = 'rgba(0, 0, 0, 0.15)';
                    ctx.shadowBlur = 10;
                    ctx.shadowOffsetX = 5;
                    ctx.shadowOffsetY = 5;
                },
                afterDraw: (chart) => {
                    chart.ctx.restore();
                }
            };
 
            new Chart(ctxDonut2D, {
                type: 'doughnut',
                data: {
                    labels: [completedLabel, pendingLabel],
                    datasets: [{
                        data: [completedWorks, pendingWorks],
                        backgroundColor: [donutGradient, '#e2e8f0'],
                        hoverBackgroundColor: [donutGradient, '#cbd5e1'],
                        borderWidth: 2,
                        borderColor: '#ffffff',
                        cutout: '70%',
                        borderRadius: 20,
                        hoverOffset: 10
                    }]
                },
                options: {
                    layout: {
                        padding: 15
                    },
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: {
                        animateScale: true,
                        animateRotate: true,
                        duration: 2000,
                        easing: 'easeOutQuart'
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: { 
                            enabled: true,
                            backgroundColor: 'rgba(255, 255, 255, 0.9)',
                            titleColor: '#1e293b',
                            bodyColor: '#1e293b',
                            borderColor: '#e2e8f0',
                            borderWidth: 1,
                            padding: 10,
                            boxPadding: 4,
                            usePointStyle: true,
                        }
                    }
                },
                plugins: [shadowPlugin]
            });
        }
 
        // Bar Chart
        const ctxBar = document.getElementById('barChart');
        if (ctxBar) {
            const ctxBar2D = ctxBar.getContext('2d');
            
            const barGradient1 = ctxBar2D.createLinearGradient(0, 0, 0, 400);
            barGradient1.addColorStop(0, '#3b82f6');
            barGradient1.addColorStop(1, '#1d4ed8');
            
            const barGradient2 = ctxBar2D.createLinearGradient(0, 0, 0, 400);
            barGradient2.addColorStop(0, '#22c55e');
            barGradient2.addColorStop(1, '#15803d');
 
            new Chart(ctxBar2D, {
                type: 'bar',
                data: {
                    labels: [schoolFundLabel],
                    datasets: [
                        {
                            label: sanctionedLabel,
                            data: [totalSanctioned],
                            backgroundColor: barGradient1,
                            hoverBackgroundColor: '#2563eb',
                            borderRadius: 6,
                            borderSkipped: false,
                            barPercentage: 0.4,
                            categoryPercentage: 0.5
                        },
                        {
                            label: remainingLabel,
                            data: [totalRemaining],
                            backgroundColor: barGradient2,
                            hoverBackgroundColor: '#16a34a',
                            borderRadius: 6,
                            borderSkipped: false,
                            barPercentage: 0.4,
                            categoryPercentage: 0.5
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: {
                        duration: 2500,
                        easing: 'easeOutElastic'
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: 'rgba(255, 255, 255, 0.95)',
                            titleColor: '#1e293b',
                            bodyColor: '#1e293b',
                            borderColor: '#e2e8f0',
                            borderWidth: 1,
                            padding: 10,
                            usePointStyle: true
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return '₹' + value.toLocaleString();
                                },
                                font: { size: 11, color: '#64748b' }
                            },
                            grid: {
                                color: '#e2e8f0',
                                drawBorder: false
                            }
                        },
                        x: {
                            grid: { display: false },
                            ticks: { font: { size: 11, color: '#64748b' } }
                        }
                    }
                }
            });
        }
    });
</script>

</body>
</html>