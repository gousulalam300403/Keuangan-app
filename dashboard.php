<?php
require_once 'includes/header.php';
require_once 'includes/auth_check.php';

// Hitung saldo
$user_id = $_SESSION['user_id'];
$current_month = date('Y-m');

// Total pemasukan bulan ini
$stmt = $pdo->prepare("SELECT COALESCE(SUM(jumlah), 0) as total FROM transaksi 
                      WHERE user_id = ? AND jenis = 'pemasukan' AND DATE_FORMAT(tanggal, '%Y-%m') = ?");
$stmt->execute([$user_id, $current_month]);
$pemasukan = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total pengeluaran bulan ini
$stmt = $pdo->prepare("SELECT COALESCE(SUM(jumlah), 0) as total FROM transaksi 
                      WHERE user_id = ? AND jenis = 'pengeluaran' AND DATE_FORMAT(tanggal, '%Y-%m') = ?");
$stmt->execute([$user_id, $current_month]);
$pengeluaran = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Saldo bulan ini
$saldo = $pemasukan - $pengeluaran;

// Transaksi terbaru
$stmt = $pdo->prepare("SELECT * FROM transaksi 
                      WHERE user_id = ? 
                      ORDER BY tanggal DESC, created_at DESC 
                      LIMIT 5");
$stmt->execute([$user_id]);
$transaksi_terbaru = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Data untuk chart (pengeluaran per kategori bulan ini)
$stmt = $pdo->prepare("SELECT kategori, SUM(jumlah) as total 
                      FROM transaksi 
                      WHERE user_id = ? AND jenis = 'pengeluaran' AND DATE_FORMAT(tanggal, '%Y-%m') = ?
                      GROUP BY kategori");
$stmt->execute([$user_id, $current_month]);
$pengeluaran_kategori = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Siapkan data untuk chart
$labels = [];
$data = [];
$colors = ['#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40', '#FF6384', '#C9CBCF'];

foreach ($pengeluaran_kategori as $index => $item) {
    $labels[] = $item['kategori'];
    $data[] = $item['total'];
}
?>

<div class="row">
    <div class="col-md-4">
        <div class="card bg-success text-white mb-4">
            <div class="card-body">
                <h5 class="card-title">Pemasukan Bulan Ini</h5>
                <h3 class="card-text"><?php echo formatRupiah($pemasukan); ?></h3>
            </div>
            <div class="card-footer">
                <i class="fas fa-arrow-up me-1"></i> Pendapatan
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card bg-danger text-white mb-4">
            <div class="card-body">
                <h5 class="card-title">Pengeluaran Bulan Ini</h5>
                <h3 class="card-text"><?php echo formatRupiah($pengeluaran); ?></h3>
            </div>
            <div class="card-footer">
                <i class="fas fa-arrow-down me-1"></i> Pengeluaran
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card bg-info text-white mb-4">
            <div class="card-body">
                <h5 class="card-title">Saldo Bulan Ini</h5>
                <h3 class="card-text"><?php echo formatRupiah($saldo); ?></h3>
            </div>
            <div class="card-footer">
                <i class="fas fa-wallet me-1"></i> Saldo
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title">Grafik Pengeluaran per Kategori (<?php echo getBulan(date('m')); ?>)</h5>
            </div>
            <div class="card-body">
                <canvas id="chartPengeluaran" height="250"></canvas>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title">Transaksi Terbaru</h5>
                <a href="transaksi.php" class="btn btn-sm btn-primary">Lihat Semua</a>
            </div>
            <div class="card-body p-0">
                <?php if (count($transaksi_terbaru) > 0): ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($transaksi_terbaru as $transaksi): ?>
                    <li class="list-group-item">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6 class="mb-0"><?php echo $transaksi['deskripsi']; ?></h6>
                                <small class="text-muted"><?php echo $transaksi['kategori']; ?> • <?php echo date('d M Y', strtotime($transaksi['tanggal'])); ?></small>
                            </div>
                            <div class="text-<?php echo $transaksi['jenis'] == 'pemasukan' ? 'success' : 'danger'; ?>">
                                <?php echo $transaksi['jenis'] == 'pemasukan' ? '+' : '-'; ?>
                                <?php echo formatRupiah($transaksi['jumlah']); ?>
                            </div>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php else: ?>
                <div class="text-center py-4">
                    <i class="fas fa-receipt fa-3x text-muted mb-2"></i>
                    <p class="text-muted">Belum ada transaksi</p>
                    <a href="transaksi.php" class="btn btn-primary">Tambah Transaksi</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var ctx = document.getElementById('chartPengeluaran').getContext('2d');
    var chart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode($labels); ?>,
            datasets: [{
                data: <?php echo json_encode($data); ?>,
                backgroundColor: <?php echo json_encode(array_slice($colors, 0, count($labels))); ?>,
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>