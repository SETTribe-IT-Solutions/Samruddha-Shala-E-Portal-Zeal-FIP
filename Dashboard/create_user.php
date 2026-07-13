<?php
session_start();
require_once __DIR__ . '/../include/dbConfig.php';

if (!isset($_SESSION['user_id'])) {
	header('Location: ../login.php');
	exit();
}

$currentUsername = $_SESSION['username'] ?? '';
$currentRole = $_SESSION['role'] ?? '';
$isAdmin = in_array($currentUsername, ['CEO', 'Admin'], true) || in_array($currentRole, ['CEO', 'Admin'], true);

if (!$isAdmin) {
	http_response_code(403);
}

$errors = [];
$success = '';
$userColumns = [];
$userRows = [];

$columnsResult = $conn->query("SHOW COLUMNS FROM users");
if ($columnsResult) {
	while ($col = $columnsResult->fetch_assoc()) {
		$userColumns[] = $col['Field'];
	}
} else {
	$errors[] = 'Unable to read users table schema.';
}

// Handle Delete User Action
if (isset($_GET['delete_user_id']) && $isAdmin) {
	$deleteId = intval($_GET['delete_user_id']);
	
	if ($deleteId == $_SESSION['user_id']) {
		$_SESSION['error_msg'] = "You cannot delete your own logged-in user account!";
	} else {
		$stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
		if ($stmt) {
			$stmt->bind_param("i", $deleteId);
			if ($stmt->execute()) {
				$_SESSION['success_msg'] = "User deleted successfully!";
			} else {
				$_SESSION['error_msg'] = "Failed to delete user.";
			}
			$stmt->close();
		}
	}
	header("Location: create_user.php");
	exit();
}

// Handle Update User Action
if (isset($_POST['update_user']) && $isAdmin) {
	$editId = intval($_POST['edit_id']);
	$username = trim($_POST['username'] ?? '');
	$password = trim($_POST['password'] ?? '');
	$role = trim($_POST['role'] ?? '');
	$name = trim($_POST['name'] ?? '');
	$email = trim($_POST['email'] ?? '');
	$isActive = isset($_POST['is_active']) ? 1 : 0;
	$hasMobile = in_array('mobile', $userColumns, true);
	$mobile = trim($_POST['mobile'] ?? '');

	if ($username === '' || $password === '' || $name === '') {
		$_SESSION['error_msg'] = "Username, Password, and Full Name are required.";
	} elseif ($role === 'HM' && (empty($_POST['taluka']) || empty($_POST['school_name']))) {
		$_SESSION['error_msg'] = "Taluka and School are required for Headmaster.";
	} elseif ($hasMobile && $mobile !== '' && !preg_match('/^[0-9]{10,15}$/', $mobile)) {
		$_SESSION['error_msg'] = "Please enter a valid mobile number (10 to 15 digits).";
	} else {
		if ($hasMobile && $mobile !== '') {
			$checkMobileStmt = $conn->prepare('SELECT COUNT(*) AS cnt FROM users WHERE mobile = ? AND id != ?');
			if ($checkMobileStmt) {
				$checkMobileStmt->bind_param('si', $mobile, $editId);
				$checkMobileStmt->execute();
				$checkMobileResult = $checkMobileStmt->get_result();
				$existingMobile = $checkMobileResult ? (int) ($checkMobileResult->fetch_assoc()['cnt'] ?? 0) : 0;
				$checkMobileStmt->close();
				if ($existingMobile > 0) {
					$_SESSION['error_msg'] = 'Mobile number already exists for another user.';
					header("Location: create_user.php");
					exit();
				}
			}
		}

		$emailSql = "";
		if (in_array('email', $userColumns, true)) {
			$emailSql = ", email = ?";
		}
		$talukaSql = "";
		if (in_array('taluka', $userColumns, true)) {
			$talukaSql = ", taluka = ?";
		}
		$schoolSql = "";
		if (in_array('school_name', $userColumns, true)) {
			$schoolSql = ", school_name = ?";
		}
		$mobileSql = "";
		if ($hasMobile) {
			$mobileSql = ", mobile = ?";
		}
		
		$sql = "UPDATE users SET username = ?, password = ?, role = ?, name = ?, is_active = ?" . $emailSql . $talukaSql . $schoolSql . $mobileSql . " WHERE id = ?";
		$stmt = $conn->prepare($sql);
		if ($stmt) {
			$params = [$username, $password, $role, $name, $isActive];
			$types = "ssssi";
			
			if (in_array('email', $userColumns, true)) {
				$params[] = $email;
				$types .= "s";
			}
			if (in_array('taluka', $userColumns, true)) {
				$params[] = ($role === 'HM' && !empty($_POST['taluka'])) ? trim($_POST['taluka']) : null;
				$types .= "s";
			}
			if (in_array('school_name', $userColumns, true)) {
				$params[] = ($role === 'HM' && !empty($_POST['school_name'])) ? trim($_POST['school_name']) : null;
				$types .= "s";
			}
			if ($hasMobile) {
				$params[] = $mobile !== '' ? $mobile : null;
				$types .= "s";
			}
			
			$params[] = $editId;
			$types .= "i";
			
			$stmt->bind_param($types, ...$params);
			
			if ($stmt->execute()) {
				$_SESSION['success_msg'] = "User updated successfully!";
			} else {
				$_SESSION['error_msg'] = "Failed to update user: " . $conn->error;
			}
			$stmt->close();
		}
	}
	header("Location: create_user.php");
	exit();
}

$sessionSuccess = $_SESSION['success_msg'] ?? '';
$sessionError = $_SESSION['error_msg'] ?? '';
unset($_SESSION['success_msg'], $_SESSION['error_msg']);

if (!empty($sessionSuccess)) {
	$success = $sessionSuccess;
}
if (!empty($sessionError)) {
	$errors[] = $sessionError;
}

if (!in_array('role', $userColumns, true)) {
	if ($conn->query("ALTER TABLE users ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'HM'")) {
		$userColumns[] = 'role';
	} else {
		$errors[] = 'Unable to add role column to users table.';
	}
}

if (!in_array('name', $userColumns, true)) {
	if ($conn->query("ALTER TABLE users ADD COLUMN name VARCHAR(100) NOT NULL DEFAULT ''")) {
		$userColumns[] = 'name';
	} else {
		$errors[] = 'Unable to add name column to users table.';
	}
}

if (!in_array('school_name', $userColumns, true)) {
	if ($conn->query("ALTER TABLE users ADD COLUMN school_name VARCHAR(150) NULL")) {
		$userColumns[] = 'school_name';
	} else {
		$errors[] = 'Unable to add school_name column to users table.';
	}
}

if (!in_array('taluka', $userColumns, true)) {
	if ($conn->query("ALTER TABLE users ADD COLUMN taluka VARCHAR(100) NULL")) {
		$userColumns[] = 'taluka';
	} else {
		$errors[] = 'Unable to add taluka column to users table.';
	}
}

