/**
 * Centralized translation dictionary and helper functions for Headmaster (HM) dashboard.
 */

const hmLangStrings = {
    // Sidebar
    sideHmDashboard: { eng: 'Dashboard', mar: 'डॅशबोर्ड' },
    sideHmStageProgress: { eng: 'Stage Progress Update', mar: 'कामाची प्रगती अपडेट' },
    sideHmWorkMaster: { eng: 'HM Work Master', mar: 'कामे मास्टर रजिस्टर' },
    sideHmFundDetails: { eng: 'Fund Details', mar: 'निधी तपशील' },
    sideHmFundReport: { eng: 'Fund Report', mar: 'निधी अहवाल' },
    sideHmNotifications: { eng: 'Notifications', mar: 'सूचना / नोटिफिकेशन्स' },
    sideLogout: { eng: 'Logout', mar: 'बाहेर पडा' },
    
    // Common / Buttons
    btnSave: { eng: 'Save', mar: 'जतन करा' },
    btnReset: { eng: 'Reset', mar: 'रीसेट करा' },
    btnSubmit: { eng: 'Submit', mar: 'जतन करा' },
    btnClose: { eng: 'Close', mar: 'बंद करा' },
    btnCancel: { eng: 'Cancel', mar: 'रद्द करा' },
    btnCapture: { eng: 'Capture', mar: 'कॅप्चर' },
    btnView: { eng: 'View', mar: 'पहा' },
    btnExcelExport: { eng: 'Export to Excel', mar: 'एक्सेलमध्ये निर्यात करा' },
    lblViewAll: { eng: 'View All', mar: 'सर्व पहा' },
    
    // HM Dashboard (hm_dashboard.php)
    dbTitle: { eng: 'Dashboard', mar: 'डॅशबोर्ड' },
    dbTotalWorks: { eng: 'Total Works', mar: 'एकूण कामे' },
    dbCompletedWorks: { eng: 'Completed Works', mar: 'पूर्ण झालेली कामे' },
    dbInProgressWorks: { eng: 'In Progress Works', mar: 'प्रगतीपथावरील कामे' },
    dbPendingWorks: { eng: 'Pending Works', mar: 'प्रलंबित कामे' },
    dbCompletionProgress: { eng: 'Completion Progress', mar: 'कामे पूर्णतेची प्रगती' },
    dbFundsOverview: { eng: 'Funds Overview (Fund)', mar: 'निधी विहंगावलोकन (शाळा निधी)' },
    dbTotalSanctioned: { eng: 'Total Sanctioned', mar: 'एकूण मंजूर निधी' },
    dbTotalRemaining: { eng: 'Total Remaining', mar: 'एकूण उर्वरित निधी' },
    dbRecentUpdates: { eng: 'Recent Updates', mar: 'अलीकडील अपडेट्स' },
    dbNotifications: { eng: 'Notifications', mar: 'सूचना / नोटिफिकेशन्स' },
    dbNoRecentUpdates: { eng: 'No recent updates found.', mar: 'कोणतेही अलीकडील अपडेट्स आढळले नाहीत.' },
    dbNoNotifications: { eng: 'No new notifications.', mar: 'कोणतीही नवीन सूचना नाही.' },
    dbUpdateDetails: { eng: 'Update Details', mar: 'अपडेट तपशील' },
    dbStageName: { eng: 'Stage Name', mar: 'टप्प्याचे नाव' },
    dbProgress: { eng: 'Progress', mar: 'प्रगती' },
    dbStatus: { eng: 'Status', mar: 'स्थिती' },
    dbDateUpdated: { eng: 'Date Updated', mar: 'अपडेट दिनांक' },
    dbSchoolFund: { eng: 'School Fund', mar: 'शाळा निधी' },
    dbCompletedText: { eng: 'Completed', mar: 'पूर्ण' },
    dbPendingText: { eng: 'Pending', mar: 'प्रलंबित' },
    
    // Stage Progress Update (hm_update_work_progress.php)
    spTitle: { eng: 'Update Stage Progress', mar: 'टप्प्यानुसार प्रगती अपडेट करा' },
    spGeneralInfo: { eng: 'General Information', mar: 'सर्वसाधारण माहिती' },
    spWorkType: { eng: 'Work Type', mar: 'कामाचा प्रकार' },
    spSelectWorkType: { eng: '-- Select Work Type --', mar: '-- कामाचा प्रकार निवडा --' },
    spWorkName: { eng: 'Work Name', mar: 'कामाचे नाव' },
    spSelectWorkName: { eng: '-- Select Work Name --', mar: '-- कामाचे नाव निवडा --' },
    spStageProgress: { eng: 'Stage Progress', mar: 'टप्प्यानुसार प्रगती' },
    spUploadLiveImage: { eng: 'Upload Live Image', mar: 'थेट छायाचित्र अपलोड करा' },
    spCamera: { eng: 'Camera', mar: 'कॅमेरा' },
    spGallery: { eng: 'Gallery', mar: 'गॅलरी' },
    spRemarks: { eng: 'Remarks', mar: 'शेरा / टिपणी' },
    spEnterRemarks: { eng: 'Enter Remarks', mar: 'शेरा प्रविष्ट करा' },
    spTakeLivePhoto: { eng: 'Take Live Photo', mar: 'थेट छायाचित्र घ्या' },
    
    // Work Master (hm_workmaster.php)
    wmTitle: { eng: 'Work Report', mar: 'कामाचा अहवाल' },
    wmSearchPlaceholder: { eng: 'Search works...', mar: 'कामे शोधा...' },
    wmSelectStatus: { eng: '-- Select Status --', mar: '-- स्थिती निवडा --' },
    wmSelectType: { eng: '-- Select Type --', mar: '-- प्रकार निवडा --' },
    wmShow: { eng: 'Show', mar: 'दाखवा' },
    wmEntries: { eng: 'entries', mar: 'नोंदी' },
    wmSrNo: { eng: 'Sr. No.', mar: 'अनु.क्र.' },
    wmWorkType: { eng: 'Work Type', mar: 'कामाचा प्रकार' },
    wmWorkName: { eng: 'Work Name', mar: 'कामाचे नाव' },
    wmStages: { eng: 'Stages', mar: 'टप्पे' },
    wmTotalPercent: { eng: 'Total Percentage', mar: 'एकूण टक्केवारी' },
    wmStatus: { eng: 'Status', mar: 'स्थिती' },
    wmAction: { eng: 'Action', mar: 'कृती' },
    wmInProgress: { eng: 'In Progress', mar: 'प्रगतीपथावर' },
    wmCompleted: { eng: 'Completed', mar: 'पूर्ण' },
    wmPending: { eng: 'Pending', mar: 'प्रलंबित' },
    
    // Fund Details (hm_fund_details.php)
    fdTitle: { eng: 'Fund Details', mar: 'निधी तपशील' },
    fdHeader: { eng: 'Fund Availability & Work Information', mar: 'निधी उपलब्धता आणि कामाची माहिती' },
    fdWorkType: { eng: 'Work Type', mar: 'कामाचा प्रकार' },
    fdWorkName: { eng: 'Work Name', mar: 'कामाचे नाव' },
    fdSelect: { eng: 'Select', mar: 'निवडा' },
    fdApprovedAmount: { eng: 'Approved Amount', mar: 'मंजूर रक्कम' },
    fdFundSource: { eng: 'Fund Source', mar: 'निधीचा स्रोत' },
    fdRemarks: { eng: 'Remarks (Optional)', mar: 'शेरा (प्रशासकीय)' },
    fdExpenditureDetails: { eng: 'Actual Expenditure Details', mar: 'खर्चाचे विवरण (तपशीलवार)' },
    fdTotalApproved: { eng: 'TOTAL APPROVED AMOUNT', mar: 'एकूण मंजूर रक्कम' },
    fdAmountSpent: { eng: 'AMOUNT SPENT', mar: 'खर्च झालेली रक्कम' },
    fdRemainingAmount: { eng: 'REMAINING AMOUNT (TOTAL - SPENT)', mar: 'उर्वरित रक्कम (एकूण - खर्च)' },
    fdSpentHeader: { eng: 'Amount Spent', mar: 'खर्च रक्कम' },
    fdDateHeader: { eng: 'Date', mar: 'दिनांक' },
    fdRemarksHeader: { eng: 'Remarks', mar: 'शेरा / तपशील' },
    
    // Fund Report (hm_fund_report.php)
    frTitle: { eng: 'Fund Report', mar: 'निधी अहवाल' },
    frSrNo: { eng: 'Sr. No.', mar: 'अनु.क्र.' },
    frWorkType: { eng: 'Work Type', mar: 'कामाचा प्रकार' },
    frFundSource: { eng: 'Fund Source', mar: 'निधीचा स्रोत' },
    frWorkName: { eng: 'Work Name', mar: 'कामाचे नाव' },
    frApprovedAmount: { eng: 'Approved Amount (₹)', mar: 'मंजूर रक्कम (₹)' },
    frAmountSpent: { eng: 'Amount Spent (₹)', mar: 'खर्च झालेली रक्कम (₹)' },
    frRemainingAmount: { eng: 'Remaining Amount (₹)', mar: 'उर्वरित रक्कम (₹)' },
    frRemarks: { eng: 'Remarks', mar: 'शेरा' },
    frAction: { eng: 'Action', mar: 'कृती' },
    frModalTitle: { eng: 'Fund Utilization Details', mar: 'निधी वापर तपशील' },
    frModalWorkType: { eng: 'Work Type:', mar: 'कामाचा प्रकार:' },
    frModalFundSource: { eng: 'Fund Source:', mar: 'निधीचा स्रोत:' },
    frModalApproved: { eng: 'Approved Amount:', mar: 'मंजूर रक्कम:' },
    frModalHistory: { eng: 'Expenditure History', mar: 'खर्चाचा इतिहास' },
    frModalTotalSpent: { eng: 'Total Spent:', mar: 'एकूण खर्च:' },
    frModalRemaining: { eng: 'Remaining Amount:', mar: 'उर्वरित रक्कम:' },
    frDownloadPDF: { eng: 'Download PDF', mar: 'पीडीएफ डाउनलोड करा' },
    
    // Notifications (hm_notification.php)
    ntTitle: { eng: 'Notifications', mar: 'सूचना / नोटिफिकेशन्स' },
    ntNoNotifTitle: { eng: 'No Notifications', mar: 'कोणतीही सूचना नाही' },
    ntNoNotifDesc: { eng: "You don't have any reminders or blockers right now.", mar: "तुमच्याकडे सध्या कोणतेही स्मरणपत्रे किंवा ब्लॉकर्स नाहीत." },
    ntResponse: { eng: 'Your Response:', mar: 'तुमचा प्रतिसाद:' },
    ntAddComment: { eng: 'Add Comment / Resolve', mar: 'टिप्पणी जोडा / सोडवा' },
    ntReplyTitle: { eng: 'Reply to Blocker', mar: 'ब्लॉकरला प्रतिसाद द्या' },
    ntYourComment: { eng: 'Your Comment / Update', mar: 'तुमची टिप्पणी / अपडेट' },
    ntPlaceholderComment: { eng: 'Type your response here...', mar: 'तुमचा प्रतिसाद येथे टाइप करा...' },
    ntSubmitResponse: { eng: 'Submit Response', mar: 'प्रतिसाद जतन करा' },
};

