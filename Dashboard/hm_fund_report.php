<?php
session_start();

if(empty($_SESSION['user_id']) || empty($_SESSION['username'])){
    header("Location: ../login.php");
    exit();
}

if($_SESSION['role'] != 'HM' && $_SESSION['role'] != 'CEO' && $_SESSION['role'] != 'SACHIV'){
    header("Location: ../login.php");
    exit();
}

include '../include/dbConfig.php';

$is_ceo = ($_SESSION['role'] === 'CEO' || $_SESSION['role'] === 'SACHIV');

if ($is_ceo) {
    $query = "SELECT 
                MAX(f.id) as fund_id,
                f.work_name, 
                f.hm_id,
                MAX(f.work_type) as work_type, 
                MAX(f.fund_source) as fund_source, 
                MAX(f.sanctioned_amount) as approved_amount, 
                MAX(f.remarks) as remarks,
                SUM(f.amount_spent) as total_spent,
                MAX(u.name) as hm_name
              FROM hm_fund_details f
              LEFT JOIN users u ON f.hm_id = u.id
              GROUP BY f.hm_id, f.work_name";
    $stmt = $conn->prepare($query);
    if($stmt) {
        $stmt->execute();
        $result = $stmt->get_result();
        $funds = [];
        while ($row = $result->fetch_assoc()) {
            $row['remaining_amount'] = $row['approved_amount'] - $row['total_spent'];
            $funds[] = $row;
        }
        usort($funds, function($a, $b) {
            return (int)$b['fund_id'] - (int)$a['fund_id'];
        });
        $stmt->close();
    } else {
        $funds = [];
    }

    $raw_query = "SELECT * FROM hm_fund_details";
    $stmt2 = $conn->prepare($raw_query);
    $all_expenses = [];
    if($stmt2) {
        $stmt2->execute();
        $raw_result = $stmt2->get_result();
        while($r = $raw_result->fetch_assoc()) {
            $all_expenses[] = $r;
        }
        $stmt2->close();
    }
} else {
    $hm_id = $_SESSION['user_id'];
    $query = "SELECT 
                MAX(id) as fund_id,
                work_name, 
                hm_id,
                MAX(work_type) as work_type, 
                MAX(fund_source) as fund_source, 
                MAX(sanctioned_amount) as approved_amount, 
                MAX(remarks) as remarks,
                SUM(amount_spent) as total_spent 
              FROM hm_fund_details 
              WHERE hm_id = ? 
              GROUP BY work_name";
    $stmt = $conn->prepare($query);
    if($stmt) {
        $stmt->bind_param("i", $hm_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $funds = [];
        while ($row = $result->fetch_assoc()) {
            $row['remaining_amount'] = $row['approved_amount'] - $row['total_spent'];
            $row['hm_name'] = $_SESSION['username'];
            $funds[] = $row;
        }
        usort($funds, function($a, $b) {
            return (int)$b['fund_id'] - (int)$a['fund_id'];
        });
        $stmt->close();
    } else {
        $funds = [];
    }

    $raw_query = "SELECT * FROM hm_fund_details WHERE hm_id = ?";
    $stmt2 = $conn->prepare($raw_query);
    $all_expenses = [];
    if($stmt2) {
        $stmt2->bind_param("i", $hm_id);
        $stmt2->execute();
        $raw_result = $stmt2->get_result();
        while($r = $raw_result->fetch_assoc()) {
            $all_expenses[] = $r;
        }
        $stmt2->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Samruddha Shala E-Portal - Fund Report</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- DataTables CSS -->
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- CSS -->
    <link href="../css/sidebar.css" rel="stylesheet">
    <link href="css/hm_dashboard.css?v=2.1.5" rel="stylesheet">
    <link href="../css/hm_fund_report.css" rel="stylesheet">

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
                    <h4 class="mb-0 fw-bold" data-i18n="frTitle">Fund Report</h4>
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
                    <div class="section-card p-4">
                        
                        <div class="table-responsive mt-4 text-start">
                            <table id="fundReportTable" class="table table-striped table-bordered w-100">
                                <thead>
                                    <tr>
                                        <th data-i18n="frSrNo">Sr. No.</th>
                                        <?php if($is_ceo): ?>
                                            <th>HM / School</th>
                                        <?php endif; ?>
                                        <th data-i18n="frWorkType">Work Type</th>
                                        <th data-i18n="frFundSource">Fund Source</th>
                                        <th data-i18n="frWorkName">Work Name</th>
                                        <th data-i18n="frApprovedAmount">Approved Amount (₹)</th>
                                        <th data-i18n="frAmountSpent">Amount Spent (₹)</th>
                                        <th data-i18n="frRemainingAmount">Remaining Amount (₹)</th>
                                        <th data-i18n="frRemarks">Remarks</th>
                                        <th data-i18n="frAction">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $sr = 1;
                                    foreach($funds as $index => $f): 
                                    ?>
                                    <tr>
                                        <td data-label='Sr. No.'><?php echo $sr++; ?></td>
                                        <?php if($is_ceo): ?>
                                            <td data-label='HM / School'><?php echo htmlspecialchars($f['hm_name'] ?? 'N/A'); ?></td>
                                        <?php endif; ?>
                                        <td data-label='Work Type'><?php echo htmlspecialchars($f['work_type']); ?></td>
                                        <td data-label='Fund Source'><?php echo htmlspecialchars($f['fund_source']); ?></td>
                                        <td data-label='Work Name'><?php echo htmlspecialchars($f['work_name']); ?></td>
                                        <td data-label='Approved Amount (₹)'><?php echo number_format($f['approved_amount'], 2); ?></td>
                                        <td data-label='Amount Spent (₹)' style="color: #198754; font-weight: 600;"><?php echo number_format($f['total_spent'], 2); ?></td>
                                        <td data-label='Remaining Amount (₹)' style="color: #0d6efd; font-weight: 600;"><?php echo number_format($f['remaining_amount'], 2); ?></td>
                                        <td data-label='Remarks'><?php echo htmlspecialchars($f['remarks']); ?></td>
                                        <td data-label='Action'>
                                            <button class="btn-view" onclick="viewDetails(<?php echo $index; ?>)">
                                                <i class="fa-solid fa-eye me-1"></i> <span data-i18n="btnView">View</span>
                                            </button>
                                        </td>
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

<!-- Modal for Viewing Details -->
<div class="modal fade" id="viewModal" tabindex="-1" aria-labelledby="viewModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header" style="background-color: #6a1b9a; color: white;">
        <h5 class="modal-title" id="viewModalLabel" data-i18n="frModalTitle"><i class="fa-solid fa-file-invoice-dollar me-2"></i> Fund Utilization Details</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="modal-content-to-print">
        <div class="mb-4 text-center">
            <h4 id="modal-work-name" style="font-weight: 700; color: #1e293b;"></h4>
            <div class="row mt-3 text-start">
                <div class="col-md-4"><strong data-i18n="frModalWorkType">Work Type:</strong> <span id="modal-work-type"></span></div>
                <div class="col-md-4"><strong data-i18n="frModalFundSource">Fund Source:</strong> <span id="modal-fund-source"></span></div>
                <div class="col-md-4"><strong data-i18n="frModalApproved">Approved Amount:</strong> ₹<span id="modal-approved-amount"></span></div>
            </div>
        </div>
        
        <h6 class="border-bottom pb-2 mb-3" style="font-weight: 600; color: #6a1b9a;" data-i18n="frModalHistory">Expenditure History</h6>
        <div class="table-responsive">
            <table class="table table-bordered text-center">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th data-i18n="fdDateHeader">Date</th>
                        <th data-i18n="frAmountSpent">Amount Spent (₹)</th>
                        <th data-i18n="frRemarks">Remarks</th>
                    </tr>
                </thead>
                <tbody id="modal-expense-tbody">
                    <!-- Data injected via JS -->
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="2" class="text-end" data-i18n="frModalTotalSpent">Total Spent:</th>
                        <th id="modal-total-spent" style="color: #198754;"></th>
                        <th></th>
                    </tr>
                    <tr>
                        <th colspan="2" class="text-end" data-i18n="frModalRemaining">Remaining Amount:</th>
                        <th id="modal-remaining-amount" style="color: #0d6efd;"></th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" data-i18n="btnClose">Close</button>
        <button type="button" class="btn btn-danger" onclick="downloadPDF()"><i class="fa-solid fa-file-pdf me-1"></i> <span data-i18n="frDownloadPDF">Download PDF</span></button>
      </div>
    </div>
  </div>
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- DataTables Core -->
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<!-- DataTables Buttons for Excel Export -->
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>

<!-- html2pdf for PDF Download -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<script>
    const allExpenses = <?php echo json_encode($all_expenses); ?>;
    const aggregatedFunds = <?php echo json_encode($funds); ?>;

    $(document).ready(function() {
        const lang = localStorage.getItem('hmLang') || 'eng';
        const searchPlaceholderText = lang === 'mar' ? 'येथे शोधा...' : 'Search here...';
        const exportBtnText = lang === 'mar' ? '<i class="fa-solid fa-file-excel me-1"></i> निर्यात करा' : '<i class="fa-solid fa-file-excel me-1"></i> Export';
        
        let dtLanguage = {};
        if (lang === 'mar') {
            dtLanguage = {
                info: "नोंदी _START_ ते _END_ (एकूण _TOTAL_ पैकी)",
                infoEmpty: "नोंदी 0 ते 0 (एकूण 0 पैकी)",
                infoFiltered: "(एकूण _MAX_ नोंदींमधून शोधले)",
                paginate: {
                    first: "पहिले",
                    last: "शेवटचे",
                    next: "पुढील >",
                    previous: "< मागील"
                },
                zeroRecords: "कोणतीही नोंद आढळली नाही",
                search: "",
                searchPlaceholder: searchPlaceholderText,
                lengthMenu: "दाखवा _MENU_ नोंदी"
            };
        } else {
            dtLanguage = {
                info: "Showing _START_ to _END_ of _TOTAL_ entries",
                infoEmpty: "Showing 0 to 0 of 0 entries",
                infoFiltered: "(filtered from _MAX_ total entries)",
                paginate: {
                    first: "First",
                    last: "Last",
                    next: "Next >",
                    previous: "< Previous"
                },
                zeroRecords: "No matching records found",
                search: "",
                searchPlaceholder: searchPlaceholderText,
                lengthMenu: "Show _MENU_ entries"
            };
        }

        // Initialize DataTable with custom DOM layout
        $('#fundReportTable').DataTable({
            language: dtLanguage,
            dom: "<'row mb-4 align-items-center'<'col-md-10'f><'col-md-2'B>>" +
                 "<'row mb-3'<'col-sm-12'l>>" +
                 "<'row'<'col-sm-12'tr>>" +
                 "<'row mt-3'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
            buttons: [
                {
                    extend: 'excelHtml5',
                    text: exportBtnText,
                    className: 'btn-export',
                    title: 'Fund Report',
                    exportOptions: {
                        columns: <?php echo $is_ceo ? '[0, 1, 2, 3, 4, 5, 6, 7, 8]' : '[0, 1, 2, 3, 4, 5, 6, 7]'; ?> // Exclude Action column
                    }
                }
            ],
            pageLength: 25,
            lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "All"]]
        });
        
        // Remove dt-buttons standard styling and make our button fit perfectly
        $('.dt-buttons').removeClass('btn-group');
    });

    function viewDetails(index) {
        // Find aggregate data
        const agg = aggregatedFunds[index];
        if (!agg) return;

        $('#modal-work-name').text(agg.work_name);
        $('#modal-work-type').text(agg.work_type);
        $('#modal-fund-source').text(agg.fund_source);
        $('#modal-approved-amount').text(parseFloat(agg.approved_amount).toLocaleString('en-IN', {minimumFractionDigits: 2}));
        $('#modal-total-spent').text('₹' + parseFloat(agg.total_spent).toLocaleString('en-IN', {minimumFractionDigits: 2}));
        $('#modal-remaining-amount').text('₹' + parseFloat(agg.remaining_amount).toLocaleString('en-IN', {minimumFractionDigits: 2}));

        // Filter expenses for this work_name and hm_id
        const expenses = allExpenses.filter(e => e.work_name === agg.work_name && e.hm_id == agg.hm_id);
        let tbodyHtml = '';
        let count = 1;
        expenses.forEach(e => {
            if(e.amount_spent > 0) {
                tbodyHtml += `
                    <tr>
                        <td>${count++}</td>
                        <td>${new Date(e.expense_date).toLocaleDateString('en-GB')}</td>
                        <td>${parseFloat(e.amount_spent).toLocaleString('en-IN', {minimumFractionDigits: 2})}</td>
                        <td>${e.expense_remark || '-'}</td>
                    </tr>
                `;
            }
        });
        
        if(tbodyHtml === '') {
            const noRecordsText = lang === 'mar' ? 'कोणताही खर्चाचा तपशील आढळला नाही.' : 'No expenditure records found.';
            tbodyHtml = `<tr><td colspan="4" class="text-center">${noRecordsText}</td></tr>`;
        }
        
        $('#modal-expense-tbody').html(tbodyHtml);
        
        // Show modal
        var viewModal = new bootstrap.Modal(document.getElementById('viewModal'));
        viewModal.show();
    }

    function downloadPDF() {
        const element = document.getElementById('modal-content-to-print');
        const workName = $('#modal-work-name').text().replace(/[^a-zA-Z0-9]/g, '_');
        
        var opt = {
            margin:       0.5,
            filename:     'Fund_Report_' + workName + '.pdf',
            image:        { type: 'jpeg', quality: 0.98 },
            html2canvas:  { scale: 2 },
            jsPDF:        { unit: 'in', format: 'letter', orientation: 'portrait' }
        };

        html2pdf().set(opt).from(element).save();
    }
</script>

</body>
</html>
