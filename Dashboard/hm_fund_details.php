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
$userQuery = "SELECT taluka, school_name FROM users WHERE id = '$hm_id'";
$userRes = mysqli_query($conn, $userQuery);
$userData = mysqli_fetch_assoc($userRes) ?: [];
$hmTaluka = $userData['taluka'] ?? '';
$hmSchool = $userData['school_name'] ?? '';

$whereClause = "WHERE work_name IS NOT NULL AND work_name != ''";
$wt_where = "WHERE work_type IS NOT NULL AND work_type != ''";
$fs_where = "WHERE fund_source IS NOT NULL AND fund_source != ''";
if ($hmTaluka !== '' && $hmSchool !== '') {
    $whereClause .= " AND taluka_name = '" . mysqli_real_escape_string($conn, $hmTaluka) . "' AND school_name = '" . mysqli_real_escape_string($conn, $hmSchool) . "'";
    $wt_where .= " AND taluka_name = '" . mysqli_real_escape_string($conn, $hmTaluka) . "' AND school_name = '" . mysqli_real_escape_string($conn, $hmSchool) . "'";
    $fs_where .= " AND taluka_name = '" . mysqli_real_escape_string($conn, $hmTaluka) . "' AND school_name = '" . mysqli_real_escape_string($conn, $hmSchool) . "'";
}

// Fetch distinct work types from talukas_school_data as in hm_update_work_progress.php
$work_types = [];
$wt_query = mysqli_query($conn, "SELECT DISTINCT work_type FROM talukas_school_data $wt_where ORDER BY work_type ASC");
if ($wt_query) {
    while($row = mysqli_fetch_assoc($wt_query)){
        $work_types[] = $row['work_type'];
    }
}
if(empty($work_types)) {
    $work_types = ['Civilian', 'Non-Civilian']; // fallback
}

// Fetch works with their IDs and work_types for filtering
$works = [];
$wn_query = mysqli_query($conn, "SELECT MIN(id) as id, TRIM(work_name) as work_name, TRIM(work_type) as work_type FROM talukas_school_data $whereClause GROUP BY TRIM(work_name), TRIM(work_type) ORDER BY work_name ASC");
if ($wn_query) {
    while($row = mysqli_fetch_assoc($wn_query)){
        $works[] = $row;
    }
}

