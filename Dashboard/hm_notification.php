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

// Get HM's assigned taluka and school
$userQuery = "SELECT taluka, school_name FROM users WHERE id = '$hm_id'";
$userRes = mysqli_query($conn, $userQuery);
$userData = mysqli_fetch_assoc($userRes) ?: [];
$hmTaluka = $userData['taluka'] ?? '';
$hmSchool = $userData['school_name'] ?? '';

// Fetch filtered notifications
$notifWhere = "";
if ($hmTaluka !== '' && $hmSchool !== '') {
    $notifWhere = " WHERE taluka_name = '" . mysqli_real_escape_string($conn, $hmTaluka) . "' AND school_name = '" . mysqli_real_escape_string($conn, $hmSchool) . "'";
}
$query = "SELECT * FROM reminder_blocker $notifWhere ORDER BY created_date DESC";
$stmt = $conn->prepare($query);
$notifications = [];
if($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
    while($row = $result->fetch_assoc()){
        $notifications[] = $row;
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Samruddha Shala E-Portal - Notifications</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- SweetAlert -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- CSS -->
    <link href="../css/sidebar.css" rel="stylesheet">
    <link href="css/hm_dashboard.css?v=2.1.0" rel="stylesheet">

    <style>
        .page-title-line {
            display: block;
            font-weight: 800;
            color: #1e293b;
            font-size: 1.8rem;
            padding-bottom: 12px;
            margin-bottom: 1.5rem;
            position: relative;
        }
        .page-title-line::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background: linear-gradient(135deg, #6420a5 0%, #efbc4d 100%);
            border-radius: 3px;
        }
        
        .notif-container {
            width: 100%;
        }

        .notif-card {
            background-color: #ffffff;
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.04);
            border: 1px solid #f1f5f9;
            border-left: 5px solid #cbd5e1;
            position: relative;
        }
        .notif-card.reminder {
            border-left-color: #f97316; /* Orange */
        }
        .notif-card.blocker {
            border-left-color: #ef4444; /* Red */
        }
        
        .notif-icon-wrapper {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            margin-right: 20px;
            flex-shrink: 0;
        }
        
        .notif-card.reminder .notif-icon-wrapper {
            background-color: #ffedd5;
            color: #f97316;
        }
        
        .notif-card.blocker .notif-icon-wrapper {
            background-color: #fee2e2;
            color: #ef4444;
        }
        
        .notif-type {
            font-size: 14px;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 2px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .notif-meta {
            font-size: 13px;
            color: #64748b;
        }
        .notif-location {
            font-size: 13px;
            color: #3b82f6;
            margin-top: 10px;
            font-weight: 500;
            display: flex;
            align-items: center;
        }
        .notif-title {
            font-size: 20px;
            font-weight: 700;
            color: #1e293b;
            margin-top: 12px;
            margin-bottom: 8px;
        }
        .notif-body {
            font-size: 15px;
            color: #475569;
            margin-bottom: 0;
            line-height: 1.6;
        }
        .divider {
            height: 1px;
            background-color: #e2e8f0;
            margin: 20px 0;
        }
        
        .reply-box {
            background: #f8fafc;
            padding: 16px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            margin-top: 15px;
        }
        .reply-box h6 {
            font-size: 13px;
            font-weight: 700;
            color: #334155;
            margin-bottom: 6px;
        }
        .reply-box p {
            font-size: 14px;
            color: #475569;
            margin: 0;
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
                    <h4 class="mb-0 fw-bold" data-i18n="ntTitle">Notifications</h4>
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
                <div class="pt-1 pb-4 px-4 flex-grow-1 d-flex flex-column text-center">
                    
                    <div class="notif-container mt-4 text-start">
                        <?php if(empty($notifications)): ?>
                            <div class="alert alert-light text-center p-5 shadow-sm rounded-4" style="border: 1px dashed #cbd5e1;">
                                <i class="fa-regular fa-bell-slash text-muted" style="font-size: 40px;"></i>
                                <h5 class="mt-3 fw-bold text-secondary" data-i18n="ntNoNotifTitle">No Notifications</h5>
                                <p class="text-muted mb-0" data-i18n="ntNoNotifDesc">You don't have any reminders or blockers right now.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach($notifications as $notif): 
                                $isBlocker = strtoupper($notif['type']) === 'BLOCKER';
                                $cardClass = $isBlocker ? 'blocker' : 'reminder';
                                $iconClass = $isBlocker ? 'fa-triangle-exclamation' : 'fa-bell';
                            ?>
                                <div class="notif-card <?php echo $cardClass; ?>">
                                    <div class="d-flex">
                                        <div class="notif-icon-wrapper">
                                            <i class="fa-solid <?php echo $iconClass; ?>"></i>
                                        </div>
                                        <div class="flex-grow-1">
                                            <div class="notif-type"><?php echo htmlspecialchars($notif['type']); ?></div>
                                            <div class="notif-meta">
                                                <?php echo date('F j, Y, g:i:s A', strtotime($notif['created_date'])); ?>
                                            </div>
                                            
                                            <div class="notif-location">
                                                <i class="fa-solid fa-location-dot me-2"></i>
                                                <?php echo htmlspecialchars($notif['taluka_name'] . ' | ' . $notif['school_name']); ?>
                                            </div>
                                            
                                            <div class="notif-title">
                                                <?php echo htmlspecialchars($notif['work_name']); ?>
                                            </div>
                                            
                                            <div class="notif-body">
                                                <?php echo nl2br(htmlspecialchars($notif['message'])); ?>
                                            </div>
                                            
                                            <?php if($isBlocker): ?>
                                                <div class="divider"></div>
                                                
                                                <?php if(!empty($notif['hm_reply'])): ?>
                                                    <div class="reply-box">
                                                        <h6><i class="fa-solid fa-reply me-2 text-primary"></i> <span data-i18n="ntResponse">Your Response:</span></h6>
                                                        <p><?php echo nl2br(htmlspecialchars($notif['hm_reply'])); ?></p>
                                                    </div>
                                                <?php else: ?>
                                                    <button class="btn btn-outline-danger btn-sm rounded-pill px-3 mt-2 fw-semibold" onclick="openReplyModal(<?php echo $notif['id']; ?>)">
                                                        <i class="fa-solid fa-reply me-1"></i> <span data-i18n="ntAddComment">Add Comment / Resolve</span>
                                                    </button>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                            
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                </div>
            </div> <!-- End container-fluid -->
        </div> <!-- End hm-main-content -->

        <div class="hm-fixed-footer">
            <?php include '../include/website_footer.php'; ?>
        </div>
    </div>
</div>

<!-- Modal for Blocker Reply -->
<div class="modal fade" id="replyModal" tabindex="-1" aria-labelledby="replyModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title" id="replyModalLabel" data-i18n="ntReplyTitle"><i class="fa-solid fa-comment-dots me-2"></i> Reply to Blocker</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="replyForm">
          <div class="modal-body">
            <input type="hidden" id="notif_id" name="notif_id">
            <div class="mb-3">
                <label for="hm_reply" class="form-label fw-bold" data-i18n="ntYourComment">Your Comment / Update</label>
                <textarea class="form-control" id="hm_reply" name="hm_reply" rows="4" required placeholder="Type your response here..." data-i18n="ntPlaceholderComment"></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-light" data-bs-dismiss="modal" data-i18n="btnCancel">Cancel</button>
            <button type="submit" class="btn btn-danger" data-i18n="ntSubmitResponse">Submit Response</button>
          </div>
      </form>
    </div>
  </div>
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    function openReplyModal(id) {
        $('#notif_id').val(id);
        $('#hm_reply').val('');
        var replyModal = new bootstrap.Modal(document.getElementById('replyModal'));
        replyModal.show();
    }
    
    $('#replyForm').submit(function(e) {
        e.preventDefault();
        var formData = $(this).serialize();
        
        $.ajax({
            url: 'hm_notification_db.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                const lang = localStorage.getItem('hmLang') || 'eng';
                if(response.status == 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: lang === 'mar' ? 'यशस्वी!' : 'Success!',
                        text: lang === 'mar' ? 'प्रतिसाद यशस्वीरित्या जतन करण्यात आला आहे.' : response.message,
                        confirmButtonText: 'OK'
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire(lang === 'mar' ? 'त्रुटी' : 'Error', response.message, 'error');
                }
            },
            error: function() {
                const lang = localStorage.getItem('hmLang') || 'eng';
                Swal.fire(lang === 'mar' ? 'त्रुटी' : 'Error', lang === 'mar' ? 'काहीतरी चुकीचे घडले. कृपया पुन्हा प्रयत्न करा.' : 'Something went wrong. Please try again.', 'error');
            }
        });
    });
</script>

</body>

</html>
