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

$total_works = 0;
$completed_works = 0;
$pending_works = 0;
$alerts_count = 0;

if ($conn) {
    $res = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM work_master");
    if ($res && $row = mysqli_fetch_assoc($res)) {
        $total_works = $row['cnt'];
    }
    
    $res = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM work_master WHERE status = 'Completed'");
    if ($res && $row = mysqli_fetch_assoc($res)) {
        $completed_works = $row['cnt'];
    }
    
    $res = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM work_master WHERE status = 'Pending'");
    if ($res && $row = mysqli_fetch_assoc($res)) {
        $pending_works = $row['cnt'];
    }
    
    $res = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM work_master WHERE status IN ('Delayed', 'Blocked')");
    if ($res && $row = mysqli_fetch_assoc($res)) {
        $alerts_count = $row['cnt'];
    }
}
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
    
    /* Top KPI Cards */
    .kpi-card {
        background: #fff;
        border-radius: 12px;
        padding: 16px;
        border: 1px solid #f1f5f9;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        display: flex;
        align-items: center;
        gap: 16px;
        height: 100%;
    }
    .kpi-icon-wrap {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        flex-shrink: 0;
    }
    .kpi-info h6 {
        margin: 0;
        font-size: 13px;
        color: #64748b;
        font-weight: 500;
    }
    .kpi-info h3 {
        margin: 4px 0 0 0;
        font-size: 24px;
        font-weight: 700;
        color: #0f172a;
    }

    /* Colors for KPI cards */
    .bg-light-blue { background-color: #e0f2fe; color: #0284c7; }
    .bg-light-purple { background-color: #f3e8ff; color: #9333ea; }
    .bg-light-orange { background-color: #ffedd5; color: #ea580c; }
    .bg-light-green { background-color: #dcfce7; color: #16a34a; }

    /* Standard Card */
    .std-card {
        background: #fff;
        border-radius: 16px;
        border: 1px solid #f1f5f9;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.03);
        padding: 24px;
        height: 100%;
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
        height: 250px;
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
                <div class="d-flex align-items-center">
                    <button class="btn btn-light d-lg-none shadow-sm border-0 d-flex justify-content-center align-items-center me-3" style="width: 44px; height: 44px; background: linear-gradient(135deg, #6420a5 0%, #efbc4d 100%); color: white; border-radius: 12px;" type="button" id="menuToggle" aria-label="Toggle Sidebar">
                        <i class="fa-solid fa-bars fs-5"></i>
                    </button>
                    <h2 class="header-title">Dashboard</h2>
                </div>
                <button class="btn-refresh shadow-sm" onclick="location.reload();"><i class="fa-solid fa-rotate me-2"></i> Refresh Data</button>
            </div>

            <!-- Top Cards -->
            <div class="row row-cols-1 row-cols-md-2 row-cols-xl-5 g-3 mb-4">
                <div class="col">
                    <div class="kpi-card">
                        <div class="kpi-icon-wrap bg-light-blue"><i class="fa-solid fa-school"></i></div>
                        <div class="kpi-info">
                            <h6>Total Schools</h6>
                            <h3>2</h3>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="kpi-card">
                        <div class="kpi-icon-wrap bg-light-purple"><i class="fa-solid fa-list"></i></div>
                        <div class="kpi-info">
                            <h6>Total Works</h6>
                            <h3><?php echo $total_works ?: 2; ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="kpi-card">
                        <div class="kpi-icon-wrap bg-light-blue"><i class="fa-solid fa-indian-rupee-sign"></i></div>
                        <div class="kpi-info">
                            <h6>Total Budget</h6>
                            <h3>₹20,000</h3>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="kpi-card">
                        <div class="kpi-icon-wrap bg-light-orange"><i class="fa-solid fa-bell"></i></div>
                        <div class="kpi-info">
                            <h6>Total Alerts</h6>
                            <h3><?php echo $alerts_count ?: 2; ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="kpi-card">
                        <div class="kpi-icon-wrap bg-light-green"><i class="fa-solid fa-circle-check"></i></div>
                        <div class="kpi-info">
                            <h6>Total Approvals</h6>
                            <h3>0</h3>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <!-- Left Main Section -->
                <div class="col-xl-8">
                    
                    <div class="row g-3 mb-4">
                        <div class="col-md-7">
                            <div class="std-card">
                                <div class="custom-legend float-end mb-0">
                                    <div class="legend-item"><div class="legend-color bg-success"></div> Completed</div>
                                    <div class="legend-item"><div class="legend-color bg-primary"></div> In Progress</div>
                                    <div class="legend-item"><div class="legend-color bg-danger"></div> Pending</div>
                                </div>
                                <h5 class="std-card-title">Work Completion Overview</h5>
                                <div class="chart-container" style="height: 280px;">
                                    <canvas id="barChart"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="std-card">
                                <h5 class="std-card-title">Overall Progress</h5>
                                <div class="chart-container" style="height: 220px;">
                                    <canvas id="donutChart"></canvas>
                                    <div class="donut-inner-text">
                                        <h2>38%</h2>
                                        <span>Completed</span>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mt-3 px-2">
                                    <div style="font-size: 13px; color: #1e293b; font-weight: 500;">Completed</div>
                                    <div style="font-size: 13px; color: #1e293b; font-weight: 500;">0%</div>
                                </div>
                                <div class="progress-bar-custom mx-2 mb-3" style="height: 4px; background: #e2e8f0;"></div>
                                
                                <div class="d-flex justify-content-between align-items-center px-2">
                                    <div style="font-size: 13px; color: #1e293b; font-weight: 500;">Pending</div>
                                    <div style="font-size: 13px; color: #1e293b; font-weight: 500;">100%</div>
                                </div>
                                <div class="progress-bar-custom mx-2 mb-1" style="height: 4px; background: #e2e8f0;">
                                    <div class="progress-fill bg-orange" style="width: 100%; background: #f97316;"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="std-card">
                                <h5 class="std-card-title"><i class="fa-solid fa-clock-rotate-left text-secondary"></i> Recent Activities</h5>
                                <div class="mt-3">
                                    <div class="activity-item">
                                        <div class="activity-dot"></div>
                                        <div class="activity-text">
                                            <p>Shrimati. Kavita Shinde</p>
                                            <span>Logged in successfully</span>
                                        </div>
                                        <div class="activity-check"><i class="fa-solid fa-check"></i></div>
                                    </div>
                                    <!-- Additional mock items if needed -->
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="std-card">
                                <h5 class="std-card-title"><i class="fa-solid fa-building-user text-secondary"></i> Work Progress Status</h5>
                                <div class="mt-4">
                                    <div class="progress-item">
                                        <div class="progress-header">
                                            <div>
                                                <p>Shrimati. Kavita Shinde</p>
                                                <span>(Dindori)</span>
                                            </div>
                                            <span class="pct">60%</span>
                                        </div>
                                        <div class="progress-bar-custom">
                                            <div class="progress-fill" style="width: 60%;"></div>
                                        </div>
                                    </div>
                                    <div class="progress-item">
                                        <div class="progress-header">
                                            <div>
                                                <p>Shrimati. Savita Ghatte</p>
                                                <span>(Peth)</span>
                                            </div>
                                            <span class="pct">28%</span>
                                        </div>
                                        <div class="progress-bar-custom">
                                            <div class="progress-fill" style="width: 28%;"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Right Sidebar -->
                <div class="col-xl-4">
                    <div class="std-card mb-4" style="height: auto;">
                        <h5 class="std-card-title" style="font-size: 15px;">Notifications (0)</h5>
                        <div class="text-center py-4 text-muted" style="font-size: 13px;">
                            No new notifications
                        </div>
                    </div>

                    <div class="std-card mb-4" style="height: auto;">
                        <div class="reminder-badge">
                            <i class="fa-solid fa-bell"></i> Reminder
                        </div>
                        <div class="reminder-date">01-07-2026, 10:30 AM</div>
                        <div class="reminder-tag">Work Completion</div>
                        <div class="reminder-title">School Building</div>
                        <div class="reminder-desc">
                            Priority: This work has not been updated in 15 days. Please update.
                        </div>
                        <div class="reminder-sender">
                            Savita Ghatte <i class="fa-solid fa-angle-right mt-1"></i>
                        </div>
                    </div>

                    <div class="std-card" style="height: auto;">
                        <h5 class="std-card-title" style="font-size: 15px;">Quick Links</h5>
                        <div class="mt-3">
                            <a href="#" class="d-block btn-quicklink ql-blue text-decoration-none">Add New Work</a>
                            <a href="sachiv_work_master.php" class="d-block btn-quicklink ql-purple text-decoration-none">Work List</a>
                            <a href="#" class="d-block btn-quicklink ql-green text-decoration-none">Reports</a>
                            <a href="#" class="d-block btn-quicklink ql-orange text-decoration-none">Settings</a>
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
                data: [0, 0, 80],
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
                        label: function(context) { return context.raw + '%'; }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    max: 100,
                    ticks: {
                        stepSize: 25,
                        callback: function(value) { return value + '%'; }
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
            labels: ['Completed', 'Pending'],
            datasets: [{
                data: [38, 62],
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
</script>
</body>
</html>
