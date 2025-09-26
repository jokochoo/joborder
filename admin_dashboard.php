<?php
session_start();
include "config.php";

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

// statistik status
$stats = ['baru'=>0,'proses'=>0,'selesai'=>0];
$res = $conn->query("SELECT status, COUNT(*) as c FROM job_orders GROUP BY status");
while($r=$res->fetch_assoc()){ $stats[$r['status']] = $r['c']; }
$baru=$stats['baru']; $proses=$stats['proses']; $selesai=$stats['selesai'];

// preview job
$preview = $conn->query("SELECT * FROM job_orders ORDER BY created_at DESC LIMIT 10");

// it person
$it_counts=[]; $res2=$conn->query("SELECT it_person FROM job_orders");
while($r2=$res2->fetch_assoc()){
  $list=explode(',',$r2['it_person']);
  foreach($list as $p){ $p=trim($p); if($p){ $it_counts[$p]=($it_counts[$p]??0)+1; } }
}
$total_jobs=array_sum($it_counts);

// weekly
$weekly_labels=[];$weekly_data=[];
$res=$conn->query("SELECT DATE(created_at) as t,COUNT(*) as j FROM job_orders WHERE created_at>=DATE_SUB(CURDATE(),INTERVAL 6 DAY) GROUP BY t ORDER BY t");
while($rw=$res->fetch_assoc()){ $weekly_labels[]=$rw['t']; $weekly_data[]=$rw['j']; }

// monthly
$monthly_labels=[];$monthly_data=[];
$res=$conn->query("SELECT DATE_FORMAT(created_at,'%b %Y') as m,COUNT(*) as j FROM job_orders WHERE created_at>=DATE_SUB(CURDATE(),INTERVAL 12 MONTH) GROUP BY m ORDER BY MIN(created_at)");
while($rm=$res->fetch_assoc()){ $monthly_labels[]=$rm['m']; $monthly_data[]=$rm['j']; }

// dept
$dept_labels=[];$dept_data=[];
$res=$conn->query("SELECT department,COUNT(*) as j FROM job_orders GROUP BY department");
while($rd=$res->fetch_assoc()){ $dept_labels[]=$rd['department']; $dept_data[]=$rd['j']; }
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Dashboard Job Order</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
body{background:#f9fafb;}
.card{border:none;border-radius:1rem;box-shadow:0 4px 8px rgba(0,0,0,0.05);}
.card h6{font-weight:600;margin-bottom:.8rem;}
</style>
</head>
<body>
<div class="container py-4">

  <!-- header -->
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold">📊 Dashboard Job Order</h2>
    <div>
      <span class="me-3">Halo, <strong><?= htmlspecialchars($_SESSION['admin']) ?></strong></span>
      <a href="logout.php" class="btn btn-sm btn-outline-danger">Logout</a>
    </div>
  </div>

  <!-- stats -->
  <div class="row text-center mb-4">
    <div class="col-md-4"><div class="card p-3"><h6>Baru</h6><h3 class="text-danger"><?= $baru ?></h3></div></div>
    <div class="col-md-4"><div class="card p-3"><h6>Proses</h6><h3 class="text-warning"><?= $proses ?></h3></div></div>
    <div class="col-md-4"><div class="card p-3"><h6>Selesai</h6><h3 class="text-success"><?= $selesai ?></h3></div></div>
  </div>

  <!-- preview job dulu -->
  <div class="card p-3 mb-4">
    <h6>Job Terbaru</h6>
    <table class="table table-striped">
      <thead class="table-dark"><tr><th>#</th><th>Job</th><th>User</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php $no=1; while($j=$preview->fetch_assoc()):
        $badge=$j['status']=='baru'?'bg-danger':($j['status']=='proses'?'bg-warning text-dark':'bg-success'); ?>
        <tr>
          <td><?= $no++ ?></td>
          <td><?= "JOB-".str_pad($j['id'],4,'0',STR_PAD_LEFT) ?></td>
          <td><?= htmlspecialchars($j['user_name']??$j['user']??'') ?></td>
          <td><span class="badge <?= $badge ?>"><?= ucfirst($j['status']) ?></span></td>
          <td><a href="job_detail.php?id=<?= $j['id'] ?>" class="btn btn-sm btn-outline-primary">Detail</a></td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>

  <!-- grafik status & dept -->
  <div class="row mb-4">
    <div class="col-lg-6"><div class="card p-3"><h6>Status Job</h6><canvas id="statusChart"></canvas></div></div>
    <div class="col-lg-6"><div class="card p-3" style="max-height:360px;"><h6>Department Order</h6><canvas id="deptChart"></canvas></div></div>
  </div>

  <!-- grafik weekly & monthly -->
  <div class="row mb-4">
    <div class="col-lg-6"><div class="card p-3"><h6>Mingguan (7 Hari)</h6><canvas id="weeklyChart"></canvas></div></div>
    <div class="col-lg-6"><div class="card p-3"><h6>Bulanan (12 Bulan)</h6><canvas id="monthlyChart"></canvas></div></div>
  </div>

  <!-- it person -->
  <div class="row mb-4">
    <div class="col"><div class="card p-3">
      <h6>IT Person (Jumlah Job)</h6>
      <ul class="list-group">
      <?php foreach($it_counts as $name=>$cnt): 
        $percent=$total_jobs?round(($cnt/$total_jobs)*100,1):0; ?>
        <li class="list-group-item d-flex justify-content-between align-items-center">
          <?= htmlspecialchars($name) ?>
          <span class="badge bg-primary"><?= $cnt ?> (<?= $percent ?>%)</span>
        </li>
      <?php endforeach; ?>
      </ul>
    </div></div>
  </div>

</div>

<script>
// status
new Chart(document.getElementById('statusChart'),{
  type:'bar',
  data:{
    labels:['Baru','Proses','Selesai'],
    datasets:[{
      data:[<?= $baru ?>,<?= $proses ?>,<?= $selesai ?>],
      backgroundColor:['#dc3545','#ffc107','#28a745']
    }]
  },
  options:{plugins:{legend:{display:false}}}
});

// dept pie (lebih kecil)
new Chart(document.getElementById('deptChart'),{
  type:'doughnut',
  data:{labels:<?= json_encode($dept_labels) ?>,
    datasets:[{data:<?= json_encode($dept_data) ?>,
      backgroundColor:['#f87171','#facc15','#34d399','#60a5fa','#a78bfa','#fb923c']}]},
  options:{plugins:{legend:{position:'right'}}}
});

// weekly
new Chart(document.getElementById('weeklyChart'),{
  type:'line',
  data:{labels:<?= json_encode($weekly_labels) ?>,
    datasets:[{label:'Job Orders',data:<?= json_encode($weekly_data) ?>,
      fill:true,borderColor:'#3b82f6',backgroundColor:'rgba(59,130,246,0.2)',tension:0.3}]}
});

// monthly
new Chart(document.getElementById('monthlyChart'),{
  type:'bar',
  data:{labels:<?= json_encode($monthly_labels) ?>,
    datasets:[{label:'Job Orders',data:<?= json_encode($monthly_data) ?>,
      backgroundColor:'#10b981'}]}
});
</script>
</body>
</html>
