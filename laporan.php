<?php
require_once 'includes/header.php';
require_once 'includes/auth_check.php';

$user_id = $_SESSION['user_id'];
$current_year = date('Y');
$selected_year = isset($_GET['tahun']) ? $_GET['tahun'] : $current_year;
$selected_month = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');

// Ambil tahun yang tersedia dari transaksi
$stmt = $pdo->prepare("SELECT DISTINCT YEAR(tanggal) as tahun 
                      FROM transaksi 
                      WHERE user_id = ? 
                      ORDER BY tahun DESC");
$stmt->execute([$user_id]);
$tahun_list = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Jika tidak ada transaksi, set default ke tahun sekarang
if (empty($tahun_list)) {
    $tahun_list = [$current_year];
}

// Data untuk chart bulanan
$bulan_list = [];
$pemasukan_bulanan = [];
$pengeluaran_bulanan = [];

for ($i = 1; $i <= 12; $i++) {
    $bulan = str_pad($i, 2, '0', STR_PAD_LEFT);
    $bulan_list[] = getBulan($bulan);
    
    // Pemasukan bulanan
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(jumlah), 0) as total 
                          FROM transaksi 
                          WHERE user_id = ? AND jenis = 'pemasukan' 
                          AND YEAR(tanggal) = ? AND MONTH(tanggal) = ?");
    $stmt->execute([$user_id, $selected_year, $bulan]);
    $pemasukan_bulanan[] = $stmt->fetch(PDO::FETCH_COLUMN);
    
    // Pengeluaran bulanan
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(jumlah), 0) as total 
                          FROM transaksi 
                          WHERE user_id = ? AND jenis = 'pengeluaran' 
                          AND YEAR(tanggal) = ? AND MONTH(tanggal) = ?");
    $stmt->execute([$user_id, $selected_year, $bulan]);
    $pengeluaran_bulanan[] = $stmt->fetch(PDO::FETCH_COLUMN);
}

// Data untuk chart kategori bulan ini
$stmt = $pdo->prepare("SELECT kategori, SUM(jumlah) as total 
                      FROM transaksi 
                      WHERE user_id = ? AND jenis = 'pengeluaran' 
                      AND YEAR(tanggal) = ? AND MONTH(tanggal) = ?
                      GROUP BY kategori 
                      ORDER BY total DESC");
$stmt->execute([$user_id, $selected_year, $selected_month]);
$pengeluaran_kategori = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Siapkan data untuk chart
$kategori_labels = [];
$kategori_data = [];
$colors = ['#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40', '#FF6384', '#C9CBCF'];

foreach ($pengeluaran_kategori as $index => $item) {
    $kategori_labels[] = $item['kategori'];
    $kategori_data[] = $item['total'];
}

// Transaksi bulan ini
$stmt = $pdo->prepare("SELECT * FROM transaksi 
                      WHERE user_id = ? 
                      AND YEAR(tanggal) = ? AND MONTH(tanggal) = ?
                      ORDER BY tanggal DESC, created_at DESC");
$stmt->execute([$user_id, $selected_year, $selected_month]);
$transaksi_bulanan = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Total pemasukan dan pengeluaran bulan ini
$total_pemasukan = array_sum($pemasukan_bulanan);
$total_pengeluaran = array_sum($pengeluaran_bulanan);
$saldo_bulanan = $total_pemasukan - $total_pengeluaran;
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4>Laporan Keuangan</h4>
    <form method="get" class="row g-2">
        <div class="col-auto">
            <select class="form-select" name="tahun" onchange="this.form.submit()">
                <?php foreach ($tahun_list as $tahun): ?>
                <option value="<?php echo $tahun; ?>" <?php echo $tahun == $selected_year ? 'selected' : ''; ?>>
                    <?php echo $tahun; ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-auto">
            <select class="form-select" name="bulan" onchange="this.form.submit()">
                <?php for ($i = 1; $i <= 12; $i++): 
                    $bulan = str_pad($i, 2, '0', STR_PAD_LEFT);
                ?>
                <option value="<?php echo $bulan; ?>" <?php echo $bulan == $selected_month ? 'selected' : ''; ?>>
                    <?php echo getBulan($bulan); ?>
                </option>
                <?php endfor; ?>
            </select>
        </div>
    </form>
</div>

<div class="row mb-4">
    <div class="col-md-4">
        <div class="card bg-success text-white">
            <div class="card-body text-center">
                <h5>Pemasukan</h5>
                <h3><?php echo formatRupiah($total_pemasukan); ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card bg-danger text-white">
            <div class="card-body text-center">
                <h5>Pengeluaran</h5>
                <h3><?php echo formatRupiah($total_pengeluaran); ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card bg-info text-white">
            <div class="card-body text-center">
                <h5>Saldo</h5>
                <h3><?php echo formatRupiah($saldo_bulanan); ?></h3>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title">Grafik Pemasukan dan Pengeluaran (<?php echo $selected_year; ?>)</h5>
            </div>
            <div class="card-body">
                <canvas id="chartBulanan" height="150"></canvas>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title">Pengeluaran per Kategori (<?php echo getBulan($selected_month); ?>)</h5>
            </div>
            <div class="card-body">
                <canvas id="chartKategori" height="200"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h5 class="card-title">Detail Transaksi (<?php echo getBulan($selected_month) . ' ' . $selected_year; ?>)</h5>
    </div>
    <div class="card-body">
        <?php if (count($transaksi_bulanan) > 0): ?>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Kategori</th>
                        <th>Deskripsi</th>
                        <th>Jenis</th>
                        <th>Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transaksi_bulanan as $t): ?>
                    <tr>
                        <td><?php echo date('d M Y', strtotime($t['tanggal'])); ?></td>
                        <td><?php echo $t['kategori']; ?></td>
                        <td><?php echo $t['deskripsi']; ?></td>
                        <td>
                            <span class="badge bg-<?php echo $t['jenis'] == 'pemasukan' ? 'success' : 'danger'; ?>">
                                <?php echo $t['jenis'] == 'pemasukan' ? 'Pemasukan' : 'Pengeluaran'; ?>
                            </span>
                        </td>
                        <td><?php echo formatRupiah($t['jumlah']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="text-center py-4">
            <i class="fas fa-receipt fa-3x text-muted mb-2"></i>
            <p class="text-muted">Tidak ada transaksi pada periode ini</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Chart bulanan
    var ctx1 = document.getElementById('chartBulanan').getContext('2d');
    var chartBulanan = new Chart(ctx1, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($bulan_list); ?>,
            datasets: [
                {
                    label: 'Pemasukan',
                    data: <?php echo json_encode($pemasukan_bulanan); ?>,
                    backgroundColor: '#28a745',
                    borderWidth: 1
                },
                {
                    label: 'Pengeluaran',
                    data: <?php echo json_encode($pengeluaran_bulanan); ?>,
                    backgroundColor: '#dc3545',
                    borderWidth: 1
                }
            ]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
    
    // Chart kategori
    var ctx2 = document.getElementById('chartKategori').getContext('2d');
    var chartKategori = new Chart(ctx2, {
        type: 'pie',
        data: {
            labels: <?php echo json_encode($kategori_labels); ?>,
            datasets: [{
                data: <?php echo json_encode($kategori_data); ?>,
                backgroundColor: <?php echo json_encode(array_slice($colors, 0, count($kategori_labels))); ?>,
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