<?php
session_start();
require_once '../config/database.php';
require_once '../config/view_helpers.php';


if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../pages/login.php");
    exit();
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$is_edit = $id > 0;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = (int) $_SESSION['user_id'];
    $nama_potensi = mysqli_real_escape_string($conn, $_POST['nama_potensi'] ?? '');
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori'] ?? '');
    $lokasi = mysqli_real_escape_string($conn, normalize_text_linebreaks($_POST['lokasi'] ?? ''));
    $dampak = mysqli_real_escape_string($conn, normalize_text_linebreaks($_POST['dampak'] ?? ''));
    $deskripsi_singkat = mysqli_real_escape_string($conn, normalize_text_linebreaks($_POST['deskripsi_singkat'] ?? ''));
    $deskripsi_lengkap = mysqli_real_escape_string($conn, normalize_text_linebreaks($_POST['deskripsi_lengkap'] ?? ''));
    $gambar = null;

    if (empty($nama_potensi)) {
        $errors[] = "Nama potensi tidak boleh kosong.";
    }
    if (empty($deskripsi_singkat)) {
        $errors[] = "Deskripsi singkat tidak boleh kosong.";
    }

    
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['gambar']['name'];
        $filetype = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (!in_array($filetype, $allowed)) {
            $errors[] = 'Format gambar tidak diizinkan. Gunakan: ' . implode(', ', $allowed);
        } else {
            $upload_dir = "../uploads/potensi/";
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $new_filename = uniqid('potensi_') . '.' . $filetype;
            $upload_path = $upload_dir . $new_filename;

            if (move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_path)) {
                $gambar = $new_filename;

                
                if ($is_edit) {
                    $img_query = "SELECT gambar FROM potensi_desa WHERE id = ?";
                    $img_stmt = mysqli_prepare($conn, $img_query);
                    mysqli_stmt_bind_param($img_stmt, "i", $id);
                    mysqli_stmt_execute($img_stmt);
                    $img_res = mysqli_stmt_get_result($img_stmt);
                    $old = mysqli_fetch_assoc($img_res);
                    if ($old && !empty($old['gambar'])) {
                        $old_path = $upload_dir . $old['gambar'];
                        if (file_exists($old_path)) {
                            @unlink($old_path);
                        }
                    }
                }
            } else {
                $errors[] = 'Gagal mengupload gambar potensi.';
            }
        }
    }

    if (empty($errors)) {
        if ($is_edit) {
            $sql = "UPDATE potensi_desa SET
                        nama_potensi = ?,
                        kategori = ?,
                        lokasi = ?,
                        dampak = ?,
                        deskripsi_singkat = ?,
                        deskripsi_lengkap = ?,
                        user_id = ?";

            if ($gambar) {
                $sql .= ", gambar = ?";
            }

            $sql .= " WHERE id = ?";
            $stmt = mysqli_prepare($conn, $sql);

            if ($gambar) {
                mysqli_stmt_bind_param(
                    $stmt,
                    "sssssssii",
                    $nama_potensi,
                    $kategori,
                    $lokasi,
                    $dampak,
                    $deskripsi_singkat,
                    $deskripsi_lengkap,
                    $user_id,
                    $gambar,
                    $id
                );
            } else {
                mysqli_stmt_bind_param(
                    $stmt,
                    "ssssssii",
                    $nama_potensi,
                    $kategori,
                    $lokasi,
                    $dampak,
                    $deskripsi_singkat,
                    $deskripsi_lengkap,
                    $user_id,
                    $id
                );
            }
        } else {
            $sql = "INSERT INTO potensi_desa
                        (nama_potensi, kategori, lokasi, dampak, deskripsi_singkat, deskripsi_lengkap, gambar, user_id)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param(
                $stmt,
                "sssssssi",
                $nama_potensi,
                $kategori,
                $lokasi,
                $dampak,
                $deskripsi_singkat,
                $deskripsi_lengkap,
                $gambar,
                $user_id
            );
        }

        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['success'] = $is_edit ? "Potensi desa berhasil diperbarui!" : "Potensi desa berhasil ditambahkan!";
            header("Location: potensi.php");
            exit();
        } else {
            $errors[] = "Gagal menyimpan data potensi desa.";
        }
    }
}


