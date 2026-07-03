<?php
session_start();
require_once '../include/dbConfig.php';

if (empty($_SESSION['user_id']) || empty($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

if ($_SESSION['role'] !== 'HM') {
    header("Location: hm_dashboard.php");
    exit();
}

// 1. Ensure the table exists by cloning the amount_utilization table if it doesn't
$conn->query("CREATE TABLE IF NOT EXISTS hm_fund_details LIKE amount_utilization");

// 2. Process form submission
if(isset($_POST['save']))
{
    $hm_id = $_SESSION['user_id'];

    $work_type         = $_POST['work_type'];
    $fund_source       = $_POST['fund_source'];
    $approved_amount   = $_POST['approved_amount'];
    $work_name         = $_POST['work_name'];
    $initial_remark    = $_POST['initial_remark'];

    $expense_amounts = $_POST['amount_spent'] ?? [];
    $expense_dates   = $_POST['utilization_date'] ?? [];
    $expense_remarks = $_POST['utilization_remark'] ?? [];

    $total_spent = 0;

    foreach($expense_amounts as $amount)
    {
        $total_spent += (float)$amount;
    }

    if($total_spent > $approved_amount)
    {
        echo "<script>
                alert('Amount spent cannot exceed approved amount');
                window.history.back();
              </script>";
        exit();
    }

    for($i=0; $i<count($expense_amounts); $i++)
    {
        $amount         = $expense_amounts[$i];
        $expense_date   = $expense_dates[$i];
        $expense_remark = $expense_remarks[$i];

        $sql = "INSERT INTO hm_fund_details
                (
                    hm_id,
                    work_type,
                    fund_source,
                    sanctioned_amount,
                    work_name,
                    remarks,
                    amount_spent,
                    expense_date,
                    expense_remark
                )
                VALUES
                (
                    ?,?,?,?,?,?,?,?,?
                )";

        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param(
                "issdssdss",
                $hm_id,
                $work_type,
                $fund_source,
                $approved_amount,
                $work_name,
                $initial_remark,
                $amount,
                $expense_date,
                $expense_remark
            );
            $stmt->execute();
            $stmt->close();
        }
    }

    header("Location: hm_fund_details.php?status=success");
    exit();
}
?>