if (!in_array('mobile', $userColumns, true)) {
	if ($conn->query("ALTER TABLE users ADD COLUMN mobile VARCHAR(20) NULL UNIQUE")) {
		$userColumns[] = 'mobile';
	} else {
		$errors[] = 'Unable to add mobile column to users table.';
	}
}

$hasUsername = in_array('username', $userColumns, true);
$hasPassword = in_array('password', $userColumns, true);
$hasRole = in_array('role', $userColumns, true);
$hasName = in_array('name', $userColumns, true);
$hasSchoolName = in_array('school_name', $userColumns, true);
$hasTaluka = in_array('taluka', $userColumns, true);
$hasIsActive = in_array('is_active', $userColumns, true);
$hasMobile = in_array('mobile', $userColumns, true);

if ($hasRole && $hasUsername) {
	$conn->query("UPDATE users SET role = 'Sachiv' WHERE username = 'Sachiv' AND role <> 'Sachiv'");
	$conn->query("UPDATE users SET role = 'HM' WHERE username = 'HM' AND role <> 'HM'");
}

$displayColumns = $userColumns;
if ($hasRole && $hasUsername) {
	$roleIndex = array_search('role', $displayColumns, true);
	$usernameIndex = array_search('username', $displayColumns, true);
	if ($roleIndex !== false && $usernameIndex !== false && $roleIndex > $usernameIndex) {
		unset($displayColumns[$roleIndex]);
		$displayColumns = array_values($displayColumns);
		$usernameIndex = array_search('username', $displayColumns, true);
		array_splice($displayColumns, $usernameIndex, 0, ['role']);
	}
}

// Remove updated_date / updated_at / reset_token / token_expiry / otp / otp_expiry columns from table view
$displayColumns = array_filter($displayColumns, function($col) {
	return !in_array($col, ['updated_date', 'updated_at', 'reset_token', 'token_expiry', 'otp', 'otp_expiry'], true);
});
$displayColumns = array_values($displayColumns);

$talukas = [];
$talukaQuery = "SELECT DISTINCT taluka_name FROM talukas_school_data WHERE taluka_name IS NOT NULL AND taluka_name != '' ORDER BY taluka_name ASC";
$talukaResult = $conn->query($talukaQuery);
if ($talukaResult) {
	while ($tRow = $talukaResult->fetch_assoc()) {
		$talukas[] = $tRow['taluka_name'];
	}
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_user']) && $isAdmin) {
	$newUsername = trim($_POST['username'] ?? '');
	$newPassword = trim($_POST['password'] ?? '');
	$newRole = trim($_POST['role'] ?? '');
	$newName = trim($_POST['name'] ?? '');
	$newSchoolName = trim($_POST['school_name'] ?? '');
	$newTaluka = trim($_POST['taluka'] ?? '');
	$isActive = isset($_POST['is_active']) ? 1 : 0;
	$newMobile = isset($_POST['mobile']) ? trim($_POST['mobile']) : '';
	$newEmail = isset($_POST['email']) ? trim($_POST['email']) : '';
	$hasEmail = in_array('email', $userColumns, true);

	if (!$hasUsername || !$hasPassword) {
		$errors[] = 'The users table does not support username/password based creation.';
	}

	if ($newUsername === '') {
		$errors[] = 'Username is required.';
	}

	if ($newPassword === '') {
		$errors[] = 'Password is required.';
	}

	if ($hasName && $newName === '') {
		$errors[] = 'Full name is required.';
	}

	if ($hasRole && $newRole === '') {
		$errors[] = 'Please select a role.';
	}

	if ($hasRole && $newRole !== '' && !in_array($newRole, ['HM', 'Sachiv', 'CEO'], true)) {
		$errors[] = 'Please choose a valid role.';
	}

	if ($hasRole && $newRole === 'HM') {
		if ($newTaluka === '') {
			$errors[] = 'Taluka is required for Headmaster.';
		}
		if ($newSchoolName === '') {
			$errors[] = 'School is required for Headmaster.';
		}
	}

	if ($hasMobile && $newMobile !== '' && !preg_match('/^[0-9]{10,15}$/', $newMobile)) {
		$errors[] = 'Please enter a valid mobile number (10 to 15 digits).';
	}

	if ($hasEmail && $newEmail !== '') {
		if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
			$errors[] = 'Please enter a valid email address.';
		}
	}

	if (empty($errors)) {
		$checkStmt = $conn->prepare('SELECT COUNT(*) AS cnt FROM users WHERE username = ?');
		if ($checkStmt) {
			$checkStmt->bind_param('s', $newUsername);
			$checkStmt->execute();
			$checkResult = $checkStmt->get_result();
			$existing = $checkResult ? (int) ($checkResult->fetch_assoc()['cnt'] ?? 0) : 0;
			$checkStmt->close();

			if ($existing > 0) {
				$errors[] = 'Username already exists. Please choose another username.';
			}
		} else {
			$errors[] = 'Unable to validate username uniqueness.';
		}
	}

	if (empty($errors) && $hasMobile && $newMobile !== '') {
		$checkMobileStmt = $conn->prepare('SELECT COUNT(*) AS cnt FROM users WHERE mobile = ?');
		if ($checkMobileStmt) {
			$checkMobileStmt->bind_param('s', $newMobile);
			$checkMobileStmt->execute();
			$checkMobileResult = $checkMobileStmt->get_result();
			$existingMobile = $checkMobileResult ? (int) ($checkMobileResult->fetch_assoc()['cnt'] ?? 0) : 0;
			$checkMobileStmt->close();

			if ($existingMobile > 0) {
				$errors[] = 'Mobile number already exists. Please choose another one.';
			}
		} else {
			$errors[] = 'Unable to validate mobile number uniqueness.';
		}
	}

	if (empty($errors)) {
		// Use dynamic query builder to support varying columns safely
		$cols = ['username', 'password'];
		$vals = [$newUsername, $newPassword];
		$types = 'ss';

		if ($hasRole) {
			$cols[] = 'role';
			$vals[] = $newRole;
			$types .= 's';
		}
		if ($hasName) {
			$cols[] = 'name';
			$vals[] = $newName;
			$types .= 's';
		}
		if ($hasTaluka) {
			$cols[] = 'taluka';
			$vals[] = ($newRole === 'HM' && $newTaluka !== '') ? $newTaluka : null;
			$types .= 's';
		}
		if ($hasSchoolName) {
			$cols[] = 'school_name';
			$vals[] = ($newRole === 'HM' && $newSchoolName !== '') ? $newSchoolName : null;
			$types .= 's';
		}
		if ($hasEmail && $newEmail !== '') {
			$cols[] = 'email';
			$vals[] = $newEmail;
			$types .= 's';
		}
		if ($hasMobile && $newMobile !== '') {
			$cols[] = 'mobile';
			$vals[] = $newMobile;
			$types .= 's';
		}
		if ($hasIsActive) {
			$cols[] = 'is_active';
			$vals[] = $isActive;
			$types .= 'i';
		}

		$colsStr = implode(', ', array_map(function($c) { return "`$c`"; }, $cols));
		$placeholders = implode(', ', array_fill(0, count($cols), '?'));
		
		$insertStmt = $conn->prepare("INSERT INTO users ($colsStr) VALUES ($placeholders)");
		if ($insertStmt) {
			$insertStmt->bind_param($types, ...$vals);
		}

		if (!isset($insertStmt) || !$insertStmt) {
			$errors[] = 'Unable to prepare user creation query.';
		} elseif ($insertStmt->execute()) {
			$success = 'User created successfully.';
			$insertStmt->close();
		} else {
			$errors[] = 'Failed to create user: ' . $conn->error;
			if (isset($insertStmt) && $insertStmt) {
				$insertStmt->close();
			}
		}
	}
}

