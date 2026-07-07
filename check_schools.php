<?php
$conn = new mysqli('82.25.121.144', 'u196817721_S_Eportal_U', 'Sam_shalaEportal@2026', 'u196817721_S_shalaEportal');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "=== TALUKAS SCHOOL DATA ===\n";
$res = $conn->query("SELECT * FROM talukas_school_data LIMIT 15");
while ($r = $res->fetch_assoc()) {
    print_r($r);
}

$conn->close();
?>
