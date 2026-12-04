<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../config/database.php';


if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "Anda harus login terlebih dahulu untuk mengajukan pengaduan.";
    header("Location: /desasumber/pages/login.php");
    exit();
}


$user_id = $_SESSION['user_id'];
$query_user = "SELECT * FROM users WHERE id = $user_id";
$result_user = mysqli_query($conn, $query_user);

if (!$result_user) {
    die("Error in query: " . mysqli_error($conn));
}

$user = mysqli_fetch_assoc($result_user);


if (isset($_POST['submit_pengaduan'])) {
    $kategori_pengaduan = mysqli_real_escape_string($conn, $_POST['kategori_pengaduan']);
    $isi = mysqli_real_escape_string($conn, $_POST['isi']);
    $foto = null;
    $latitude = isset($_POST['latitude']) && !empty($_POST['latitude']) ? $_POST['latitude'] : null;
    $longitude = isset($_POST['longitude']) && !empty($_POST['longitude']) ? $_POST['longitude'] : null;

    
    if (!isset($_FILES['foto']) || (int) $_FILES['foto']['error'] === UPLOAD_ERR_NO_FILE) {
        $error = "Anda wajib mengupload foto bukti pengaduan.";
    } elseif ((int) $_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
        $error = "Terjadi kesalahan saat mengupload foto. Silakan coba lagi.";
    } else {
        $upload_dir = "../uploads/pengaduan/";

        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $allowed = array('jpg', 'jpeg', 'png');
        $filename = $_FILES['foto']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (in_array($ext, $allowed)) {
            $foto = 'pengaduan_' . time() . '_' . $filename;
            $target = $upload_dir . $foto;

            if (!move_uploaded_file($_FILES['foto']['tmp_name'], $target)) {
                $error = "Gagal mengupload foto.";
                $foto = null;
            }
        } else {
            $error = "Tipe file tidak diizinkan. Hanya JPG, JPEG, dan PNG yang diperbolehkan.";
        }
    }

    if (!isset($error) && $foto) {
        $query = "INSERT INTO pengaduan (user_id, judul, isi, foto, latitude, longitude, status)
              VALUES (
                  $user_id,
                  '$kategori_pengaduan',
                  '$isi',
                  '$foto',
                  " . ($latitude ? "'$latitude'" : "NULL") . ",
                  " . ($longitude ? "'$longitude'" : "NULL") . ",
                  'pending'
              )";

        if (mysqli_query($conn, $query)) {
            $success = "Pengaduan berhasil dikirim!";
        } else {
            $error = "Gagal menyimpan pengaduan: " . mysqli_error($conn);
        }
    }

} 



$query_count = "SELECT COUNT(*) as total FROM pengaduan WHERE user_id = $user_id";
$result_count = mysqli_query($conn, $query_count);
if (!$result_count) {
    die("Error in count query: " . mysqli_error($conn));
}
$total = mysqli_fetch_assoc($result_count)['total'];
$per_page = 2;
$total_pages = ceil($total / $per_page);
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
if ($page < 1)
    $page = 1;
if ($page > $total_pages && $total_pages > 0)
    $page = $total_pages;
$offset = ($page - 1) * $per_page;


$query_pengaduan = "SELECT * FROM pengaduan WHERE user_id = $user_id ORDER BY created_at DESC LIMIT $per_page OFFSET $offset";
$result_pengaduan = mysqli_query($conn, $query_pengaduan);

