<?php
session_start();
require_once '../config/database.php';


if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../pages/login.php");
    exit();
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = (int) $_SESSION['user_id'];
    $nama_desa = mysqli_real_escape_string($conn, $_POST['nama_desa']);
    $sejarah = mysqli_real_escape_string($conn, $_POST['sejarah']);
    $visi = mysqli_real_escape_string($conn, $_POST['visi']);
    $misi = mysqli_real_escape_string($conn, $_POST['misi']);
    $luas_wilayah = mysqli_real_escape_string($conn, $_POST['luas_wilayah']);
    $jumlah_penduduk = mysqli_real_escape_string($conn, $_POST['jumlah_penduduk']);
    
    
    $kepala_desa_nama = mysqli_real_escape_string($conn, $_POST['kepala_desa_nama']);
    $kepala_desa_jabatan = mysqli_real_escape_string($conn, $_POST['kepala_desa_jabatan']);
    $kepala_desa_periode = mysqli_real_escape_string($conn, $_POST['kepala_desa_periode']);
    $sekretaris_nama = mysqli_real_escape_string($conn, $_POST['sekretaris_nama']);
    $sekretaris_jabatan = mysqli_real_escape_string($conn, $_POST['sekretaris_jabatan']);
    $kaur_perencanaan_nama = mysqli_real_escape_string($conn, $_POST['kaur_perencanaan_nama']);
    $kaur_perencanaan_jabatan = mysqli_real_escape_string($conn, $_POST['kaur_perencanaan_jabatan']);
    $kaur_keuangan_nama = mysqli_real_escape_string($conn, $_POST['kaur_keuangan_nama']);
    $kaur_keuangan_jabatan = mysqli_real_escape_string($conn, $_POST['kaur_keuangan_jabatan']);
    $kaur_umum_nama = mysqli_real_escape_string($conn, $_POST['kaur_umum_nama']);
    $kaur_umum_jabatan = mysqli_real_escape_string($conn, $_POST['kaur_umum_jabatan']);
    
    
    $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
    $telepon = mysqli_real_escape_string($conn, $_POST['telepon']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $jam_operasional = mysqli_real_escape_string($conn, $_POST['jam_operasional']);
    
    $errors = [];

    
    if (empty($nama_desa)) $errors[] = "Nama desa tidak boleh kosong!";
    if (empty($sejarah)) $errors[] = "Sejarah desa tidak boleh kosong!";
    if (empty($visi)) $errors[] = "Visi tidak boleh kosong!";
    if (empty($misi)) $errors[] = "Misi tidak boleh kosong!";

    if (empty($errors)) {
        $sql = "UPDATE profil_desa SET 
                nama_desa = ?,
                sejarah = ?,
                visi = ?,
                misi = ?,
                luas_wilayah = ?,
                jumlah_penduduk = ?,
                kepala_desa_nama = ?,
                kepala_desa_jabatan = ?,
                kepala_desa_periode = ?,
                sekretaris_nama = ?,
                sekretaris_jabatan = ?,
                kaur_perencanaan_nama = ?,
                kaur_perencanaan_jabatan = ?,
                kaur_keuangan_nama = ?,
                kaur_keuangan_jabatan = ?,
                kaur_umum_nama = ?,
                kaur_umum_jabatan = ?,
                alamat = ?,
                telepon = ?,
                email = ?,
                jam_operasional = ?,
                user_id = ?
                WHERE id = ?";

        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "sssssssssssssssssssssii", 
            $nama_desa, $sejarah, $visi, $misi, $luas_wilayah, $jumlah_penduduk,
            $kepala_desa_nama, $kepala_desa_jabatan, $kepala_desa_periode,
            $sekretaris_nama, $sekretaris_jabatan,
            $kaur_perencanaan_nama, $kaur_perencanaan_jabatan,
            $kaur_keuangan_nama, $kaur_keuangan_jabatan,
            $kaur_umum_nama, $kaur_umum_jabatan,
            $alamat, $telepon, $email, $jam_operasional, $user_id, $id
        );

        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['success'] = "Profil desa berhasil diperbarui!";
            header("Location: profil.php");
            exit();
        } else {
            $errors[] = "Gagal menyimpan data!";
        }
    }
}


