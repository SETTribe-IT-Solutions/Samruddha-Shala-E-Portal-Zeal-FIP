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
<<<<<<< Updated upstream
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
=======
        <div class="content-area">
<<<<<<< HEAD
>>>>>>> Stashed changes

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
        
<<<<<<< Updated upstream
=======
        <div>
            <h3 class="fw-bold mb-1">
                <i class="fa-solid fa-user-tie text-primary d-none d-md-inline-block me-2"></i>Sachiv Dashboard
            </h3>
            <p class="text-muted mb-0">
                Welcome to Samruddha Shala E-Portal
            </p>
        </div>
    </div>

    <!-- KPI CARDS -->
    <div class="row g-4">

        <div class="col-md-3">
            <div class="card dashboard-card p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6>Total Works</h6>
                        <h2><?php echo htmlspecialchars($total_works); ?></h2>
=======
            
            <div class="row">
                <!-- Main Content (Left 9 cols) -->
                <div class="col-lg-9">
                    
                    <div class="d-flex align-items-center mb-4">
                        <button class="btn btn-light d-lg-none me-3 shadow-sm border-0 d-flex justify-content-center align-items-center flex-shrink-0" style="width: 44px; height: 44px; background: linear-gradient(135deg, #6420a5 0%, #efbc4d 100%); color: white; border-radius: 12px;" type="button" id="menuToggle" aria-label="Toggle Sidebar">
                            <i class="fa-solid fa-bars fs-5"></i>
                        </button>
                        <h3 class="fw-bold mb-0">Dashboard</h3>
