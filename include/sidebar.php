<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$role = $_SESSION['role'] ?? '';
$sessionUsername = $_SESSION['username'] ?? '';
$userFullName = '';
$userRole = '';
$userSchoolName = '';

// Fetch user name and role from database
if (!empty($sessionUsername)) {
    require_once __DIR__ . '/dbConfig.php';
    $stmt = $conn->prepare('SELECT name, role, school_name FROM users WHERE username = ? LIMIT 1');
    if ($stmt) {
        $stmt->bind_param('s', $sessionUsername);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result && $row = $result->fetch_assoc()) {
            $userFullName = $row['name'];
            $userRole = $row['role'];
            $userSchoolName = $row['school_name'] ?? '';
            $role = strtoupper($userRole); // ensure sidebar menus use the DB role
        }
        $stmt->close();
    }
}

// Fallback if not found
if (empty($userFullName)) {
    $userFullName = $sessionUsername ?: 'User';
}
if (empty($userRole)) {
    $userRole = $role ?: 'Guest';
}

// Dynamic routing prefix
$current_dir = basename(getcwd());
if ($current_dir === 'Dashboard') {
    $dashboard_prefix = "";
    $root_prefix = "../";
} else {
    $dashboard_prefix = "Dashboard/";
    $root_prefix = "";
}
?>
<!-- Sidebar Navigation -->
<nav id="sidebar">
    <div class="sidebar-header">
        <h4 class="mb-0 text-white font-weight-bold">
            <i class="fa-solid fa-graduation-cap me-2 text-primary"></i>
            Samruddha Shala
        </h4>
        <small class="text-muted text-uppercase font-weight-bold" style="font-size: 0.7rem; letter-spacing: 1px;">
            E-Portal System
        </small>
    </div>

    <!-- CEO Specific Sidebar Role -->
    <ul class="list-unstyled components">

<?php if($role == 'CEO') { ?>

    <li><a href="ceo_dashboard.php"><i class="fa-solid fa-gauge"></i><span data-i18n="sideDashboard">CEO Dashboard</span></a></li>
    <li><a href="ceo_create_work.php"><i class="fa-solid fa-circle-plus"></i><span data-i18n="sideCreateStages">Create Stages</span></a></li>
    <li><a href="ceo_task_management.php"><i class="fa-solid fa-list-check"></i><span data-i18n="sideStagesReport">Stages Report</span></a></li>
    <li><a href="work_report.php"><i class="fa-solid fa-file-lines"></i><span data-i18n="sideWorkReport">Work Report</span></a></li>
    <li><a href="hm_fund_report.php"><i class="fa-solid fa-indian-rupee-sign"></i><span data-i18n="sideFundUtil">Fund Details</span></a></li>
    <li><a href="create_user.php"><i class="fa-solid fa-user-plus"></i><span data-i18n="sideCreateUser">Create User</span></a></li>
<?php } elseif($role == 'SACHIV') { ?>  

    <li><a href="sachiv_dashboard.php"><i class="fa-solid fa-gauge"></i> Dashboard</a></li>
    <li><a href="sachiv_work_master.php"><i class="fa-solid fa-list"></i> Sachiv Work Master</a></li>
    <li><a href="hm_fund_report.php"><i class="fa-solid fa-coins"></i> Financial Master</a></li>
    <!-- <li><a href="#" onclick="showMaintenanceModal(event)"><i class="fa-solid fa-screwdriver-wrench"></i> Utility Master</a></li> -->

<?php } elseif($role == 'HM') { ?>

    <li><a href="hm_dashboard.php"><i class="fa-solid fa-gauge"></i> <span data-i18n="sideHmDashboard">Dashboard</span></a></li>
    <li><a href="hm_update_work_progress.php"><i class="fa-solid fa-chart-line"></i> <span data-i18n="sideHmStageProgress">Stage Progress Update</span></a></li>
    <li><a href="hm_workmaster.php"><i class="fa-solid fa-list-check"></i> <span data-i18n="sideHmWorkMaster">HM Work Master</span></a></li>
    <li><a href="hm_fund_details.php"><i class="fa-solid fa-indian-rupee-sign"></i> <span data-i18n="sideHmFundDetails">Fund Details</span></a></li>
    <li><a href="hm_fund_report.php"><i class="fa-solid fa-file-invoice-dollar"></i> <span data-i18n="sideHmFundReport">Fund Report</span></a></li>
    <li><a href="hm_notification.php"><i class="fa-solid fa-bell"></i> <span data-i18n="sideHmNotifications">Notifications</span></a></li>

<?php } ?>

