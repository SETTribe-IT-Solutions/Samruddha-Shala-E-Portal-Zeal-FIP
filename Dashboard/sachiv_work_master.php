<?php
session_start();

if (
    empty($_SESSION['user_id']) ||
    empty($_SESSION['username']) ||
    ($_SESSION['role'] != 'SACHIV' && $_SESSION['role'] != 'CEO')
){
    header("Location: ../login.php");
    exit();
}

// Database connection
$host = "82.25.121.144";
$db_user = "u196817721_S_Eportal_U";
$db_pass = "Sam_shalaEportal@2026";
$db_name = "u196817721_S_shalaEportal";
$conn = mysqli_connect($host, $db_user, $db_pass, $db_name);

$works = [];
$talukas = [];
$taluka_schools = [];
$hm_replies = [];

if ($conn) {
    $query = "
        SELECT 
            t.id as work_id,
            t.taluka_name,
            t.school_name,
            t.taluka_name_mr,
            t.school_name_mr,
            t.work_type,
            t.work_name,
            COALESCE(SUM(p.progress_percentage), 0) as total_percent,
            MIN(DATE(p.updated_date)) as first_update_date,
            DATEDIFF(CURRENT_DATE(), MIN(DATE(p.updated_date))) as active_duration_days
        FROM (
            SELECT MIN(id) as id 
            FROM talukas_school_data 
            WHERE work_name IS NOT NULL AND work_name != '' 
            GROUP BY TRIM(work_name), TRIM(work_type), TRIM(taluka_name), TRIM(school_name)
        ) as unique_works
        JOIN talukas_school_data t ON t.id = unique_works.id
        LEFT JOIN hm_work_progress p ON t.id = p.work_id AND p.is_completed = 1
        GROUP BY t.id, t.taluka_name, t.school_name, t.work_type, t.work_name
        ORDER BY t.id DESC
    ";
    $res = mysqli_query($conn, $query);
    
    // Fetch ceo types for fallback
    $ceo_types = [];
    $c_res = mysqli_query($conn, "SELECT TRIM(work_name) as wn, TRIM(work_type) as wt FROM ceo_create_stage");
    if ($c_res) {
        while($cr = mysqli_fetch_assoc($c_res)) {
            $ceo_types[$cr['wn']] = $cr['wt'];
        }
    }

    if ($res) {
        $index = 0;
        while ($row = mysqli_fetch_assoc($res)) {
            $tName = $row['taluka_name'];
            $sName = $row['school_name'];
            $tNameMr = $row['taluka_name_mr'] ?? $tName;
            $sNameMr = $row['school_name_mr'] ?? $sName;
            
            // Add dual names to data structure
            $row['taluka_name_mr'] = $tNameMr;
            $row['school_name_mr'] = $sNameMr;
            
            if (!empty($tName) && !in_array($tName, $talukas)) {
                $talukas[] = $tName;
            }
            if (!empty($tName) && !empty($sName)) {
                if (!isset($taluka_schools[$tName])) {
                    $taluka_schools[$tName] = [];
                }
                if (!in_array($sName, $taluka_schools[$tName])) {
                    $taluka_schools[$tName][] = $sName;
                }
            }
            
            $percent = (float)$row['total_percent'];
            if ($percent >= 100) {
                $row['mock_status'] = "Completed";
            } elseif ($percent > 0) {
                $row['mock_status'] = "In Progress";
            } else {
                $row['mock_status'] = "Pending";
            }
            
            $duration = is_numeric($row['active_duration_days']) ? $row['active_duration_days'] : 0;
            if ($percent > 0 && $duration == 0) $duration = 1;
            
            $row['duration_days'] = $duration;
            $row['overdue_days'] = 0;
            
            // Fix work type if empty
            $wt = trim($row['work_type']);
            if (empty($wt) && isset($ceo_types[trim($row['work_name'])])) {
                $wt = $ceo_types[trim($row['work_name'])];
            }
            if (empty($wt)) $wt = 'CIVILIAN';
            
            $wt_upper = strtoupper($wt);
            $row['display_wtype'] = ($wt_upper === 'CIVILIAN') ? 'CIVILIAN' : 'NON-CIVILIAN';
            
            $works[] = $row;
            $index++;
        }
    }
    
    // Fetch HM Replies
    $unread_count = 0;
    $reply_query = "SELECT school_name, type, hm_reply, updated_date, is_read FROM reminder_blocker WHERE hm_reply IS NOT NULL AND hm_reply != '' ORDER BY updated_date DESC LIMIT 5";
    $reply_res = mysqli_query($conn, $reply_query);
    if ($reply_res) {
        while ($r = mysqli_fetch_assoc($reply_res)) {
            $hm_replies[] = $r;
            if ($r['is_read'] == 0) {
                $unread_count++;
            }
        }
    }
    
    // Fetch ALL replies to map to rows
    $row_replies = [];
    $all_replies_query = "SELECT work_name, taluka_name, school_name, type, hm_reply, updated_date FROM reminder_blocker WHERE hm_reply IS NOT NULL AND hm_reply != '' ORDER BY updated_date DESC";
    $all_replies_res = mysqli_query($conn, $all_replies_query);
    if ($all_replies_res) {
        while ($r = mysqli_fetch_assoc($all_replies_res)) {
            $key = $r['taluka_name'] . '|' . $r['school_name'] . '|' . $r['work_name'];
            if (!isset($row_replies[$key])) {
                $row_replies[$key] = [];
            }
            $row_replies[$key][] = $r;
        }
    }
}
sort($talukas);

