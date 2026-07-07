<?php
session_start();

if(empty($_SESSION['user_id']) || empty($_SESSION['username'])){
    header("Location: ../login.php");
    exit();
}

if($_SESSION['role'] != 'HM' && $_SESSION['role'] != 'CEO'){
    header("Location: ../login.php");
    exit();
}

include '../include/dbConfig.php';

// Fetch distinct work types for the filter
$work_types = [];
$wt_query = mysqli_query($conn, "SELECT DISTINCT work_type FROM talukas_school_data WHERE work_type IS NOT NULL AND work_type != '' AND is_active = 1 ORDER BY work_type ASC");
if ($wt_query) {
    while($row = mysqli_fetch_assoc($wt_query)){
        $work_types[] = $row['work_type'];
    }
}

// Fetch work progress data
$works_data = [];
$query = "
    SELECT 
        t.id as work_id, 
        t.work_type, 
        t.work_name, 
        COALESCE(SUM(p.progress_percentage), 0) as total_percent
    FROM (
        SELECT MIN(id) as id 
        FROM talukas_school_data 
        WHERE work_name IS NOT NULL AND work_name != '' AND is_active = 1
        GROUP BY TRIM(work_name), TRIM(work_type)
    ) as unique_works
    JOIN talukas_school_data t ON t.id = unique_works.id
    LEFT JOIN hm_work_progress p ON t.id = p.work_id AND p.is_completed = 1
    GROUP BY t.id, t.work_type, t.work_name
    ORDER BY t.id DESC
";
$result = mysqli_query($conn, $query);

