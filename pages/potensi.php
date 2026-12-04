<?php
session_start();
require_once '../config/database.php';
require_once '../config/view_helpers.php';


$detail_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$detail_potensi = null;

if ($detail_id > 0) {
    $detail_query = "SELECT * FROM potensi_desa WHERE id = $detail_id";
    $detail_result = mysqli_query($conn, $detail_query);
    $detail_potensi = mysqli_fetch_assoc($detail_result);
}


$items_per_page = 4;
$current_page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$start = ($current_page - 1) * $items_per_page;

$where_clauses = [];

if (isset($_GET['kategori']) && !empty($_GET['kategori'])) {
    $kategori = mysqli_real_escape_string($conn, $_GET['kategori']);
    $where_clauses[] = "kategori = '$kategori'";
}

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = mysqli_real_escape_string($conn, $_GET['search']);
    $where_clauses[] = "(nama_potensi LIKE '%$search%' OR deskripsi_singkat LIKE '%$search%')";
}

$where_clause = empty($where_clauses) ? "" : "WHERE " . implode(" AND ", $where_clauses);


$count_query = "SELECT COUNT(*) as total FROM potensi_desa $where_clause";
$count_result = mysqli_query($conn, $count_query);
$total_items = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_items / $items_per_page);


$query = "SELECT * FROM potensi_desa $where_clause ORDER BY created_at DESC LIMIT $start, $items_per_page";
$result = mysqli_query($conn, $query);


$kategori_query = "SELECT DISTINCT kategori FROM potensi_desa WHERE kategori IS NOT NULL AND kategori <> ''";
$kategori_result = mysqli_query($conn, $kategori_query);
$categories = [];
while ($row = mysqli_fetch_assoc($kategori_result)) {
    $categories[] = $row['kategori'];
}

