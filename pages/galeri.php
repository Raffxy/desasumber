<?php
session_start();
require_once '../config/database.php';


$items_per_page = 12;
$current_page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$start = ($current_page - 1) * $items_per_page;


$count_query = "SELECT COUNT(*) as total FROM galeri";
$count_result = mysqli_query($conn, $count_query);
$total_items = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_items / $items_per_page);


$query = "SELECT * FROM galeri ORDER BY created_at DESC LIMIT $start, $items_per_page";
$result = mysqli_query($conn, $query);

if (!$result) {
    die("Error in query: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Galeri - Desa Sumberjaya</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/css/lightbox.min.css" rel="stylesheet">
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

        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 1.5rem;
            padding: 1.5rem 0;
        }

        .gallery-item {
            position: relative;
            border-radius: 15px;
            overflow: hidden;
            aspect-ratio: 1;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            background: white;
            transition: all 0.3s ease;
        }

        .gallery-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
        }

        .gallery-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .gallery-item:hover img {
            transform: scale(1.05);
        }

        .gallery-item .overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 1rem;
            background: linear-gradient(to top, rgba(0, 0, 0, 0.8), transparent);
            color: white;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .gallery-item:hover .overlay {
            opacity: 1;
        }

        .gallery-item .overlay h5 {
            margin: 0;
            font-size: 1.1rem;
            font-weight: 600;
        }

        .gallery-item .overlay p {
            margin: 0.5rem 0 0;
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .page-link {
            border: none;
            padding: 0.75rem 1rem;
            margin: 0 0.25rem;
            border-radius: 8px;
            color: #007bff;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .page-link:hover {
            background: #007bff;
            color: white;
            transform: translateY(-2px);
        }

        .page-item.active .page-link {
            background: #007bff;
            color: white;
            box-shadow: 0 5px 15px rgba(0, 123, 255, 0.2);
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
                        <a class="nav-link" href="pengaduan.php">Pengaduan</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="berita.php">Berita</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="galeri.php">Galeri</a>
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

    
    <header class="page-header">
        <div class="container">
            <div class="row">
                <div class="col-12 text-center" data-aos="fade-up">
                    <h1 class="display-4 fw-bold mb-3">Galeri Foto</h1>
                    <p class="lead text-secondary">Dokumentasi kegiatan dan momen penting Desa Sumberjaya</p>
                </div>
            </div>
        </div>
    </header>

    
    <main class="py-5">
        <div class="container">
            <div class="gallery-grid" data-aos="fade-up">
                <?php
                if (mysqli_num_rows($result) > 0):
                    while ($row = mysqli_fetch_assoc($result)):
                        $image_path = "../uploads/galeri/" . $row['gambar'];
                        $default_image = "../assets/images/no-image.jpg";
                        ?>
                        <a href="<?php echo file_exists($image_path) ? $image_path : $default_image; ?>" class="gallery-item"
                            data-lightbox="gallery" data-title="<?php echo htmlspecialchars($row['judul']); ?>"
                            data-aos="zoom-in">
                            <img src="<?php echo file_exists($image_path) ? $image_path : $default_image; ?>"
                                alt="<?php echo htmlspecialchars($row['judul']); ?>">
                            <div class="overlay">
                                <h5><?php echo htmlspecialchars($row['judul']); ?></h5>
                                <?php if (!empty($row['deskripsi'])): ?>
                                    <p><?php echo htmlspecialchars($row['deskripsi']); ?></p>
                                <?php endif; ?>
                            </div>
                        </a>
                    <?php
                    endwhile;
                else:
                    ?>
                    <div class="text-center py-5 w-100">
                        <i class="fas fa-images fa-3x text-muted mb-3"></i>
                        <p class="text-muted">Belum ada foto dalam galeri</p>
                    </div>
                <?php endif; ?>
            </div>

            
            <?php if ($total_pages > 1): ?>
                <div class="d-flex justify-content-center mt-4">
                    <nav aria-label="Page navigation">
                        <ul class="pagination">
                            <?php if ($current_page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $current_page - 1; ?>">
                                        <i class="fas fa-chevron-left"></i>
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?php echo $i === $current_page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>

                            <?php if ($current_page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $current_page + 1; ?>">
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>
        </div>
    </main>

    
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
                        <li class="mb-2"><a href="profil.php" class="text-muted text-decoration-none">Profil Desa</a>
                        </li>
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
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/js/lightbox.min.js"></script>
    <script>
        AOS.init({
            duration: 800,
            once: true
        });

        lightbox.option({
            'resizeDuration': 200,
            'wrapAround': true,
            'showImageNumberLabel': false
        });
    </script>
</body>

</html>