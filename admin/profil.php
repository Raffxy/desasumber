<?php
session_start();
require_once '../config/database.php';


if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../pages/login.php");
    exit();
}


$query = "SELECT * FROM profil_desa ORDER BY id DESC LIMIT 1";
$result = mysqli_query($conn, $query);
$profil = mysqli_fetch_assoc($result);


if (!$profil) {
    $query_insert = "INSERT INTO profil_desa (
        nama_desa,
        sejarah,
        visi,
        misi,
        luas_wilayah,
        jumlah_penduduk,
        kepala_desa_nama,
        kepala_desa_jabatan,
        kepala_desa_periode,
        sekretaris_nama,
        sekretaris_jabatan,
        kaur_perencanaan_nama,
        kaur_perencanaan_jabatan,
        kaur_keuangan_nama,
        kaur_keuangan_jabatan,
        kaur_umum_nama,
        kaur_umum_jabatan,
        alamat,
        telepon,
        email,
        jam_operasional
    ) VALUES (
        'Desa Sumberjaya',
        'Desa Sumberjaya sudah berdiri sejak zaman penjajahan Belanda. Nama Sumberjaya di dapat dari pemekaran desa Lambangsari pada tahun 1967.',
        'Mewujudkan Desa Sumberjaya yang Mandiri, Rukun, dan Sejahtera melalui pembangunan yang Partisipatif dan Berkelanjutan',
        'Meningkatkan kualitas pelayanan publik|Mengembangkan potensi ekonomi lokal|Meningkatkan infrastruktur desa|Mengoptimalkan pemanfaatan teknologi informasi|Meningkatkan kesejahteraan masyarakat',
        '613',
        '106.336',
        'Ike Rahmawati',
        'PJ Kepala Desa',
        '2025 - 2029',
        'Sain Junaedi',
        'Sekretaris Desa',
        'Marhidin',
        'Kaur Perencanaan',
        'Ian Alfian',
        'Kaur Keuangan',
        'Abdul Mukti',
        'Kaur Umum',
        'Jl.Raya Sumberjaya No.72 Blok C.9, Sumberjaya, Kecamatan Tambun Selatan',
        '(021) 1234567',
        'info@desasumber.id',
        'Senin - Jumat: 08.00 - 16.00|Sabtu - Minggu: Libur'
    )";
    mysqli_query($conn, $query_insert);
    
    
    $query = "SELECT * FROM profil_desa ORDER BY id DESC LIMIT 1";
    $result = mysqli_query($conn, $query);
    $profil = mysqli_fetch_assoc($result);
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Profil Desa - Admin Panel</title>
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
                transition: transform 0.3s ease;
            }

            .sidebar.show {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
                padding: 1rem;
            }

            
            .sidebar-overlay {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.5);
                z-index: 999;
            }

            .sidebar-overlay.show {
                display: block;
            }
        }

        
        .hamburger-btn {
            position: fixed !important;
            top: 0.75rem !important;
            left: 0.5rem !important;
            z-index: 1100 !important;
            background: linear-gradient(135deg, #1a73e8 0%, #34a853 100%) !important;
            border: none !important;
            color: white !important;
            padding: 0.75rem !important;
            border-radius: 8px !important;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3) !important;
            transition: all 0.3s ease !important;
            width: 50px !important;
            height: 50px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            visibility: visible !important;
            opacity: 1 !important;
        }

        .hamburger-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.4);
        }

        .hamburger-btn:active {
            transform: scale(0.95);
        }

        .hamburger-btn i {
            font-size: 1.5rem;
        }

        @media (max-width: 768px) {
            .hamburger-btn {
                display: flex !important;
                visibility: visible !important;
                opacity: 1 !important;
            }
        }

        @media (min-width: 769px) {
            .hamburger-btn {
                display: none !important;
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
            <li class="nav-item">
                <a class="nav-link" href="potensi.php">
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

    
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

    
    <main class="main-content">
        
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="h3 mb-0"><i class="fas fa-building me-2"></i>Manajemen Profil Desa</h1>
                        <small class="text-muted">
                            Terakhir diedit oleh:
                            <?php echo isset($profil['user_id']) && $profil['user_id'] ? 'Admin #' . (int) $profil['user_id'] : 'Belum ada'; ?>
                        </small>
                    </div>
                    <a href="profil-form.php?id=<?php echo $profil['id']; ?>" class="btn btn-primary">
                        <i class="fas fa-edit me-2"></i>Edit Profil
                    </a>
                </div>

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Informasi Umum</h5>
                            </div>
                            <div class="card-body">
                                <p><strong>Nama Desa:</strong> <?php echo htmlspecialchars($profil['nama_desa']); ?></p>
                                <p><strong>Luas Wilayah:</strong> <?php echo htmlspecialchars($profil['luas_wilayah']); ?> Hektar</p>
                                <p><strong>Jumlah Penduduk:</strong> <?php echo htmlspecialchars($profil['jumlah_penduduk']); ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="fas fa-phone-alt me-2"></i>Kontak</h5>
                            </div>
                            <div class="card-body">
                                <p><strong>Alamat:</strong> <?php echo nl2br(htmlspecialchars($profil['alamat'])); ?></p>
                                <p><strong>Telepon:</strong> <?php echo htmlspecialchars($profil['telepon']); ?></p>
                                <p><strong>Email:</strong> <?php echo htmlspecialchars($profil['email']); ?></p>
                                <p><strong>Jam Operasional:</strong><br><?php echo str_replace('|', '<br>', htmlspecialchars($profil['jam_operasional'])); ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-history me-2"></i>Sejarah Desa</h5>
                    </div>
                    <div class="card-body">
                        <p><?php echo nl2br(htmlspecialchars($profil['sejarah'])); ?></p>
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-bullseye me-2"></i>Visi dan Misi</h5>
                    </div>
                    <div class="card-body">
                        <h6 class="text-primary">Visi</h6>
                        <p class="mb-4"><?php echo htmlspecialchars($profil['visi']); ?></p>
                        <h6 class="text-primary">Misi</h6>
                        <ul>
                            <?php 
                            $misi_items = explode('|', $profil['misi']);
                            foreach ($misi_items as $misi): 
                            ?>
                                <li><?php echo htmlspecialchars(trim($misi)); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-sitemap me-2"></i>Struktur Pemerintahan</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <strong>Kepala Desa:</strong><br>
                                <?php echo htmlspecialchars($profil['kepala_desa_nama']); ?><br>
                                <span class="badge bg-primary"><?php echo htmlspecialchars($profil['kepala_desa_jabatan']); ?></span><br>
                                <small class="text-muted"><?php echo htmlspecialchars($profil['kepala_desa_periode']); ?></small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <strong>Sekretaris:</strong><br>
                                <?php echo htmlspecialchars($profil['sekretaris_nama']); ?><br>
                                <span class="badge bg-info"><?php echo htmlspecialchars($profil['sekretaris_jabatan']); ?></span>
                            </div>
                            <div class="col-md-4 mb-3">
                                <strong>Kaur Perencanaan:</strong><br>
                                <?php echo htmlspecialchars($profil['kaur_perencanaan_nama']); ?><br>
                                <span class="badge bg-secondary"><?php echo htmlspecialchars($profil['kaur_perencanaan_jabatan']); ?></span>
                            </div>
                            <div class="col-md-4 mb-3">
                                <strong>Kaur Keuangan:</strong><br>
                                <?php echo htmlspecialchars($profil['kaur_keuangan_nama']); ?><br>
                                <span class="badge bg-secondary"><?php echo htmlspecialchars($profil['kaur_keuangan_jabatan']); ?></span>
                            </div>
                            <div class="col-md-4 mb-3">
                                <strong>Kaur Umum:</strong><br>
                                <?php echo htmlspecialchars($profil['kaur_umum_nama']); ?><br>
                                <span class="badge bg-secondary"><?php echo htmlspecialchars($profil['kaur_umum_jabatan']); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            const hamburgerBtn = document.getElementById('hamburgerBtn');
            
            
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
            
            
            if (window.innerWidth <= 768) {
                hamburgerBtn.style.display = 'flex';
                hamburgerBtn.style.visibility = 'visible';
                hamburgerBtn.style.opacity = '1';
            }
        });

        
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        }

        
        document.addEventListener('DOMContentLoaded', function() {
            const overlay = document.getElementById('sidebarOverlay');
            if (overlay) {
                overlay.addEventListener('click', function() {
                    toggleSidebar();
                });
            }
        });

        
        window.addEventListener('resize', function() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            const hamburgerBtn = document.getElementById('hamburgerBtn');
            
            if (window.innerWidth > 768) {
                sidebar.classList.remove('show');
                overlay.classList.remove('show');
                hamburgerBtn.style.display = 'none';
            } else {
                hamburgerBtn.style.display = 'flex';
                hamburgerBtn.style.visibility = 'visible';
                hamburgerBtn.style.opacity = '1';
            }
        });

        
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
