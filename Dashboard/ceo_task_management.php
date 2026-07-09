<?php
session_start();
if(empty($_SESSION['user_id']) || empty($_SESSION['username'])){
    header("Location: ../login.php");
    exit();
}
// Restrict access to CEO only
if (!isset($_SESSION['role']) || strtoupper($_SESSION['role']) !== 'CEO') {
    header("Location: ../login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Samruddha Shala E-Portal - CEO Task Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="css/style.css?v=<?php echo time(); ?>" rel="stylesheet">
    <link href="../css/sidebar.css" rel="stylesheet">
    <link rel="stylesheet" href="css/ceo_task_management.css">
</head>
<body class="ceo-dashboard-page">
    <div id="wrapper">
        <!-- Sidebar Navigation -->
        <?php include '../include/sidebar.php'; ?>

        <div id="content">
            <div class="ceo-fixed-header d-print-none">
                <?php include '../include/website_header.php'; ?>
            </div>
            
            <nav class="navbar navbar-expand-lg navbar-light p-3 d-print-none" style="position: relative;">
                <div class="container-fluid d-flex flex-nowrap align-items-center px-1">
                    <div class="d-flex align-items-center flex-grow-1 overflow-hidden">
                        <!-- Mobile Sidebar Toggle -->
                        <button class="btn btn-light d-lg-none me-2 shadow-sm border-0 d-flex justify-content-center align-items-center flex-shrink-0" style="width: 40px; height: 40px; background: linear-gradient(135deg, #7f2ab3 0%, #f3be46 100%); color: white;" type="button" id="mobileSidebarToggle" aria-label="Toggle Sidebar">
                            <i class="fa-solid fa-bars fs-6"></i>
                        </button>
                        <h4 class="fw-bold mb-0 text-truncate" id="pageMainHeader" style="color: #2d064d; font-family: 'Outfit', sans-serif; font-size: clamp(1.1rem, 4vw, 1.4rem); font-weight: 800 !important; line-height: 1.2;" data-i18n="navTitle">Task Management</h4>
                    </div>
                    <div class="ms-2 d-flex align-items-center flex-shrink-0">
                        <!-- Language Switcher Buttons -->
                        <div class="d-flex align-items-center gap-2 flex-wrap language-switcher me-3">
                            <button type="button" id="langMarBtn" class="btn btn-sm btn-primary" style="font-family: 'Outfit', sans-serif; font-weight: 600; min-width: 80px;">मराठी</button>
                            <button type="button" id="langEngBtn" class="btn btn-sm btn-outline-primary" style="font-family: 'Outfit', sans-serif; font-weight: 600; min-width: 80px;">English</button>
                        </div>
                        <div class="position-relative me-3">
                            <a href="ceo_alerts.php" class="btn btn-link text-dark p-1 text-decoration-none" id="notifBellButton" title="View Alerts & Notifications">
                                <i class="fa-regular fa-bell fs-5"></i>
                                <span id="alertsHeaderBadge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none" style="font-size: 0.65rem;">0</span>
                            </a>
                        </div>
                        <div class="d-flex align-items-center border-start ps-2">
                            <h4 class="fw-bold mb-0"><span class="role-badge badge-ceo" style="font-size: 0.85rem; padding: 4px 8px;">CEO</span></h4>
                        </div>
                    </div>
                </div>
            </nav>

            <div class="container-fluid p-4">
                <div class="card p-4 main-report-card shadow-sm border-0">
                    <!-- Title -->
                    <h3 id="reportTitle" class="fw-bold text-center mb-4 pb-2 position-relative" style="color: #2d064d; font-family: 'Outfit', sans-serif; font-size: 2.2rem; letter-spacing: -0.5px;">
                        टप्प्यांचा अहवाल
                        <div class="title-underline bg-primary mx-auto mt-2" style="width: 80px; height: 4px; border-radius: 2px;"></div>
                    </h3>

                    <!-- Search and Action Buttons Row -->
                    <div class="row g-3 align-items-center mb-4 d-print-none">
                        <div class="col-md-5">
                            <div class="search-box-wrapper position-relative">
                                <i class="fa-solid fa-magnifying-glass search-icon"></i>
                                <input type="text" id="taskSearchInput" class="form-control rounded-3" placeholder="काम शोधा...">
                            </div>
                        </div>
                        <div class="col-md-7 d-flex flex-wrap gap-2 justify-content-md-end">
                            <a href="ceo_create_work.php" id="btnCreateWorkLink" class="btn btn-action btn-action-create px-3 py-2 text-decoration-none text-white d-flex align-items-center">
                                <i class="fa-solid fa-plus me-2"></i>नवीन काम तयार करा
                            </a>
                            <button id="btnExportExcel" class="btn btn-action btn-action-excel px-3 py-2 text-white d-flex align-items-center">
                                <i class="fa-solid fa-file-excel me-2"></i>एक्सेलमध्ये निर्यात करा
                            </button>
                            <button id="btnPrint" class="btn btn-action btn-action-print px-3 py-2 text-white d-flex align-items-center">
                                <i class="fa-solid fa-print me-2"></i>प्रिंट करा
                            </button>
                        </div>
                    </div>

                    <!-- Entries Control Row -->
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 d-print-none">
                        <div class="d-flex align-items-center gap-2">
                            <span id="lblShowEntries">दाखवा</span>
                            <select id="entriesSelect" class="form-select form-select-sm border rounded px-2 py-1" style="width: auto; cursor: pointer;">
                                <option value="10">10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                            </select>
                            <span id="lblEntriesCount">नोंदी</span>
                        </div>
                        <div class="text-muted small" id="entryInfoTop">
                            नोंदी 0 ते 0 (एकूण 0 पैकी)
                        </div>
                    </div>

                    <!-- Table Section -->
                    <div class="table-responsive rounded-3 border">
                        <table class="table table-hover align-middle mb-0" id="tasksTable">
                            <thead>
                                <tr>
                                    <th style="width: 8%; cursor: pointer;" class="text-center sortable" data-sort="sr">
                                        अनु.क्र. <i class="fa-solid fa-sort sort-icon ms-1 text-muted" id="sort-sr"></i>
                                    </th>
                                    <th style="width: 15%; cursor: pointer;" class="sortable" data-sort="type">
                                        कामाचा प्रकार <i class="fa-solid fa-sort sort-icon ms-1 text-muted" id="sort-type"></i>
                                    </th>
                                    <th style="width: 25%; cursor: pointer;" class="sortable" data-sort="name">
                                        कामाचे नाव <i class="fa-solid fa-sort sort-icon ms-1 text-muted" id="sort-name"></i>
                                    </th>
                                    <th style="width: 12%;" class="text-center">टप्पे</th>
                                    <th style="width: 25%;">शेरा</th>
                                    <th style="width: 15%;" class="text-center d-print-none">कृती</th>
                                </tr>
                            </thead>
                            <tbody id="tasksTableBody">
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">
                                        <i class="fa-solid fa-spinner fa-spin me-2"></i>माहिती लोड होत आहे...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination and Info Row -->
                    <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 d-print-none">
                        <div class="text-muted small" id="entryInfoBottom">
                            नोंदी 0 ते 0 (एकूण 0 पैकी)
                        </div>
                        <nav aria-label="Page navigation" id="paginationNav">
                            <ul class="pagination pagination-sm mb-0 align-items-center gap-1">
                                <!-- Pagination links dynamically created -->
                            </ul>
                        </nav>
                    </div>
                </div>
            </div>

            <div class="ceo-fixed-footer d-print-none">
                <?php include '../include/website_footer.php'; ?>
            </div>
        </div>
    </div>

    <!-- Modal 1: View Stages Modal -->
    <div class="modal fade" id="viewStagesModal" tabindex="-1" aria-labelledby="viewStagesModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold" id="viewStagesModalLabel" style="color: #2d064d; font-family: 'Outfit', sans-serif;">टप्पे तपशील</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <h6 id="viewWorkName" class="fw-bold mb-3 text-secondary" style="font-family: 'Outfit', sans-serif;"></h6>
                    <div class="table-responsive rounded-3 border">
                        <table class="table table-striped table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 70%;" id="modalThStageName">टप्प्याचे नाव</th>
                                    <th style="width: 30%;" class="text-center" id="modalThStagePct">टक्केवारी (%)</th>
                                </tr>
                            </thead>
                            <tbody id="viewStagesTableBody">
                                <!-- Dynamic Rows -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal 2: Edit Work Modal -->
    <div class="modal fade" id="editWorkModal" tabindex="-1" aria-labelledby="editWorkModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-bottom-0">
                    <h5 class="modal-title fw-bold" id="editWorkModalLabel" style="color: #2d064d; font-family: 'Outfit', sans-serif;"><i class="fa-solid fa-edit me-2"></i> काम सुधारित करा</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <form id="editWorkForm">
                        <input type="hidden" id="editWorkId">
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="editSchoolName" class="form-label fw-bold" id="editSchoolNameLabel">शाळेचे नाव <span class="text-danger">*</span></label>
                                <select id="editSchoolName" class="form-select rounded-3" required>
                                    <option value="ZP School Panhala">ZP School Panhala</option>
                                    <option value="ZP School Karvir">ZP School Karvir</option>
                                    <option value="ZP School Shahuwadi">ZP School Shahuwadi</option>
                                    <option value="ZP School Radhanagari">ZP School Radhanagari</option>
                                    <option value="ZP School Kagal">ZP School Kagal</option>
                                    <option value="ZP School Bhudargad">ZP School Bhudargad</option>
                                    <option value="ZP School Ajara">ZP School Ajara</option>
                                    <option value="ZP School Gadhinglaj">ZP School Gadhinglaj</option>
                                    <option value="ZP School Chandgad">ZP School Chandgad</option>
                                    <option value="ZP School Hatkanangale">ZP School Hatkanangale</option>
                                    <option value="ZP School Shirol">ZP School Shirol</option>
                                    <option value="ZP School Gaganbawda">ZP School Gaganbawda</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="editAssignedTo" class="form-label fw-bold" id="editAssignedToLabel">नियुक्त केलेले पद <span class="text-danger">*</span></label>
                                <select id="editAssignedTo" class="form-select rounded-3" required>
                                    <option value="Headmaster">Headmaster</option>
                                    <option value="Sachiv">Sachiv</option>
                                </select>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="editWorkType" class="form-label fw-bold" id="editWorkTypeLabel">कामाचा प्रकार <span class="text-danger">*</span></label>
                                <select id="editWorkType" class="form-select rounded-3" required>
                                    <option value="" disabled selected>- निवडा -</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="editWorkName" class="form-label fw-bold" id="editWorkNameLabel">कामाचे नाव <span class="text-danger">*</span></label>
                                <select id="editWorkName" class="form-select rounded-3" required>
                                    <option value="" disabled selected>-- नाव निवडा --</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label fw-bold mb-0" id="editStagesLabel">टप्पे आणि टक्केवारी <span class="text-danger">*</span></label>
                                <button type="button" class="btn btn-sm btn-outline-primary" id="btnEditAddStage">
                                    <i class="fa-solid fa-plus me-1"></i> टप्पा जोडा
                                </button>
                            </div>
                            <div class="table-responsive border rounded-3">
                                <table class="table table-hover align-middle mb-0" id="editStagesTable">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width: 55%;" id="editStagesThName">टप्प्याचे नाव</th>
                                            <th style="width: 30%;" id="editStagesThPct">टक्केवारी (%)</th>
                                            <th style="width: 15%;" class="text-center" id="editStagesThAction">कृती</th>
                                        </tr>
                                    </thead>
                                    <tbody id="editStagesTableBody">
                                        <!-- Dynamic Edit Stage Rows -->
                                    </tbody>
                                    <tfoot class="table-light">
                                        <tr>
                                            <td class="text-end fw-bold" id="editStagesTotalLabel">एकूण टक्केवारी:</td>
                                            <td class="fw-bold fs-5 text-danger" id="editTotalPercentageDisplay">0%</td>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="editRemarks" class="form-label fw-bold" id="editRemarksLabel">शेरा</label>
                            <textarea id="editRemarks" class="form-control rounded-3" rows="3" placeholder="अतिरिक्त माहिती लिहा..." style="resize: none;"></textarea>
                        </div>

                        <div class="text-end border-top pt-3">
                            <button type="button" class="btn btn-secondary rounded-3 px-4" data-bs-dismiss="modal" id="btnEditClose">बंद करा</button>
                            <button type="submit" class="btn btn-primary rounded-3 px-4" id="btnSubmitEdit">जतन करा</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Setup variables
            let allWorks = [];
            let filteredWorks = [];
            let masterWorkTypes = [];
            let masterWorkNames = [];
            
            let currentPage = 1;
            let pageSize = 10;
            let sortField = 'sr'; // Default sort
            let sortDirection = 'asc'; // Default direction
            
<<<<<<< LanguageIconCEOpage
            let currentLang = localStorage.getItem("ceoLang") || "mar";
            if (currentLang === "mr") currentLang = "mar";
            if (currentLang === "en") currentLang = "eng";
=======
            // Read language setting, synchronizing with the global "ceoLang" key
            let currentLang = "mr";
            const globalLang = localStorage.getItem("ceoLang");
            if (globalLang === "eng") {
                currentLang = "en";
            } else if (globalLang === "mar") {
                currentLang = "mr";
            } else {
                currentLang = localStorage.getItem("ceo_task_management_lang") || "mr";
            }
>>>>>>> dev
            
            // Translations
            const translations = {
                mar: {
                    navbarHeader: "टप्प्यांचा अहवाल",
                    reportTitle: "टप्प्यांचा अहवाल",
                    searchPlaceholder: "काम शोधा...",
                    btnCreateWork: '<i class="fa-solid fa-plus me-2"></i>नवीन काम तयार करा',
                    btnExportExcel: '<i class="fa-solid fa-file-excel me-2"></i>एक्सेलमध्ये निर्यात करा',
                    btnPrint: '<i class="fa-solid fa-print me-2"></i>प्रिंट करा',
                    lblShowEntries: "दाखवा",
                    lblEntriesCount: "नोंदी",
                    entryInfo: "नोंदी {start} ते {end} (एकूण {total} पैकी)",
                    thSr: "अनु.क्र.",
                    thType: "कामाचा प्रकार",
                    thName: "कामाचे नाव",
                    thStages: "टप्पे",
                    thRemarks: "शेरा",
                    thAction: "कृती",
                    btnViewStages: '<i class="fa-solid fa-eye me-1"></i>पहा',
                    btnViewStagesOnlyText: "पहा",
                    previous: "< मागील",
                    next: "पुढील >",
                    loadingText: '<i class="fa-solid fa-spinner fa-spin me-2"></i>माहिती लोड होत आहे...',
                    noDataText: "कोणतीही माहिती उपलब्ध नाही.",
                    modalViewTitle: "टप्पे तपशील",
                    modalThStageName: "टप्प्याचे नाव",
                    modalThStagePct: "टक्केवारी (%)",
                    modalEditTitle: '<i class="fa-solid fa-edit me-2"></i> काम सुधारित करा',
                    lblSchoolName: 'शाळेचे नाव <span class="text-danger">*</span>',
                    lblAssignedTo: 'नियुक्त केलेले पद <span class="text-danger">*</span>',
                    lblWorkType: 'कामाचा प्रकार <span class="text-danger">*</span>',
                    lblWorkName: 'कामाचे नाव <span class="text-danger">*</span>',
                    lblStagesAndPct: 'टप्पे आणि टक्केवारी <span class="text-danger">*</span>',
                    btnEditAddStage: '<i class="fa-solid fa-plus me-1"></i> टप्पा जोडा',
                    lblEditThStageName: "टप्प्याचे नाव",
                    lblEditThStagePct: "टक्केवारी (%)",
                    lblEditThAction: "कृती",
                    lblEditTotalPct: "एकूण टक्केवारी:",
                    lblEditRemarks: "शेरा",
                    btnEditClose: "बंद करा",
                    btnEditSave: "जतन करा",
                    alertConfirmDeleteTitle: "आपण खरोखर हे काम हटवू इच्छिता?",
                    alertConfirmDeleteText: "हे काम आणि त्याचे सर्व टप्पे कायमचे हटविले जातील!",
                    alertConfirmDeleteBtn: "होय, हटवा!",
                    alertCancelDeleteBtn: "रद्द करा",
                    alertDeleteSuccess: "हटविले!",
                    alertDeleteSuccessText: "काम यशस्वीरित्या हटविले गेले आहे.",
                    alertDeleteError: "त्रुटी!",
                    alertDeleteErrorText: "काम हटवताना त्रुटी आली.",
                    alertEditSuccess: "यशस्वी!",
                    alertEditSuccessText: "काम यशस्वीरित्या सुधारित केले आहे.",
                    alertEditError: "त्रुटी!",
                    alertEditErrorText: "सुधारित करताना त्रुटी आली: ",
                    alertTotalNot100: "सर्व टप्प्यांची एकूण टक्केवारी १००% असणे आवश्यक आहे.",
                    alertRequiredFields: "कृपया सर्व आवश्यक फील्ड भरा.",
<<<<<<< LanguageIconCEOpage
                    // Sidebar
                    sideDashboard: 'CEO डॅशबोर्ड',
                    sideCreateStages: 'टप्पे तयार करा',
                    sideStagesReport: 'टप्प्यांचा अहवाल',
                    sideWorkReport: 'कामाचा अहवाल',
                    sideFundingReport: 'निधी अहवाल',
                    sideCreateUser: 'युझर तयार करा',
                    sideFundUtil: 'निधी वापर तपशील'
=======
                    // Sidebar keys
                    sideDashboard: "CEO डॅशबोर्ड",
                    sideCreateStages: "टप्पे तयार करा",
                    sideStagesReport: "टप्प्यांचा अहवाल",
                    sideWorkReport: "कामाचा अहवाल",
                    sideFundingReport: "निधी अहवाल",
                    sideCreateUser: "युझर तयार करा",
                    sideFundUtil: "निधी वापर तपशील"
>>>>>>> dev
                },
                eng: {
                    navbarHeader: "Stages Report",
                    reportTitle: "Stages Report",
                    searchPlaceholder: "Search work...",
                    btnCreateWork: '<i class="fa-solid fa-plus me-2"></i>Create New Work',
                    btnExportExcel: '<i class="fa-solid fa-file-excel me-2"></i>Export to Excel',
                    btnPrint: '<i class="fa-solid fa-print me-2"></i>Print',
                    lblShowEntries: "Show",
                    lblEntriesCount: "entries",
                    entryInfo: "Showing {start} to {end} of {total} entries",
                    thSr: "Sr. No.",
                    thType: "Work Type",
                    thName: "Work Name",
                    thStages: "Stages",
                    thRemarks: "Remarks",
                    thAction: "Action",
                    btnViewStages: '<i class="fa-solid fa-eye me-1"></i>View',
                    btnViewStagesOnlyText: "View",
                    previous: "< Previous",
                    next: "Next >",
                    loadingText: '<i class="fa-solid fa-spinner fa-spin me-2"></i>Loading data...',
                    noDataText: "No records found.",
                    modalViewTitle: "Stage Details",
                    modalThStageName: "Stage Name",
                    modalThStagePct: "Percentage (%)",
                    modalEditTitle: '<i class="fa-solid fa-edit me-2"></i> Edit Work',
                    lblSchoolName: 'School Name <span class="text-danger">*</span>',
                    lblAssignedTo: 'Assigned To <span class="text-danger">*</span>',
                    lblWorkType: 'Work Type <span class="text-danger">*</span>',
                    lblWorkName: 'Work Name <span class="text-danger">*</span>',
                    lblStagesAndPct: 'Stages & Percentages <span class="text-danger">*</span>',
                    btnEditAddStage: '<i class="fa-solid fa-plus me-1"></i> Add Stage',
                    lblEditThStageName: "Stage Name",
                    lblEditThStagePct: "Percentage (%)",
                    lblEditThAction: "Action",
                    lblEditTotalPct: "Total Percentage:",
                    lblEditRemarks: "Remarks",
                    btnEditClose: "Close",
                    btnEditSave: "Save Changes",
                    alertConfirmDeleteTitle: "Are you sure?",
                    alertConfirmDeleteText: "This work and its stages will be permanently deleted!",
                    alertConfirmDeleteBtn: "Yes, delete it!",
                    alertCancelDeleteBtn: "Cancel",
                    alertDeleteSuccess: "Deleted!",
                    alertDeleteSuccessText: "Work has been deleted successfully.",
                    alertDeleteError: "Error!",
                    alertDeleteErrorText: "Failed to delete work.",
                    alertEditSuccess: "Success!",
                    alertEditSuccessText: "Work updated successfully.",
                    alertEditError: "Error!",
                    alertEditErrorText: "Failed to update work: ",
                    alertTotalNot100: "Total stages percentage must equal exactly 100%.",
                    alertRequiredFields: "Please fill in all required fields.",
<<<<<<< LanguageIconCEOpage
                    // Sidebar
                    sideDashboard: 'CEO Dashboard',
                    sideCreateStages: 'Create Stages',
                    sideStagesReport: 'Stages Report',
                    sideWorkReport: 'Work Report',
                    sideFundingReport: 'Funding Report',
                    sideCreateUser: 'Create User',
                    sideFundUtil: 'Fund Utilization Details'
=======
                    // Sidebar keys
                    sideDashboard: "CEO Dashboard",
                    sideCreateStages: "Create Stages",
                    sideStagesReport: "Stages Report",
                    sideWorkReport: "Work Report",
                    sideFundingReport: "Funding Report",
                    sideCreateUser: "Create User",
                    sideFundUtil: "Fund Utilization Details"
>>>>>>> dev
                }
            };
 
            // Sidebar and Header Setup
            const mobileSidebarToggle = document.getElementById('mobileSidebarToggle');
            const sidebar = document.getElementById('sidebar');
            if (mobileSidebarToggle && sidebar) {
                mobileSidebarToggle.addEventListener('click', function(e) {
                    e.stopPropagation();
                    sidebar.classList.toggle('active');
                });
                document.addEventListener('click', function(e) {
                    if (window.innerWidth <= 991 && sidebar.classList.contains('active')) {
                        if (!sidebar.contains(e.target) && e.target !== mobileSidebarToggle) {
                            sidebar.classList.remove('active');
                        }
                    }
                });
            }
 
            const currentPath = window.location.pathname.split('/').pop() || 'ceo_dashboard.php';
            const sidebarLinks = document.querySelectorAll('#sidebar ul li a');
            sidebarLinks.forEach(link => {
                const linkPath = link.getAttribute('href');
                if (linkPath === currentPath) {
                    link.parentElement.classList.add('active');
                }
            });
 
            // UI Elements to Translate
            const pageMainHeader = document.getElementById('pageMainHeader');
            const reportTitle = document.getElementById('reportTitle');
            const taskSearchInput = document.getElementById('taskSearchInput');
            const btnCreateWorkLink = document.getElementById('btnCreateWorkLink');
            const btnExportExcel = document.getElementById('btnExportExcel');
            const btnPrint = document.getElementById('btnPrint');
            const lblShowEntries = document.getElementById('lblShowEntries');
            const lblEntriesCount = document.getElementById('lblEntriesCount');
            const entryInfoTop = document.getElementById('entryInfoTop');
            const entryInfoBottom = document.getElementById('entryInfoBottom');
            
            // Modal Elements
            const viewStagesModalLabel = document.getElementById('viewStagesModalLabel');
            const modalThStageName = document.getElementById('modalThStageName');
            const modalThStagePct = document.getElementById('modalThStagePct');
            
            const editWorkModalLabel = document.getElementById('editWorkModalLabel');
            const editSchoolNameLabel = document.getElementById('editSchoolNameLabel');
            const editAssignedToLabel = document.getElementById('editAssignedToLabel');
            const editWorkTypeLabel = document.getElementById('editWorkTypeLabel');
            const editWorkNameLabel = document.getElementById('editWorkNameLabel');
            const editStagesLabel = document.getElementById('editStagesLabel');
            const btnEditAddStage = document.getElementById('btnEditAddStage');
            const editStagesThName = document.getElementById('editStagesThName');
            const editStagesThPct = document.getElementById('editStagesThPct');
            const editStagesThAction = document.getElementById('editStagesThAction');
            const editStagesTotalLabel = document.getElementById('editStagesTotalLabel');
            const editRemarksLabel = document.getElementById('editRemarksLabel');
            const btnEditClose = document.getElementById('btnEditClose');
            const btnSubmitEdit = document.getElementById('btnSubmitEdit');
 
            // Apply translations dynamically
            function applyLanguage(lang) {
                currentLang = lang;
<<<<<<< LanguageIconCEOpage
                localStorage.setItem("ceoLang", lang);
                const t = translations[lang];

                // Update button toggle classes
                document.getElementById('langMarBtn').classList.toggle('btn-primary', lang === 'mar');
                document.getElementById('langMarBtn').classList.toggle('btn-outline-primary', lang !== 'mar');
                document.getElementById('langEngBtn').classList.toggle('btn-primary', lang === 'eng');
                document.getElementById('langEngBtn').classList.toggle('btn-outline-primary', lang !== 'eng');

=======
                localStorage.setItem("ceo_task_management_lang", lang);
                localStorage.setItem("ceoLang", lang === "en" ? "eng" : "mar");
                const t = translations[lang];
 
>>>>>>> dev
                pageMainHeader.textContent = t.navbarHeader;
                reportTitle.innerHTML = `${t.reportTitle} <div class="title-underline bg-primary mx-auto mt-2" style="width: 80px; height: 4px; border-radius: 2px;"></div>`;
                taskSearchInput.placeholder = t.searchPlaceholder;
                btnCreateWorkLink.innerHTML = t.btnCreateWork;
                btnExportExcel.innerHTML = t.btnExportExcel;
                btnPrint.innerHTML = t.btnPrint;
                lblShowEntries.textContent = t.lblShowEntries;
                lblEntriesCount.textContent = t.lblEntriesCount;
                
                // Translate sidebar items (if present in this page's translation dict)
                document.querySelectorAll('[data-i18n]').forEach(el => {
                    const key = el.getAttribute('data-i18n');
                    if (t[key]) {
                        el.textContent = t[key];
                    }
                });

                // Translate table headers
                const headers = document.querySelectorAll('#tasksTable th');
                if (headers.length >= 6) {
                    headers[0].innerHTML = `${t.thSr} <i class="fa-solid fa-sort sort-icon ms-1 text-muted" id="sort-sr"></i>`;
                    headers[1].innerHTML = `${t.thType} <i class="fa-solid fa-sort sort-icon ms-1 text-muted" id="sort-type"></i>`;
                    headers[2].innerHTML = `${t.thName} <i class="fa-solid fa-sort sort-icon ms-1 text-muted" id="sort-name"></i>`;
                    headers[3].textContent = t.thStages;
                    headers[4].textContent = t.thRemarks;
                    headers[5].textContent = t.thAction;
                }
                
                // Reapply active sort icon styles
                const activeSortIcon = document.getElementById(`sort-${sortField}`);
                if (activeSortIcon) {
                    activeSortIcon.className = `fa-solid fa-sort-${sortDirection === 'asc' ? 'up' : 'down'} ms-1 text-primary`;
                }
 
                // Modal translations
                viewStagesModalLabel.textContent = t.modalViewTitle;
                modalThStageName.textContent = t.modalThStageName;
                modalThStagePct.textContent = t.modalThStagePct;
                
                editWorkModalLabel.innerHTML = t.modalEditTitle;
                editSchoolNameLabel.innerHTML = t.lblSchoolName;
                editAssignedToLabel.innerHTML = t.lblAssignedTo;
                editWorkTypeLabel.innerHTML = t.lblWorkType;
                editWorkNameLabel.innerHTML = t.lblWorkName;
                editStagesLabel.innerHTML = t.lblStagesAndPct;
                btnEditAddStage.innerHTML = t.btnEditAddStage;
                editStagesThName.textContent = t.lblEditThStageName;
                editStagesThPct.textContent = t.lblEditThStagePct;
                editStagesThAction.textContent = t.lblEditThAction;
                editStagesTotalLabel.textContent = t.lblEditTotalPct;
                editRemarksLabel.textContent = t.lblEditRemarks;
                btnEditClose.textContent = t.btnEditClose;
                btnSubmitEdit.textContent = t.btnEditSave;
 
                renderTable();

                // Translate all data-i18n elements on the page (like sidebar items)
                document.querySelectorAll('[data-i18n]').forEach(el => {
                    const key = el.getAttribute('data-i18n');
                    if (t[key]) {
                        el.textContent = t[key];
                    }
                });

                // Notify sidebar translations helper if available
                if (window.updateSidebarLanguage) {
                    window.updateSidebarLanguage(lang);
                }
            }
<<<<<<< LanguageIconCEOpage

            document.getElementById('langMarBtn').addEventListener('click', function() {
                applyLanguage('mar');
            });
            document.getElementById('langEngBtn').addEventListener('click', function() {
                applyLanguage('eng');
=======
 
            langSelect.value = currentLang;
            langSelect.addEventListener('change', function(e) {
                applyLanguage(e.target.value);
>>>>>>> dev
            });
            
            // Set initial state
            applyLanguage(currentLang);

            // Fetch Master Data for dropdowns
            function loadMasterData() {
                fetch('api_get_work_options.php')
                    .then(res => res.json())
                    .then(data => {
                        if (data.status) {
                            masterWorkTypes = data.work_types;
                            masterWorkNames = data.work_names;
                            
                            // Populate Edit Work Type dropdown
                            const editWorkType = document.getElementById('editWorkType');
                            editWorkType.innerHTML = `<option value="" disabled selected>${translations[currentLang].lblWorkType.split(' ')[0]}</option>`;
                            masterWorkTypes.forEach(type => {
                                const opt = document.createElement('option');
                                opt.value = type.id;
                                opt.textContent = type.work_type_name;
                                editWorkType.appendChild(opt);
                            });
                        }
                    })
                    .catch(err => console.error("Error loading master data:", err));
            }

            document.getElementById('editWorkType').addEventListener('change', function() {
                populateEditWorkNames(this.value);
            });

            function populateEditWorkNames(typeId, selectedNameId = null) {
                const editWorkName = document.getElementById('editWorkName');
                editWorkName.innerHTML = `<option value="" disabled selected>-- Name --</option>`;
                
                const filtered = masterWorkNames.filter(wn => wn.work_type_id == typeId);
                filtered.forEach(wn => {
                    const opt = document.createElement('option');
                    opt.value = wn.id;
                    opt.textContent = wn.work_name;
                    if (selectedNameId && wn.id == selectedNameId) {
                        opt.selected = true;
                    }
                    editWorkName.appendChild(opt);
                });
            }

            // Fetch all works
            function loadWorks() {
                const tbody = document.getElementById('tasksTableBody');
                const t = translations[currentLang];
                
                fetch('api_get_works.php')
                    .then(res => res.json())
                    .then(data => {
                        if (data.status) {
                            allWorks = data.data;
                            filterAndSortWorks();
                        } else {
                            tbody.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-danger">${data.message}</td></tr>`;
                        }
                    })
                    .catch(err => {
                        console.error("Error loading works:", err);
                        tbody.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-danger">Server communication error.</td></tr>`;
                    });
            }

            // Filter and Sort helper
            function filterAndSortWorks() {
                const query = taskSearchInput.value.toLowerCase().trim();
                
                // 1. Filter
                if (query === '') {
                    filteredWorks = [...allWorks];
                } else {
                    filteredWorks = allWorks.filter(w => {
                        const typeMatch = (w.work_type_name || '').toLowerCase().includes(query);
                        const nameMatch = (w.work_name || '').toLowerCase().includes(query);
                        const notesMatch = (w.additional_notes || '').toLowerCase().includes(query);
                        
                        // Search in stages
                        const stagesMatch = w.stages.some(s => (s.name || '').toLowerCase().includes(query));
                        
                        return typeMatch || nameMatch || notesMatch || stagesMatch;
                    });
                }
                
                // 2. Sort
                filteredWorks.sort((a, b) => {
                    let valA = a[sortField];
                    let valB = b[sortField];
                    
                    if (sortField === 'sr') {
                        // SR is ID sorting
                        valA = a.id;
                        valB = b.id;
                    } else if (sortField === 'type') {
                        valA = (a.work_type_name || '').toLowerCase();
                        valB = (b.work_type_name || '').toLowerCase();
                    } else if (sortField === 'name') {
                        valA = (a.work_name || '').toLowerCase();
                        valB = (b.work_name || '').toLowerCase();
                    }
                    
                    if (valA < valB) return sortDirection === 'asc' ? -1 : 1;
                    if (valA > valB) return sortDirection === 'asc' ? 1 : -1;
                    return 0;
                });
                
                currentPage = 1; // Reset to page 1 on search or sort change
                renderTable();
            }

            // Render table DOM
            function renderTable() {
                const tbody = document.getElementById('tasksTableBody');
                const t = translations[currentLang];
                
                if (filteredWorks.length === 0) {
                    tbody.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-muted">${t.noDataText}</td></tr>`;
                    updatePaginationInfo(0, 0, 0);
                    return;
                }
                
                // Pagination math
                const totalEntries = filteredWorks.length;
                const totalPages = Math.ceil(totalEntries / pageSize);
                
                if (currentPage > totalPages) currentPage = totalPages;
                if (currentPage < 1) currentPage = 1;
                
                const startIndex = (currentPage - 1) * pageSize;
                const endIndex = Math.min(startIndex + pageSize, totalEntries);
                
                const pageItems = filteredWorks.slice(startIndex, endIndex);
                
                tbody.innerHTML = '';
                pageItems.forEach((work, index) => {
                    const displayIndex = startIndex + index + 1;
                    const tr = document.createElement('tr');
                    
                    // View Button
                    const viewBtn = `<button class="btn btn-view-stages btn-sm py-1 px-3 d-flex align-items-center justify-content-center mx-auto" data-work-index="${allWorks.findIndex(w => w.id === work.id)}">
                                        <i class="fa-solid fa-eye me-1"></i> ${t.btnViewStagesOnlyText}
                                     </button>`;
                                     
                    // Action Buttons
                    const actionBtns = `<div class="d-flex align-items-center justify-content-center gap-2">
                                            <button class="btn btn-action-circle btn-edit" data-id="${work.id}" title="Edit">
                                                <i class="fa-solid fa-pencil"></i>
                                            </button>
                                            <button class="btn btn-action-circle btn-delete" data-id="${work.id}" title="Delete">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                         </div>`;
                    
                    tr.innerHTML = `
                        <td class="text-center fw-semibold">${displayIndex}</td>
                        <td><span class="badge bg-light text-dark border px-2 py-1">${work.work_type_name || ''}</span></td>
                        <td class="fw-medium" style="color: #2d064d;">${work.work_name || ''}</td>
                        <td class="text-center">${viewBtn}</td>
                        <td class="text-muted small">${work.additional_notes || '-'}</td>
                        <td class="text-center d-print-none">${actionBtns}</td>
                    `;
                    tbody.appendChild(tr);
                });
                
                updatePaginationInfo(startIndex + 1, endIndex, totalEntries);
                renderPaginationButtons(totalPages);
                attachTableListeners();
            }

            // Pagination info texts
            function updatePaginationInfo(start, end, total) {
                const t = translations[currentLang];
                let text = t.entryInfo.replace('{start}', start).replace('{end}', end).replace('{total}', total);
                if (total === 0) {
                    text = t.entryInfo.replace('{start}', 0).replace('{end}', 0).replace('{total}', 0);
                }
                entryInfoTop.textContent = text;
                entryInfoBottom.textContent = text;
            }

            // Render pagination buttons
            function renderPaginationButtons(totalPages) {
                const navUl = document.querySelector('#paginationNav ul');
                const t = translations[currentLang];
                navUl.innerHTML = '';
                
                if (totalPages <= 1) return;
                
                // Previous button
                const prevLi = document.createElement('li');
                prevLi.className = `page-item ${currentPage === 1 ? 'disabled' : ''}`;
                prevLi.innerHTML = `<button class="page-link" type="button">${t.previous}</button>`;
                prevLi.addEventListener('click', () => {
                    if (currentPage > 1) {
                        currentPage--;
                        renderTable();
                    }
                });
                navUl.appendChild(prevLi);
                
                // Page numbers
                for (let i = 1; i <= totalPages; i++) {
                    const li = document.createElement('li');
                    li.className = `page-item ${currentPage === i ? 'active' : ''}`;
                    li.innerHTML = `<button class="page-link" type="button">${i}</button>`;
                    li.addEventListener('click', () => {
                        currentPage = i;
                        renderTable();
                    });
                    navUl.appendChild(li);
                }
                
                // Next button
                const nextLi = document.createElement('li');
                nextLi.className = `page-item ${currentPage === totalPages ? 'disabled' : ''}`;
                nextLi.innerHTML = `<button class="page-link" type="button">${t.next}</button>`;
                nextLi.addEventListener('click', () => {
                    if (currentPage < totalPages) {
                        currentPage++;
                        renderTable();
                    }
                });
                navUl.appendChild(nextLi);
            }

            // Bind listeners inside dynamic table rows
            function attachTableListeners() {
                // View button click
                document.querySelectorAll('.btn-view-stages').forEach(btn => {
                    btn.addEventListener('click', function() {
                        const idx = parseInt(this.getAttribute('data-work-index'));
                        const work = allWorks[idx];
                        if (work) {
                            document.getElementById('viewWorkName').textContent = work.work_name;
                            const stBody = document.getElementById('viewStagesTableBody');
                            stBody.innerHTML = '';
                            
                            if (work.stages.length === 0) {
                                stBody.innerHTML = `<tr><td colspan="2" class="text-center py-3 text-muted">No stages configured.</td></tr>`;
                            } else {
                                work.stages.forEach(s => {
                                    const tr = document.createElement('tr');
                                    tr.innerHTML = `
                                        <td>${s.name}</td>
                                        <td class="text-center fw-bold text-primary">${s.percentage}%</td>
                                    `;
                                    stBody.appendChild(tr);
                                });
                            }
                            
                            const viewModal = new bootstrap.Modal(document.getElementById('viewStagesModal'));
                            viewModal.show();
                        }
                    });
                });

                // Delete button click
                document.querySelectorAll('.btn-delete').forEach(btn => {
                    btn.addEventListener('click', function() {
                        const workId = parseInt(this.getAttribute('data-id'));
                        const t = translations[currentLang];
                        
                        Swal.fire({
                            title: t.alertConfirmDeleteTitle,
                            text: t.alertConfirmDeleteText,
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#d33',
                            cancelButtonColor: '#3085d6',
                            confirmButtonText: t.alertConfirmDeleteBtn,
                            cancelButtonText: t.alertCancelDeleteBtn
                        }).then((result) => {
                            if (result.isConfirmed) {
                                fetch('api_delete_work.php', {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/json' },
                                    body: JSON.stringify({ work_id: workId })
                                })
                                .then(res => res.json())
                                .then(data => {
                                    if (data.status) {
                                        Swal.fire(
                                            t.alertDeleteSuccess,
                                            t.alertDeleteSuccessText,
                                            'success'
                                        );
                                        loadWorks(); // Refresh table
                                    } else {
                                        Swal.fire(
                                            t.alertDeleteError,
                                            data.message || t.alertDeleteErrorText,
                                            'error'
                                        );
                                    }
                                })
                                .catch(err => {
                                    console.error("Deletion error:", err);
                                    Swal.fire(t.alertDeleteError, t.alertDeleteErrorText, 'error');
                                });
                            }
                        });
                    });
                });

                // Edit button click
                document.querySelectorAll('.btn-edit').forEach(btn => {
                    btn.addEventListener('click', function() {
                        const workId = parseInt(this.getAttribute('data-id'));
                        const work = allWorks.find(w => w.id === workId);
                        
                        if (work) {
                            // Populate fields
                            document.getElementById('editWorkId').value = work.id;
                            document.getElementById('editSchoolName').value = work.school_name || 'ZP School Panhala';
                            document.getElementById('editAssignedTo').value = work.assigned_to || 'Headmaster';
                            document.getElementById('editWorkType').value = work.work_type_id;
                            
                            populateEditWorkNames(work.work_type_id, work.work_name_id);
                            document.getElementById('editRemarks').value = work.additional_notes || '';
                            
                            // Load stages
                            const editStBody = document.getElementById('editStagesTableBody');
                            editStBody.innerHTML = '';
                            
                            if (work.stages.length === 0) {
                                addEditStageRow("", "");
                            } else {
                                work.stages.forEach(s => {
                                    addEditStageRow(s.name, s.percentage);
                                });
                            }
                            
                            calculateEditTotalPercentage();
                            
                            const editModal = new bootstrap.Modal(document.getElementById('editWorkModal'));
                            editModal.show();
                        }
                    });
                });
            }

            // Edit Stage Table Helpers
            function addEditStageRow(name = "", pct = "") {
                const tbody = document.getElementById('editStagesTableBody');
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>
                        <input type="text" class="form-control form-control-sm edit-stage-name" value="${name}" placeholder="e.g. Planning" required>
                    </td>
                    <td>
                        <input type="number" class="form-control form-control-sm edit-stage-percentage" value="${pct}" placeholder="0 - 100" min="0.1" max="100" step="0.1" required>
                    </td>
                    <td class="text-center">
                        <button type="button" class="btn btn-sm btn-outline-danger btn-remove-edit-stage" style="padding: 2px 8px;">
                            <i class="fa-solid fa-trash-can"></i>
                        </button>
                    </td>
                `;
                tbody.appendChild(tr);
                
                // Add listeners
                tr.querySelector('.edit-stage-percentage').addEventListener('input', calculateEditTotalPercentage);
                tr.querySelector('.btn-remove-edit-stage').addEventListener('click', function() {
                    tr.remove();
                    calculateEditTotalPercentage();
                });
            }

            document.getElementById('btnEditAddStage').addEventListener('click', function() {
                addEditStageRow("", "");
            });

            function calculateEditTotalPercentage() {
                const inputs = document.querySelectorAll('.edit-stage-percentage');
                let total = 0;
                inputs.forEach(input => {
                    const val = parseFloat(input.value);
                    if (!isNaN(val)) total += val;
                });
                
                const display = document.getElementById('editTotalPercentageDisplay');
                display.textContent = total.toFixed(2) + "%";
                
                if (Math.abs(total - 100) > 0.01) {
                    display.className = "fw-bold fs-5 text-danger";
                } else {
                    display.className = "fw-bold fs-5 text-success";
                }
                return total;
            }

            // Handle Edit Form Submission
            document.getElementById('editWorkForm').addEventListener('submit', function(e) {
                e.preventDefault();
                const t = translations[currentLang];
                
                const workId = parseInt(document.getElementById('editWorkId').value);
                const schoolName = document.getElementById('editSchoolName').value;
                const assignedTo = document.getElementById('editAssignedTo').value;
                const workTypeId = parseInt(document.getElementById('editWorkType').value);
                const workNameId = parseInt(document.getElementById('editWorkName').value);
                const remarks = document.getElementById('editRemarks').value.trim();
                
                const stageRows = document.querySelectorAll('#editStagesTableBody tr');
                if (stageRows.length === 0) {
                    Swal.fire(t.alertDeleteError, "At least one stage is required.", 'error');
                    return;
                }
                
                const stages = [];
                let totalPct = 0;
                let valid = true;
                
                stageRows.forEach(row => {
                    const name = row.querySelector('.edit-stage-name').value.trim();
                    const pct = parseFloat(row.querySelector('.edit-stage-percentage').value);
                    
                    if (!name || isNaN(pct) || pct <= 0) {
                        valid = false;
                    }
                    totalPct += pct;
                    stages.push({ name: name, percentage: pct });
                });
                
                if (!valid) {
                    Swal.fire(t.alertDeleteError, t.alertRequiredFields, 'error');
                    return;
                }
                
                if (Math.abs(totalPct - 100) > 0.01) {
                    Swal.fire(t.alertDeleteError, t.alertTotalNot100, 'error');
                    return;
                }
                
                btnSubmitEdit.disabled = true;
                btnSubmitEdit.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i>Loading...';
                
                const payload = {
                    work_id: workId,
                    school_name: schoolName,
                    assigned_to: assignedTo,
                    work_type_id: workTypeId,
                    work_name_id: workNameId,
                    additional_notes: remarks,
                    stages: stages
                };
                
                fetch('api_update_work.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                })
                .then(res => res.json())
                .then(data => {
                    btnSubmitEdit.disabled = false;
                    btnSubmitEdit.innerHTML = t.btnEditSave;
                    
                    if (data.status) {
                        // Close modal
                        const modalEl = document.getElementById('editWorkModal');
                        const modal = bootstrap.Modal.getInstance(modalEl);
                        if (modal) modal.hide();
                        
                        Swal.fire(
                            t.alertEditSuccess,
                            t.alertEditSuccessText,
                            'success'
                        );
                        loadWorks(); // Reload table
                    } else {
                        Swal.fire(
                            t.alertDeleteError,
                            t.alertEditErrorText + data.message,
                            'error'
                        );
                    }
                })
                .catch(err => {
                    btnSubmitEdit.disabled = false;
                    btnSubmitEdit.innerHTML = t.btnEditSave;
                    console.error("Update error:", err);
                    Swal.fire(t.alertDeleteError, t.alertEditErrorText + "Server connection lost.", 'error');
                });
            });

            // Sorting click handler
            document.querySelectorAll('th.sortable').forEach(th => {
                th.addEventListener('click', function() {
                    const field = this.getAttribute('data-sort');
                    
                    if (sortField === field) {
                        sortDirection = sortDirection === 'asc' ? 'desc' : 'asc';
                    } else {
                        sortField = field;
                        sortDirection = 'asc';
                    }
                    
                    // Reset all header icons
                    document.querySelectorAll('.sort-icon').forEach(icon => {
                        icon.className = 'fa-solid fa-sort sort-icon ms-1 text-muted';
                    });
                    
                    // Apply class to current active header icon
                    const icon = document.getElementById(`sort-${field}`);
                    if (icon) {
                        icon.className = `fa-solid fa-sort-${sortDirection === 'asc' ? 'up' : 'down'} ms-1 text-primary`;
                    }
                    
                    filterAndSortWorks();
                });
            });

            // Pagination Size Dropdown
            document.getElementById('entriesSelect').addEventListener('change', function() {
                pageSize = parseInt(this.value);
                currentPage = 1;
                renderTable();
            });

            // Search Bar Input listener
            taskSearchInput.addEventListener('input', filterAndSortWorks);

            // Export to Excel / CSV
            document.getElementById('btnExportExcel').addEventListener('click', function() {
                const t = translations[currentLang];
                if (filteredWorks.length === 0) return;
                
                // CSV headers
                let csvContent = "\uFEFF"; // UTF-8 BOM
                csvContent += `${t.thSr},${t.thType},${t.thName},${t.thRemarks},Stages Summary\n`;
                
                filteredWorks.forEach((work, index) => {
                    const sr = index + 1;
                    const type = (work.work_type_name || '').replace(/"/g, '""');
                    const name = (work.work_name || '').replace(/"/g, '""');
                    const remarks = (work.additional_notes || '').replace(/"/g, '""');
                    
                    // Stage string
                    const stagesStr = work.stages.map(s => `${s.name} (${s.percentage}%)`).join(' | ').replace(/"/g, '""');
                    
                    csvContent += `"${sr}","${type}","${name}","${remarks}","${stagesStr}"\n`;
                });
                
                const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
                const url = URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.setAttribute('href', url);
                link.setAttribute('download', `${currentLang === 'mr' ? 'टप्प्यांचा_अहवाल' : 'stages_report'}.csv`);
                link.style.visibility = 'hidden';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            });

            // Print Page
            document.getElementById('btnPrint').addEventListener('click', function() {
                window.print();
            });

            // Initialize Page
            loadMasterData();
            loadWorks();
            applyLanguage(currentLang);
        });
    </script>
</body>
</html>
