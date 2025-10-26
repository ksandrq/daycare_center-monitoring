<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}
include("connection.php");

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    
$inUseRes = mysqli_query($conn, "SELECT COUNT(*) AS c FROM child WHERE class_id = $id");

    if ($inUseRes) {
        $row = mysqli_fetch_assoc($inUseRes);
        $inUse = (int)$row['c'];
    }

    if ($inUse > 0) {
        header("Location: classrooms.php?error=inuse");
        exit();
    }

   
    $stmt = mysqli_prepare($conn, "DELETE FROM classroom WHERE class_id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
}

header("Location: classrooms.php");
exit();
?>