</ul>

    <!-- Footer Profile Area -->
    <div class="sidebar-footer d-flex flex-column align-items-center" style="padding-bottom: 20px;">
        <div class="user-profile mb-3 d-flex flex-column align-items-center w-100">
            <div class="rounded-circle bg-white d-flex justify-content-center align-items-center mb-2 shadow-sm" style="width: 48px; height: 48px; color: #6a1b9a;">
                <i class="fa-solid fa-user-tie fs-4"></i>
            </div>
            <p class="mb-1 text-white fw-bold text-center" style="font-size: 1.05rem; text-shadow: 0 2px 4px rgba(0,0,0,0.2);"><?php echo htmlspecialchars($userFullName); ?></p>
            <span class="badge bg-white text-dark fw-bold shadow-sm" style="letter-spacing: 0.5px; font-size: 0.75rem; padding: 5px 10px; border-radius: 12px;"><?php echo htmlspecialchars($userRole); ?></span>
            <?php if (!empty($userSchoolName)): ?>
                <div class="mt-2 text-center text-white" style="font-size: 0.8rem; font-weight: 500; opacity: 0.95; line-height: 1.3; max-width: 90%; word-break: break-word; background: rgba(255,255,255,0.15); padding: 4px 8px; border-radius: 8px;">
                    <i class="fa-solid fa-school me-1" style="font-size: 10px;"></i><?php echo htmlspecialchars($userSchoolName); ?>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="logout-wrapper w-100 p-0 m-0">
            <a href="#" class="logout-btn" onclick="confirmLogout(event)">
                <i class="fas fa-sign-out-alt me-2"></i> <span data-i18n="sideLogout">Logout</span>
            </a>
        </div>
    </div>
</nav>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'HM'): ?>
<script src="<?php echo $root_prefix; ?>js/hm_translation.js"></script>
<?php endif; ?>

<script>
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    if (sidebar) {
        sidebar.classList.toggle('active');
    }
}

function confirmLogout(event) {
    event.preventDefault();
    const lang = localStorage.getItem('hmLang') || 'eng';

    Swal.fire({
        title: lang === 'mar' ? 'तुम्हाला बाहेर पडायचे आहे का?' : 'Do you want to logout?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: lang === 'mar' ? 'होय' : 'Yes',
        cancelButtonText: lang === 'mar' ? 'नाही' : 'No',
        confirmButtonColor: '#28a745',
        cancelButtonColor: '#dc3545'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = '<?php echo $root_prefix; ?>logout.php';
        }
    });
}

function showWorkInProgress(event, moduleName) {
    event.preventDefault();
    const titleText = moduleName ? `${moduleName} Under Development` : 'Work Under Progress';
    const textMsg = moduleName ? `The ${moduleName} module is currently under development.` : 'This feature is currently under development.';
    Swal.fire({
        title: titleText,
        text: textMsg,
        icon: 'info',
        confirmButtonText: 'OK',
        confirmButtonColor: '#0b63b7'
    });
}

document.addEventListener("DOMContentLoaded", function() {
    const currentLocation = window.location.pathname.split("/").pop();
    const sidebarLinks = document.querySelectorAll("#sidebar .components li a");
    sidebarLinks.forEach(function(link) {
        const href = link.getAttribute("href");
        if(href && href !== '#' && currentLocation.includes(href)) {
            link.parentElement.classList.add("active");
        }
    });

    // Translate sidebar items if ceoLang exists or default to mar
    const ceoLang = localStorage.getItem('ceoLang') || 'mar';
    const sidebarTranslations = {
        mar: {
            sideDashboard: 'CEO डॅशबोर्ड',
            sideCreateStages: 'टप्पे तयार करा',
            sideStagesReport: 'टप्प्यांचा अहवाल',
            sideWorkReport: 'कामाचा अहवाल',
            sideFundingReport: 'निधी अहवाल',
            sideCreateUser: 'युझर तयार करा',
            sideFundUtil: 'निधी वापर तपशील'
        },
        eng: {
            sideDashboard: 'CEO Dashboard',
            sideCreateStages: 'Create Stages',
            sideStagesReport: 'Stages Report',
            sideWorkReport: 'Work Report',
            sideFundingReport: 'Funding Report',
            sideCreateUser: 'Create User',
            sideFundUtil: 'Fund Utilization Details'
        }
    };
    
    const translateSidebar = (lang) => {
        let normalizedLang = lang;
        if (lang === 'mr') normalizedLang = 'mar';
        if (lang === 'en') normalizedLang = 'eng';
        const t = sidebarTranslations[normalizedLang] || sidebarTranslations['mar'];
        document.querySelectorAll('#sidebar [data-i18n]').forEach(el => {
            const key = el.getAttribute('data-i18n');
            if (t[key]) {
                el.textContent = t[key];
            }
        });
    };

    translateSidebar(ceoLang);

    // Expose a global helper so individual pages can trigger sidebar translation updates in real time
    window.updateSidebarLanguage = function(lang) {
        translateSidebar(lang);
    };
});

