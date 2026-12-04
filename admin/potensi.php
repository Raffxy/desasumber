<?php
session_start();
require_once '../config/database.php';
require_once '../config/view_helpers.php';


if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../pages/login.php");
    exit();
}


if (isset($_POST['delete_id'])) {
    $id = (int) $_POST['delete_id'];

    $query = "DELETE FROM potensi_desa WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['success'] = "Data potensi desa berhasil dihapus!";
    } else {
        $_SESSION['error'] = "Gagal menghapus data potensi desa!";
    }

    header("Location: potensi.php");
    exit();
}


$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;


$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$kategori_filter = isset($_GET['kategori']) ? mysqli_real_escape_string($conn, $_GET['kategori']) : '';
$where = [];

if ($search) {
    $where[] = "(nama_potensi LIKE '%$search%' OR deskripsi_singkat LIKE '%$search%')";
}

if ($kategori_filter) {
    $where[] = "kategori = '$kategori_filter'";
}

$where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";


$total_query = "SELECT COUNT(*) as count FROM potensi_desa $where_clause";
$total_result = mysqli_query($conn, $total_query);
$total_records = mysqli_fetch_assoc($total_result)['count'];
$total_pages = ceil($total_records / $per_page);


$query = "SELECT * FROM potensi_desa $where_clause ORDER BY created_at DESC LIMIT $offset, $per_page";
$result = mysqli_query($conn, $query);


