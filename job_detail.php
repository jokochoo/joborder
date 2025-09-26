<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

if (file_exists(__DIR__ . '/config.php')) {
    include __DIR__ . '/config.php';
} else {
    include __DIR__ . '/db.php';
}

// Pastikan ada parameter id
if (!isset($_GET['id'])) {
    die("Error: ID job tidak ditemukan.");
}

$id = intval($_GET['id']);
$query = $conn->prepare("SELECT * FROM job_orders WHERE id = ?");
$query->bind_param("i", $id);
$query->execute();
$result = $query->get_result();

if ($result->num_rows == 0) {
    die("Error: Data job tidak ditemukan.");
}

$job = $result->fetch_assoc();

// Data IT Person (misal ambil dari tabel it_person)
$it_persons = [];
$resIT = $conn->query("SELECT name FROM it_person ORDER BY name ASC");
while ($row = $resIT->fetch_assoc()) {
    $it_persons[] = $row['name'];
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Detail Job Order</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="card shadow-sm">
        <div class="card-body">
            <h3 class="card-title mb-3">Detail Job Order</h3>
            <form method="post" action="job_detail_update.php" enctype="multipart/form-data">
                <input type="hidden" name="id" value="<?= $job['id'] ?>">

                <div class="mb-3">
                    <label class="form-label">User</label>
                    <input type="text" class="form-control" value="<?= htmlspecialchars($job['user']) ?>" readonly>
                </div>

                <div class="mb-3">
                    <label class="form-label">Department</label>
                    <input type="text" class="form-control" value="<?= htmlspecialchars($job['department']) ?>" readonly>
                </div>

                <div class="mb-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="baru" <?= $job['status']=='baru'?'selected':'' ?>>Baru</option>
                        <option value="proses" <?= $job['status']=='proses'?'selected':'' ?>>Proses</option>
                        <option value="selesai" <?= $job['status']=='selesai'?'selected':'' ?>>Selesai</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">IT Person</label>
                    <select name="it_person[]" class="form-select" required>
                        <?php foreach ($it_persons as $p): ?>
                            <option value="<?= $p ?>" <?= in_array($p, explode(',', $job['it_person'])) ? 'selected' : '' ?>>
                                <?= $p ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-muted">Tekan CTRL (atau CMD di Mac) untuk pilih lebih dari satu.</small>
                </div>

                <div class="mb-3">
                    <label class="form-label">Catatan IT</label>
                    <textarea name="notes" class="form-control" rows="3"><?= htmlspecialchars($job['notes']) ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Upload Dokumentasi</label>
                    <input type="file" name="documentation" class="form-control">
                    <?php if (!empty($job['documentation'])): ?>
                        <p class="mt-2">File saat ini: 
                            <a href="uploads/<?= htmlspecialchars($job['documentation']) ?>" target="_blank">
                                <?= htmlspecialchars($job['documentation']) ?>
                            </a>
                        </p>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn btn-success">Simpan</button>
                <a href="admin_dashboard.php" class="btn btn-secondary">Kembali</a>
            </form>
        </div>
    </div>
</div>
</body>
</html>