function showMaintenanceModal(event) {
    event.preventDefault();
    Swal.fire({
        html: `
            <div style="text-align: center; padding: 10px 0;">
                <img src="../images/maintenance_boy.png?v=2" alt="Maintenance Boy" style="width: 250px; margin-bottom: 20px; border-radius: 15px;">
                <h2 style="color: #1e293b; font-weight: 800; margin-bottom: 15px; font-family: 'Outfit', sans-serif;">
                    We're Under <span style="color: #2563eb;">Maintenance!</span>
                </h2>
                <p style="color: #475569; font-size: 1.05rem; line-height: 1.5; margin-bottom: 30px;">
                    We're currently working on making things better.<br>
                    Please check back again soon!
                </p>
                <div style="background-color: #f0f4ff; color: #1e3a8a; padding: 12px 25px; border-radius: 50px; display: inline-block; font-weight: 600; font-size: 0.95rem;">
                    <i class="fa-regular fa-face-smile text-primary me-2"></i> 
                    Thank you for your patience and support! 
                    <i class="fa-solid fa-heart text-primary ms-1"></i>
                </div>
            </div>
        `,
        showConfirmButton: false,
        showCloseButton: true,
        width: '550px',
        padding: '2em',
        background: '#fff',
        backdrop: `
            rgba(0,0,0,0.4)
            backdrop-filter: blur(8px)
            left top
            no-repeat
        `,
        customClass: {
            popup: 'rounded-4 shadow-lg border-0'
        }
    });
}
</script>

<!-- Google Translate Widget (Hidden) for Sitewide Translation -->
<style>
    body { top: 0 !important; }
    .skiptranslate iframe, .skiptranslate { display: none !important; }
    #goog-gt-tt { display: none !important; }
</style>
<div id="google_translate_element" style="display:none;"></div>
<script type="text/javascript">
function googleTranslateElementInit() {
    new google.translate.TranslateElement({pageLanguage: 'en', includedLanguages: 'mr,en', autoDisplay: false}, 'google_translate_element');
    
    // Check initial state after widget load
    setTimeout(function() {
        const currentLang = localStorage.getItem('site_lang') || 'en';
        if(currentLang === 'mr') {
            doGTranslate('en|mr');
        } else if (currentLang === 'en' && document.cookie.indexOf('googtrans=/en/mr') !== -1) {
            doGTranslate('mr|en');
        }
    }, 1000);
}

function doGTranslate(lang_pair) {
    if(lang_pair.value) lang_pair = lang_pair.value;
    if(lang_pair == '') return;
    var lang = lang_pair.split('|')[1];
    var teCombo;
    var sel = document.getElementsByTagName('select');
    for(var i=0; i<sel.length; i++) {
        if(sel[i].className.indexOf('goog-te-combo') != -1) {
            teCombo = sel[i];
            break;
        }
    }
    if(document.getElementById('google_translate_element') == null || document.getElementById('google_translate_element').innerHTML.length == 0 || typeof teCombo === 'undefined' || teCombo.innerHTML.length == 0) {
        setTimeout(function(){ doGTranslate(lang_pair) }, 500);
    } else {
        teCombo.value = lang;
        if(document.createEvent) {
            var e = document.createEvent('HTMLEvents');
            e.initEvent('change', true, true);
            teCombo.dispatchEvent(e);
        } else {
            var e = document.createEventObject();
            teCombo.fireEvent('onchange', e);
        }
    }
}
</script>
<script type="text/javascript" src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>