if (!$result_pengaduan) {
    die("Error in query: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaduan - Desa Sumberjaya</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .navbar {
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.9) !important;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .navbar-nav .nav-link {
            color: #333 !important;
            font-weight: 500;
            padding: 0.8rem 1.2rem;
            transition: all 0.3s ease;
        }

        .navbar-nav .nav-link:hover {
            color: #007bff !important;
            transform: translateY(-2px);
        }

        .navbar-nav .nav-link.active {
            color: #007bff !important;
        }

        .page-header {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding-top: 120px;
            padding-bottom: 60px;
        }

        .page-header h1 {
            font-weight: 700;
            background: linear-gradient(45deg, #1a73e8, #34a853);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .content-card {
            border: none;
            border-radius: 15px;
            transition: all 0.3s ease;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .content-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
        }

        .form-control {
            border-radius: 10px;
            padding: 0.75rem 1.2rem;
            border: 2px solid #e9ecef;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.1);
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border-radius: 10px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: linear-gradient(45deg, #1a73e8, #34a853);
            border: none;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(26, 115, 232, 0.4);
        }

        .pengaduan-item {
            border-left: 4px solid #007bff;
            background: #fff;
            margin-bottom: 1rem;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .pengaduan-status {
            font-size: 0.85rem;
            padding: 0.4rem 1rem;
            border-radius: 20px;
        }

        .pengaduan-tanggapan {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1rem;
            margin-top: 1rem;
        }

        
        .pengaduan-summary-stat {
            border-left: 4px solid #1a73e8;
            background: #fff;
            padding: 1.25rem 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            min-height: 88px;
        }

        .pengaduan-summary-stat .summary-icon-wrap {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: rgba(26, 115, 232, 0.12);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .pengaduan-summary-stat .summary-number {
            font-size: 1.75rem;
            font-weight: 700;
            line-height: 1.15;
            color: #1a73e8;
        }
    </style>
    <link rel="stylesheet" href="../assets/css/public-responsive.css">
</head>

<body>
    
    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container">
        <a class="navbar-brand fw-bold text-primary d-flex align-items-center" href="index.php">
                <img src="../assets/images/logo desa.png" alt="Logo Desa Sumberjaya"
                    style="height: 34px; width: auto; margin-right: 10px;">
                Desa Sumberjaya
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="profil.php">Profil Desa</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="potensi.php">Potensi Desa</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="layanan-surat.php">Layanan Surat</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="pengaduan.php">Pengaduan</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="berita.php">Berita</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="galeri.php">Galeri</a>
                    </li>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php">Logout</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">Login</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    
    <div class="page-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6" data-aos="fade-right">
                    <h1 class="display-4 mb-3">Layanan Pengaduan</h1>
                    <p class="lead text-muted">Sampaikan keluhan atau aspirasi Anda kepada kami. Setiap pengaduan akan
                        ditindaklanjuti dengan serius.</p>
                </div>
                <div class="col-lg-6" data-aos="fade-left">
                    <img src="../assets/images/desa-hero.png" alt="Pengaduan" class="img-fluid rounded-3 shadow">
                </div>
            </div>
        </div>
    </div>

    
    <div class="container py-5">
        <div class="row">
            <div class="col-lg-4">
                <div class="content-card card mb-4" data-aos="fade-up">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center mb-4">
                            <i class="fas fa-bullhorn fa-2x text-primary me-3"></i>
                            <h4 class="mb-0">Ajukan Pengaduan</h4>
                        </div>
                        <?php if (isset($success)): ?>
                            <div class="alert alert-success auto-hide-alert"><?php echo $success; ?></div>
                        <?php endif; ?>
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger auto-hide-alert"><?php echo $error; ?></div>
                        <?php endif; ?>
                        <form method="POST" action="" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label for="kategori_pengaduan" class="form-label">
                                    <i class="fas fa-tags text-primary me-2"></i>Kategori Pengaduan
                                </label>
                                <select class="form-select" id="kategori_pengaduan" name="kategori_pengaduan" required>
                                    <option value="">-- Pilih kategori pengaduan --</option>
                                    <option value="Infrastruktur">Infrastruktur</option>
                                    <option value="Kesehatan">Kesehatan</option>
                                    <option value="Pendidikan">Pendidikan</option>
                                    <option value="Keamanan">Keamanan</option>
                                    <option value="Kebersihan">Kebersihan</option>
                                    <option value="Lainnya">Lainnya</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="isi" class="form-label">
                                    <i class="fas fa-comment-alt text-primary me-2"></i>Isi Pengaduan
                                </label>
                                <textarea class="form-control" id="isi" name="isi" rows="5" required
                                    placeholder="Jelaskan detail pengaduan Anda..."></textarea>
                            </div>

                            <div class="mb-4">
                                <label for="foto" class="form-label">
                                    <i class="fas fa-camera text-primary me-2"></i>Foto bukti pengaduan <span class="text-danger">*</span>
                                </label>
                                <input type="file" class="form-control" id="foto" name="foto" accept=".jpg,.jpeg,.png" required>
                                <small class="text-muted">Wajib diunggah. Format: JPG, JPEG, atau PNG.</small>
                            </div>



                            <div class="d-grid">
                                <button type="submit" name="submit_pengaduan" class="btn btn-primary" id="submit-btn">
                                    <i class="fas fa-paper-plane me-2"></i>Kirim Pengaduan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="content-card card" data-aos="fade-up" data-aos-delay="100">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center mb-4">
                            <i class="fas fa-history fa-2x text-primary me-3"></i>
                            <h4 class="mb-0">Riwayat Pengaduan</h4>
                        </div>

                        <div class="pengaduan-summary-stat mb-4" role="status" aria-live="polite">
                            <div class="d-flex align-items-center gap-3">
                                <div class="summary-icon-wrap">
                                    <i class="fas fa-layer-group text-primary fa-lg"></i>
                                </div>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="text-muted small mb-0">Total pengaduan Anda</div>
                                    <div class="summary-number"><?php echo (int) $total; ?></div>
                                </div>
                            </div>
                        </div>

                        <?php if (mysqli_num_rows($result_pengaduan) > 0): ?>
                            <?php while ($pengaduan = mysqli_fetch_assoc($result_pengaduan)): ?>
                                <div class="pengaduan-item">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <h5 class="mb-0"><?= htmlspecialchars($pengaduan['judul']); ?></h5>
                                        <?php
                                        $status_class = '';
                                        $status_text = '';
                                        switch ($pengaduan['status']) {
                                            case 'pending':
                                                $status_class = 'warning';
                                                $status_text = 'Menunggu';
                                                break;
                                            case 'proses':
                                                $status_class = 'info';
                                                $status_text = 'Diproses';
                                                break;
                                            case 'ditolak':
                                                $status_class = 'danger';
                                                $status_text = 'Ditolak';
                                                break;
                                            case 'selesai':
                                                $status_class = 'success';
                                                $status_text = 'Selesai';
                                                break;
                                            default:
                                                $status_class = 'secondary';
                                                $status_text = ucfirst((string) $pengaduan['status']);
                                                break;
                                        }
                                        ?>
                                        <span class="badge bg-<?php echo $status_class; ?> pengaduan-status">
                                            <?php echo $status_text; ?>
                                        </span>
                                    </div>
                                    <p class="text-muted mb-3">
                                        <i class="fas fa-calendar-alt me-2"></i>
                                        <?php echo date('d/m/Y H:i', strtotime($pengaduan['created_at'])); ?>
                                    </p>
                                    <p class="mb-3"><?php echo nl2br(htmlspecialchars($pengaduan['isi'] ?? '')); ?></p>

                                    <?php if ($pengaduan['foto']): ?>
                                        <div class="mb-3">
                                            <a href="../uploads/pengaduan/<?php echo htmlspecialchars($pengaduan['foto']); ?>"
                                                class="btn btn-sm btn-outline-primary js-preview-file" data-title="Foto Pengaduan">
                                                <i class="fas fa-image me-2"></i>Lihat Foto
                                            </a>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($pengaduan['tanggapan']): ?>
                                        <div class="pengaduan-tanggapan">
                                            <h6 class="<?php echo ($pengaduan['status'] === 'ditolak') ? 'text-danger' : 'text-primary'; ?> mb-2">
                                                <i class="fas fa-reply me-2"></i><?php echo ($pengaduan['status'] === 'ditolak') ? 'Alasan Penolakan:' : 'Tanggapan:'; ?>
                                            </h6>
                                            <p class="mb-0"><?php echo nl2br(htmlspecialchars($pengaduan['tanggapan'] ?? '')); ?></p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endwhile; ?>

                            
                            <?php if ($total_pages > 1): ?>
                                <nav aria-label="Pagination" class="mt-4">
                                    <ul class="pagination justify-content-center">
                                        <?php if ($page > 1): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?page=<?php echo $page - 1; ?>" aria-label="Previous">
                                                    <span aria-hidden="true">&laquo;</span>
                                                </a>
                                            </li>
                                        <?php endif; ?>

                                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                            <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                                                <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                            </li>
                                        <?php endfor; ?>

                                        <?php if ($page < $total_pages): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?page=<?php echo $page + 1; ?>" aria-label="Next">
                                                    <span aria-hidden="true">&raquo;</span>
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                    </ul>
                                </nav>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                <p class="text-muted">Belum ada pengaduan yang diajukan.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    
    <footer class="bg-light py-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4">
                    <h5 class="fw-bold mb-4"><i class="fas fa-landmark me-2"></i>Desa Sumberjaya</h5>
                    <p class="text-muted">Website resmi Desa Sumberjaya yang menyediakan layanan informasi dan
                        administrasi online untuk meningkatkan pelayanan kepada masyarakat.</p>
                </div>
                <div class="col-lg-2 col-md-6">
                    <h6 class="fw-bold mb-4">Link Cepat</h6>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="profil.php" class="text-muted text-decoration-none">Profil Desa</a></li>
                        <li class="mb-2"><a href="potensi.php" class="text-muted text-decoration-none">Potensi Desa</a></li>
                        <li class="mb-2"><a href="berita.php" class="text-muted text-decoration-none">Berita</a></li>
                        <li class="mb-2"><a href="galeri.php" class="text-muted text-decoration-none">Galeri</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-6">
                    <h6 class="fw-bold mb-4">Layanan</h6>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="layanan-surat.php" class="text-muted text-decoration-none">Layanan
                                Surat</a></li>
                        <li class="mb-2"><a href="pengaduan.php" class="text-muted text-decoration-none">Pengaduan</a>
                        </li>
                        <li class="mb-2"><a href="register.php" class="text-muted text-decoration-none">Pendaftaran</a>
                        </li>
                    </ul>
                </div>
                <div class="col-lg-3">
                    <h6 class="fw-bold mb-4">Kontak Kami</h6>
                    <ul class="list-unstyled">
                        <li class="mb-3">
                            <i class="fas fa-map-marker-alt me-2 text-primary"></i>
                            Jl.Raya Sumberjaya No.72 Blok C.9, Sumberjaya, Kecamatan Tambun Selatan
                        </li>
                        <li class="mb-3">
                            <i class="fas fa-envelope me-2 text-primary"></i>
                            desasumberjaya@gmail.com
                        </li>
                        <li class="mb-3">
                            <i class="fas fa-phone me-2 text-primary"></i>
                            085773594903
                        </li>
                    </ul>
                </div>
            </div>
            <hr class="my-4">
            <div class="text-center text-muted">
                <small>&copy; 2026 Desa Sumberjaya. All rights reserved.</small>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php include __DIR__ . '/../components/file_preview_modal.php'; ?>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init();

        document.addEventListener('DOMContentLoaded', function () {
            var alerts = document.querySelectorAll('.auto-hide-alert');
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
    <?php include __DIR__ . '/../components/logout_modal.php'; ?>
</body>

</html>