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

// 1. Fetch Aggregated Fund Data for KPIs and Bar Chart
$query = "SELECT 
            work_name, 
            MAX(sanctioned_amount) as approved_amount, 
            SUM(amount_spent) as total_spent 
          FROM hm_fund_details 
          WHERE hm_id = ? 
          GROUP BY work_name";

$stmt = $conn->prepare($query);
$total_works = 0;
$completed_works = 0;
$in_progress_works = 0;
$pending_works = 0;

$total_sanctioned = 0;
$total_spent = 0;

if($stmt) {
    $stmt->bind_param("i", $hm_id);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $total_works++;
        $approved = (float)$row['approved_amount'];
        $spent = (float)$row['total_spent'];
        
        $total_sanctioned += $approved;
        $total_spent += $spent;

        if($spent >= $approved && $approved > 0) {
            $completed_works++;
        } elseif ($spent > 0) {
            $in_progress_works++;
        } else {
            $pending_works++;
        }
    }
    $stmt->close();
}

$total_remaining = $total_sanctioned - $total_spent;
if($total_remaining < 0) $total_remaining = 0;

// Calculate Donut Chart percentages
$total_active = $completed_works + $pending_works + $in_progress_works;
$percent_completed = $total_active > 0 ? round(($completed_works / $total_active) * 100) : 0;
$percent_pending = $total_active > 0 ? round((($pending_works + $in_progress_works) / $total_active) * 100) : 0;

// 2. Fetch Recent Updates
$recent_updates = [];
$update_query = "SELECT work_name, expense_date, amount_spent, work_type 
                 FROM hm_fund_details 
                 WHERE hm_id = ? AND amount_spent > 0
                 ORDER BY expense_date DESC, id DESC 
                 LIMIT 5";
$stmt2 = $conn->prepare($update_query);
if($stmt2) {
    $stmt2->bind_param("i", $hm_id);
    $stmt2->execute();
    $res2 = $stmt2->get_result();
    while($r = $res2->fetch_assoc()) {
        $recent_updates[] = $r;
    }
    $stmt2->close();
}

// 3. Fetch Recent Notifications (Reminders/Blockers)
$top_notifications = [];
$notif_query = "SELECT type, created_date, work_name 
                FROM reminder_blocker 
                ORDER BY created_date DESC 
                LIMIT 5";
