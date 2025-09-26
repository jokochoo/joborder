<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id         = $_POST['id'];
    $status     = $_POST['status'];
    $it_person  = isset($_POST['it_person']) ? implode(", ", $_POST['it_person']) : "";
    $it_notes   = $_POST['it_notes'];
    $documentation = "";

    if (!empty($_FILES['documentation']['name'])) {
        $targetDir = "uploads/";
        if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);
        $fileName = time() . "_" . basename($_FILES["documentation"]["name"]);
        $targetFilePath = $targetDir . $fileName;
        if (move_uploaded_file($_FILES["documentation"]["tmp_name"], $targetFilePath)) {
            $documentation = $fileName;
        }
    }

    if ($documentation !== "") {
        $sql = "UPDATE job_orders SET status=?, it_person=?, it_notes=?, documentation=? WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssi", $status, $it_person, $it_notes, $documentation, $id);
    } else {
        $sql = "UPDATE job_orders SET status=?, it_person=?, it_notes=? WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssi", $status, $it_person, $it_notes, $id);
    }

    if ($stmt->execute()) {
        header("Location: admin_dashboard.php");
        exit;
    } else {
        echo "Error: " . $conn->error;
    }
}
?>