>>>>>>> edec277111ecfeaad6476fbb818b4669df0330b8
                    </div>

                    <!-- KPI Row -->
                    <div class="row g-3 mb-4">
                        <div class="col-md col-sm-6">
                            <div class="card p-3 kpi-card new-card h-100">
                                <div class="d-flex align-items-center">
                                    <div class="kpi-icon-circle bg-light-primary text-primary">
                                        <i class="fa-solid fa-school"></i>
                                    </div>
                                    <div class="ms-3">
                                        <div class="kpi-label text-muted small fw-bold">Total Schools</div>
                                        <div class="kpi-value fs-4 fw-bold">2</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md col-sm-6">
                            <div class="card p-3 kpi-card new-card h-100">
                                <div class="d-flex align-items-center">
                                    <div class="kpi-icon-circle bg-light-purple text-purple">
                                        <i class="fa-solid fa-list-ul"></i>
                                    </div>
                                    <div class="ms-3">
                                        <div class="kpi-label text-muted small fw-bold">Total Works</div>
                                        <div class="kpi-value fs-4 fw-bold">2</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md col-sm-6">
                            <div class="card p-3 kpi-card new-card h-100">
                                <div class="d-flex align-items-center">
                                    <div class="kpi-icon-circle bg-light-info text-info">
                                        <i class="fa-solid fa-indian-rupee-sign"></i>
                                    </div>
                                    <div class="ms-3">
                                        <div class="kpi-label text-muted small fw-bold">Total Budget</div>
                                        <div class="kpi-value fs-4 fw-bold">₹20,000</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md col-sm-6">
                            <div class="card p-3 kpi-card new-card h-100">
                                <div class="d-flex align-items-center">
                                    <div class="kpi-icon-circle bg-light-warning text-warning">
                                        <i class="fa-solid fa-bell"></i>
                                    </div>
                                    <div class="ms-3">
                                        <div class="kpi-label text-muted small fw-bold">Total Alerts</div>
                                        <div class="kpi-value fs-4 fw-bold">2</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md col-sm-12">
                            <div class="card p-3 kpi-card new-card h-100">
                                <div class="d-flex align-items-center">
                                    <div class="kpi-icon-circle bg-light-success text-success">
                                        <i class="fa-solid fa-check-circle"></i>
                                    </div>
                                    <div class="ms-3">
                                        <div class="kpi-label text-muted small fw-bold">Total Approvals</div>
                                        <div class="kpi-value fs-4 fw-bold">0</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Charts Row -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-8">
                            <div class="card p-4 h-100 new-card">
                                <div class="d-flex justify-content-between align-items-center mb-4">
                                    <h6 class="fw-bold m-0">Work Completion Overview</h6>
                                    <div class="d-flex gap-3 small">
                                        <div><span class="d-inline-block rounded-circle bg-success me-1" style="width:8px;height:8px;"></span>Completed</div>
                                        <div><span class="d-inline-block rounded-circle bg-primary me-1" style="width:8px;height:8px;"></span>In Progress</div>
                                        <div><span class="d-inline-block rounded-circle bg-danger me-1" style="width:8px;height:8px;"></span>Pending</div>
                                    </div>
                                </div>
                                <div style="height: 250px;">
                                    <canvas id="barChart"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card p-4 h-100 new-card">
                                <h6 class="fw-bold mb-4">Overall Progress</h6>
                                <div class="position-relative d-flex justify-content-center mb-3">
                                    <div style="width: 150px; height: 150px;">
                                        <canvas id="donutChart"></canvas>
                                    </div>
                                    <div class="position-absolute top-50 start-50 translate-middle text-center" style="margin-top: 5px;">
                                        <h3 class="fw-bold m-0" style="font-size: 28px;">38%</h3>
                                        <small class="text-muted" style="font-size: 11px;">Completed</small>
                                    </div>
                                </div>
                                
                                <div class="mt-4 px-2">
                                    <div class="d-flex justify-content-between mb-1">
                                        <span class="text-muted small fw-bold">Completed</span>
                                        <span class="text-muted small fw-bold">0%</span>
                                    </div>
                                    <div class="progress mb-3" style="height: 6px;">
                                        <div class="progress-bar bg-light" role="progressbar" style="width: 0%"></div>
                                    </div>
                                    <div class="d-flex justify-content-between mb-1">
                                        <span class="text-muted small fw-bold">Pending</span>
                                        <span class="text-muted small fw-bold">100%</span>
                                    </div>
                                    <div class="progress" style="height: 6px;">
                                        <div class="progress-bar bg-warning" role="progressbar" style="width: 100%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Bottom Row -->
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="card p-4 h-100 new-card">
                                <h6 class="fw-bold mb-4"><i class="fa-solid fa-clock-rotate-left me-2 text-muted"></i>Recent Activities</h6>
                                
                                <div class="activity-item d-flex align-items-center p-3 bg-light rounded-3 mb-2 border">
                                    <div class="activity-dot bg-success rounded-circle me-3" style="width: 10px; height: 10px;"></div>
                                    <div class="flex-grow-1">
                                        <div class="fw-bold small">Shrimati. Kavita Shinde</div>
                                        <div class="text-muted small">Logged in successfully</div>
                                    </div>
                                    <i class="fa-solid fa-check-circle text-success"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card p-4 h-100 new-card">
                                <h6 class="fw-bold mb-4"><i class="fa-solid fa-building me-2 text-muted"></i>Work Progress Status</h6>
                                
                                <div class="mb-4">
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="small fw-bold">Shrimati. Kavita Shinde <br><span class="text-muted fw-normal">(Dindori)</span></span>
                                        <span class="small fw-bold text-primary align-self-end">60%</span>
                                    </div>
                                    <div class="progress" style="height: 8px;">
                                        <div class="progress-bar bg-primary" role="progressbar" style="width: 60%; border-radius: 4px;"></div>
                                    </div>
                                </div>
                                
                                <div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="small fw-bold">Shrimati. Savita Ghatte <br><span class="text-muted fw-normal">(Peth)</span></span>
                                        <span class="small fw-bold text-primary align-self-end">28%</span>
                                    </div>
                                    <div class="progress" style="height: 8px;">
                                        <div class="progress-bar bg-primary" role="progressbar" style="width: 28%; border-radius: 4px;"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
                
                <!-- Right Sidebar (Right 3 cols) -->
                <div class="col-lg-3 mt-4 mt-lg-0">
                    
                    <div class="d-flex justify-content-lg-end mb-4">
                        <button class="btn btn-primary d-flex align-items-center justify-content-center" style="background-color: #2563eb; border: none; border-radius: 8px; padding: 8px 16px; height: 40px; width: auto;" title="Refresh Data" onclick="location.reload();">
                            <i class="fa-solid fa-rotate-right me-2"></i>
                            <span class="fw-bold" style="font-size: 14px;">Refresh Data</span>
                        </button>
                    </div>

                    <!-- Notifications -->
                    <div class="card p-3 mb-3 new-card">
                        <h6 class="fw-bold mb-3">Notifications (0)</h6>
                        <div class="text-center text-muted small py-4">No new notifications</div>
                    </div>
                    
                    <!-- Reminder -->
                    <div class="card p-4 mb-3 new-card">
                        <h6 class="fw-bold mb-4"><i class="fa-solid fa-bell text-warning me-2"></i>Reminder</h6>
                        <div class="small text-muted mb-2">01-07-2026, 10:30 AM</div>
                        <div class="text-primary small fw-bold mb-2">Work Completion</div>
                        <div class="fw-bold mb-3 text-dark">School Building</div>
                        <p class="small text-muted mb-4">Priority: This work has not been updated in 15 days. Please update.</p>
                        <a href="#" class="text-danger small fw-bold text-decoration-none">Savita Ghatte <i class="fa-solid fa-play ms-1" style="font-size: 10px;"></i></a>
                    </div>
                    
                    <!-- Quick Links -->
                    <div class="card p-4 new-card">
                        <h6 class="fw-bold mb-4">Quick Links</h6>
                        <div class="d-grid gap-3">
                            <a href="#" class="btn btn-light text-primary fw-bold btn-sm py-2 rounded-3" style="background-color: #eef2ff; border: 1px solid #e0e7ff;">Add New Work</a>
                            <a href="sachiv_work_master.php" class="btn btn-light text-purple fw-bold btn-sm py-2 rounded-3" style="background-color: #faf5ff; border: 1px solid #f3e8ff;">Work List</a>
                            <a href="Financial_Master.php" class="btn btn-light text-success fw-bold btn-sm py-2 rounded-3" style="background-color: #f0fdf4; border: 1px solid #dcfce7;">Reports</a>
                            <a href="#" class="btn btn-light fw-bold btn-sm py-2 rounded-3" style="background-color: #fffbeb; border: 1px solid #fef3c7; color: #d97706 !important;">Settings</a>
                        </div>
                    </div>

                </div>
            </div>
