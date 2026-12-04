<?php
session_start();
require_once '../config/database.php';


if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../pages/login.php");
    exit();
}


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = (int) $_SESSION['user_id'];
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $errors = [];

    
    if (empty($judul)) {
        $errors[] = "Judul foto tidak boleh kosong!";
    }

    
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['gambar']['name'];
        $filetype = pathinfo($filename, PATHINFO_EXTENSION);

        if (!in_array(strtolower($filetype), $allowed)) {
            $errors[] = 'Format file tidak diizinkan. Gunakan: ' . implode(', ', $allowed);
        } else {
            
            $new_filename = uniqid() . '.' . $filetype;
            $upload_path = "../uploads/galeri/" . $new_filename;

            if (move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_path)) {
                
                $sql = "INSERT INTO galeri (judul, deskripsi, gambar, user_id) VALUES (?, ?, ?, ?)";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "sssi", $judul, $deskripsi, $new_filename, $user_id);

                if (mysqli_stmt_execute($stmt)) {
                    $_SESSION['success'] = "Foto berhasil ditambahkan!";
                    header("Location: galeri.php");
                    exit();
                } else {
                    $errors[] = "Gagal menyimpan data ke database!";
                    
                    unlink($upload_path);
                }
            } else {
                $errors[] = 'Gagal mengupload file!';
            }
        }
    } else {
        $errors[] = 'Pilih file gambar terlebih dahulu!';
    }

    if (!empty($errors)) {
        $_SESSION['error'] = implode('<br>', $errors);
    }
}


$query = "SELECT * FROM galeri ORDER BY created_at DESC";
$result = mysqli_query($conn, $query);


