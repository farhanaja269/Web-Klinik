<?php
function logError($conn, $message, $level = 'danger') {
    $stmt = mysqli_prepare($conn, "INSERT INTO error_logs (message, level) VALUES (?, ?)");
    mysqli_stmt_bind_param($stmt, "ss", $message, $level);
    mysqli_stmt_execute($stmt);
}