$show_detail = $detail_potensi && $detail_id > 0;
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $show_detail ? htmlspecialchars($detail_potensi['nama_potensi']) . ' - ' : ''; ?>Potensi Desa - Desa Sumberjaya</title>
    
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
            height: 100%;
        }

        .content-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
        }

        .badge-kategori {
            font-size: 0.8rem;
            padding: 0.35rem 0.9rem;
            border-radius: 20px;
            background: rgba(0, 123, 255, 0.08);
            color: #007bff;
            font-weight: 500;
        }

        .meta-info {
            font-size: 0.85rem;
            color: #a0a0a0;
        }

        .search-box {
            padding: 1rem;
            background: white;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 1rem;
        }

        .kategori-filter {
            padding: 1rem;
            background: white;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .kategori-chip {
            font-size: 0.85rem;
            padding: 0.35rem 0.9rem;
            border-radius: 20px;
            border: 1px solid #e0e0e0;
            color: #555;
            background: #fff;
            text-decoration: none;
        }

        .kategori-chip.active,
        .kategori-chip:hover {
            background: #007bff;
            color: #fff;
            border-color: #007bff;
        }

        
        .potensi-detail-section {
            background: #fff;
        }

        .potensi-detail-hero .img-cover {
            width: 100%;
            height: 320px;
            object-fit: cover;
        }

        .potensi-article .content {
            line-height: 1.8;
            color: #333;
        }

        .potensi-article .lead-short {
            font-size: 1.1rem;
            line-height: 1.65;
            color: #444;
        }

        @media (max-width: 576px) {
            .potensi-detail-hero .img-cover {
                height: 200px;
            }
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
                        <a class="nav-link active" href="potensi.php">Potensi Desa</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="layanan-surat.php">Layanan Surat</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="pengaduan.php">Pengaduan</a>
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
                <div class="col-lg-7" data-aos="fade-right">
                    <h1 class="display-5 mb-3">Potensi Desa Sumberjaya</h1>
                    <p class="lead text-muted">
                        Mengenal berbagai potensi unggulan desa, mulai dari pertanian, UMKM, hingga destinasi wisata yang
                        menjadi kekuatan ekonomi dan sosial masyarakat.
                    </p>
                </div>
                <div class="col-lg-5 text-lg-end mt-4 mt-lg-0" data-aos="fade-left">
                    <i class="fas fa-seedling fa-4x text-success"></i>
                </div>
            </div>
        </div>
    </div>

    <?php if ($show_detail): ?>
        
        <section class="potensi-detail-section border-bottom">
            <div class="container py-4 py-lg-5">
                <div class="row justify-content-center">
                    <div class="col-lg-10 col-xl-9">
                        <nav aria-label="breadcrumb" class="mb-4">
                            <ol class="breadcrumb">
                                <li class="breadcrumb-item"><a href="../index.php">Beranda</a></li>
                                <li class="breadcrumb-item"><a href="potensi.php">Potensi Desa</a></li>
                                <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($detail_potensi['nama_potensi']); ?></li>
                            </ol>
                        </nav>

                        <article class="potensi-article">
                            <div class="card shadow-sm border-0 mb-0">
                                <?php if (!empty($detail_potensi['gambar'])): ?>
                                    <div class="potensi-detail-hero">
                                        <img src="../uploads/potensi/<?= htmlspecialchars($detail_potensi['gambar']); ?>"
                                            class="img-cover" alt="<?= htmlspecialchars($detail_potensi['nama_potensi']); ?>">
                                    </div>
                                <?php endif; ?>
                                <div class="card-body p-4 p-lg-5">
                                    <?php if (!empty($detail_potensi['kategori'])): ?>
                                        <span class="badge-kategori"><?= htmlspecialchars($detail_potensi['kategori']); ?></span>
                                    <?php endif; ?>
                                    <h1 class="h3 fw-bold mt-3 mb-3"><?= htmlspecialchars($detail_potensi['nama_potensi']); ?></h1>
                                    <div class="d-flex flex-wrap align-items-center text-muted mb-4 small">
                                        <?php if (!empty($detail_potensi['created_at'])): ?>
                                            <div class="me-3 mb-1">
                                                <i class="far fa-calendar-alt me-1"></i>
                                                <?= date('d M Y', strtotime($detail_potensi['created_at'])); ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($detail_potensi['lokasi'])): ?>
                                            <div class="me-3 mb-1">
                                                <i class="fas fa-map-marker-alt me-1"></i>
                                                <?= htmlspecialchars(normalize_text_linebreaks($detail_potensi['lokasi'])); ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($detail_potensi['dampak'])): ?>
                                            <div class="mb-1">
                                                <i class="fas fa-hands-helping me-1"></i>
                                                <?= nl2br(htmlspecialchars(normalize_text_linebreaks($detail_potensi['dampak']))); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <?php if (!empty($detail_potensi['deskripsi_singkat'])): ?>
                                        <p class="lead-short mb-4"><?= nl2br(htmlspecialchars(normalize_text_linebreaks($detail_potensi['deskripsi_singkat']))); ?></p>
                                    <?php endif; ?>

                                    <?php if (!empty($detail_potensi['deskripsi_lengkap'])): ?>
                                        <div class="content mb-0">
                                            <?= nl2br(htmlspecialchars(normalize_text_linebreaks($detail_potensi['deskripsi_lengkap']))); ?>
                                        </div>
                                    <?php endif; ?>

                                    <div class="mt-4 pt-3 border-top">
                                        <a href="potensi.php" class="btn btn-outline-primary">
                                            <i class="fas fa-arrow-left me-2"></i>Kembali ke daftar potensi
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </div>
                </div>
            </div>
        </section>
    <?php endif; ?>

    
    <div class="container py-5">
        <div class="row g-4">
            <div class="col-lg-4">
                
                <div class="search-box" data-aos="fade-up">
                    <form method="GET" class="d-flex">
                        <input type="text" name="search" class="form-control me-2" placeholder="Cari potensi..."
                            value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                        <?php if (isset($_GET['kategori'])): ?>
                            <input type="hidden" name="kategori" value="<?= htmlspecialchars($_GET['kategori']); ?>">
                        <?php endif; ?>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </div>

                
                <?php if (!empty($categories)): ?>
                    <div class="kategori-filter" data-aos="fade-up">
                        <h5 class="mb-3">Kategori Potensi</h5>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="potensi.php<?= isset($_GET['search']) ? '?search=' . urlencode($_GET['search']) : ''; ?>"
                                class="kategori-chip <?= !isset($_GET['kategori']) ? 'active' : ''; ?>">
                                Semua
                            </a>
                            <?php foreach ($categories as $cat): ?>
                                <a href="?kategori=<?= urlencode($cat); ?><?= isset($_GET['search']) ? '&search=' . urlencode($_GET['search']) : ''; ?>"
                                    class="kategori-chip <?= (isset($_GET['kategori']) && $_GET['kategori'] === $cat) ? 'active' : ''; ?>">
                                    <?= htmlspecialchars($cat); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-8">
                <div class="row g-4">
                    <?php if (mysqli_num_rows($result) > 0): ?>
                        <?php while ($pot = mysqli_fetch_assoc($result)): ?>
                            <div class="col-md-6" data-aos="fade-up">
                                <div class="content-card card h-100">
                                    <div class="card-body">
                                        <?php if (!empty($pot['kategori'])): ?>
                                            <span class="badge-kategori"><?= htmlspecialchars($pot['kategori']); ?></span>
                                        <?php endif; ?>
                                        <h5 class="mt-3 mb-2">
                                            <a href="potensi.php?id=<?= $pot['id']; ?>"
                                                class="text-decoration-none text-dark">
                                                <?= htmlspecialchars($pot['nama_potensi']); ?>
                                            </a>
                                        </h5>
                                        <?php if (!empty($pot['lokasi'])): ?>
                                            <p class="meta-info mb-2">
                                                <i class="fas fa-map-marker-alt me-1"></i>
                                                <?= htmlspecialchars(normalize_text_linebreaks($pot['lokasi'])); ?>
                                            </p>
                                        <?php endif; ?>
                                        <?php if (!empty($pot['dampak'])): ?>
                                            <p class="small mb-1">
                                                <strong>Dampak:</strong>
                                                <?= htmlspecialchars(normalize_text_linebreaks($pot['dampak'])); ?>
                                            </p>
                                        <?php endif; ?>
                                        <p class="mb-0 mt-2 text-muted">
                                            <?php
                                            $excerpt = strip_tags(normalize_text_linebreaks($pot['deskripsi_singkat']));
                                            $excerpt = preg_replace('/\s+/u', ' ', trim($excerpt));
                                            echo strlen($excerpt) > 120 ? htmlspecialchars(substr($excerpt, 0, 120)) . "..." : htmlspecialchars($excerpt);
                                            ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="col-12 text-center py-5" data-aos="fade-up">
                            <i class="fas fa-seedling fa-3x text-muted mb-3"></i>
                            <p class="lead text-muted">
                                <?php if (isset($_GET['search']) || isset($_GET['kategori'])): ?>
                                    Tidak ada potensi desa yang sesuai dengan filter Anda.
                                <?php else: ?>
                                    Belum ada data potensi desa yang ditampilkan.
                                <?php endif; ?>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>

                
                <?php if ($total_pages > 1): ?>
                    <nav aria-label="Page navigation" class="mt-4">
                        <ul class="pagination justify-content-center">
                            <?php if ($current_page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link"
                                        href="?page=<?= $current_page - 1; ?><?= isset($_GET['kategori']) ? '&kategori=' . urlencode($_GET['kategori']) : ''; ?><?= isset($_GET['search']) ? '&search=' . urlencode($_GET['search']) : ''; ?>">
                                        <i class="fas fa-chevron-left"></i>
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?= $i == $current_page ? 'active' : ''; ?>">
                                    <a class="page-link"
                                        href="?page=<?= $i; ?><?= isset($_GET['kategori']) ? '&kategori=' . urlencode($_GET['kategori']) : ''; ?><?= isset($_GET['search']) ? '&search=' . urlencode($_GET['search']) : ''; ?>">
                                        <?= $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>

                            <?php if ($current_page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link"
                                        href="?page=<?= $current_page + 1; ?><?= isset($_GET['kategori']) ? '&kategori=' . urlencode($_GET['kategori']) : ''; ?><?= isset($_GET['search']) ? '&search=' . urlencode($_GET['search']) : ''; ?>">
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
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
                        <li class="mb-2"><a href="layanan-surat.php" class="text-muted text-decoration-none">Layanan Surat</a></li>
                        <li class="mb-2"><a href="pengaduan.php" class="text-muted text-decoration-none">Pengaduan</a></li>
                        <li class="mb-2"><a href="register.php" class="text-muted text-decoration-none">Pendaftaran</a></li>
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
                <small>&copy; <?= date('Y'); ?> Desa Sumberjaya. All rights reserved.</small>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init();
    </script>
    <?php include __DIR__ . '/../components/logout_modal.php'; ?>
</body>

</html>