/**
 * Translates a single DOM element's text content while preserving child nodes like icons.
 */
function translateElementText(el, translation) {
    let textNodeFound = false;
    for (let child of el.childNodes) {
        if (child.nodeType === Node.TEXT_NODE && child.textContent.trim() !== '') {
            // Replace the text content while keeping surrounding spacing if needed
            const original = child.textContent;
            const trimmed = original.trim();
            child.textContent = original.replace(trimmed, translation);
            textNodeFound = true;
            break;
        }
    }
    
    if (!textNodeFound) {
        if (el.children.length === 0) {
            el.textContent = translation;
        } else {
            // Add a text node if one doesn't exist but we want text
            el.appendChild(document.createTextNode(translation));
        }
    }
}

/**
 * Apply the selected language across all data-i18n elements on the page.
 */
window.applyLanguage = function(lang) {
    // 1. Update the toggle elements if present
    const toggleEl = document.getElementById('hmLangToggle');
    if (toggleEl) {
        toggleEl.checked = (lang === 'mar');
    }
    
    const engLabel = document.querySelector('.eng-label');
    const marLabel = document.querySelector('.mar-label');
    if (engLabel && marLabel) {
        if (lang === 'mar') {
            marLabel.classList.add('active');
            engLabel.classList.remove('active');
        } else {
            engLabel.classList.add('active');
            marLabel.classList.remove('active');
        }
    }
    
    // 2. Loop over elements and replace text or placeholder
    document.querySelectorAll('[data-i18n]').forEach(el => {
        const key = el.getAttribute('data-i18n');
        if (hmLangStrings[key] && hmLangStrings[key][lang]) {
            const translation = hmLangStrings[key][lang];
            
            if (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA') {
                if (el.hasAttribute('placeholder')) {
                    el.setAttribute('placeholder', translation);
                } else if (el.tagName === 'INPUT' && (el.type === 'button' || el.type === 'submit')) {
                    el.value = translation;
                }
            } else {
                translateElementText(el, translation);
            }
        }
    });

    // 3. Update notification type labels dynamically
    document.querySelectorAll('.notif-type').forEach(el => {
        const txt = el.textContent.trim().toUpperCase();
        if (txt === 'BLOCKER' || txt === 'अडथळा (BLOCKER)') {
            el.textContent = lang === 'mar' ? 'अडथळा (BLOCKER)' : 'BLOCKER';
        } else if (txt === 'REMINDER' || txt === 'स्मरणपत्र (REMINDER)') {
            el.textContent = lang === 'mar' ? 'स्मरणपत्र (REMINDER)' : 'REMINDER';
        }
    });
};

/**
 * Global switch function called when toggle checkbox status is changed.
 */
window.switchLanguage = function(lang) {
    localStorage.setItem('hmLang', lang);
    window.applyLanguage(lang);
    
    // Page reload is triggered to ensure charts, SweetAlert config, and plugins re-initialize properly.
    window.location.reload();
};

// Apply saved language on page load
document.addEventListener('DOMContentLoaded', () => {
    const savedLang = localStorage.getItem('hmLang') || 'eng';
    window.applyLanguage(savedLang);
});