$kategori_query = "SELECT DISTINCT kategori FROM potensi_desa WHERE kategori IS NOT NULL AND kategori <> ''";
$kategori_result = mysqli_query($conn, $kategori_query);
$kategori_list = [];
while ($row = mysqli_fetch_assoc($kategori_result)) {
    $kategori_list[] = $row['kategori'];
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Potensi Desa - Admin Desa Sumberjaya</title>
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
        }

        
        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .table {
            table-layout: fixed;
            width: 100%;
        }

        .badge {
            border-radius: 30px;
            padding: 0.4rem 0.8rem;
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
                        <a class="nav-link" href="profil.php">
                            <i class="fas fa-building"></i>
                            Profil Desa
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
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb bg-transparent p-0 mb-1">
                                <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Dashboard</a></li>
                                <li class="breadcrumb-item active" aria-current="page">Potensi Desa</li>
                            </ol>
                        </nav>
                        <h1 class="h3 mb-0">Manajemen Potensi Desa</h1>
                    </div>
                    <a href="potensi-form.php" class="btn btn-primary">
                        <i class="fas fa-plus me-1"></i> Tambah Potensi
                    </a>
                </div>

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php
                        echo $_SESSION['success'];
                        unset($_SESSION['success']);
                        ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php
                        echo $_SESSION['error'];
                        unset($_SESSION['error']);
                        ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-2">
                            <div class="col-md-4">
                                <input type="text" name="search" class="form-control"
                                    placeholder="Cari nama potensi / deskripsi..."
                                    value="<?= htmlspecialchars($search); ?>">
                            </div>
                            <div class="col-md-4">
                                <select name="kategori" class="form-select" onchange="this.form.submit()">
                                    <option value="">Semua Kategori</option>
                                    <?php foreach ($kategori_list as $kat): ?>
                                        <option value="<?= htmlspecialchars($kat); ?>" <?= $kategori_filter === $kat ? 'selected' : ''; ?>>
                                            <?= htmlspecialchars($kat); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary w-100">Filter</button>
                            </div>
                            <div class="col-md-2">
                                <a href="potensi.php" class="btn btn-secondary w-100">Reset</a>
                            </div>
                        </form>
                    </div>
                </div>

                
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 6%;">No</th>
                                        <th style="width: 8%;">Gambar</th>
                                        <th style="width: 16%;">Nama Potensi</th>
                                        <th style="width: 12%;">Kategori</th>
                                        <th style="width: 16%;">Lokasi</th>
                                        <th style="width: 18%;">Dampak</th>
                                        <th style="width: 14%;">Terakhir Diedit Oleh</th>
                                        <th style="width: 12%;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $no = $offset + 1;
                                    while ($row = mysqli_fetch_assoc($result)):
                                        ?>
                                        <tr>
                                            <td><?= $no++; ?></td>
                                            <td>
                                                <?php if (!empty($row['gambar'])): ?>
                                                    <img src="../uploads/potensi/<?= htmlspecialchars($row['gambar']); ?>"
                                                         alt="Gambar potensi"
                                                         style="width: 48px; height: 48px; object-fit: cover; border-radius: 8px;">
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-truncate" title="<?= htmlspecialchars($row['nama_potensi'] ?? '-'); ?>">
                                                <?= htmlspecialchars($row['nama_potensi'] ?? '-'); ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($row['kategori'])): ?>
                                                    <span class="badge bg-primary"><?= htmlspecialchars($row['kategori']); ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-truncate" title="<?= htmlspecialchars(normalize_text_linebreaks($row['lokasi'] ?: '-')); ?>">
                                                <?= htmlspecialchars(normalize_text_linebreaks($row['lokasi'] ?: '-')); ?>
                                            </td>
                                            <td class="text-truncate" title="<?= htmlspecialchars(normalize_text_linebreaks($row['dampak'] ?: '-')); ?>">
                                                <?= htmlspecialchars(normalize_text_linebreaks($row['dampak'] ?: '-')); ?>
                                            </td>
                                            <td>
                                                <?= isset($row['user_id']) && $row['user_id'] ? 'Admin #' . (int) $row['user_id'] : '-'; ?>
                                            </td>
                                            <td>
                                                <div class="d-flex gap-2">
                                                    <a href="../pages/potensi.php?id=<?= $row['id']; ?>" target="_blank"
                                                        class="btn btn-sm btn-info" title="Lihat di Halaman User">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="potensi-form.php?id=<?= $row['id']; ?>"
                                                        class="btn btn-sm btn-warning" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <form action="potensi.php" method="POST" style="display:inline;"
                                                        onsubmit="return confirm('Yakin ingin menghapus potensi <?= htmlspecialchars($row['nama_potensi']); ?>?');">
                                                        <input type="hidden" name="delete_id" value="<?= $row['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger" title="Hapus">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                    <?php if ($no === $offset + 1): ?>
                                        <tr>
                                            <td colspan="8" class="text-center text-muted">Belum ada data potensi desa.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        
                        <?php if ($total_pages > 1): ?>
                            <nav aria-label="Page navigation" class="mt-3">
                                <ul class="pagination justify-content-center">
                                    <li class="page-item <?= $page <= 1 ? 'disabled' : ''; ?>">
                                        <a class="page-link"
                                            href="?page=<?= $page - 1; ?>&search=<?= urlencode($search); ?>&kategori=<?= urlencode($kategori_filter); ?>">Previous</a>
                                    </li>
                                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                        <li class="page-item <?= $i == $page ? 'active' : ''; ?>">
                                            <a class="page-link"
                                                href="?page=<?= $i; ?>&search=<?= urlencode($search); ?>&kategori=<?= urlencode($kategori_filter); ?>"><?= $i; ?></a>
                                        </li>
                                    <?php endfor; ?>
                                    <li class="page-item <?= $page >= $total_pages ? 'disabled' : ''; ?>">
                                        <a class="page-link"
                                            href="?page=<?= $page + 1; ?>&search=<?= urlencode($search); ?>&kategori=<?= urlencode($kategori_filter); ?>">Next</a>
                                    </li>
                                </ul>
                            </nav>
                        <?php endif; ?>
                    </div>
                </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            if (sidebar) sidebar.classList.toggle('show');
        }

        document.addEventListener('DOMContentLoaded', function () {
            const sidebar = document.getElementById('sidebar');
            if (sidebar) sidebar.classList.remove('show');

            if (window.AOS) {
                document.querySelectorAll('.card, .breadcrumb, .alert, .page-wrap, .table-responsive').forEach(el => {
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
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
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