if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id = (int) $_GET['id'];

    
    $query = "SELECT gambar FROM galeri WHERE id = $id";
    $result = mysqli_query($conn, $query);
    $galeri = mysqli_fetch_assoc($result);

    if ($galeri && file_exists("../uploads/galeri/" . $galeri['gambar'])) {
        unlink("../uploads/galeri/" . $galeri['gambar']);
    }

    
    $query = "DELETE FROM galeri WHERE id = $id";
    if (mysqli_query($conn, $query)) {
        $_SESSION['success'] = "Gambar berhasil dihapus!";
    } else {
        $_SESSION['error'] = "Gagal menghapus gambar!";
    }

    header("Location: galeri.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Galeri - Admin Desa Sumberjaya</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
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
            border-radius: 6px;
            box-shadow: 0 0 8px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s ease;
        }

        .card:hover {
            transform: translateY(-3px);
        }

        .btn-action {
            padding: 0.4rem 0.8rem;
            font-size: 0.9rem;
        }

        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            gap: 1rem;
            padding: 1rem;
            margin: 0;
        }

        .gallery-item {
            position: relative;
            border-radius: 10px;
            overflow: hidden;
            aspect-ratio: 1;
            box-shadow: 0 3px 6px rgba(0, 0, 0, 0.08);
            background: white;
        }

        .gallery-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .gallery-item:hover img {
            transform: scale(1.03);
        }

        .gallery-item .overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0.75rem;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .gallery-item:hover .overlay {
            opacity: 1;
        }

        .action-btn {
            padding: 0.5rem 1rem;
            border-radius: 5px;
            color: white;
            text-decoration: none;
            transition: background 0.3s ease;
        }

        .action-btn.edit {
            background: var(--primary-color);
        }

        .action-btn.delete {
            background: #dc3545;
        }

        .action-btn:hover {
            opacity: 0.9;
            color: white;
        }

        .upload-area {
            border: 2px dashed #ddd;
            border-radius: 10px;
            padding: 2rem;
            text-align: center;
            background: white;
            cursor: pointer;
            transition: border-color 0.3s ease;
        }

        .upload-area:hover {
            border-color: var(--primary-color);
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
                <a class="nav-link active" href="galeri.php">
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

    
    <main class="main-content">
        
        <button class="btn btn-primary d-md-none mb-3" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
        </button>

        <div class="mb-4">
            <h1 class="h3 mb-0 text-gray-800">Manajemen Galeri</h1>
            <p class="text-muted">Kelola foto dan gambar untuk galeri desa</p>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div></div>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadModal">
                <i class="fas fa-plus me-2"></i>Tambah Foto
            </button>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php
                echo $_SESSION['success'];
                unset($_SESSION['success']);
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php
                echo $_SESSION['error'];
                unset($_SESSION['error']);
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="gallery-grid">
                <?php
                if (mysqli_num_rows($result) > 0):
                    while ($row = mysqli_fetch_assoc($result)):
                        $image_path = "../uploads/galeri/" . $row['gambar'];
                        $default_image = "../assets/images/no-image.jpg";
                        ?>
                        <div class="gallery-item">
                            <img src="<?php echo file_exists($image_path) ? $image_path : $default_image; ?>"
                                alt="<?php echo htmlspecialchars($row['judul']); ?>"
                                title="<?php echo htmlspecialchars($row['judul']); ?>">
                            <div class="overlay">
                                <a href="galeri-form.php?id=<?php echo $row['id']; ?>" class="action-btn edit" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="?action=delete&id=<?php echo $row['id']; ?>" class="action-btn delete"
                                    onclick="return confirm('Apakah Anda yakin ingin menghapus foto ini?')" title="Hapus">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </div>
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
        </div>
    </main>
    </div>
    </div>

    
    <div class="modal fade" id="uploadModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Upload Foto Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="" method="POST" enctype="multipart/form-data" id="uploadForm">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="judul" class="form-label">Judul Foto</label>
                            <input type="text" class="form-control" id="judul" name="judul" required>
                        </div>
                        <div class="mb-3">
                            <label for="deskripsi" class="form-label">Deskripsi</label>
                            <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3"></textarea>
                        </div>
                        <div class="upload-area" onclick="document.getElementById('gambar').click()">
                            <div id="preview-area">
                                <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-3"></i>
                                <p class="mb-0">Klik atau seret foto ke sini</p>
                            </div>
                            <input type="file" id="gambar" name="gambar" accept="image/*" style="display: none"
                                required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Upload</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('show');
        }

        function updatePreview(file) {
            if (file) {
                const reader = new FileReader();
                const previewArea = document.getElementById('preview-area');

                reader.onload = function (e) {
                    previewArea.innerHTML = `
                        <img src="${e.target.result}" style="max-height: 200px; max-width: 100%; margin-bottom: 1rem;">
                        <p class="mb-0">${file.name}</p>
                    `;
                }

                reader.readAsDataURL(file);
            }
        }

        
        document.getElementById('gambar').addEventListener('change', function (e) {
            const file = e.target.files[0];
            updatePreview(file);
        });

        
        document.getElementById('uploadModal').addEventListener('hidden.bs.modal', function () {
            document.getElementById('uploadForm').reset();
            document.getElementById('preview-area').innerHTML = `
                <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-3"></i>
                <p class="mb-0">Klik atau seret foto ke sini</p>
            `;
        });

        
        const uploadArea = document.querySelector('.upload-area');

        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            uploadArea.addEventListener(eventName, function (e) {
                e.preventDefault();
                e.stopPropagation();
            });
        });

        ['dragenter', 'dragover'].forEach(eventName => {
            uploadArea.addEventListener(eventName, function () {
                uploadArea.classList.add('border-primary');
            });
        });

        ['dragleave', 'drop'].forEach(eventName => {
            uploadArea.addEventListener(eventName, function () {
                uploadArea.classList.remove('border-primary');
            });
        });

        uploadArea.addEventListener('drop', function (e) {
            const dt = e.dataTransfer;
            const file = dt.files[0];

            if (file) {
                document.getElementById('gambar').files = dt.files;
                updatePreview(file);
            }
        });
    </script>
    <script>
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