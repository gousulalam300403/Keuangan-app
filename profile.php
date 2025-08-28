<?php
require_once 'includes/header.php';
require_once 'includes/auth_check.php';

$user_id = $_SESSION['user_id'];
$errors = [];
$success = '';

// Ambil data user
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Proses update profile
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $nama = $_POST['nama'];
    $email = $_POST['email'];
    
    // Validasi
    if (empty($nama)) {
        $errors[] = 'Nama tidak boleh kosong';
    }
    
    if (empty($email)) {
        $errors[] = 'Email tidak boleh kosong';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid';
    } else {
        // Cek apakah email sudah digunakan oleh user lain
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $user_id]);
        if ($stmt->rowCount() > 0) {
            $errors[] = 'Email sudah digunakan oleh user lain';
        }
    }
    
    if (empty($errors)) {
        // Update profile
        $stmt = $pdo->prepare("UPDATE users SET nama = ?, email = ? WHERE id = ?");
        if ($stmt->execute([$nama, $email, $user_id])) {
            // Update session
            $_SESSION['user_nama'] = $nama;
            $_SESSION['user_email'] = $email;
            
            $success = 'Profile berhasil diperbarui.';
        } else {
            $errors[] = 'Terjadi kesalahan. Silakan coba lagi.';
        }
    }
}

// Proses update password
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validasi
    if (empty($current_password)) {
        $errors[] = 'Password saat ini tidak boleh kosong';
    }
    
    if (empty($new_password)) {
        $errors[] = 'Password baru tidak boleh kosong';
    } elseif (strlen($new_password) < 6) {
        $errors[] = 'Password baru minimal 6 karakter';
    } elseif ($new_password !== $confirm_password) {
        $errors[] = 'Konfirmasi password tidak sesuai';
    }
    
    if (empty($errors)) {
        // Verifikasi password saat ini
        if (password_verify($current_password, $user['password'])) {
            // Hash password baru
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Update password
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            if ($stmt->execute([$hashed_password, $user_id])) {
                $success = 'Password berhasil diperbarui.';
            } else {
                $errors[] = 'Terjadi kesalahan. Silakan coba lagi.';
            }
        } else {
            $errors[] = 'Password saat ini salah';
        }
    }
}
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title">Profile Pengguna</h5>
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
                
                <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <?php echo $success; ?>
                </div>
                <?php endif; ?>
                
                <ul class="nav nav-tabs" id="profileTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="profile-tab" data-bs-toggle="tab" data-bs-target="#profile" type="button" role="tab">
                            <i class="fas fa-user me-1"></i> Profile
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="password-tab" data-bs-toggle="tab" data-bs-target="#password" type="button" role="tab">
                            <i class="fas fa-lock me-1"></i> Ubah Password
                        </button>
                    </li>
                </ul>
                
                <div class="tab-content p-3" id="profileTabsContent">
                    <div class="tab-pane fade show active" id="profile" role="tabpanel">
                        <form method="post" action="">
                            <input type="hidden" name="update_profile" value="1">
                            
                            <div class="mb-3">
                                <label for="nama" class="form-label">Nama Lengkap</label>
                                <input type="text" class="form-control" id="nama" name="nama" value="<?php echo $user['nama']; ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" value="<?php echo $user['email']; ?>" required>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">Perbarui Profile</button>
                        </form>
                    </div>
                    
                    <div class="tab-pane fade" id="password" role="tabpanel">
                        <form method="post" action="">
                            <input type="hidden" name="update_password" value="1">
                            
                            <div class="mb-3">
                                <label for="current_password" class="form-label">Password Saat Ini</label>
                                <input type="password" class="form-control" id="current_password" name="current_password" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="new_password" class="form-label">Password Baru</label>
                                <input type="password" class="form-control" id="new_password" name="new_password" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Konfirmasi Password Baru</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">Ubah Password</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>