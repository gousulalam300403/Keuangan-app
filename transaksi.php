<?php
require_once 'includes/header.php';
require_once 'includes/auth_check.php';

$user_id = $_SESSION['user_id'];
$errors = [];

// Ambil kategori dari database
$stmt = $pdo->prepare("SELECT * FROM kategori ORDER BY jenis, nama");
$stmt->execute();
$kategori_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Proses form tambah transaksi
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_transaksi'])) {
    $jenis = $_POST['jenis'];
    $jumlah = $_POST['jumlah'];
    $kategori = $_POST['kategori'];
    $deskripsi = $_POST['deskripsi'];
    $tanggal = $_POST['tanggal'];
    
    // Validasi
    if (empty($jumlah) || $jumlah <= 0) {
        $errors[] = 'Jumlah harus lebih dari 0';
    }
    
    if (empty($kategori)) {
        $errors[] = 'Kategori harus dipilih';
    }
    
    if (empty($tanggal)) {
        $errors[] = 'Tanggal harus diisi';
    }
    
    if (empty($errors)) {
        // Simpan transaksi
        $stmt = $pdo->prepare("INSERT INTO transaksi (user_id, jenis, jumlah, kategori, deskripsi, tanggal) 
                              VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$user_id, $jenis, $jumlah, $kategori, $deskripsi, $tanggal])) {
            $_SESSION['flash'] = [
                'type' => 'success',
                'message' => 'Transaksi berhasil ditambahkan.'
            ];
            header('Location: transaksi.php');
            exit;
        } else {
            $errors[] = 'Terjadi kesalahan. Silakan coba lagi.';
        }
    }
}

// Proses hapus transaksi
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    
    // Pastikan transaksi milik user yang login
    $stmt = $pdo->prepare("SELECT * FROM transaksi WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user_id]);
    $transaksi = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($transaksi) {
        $stmt = $pdo->prepare("DELETE FROM transaksi WHERE id = ?");
        if ($stmt->execute([$id])) {
            $_SESSION['flash'] = [
                'type' => 'success',
                'message' => 'Transaksi berhasil dihapus.'
            ];
        } else {
            $_SESSION['flash'] = [
                'type' => 'danger',
                'message' => 'Terjadi kesalahan. Silakan coba lagi.'
            ];
        }
    } else {
        $_SESSION['flash'] = [
            'type' => 'danger',
            'message' => 'Transaksi tidak ditemukan.'
        ];
    }
    
    header('Location: transaksi.php');
    exit;
}

// Ambil transaksi user
$stmt = $pdo->prepare("SELECT * FROM transaksi 
                      WHERE user_id = ? 
                      ORDER BY tanggal DESC, created_at DESC");
$stmt->execute([$user_id]);
$transaksi = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="row">
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title">Tambah Transaksi</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                        <li><?php echo $error; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
                
                <form method="post" action="">
                    <div class="mb-3">
                        <label for="jenis" class="form-label">Jenis Transaksi</label>
                        <select class="form-select" id="jenis" name="jenis" required>
                            <option value="pemasukan">Pemasukan</option>
                            <option value="pengeluaran">Pengeluaran</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="jumlah" class="form-label">Jumlah (Rp)</label>
                        <input type="number" class="form-control" id="jumlah" name="jumlah" min="1" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="kategori" class="form-label">Kategori</label>
                        <select class="form-select" id="kategori" name="kategori" required>
                            <option value="">Pilih Kategori</option>
                            <?php foreach ($kategori_list as $k): ?>
                            <option value="<?php echo $k['nama']; ?>" data-jenis="<?php echo $k['jenis']; ?>">
                                <?php echo $k['nama']; ?> (<?php echo $k['jenis'] == 'pemasukan' ? 'Pemasukan' : 'Pengeluaran'; ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="deskripsi" class="form-label">Deskripsi</label>
                        <textarea class="form-control" id="deskripsi" name="deskripsi" rows="2"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="tanggal" class="form-label">Tanggal</label>
                        <input type="date" class="form-control" id="tanggal" name="tanggal" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    
                    <button type="submit" name="tambah_transaksi" class="btn btn-primary w-100">Tambah Transaksi</button>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Daftar Transaksi</h5>
            </div>
            <div class="card-body">
                <?php if (count($transaksi) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Kategori</th>
                                <th>Deskripsi</th>
                                <th>Jenis</th>
                                <th>Jumlah</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transaksi as $t): ?>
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
                                <td>
                                    <a href="transaksi.php?hapus=<?php echo $t['id']; ?>" 
                                       class="btn btn-sm btn-danger" 
                                       onclick="return confirm('Apakah Anda yakin ingin menghapus transaksi ini?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center py-4">
                    <i class="fas fa-receipt fa-3x text-muted mb-2"></i>
                    <p class="text-muted">Belum ada transaksi</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const jenisSelect = document.getElementById('jenis');
    const kategoriSelect = document.getElementById('kategori');
    
    // Filter kategori berdasarkan jenis transaksi
    function filterKategori() {
        const selectedJenis = jenisSelect.value;
        const options = kategoriSelect.options;
        
        for (let i = 0; i < options.length; i++) {
            const option = options[i];
            if (option.value === '') continue;
            
            const optionJenis = option.getAttribute('data-jenis');
            if (optionJenis === selectedJenis) {
                option.style.display = '';
            } else {
                option.style.display = 'none';
            }
        }
        
        // Reset selected value if it doesn't match
        if (kategoriSelect.value !== '') {
            const selectedOption = kategoriSelect.options[kategoriSelect.selectedIndex];
            const selectedOptionJenis = selectedOption.getAttribute('data-jenis');
            if (selectedOptionJenis !== selectedJenis) {
                kategoriSelect.value = '';
            }
        }
    }
    
    // Initial filter
    filterKategori();
    
    // Add event listener
    jenisSelect.addEventListener('change', filterKategori);
});
</script>

<?php require_once 'includes/footer.php'; ?>