$count_total = count($works);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Samruddha Shala E-Portal - Work Master</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="../css/sidebar.css" rel="stylesheet">
<link rel="stylesheet" href="css/sachiv_dashboard.css?v=<?php echo time(); ?>">

<link rel="stylesheet" href="../css/sachiv_work_master.css?v=<?php echo time(); ?>">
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
        <div class="content-area">
            
            <div class="main-card">
                <div class="d-flex align-items-center justify-content-start justify-content-lg-center mb-3">
                    <button class="btn btn-light d-lg-none shadow-sm border-0 d-flex justify-content-center align-items-center me-3 flex-shrink-0" style="width: 44px; height: 44px; background: linear-gradient(135deg, #6420a5 0%, #efbc4d 100%); color: white; border-radius: 12px;" type="button" id="menuToggle" aria-label="Toggle Sidebar">
                        <i class="fa-solid fa-bars fs-5"></i>
                    </button>
                    <h3 class="page-title m-0">Work Master</h3>
                </div>
                <div class="title-underline"></div>

                <!-- Controls Top Row -->
                <div class="d-flex flex-wrap justify-content-between mb-4 gap-3">
                    <div class="d-flex gap-3 flex-grow-1" style="max-width: 800px;">
                        <div class="input-group" style="flex: 2;">
                            <button class="input-group-text bg-transparent border-end-0 text-muted" type="button" onclick="handleFilterChange()" style="cursor: pointer;"><i class="fa-solid fa-magnifying-glass"></i></button>
                            <input type="text" class="form-control border-start-0 search-input ps-0" id="filterWorkName" placeholder="Search Work, Taluka or School..." onkeyup="handleFilterChange()" onchange="handleFilterChange()">
                        </div>
                        <select class="form-select" id="filterTaluka" style="flex: 1;">
                            <option value="">Select Taluka</option>
                            <?php foreach($talukas as $t) { echo '<option value="'.htmlspecialchars($t).'">'.htmlspecialchars($t).'</option>'; } ?>
                        </select>
                        <select class="form-select" id="filterSchool" style="flex: 1;" onchange="handleFilterChange()">
                            <option value="">Select School</option>
                        </select>
                    </div>
                    <div>
                        <button class="btn btn-export rounded-2 shadow-sm" id="btnExport">
                            <i class="fa-solid fa-file-excel me-2"></i> Export to Excel
                        </button>
                    </div>
                </div>

                <!-- Entries Select & Top Pagination Info -->
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="entries-text d-flex align-items-center">
                        Show 
                        <select class="form-select form-select-sm mx-2" style="width: 70px;" id="pageSize" onchange="changePageSize()">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                        </select>
                        entries
                    </div>
                    <div class="entries-text" id="topPaginationSummary">
                        Showing 1 to 10 of <?php echo $count_total; ?> entries
                    </div>
                </div>

                <!-- Swipe hint for mobile -->
                <div class="d-md-none text-end text-muted small mb-2">
                    <i class="fa-solid fa-arrows-left-right me-1"></i> Swipe table to view more
                </div>
                
                <!-- TABLE -->
                <div class="table-container shadow-sm mb-3">
                    <table class="table table-bordered w-100" id="workTable">
                        <thead>
                            <tr>
                                <th style="width: 6%;">Sr. No. <i class="fa-solid fa-caret-up ms-1 text-white-50"></i></th>
                                <th style="width: 10%;"><span class="lang-label" data-en="Taluka" data-mr="तालुका">Taluka</span></th>
                                <th style="width: 15%;"><span class="lang-label" data-en="School Name" data-mr="शाळेचे नाव">School Name</span></th>
                                <th style="width: 10%;"><span class="lang-label" data-en="Work Type" data-mr="कामाचा प्रकार">Work Type</span></th>
                                <th style="width: 18%;"><span class="lang-label" data-en="Work Name" data-mr="कामाचे नाव">Work Name</span></th>
                                <th style="width: 7%;">View</th>
                                <th style="width: 10%;">Status</th>
                                <th style="width: 10%;">Duration<br>(Days)</th>
                                <th style="width: 14%;">Reminder / Blocker</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody">
                            <?php
                            if (count($works) > 0) {
                                foreach ($works as $index => $work) {
                                    $sr_no = $index + 1;
                                    $work_id = $work['work_id'];
                                    $taluka = htmlspecialchars($work['taluka_name']);
                                    $taluka_mr = htmlspecialchars($work['taluka_name_mr'] ?? $work['taluka_name']);
                                    $school = htmlspecialchars($work['school_name']);
                                    $school_mr = htmlspecialchars($work['school_name_mr'] ?? $work['school_name']);
                                    $work_type = htmlspecialchars($work['display_wtype']);
                                    $work_name = htmlspecialchars($work['work_name']);
                                    
                                    $status = $work['mock_status'];
                                    $status_class = ($status == "Pending") ? "status-pending" : (($status == "In Progress") ? "status-progress" : "status-completed");
                                    
                                    $duration_days = $work['duration_days'];
                                    $overdue_days = $work['overdue_days'];
                                    
                                    // Exact duration styling match
                                    if ($overdue_days > 0) {
                                        $duration_html = "<div class='text-danger fw-bold'>{$duration_days} Days</div>
                                                          <div class='text-danger' style='font-size:10px; margin-top:2px;'>
                                                              <i class='fa-solid fa-triangle-exclamation'></i> {$overdue_days} Days Overdue
                                                          </div>";
                                    } else {
                                        $duration_html = "<div class='fw-bold text-dark'>{$duration_days} Day" . ($duration_days > 1 ? "s" : "") . "</div>";
                                    }
                                    
                                    $safe_name = htmlspecialchars($work_name, ENT_QUOTES);
                                    $safe_taluka = htmlspecialchars($taluka, ENT_QUOTES);
                                    $safe_school = htmlspecialchars($school, ENT_QUOTES);
                                    $safe_type = htmlspecialchars($work_type, ENT_QUOTES);
                                    $safe_duration = htmlspecialchars($duration_days . " Days", ENT_QUOTES);

                                    echo "<tr class='data-row' data-taluka='{$safe_taluka}' data-taluka-mr='{$taluka_mr}' data-school='{$safe_school}' data-school-mr='{$school_mr}'>";
                                    echo "<td data-label='Sr. No.'>{$sr_no}</td>";
                                    echo "<td data-label='Taluka'><span class='lang-text' data-en='{$taluka}' data-mr='{$taluka_mr}'>{$taluka}</span></td>";
                                    echo "<td data-label='School Name'><span class='lang-text' data-en='{$school}' data-mr='{$school_mr}'>{$school}</span></td>";
                                    echo "<td data-label='Work Type'>{$work_type}</td>";
                                    echo "<td data-label='Work Name' class='work-name-cell'>{$work_name}</td>";
                                    
                                    echo "<td data-label='View'><button class='btn-view shadow-sm' onclick=\"viewStages({$work_id})\"><i class='fa-solid fa-eye me-1'></i> View</button></td>";
                                    echo "<td data-label='Status'><span class='badge-status {$status_class}'>{$status}</span></td>";
                                    echo "<td data-label='Duration (Days)'>{$duration_html}</td>";
                                    
                                    echo "<td data-label='Action' class='p-2 align-middle'>";
                                    if ($status == "Completed") {
                                        echo "<div class='bg-success text-white w-100 d-flex align-items-center justify-content-center shadow-sm' style='height: 32px; border-radius: 4px; font-size: 12px; font-weight: 600;'>
                                                <i class='fa-solid fa-check-circle me-1'></i> Completed
                                              </div>";
                                    } else {
                                        echo "<div class='d-flex justify-content-center gap-2'>";
                                        echo "<button class='btn-reminder shadow-sm' onclick=\"confirmAction('Reminder', '{$safe_name}', '{$safe_taluka}', '{$safe_school}')\"><i class='fa-solid fa-bell me-1'></i> Reminder</button>";
                                        echo "<button class='btn-blocker shadow-sm' onclick=\"confirmAction('Blocker', '{$safe_name}', '{$safe_taluka}', '{$safe_school}')\"><i class='fa-solid fa-ban me-1'></i> Blocker</button>";
                                        echo "</div>";
                                        
                                        $row_key = $taluka . '|' . $school . '|' . $work_name;
                                        if (isset($row_replies[$row_key]) && count($row_replies[$row_key]) > 0) {
                                            $latest_reply = $row_replies[$row_key][0];
                                            $reply_msg = htmlspecialchars($latest_reply['hm_reply'], ENT_QUOTES);
                                            $reply_type = htmlspecialchars($latest_reply['type'], ENT_QUOTES);
                                            $reply_time = date('d M, h:i A', strtotime($latest_reply['updated_date']));
                                            
                                            $btn_style = "background: #f3e8ff; color: #6a1b9a; border: 1px solid #d8b4fe;";
                                            $icon = "<i class='fa-solid fa-eye me-1'></i>";
                                            
                                            if ($reply_type === 'Blocker') {
                                                $btn_style = "background: #fee2e2; color: #dc2626; border: 1px solid #fca5a5;";
                                                $icon = "<img src='https://fonts.gstatic.com/s/e/notoemoji/latest/26a0_fe0f/512.gif' style='width: 18px; height: 18px; margin-right: 4px;'>";
                                            }

                                            echo "<div class='mt-2 d-flex justify-content-center'>";
                                            echo "<button class='btn btn-sm shadow-sm' style='{$btn_style} font-size: 11px; font-weight: 600;' onclick=\"viewHMReply('{$reply_type}', '{$reply_msg}', '{$reply_time}')\">";
                                            echo "{$icon} View HM Reply";
                                            echo "</button>";
                                            echo "</div>";
                                        }
                                    }
                                    echo "</td>";
                                    echo "</tr>";
                                }
                            }
                            ?>
                            <tr id="noRecordsRow" style="display: none;">
                                <td colspan="9" class="text-center py-4 text-muted fw-bold">No records found matching your filters.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Bottom Pagination -->
                <div class="d-flex justify-content-between align-items-center mt-4">
                    <div class="entries-text" id="bottomPaginationSummary">
                        Showing 1 to 10 of <?php echo $count_total; ?> entries
                    </div>
                    <nav>
                        <ul class="pagination mb-0" id="paginationControls">
                            <!-- Populated by JS -->
                        </ul>
                    </nav>
                </div>

        </div> <!-- /content-area -->
        
        <!-- FOOTER -->
        <div class="sachiv-fixed-footer">
            <?php include '../include/website_footer.php'; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    const talukaSchools = <?php echo json_encode($taluka_schools); ?>;

    // Language Selection Logic
    let currentLang = 'en';
    function changeLanguage(lang) {
        currentLang = lang;
        
        // Update all elements with data-en and data-mr
        document.querySelectorAll('[data-en][data-mr]').forEach(el => {
            el.textContent = el.getAttribute(`data-${currentLang}`);
        });
    }

    // Mark replies as read
    function markRepliesRead() {
        const badge = document.getElementById('bellBadge');
        if (badge && badge.style.display !== 'none') {
            badge.style.display = 'none';
            fetch('api_mark_replies_read.php', { method: 'POST' })
                .catch(err => console.error('Error marking replies read:', err));
        }
    }

    // Sidebar Toggle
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
        
        // Populate school dropdown when taluka changes
        document.getElementById('filterTaluka').addEventListener('change', function() {
            const taluka = this.value;
            const schoolSelect = document.getElementById('filterSchool');
            schoolSelect.innerHTML = '<option value="">Select School</option>';
            if (taluka && talukaSchools[taluka]) {
                talukaSchools[taluka].forEach(school => {
                    const opt = document.createElement('option');
                    opt.value = school;
                    opt.textContent = school;
                    schoolSelect.appendChild(opt);
                });
            }
            handleFilterChange();
        });
        
        applyFilters();
    });

    // ---------------------------------
    // Filter and Pagination Logic
    // ---------------------------------
    let currentPage = 1;
    let filteredRows = [];
    const allRows = Array.from(document.querySelectorAll('.data-row'));
    
    function handleFilterChange() {
        currentPage = 1;
        applyFilters();
    }
    
    function changePageSize() {
        currentPage = 1;
        applyFilters();
    }
    
    function changePage(page) {
        currentPage = page;
        renderTable();
    }

    function applyFilters() {
        const nameFilter = document.getElementById('filterWorkName').value.toLowerCase().trim();
        const talukaFilter = document.getElementById('filterTaluka').value;
        const schoolFilter = document.getElementById('filterSchool').value;
        
        filteredRows = allRows.filter(row => {
            const name = (row.querySelector('.work-name-cell').textContent || "").toLowerCase().trim();
            const taluka = (row.getAttribute('data-taluka') || "").toLowerCase().trim();
            const talukaMr = (row.getAttribute('data-taluka-mr') || "").toLowerCase().trim();
            const school = (row.getAttribute('data-school') || "").toLowerCase().trim();
            const schoolMr = (row.getAttribute('data-school-mr') || "").toLowerCase().trim();
            
            const matchName = !nameFilter || name.includes(nameFilter) || taluka.includes(nameFilter) || talukaMr.includes(nameFilter) || school.includes(nameFilter) || schoolMr.includes(nameFilter);
            if (!matchName) return false;
            
            if (talukaFilter && taluka !== talukaFilter.toLowerCase().trim()) return false;
            if (schoolFilter && school !== schoolFilter.toLowerCase().trim()) return false;
            
            return true;
        });
        
        allRows.forEach(row => row.style.display = 'none');
        renderTable();
    }
    
    function renderTable() {
        const pageSize = parseInt(document.getElementById('pageSize').value);
        const totalItems = filteredRows.length;
        
        document.getElementById('noRecordsRow').style.display = (totalItems === 0) ? '' : 'none';
        
        const totalPages = Math.ceil(totalItems / pageSize) || 1;
        if (currentPage > totalPages) currentPage = totalPages;
        
        const startIdx = (currentPage - 1) * pageSize;
        const endIdx = Math.min(startIdx + pageSize, totalItems);
        
        for (let i = startIdx; i < endIdx; i++) {
            filteredRows[i].style.display = '';
        }
        
        const summaryText = totalItems === 0 
            ? "Showing 0 entries" 
            : `Showing ${startIdx + 1} to ${endIdx} of ${totalItems} entries`;
        document.getElementById('topPaginationSummary').textContent = summaryText;
        document.getElementById('bottomPaginationSummary').textContent = summaryText;
        
        const ul = document.getElementById('paginationControls');
        ul.innerHTML = '';
        
        if (totalPages > 1 || totalItems > 0) {
            ul.innerHTML += `<li class="page-item ${currentPage === 1 ? 'disabled' : ''}"><a class="page-link" href="javascript:void(0)" onclick="changePage(${currentPage - 1})"><i class="fa-solid fa-angle-left me-1"></i> Previous</a></li>`;
            
            for(let p = 1; p <= totalPages; p++) {
                if (p === 1 || p === totalPages || (p >= currentPage - 1 && p <= currentPage + 1)) {
                    ul.innerHTML += `<li class="page-item ${currentPage === p ? 'active' : ''}"><a class="page-link" href="javascript:void(0)" onclick="changePage(${p})">${p}</a></li>`;
                } else if (p === currentPage - 2 || p === currentPage + 2) {
                    ul.innerHTML += `<li class="page-item disabled"><a class="page-link" href="javascript:void(0)">...</a></li>`;
                }
            }
            
            ul.innerHTML += `<li class="page-item ${currentPage === totalPages || totalItems === 0 ? 'disabled' : ''}"><a class="page-link" href="javascript:void(0)" onclick="changePage(${currentPage + 1})">Next <i class="fa-solid fa-angle-right ms-1"></i></a></li>`;
        }
    }

    window.confirmAction = function(actionType, workName, taluka, school) {
        let defaultMsg = '';
        if (actionType === 'Reminder') {
            defaultMsg = 'Priority: This work has not been updated in 15 days. Please update as soon';
        } else {
            defaultMsg = 'Priority: This work is blocked. Please resolve as soon as possible.';
        }

        Swal.fire({
            title: `Send ${actionType} to HM`,
            html: `You are sending a ${actionType.toLowerCase()} regarding <b>${workName}</b> in <b>${taluka}</b> for <b>${school}</b>.`,
            showCancelButton: true,
            confirmButtonText: '<i class="fa-solid fa-paper-plane me-1"></i> Send Message',
            confirmButtonColor: '#10b981',
            cancelButtonColor: '#ef4444'
        }).then((result) => {
            if (result.isConfirmed) {
                // Save to database via API
                fetch('api_send_message.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({
                        action_type: actionType,
                        work_name: workName,
                        taluka: taluka,
                        school: school,
                        message: defaultMsg
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        Swal.fire({
                            title: 'Message Sent!',
                            text: `Your ${actionType.toLowerCase()} has been delivered to the HM.`,
                            icon: 'success',
                            confirmButtonColor: '#10b981'
                        });
                    } else {
                        Swal.fire('Error', 'Could not send message. Please try again.', 'error');
                    }
                })
                .catch(err => {
                    Swal.fire('Error', 'Network error occurred.', 'error');
                });
            }
        });
    };
    
    window.viewHMReply = function(type, message, time) {
        let isBlocker = (type === 'Blocker');
        let themeColor = isBlocker ? '#dc2626' : '#6a1b9a';
        let bgColor = isBlocker ? '#fef2f2' : '#f3e8ff';
        let borderColor = isBlocker ? '#fecaca' : '#e9d5ff';
        
        let swalOptions = {
            width: '320px',
            padding: '1.5em',
            background: '#ffffff',
            showCloseButton: true,
            showConfirmButton: false,
            html: `
                <div style="text-align: center; margin-top: -10px;">
                    ${isBlocker 
                        ? `<img src="https://fonts.gstatic.com/s/e/notoemoji/latest/26a0_fe0f/512.gif" style="width: 50px; height: 50px; margin-bottom: 15px;">` 
                        : `<div style="width: 50px; height: 50px; background: ${bgColor}; color: ${themeColor}; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px auto; font-size: 20px;"><i class="fa-solid fa-reply"></i></div>`
                    }
                    <h5 style="color: #1e293b; font-weight: 700; margin-bottom: 15px; font-size: 15px;">HM Reply (${type})</h5>
                    
                    <div style="background: ${bgColor}; border: 1px solid ${borderColor}; border-radius: 12px; padding: 12px 15px; text-align: left; position: relative;">
                        <!-- Speech bubble pointer -->
                        <div style="position: absolute; top: -8px; left: 50%; transform: translateX(-50%); border-width: 0 8px 8px 8px; border-style: solid; border-color: transparent transparent ${borderColor} transparent;"></div>
                        <div style="position: absolute; top: -7px; left: 50%; transform: translateX(-50%); border-width: 0 7px 7px 7px; border-style: solid; border-color: transparent transparent ${bgColor} transparent;"></div>
                        
                        <p style="color: #334155; font-size: 13px; line-height: 1.5; margin-bottom: 10px; font-weight: 500;">
                            "${message}"
                        </p>
                        <div style="display: flex; justify-content: flex-end; align-items: center;">
                            <small style="color: ${themeColor}; font-size: 10px; font-weight: 600;"><i class="fa-regular fa-clock me-1"></i>${time}</small>
                        </div>
                    </div>
                </div>
            `,
            customClass: {
                popup: 'rounded-4 shadow-sm'
            }
        };

        Swal.fire(swalOptions);
    };

    window.viewStages = function(workId) {
        fetch('get_work_stages.php?work_id=' + workId)
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                let html = '<div class="text-start mt-2">';
                html += '<h5 class="fw-bold mb-4 text-center pb-3" style="color: #1e293b; border-bottom: 2px dashed #cbd5e1;">' + (data.work_name || 'Work Progress') + '</h5>';
                html += '<div class="stages-container" style="max-height: 400px; overflow-y: auto; padding-right: 10px; padding-top: 10px;">';
                
                if (data.stages && data.stages.length > 0) {
                    let overall_pct = 0;
                    data.stages.forEach(stage => {
                        let pct = parseFloat(stage.progress_percentage || 0);
                        overall_pct += pct;
                        let imageBtn = '';
                        let imageHtml = '';
                        
                        if (stage.live_image) {
                            let rawImages = stage.live_image.split(',');
                            let validImages = rawImages.map(img => img.trim()).filter(img => img !== '' && img !== 'undefined' && img.length > 5);
                            
                            if (validImages.length > 0) {
                                let uniqueId = 'img_' + Math.random().toString(36).substr(2, 9);
                                
                                imageBtn = '';
                                
                                imageHtml = '<div id="' + uniqueId + '" class="mt-3 bg-white p-3 rounded-3 border shadow-sm">';
                                imageHtml += '  <div class="d-flex overflow-auto gap-2 pb-2 mb-2 justify-content-center" style="white-space: nowrap; max-width: 100%;">';
                                
                                validImages.forEach(img => {
                                    let imgUrl = '../' + img;
                                    imageHtml += '      <img src="' + imgUrl + '" alt="Live Location Photo" class="rounded-2 shadow-sm d-inline-block" style="height: 160px; width: 240px; object-fit: cover; border: 2px solid #f1f5f9; flex-shrink: 0;" onerror="this.style.display=\'none\';">';
                                });
                                
                                imageHtml += '  </div>';
                                imageHtml += '  <div class="d-flex flex-column align-items-center">';
                                imageHtml += '      <div class="text-center" style="font-size: 11.5px; color: #475569; background: #f8fafc; padding: 6px 12px; border-radius: 6px; border: 1px solid #e2e8f0; width: 100%; max-width: 280px;">';
                                imageHtml += '          <div class="mb-1 fw-bold text-dark"><i class="fa-solid fa-location-dot text-danger me-1"></i> Verified Geo-Tagged Location</div>';
                                imageHtml += '          <div style="color: #6a1b9a;"><i class="fa-regular fa-calendar-check me-1"></i> ' + stage.updated_date + '</div>';
                                imageHtml += '      </div>';
                                imageHtml += '  </div>';
                                imageHtml += '</div>';
                            }
                        }

                        html += '<div class="mb-4 p-3 rounded-4 shadow-sm border" style="background-color: #f8fafc; border-color: #e2e8f0; position: relative;">';
                        
                        if (pct >= 100) {
                            html += '<div class="position-absolute shadow-sm" style="top: -10px; right: -10px; background: #10b981; color: white; width: 24px; height: 24px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 12px;"><i class="fa-solid fa-check"></i></div>';
                        }
                        
                        html += '   <div class="d-flex justify-content-between mb-2 align-items-center">';
                        html += '       <span class="fw-bold" style="color: #334155; font-size: 14px;">Stage ' + stage.stage_no + ': ' + stage.stage_name + '</span>';
                        html += '       <span class="fw-bold" style="color: #6a1b9a; font-size: 15px;">' + pct.toFixed(2) + '%</span>';
                        html += '   </div>';
                        html += '   <div class="progress mb-1 shadow-sm" style="height: 10px; border-radius: 10px; background-color: #e2e8f0; overflow: hidden;">';
                        html += '       <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: ' + pct + '%; background: linear-gradient(90deg, #6a1b9a, #d946ef);"></div>';
                        html += '   </div>';
                        html +=     imageBtn;
                        html +=     imageHtml;
                        html += '</div>';
                    });
                    html += '</div>';
                } else {
                    html += '<div class="alert alert-info rounded-3 border-0"><i class="fa-solid fa-circle-info me-2"></i>No progress updated by HM yet.</div>';
                }
                html += '</div>';

                Swal.fire({
                    html: html,
                    width: '550px',
                    showCloseButton: true,
                    showConfirmButton: false,
                    padding: '2rem',
                    customClass: {
                        popup: 'rounded-4 shadow-lg border-0'
                    }
                });
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: data.message || 'Failed to fetch stages data.' });
            }
        })
        .catch(err => {
            Swal.fire({ icon: 'error', title: 'Error', text: 'Network Error.' });
        });
    }

    document.getElementById('btnExport').addEventListener('click', function() {
        let csv = [];
        const headers = ["Sr. No.", "Taluka", "School Name", "Work Type", "Work Name", "Status", "Duration"];
        csv.push(headers.join(","));
        
        filteredRows.forEach(row => {
            let rowData = [];
            const cols = row.querySelectorAll("td");
            // skip View and Actions column
            for (let j = 0; j < cols.length - 1; j++) {
                if (j === 5) continue; // skip view button col
                let data = cols[j].innerText.replace(/\n/g, ' ').replace(/"/g, '""');
                rowData.push('"' + data + '"');
            }
            csv.push(rowData.join(","));
        });
        
        const csvFile = new Blob([csv.join("\n")], {type: "text/csv"});
        const downloadLink = document.createElement("a");
        downloadLink.download = "work_master.csv";
        downloadLink.href = window.URL.createObjectURL(csvFile);
        downloadLink.style.display = "none";
        document.body.appendChild(downloadLink);
        downloadLink.click();
        document.body.removeChild(downloadLink);
    });
</script>

</body>
</html>