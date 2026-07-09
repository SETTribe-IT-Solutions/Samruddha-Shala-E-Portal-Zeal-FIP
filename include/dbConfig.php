<?php

$host = "82.25.121.144";
$username = "u196817721_S_Eportal_U";
$password = "Sam_shalaEportal@2026";
$database = "u196817721_S_shalaEportal";

// Create connection
$conn = mysqli_connect($host, $username, $password, $database);

// Check connection
if (!$conn) {
    die(
        "<h3 style='color:red'>
        ❌ Database Connection Failed<br>
        Error: " . mysqli_connect_error() . "
        </h3>"
    );
}

// Set character set
mysqli_set_charset($conn, "utf8");

// Check and add otp column if it doesn't exist
$checkOtp = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'otp'");
if ($checkOtp && mysqli_num_rows($checkOtp) == 0) {
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN otp VARCHAR(10) NULL");
}

// Check and add otp_expiry column if it doesn't exist
$checkOtpExpiry = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'otp_expiry'");
if ($checkOtpExpiry && mysqli_num_rows($checkOtpExpiry) == 0) {
    mysqli_query($conn, "ALTER TABLE users ADD COLUMN otp_expiry DATETIME NULL");
}

// Migration of default usernames to mobile numbers
mysqli_query($conn, "UPDATE users SET username = '9876543211' WHERE username = 'CEO'");
mysqli_query($conn, "UPDATE users SET username = '9876543212' WHERE username = 'Sachiv'");
mysqli_query($conn, "UPDATE users SET username = '9876543210' WHERE username = 'HM'");
mysqli_query($conn, "UPDATE users SET username = '9876543213' WHERE username = 'sachiv1234'");

// Success message
// echo "<h3 style='color:green'>
// ✅ Database Connected Successfully
// </h3>";


?>