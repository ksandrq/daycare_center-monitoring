<?php
session_start();
if (!isset($_SESSION['username'])) { header("Location: index.php"); exit(); }
include("connection.php");

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id > 0) {
   
    $stmt = mysqli_prepare($conn, "DELETE FROM parent WHERE parent_id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    @mysqli_stmt_execute($stmt);
}
header("Location: parents.php");
exit();