// Fetch Fund Sources from talukas_school_data table
$fund_sources = [];
$fs_query = mysqli_query($conn, "SELECT DISTINCT TRIM(fund_source) as fund_source FROM talukas_school_data $fs_where ORDER BY fund_source ASC");
if ($fs_query) {
    while($row = mysqli_fetch_assoc($fs_query)){
        $fund_sources[] = $row['fund_source'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Samruddha Shala E-Portal - Fund Details</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- CSS -->
    <link href="../css/sidebar.css" rel="stylesheet">
    <link href="css/hm_dashboard.css?v=2.1.0" rel="stylesheet">

    <style>
        .page-title-line {
            display: inline-block;
            font-weight: 700;
            color: #1e293b;
            font-size: 1.5rem;
            padding-bottom: 8px;
            border-bottom: 3px solid #6a1b9a;
            margin-bottom: 1.5rem;
        }
        .section-card {
            background-color: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 24px;
        }
        .section-title {
            font-weight: 700;
            color: #1e293b;
            font-size: 1.1rem;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
        }
        .section-title::before {
            content: '';
            display: inline-block;
            width: 4px;
            height: 18px;
            background-color: #6a1b9a;
            margin-right: 10px;
            border-radius: 2px;
        }
        .form-label {
            font-weight: 600;
            font-size: 0.9rem;
            color: #475569;
        }
        .required::after {
            content: " *";
            color: #ef4444;
        }
        .form-control, .form-select {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 10px 12px;
            font-size: 0.95rem;
        }
        .form-control:focus, .form-select:focus {
            box-shadow: none;
            border-color: #6a1b9a;
        }
        
        .summary-card {
            background: #fff;
            border-radius: 8px;
            padding: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            border-left: 4px solid #ccc;
        }
        .summary-card.purple-border { border-left-color: #6a1b9a; }
        .summary-card.orange-border { border-left-color: #f97316; }
        .summary-card.green-border { border-left-color: #22c55e; }
        
        .summary-label {
            font-size: 0.75rem;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }
        .summary-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1e293b;
            margin: 0;
        }
        
        .btn-add-circle {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, #6a1b9a 0%, #8e44ad 100%);
            color: white;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            transition: all 0.2s;
        }
        .btn-add-circle:hover {
            background: linear-gradient(135deg, #5b1689 0%, #7d3c98 100%);
            color: white;
        }
        
        .btn-save {
            background: linear-gradient(135deg, #6a1b9a 0%, #8e44ad 100%);
            color: white;
            font-weight: 600;
            padding: 10px 40px;
            border-radius: 8px;
            border: none;
            font-size: 16px;
            width: 150px;
            box-shadow: 0 4px 6px rgba(106, 27, 154, 0.2);
            transition: all 0.3s ease;
        }
        .btn-save:hover {
            background: linear-gradient(135deg, #5b1689 0%, #7d3c98 100%);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(106, 27, 154, 0.3);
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
                    <h4 class="mb-0 fw-bold" data-i18n="fdTitle">Fund Details</h4>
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

            <div class="container-fluid p-0 flex-grow-1 d-flex flex-column" style="overflow-y: auto;">
                
                <div class="pt-1 pb-4 px-4 flex-grow-1 d-flex flex-column">
                    
                    <div class="hm-card p-4" style="width: 100%; border-radius: 20px;">

                        <!-- Fund Availability & Work Information -->
                        <form method="POST" action="hm_fund_details_db.php">
                        <div class="section-card mt-3">
                            <div class="section-title" data-i18n="fdHeader">Fund Availability & Work Information</div>
                            
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <label class="form-label required" data-i18n="fdWorkType">Work Type</label>
                                    <select class="form-select" id="work_type" name="work_type" onchange="filterWorkNames()">
                                        <option value="" data-i18n="fdSelect">Select</option>
                                        <?php foreach($work_types as $wt): ?>
                                            <option value="<?php echo htmlspecialchars($wt); ?>"><?php echo htmlspecialchars($wt); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label required" data-i18n="fdWorkName">Work Name</label>
                                    <select class="form-select" id="work_name" name="work_name">
                                        <option value="" data-i18n="fdSelect">Select</option>
                                        <?php foreach($works as $work): ?>
                                            <option value="<?php echo htmlspecialchars($work['work_name']); ?>" data-type="<?php echo htmlspecialchars($work['work_type']); ?>"><?php echo htmlspecialchars($work['work_name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label required" data-i18n="fdApprovedAmount">Approved Amount</label>
                                    <input type="text" inputmode="numeric" pattern="[0-9]*" class="form-control" name="approved_amount" id="approved_amount" placeholder="Enter Approved Amount" data-i18n="fdApprovedAmount" oninput="this.value = this.value.replace(/[^0-9]/g, ''); updateSummary();">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label required" data-i18n="fdFundSource">Fund Source</label>
                                    <select class="form-select" name="fund_source">
                                        <option value="" data-i18n="fdSelect">Select</option>
                                        <?php foreach($fund_sources as $fs): ?>
                                            <option value="<?php echo htmlspecialchars($fs); ?>"><?php echo htmlspecialchars($fs); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label" data-i18n="fdRemarks">Remarks (Optional)</label>
                                    <textarea class="form-control" name="initial_remark" rows="2" placeholder="Enter Remarks (Optional)" data-i18n="fdRemarks"></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Actual Expenditure Details -->
                        <div class="section-card">
                            <div class="section-title" data-i18n="fdExpenditureDetails">Actual Expenditure Details</div>
                            
                            <div class="row g-4 mb-4">
                                <div class="col-md-4">
                                    <div class="summary-card purple-border">
                                        <div class="summary-label" data-i18n="fdTotalApproved">TOTAL APPROVED AMOUNT</div>
                                        <div class="summary-value" id="summary_approved">₹0</div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="summary-card orange-border">
                                        <div class="summary-label" data-i18n="fdAmountSpent">AMOUNT SPENT</div>
                                        <div class="summary-value" style="color: #f97316;" id="summary_spent">₹0</div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="summary-card green-border">
                                        <div class="summary-label" data-i18n="fdRemainingAmount">REMAINING AMOUNT (TOTAL - SPENT)</div>
                                        <div class="summary-value" style="color: #22c55e;" id="summary_remaining">₹0</div>
                                    </div>
                                </div>
                            </div>

                            <div id="utilization-stages-container">
                                <div class="row g-3 align-items-end utilization-stage mb-3">
                                    <div class="col-md-3">
                                        <label class="form-label required" data-i18n="fdSpentHeader">Amount Spent</label>
                                        <input type="text" inputmode="numeric" pattern="[0-9]*" class="form-control amount-spent-input" name="amount_spent[]" placeholder="Enter Amount Spent" data-i18n="fdSpentHeader" oninput="this.value = this.value.replace(/[^0-9]/g, ''); updateSummary();">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label required" data-i18n="fdDateHeader">Date</label>
                                        <input type="date" class="form-control" name="utilization_date[]">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" data-i18n="fdRemarksHeader">Remarks</label>
                                        <input type="text" class="form-control" name="utilization_remark[]" placeholder="Remarks" data-i18n="fdRemarksHeader">
                                    </div>
                                    <div class="col-md-2 d-flex justify-content-center pb-1 gap-2">
                                        <button type="button" class="btn-add-circle" onclick="addStage()"><i class="fas fa-plus"></i></button>
                                        <button type="button" class="btn-add-circle" onclick="clearOrRemoveStage(this)"><i class="fas fa-trash"></i></button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="text-center mt-4 mb-2">
                            <button type="submit" name="save" class="btn btn-save" data-i18n="btnSave">Save</button>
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

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('active');
    }

    function filterWorkNames() {
        var typeSelect = document.getElementById('work_type');
        var nameSelect = document.getElementById('work_name');
        var selectedType = typeSelect.value;
        
        nameSelect.value = ''; // Reset selection
        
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

    function addStage() {
        const lang = localStorage.getItem('hmLang') || 'eng';
        const spentPlaceholder = lang === 'mar' ? 'खर्च झालेली रक्कम प्रविष्ट करा' : 'Enter Amount Spent';
        const remarkPlaceholder = lang === 'mar' ? 'शेरा / तपशील' : 'Remarks';

        const container = document.getElementById('utilization-stages-container');
        const newStage = document.createElement('div');
        newStage.className = 'row g-3 align-items-end utilization-stage mb-3';
        newStage.innerHTML = `
            <div class="col-md-3">
                <input type="text" inputmode="numeric" pattern="[0-9]*" class="form-control amount-spent-input" name="amount_spent[]" placeholder="${spentPlaceholder}" oninput="this.value = this.value.replace(/[^0-9]/g, ''); updateSummary();">
            </div>
            <div class="col-md-3">
                <input type="date" class="form-control" name="utilization_date[]">
            </div>
            <div class="col-md-4">
                <input type="text" class="form-control" name="utilization_remark[]" placeholder="${remarkPlaceholder}">
            </div>
            <div class="col-md-2 d-flex justify-content-center pb-1 gap-2">
                <button type="button" class="btn-add-circle" onclick="addStage()"><i class="fas fa-plus"></i></button>
                <button type="button" class="btn-add-circle" onclick="clearOrRemoveStage(this)"><i class="fas fa-trash"></i></button>
            </div>
        `;
        container.appendChild(newStage);
    }

    function clearOrRemoveStage(button) {
        const stage = button.closest('.utilization-stage');
        const container = document.getElementById('utilization-stages-container');
        
        // If it's the only row left, clear its values instead of removing it
        if (container.children.length > 1) {
            stage.remove();
        } else {
            stage.querySelectorAll('input').forEach(input => input.value = '');
        }
        updateSummary();
    }

    function updateSummary() {
        const approvedAmountInput = document.getElementById('approved_amount').value;
        const approvedAmount = parseFloat(approvedAmountInput) || 0;
        const lang = localStorage.getItem('hmLang') || 'eng';

        let totalSpent = 0;
        const spentInputs = document.querySelectorAll('.amount-spent-input');
        spentInputs.forEach(input => {
            const val = parseFloat(input.value);
            if (!isNaN(val)) {
                totalSpent += val;
            }
        });

        if (totalSpent > approvedAmount) {
            Swal.fire({
                title: lang === 'mar' ? 'मर्यादा ओलांडली!' : 'Limit Exceeded!',
                text: lang === 'mar' ? 'एकूण खर्च झालेली रक्कम मंजूर रकमेपेक्षा जास्त असू शकत नाही.' : 'Total spent amount cannot exceed the approved amount.',
                icon: 'error',
                confirmButtonColor: '#6a1b9a'
            });
            
            // Clear the active input that caused the overage
            if (document.activeElement && document.activeElement.classList.contains('amount-spent-input')) {
                document.activeElement.value = '';
                
                // Recalculate
                totalSpent = 0;
                spentInputs.forEach(input => {
                    const val = parseFloat(input.value);
                    if (!isNaN(val)) {
                        totalSpent += val;
                    }
                });
            }
        }

        const remainingAmount = approvedAmount - totalSpent;

        document.getElementById('summary_approved').innerText = '₹' + approvedAmount.toLocaleString('en-IN');
        document.getElementById('summary_spent').innerText = '₹' + totalSpent.toLocaleString('en-IN');
        document.getElementById('summary_remaining').innerText = '₹' + remainingAmount.toLocaleString('en-IN');
    }
</script>
<?php if(isset($_GET['status']) && $_GET['status'] == 'success'): ?>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const lang = localStorage.getItem('hmLang') || 'eng';
        Swal.fire({
            title: lang === 'mar' ? 'यशस्वी!' : 'Success!',
            text: lang === 'mar' ? 'निधीचा तपशील यशस्वीरित्या सबमिट करण्यात आला आहे.' : 'Fund details have been successfully submitted.',
            icon: 'success',
            confirmButtonColor: '#6a1b9a'
        }).then(() => {
            window.history.replaceState(null, null, window.location.pathname);
        });
    });
</script>
<?php endif; ?>
</body>
</html>
