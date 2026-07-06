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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Samruddha Shala E-Portal - Head Master Work Master</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- CSS -->
    <link href="../css/sidebar.css" rel="stylesheet">
    <link href="css/hm_dashboard.css?v=1.0.1" rel="stylesheet">

    <style>
        .badge-status {
            padding: 5px 12px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 11px;
            display: inline-block;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .status-progress { background-color: #e0f2fe; color: #0284c7; border: 1px solid #bae6fd; }
        .status-completed { background-color: #dcfce7; color: #16a34a; border: 1px solid #bbf7d0; }
        .status-pending { background-color: #ffefc2; color: #d97706; border: 1px solid #fde68a; }

        .table thead th {
            background-color: #1e293b;
            color: #ffffff;
            font-weight: 600;
            font-size: 13px;
            text-align: center;
            vertical-align: middle;
            border: 1px solid #334155;
            padding: 14px 10px;
        }
        .table tbody td {
            vertical-align: middle;
            text-align: center;
            font-size: 13px;
            color: #334155;
            border: 1px solid #e2e8f0;
            padding: 12px 10px;
        }
        .photo-thumbnail {
            width: 48px;
            height: 48px;
            object-fit: cover;
            border-radius: 8px;
            cursor: pointer;
            border: 2px solid #e2e8f0;
            transition: transform 0.2s ease, border-color 0.2s ease;
        }
        .photo-thumbnail:hover {
            transform: scale(1.1);
            border-color: #6420a5;
        }
        .btn-view-details {
            padding: 4px 12px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 8px;
            background-color: #6420a5;
            color: #ffffff;
            border: none;
            transition: background-color 0.2s ease;
        }
        .btn-view-details:hover {
            background-color: #4c1482;
            color: #ffffff;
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

        <!-- Header Top Bar (Navbar) -->
        <nav class="navbar navbar-expand-lg navbar-light">
            <div class="container-fluid">
                <div class="d-flex align-items-center">
                    <button type="button" id="sidebarCollapse" class="btn btn-link text-dark me-2 d-lg-none" onclick="toggleSidebar()" aria-label="Toggle sidebar">
                        <i class="fas fa-align-left fs-5"></i>
                    </button>
                    <h5 class="mb-0 fw-bold" id="pageMainHeader" data-en="School Progress Reporting Desk" data-mr="शाळा प्रगती अहवाल डेस्क">School Progress Reporting Desk</h5>
                </div>

                <div class="ms-auto d-flex align-items-center gap-3">
                    <!-- Language Selector -->
                    <div class="d-flex align-items-center gap-2 me-2">
                        <label for="langSelector" class="mb-0 fw-semibold small text-muted" data-en="Language" data-mr="भाषा">Language</label>
                        <select id="langSelector" class="form-select form-select-sm border-primary shadow-sm" style="width: 110px;" onchange="setHMLanguage(this.value)">
                            <option value="en">English</option>
                            <option value="mr">मराठी</option>
                        </select>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Main Dashboard Content Area -->
        <div class="container-fluid p-0">

            <!-- PAGE TITLE -->
            <div class="card p-4 mb-4">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h3 class="fw-bold mb-1 text-dark">
                            <i class="fa-solid fa-list-check me-2 text-primary"></i>
                            <span data-en="HM Work Master" data-mr="मुख्याध्यापक कार्य व्यवस्थापक">HM Work Master</span>
                        </h3>
                        <p class="text-muted mb-0" data-en="Monitor the verification status, blockers, and geo-tagged photos uploaded for school stages." data-mr="शाळा टप्प्यांसाठी अपलोड केलेले पडताळणी प्रलंबित अहवाल, अडथळे आणि जिओ-टॅग केलेले फोटो पहा.">
                            Monitor the verification status, blockers, and geo-tagged photos uploaded for school stages.
                        </p>
                    </div>
                    <div class="col-md-4 mt-3 mt-md-0 text-md-end">
                        <a href="hm_update_work_progress.php" class="btn btn-primary fw-semibold px-4 py-2.5" style="border-radius: 12px; background: linear-gradient(135deg, var(--hm-primary) 0%, var(--hm-primary-light) 100%); border: none; box-shadow: 0 4px 12px rgba(100, 32, 165, 0.2);">
                            <i class="fa-solid fa-file-pen me-2"></i>
                            <span data-en="New Progress Report" data-mr="नवीन प्रगती अहवाल">New Progress Report</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- CONTROLS & FILTER ROW -->
            <div class="card p-4 mb-4">
                <div class="row g-3">
                    <!-- Search Input -->
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-muted small text-uppercase" data-en="Search School" data-mr="शाळा शोधा">Search School</label>
                        <div class="input-group">
                            <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                            <input type="text" class="form-control border-start-0 ps-0" id="searchFilter" placeholder="Search by school or block..." onkeyup="filterSubmissions()">
                        </div>
                    </div>
                    <!-- Status Filter -->
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-muted small text-uppercase" data-en="Approval Status" data-mr="मंजुरी स्थिती">Approval Status</label>
                        <select class="form-select border-primary shadow-sm" id="statusFilter" onchange="filterSubmissions()">
                            <option value="all" data-en="All Submissions" data-mr="सर्व सबमिशन">All Submissions</option>
                            <option value="pending" data-en="Awaiting Sachiv Verification" data-mr="पडताळणी प्रलंबित">Awaiting Sachiv Verification</option>
                            <option value="approved" data-en="Verification Approved" data-mr="पडताळणी मंजूर">Verification Approved</option>
                        </select>
                    </div>
                    <!-- Blocker Filter -->
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-muted small text-uppercase" data-en="Blocker Status" data-mr="अडथळा स्थिती">Blocker Status</label>
                        <select class="form-select border-primary shadow-sm" id="blockerFilter" onchange="filterSubmissions()">
                            <option value="all" data-en="All Blockers" data-mr="सर्व अडथळे">All Blockers</option>
                            <option value="none" data-en="No Blockers" data-mr="अडथळे नाहीत">No Blockers</option>
                            <option value="active" data-en="Active Blockers" data-mr="सक्रिय अडथळे">Active Blockers</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- TABLE OF SUBMISSIONS -->
            <div class="card p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="fa-solid fa-clock-rotate-left text-primary me-2"></i>
                        <span data-en="Progress Log History" data-mr="प्रगती लॉग इतिहास">Progress Log History</span>
                    </h5>
                    <span class="badge bg-primary px-3 py-2 rounded-pill" id="submissionsCount">0 Entries</span>
                </div>
                
                <!-- Table Responsive Container -->
                <div class="table-responsive" style="border: 1px solid var(--hm-border-color); border-radius: 12px; overflow: hidden;">
                    <table class="table table-hover align-middle mb-0" id="workmasterTable">
                        <thead>
                            <tr>
                                <th style="width: 5%;" data-en="Sr. No." data-mr="अनु. क्र.">Sr. No.</th>
                                <th style="width: 12%;" data-en="Date" data-mr="दिनांक">Date</th>
                                <th style="width: 18%;" data-en="School Name" data-mr="शाळेचे नाव">School Name</th>
                                <th style="width: 15%;" data-en="Work Category" data-mr="कामाचा प्रकार">Work Category</th>
                                <th style="width: 10%;" data-en="Progress Stage" data-mr="प्रगती टप्पा">Progress Stage</th>
                                <th style="width: 10%;" data-en="Amount Spent" data-mr="खर्च केलेली रक्कम">Amount Spent</th>
                                <th style="width: 10%;" data-en="Photo Proof" data-mr="फोटो पुरावा">Photo Proof</th>
                                <th style="width: 10%;" data-en="GPS Coordinates" data-mr="GPS निर्देशांक">GPS Coordinates</th>
                                <th style="width: 12%;" data-en="Status" data-mr="स्थिती">Status</th>
                                <th style="width: 8%;" data-en="Details" data-mr="तपशील">Details</th>
                            </tr>
                        </thead>
                        <tbody id="submissionsTableBody">
                            <!-- Populated dynamically by hm_workmaster.js -->
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        <!-- Fixed Footer -->
        <div class="hm-fixed-footer">
            <?php include '../include/website_footer.php'; ?>
        </div>

    </div>

</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- Database State script -->
<script src="js/db.js"></script>

<!-- Custom JS script for Work Master page -->
<script src="js/hm_workmaster.js"></script>

</body>
</html>