if (in_array('id', $userColumns, true)) {
	$usersResult = $conn->query('SELECT * FROM users ORDER BY id DESC');
} else {
	$usersResult = $conn->query('SELECT * FROM users');
}

if ($usersResult) {
	while ($row = $usersResult->fetch_assoc()) {
		$userRows[] = $row;
	}
} else {
	$errors[] = 'Unable to fetch users list.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Samruddha Shala E-Portal - Create User</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
	<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
	<link href="../css/sidebar.css" rel="stylesheet">
	<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
	<style>
		:root {
			--shell-sidebar-width: 250px;
			--shell-header-height: 64px;
			--shell-footer-height: 60px;
		}

		body.create-user-shell {
			margin: 0;
			padding: 0;
			min-height: 100vh;
			display: block;
			overflow: hidden;
			font-family: 'Outfit', sans-serif;
			background:
				radial-gradient(circle at top left, rgba(123, 92, 255, 0.08), transparent 28%),
				linear-gradient(180deg, #eef6fb 0%, #f7fafc 100%);
		}

		body.create-user-shell #wrapper {
			min-height: 100vh;
		}

		body.create-user-shell #sidebar {
			position: fixed;
			top: 0;
			left: 0;
			width: var(--shell-sidebar-width);
			min-width: var(--shell-sidebar-width);
			max-width: var(--shell-sidebar-width);
			height: 100vh;
			z-index: 1100;
			overflow: hidden;
			background: linear-gradient(180deg, #6420a5 0%, #8a45b8 54%, #efbc4d 100%);
			box-shadow: 10px 0 32px rgba(91, 35, 140, 0.22);
		}

		body.create-user-shell #sidebar .sidebar-header {
			padding: 20px 16px 16px;
		}

		body.create-user-shell #sidebar .sidebar-header h4 {
			font-size: 18px;
			line-height: 1.2;
		}

		body.create-user-shell #sidebar .sidebar-header small {
			font-size: 11px !important;
			letter-spacing: 0.8px !important;
		}

		body.create-user-shell #sidebar .components {
			padding: 10px 0 8px;
		}

		body.create-user-shell #sidebar .components li {
			margin: 4px 10px;
		}

		body.create-user-shell #sidebar .components li a {
			gap: 10px;
			padding: 10px 14px;
			border-radius: 12px;
			font-size: 14px;
			font-weight: 600;
		}

		body.create-user-shell #sidebar .components li a i {
			width: 18px;
			font-size: 14px;
		}

		body.create-user-shell #sidebar .sidebar-footer {
			padding: 12px 14px 8px;
		}

		body.create-user-shell #sidebar .sidebar-footer p {
			margin-bottom: 4px;
			font-size: 11px;
		}

		body.create-user-shell #sidebar .logout-wrapper {
			padding: 10px 12px 14px;
		}

		body.create-user-shell #sidebar .logout-btn {
			padding: 10px 14px;
			font-size: 13px;
			border-radius: 12px;
		}

		body.create-user-shell #content {
			margin-left: var(--shell-sidebar-width);
			width: calc(100vw - var(--shell-sidebar-width));
			height: 100vh;
			overflow-y: auto;
			overflow-x: hidden;
			padding: calc(var(--shell-header-height) + 16px) 18px calc(var(--shell-footer-height) + 22px);
			background: transparent;
		}

		body.create-user-shell .shell-fixed-header,
		body.create-user-shell .shell-fixed-footer {
			position: fixed;
			left: var(--shell-sidebar-width);
			right: 0;
			z-index: 1050;
		}

		body.create-user-shell .shell-fixed-header {
			top: 0;
		}

		body.create-user-shell .shell-fixed-footer {
			bottom: 0;
		}

		body.create-user-shell .shell-fixed-header .site-banner-wrapper,
		body.create-user-shell .shell-fixed-footer .login-page-footer {
			width: 100%;
			margin: 0;
			background: rgba(255, 255, 255, 0.96);
			backdrop-filter: blur(12px);
		}

		body.create-user-shell .shell-fixed-header .site-banner-wrapper {
			box-shadow: 0 2px 12px rgba(17, 24, 39, 0.08);
		}

		body.create-user-shell .shell-fixed-footer .login-page-footer {
			box-shadow: 0 -2px 12px rgba(17, 24, 39, 0.06);
		}

		.create-user-topbar {
			background: rgba(255, 255, 255, 0.9);
			border: 1px solid rgba(228, 232, 239, 0.95);
			border-radius: 22px;
			padding: 18px 24px;
			margin-bottom: 18px;
			box-shadow: 0 18px 36px rgba(54, 78, 105, 0.08);
		}

		.create-user-topbar .topbar-title {
			color: #3f2b67;
			font-weight: 800;
			margin-bottom: 0;
			font-size: 1.1rem;
		}

		.create-user-page {
			padding: 0;
		}

		.create-user-page .container-fluid {
			padding: 0;
		}

		.page-title {
			color: #3f2b67;
			font-size: 2rem;
			font-weight: 800;
			margin-bottom: 0.35rem;
		}

		.page-subtitle {
			color: #5f6b7a;
			margin-bottom: 0;
			font-size: 1rem;
		}

		.admin-card {
			border: 1px solid rgba(232, 236, 242, 0.9);
			border-radius: 24px;
			box-shadow: 0 14px 32px rgba(54, 78, 105, 0.08);
			background: rgba(255, 255, 255, 0.97);
			overflow: hidden;
		}

		.create-user-card {
			border-radius: 16px;
		}

		.admin-card .card-header {
			background: linear-gradient(135deg, #7f2ab3 0%, #f3be46 100%);
			color: #fff;
			border: none;
			padding: 1rem 1.2rem;
		}

		.create-user-card .card-header {
			padding: 0.7rem 1rem;
		}

		.create-user-card .card-header h5 {
			font-size: 0.95rem;
			font-weight: 700;
		}

		.create-user-card .card-body {
			padding: 0.9rem 0.9rem 1rem;
		}

		.form-label {
			font-weight: 700;
			color: #3f2b67;
		}

		.create-user-form .form-label {
			position: static !important;
			transform: none !important;
			display: block !important;
			opacity: 1 !important;
			background: transparent !important;
			pointer-events: auto !important;
			line-height: 1.2;
			font-size: 0.92rem;
			margin-bottom: 0.45rem;
		}

		.create-user-form .form-control,
		.create-user-form .form-select {
			height: 40px;
			border-radius: 8px;
			border: 1px solid #8f9bad;
			box-shadow: none;
			color: #243042;
		}

		.create-user-form .form-select {
			appearance: none;
			-webkit-appearance: none;
			-moz-appearance: none;
			padding-top: 0;
			padding-bottom: 0;
			padding-left: 0.75rem;
			padding-right: 2.5rem;
			background-color: #ffffff;
			background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Cpath fill='none' stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.8' d='m4 6 4 4 4-4'/%3E%3C/svg%3E");
			background-repeat: no-repeat;
			background-position: right 0.8rem center;
			background-size: 14px 14px;
		}

		.create-user-form .form-select:required:invalid {
			color: #9aa3b2;
		}

		.create-user-form .form-select option {
			color: #243042;
		}

		.create-user-form .form-select option[value=""] {
			color: #9aa3b2;
		}

		.create-user-form .form-control::placeholder {
			color: #9aa3b2;
			opacity: 1;
		}

		.create-user-form .form-control:focus,
		.create-user-form .form-select:focus {
			border-color: #7c3aed;
			box-shadow: 0 0 0 0.15rem rgba(124, 58, 237, 0.12);
		}

		.create-user-form .form-check {
			display: flex;
			align-items: center;
			gap: 0.45rem;
			min-height: 40px;
			margin-bottom: 0;
		}

		.create-user-form .form-check-input {
			margin-top: 0;
		}

		.create-user-form .form-check-label {
			font-weight: 500;
			color: #263041;
		}

		.create-user-form .create-user-actions {
			margin-top: 0.8rem;
		}

		.create-user-form .btn-admin {
			padding: 0.45rem 0.95rem;
			border-radius: 8px;
			font-size: 0.95rem;
			font-weight: 600;
			box-shadow: none;
		}

		.btn-admin {
			background: linear-gradient(135deg, #7f2ab3 0%, #f3be46 100%);
			border: none;
			color: #fff;
			border-radius: 14px;
			padding: 10px 18px;
			font-weight: 600;
			box-shadow: 0 10px 20px rgba(127, 42, 179, 0.18);
		}

		.btn-admin:hover {
			background: linear-gradient(135deg, #6f239d 0%, #e2ad35 100%);
			color: #fff;
		}

		.table thead th {
			background: #f7f3ff;
			color: #4c2a7a;
			font-weight: 600;
			border-bottom-width: 0;
		}

		.table td {
			vertical-align: middle;
		}

		#usersTable {
			width: 100% !important;
			table-layout: auto !important;
		}

		#usersTable th, 
		#usersTable td {
			white-space: normal !important;
			word-wrap: break-word !important;
			word-break: break-word !important;
			overflow-wrap: break-word !important;
			font-size: 0.85rem !important;
			padding: 8px 4px !important;
		}

		.status-pill {
			border-radius: 999px;
			padding: 0.22rem 0.65rem;
			font-size: 0.75rem;
			font-weight: 600;
		}

		.status-active {
			background: #dcfce7;
			color: #166534;
		}

		.status-inactive {
			background: #fee2e2;
			color: #991b1b;
		}

		@media (max-width: 991px) {
			body.create-user-shell {
				overflow-y: auto;
			}

			body.create-user-shell #sidebar {
				width: 250px;
				min-width: 250px;
				max-width: 250px;
				left: -250px;
				overflow-y: auto;
			}

			body.create-user-shell #sidebar.active {
				left: 0;
			}

			body.create-user-shell #content {
				margin-left: 0;
				width: 100vw;
				padding: calc(var(--shell-header-height) + 12px) 12px calc(var(--shell-footer-height) + 18px);
			}

			body.create-user-shell .shell-fixed-header,
			body.create-user-shell .shell-fixed-footer {
				left: 0;
			}

			.page-title {
				font-size: 1.65rem;
			}

			.create-user-topbar {
				padding: 14px 16px;
				border-radius: 18px;
			}
		}

		/* Collapsible Chevron Animation */
		.collapse-icon {
			transition: transform 0.3s ease;
		}
		[aria-expanded="true"] .collapse-icon {
			transform: rotate(180deg);
		}

		/* Back to Top Button */
		#backToTopBtn {
			position: fixed;
			bottom: 80px;
			right: 24px;
			width: 48px;
			height: 48px;
			display: none;
			z-index: 1060;
			border: none;
			background: linear-gradient(135deg, #7f2ab3 0%, #2d064d 100%);
			color: white;
			align-items: center;
			justify-content: center;
			border-radius: 50%;
			transition: all 0.3s ease;
			cursor: pointer;
			box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
		}
		#backToTopBtn:hover {
			transform: translateY(-3px);
			box-shadow: 0 6px 16px rgba(0, 0, 0, 0.25);
			background: linear-gradient(135deg, #8f3bc3 0%, #3d165d 100%);
		}

		.language-switcher .btn {
			min-width: 100px;
			font-family: 'Outfit', sans-serif;
			font-weight: 600;
			border-radius: 16px;
			font-size: 0.85rem;
			padding: 10px 16px;
			border: none !important;
			color: #fff !important;
			box-shadow: 0 10px 20px rgba(127, 42, 179, 0.18);
			transition: all 0.3s ease;
		}

		.language-switcher .btn-primary {
			background: linear-gradient(135deg, #6a1b9a, #f5c542) !important;
			opacity: 1 !important;
		}

		.language-switcher .btn-outline-primary {
			background: linear-gradient(135deg, #7f2ab3 0%, #f3be46 100%) !important;
			opacity: 0.65 !important;
		}

		.language-switcher .btn-outline-primary:hover {
			background: linear-gradient(135deg, #6f239d 0%, #e2ad35 100%) !important;
			opacity: 1 !important;
		}
	</style>
</head>
<body class="create-user-shell">
	<div id="wrapper">
		<?php include '../include/sidebar.php'; ?>

		<div id="content">
			<div class="shell-fixed-header">
				<?php include '../include/website_header.php'; ?>
			</div>

			<nav class="navbar create-user-topbar">
				<div class="container-fluid px-0 d-flex justify-content-between align-items-center">
					<div class="d-flex align-items-center gap-2">
						<h4 class="fw-bold mb-0 text-truncate" id="pageMainHeader" style="color: #2d064d; font-family: 'Outfit', sans-serif; font-size: clamp(1.1rem, 4vw, 1.4rem); font-weight: 800 !important; line-height: 1.2;" data-i18n="navTitle">Create User</h4>
					</div>
					<div class="d-flex align-items-center gap-2 flex-wrap language-switcher">
						<button type="button" id="langMarBtn" class="btn btn-sm btn-primary">मराठी</button>
						<button type="button" id="langEngBtn" class="btn btn-sm btn-outline-primary">English</button>
					</div>
				</div>
			</nav>

			<div class="create-user-page">
				<div class="container-fluid">
					<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
						<div>
							<h4 class="page-title" data-i18n="pageTitle">Admin User Management</h4>
							<p class="page-subtitle" data-i18n="pageSubtitle">Create user accounts and manage the master users list.</p>
						</div>
					</div>

					<?php if (!$isAdmin): ?>
						<div class="alert alert-warning" data-i18n="alertAdminOnly">Limited access mode: you can view existing users. Creating users requires administrator access.</div>
					<?php endif; ?>

					<?php if (!empty($success)): ?>
						<div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
					<?php endif; ?>

					<?php if (!empty($errors)): ?>
						<div class="alert alert-danger mb-4">
							<ul class="mb-0">
								<?php foreach ($errors as $error): ?>
									<li><?php echo htmlspecialchars($error); ?></li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endif; ?>

					<div class="card admin-card create-user-card mb-4 shadow-sm border-0">
						<div class="card-header" style="background: linear-gradient(135deg, #7f2ab3 0%, #2d064d 100%);">
							<h5 class="mb-0 text-white" data-i18n="cardTitle"><i class="fa-solid fa-user-plus me-2"></i>Create New User</h5>
						</div>
						<div class="card-body p-4">
							<form method="POST" class="create-user-form">
								<div class="row">
									<?php if ($hasRole): ?>
										<div class="col-md-6 mb-3">
											<label class="form-label fw-semibold" for="role" data-i18n="lblRole">Role</label>
											<select id="role" name="role" class="form-select" required>
												<option value="" selected hidden data-i18n="optSelectRole">Select</option>
												<option value="HM">HM</option>
												<option value="Sachiv">Sachiv</option>
											</select>
										</div>
									<?php endif; ?>
									<?php if ($hasName): ?>
										<div class="col-md-6 mb-3">
											<label class="form-label fw-semibold" for="name" data-i18n="lblFullName">Full Name</label>
											<input type="text" id="name" name="name" class="form-control" placeholder="Enter full name" required>
										</div>
									<?php endif; ?>
								</div>
								
								<div class="row" id="hm-fields-container">
									<div class="col-md-6 mb-3">
										<label class="form-label fw-semibold" for="taluka">Taluka</label>
										<select id="taluka" name="taluka" class="form-select">
											<option value="">Select Taluka</option>
											<?php foreach ($talukas as $tal): ?>
												<option value="<?php echo htmlspecialchars($tal); ?>"><?php echo htmlspecialchars($tal); ?></option>
											<?php endforeach; ?>
										</select>
									</div>
									<div class="col-md-6 mb-3">
										<label class="form-label fw-semibold" for="school_name">School</label>
										<select id="school_name" name="school_name" class="form-select">
											<option value="">Select School</option>
										</select>
									</div>
								</div>

								<div class="row">
									<div class="col-md-6 mb-3">
										<label class="form-label fw-semibold" for="username" data-i18n="lblUsername">Username</label>
										<input type="text" id="username" name="username" class="form-control" placeholder="Enter username" required>
									</div>
									<?php if ($hasMobile): ?>
										<div class="col-md-6 mb-3">
											<label class="form-label fw-semibold" for="mobile" data-i18n="lblMobile">Mobile Number</label>
											<input type="text" id="mobile" name="mobile" class="form-control" placeholder="Enter mobile number">
										</div>
									<?php endif; ?>
								</div>
								<div class="row">
									<div class="col-md-6 mb-3">
										<label class="form-label fw-semibold" for="password" data-i18n="lblPassword">Password</label>
										<input type="text" id="password" name="password" class="form-control" placeholder="Enter password" required>
									</div>
									<?php if (in_array('email', $userColumns, true)): ?>
										<div class="col-md-6 mb-3">
											<label class="form-label fw-semibold" for="email" data-i18n="lblEmail">Email Address</label>
											<input type="email" id="email" name="email" class="form-control" placeholder="Enter email address">
										</div>
									<?php endif; ?>
								</div>
								<?php if ($hasIsActive): ?>
									<div class="mb-3">
										<div class="form-check d-flex align-items-center gap-2">
											<input class="form-check-input" type="checkbox" id="is_active" name="is_active" checked>
											<label class="form-check-label fw-semibold" for="is_active" data-i18n="lblActive">Active</label>
										</div>
									</div>
								<?php endif; ?>
								<div class="create-user-actions mt-3">
									<button type="submit" name="create_user" class="btn btn-admin py-2 px-4" <?php echo $isAdmin ? '' : 'disabled'; ?> data-i18n="btnCreateAccount" style="background: linear-gradient(135deg, #7f2ab3 0%, #2d064d 100%); border: none;">
										<i class="fa-solid fa-user-plus me-2"></i>Create User
									</button>
								</div>
							</form>
						</div>
					</div>

					<div class="card admin-card mb-4 shadow-sm border-0">
						<div class="card-header d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, #7f2ab3 0%, #2d064d 100%);">
							<div class="d-flex align-items-center gap-2">
								<h5 class="mb-0 text-white" data-i18n="lblUsersList"><i class="fa-solid fa-users me-2"></i>Users Master Table</h5>
								<span class="badge bg-white text-dark" style="font-weight: bold;"><?php echo count($userRows); ?> <span data-i18n="usersCountLabel">users</span></span>
							</div>
						</div>
						<div id="usersTableCollapse">
							<div class="card-body p-3">
							<div style="overflow-x: hidden; width: 100%;">
								<table id="usersTable" class="table table-hover mb-0 align-middle">
									<thead>
										<tr>
											<?php foreach ($displayColumns as $column): ?>
												<?php
												$i18nKey = '';
												if ($column === 'id') $i18nKey = 'thUserId';
												elseif ($column === 'username') $i18nKey = 'lblUsername';
												elseif ($column === 'name') $i18nKey = 'lblFullName';
												elseif ($column === 'role') $i18nKey = 'lblRole';
												elseif ($column === 'school_name') $i18nKey = 'lblSchoolName';
												elseif ($column === 'is_active') $i18nKey = 'thStatus';
												elseif ($column === 'mobile') $i18nKey = 'lblMobile';
												?>
												<th>
													<?php if ($i18nKey): ?>
														<span data-i18n="<?php echo $i18nKey; ?>"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $column))); ?></span>
													<?php else: ?>
														<?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $column))); ?>
													<?php endif; ?>
												</th>
											<?php endforeach; ?>
											<th style="text-align: center;" data-i18n="thActions">Actions</th>
										</tr>
									</thead>
									<tbody>
										<?php if (empty($userRows)): ?>
											<tr>
												<td colspan="<?php echo count($displayColumns) + 1; ?>" class="text-center py-4 text-muted" data-i18n="lblNoUsersFound">
													No users found.
												</td>
											</tr>
										<?php else: ?>
											<?php foreach ($userRows as $userRow): ?>
												<tr data-id="<?php echo $userRow['id']; ?>"
													data-role="<?php echo htmlspecialchars($userRow['role'] ?? ''); ?>"
													data-name="<?php echo htmlspecialchars($userRow['name'] ?? ''); ?>"
													data-username="<?php echo htmlspecialchars($userRow['username'] ?? ''); ?>"
													data-password="<?php echo htmlspecialchars($userRow['password'] ?? ''); ?>"
													data-is-active="<?php echo htmlspecialchars($userRow['is_active'] ?? '0'); ?>"
													data-email="<?php echo htmlspecialchars($userRow['email'] ?? ''); ?>"
													data-taluka="<?php echo htmlspecialchars($userRow['taluka'] ?? ''); ?>"
													data-school-name="<?php echo htmlspecialchars($userRow['school_name'] ?? ''); ?>"
													<?php if ($hasMobile): ?>
														data-mobile="<?php echo htmlspecialchars($userRow['mobile'] ?? ''); ?>"
													<?php endif; ?>>
													<?php foreach ($displayColumns as $column): ?>
														<?php $cellValue = $userRow[$column] ?? ''; ?>
														<td>
															<?php if ($column === 'password'): ?>
																<span class="text-muted">********</span>
															<?php elseif ($column === 'is_active'): ?>
																<?php if ((string) $cellValue === '1'): ?>
																	<span class="status-pill status-active">Active</span>
																<?php else: ?>
																	<span class="status-pill status-inactive">Inactive</span>
																<?php endif; ?>
															<?php else: ?>
																<?php echo htmlspecialchars((string) $cellValue); ?>
															<?php endif; ?>
														</td>
													<?php endforeach; ?>
													<td class="text-center actions-cell">
														<div class="action-buttons">
								<button type="button" class="btn btn-sm btn-outline-primary edit-user-btn" title="Edit" aria-label="Edit user">
									<i class="fa-solid fa-pen"></i>
									<span class="d-none d-md-inline ms-1">Edit</span>
								</button>
														<button type="button" class="btn btn-sm btn-outline-danger" onclick="confirmDeleteUser(<?php echo $userRow['id']; ?>)" title="Delete" aria-label="Delete user">
								<i class="fa-solid fa-trash"></i>
								<span class="d-none d-md-inline ms-1">Delete</span>
							</button>
													</td>
												</tr>
											<?php endforeach; ?>
										<?php endif; ?>
									</tbody>
								</table>
							</div>
						</div>
					</div>
				</div>
				</div>
			</div>

			<div class="shell-fixed-footer">
				<?php include '../include/website_footer.php'; ?>
			</div>
		</div>
	</div>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
	<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
	<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
	<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
	<script>
	function toggleSidebar() {
		const sidebar = document.getElementById('sidebar');
		if (sidebar) {
			sidebar.classList.toggle('active');
		}
	}
	// SweetAlert Delete Confirmation
	function confirmDeleteUser(id) {
		if (typeof Swal !== 'undefined') {
			Swal.fire({
				title: 'Are you sure?',
				text: 'Do you really want to delete this user account?',
				icon: 'warning',
				showCancelButton: true,
				confirmButtonColor: '#d33',
				cancelButtonColor: '#3085d6',
				confirmButtonText: 'Yes, delete it!',
				cancelButtonText: 'Cancel'
			}).then((result) => {
				if (result.isConfirmed) {
					window.location.href = 'create_user.php?delete_user_id=' + id;
				}
			});
		} else {
			if (confirm('Do you really want to delete this user account?')) {
				window.location.href = 'create_user.php?delete_user_id=' + id;
			}
		}
	}
	document.addEventListener('DOMContentLoaded', function() {
		// Server-side errors popup
		<?php if (!empty($errors)): ?>
		if (typeof Swal !== 'undefined') {
			Swal.fire({
				title: 'Validation Error',
				html: '<ul class="text-start mb-0"><?php foreach ($errors as $error): ?><li><?php echo addslashes(htmlspecialchars($error)); ?></li><?php endforeach; ?></ul>',
				icon: 'error',
				confirmButtonText: 'OK',
				confirmButtonColor: '#7f2ab3'
			});
		}
		<?php endif; ?>

		// Server-side success popup
		<?php if (!empty($success)): ?>
		if (typeof Swal !== 'undefined') {
			Swal.fire({
				title: 'Success',
				text: '<?php echo addslashes(htmlspecialchars($success)); ?>',
				icon: 'success',
				confirmButtonText: 'OK',
				confirmButtonColor: '#7f2ab3'
			});
		}
		<?php endif; ?>

		// HM Fields Toggling and Loading for Create Form
		const roleSelect = document.getElementById('role');
		const hmFieldsContainer = document.getElementById('hm-fields-container');
		const talukaSelect = document.getElementById('taluka');
		const schoolSelect = document.getElementById('school_name');

		if (roleSelect) {
			roleSelect.addEventListener('change', function() {
				if (this.value === 'HM') {
					talukaSelect.required = true;
					schoolSelect.required = true;
				} else {
					talukaSelect.required = false;
					schoolSelect.required = false;
				}
			});
		}

		if (talukaSelect && schoolSelect) {
			talukaSelect.addEventListener('change', function() {
				const taluka = this.value;
				schoolSelect.innerHTML = '<option value="">Loading Schools...</option>';
				if (!taluka) {
					schoolSelect.innerHTML = '<option value="">Select School</option>';
					return;
				}

				const formData = new FormData();
				formData.append('taluka', taluka);

				fetch('api/taluka_details.php', {
					method: 'POST',
					body: formData
				})
				.then(response => response.json())
				.then(data => {
					schoolSelect.innerHTML = '<option value="">Select School</option>';
					if (data.schools && Array.isArray(data.schools)) {
						data.schools.forEach(school => {
							const opt = document.createElement('option');
							opt.value = school;
							opt.textContent = school;
							schoolSelect.appendChild(opt);
						});
					}
				})
				.catch(err => {
					console.error(err);
					schoolSelect.innerHTML = '<option value="">Error loading schools</option>';
				});
			});
		}

		// HM Fields Toggling and Loading for Edit Form
		const editRoleSelect = document.getElementById('edit_role');
		const editHmFieldsContainer = document.getElementById('edit-hm-fields-container');
		const editTalukaSelect = document.getElementById('edit_taluka');
		const editSchoolSelect = document.getElementById('edit_school_name');

		function toggleEditRoleFields(role, selectedTaluka = '', selectedSchool = '') {
			if (role === 'HM') {
				editTalukaSelect.required = true;
				editSchoolSelect.required = true;
			} else {
				editTalukaSelect.required = false;
				editSchoolSelect.required = false;
			}
			
			if (selectedTaluka) {
				editTalukaSelect.value = selectedTaluka;
				loadEditSchools(selectedTaluka, selectedSchool);
			} else {
				editTalukaSelect.value = '';
				editSchoolSelect.innerHTML = '<option value="">Select School</option>';
			}
		}

		function loadEditSchools(taluka, selectedSchool = '') {
			editSchoolSelect.innerHTML = '<option value="">Loading Schools...</option>';
			const formData = new FormData();
			formData.append('taluka', taluka);

			fetch('api/taluka_details.php', {
				method: 'POST',
				body: formData
			})
			.then(response => response.json())
			.then(data => {
				editSchoolSelect.innerHTML = '<option value="">Select School</option>';
				if (data.schools && Array.isArray(data.schools)) {
					data.schools.forEach(school => {
						const opt = document.createElement('option');
						opt.value = school;
						opt.textContent = school;
						if (school === selectedSchool) {
							opt.selected = true;
						}
						editSchoolSelect.appendChild(opt);
					});
				}
			})
			.catch(err => {
				console.error(err);
				editSchoolSelect.innerHTML = '<option value="">Error loading schools</option>';
			});
		}

		if (editRoleSelect) {
			editRoleSelect.addEventListener('change', function() {
				toggleEditRoleFields(this.value);
			});
		}

		if (editTalukaSelect) {
			editTalukaSelect.addEventListener('change', function() {
				loadEditSchools(this.value);
			});
		}

		// Form submit validation
		document.querySelectorAll('.create-user-form').forEach(form => {
			form.addEventListener('submit', function(event) {
				const isEditForm = form.getAttribute('action') === 'create_user.php';
				const rolePrefix = isEditForm ? 'edit_' : '';
				
				const roleEl = document.getElementById(rolePrefix + 'role');
				const nameEl = document.getElementById(rolePrefix + 'name');
				const usernameEl = document.getElementById(rolePrefix + 'username');
				const passwordEl = document.getElementById(rolePrefix + 'password');
				const talukaEl = document.getElementById(rolePrefix + 'taluka');
				const schoolEl = document.getElementById(isEditForm ? 'edit_school_name' : 'school_name');
				
				let errs = [];
				
				if (roleEl && !roleEl.value) {
					errs.push("Please select a role.");
				}
				if (nameEl && !nameEl.value.trim()) {
					errs.push("Full name is required.");
				}
				if (usernameEl) {
					const username = usernameEl.value.trim();
					if (!username) {
						errs.push("Username is required.");
					}
				}
				if (passwordEl && !passwordEl.value.trim()) {
					errs.push("Password is required.");
				}
				
				if (roleEl && roleEl.value === 'HM') {
					if (talukaEl && !talukaEl.value) {
						errs.push("Taluka is required for Headmaster.");
					}
					if (schoolEl && !schoolEl.value) {
						errs.push("School is required for Headmaster.");
					}
				}
				
				if (errs.length > 0) {
					event.preventDefault();
					if (typeof Swal !== 'undefined') {
						Swal.fire({
							title: 'Validation Error',
							html: '<ul class="text-start mb-0">' + errs.map(e => '<li>' + e + '</li>').join('') + '</ul>',
							icon: 'error',
							confirmButtonText: 'OK',
							confirmButtonColor: '#7f2ab3'
						});
					} else {
						alert(errs.join('\n'));
					}
				}
			});
		});

		// Edit User Trigger
		document.querySelectorAll('.edit-user-btn').forEach(function(btn) {
			btn.addEventListener('click', function() {
				const row = this.closest('tr');
				document.getElementById('edit_id').value = row.dataset.id;
				if (document.getElementById('edit_role')) {
					document.getElementById('edit_role').value = row.dataset.role;
				}
				if (document.getElementById('edit_name')) {
					document.getElementById('edit_name').value = row.dataset.name;
				}
				document.getElementById('edit_username').value = row.dataset.username;
				document.getElementById('edit_password').value = row.dataset.password;
				if (document.getElementById('edit_email')) {
					document.getElementById('edit_email').value = row.dataset.email;
				}
				if (document.getElementById('edit_mobile')) {
					document.getElementById('edit_mobile').value = row.dataset.mobile || '';
				}
				if (document.getElementById('edit_is_active')) {
					document.getElementById('edit_is_active').checked = (row.dataset.isActive === '1');
				}

				// Toggle fields and select/load taluka and school values
				toggleEditRoleFields(row.dataset.role, row.dataset.taluka, row.dataset.schoolName);

				const editModal = new bootstrap.Modal(document.getElementById('editUserModal'));
				editModal.show();
			});
		});

		// Back to Top functionality
		const contentDiv = document.getElementById('content');
		const backToTopBtn = document.getElementById('backToTopBtn');
		if (contentDiv && backToTopBtn) {
			contentDiv.addEventListener('scroll', function() {
				if (contentDiv.scrollTop > 300) {
					backToTopBtn.style.display = 'flex';
				} else {
					backToTopBtn.style.display = 'none';
				}
			});
			backToTopBtn.addEventListener('click', function() {
				contentDiv.scrollTo({
					top: 0,
					behavior: 'smooth'
				});
			});
		}
	});
	</script>

	<!-- Edit User Modal -->
	<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered">
			<div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
				<div class="modal-header text-white" style="background: linear-gradient(135deg, #7f2ab3 0%, #2d064d 100%); border-top-left-radius: 20px; border-top-right-radius: 20px;">
					<h5 class="modal-title fw-bold" id="editUserModalLabel"><i class="fa-solid fa-user-pen me-2"></i>Edit User Account</h5>
					<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
				</div>
				<form method="POST" action="create_user.php" class="create-user-form">
					<div class="modal-body p-4 bg-light">
						<input type="hidden" name="edit_id" id="edit_id">
						
						<div class="row g-3">
							<?php if ($hasRole): ?>
								<div class="col-12">
									<label class="form-label" for="edit_role">Role</label>
									<select id="edit_role" name="role" class="form-select" required>
										<option value="" selected hidden>Select</option>
										<option value="HM">HM</option>
										<option value="Sachiv">Sachiv</option>
									</select>
								</div>
							<?php endif; ?>
							<?php if ($hasName): ?>
								<div class="col-12">
									<label class="form-label" for="edit_name">Full Name</label>
									<input type="text" id="edit_name" name="name" class="form-control" placeholder="Enter full name" required>
								</div>
							<?php endif; ?>

							<div class="col-12" id="edit-hm-fields-container">
								<div class="mb-3">
									<label class="form-label" for="edit_taluka">Taluka</label>
									<select id="edit_taluka" name="taluka" class="form-select">
										<option value="">Select Taluka</option>
										<?php foreach ($talukas as $tal): ?>
											<option value="<?php echo htmlspecialchars($tal); ?>"><?php echo htmlspecialchars($tal); ?></option>
										<?php endforeach; ?>
									</select>
								</div>
								<div class="mb-3">
									<label class="form-label" for="edit_school_name">School</label>
									<select id="edit_school_name" name="school_name" class="form-select">
										<option value="">Select School</option>
									</select>
								</div>
							</div>
							<div class="col-12">
								<label class="form-label" for="edit_username">Username</label>
								<input type="text" id="edit_username" name="username" class="form-control" placeholder="Enter username" required>
							</div>
							<?php if ($hasMobile): ?>
								<div class="col-12">
									<label class="form-label" for="edit_mobile">Mobile Number</label>
									<input type="text" id="edit_mobile" name="mobile" class="form-control" placeholder="Enter mobile number">
								</div>
							<?php endif; ?>
							<div class="col-12">
								<label class="form-label" for="edit_password">Password</label>
								<input type="text" id="edit_password" name="password" class="form-control" placeholder="Enter password" required>
							</div>
							
							<?php if (in_array('email', $userColumns, true)): ?>
								<div class="col-12">
									<label class="form-label" for="edit_email">Email Address</label>
									<input type="email" id="edit_email" name="email" class="form-control" placeholder="Enter email address">
								</div>
							<?php endif; ?>

							<?php if ($hasIsActive): ?>
								<div class="col-12">
									<div class="form-check my-2">
										<input class="form-check-input" type="checkbox" id="edit_is_active" name="is_active">
										<label class="form-check-label fw-bold" for="edit_is_active">Active Account</label>
									</div>
								</div>
							<?php endif; ?>
						</div>
					</div>
					<div class="modal-footer bg-light" style="border-bottom-left-radius: 20px; border-bottom-right-radius: 20px;">
						<button type="button" class="btn btn-secondary btn-sm px-4" data-bs-dismiss="modal" data-i18n="modalClose">Close</button>
						<button type="submit" name="update_user" class="btn btn-admin btn-sm px-4" style="background: linear-gradient(135deg, #7f2ab3 0%, #2d064d 100%); border: none;" data-i18n="btnSaveChanges">Save Changes</button>
					</div>
				</form>
			</div>
		</div>
	</div>

	<!-- Language Translation JavaScript -->
	<script>
		const langStrings = {
			navTitle: { mar: 'युझर तयार करा', eng: 'Create User' },
			pageTitle: { mar: 'युझर व्यवस्थापन', eng: 'Admin User Management' },
			pageSubtitle: { mar: 'नवीन युझर अकाऊंट तयार करा आणि सिस्टम युझर्सची यादी व्यवस्थापित करा.', eng: 'Create user accounts and manage the master users list.' },
			alertAdminOnly: { mar: 'मर्यादित प्रवेश: आपण युझर्सची यादी पाहू शकता. नवीन युझर तयार करण्यासाठी ॲडमीन प्रवेश आवश्यक आहे.', eng: 'Limited access mode: you can view existing users. Creating users requires administrator access.' },
			cardTitle: { mar: 'नवीन युझर तयार करा', eng: 'Create New User' },
			lblSchoolName: { mar: 'शाळेचे नाव', eng: 'School Name' },
			lblRole: { mar: 'भूमिका / पद', eng: 'Role' },
			lblFullName: { mar: 'पूर्ण नाव', eng: 'Full Name' },
			lblUsername: { mar: 'युझरनेम', eng: 'Username' },
			lblMobile: { mar: 'मोबाईल नंबर', eng: 'Mobile Number' },
			lblEmail: { mar: 'ईमेल पत्ता', eng: 'Email Address' },
			lblPassword: { mar: 'पासवर्ड', eng: 'Password' },
			lblActive: { mar: 'सक्रिय', eng: 'Active' },
			btnCreateAccount: { mar: 'अकाऊंट तयार करा', eng: 'Create User' },
			lblUsersList: { mar: 'सिस्टम युझर्सची यादी', eng: 'Users Master Table' },
			usersCountLabel: { mar: 'युझर्स', eng: 'users' },
			thUserId: { mar: 'आयडी', eng: 'Id' },
			thStatus: { mar: 'स्थिती', eng: 'Status' },
			thActions: { mar: 'कृती', eng: 'Actions' },
			lblNoUsersFound: { mar: 'कोणतेही युझर्स आढळले नाहीत.', eng: 'No users found.' },
			statusActive: { mar: 'सक्रिय', eng: 'Active' },
			statusInactive: { mar: 'निष्क्रिय', eng: 'Inactive' },
			optNone: { mar: 'काही नाही / लागू नाही', eng: 'None / N/A' },
			optSelectRole: { mar: 'निवडा', eng: 'Select' },
			modalClose: { mar: 'बंद करा', eng: 'Close' },
			btnSaveChanges: { mar: 'बदल जतन करा', eng: 'Save Changes' },
			
			sideDashboard: { mar: 'CEO डॅशबोर्ड', eng: 'CEO Dashboard' },
			sideCreateStages: { mar: 'टप्पे तयार करा', eng: 'Create Stages' },
			sideStagesReport: { mar: 'टप्प्यांचा अहवाल', eng: 'Stages Report' },
			sideWorkReport: { mar: 'कामाचा अहवाल', eng: 'Work Report' },
			sideFundingReport: { mar: 'निधी अहवाल', eng: 'Funding Report' },
			sideCreateUser: { mar: 'युझर तयार करा', eng: 'Create User' },
			sideFundUtil: { mar: 'निधी वापर तपशील', eng: 'Fund Utilization Details' }
		};

		function setLanguage(lang) {
			document.querySelectorAll('[data-i18n]').forEach(el => {
				const key = el.getAttribute('data-i18n');
				if (langStrings[key] && langStrings[key][lang]) {
					el.textContent = langStrings[key][lang];
				}
			});

			// Toggle active class on language toggle buttons
			const marBtn = document.getElementById('langMarBtn');
			const engBtn = document.getElementById('langEngBtn');
			if (marBtn && engBtn) {
				marBtn.classList.toggle('btn-primary', lang === 'mar');
				marBtn.classList.toggle('btn-outline-primary', lang !== 'mar');
				engBtn.classList.toggle('btn-primary', lang === 'eng');
				engBtn.classList.toggle('btn-outline-primary', lang !== 'eng');
			}
		}

		document.addEventListener('DOMContentLoaded', function() {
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

			let userTable = null;
			function initUserTable(lang) {
				if ($.fn.DataTable.isDataTable('#usersTable')) {
					$('#usersTable').DataTable().destroy();
				}
				
				let dtLanguage = {};
				if (lang === 'mar') {
					dtLanguage = {
						lengthMenu: "दाखवा _MENU_ नोंदी",
						search: "शोधा:",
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
					};
				} else {
					dtLanguage = {
						lengthMenu: "Show _MENU_ entries",
						search: "Search:",
						info: "Showing _START_ to _END_ of _TOTAL_ entries",
						infoEmpty: "Showing 0 to 0 of 0 entries",
						infoFiltered: "(filtered from _MAX_ total entries)",
						paginate: {
							first: "First",
							last: "Last",
							next: "Next >",
							previous: "< Previous"
						},
						zeroRecords: "No matching records found"
					};
				}

				userTable = $('#usersTable').DataTable({
					pageLength: 10,
					searching: true,
					ordering: true,
					order: [[0, 'desc']],
					info: true,
					paging: true,
					language: dtLanguage
				});
			}

			const marBtn = document.getElementById('langMarBtn');
			const engBtn = document.getElementById('langEngBtn');
			if (marBtn && engBtn) {
				marBtn.addEventListener('click', () => {
					localStorage.setItem('ceoLang', 'mar');
					setLanguage('mar');
					initUserTable('mar');
				});
				engBtn.addEventListener('click', () => {
					localStorage.setItem('ceoLang', 'eng');
					setLanguage('eng');
					initUserTable('eng');
				});
			}

			const savedLang = localStorage.getItem('ceoLang') || 'mar';
			setLanguage(savedLang);
			initUserTable(savedLang);
		});
	</script>

	<!-- Back to Top Button -->
	<button type="button" id="backToTopBtn" title="Back to Top">
		<i class="fa-solid fa-arrow-up"></i>
	</button>
</body>
</html>