if ($is_edit && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $query = "SELECT * FROM potensi_desa WHERE id = $id";
    $result = mysqli_query($conn, $query);
    $potensi = mysqli_fetch_assoc($result);

    if (!$potensi) {
        header("Location: potensi.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $is_edit ? 'Edit' : 'Tambah'; ?> Potensi Desa - Admin Desa Sumberjaya</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1a73e8;
            --secondary-color: #34a853;
            --sidebar-width: 250px;
        }

        html, body {
            height: 100%;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8f9fa;
        }

        .sidebar {
            width: var(--sidebar-width);
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            background: linear-gradient(135deg, #1a73e8 0%, #34a853 100%);
            padding: 1rem;
            transition: all 0.3s ease;
            z-index: 1000;
            overflow-y: auto;
            overflow-x: hidden;
        }

        
        .sidebar::-webkit-scrollbar {
            width: 6px;
        }

        .sidebar::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.3);
            border-radius: 10px;
        }

        .sidebar::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.5);
        }

        .sidebar-header {
            padding: 1.5rem 1rem;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-brand {
            color: white;
            font-size: 1.25rem;
            font-weight: 700;
            text-decoration: none;
            display: flex;
            flex-wrap: nowrap;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
            white-space: nowrap;
        }

        .sidebar-brand .sidebar-brand-logo {
            height: 32px;
            width: auto;
            margin-right: 8px;
            flex-shrink: 0;
            object-fit: contain;
        }

        .sidebar-brand .sidebar-brand-text {
            white-space: nowrap;
            line-height: 1.15;
        }

        .nav-item {
            margin-bottom: 0.5rem;
        }

        .nav-link {
            color: rgba(255, 255, 255, 0.8) !important;
            padding: 0.8rem 1rem;
            border-radius: 8px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
        }

        .nav-link:hover {
            color: white !important;
            background: rgba(255, 255, 255, 0.1);
            transform: translateX(5px);
        }

        .nav-link.active {
            color: white !important;
            background: rgba(255, 255, 255, 0.2);
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .nav-link i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }

        .main-content {
            padding: 2rem;
            margin-left: var(--sidebar-width);
            min-height: 100vh;
        }

        .page-wrap {
            max-width: 920px;
            margin: 0 auto;
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.show {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
        }

        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
        }

        .card-body {
            padding: 25px;
        }

        .form-control,
        .form-select {
            border-radius: 8px;
            padding: 0.6rem 1rem;
            border: 1px solid #dee2e6;
            transition: all 0.3s ease;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(26, 115, 232, 0.25);
        }

        .btn {
            padding: 0.6rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .btn-primary:hover {
            background-color: #1557b0;
            border-color: #1557b0;
            transform: translateY(-2px);
        }
    </style>
    <link rel="stylesheet" href="../assets/css/admin-responsive.css">
</head>

<body>
    
    <nav class="sidebar" id="sidebar">
                <div class="sidebar-header">
                    <a href="index.php" class="sidebar-brand">
                        <img src="../assets/images/logo desa.png" alt="Logo Desa Sumberjaya" class="sidebar-brand-logo">
                        <span class="sidebar-brand-text">Admin Panel</span>
                    </a>
                    <p class="text-white-50 mb-0">Desa Sumberjaya</p>
                </div>
                <ul class="nav flex-column mt-4">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="fas fa-chart-line"></i>
                            Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="users.php">
                            <i class="fas fa-users"></i>
                            Manajemen User
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="surat.php">
                            <i class="fas fa-envelope"></i>
                            Layanan Surat
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="pengaduan.php">
                            <i class="fas fa-comments"></i>
                            Pengaduan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="berita.php">
                            <i class="fas fa-newspaper"></i>
                            Berita
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="galeri.php">
                            <i class="fas fa-images"></i>
                            Galeri
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="potensi.php">
                            <i class="fas fa-seedling"></i>
                            Potensi Desa
                        </a>
                    </li>
                    <li class="nav-item mt-4">
                        <a class="nav-link" href="../pages/logout.php">
                            <i class="fas fa-sign-out-alt"></i>
                            Logout
                        </a>
                    </li>
                </ul>
    </nav>

    
    <main class="main-content">
        <button class="btn btn-primary d-md-none mb-3" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
        </button>
                <div class="page-wrap">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h1 class="h3 mb-0"><?= $is_edit ? 'Edit' : 'Tambah'; ?> Potensi Desa</h1>
                    </div>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?= htmlspecialchars($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <div class="card">
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data">
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label for="nama_potensi" class="form-label">Nama Potensi <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="nama_potensi" name="nama_potensi"
                                            value="<?= htmlspecialchars($_POST['nama_potensi'] ?? ($potensi['nama_potensi'] ?? '')); ?>" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label for="kategori" class="form-label">Kategori</label>
                                        <input type="text" class="form-control" id="kategori" name="kategori"
                                            placeholder="Pertanian, Wisata, UMKM, dll"
                                            value="<?= htmlspecialchars($_POST['kategori'] ?? ($potensi['kategori'] ?? '')); ?>">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="lokasi" class="form-label">Lokasi</label>
                                    <input type="text" class="form-control" id="lokasi" name="lokasi"
                                        placeholder="Dusun / RT / RW / Koordinat"
                                        value="<?= htmlspecialchars(normalize_text_linebreaks($_POST['lokasi'] ?? ($potensi['lokasi'] ?? ''))); ?>">
                                </div>

                                <div class="mb-3">
                                    <label for="dampak" class="form-label">Dampak bagi Masyarakat</label>
                                    <input type="text" class="form-control" id="dampak" name="dampak"
                                        placeholder="Lapangan kerja, peningkatan PAD, dll"
                                        value="<?= htmlspecialchars(normalize_text_linebreaks($_POST['dampak'] ?? ($potensi['dampak'] ?? ''))); ?>">
                                </div>

                                <div class="mb-3">
                                    <label for="deskripsi_singkat" class="form-label">Deskripsi Singkat <span class="text-danger">*</span></label>
                                    <textarea class="form-control" id="deskripsi_singkat" name="deskripsi_singkat" rows="2"
                                        required><?= htmlspecialchars(normalize_text_linebreaks($_POST['deskripsi_singkat'] ?? ($potensi['deskripsi_singkat'] ?? ''))); ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <label for="deskripsi_lengkap" class="form-label">Deskripsi Lengkap</label>
                                    <textarea class="form-control" id="deskripsi_lengkap" name="deskripsi_lengkap" rows="4"
                                        placeholder="Jelaskan lebih detail mengenai potensi desa ini..."><?= htmlspecialchars(normalize_text_linebreaks($_POST['deskripsi_lengkap'] ?? ($potensi['deskripsi_lengkap'] ?? ''))); ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <label for="gambar" class="form-label">Gambar Potensi (opsional)</label>
                                    <input type="file" class="form-control" id="gambar" name="gambar" accept="image/*">
                                    <small class="form-text text-muted">Format: JPG, PNG, GIF. Ukuran sewajarnya agar halaman tidak berat.</small>
                                    <?php if ($is_edit && !empty($potensi['gambar'])): ?>
                                        <div class="mt-2">
                                            <img src="../uploads/potensi/<?= htmlspecialchars($potensi['gambar']); ?>" alt="Gambar potensi saat ini"
                                                 style="max-width: 200px; border-radius: 8px;">
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="d-flex gap-2">
                                    <a href="potensi.php" class="btn btn-secondary">Kembali</a>
                                    <button type="submit" class="btn btn-primary">
                                        <?= $is_edit ? 'Update' : 'Simpan'; ?>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            if (sidebar) sidebar.classList.toggle('show');
        }

        document.addEventListener('DOMContentLoaded', function () {
            const sidebar = document.getElementById('sidebar');
            if (sidebar) sidebar.classList.remove('show');

            if (window.AOS) {
                document.querySelectorAll('.card, .page-wrap, .alert, .breadcrumb').forEach(el => {
                    if (!el.hasAttribute('data-aos')) el.setAttribute('data-aos', 'fade-up');
                });

                AOS.init({
                    duration: 800,
                    easing: 'ease-in-out',
                    once: true
                });
            }
        });
    </script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var alerts = document.querySelectorAll('.alert');
        if (alerts.length > 0) {
            setTimeout(function () {
                alerts.forEach(function (alertEl) {
                    alertEl.style.transition = 'opacity 0.4s ease';
                    alertEl.style.opacity = '0';
                    setTimeout(function () {
                        if (alertEl && alertEl.parentNode) {
                            alertEl.parentNode.removeChild(alertEl);
                        }
                    }, 450);
                });
            }, 4000);
        }
    });
</script>
</body>

</html>