$query = "SELECT * FROM profil_desa WHERE id = $id";
$result = mysqli_query($conn, $query);
$profil = mysqli_fetch_assoc($result);

if (!$profil) {
    header("Location: profil.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profil Desa - Admin Desa Sumberjaya</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <link href="../assets/css/admin.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1a73e8;
            --secondary-color: #34a853;
            --sidebar-width: 250px;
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

        
        .sidebar .nav-link {
            margin: 0 !important;
            padding: 0.8rem 1rem !important;
            border-radius: 8px !important;
            color: rgba(255, 255, 255, 0.8) !important;
            display: flex;
            align-items: center;
            transition: all 0.3s ease;
        }

        .sidebar .nav-link:hover {
            color: white !important;
            background: rgba(255, 255, 255, 0.1);
            transform: translateX(5px);
        }

        .sidebar .nav-link.active {
            color: white !important;
            background: rgba(255, 255, 255, 0.2);
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            transform: none;
        }

        .sidebar .nav-link i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }

        .main-content {
            margin-left: var(--sidebar-width);
            padding: 2rem;
            min-height: 100vh;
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
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
            margin-bottom: 20px;
        }

        .card:hover {
            transform: translateY(-5px);
        }

        .card-body {
            padding: 25px;
        }

        .form-control {
            border-radius: 5px;
            border: 1px solid #ddd;
            padding: 8px 12px;
        }

        .form-control:focus {
            border-color: #3498db;
            box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, .25);
        }

        .btn {
            padding: 8px 20px;
            border-radius: 5px;
        }
    </style>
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
                <a class="nav-link active" href="profil.php">
                    <i class="fas fa-building"></i>
                    Profil Desa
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
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1 class="h3 mb-0">Edit Profil Desa</h1>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger py-2">
                        <ul class="mb-0 small">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo $error; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form action="" method="POST">
                    
                    <div class="card mb-3">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Informasi Umum</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="nama_desa" class="form-label">Nama Desa</label>
                                    <input type="text" class="form-control" id="nama_desa" name="nama_desa"
                                        value="<?php echo htmlspecialchars($profil['nama_desa']); ?>" required>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="luas_wilayah" class="form-label">Luas Wilayah (Hektar)</label>
                                    <input type="text" class="form-control" id="luas_wilayah" name="luas_wilayah"
                                        value="<?php echo htmlspecialchars($profil['luas_wilayah']); ?>" required>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="jumlah_penduduk" class="form-label">Jumlah Penduduk</label>
                                    <input type="text" class="form-control" id="jumlah_penduduk" name="jumlah_penduduk"
                                        value="<?php echo htmlspecialchars($profil['jumlah_penduduk']); ?>" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    
                    <div class="card mb-3">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="fas fa-history me-2"></i>Sejarah Desa</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="sejarah" class="form-label">Sejarah Desa</label>
                                <textarea class="form-control" id="sejarah" name="sejarah" rows="5" required><?php echo htmlspecialchars($profil['sejarah']); ?></textarea>
                            </div>
                        </div>
                    </div>

                    
                    <div class="card mb-3">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="fas fa-bullseye me-2"></i>Visi dan Misi</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="visi" class="form-label">Visi</label>
                                <textarea class="form-control" id="visi" name="visi" rows="2" required><?php echo htmlspecialchars($profil['visi']); ?></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="misi" class="form-label">Misi (pisahkan dengan | untuk setiap poin)</label>
                                <textarea class="form-control" id="misi" name="misi" rows="6" required><?php echo htmlspecialchars($profil['misi']); ?></textarea>
                                <small class="text-muted">Contoh: Misi 1|Misi 2|Misi 3</small>
                            </div>
                        </div>
                    </div>

                    
                    <div class="card mb-3">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="fas fa-sitemap me-2"></i>Struktur Pemerintahan</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-12 mb-3">
                                    <h6>Kepala Desa</h6>
                                    <div class="row">
                                        <div class="col-md-4 mb-2">
                                            <input type="text" class="form-control" name="kepala_desa_nama" 
                                                placeholder="Nama" value="<?php echo htmlspecialchars($profil['kepala_desa_nama']); ?>" required>
                                        </div>
                                        <div class="col-md-4 mb-2">
                                            <input type="text" class="form-control" name="kepala_desa_jabatan" 
                                                placeholder="Jabatan" value="<?php echo htmlspecialchars($profil['kepala_desa_jabatan']); ?>" required>
                                        </div>
                                        <div class="col-md-4 mb-2">
                                            <input type="text" class="form-control" name="kepala_desa_periode" 
                                                placeholder="Periode" value="<?php echo htmlspecialchars($profil['kepala_desa_periode']); ?>">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <h6>Sekretaris</h6>
                                    <div class="row">
                                        <div class="col-md-6 mb-2">
                                            <input type="text" class="form-control" name="sekretaris_nama" 
                                                placeholder="Nama" value="<?php echo htmlspecialchars($profil['sekretaris_nama']); ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-2">
                                            <input type="text" class="form-control" name="sekretaris_jabatan" 
                                                placeholder="Jabatan" value="<?php echo htmlspecialchars($profil['sekretaris_jabatan']); ?>" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <h6>Kaur Perencanaan</h6>
                                    <div class="row">
                                        <div class="col-md-6 mb-2">
                                            <input type="text" class="form-control" name="kaur_perencanaan_nama" 
                                                placeholder="Nama" value="<?php echo htmlspecialchars($profil['kaur_perencanaan_nama']); ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-2">
                                            <input type="text" class="form-control" name="kaur_perencanaan_jabatan" 
                                                placeholder="Jabatan" value="<?php echo htmlspecialchars($profil['kaur_perencanaan_jabatan']); ?>" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <h6>Kaur Keuangan</h6>
                                    <div class="row">
                                        <div class="col-md-6 mb-2">
                                            <input type="text" class="form-control" name="kaur_keuangan_nama" 
                                                placeholder="Nama" value="<?php echo htmlspecialchars($profil['kaur_keuangan_nama']); ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-2">
                                            <input type="text" class="form-control" name="kaur_keuangan_jabatan" 
                                                placeholder="Jabatan" value="<?php echo htmlspecialchars($profil['kaur_keuangan_jabatan']); ?>" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <h6>Kaur Umum</h6>
                                    <div class="row">
                                        <div class="col-md-6 mb-2">
                                            <input type="text" class="form-control" name="kaur_umum_nama" 
                                                placeholder="Nama" value="<?php echo htmlspecialchars($profil['kaur_umum_nama']); ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-2">
                                            <input type="text" class="form-control" name="kaur_umum_jabatan" 
                                                placeholder="Jabatan" value="<?php echo htmlspecialchars($profil['kaur_umum_jabatan']); ?>" required>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    
                    <div class="card mb-3">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="fas fa-phone-alt me-2"></i>Kontak Desa</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="alamat" class="form-label">Alamat</label>
                                <textarea class="form-control" id="alamat" name="alamat" rows="3" required><?php echo htmlspecialchars($profil['alamat']); ?></textarea>
                            </div>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label for="telepon" class="form-label">Telepon</label>
                                    <input type="text" class="form-control" id="telepon" name="telepon"
                                        value="<?php echo htmlspecialchars($profil['telepon']); ?>" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="email" name="email"
                                        value="<?php echo htmlspecialchars($profil['email']); ?>" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="jam_operasional" class="form-label">Jam Operasional (pisahkan dengan |)</label>
                                    <textarea class="form-control" id="jam_operasional" name="jam_operasional" rows="2" required><?php echo htmlspecialchars($profil['jam_operasional']); ?></textarea>
                                    <small class="text-muted">Contoh: Senin - Jumat: 08.00 - 16.00|Sabtu - Minggu: Libur</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <a href="profil.php" class="btn btn-secondary">Kembali</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Simpan Perubahan
                        </button>
                    </div>
                </form>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('show');
        }

        
        (function () {
            if (!window.AOS) return;

            document.querySelectorAll('.card, .page-wrap, .alert, .breadcrumb').forEach(el => {
                if (!el.hasAttribute('data-aos')) el.setAttribute('data-aos', 'fade-up');
            });

            AOS.init({
                duration: 800,
                easing: 'ease-in-out',
                once: true
            });
        })();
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
