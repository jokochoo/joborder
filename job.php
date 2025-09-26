<?php
include 'config.php';

$message = "";
$queueNumber = null;

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['description'])) {
    $user = $_POST['user'];
    $department = $_POST['department'];
    $type = $_POST['type'];
    $description = $_POST['description'];



    $stmt = $conn->prepare("INSERT INTO job_orders (user, department, type, description, status, created_at) VALUES (?, ?, ?, ?, 'baru', NOW())");
    $stmt->bind_param("ssss", $user, $department, $type, $description);
    if ($stmt->execute()) {
        // hitung antrian berdasarkan job yang masih "baru" atau "proses"
        $q = $conn->query("SELECT COUNT(*) AS queue FROM job_orders WHERE status != 'selesai'");
        $row = $q->fetch_assoc();
        $queueNumber = $row['queue'];

        $message = "Terima kasih <b>$user</b>! Job order berhasil dibuat.";
    } else {
        $message = "Terjadi kesalahan: " . $conn->error;
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Form Job Order</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-6">

            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">Form Job Order</h4>
                </div>
                <div class="card-body">

                    <?php if ($message): ?>
                        <div class="alert alert-success">
                            <?= $message ?><br>
                            <?php if ($queueNumber): ?>
                                Mohon menunggu, Anda berada dalam <b>antrian ke-<?= $queueNumber ?></b> dari pekerjaan yang sedang berjalan.
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label">Nama User</label>
                            <input type="text" name="user" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Departemen</label>
                            <select name="department" class="form-select" required>
                                <option value="">-- Pilih Departemen --</option>
                                <option value="GA">GA</option>
                                <option value="HRD">HRD</option>
                                <option value="IT">IT</option>
                                <option value="Finance">Finance</option>
                                <option value="Marketing">Marketing</option>
                                <!-- Bisa tambahkan manual sesuai kebutuhan -->
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Jenis Permintaan</label>
                            <select name="type" class="form-select" required>
                                <option value="">-- Pilih Jenis --</option>
                                <option value="Complain">Complain</option>
                                <option value="Instalasi">Instalasi</option>
                                <option value="Permintaan">Permintaan</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Deskripsi</label>
                            <textarea name="description" rows="3" class="form-control" required></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Kirim Job Order</button>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>
</body>
</html>
