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

$result = $conn->query("SELECT * FROM job_orders ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Daftar Semua Job Orders</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3>Daftar Semua Job Orders</h3>
        <a href="admin_dashboard.php" class="btn btn-secondary btn-sm">Kembali</a>
    </div>

    <table class="table table-bordered table-striped">
        <thead class="table-dark">
            <tr>
                <th>#</th>
                <th>Nomor Job</th>
                <th>User</th>
                <th>Department</th>
                <th>Jenis</th>
                <th>Status</th>
                <th>IT Person</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($result && $result->num_rows > 0): 
            $no=1;
            while ($row = $result->fetch_assoc()): 
                $badgeClass = $row['status']=='baru' ? 'bg-danger' : ($row['status']=='proses' ? 'bg-warning text-dark' : 'bg-success');
        ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= "JOB-" . str_pad($row['id'], 4, "0", STR_PAD_LEFT) ?></td>
                <td><?= htmlspecialchars($row['user']) ?></td>
                <td><?= htmlspecialchars($row['department']) ?></td>
                <td><?= htmlspecialchars($row['type']) ?></td>
                <td><span class="badge <?= $badgeClass ?>"><?= ucfirst($row['status']) ?></span></td>
                <td><?= htmlspecialchars($row['it_person']) ?></td>
                <td><a href="job_detail.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-primary">Detail</a></td>
            </tr>
        <?php endwhile; else: ?>
            <tr><td colspan="8" class="text-center">Belum ada job order.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
</body>
</html>