<<<<<<< HEAD
        </div>

        <div class="col-md-3">
            <div class="card dashboard-card p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6>Completed</h6>
                        <h2><?php echo htmlspecialchars($completed_works); ?></h2>
                    </div>

                    <div class="icon-box bg-green">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card dashboard-card p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6>Pending</h6>
                        <h2><?php echo htmlspecialchars($pending_works); ?></h2>
                    </div>

                    <div class="icon-box bg-orange">
                        <i class="fas fa-clock"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card dashboard-card p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6>Alerts</h6>
                        <h2><?php echo htmlspecialchars($alerts_count); ?></h2>
                    </div>

                    <div class="icon-box bg-red">
                        <i class="fas fa-bell"></i>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- QUICK ACTIONS -->
    <div class="row mt-4">

        <div class="col-md-6">
            <div class="card dashboard-card p-4 h-100">

                <h5>Quick Actions</h5>

                <a href="sachiv_work_master.php"
                   class="btn btn-sidebar-gradient w-100 mb-2">
                    <i class="fa-solid fa-list"></i>
                    Work Master
                </a>
                
                <a href="Financial_Master.php"
                   class="btn btn-sidebar-gradient w-100 mb-2">
                    <i class="fa-solid fa-coins"></i>
                    Financial Master
                </a>

            </div>
        </div>

        <div class="col-md-6">
            <div class="card dashboard-card p-4 h-100">

                <h5>Recent Notifications</h5>

                <ul class="list-group">
                    <li class="list-group-item">New Work Assigned</li>
                    <li class="list-group-item">Utility Report Updated</li>
                    <li class="list-group-item">Progress Report Submitted</li>
                </ul>

            </div>
        </div>

    </div>

    <!-- RECENT WORKS -->
    <div class="card table-card mt-4">

        <div class="card-header bg-white">
            <h5 class="mb-0">Recent Works</h5>
        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered">

                    <thead class="table-light">
                        <tr>
                            <th>Sr No</th>
                            <th>Work Name</th>
                            <th>Fund Source</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        <tr>
                            <td>1</td>
                            <td>Classroom Repair</td>
                            <td>ZP Fund</td>
                            <td>
                                <span class="badge bg-success">
                                    Completed
                                </span>
                            </td>
                        </tr>

                        <tr>
                            <td>2</td>
                            <td>Water Tank Installation</td>
                            <td>Annual Plan</td>
                            <td>
                                <span class="badge bg-orange text-white">
                                    Ongoing
                                </span>
                            </td>
                            
                        </tr>

                        <tr>
                            <td>3</td>
                            <td>Toilet Construction</td>
                            <td>CSR Fund</td>
                            <td>
                                <span class="badge bg-danger">
                                    Pending
                                </span>
                            </td>
                            
                        </tr>

                    </tbody>

                </table>

            </div>

        </div>

    </div>
=======
>>>>>>> edec277111ecfeaad6476fbb818b4669df0330b8

        </div>

>>>>>>> Stashed changes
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
<<<<<<< Updated upstream
});
</script>
</body>
</html>
=======

    // Bar Chart
    const barCtx = document.getElementById('barChart').getContext('2d');
    new Chart(barCtx, {
        type: 'bar',
        data: {
            labels: ['Completed', 'In Progress', 'Pending'],
            datasets: [{
                label: 'Works',
                data: [0, 0, 100], // Example data to match mockup 
                backgroundColor: ['#22c55e', '#3b82f6', '#ef4444'],
                borderRadius: 4,
                barPercentage: 0.3
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    max: 100,
                    ticks: {
                        callback: function(value) { return value + "%" }
                    },
                    grid: { color: '#f1f5f9' },
                    border: { display: false }
                },
                x: {
                    grid: { display: false },
                    border: { display: false }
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
>>>>>>> Stashed changes