if ($result) {
    while($row = mysqli_fetch_assoc($result)) {
        // Calculate status
        $percent = (float)$row['total_percent'];
        if ($percent >= 100) {
            $status = 'Completed';
            $status_badge = '<span class="badge bg-success bg-opacity-10 text-success border border-success rounded-pill px-3 py-1">Completed</span>';
        } elseif ($percent > 0) {
            $status = 'In Progress';
            $status_badge = '<span class="badge bg-info bg-opacity-10 text-info border border-info rounded-pill px-3 py-1">In Progress</span>';
        } else {
            $status = 'Pending';
            $status_badge = '<span class="badge bg-danger bg-opacity-10 text-danger border border-danger rounded-pill px-3 py-1">Pending</span>';
        }
        
        $row['status_text'] = $status;
        $row['status_badge'] = $status_badge;
        
        // Fetch stages for this work to show in modal if needed, or just link to view
        $row['stages_btn'] = '<button class="btn btn-sm btn-primary rounded-pill px-3" style="background: #8b5cf6; border: none; box-shadow: 0 2px 4px rgba(139, 92, 246, 0.3);" onclick="viewStages('.$row['work_id'].')"><i class="fa-solid fa-eye me-1"></i> View</button>';
        
        // Action buttons
        if ($_SESSION['role'] === 'HM') {
            $row['action_btns'] = '
                <a href="hm_update_work_progress.php?work_id='.$row['work_id'].'" class="btn btn-sm rounded-circle me-1" style="background: #f59e0b; color: white; width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;"><i class="fa-solid fa-pen-to-square"></i></a>
                <button class="btn btn-sm rounded-circle" style="background: #ef4444; color: white; width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;" onclick="deleteWork('.$row['work_id'].')"><i class="fa-solid fa-trash"></i></button>
            ';
        } else {
            $row['action_btns'] = '<span class="text-muted small">No Action</span>';
        }
        
        $works_data[] = $row;
    }
    usort($works_data, function($a, $b) {
        return (int)$b['work_id'] - (int)$a['work_id'];
    });
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Samruddha Shala E-Portal - Work Master</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">

    <!-- CSS -->
    <link href="../css/sidebar.css" rel="stylesheet">
    <link href="css/hm_dashboard.css?v=2.0.4" rel="stylesheet">

    <style>
        #content, .hm-main-content {
            overflow-y: auto !important;
            min-height: 0 !important;
        }
        .title-underline {
            height: 3px; 
            background-color: #3b82f6; 
            margin: 0 auto; 
            border-radius: 2px;
            width: 150px;
        }
        
        /* Custom DataTable Styling to match user design */
        .custom-card {
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            padding: 24px;
            margin-bottom: 24px;
        }
        
        .dt-buttons .btn {
            background-color: #10b981;
            border-color: #10b981;
            color: white;
            font-weight: 500;
            border-radius: 6px;
            padding: 8px 16px;
        }
        .dt-buttons .btn:hover {
            background-color: #059669;
            border-color: #059669;
        }
        
        .dataTables_wrapper .dataTables_filter {
            float: left;
            text-align: left;
        }
        .dataTables_wrapper .dataTables_filter input {
            border-radius: 6px;
            border: 1px solid #cbd5e1;
            padding: 8px 12px;
            width: 300px;
            margin-left: 0;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%2394a3b8' class='bi bi-search' viewBox='0 0 16 16'%3E%3Cpath d='M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: 10px center;
            padding-left: 35px;
        }
        
        #workMasterTable thead th {
            background-color: #2d3748;
            color: white;
            font-weight: 600;
            border: none;
            padding: 15px;
            text-align: center !important;
            vertical-align: middle !important;
        }
        #workMasterTable tbody td {
            vertical-align: middle !important;
            text-align: center !important;
            padding: 15px;
            border-bottom: 1px solid #e2e8f0;
            color: #475569;
            font-weight: 500;
        }
        .table-custom {
            border-radius: 8px;
            overflow: hidden;
            border-collapse: separate;
            border-spacing: 0;
            width: 100%;
            margin-top: 20px !important;
            border: 1px solid #e2e8f0;
        }
        
        .filters-row {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .custom-select {
            border-radius: 6px;
            border: 1px solid #cbd5e1;
            padding: 8px 12px;
            min-width: 180px;
            color: #64748b;
        }
        
        /* Pagination Styling */
        .page-item.active .page-link {
            background-color: #3b82f6;
            border-color: #3b82f6;
        }
        .page-link {
            color: #64748b;
            border-radius: 6px;
            margin: 0 4px;
            border: none;
            background-color: #f1f5f9;
        }
        
        .dataTables_info {
            color: #64748b !important;
            padding-top: 15px !important;
        }
        
        .dataTables_length select {
            border-radius: 6px;
            border: 1px solid #cbd5e1;
            padding: 4px 8px;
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

            <!-- Header Top Bar (Navbar) -->
            <nav class="navbar navbar-expand-lg navbar-light p-3 flex-shrink-0 d-lg-none">
                <div class="container-fluid d-flex flex-nowrap align-items-center px-1">
                    <div class="d-flex align-items-center flex-grow-1 overflow-hidden">
                        <button class="btn btn-light d-lg-none me-2 shadow-sm border-0 d-flex justify-content-center align-items-center flex-shrink-0" style="width: 40px; height: 40px; background: linear-gradient(135deg, #7f2ab3 0%, #f3be46 100%); color: white;" type="button" id="sidebarCollapse" onclick="toggleSidebar()" aria-label="Toggle Sidebar">
                            <i class="fa-solid fa-bars fs-6"></i>
                        </button>
                    </div>
                </div>
            </nav>

            <div class="container-fluid p-0 flex-grow-1 d-flex flex-column" style="overflow: hidden;">
                
                <div class="pt-1 pb-2 px-4 flex-grow-1 d-flex flex-column">
                    
                    <div class="custom-card">
                        
                        <!-- Main Title -->
                        <div class="text-center mb-5">
                            <h2 class="fw-bold mb-2" style="color: #1e293b;">कामाचा अहवाल</h2>
                            <div class="title-underline"></div>
                        </div>

                        <!-- Custom Controls Container -->
                        <div class="d-flex align-items-center flex-wrap gap-3 mb-3">
                            <!-- Search -->
                            <div class="position-relative flex-grow-1" style="max-width: 400px;">
                                <i class="fa-solid fa-magnifying-glass position-absolute" style="left: 12px; top: 50%; transform: translateY(-50%); color: #94a3b8;"></i>
                                <input type="text" id="customSearch" class="form-control py-2" placeholder="कामे शोधा..." style="padding-left: 35px; border-radius: 6px; border: 1px solid #cbd5e1;">
                            </div>
                            
                            <!-- Filters and Export Group -->
                            <div class="d-flex flex-grow-1 justify-content-end gap-3 align-items-center">
                                <select id="customStatusFilter" class="form-select custom-select py-2" style="width: auto; min-width: 180px; border-radius: 6px; border: 1px solid #cbd5e1;">
                                    <option value="">-- स्थिती निवडा --</option>
                                    <option value="In Progress">In Progress</option>
                                    <option value="Completed">Completed</option>
                                </select>
                                
                                <select id="customTypeFilter" class="form-select custom-select py-2" style="width: auto; min-width: 180px; border-radius: 6px; border: 1px solid #cbd5e1;">
                                    <option value="">-- प्रकार निवडा --</option>
                                    <?php foreach($work_types as $wt): ?>
                                        <option value="<?php echo htmlspecialchars($wt); ?>"><?php echo htmlspecialchars($wt); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                
                                <button id="customExportBtn" class="btn btn-success shadow-sm py-2 px-3" style="background-color: #10b981; border: none; font-weight: 500; border-radius: 6px;">
                                    <i class="fa-solid fa-file-excel me-2"></i> एक्सेलमध्ये निर्यात करा
                                </button>
                            </div>
                        </div>

                        <!-- Length Menu Box -->
                        <div class="border rounded px-3 py-2 mb-4 d-flex align-items-center" style="border-color: #e2e8f0; border-radius: 8px;">
                            <span class="me-2" style="color: #64748b; font-weight: 500;">दाखवा</span>
                            <select id="customLengthMenu" class="form-select form-select-sm d-inline-block mx-1" style="width: 70px; border-radius: 6px; border: 1px solid #cbd5e1;">
                                <option value="10">10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                            </select>
                            <span class="ms-1" style="color: #64748b; font-weight: 500;">नोंदी</span>
                        </div>

                        <!-- Data Table Container -->
                        <div class="table-responsive" style="border-radius: 8px;">
                            <table id="workReportTable" class="table table-custom mb-0">
                                <thead>
                                    <tr>
                                        <th style="border-top-left-radius: 8px;">अनु.क्र.</th>
                                        <th>कामाचा प्रकार</th>
                                        <th>कामाचे नाव</th>
                                        <th>टप्पे</th>
                                        <th>एकूण टक्केवारी</th>
                                        <th>स्थिती</th>
                                        <th style="border-top-right-radius: 8px;">कृती</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $sr = 1;
                                    foreach($works_data as $row): 
                                    ?>
                                    <tr>
                                        <td><?php echo $sr++; ?></td>
                                        <td><?php echo htmlspecialchars($row['work_type']); ?></td>
                                        <td><?php echo htmlspecialchars($row['work_name']); ?></td>
                                        <td><?php echo $row['stages_btn']; ?></td>
                                        <td><strong style="color: #1e293b;"><?php echo number_format($row['total_percent'], 2); ?>%</strong></td>
                                        <td data-status="<?php echo $row['status_text']; ?>"><?php echo $row['status_badge']; ?></td>
                                        <td><?php echo $row['action_btns']; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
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

<!-- jQuery (required for DataTables) -->
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>

<!-- DataTables JS -->
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<!-- DataTables Buttons for Excel Export -->
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>

<script>
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('active');
    }

    $(document).ready(function() {
        // Initialize DataTable
        var table = $('#workReportTable').DataTable({
            language: {
                info: "नोंदी _START_ ते _END_ (एकूण _TOTAL_ पैकी)",
                infoEmpty: "नोंदी 0 ते 0 (एकूण 0 पैकी)",
                infoFiltered: "(एकूण _MAX_ नोंदींमधून शोधले)",
                paginate: {
                    first: "पहिले",
                    last: "शेवटचे",
                    next: "पुढील >",
                    previous: "< मागील"
                },
                zeroRecords: "कोणतीही नोंद आढळली नाही"
            },
            dom: '<"d-none"B>t<"row align-items-center mt-3"<"col-md-6"i><"col-md-6 text-end"p>>',
            buttons: [
                {
                    extend: 'excelHtml5',
                    className: 'btn-export-hidden',
                    title: 'Work Report'
                }
            ],
            pageLength: 10,
            ordering: false
        });

        // Custom Search
        $('#customSearch').on('keyup', function() {
            table.search(this.value).draw();
        });

        // Custom Length Menu
        $('#customLengthMenu').on('change', function() {
            table.page.len(this.value).draw();
        });

        // Custom Status Filter
        $('#customStatusFilter').on('change', function() {
            var val = $.fn.dataTable.util.escapeRegex($(this).val());
            table.column(5).search(val ? '^' + val + '$' : '', true, false).draw();
        });

        // Custom Type Filter
        $('#customTypeFilter').on('change', function() {
            var val = $.fn.dataTable.util.escapeRegex($(this).val());
            table.column(1).search(val ? '^' + val + '$' : '', true, false).draw();
        });
        
        // Custom Export Button
        $('#customExportBtn').on('click', function() {
            table.button('.btn-export-hidden').trigger();
        });
    });
    
    function viewStages(workId) {
        Swal.fire({
            title: 'Loading Stages...',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        fetch('get_work_stages.php?work_id=' + workId)
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                let html = '<div class="text-start px-2 py-1">';
                html += '<h4 class="fw-bold mb-1" style="color: #1e293b;">' + data.work_name + '</h4>';
                html += '<p class="text-muted small mb-4 fw-medium">' + data.work_type + '</p>';
                
                if (data.stages.length > 0) {
                    // Calculate total progress
                    let totalProgress = 0;
                    data.stages.forEach(stage => {
                        totalProgress += parseFloat(stage.progress_percentage);
                    });
                    // Cap at 100% just in case
                    totalProgress = totalProgress > 100 ? 100 : totalProgress;
                    let pendingProgress = 100 - totalProgress;
                    
                    // Overall Progress Bar
                    html += '<div class="mb-4 p-3 rounded-4" style="background: #f8fafc; border: 1px solid #e2e8f0;">';
                    html += '   <div class="d-flex justify-content-between align-items-end mb-2">';
                    html += '       <span class="fw-bold" style="color: #334155; font-size: 15px;">Overall Progress</span>';
                    html += '       <span class="fw-bold fs-5" style="color: #8b5cf6;">' + totalProgress.toFixed(2) + '%</span>';
                    html += '   </div>';
                    html += '   <div class="progress mb-2 shadow-sm" style="height: 14px; border-radius: 12px; background-color: #e2e8f0;">';
                    html += '       <div class="progress-bar" role="progressbar" style="width: ' + totalProgress + '%; background: linear-gradient(90deg, #8b5cf6, #c084fc); border-radius: 12px;"></div>';
                    html += '   </div>';
                    html += '   <div class="d-flex justify-content-between">';
                    html += '       <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-2 py-1"><i class="fa-solid fa-check-circle me-1"></i>' + totalProgress.toFixed(2) + '% Completed</span>';
                    html += '       <span class="badge bg-secondary bg-opacity-10 text-secondary rounded-pill px-2 py-1"><i class="fa-solid fa-clock me-1"></i>' + pendingProgress.toFixed(2) + '% Pending</span>';
                    html += '   </div>';
                    html += '</div>';
                    
                    // Stages Breakdown
                    html += '<h6 class="fw-bold mb-3" style="color: #475569;"><i class="fa-solid fa-list-check me-2"></i>Stage Breakdown</h6>';
                    html += '<div class="stages-list">';
                    
                    data.stages.forEach(stage => {
                        let pct = parseFloat(stage.progress_percentage);
                        let imageBtn = '';
                        let imageHtml = '';
                        
                        if (stage.live_image) {
                            let images = stage.live_image.split(',').map(img => img.trim()).filter(img => img !== '');
                            let collapseId = 'collapseStage_' + stage.stage_no;
                            imageBtn = ' <button class="btn btn-xs py-1 px-2.5 ms-2 rounded-pill text-white fw-bold shadow-sm" style="font-size: 11px; background: linear-gradient(135deg, #8b5cf6 0%, #a855f7 100%); border: none; box-shadow: 0 2px 4px rgba(139, 92, 246, 0.3); transition: all 0.2s;" type="button" data-bs-toggle="collapse" data-bs-target="#' + collapseId + '" aria-expanded="false" aria-controls="' + collapseId + '"><i class="fa-solid fa-image me-1"></i>Image (' + images.length + ')</button>';
                            
                            imageHtml = '<div class="collapse mt-2" id="' + collapseId + '">';
                            imageHtml += '  <div class="p-2 rounded bg-light border">';
                            
                            if (images.length > 1) {
                                imageHtml += '     <div class="d-flex overflow-auto gap-2 pb-2 scroll-panel" style="overflow-x: auto; white-space: nowrap; -webkit-overflow-scrolling: touch;">';
                                images.forEach(img => {
                                    let imgUrl = '../' + img;
                                    imageHtml += '        <div class="d-inline-block flex-shrink-0" style="width: 150px;">';
                                    imageHtml += '           <img src="' + imgUrl + '" alt="' + stage.stage_name + '" class="img-fluid rounded border" style="width: 150px; height: 110px; object-fit: cover; box-shadow: 0 2px 4px rgba(0,0,0,0.08); cursor: pointer;" onclick="window.open(\'' + imgUrl + '\', \'_blank\')">';
                                    imageHtml += '        </div>';
                                });
                                imageHtml += '     </div>';
                                imageHtml += '     <div class="text-center text-muted small mt-2"><i class="fa-solid fa-arrows-left-right me-1"></i>Scroll horizontally to see all images</div>';
                            } else {
                                let imgUrl = '../' + images[0];
                                imageHtml += '     <div class="text-center">';
                                imageHtml += '        <img src="' + imgUrl + '" alt="' + stage.stage_name + '" class="img-fluid rounded" style="max-height: 200px; object-fit: contain; box-shadow: 0 4px 8px rgba(0,0,0,0.1);">';
                                imageHtml += '     </div>';
                            }
                            
                            imageHtml += '  </div>';
                            imageHtml += '</div>';
                        }

                        html += '<div class="mb-3 px-1">';
                        html += '   <div class="d-flex justify-content-between mb-1 align-items-center">';
                        html += '       <span class="small fw-semibold" style="color: #334155;">Stage ' + stage.stage_no + ': ' + stage.stage_name + imageBtn + '</span>';
                        html += '       <span class="small fw-bold text-success">' + pct.toFixed(2) + '%</span>';
                        html += '   </div>';
                        html += '   <div class="progress" style="height: 8px; border-radius: 10px; background-color: #f1f5f9;">';
                        html += '       <div class="progress-bar bg-success" role="progressbar" style="width: ' + pct + '%; border-radius: 10px;"></div>';
                        html += '   </div>';
                        html +=     imageHtml;
                        html += '</div>';
                    });
                    
                    html += '</div>';
                } else {
                    html += '<div class="alert alert-info rounded-4 border-0" style="background: #eff6ff; color: #1e3a8a;"><i class="fa-solid fa-circle-info me-2"></i>No completed stages found for this work yet.</div>';
                }
                html += '</div>';

                Swal.fire({
                    html: html,
                    width: '500px',
                    showCloseButton: true,
                    showConfirmButton: false,
                    padding: '2rem'
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: data.message || 'Failed to fetch stages data.',
                    confirmButtonColor: '#ef4444'
                });
            }
        })
        .catch(error => {
            console.error('Error fetching stages:', error);
            Swal.fire({
                icon: 'error',
                title: 'Network Error',
                text: 'Could not connect to the server.',
                confirmButtonColor: '#ef4444'
            });
        });
    }
    
    function deleteWork(workId) {
        Swal.fire({
            title: 'Are you sure?',
            text: "All associated stages progress and utilization records will be deleted! You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Deleting...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                fetch('api_delete_hm_work.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ work_id: workId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.status) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Deleted!',
                            text: 'Work record has been deleted.',
                            confirmButtonColor: '#3b82f6'
                        }).then(() => {
                            window.location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.message || 'Failed to delete work record.',
                            confirmButtonColor: '#ef4444'
                        });
                    }
                })
                .catch(error => {
                    console.error('Error deleting work:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'A network error occurred.',
                        confirmButtonColor: '#ef4444'
                    });
                });
            }
        });
    }
</script>
</body>
</html>