$stmt3 = $conn->prepare($notif_query);
if($stmt3) {
    $stmt3->execute();
    $res3 = $stmt3->get_result();
    while($r = $res3->fetch_assoc()) {
        $top_notifications[] = $r;
    }
    $stmt3->close();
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
    <link href="css/hm_dashboard.css?v=2.0.4" rel="stylesheet">

    <!-- Chart JS -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            <!-- Header Top Bar (Navbar) -->
            <div class="mb-4 d-flex align-items-center bg-white p-3 shadow-sm" style="border-radius: 16px; border: 1px solid rgba(226, 232, 240, 0.8);">
                <div class="container-fluid d-flex flex-nowrap align-items-center px-1">
                    <div class="d-flex align-items-center flex-grow-1 overflow-hidden">
                        <!-- Mobile Sidebar Toggle -->
                        <button class="btn btn-light d-lg-none me-3 shadow-sm border-0 d-flex justify-content-center align-items-center flex-shrink-0" style="width: 44px; height: 44px; background: linear-gradient(135deg, #7f2ab3 0%, #f3be46 100%); color: white; border-radius: 12px;" type="button" id="sidebarCollapse" onclick="toggleSidebar()" aria-label="Toggle Sidebar">
                            <i class="fa-solid fa-bars fs-6"></i>
                        </button>
                        <h4 class="fw-bold mb-0 text-dark" style="font-size: 22px;">Dashboard</h4>
                    </div>
                </div>
            </div>

            <div class="container-fluid p-0 flex-grow-1" style="overflow: hidden;">
                <!-- KPI Cards Row -->
            <div class="row g-4 mb-4">
                <!-- Card 1 -->
                <div class="col-md-3">
                    <div class="hm-card kpi-card kpi-card-purple">
                        <div class="kpi-icon-box">
                            <i class="fa-solid fa-layer-group"></i>
                        </div>
                        <div class="kpi-details">
                            <h6>Total Works</h6>
                            <h2><?php echo $total_works; ?></h2>
                        </div>
                    </div>
                </div>
                <!-- Card 2 -->
                <div class="col-md-3">
                    <div class="hm-card kpi-card kpi-card-green">
                        <div class="kpi-icon-box">
                            <i class="fa-solid fa-circle-check"></i>
                        </div>
                        <div class="kpi-details">
                            <h6>Completed Works</h6>
                            <h2><?php echo $completed_works; ?></h2>
                        </div>
                    </div>
                </div>
                <!-- Card 3 -->
                <div class="col-md-3">
                    <div class="hm-card kpi-card kpi-card-yellow">
                        <div class="kpi-icon-box">
                            <i class="fa-solid fa-clock"></i>
                        </div>
                        <div class="kpi-details">
                            <h6>In Progress Works</h6>
                            <h2><?php echo $in_progress_works; ?></h2>
                        </div>
                    </div>
                </div>
                <!-- Card 4 -->
                <div class="col-md-3">
                    <div class="hm-card kpi-card kpi-card-pink">
                        <div class="kpi-icon-box">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                        </div>
                        <div class="kpi-details">
                            <h6>Pending Works</h6>
                            <h2><?php echo $pending_works; ?></h2>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="row g-4 mb-4">
                <div class="col-md-6">
                    <div class="hm-card dashboard-equal-card">
                        <h5 class="hm-card-title">Completion Progress</h5>
                        <div class="chart-container d-flex justify-content-center align-items-center">
                            <div style="width: 220px; position: relative;">
                                <canvas id="donutChart"></canvas>
                                <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); text-align: center;">
                                    <h2 class="fw-bold mb-0" style="font-size: 32px;"><?php echo $percent_completed; ?>%</h2>
                                    <small class="text-muted">Completed</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="hm-card dashboard-equal-card">
                        <h5 class="hm-card-title"><i class="fa-solid fa-chart-simple theme-text me-2"></i> Funds Overview (Fund)</h5>
                        <div class="d-flex justify-content-center mb-3 gap-4" style="font-size: 13px;">
                            <div><span style="display:inline-block; width:12px; height:12px; background:#7c3aed; border-radius:50%; margin-right:6px;"></span>Total Sanctioned (Total Sanctioned)</div>
                            <div><span style="display:inline-block; width:12px; height:12px; background:#facc15; border-radius:50%; margin-right:6px;"></span>Total Remaining (Total Remaining)</div>
                        </div>
                        <div class="chart-container">
                            <canvas id="barChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Lists Row -->
            <div class="row g-4 mb-4">
                <div class="col-md-6">
                    <div class="hm-card dashboard-equal-card">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5 class="hm-card-title mb-0"><i class="fa-solid fa-clock-rotate-left theme-text me-2"></i> Recent Updates</h5>
                            <a href="#" class="view-all-link">View All <i class="fa-solid fa-arrow-right ms-1"></i></a>
                        </div>
                        <div class="update-list">
                            <?php if(!empty($recent_updates)): ?>
                                <?php foreach($recent_updates as $upd): ?>
                                <div class="update-item">
                                    <div class="kpi-icon-box theme-icon-bg" style="width: 45px; height: 45px; margin-right: 15px;">
                                        <i class="fa-solid fa-indian-rupee-sign" style="font-size: 20px;"></i>
                                    </div>
                                    <div class="update-info">
                                        <h6><?php echo htmlspecialchars($upd['work_name']); ?></h6>
                                        <p>Type: <?php echo htmlspecialchars($upd['work_type']); ?><br><i>Spent: ₹<?php echo number_format($upd['amount_spent'], 2); ?></i></p>
                                    </div>
                                    <div class="update-meta">
                                        <span class="date mb-2"><?php echo date('d/m/Y', strtotime($upd['expense_date'])); ?></span>
                                        <a href="hm_fund_report.php" class="view-link">View <i class="fa-solid fa-arrow-right"></i></a>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-muted text-center mt-3">No recent updates found.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="hm-card dashboard-equal-card">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5 class="hm-card-title mb-0"><i class="fa-solid fa-bell theme-text me-2"></i> Notifications</h5>
                            <a href="hm_notification.php" class="view-all-link">View All <i class="fa-solid fa-arrow-right ms-1"></i></a>
                        </div>
                        <div class="notif-list mt-3">
                            <?php if(!empty($top_notifications)): ?>
                                <?php foreach($top_notifications as $n): 
                                    $isBlocker = strtoupper($n['type']) === 'BLOCKER';
                                    $iconColor = $isBlocker ? '#ef4444' : '#f97316';
                                    $iconClass = $isBlocker ? 'fa-triangle-exclamation' : 'fa-bell';
                                ?>
                                    <div class="notif-item" style="border-left-color: <?php echo $iconColor; ?>;">
                                        <i class="fa-solid <?php echo $iconClass; ?> notif-icon" style="color: <?php echo $iconColor; ?>;"></i>
                                        <div class="notif-info">
                                            <h6><?php echo htmlspecialchars($n['type']); ?></h6>
                                            <p style="color: #1e293b; font-weight: 500; font-size: 13px; margin-bottom: 2px;">
                                                <?php echo htmlspecialchars($n['work_name']); ?>
                                            </p>
                                            <p><?php echo date('d/m/Y h:i A', strtotime($n['created_date'])); ?></p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-muted text-center mt-3">No new notifications.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            </div> <!-- End container-fluid -->
        </div> <!-- End hm-main-content -->

        <div class="hm-fixed-footer">
            <?php include '../include/website_footer.php'; ?>
        </div>

    </div>

</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('active');
    }

    // Initialize Charts to match design
    document.addEventListener("DOMContentLoaded", function() {
        
        // Donut Chart
        const ctxDonut = document.getElementById('donutChart');
        if (ctxDonut) {
            new Chart(ctxDonut.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: ['Completed', 'Pending / In Progress'],
                    datasets: [{
                        data: [<?php echo $percent_completed; ?>, <?php echo $percent_pending; ?>],
                        backgroundColor: ['#7c3aed', '#facc15'],
                        borderWidth: 0,
                        cutout: '75%',
                        borderRadius: 50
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
        }

        // Bar Chart
        const ctxBar = document.getElementById('barChart');
        if (ctxBar) {
            new Chart(ctxBar.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: ['School Fund (School Fund)'],
                    datasets: [
                        {
                            label: 'Total Sanctioned',
                            data: [<?php echo $total_sanctioned; ?>],
                            backgroundColor: '#7c3aed',
                            borderRadius: 4,
                            barPercentage: 0.3,
                            categoryPercentage: 0.5
                        },
                        {
                            label: 'Total Remaining',
                            data: [<?php echo $total_remaining; ?>],
                            backgroundColor: '#facc15',
                            borderRadius: 4,
                            barPercentage: 0.3,
                            categoryPercentage: 0.5
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false } // Custom legend in HTML
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 20000,
                            ticks: {
                                callback: function(value) {
                                    return '₹' + value.toLocaleString();
                                },
                                stepSize: 2000,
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
