<?php
session_start();
require_once '../config/database.php';


if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../pages/login.php");
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$is_edit = $id > 0;


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $tempat_lahir = mysqli_real_escape_string($conn, $_POST['tempat_lahir']);
    $tanggal_lahir = mysqli_real_escape_string($conn, $_POST['tanggal_lahir']);
    $jenis_kelamin = mysqli_real_escape_string($conn, $_POST['jenis_kelamin']);
    $agama = mysqli_real_escape_string($conn, $_POST['agama']);
    $pekerjaan = mysqli_real_escape_string($conn, $_POST['pekerjaan']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $nik = mysqli_real_escape_string($conn, $_POST['nik']);
    $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
    $no_hp = mysqli_real_escape_string($conn, $_POST['no_hp']);
    
    $errors = [];
    
    
    if (empty($username)) $errors[] = "Username tidak boleh kosong!";
    if (empty($nama_lengkap)) $errors[] = "Nama tidak boleh kosong!";
    if (empty($tempat_lahir)) $errors[] = "Tempat lahir tidak boleh kosong!";
    if (empty($tanggal_lahir)) $errors[] = "Tanggal lahir tidak boleh kosong!";
    if (empty($jenis_kelamin)) $errors[] = "Jenis kelamin tidak boleh kosong!";
    if (empty($agama)) $errors[] = "Agama tidak boleh kosong!";
    if (empty($pekerjaan)) $errors[] = "Pekerjaan tidak boleh kosong!";
    if (empty($email)) $errors[] = "Email tidak boleh kosong!";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Format email tidak valid!";
    if (empty($nik)) $errors[] = "NIK tidak boleh kosong!";
    if (strlen($nik) !== 16) $errors[] = "NIK harus 16 digit!";
    if (empty($alamat)) $errors[] = "Alamat tidak boleh kosong!";
    if (empty($no_hp)) $errors[] = "No. HP tidak boleh kosong!";
    
    
    $username_check_query = "SELECT id FROM users WHERE username = ? AND id != ?";
    $stmt = mysqli_prepare($conn, $username_check_query);
    mysqli_stmt_bind_param($stmt, "si", $username, $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if (mysqli_num_rows($result) > 0) {
        $errors[] = "Username sudah digunakan!";
    }
    
    
    $email_check_query = "SELECT id FROM users WHERE email = ? AND id != ?";
    $stmt = mysqli_prepare($conn, $email_check_query);
    mysqli_stmt_bind_param($stmt, "si", $email, $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if (mysqli_num_rows($result) > 0) {
        $errors[] = "Email sudah digunakan!";
    }
    
    
    $nik_check_query = "SELECT id FROM users WHERE nik = ? AND id != ?";
    $stmt = mysqli_prepare($conn, $nik_check_query);
    mysqli_stmt_bind_param($stmt, "si", $nik, $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if (mysqli_num_rows($result) > 0) {
        $errors[] = "NIK sudah terdaftar!";
    }
    
    if (empty($errors)) {
        if ($is_edit) {
            
            $password_sql = '';
            $password = null;
            if (!empty($_POST['password'])) {
                $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $password_sql = ", password = ?";
            }
            
            $sql = "UPDATE users SET 
                    username = ?,
                    nama_lengkap = ?, 
                    tempat_lahir = ?,
                    tanggal_lahir = ?,
                    jenis_kelamin = ?,
                    agama = ?,
                    pekerjaan = ?,
                    email = ?, 
                    nik = ?, 
                    alamat = ?,
                    no_hp = ?" . $password_sql . "
                    WHERE id = ?";
            
            $stmt = mysqli_prepare($conn, $sql);
            
            if (!empty($_POST['password'])) {
                mysqli_stmt_bind_param($stmt, "ssssssssssssi",
                    $username, $nama_lengkap, $tempat_lahir, $tanggal_lahir, $jenis_kelamin, $agama, $pekerjaan,
                    $email, $nik, $alamat, $no_hp, $password, $id);
            } else {
                mysqli_stmt_bind_param($stmt, "sssssssssssi",
                    $username, $nama_lengkap, $tempat_lahir, $tanggal_lahir, $jenis_kelamin, $agama, $pekerjaan,
                    $email, $nik, $alamat, $no_hp, $id);
            }
            
        } else {
            
            if (empty($_POST['password'])) {
                $errors[] = "Password tidak boleh kosong!";
            } else {
                $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $sql = "INSERT INTO users (
                            username, password, nama_lengkap, tempat_lahir, tanggal_lahir, jenis_kelamin,
                            agama, pekerjaan, nik, email, no_hp, alamat, role, status
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'user', 'active')";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "ssssssssssss", 
                    $username, $password, $nama_lengkap, $tempat_lahir, $tanggal_lahir, $jenis_kelamin,
                    $agama, $pekerjaan, $nik, $email, $no_hp, $alamat);
            }
        }
        
        if (empty($errors) && mysqli_stmt_execute($stmt)) {
            $_SESSION['success'] = $is_edit ? "User berhasil diperbarui!" : "User berhasil ditambahkan!";
            header("Location: users.php");
            exit();
        } else {
            $errors[] = "Gagal menyimpan data!";
        }
    }
}


if ($is_edit) {
    $query = "SELECT * FROM users WHERE id = $id";
    $result = mysqli_query($conn, $query);
    $user = mysqli_fetch_assoc($result);
    
    if (!$user) {
        header("Location: users.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $is_edit ? 'Edit' : 'Tambah'; ?> User - Admin Desa Sumberjaya</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <style>
        html, body {
            height: 100%;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }
        
        body {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            padding-left: var(--sidebar-width);
            transition: padding-left 0.3s ease;
        }

        @media (max-width: 768px) {
            body {
                padding-left: 0;
            }
        }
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
            border-bottom: 1px solid rgba(255,255,255,0.1);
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
            color: rgba(255,255,255,0.8) !important;
            padding: 0.8rem 1rem;
            border-radius: 8px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
        }

        .nav-link:hover {
            color: white !important;
            background: rgba(255,255,255,0.1);
            transform: translateX(5px);
        }

        .nav-link.active {
            color: white !important;
            background: rgba(255,255,255,0.2);
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .nav-link i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }

        .main-content {
            flex: 1;
            width: 100%;
            padding: 1.5rem;
            margin-left: 0;
            transition: all 0.3s ease;
        }

        #sidebarToggle {
            position: fixed;
            top: 1rem;
            left: 1rem;
            z-index: 1050;
            display: none;
            border: none;
            background: rgba(255, 255, 255, 0.8);
            border-radius: 4px;
            padding: 0.5rem;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            cursor: pointer;
        }

        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        @media (max-width: 768px) {
            #sidebarToggle {
                display: block;
            }
            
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

            .main-content.full-width {
                margin-left: 0;
            }
        }

        .form-control, .form-select {
            border-radius: 8px;
            padding: 0.6rem 1rem;
            border: 1px solid #dee2e6;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(26,115,232,0.25);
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
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            
            <button id="sidebarToggle" class="d-md-none">
                <i class="fas fa-bars"></i>
            </button>

            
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
                        <a class="nav-link active" href="users.php">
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
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-2 pb-2 mb-3">
                    <div>
                        <h1 class="h2 mb-0"><?php echo $is_edit ? 'Edit' : 'Tambah'; ?> User</h1>
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb">
                                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                                <li class="breadcrumb-item"><a href="users.php">Manajemen User</a></li>
                                <li class="breadcrumb-item active"><?php echo $is_edit ? 'Edit' : 'Tambah'; ?> User</li>
                            </ol>
                        </nav>
                    </div>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert" data-aos="fade-down">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo $error; ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="card" data-aos="fade-up">
                    <div class="card-body">
                        <form action="" method="POST">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="username" class="form-label">Username</label>
                                    <input type="text"
                                           class="form-control"
                                           id="username"
                                           name="username"
                                           value="<?php echo htmlspecialchars($_POST['username'] ?? ($user['username'] ?? '')); ?>"
                                           required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="password" class="form-label">Password <?php echo $is_edit ? '(opsional)' : ''; ?></label>
                                    <input type="password"
                                           class="form-control"
                                           id="password"
                                           name="password"
                                           <?php echo $is_edit ? '' : 'required'; ?>>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="nama_lengkap" class="form-label">Nama Lengkap</label>
                                <input type="text"
                                       class="form-control"
                                       id="nama_lengkap"
                                       name="nama_lengkap"
                                       value="<?php echo htmlspecialchars($_POST['nama_lengkap'] ?? ($user['nama_lengkap'] ?? '')); ?>"
                                       required>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="tempat_lahir" class="form-label">Tempat Lahir</label>
                                    <input type="text"
                                           class="form-control"
                                           id="tempat_lahir"
                                           name="tempat_lahir"
                                           value="<?php echo htmlspecialchars($_POST['tempat_lahir'] ?? ($user['tempat_lahir'] ?? '')); ?>"
                                           required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="tanggal_lahir" class="form-label">Tanggal Lahir</label>
                                    <input type="date"
                                           class="form-control"
                                           id="tanggal_lahir"
                                           name="tanggal_lahir"
                                           value="<?php echo htmlspecialchars($_POST['tanggal_lahir'] ?? ($user['tanggal_lahir'] ?? '')); ?>"
                                           required>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="jenis_kelamin" class="form-label">Jenis Kelamin</label>
                                    <select class="form-select" id="jenis_kelamin" name="jenis_kelamin" required>
                                        <option value="">Pilih Jenis Kelamin</option>
                                        <option value="Laki-laki" <?php echo (($_POST['jenis_kelamin'] ?? ($user['jenis_kelamin'] ?? '')) === 'Laki-laki') ? 'selected' : ''; ?>>Laki-laki</option>
                                        <option value="Perempuan" <?php echo (($_POST['jenis_kelamin'] ?? ($user['jenis_kelamin'] ?? '')) === 'Perempuan') ? 'selected' : ''; ?>>Perempuan</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="agama" class="form-label">Agama</label>
                                    <select class="form-select" id="agama" name="agama" required>
                                        <option value="">Pilih Agama</option>
                                        <?php
                                        $agamaOptions = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'];
                                        $agamaSelected = $_POST['agama'] ?? ($user['agama'] ?? '');
                                        foreach ($agamaOptions as $ag):
                                            ?>
                                            <option value="<?php echo $ag; ?>" <?php echo $agamaSelected === $ag ? 'selected' : ''; ?>><?php echo $ag; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="pekerjaan" class="form-label">Pekerjaan</label>
                                <input type="text"
                                       class="form-control"
                                       id="pekerjaan"
                                       name="pekerjaan"
                                       value="<?php echo htmlspecialchars($_POST['pekerjaan'] ?? ($user['pekerjaan'] ?? '')); ?>"
                                       required>
                            </div>

                            <div class="mb-3">
                                <label for="nik" class="form-label">NIK</label>
                                <input type="text"
                                       class="form-control"
                                       id="nik"
                                       name="nik"
                                       value="<?php echo htmlspecialchars($_POST['nik'] ?? ($user['nik'] ?? '')); ?>"
                                       pattern="[0-9]{16}"
                                       title="NIK harus 16 digit angka"
                                       required>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email"
                                           class="form-control"
                                           id="email"
                                           name="email"
                                           value="<?php echo htmlspecialchars($_POST['email'] ?? ($user['email'] ?? '')); ?>"
                                           required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="no_hp" class="form-label">No. HP</label>
                                    <input type="tel"
                                           class="form-control"
                                           id="no_hp"
                                           name="no_hp"
                                           value="<?php echo htmlspecialchars($_POST['no_hp'] ?? ($user['no_hp'] ?? '')); ?>"
                                           required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="alamat" class="form-label">Alamat</label>
                                <textarea class="form-control"
                                          id="alamat"
                                          name="alamat"
                                          rows="3"
                                          required><?php echo htmlspecialchars($_POST['alamat'] ?? ($user['alamat'] ?? '')); ?></textarea>
                            </div>

                            <div class="d-flex gap-2">
                                <a href="users.php" class="btn btn-secondary">Kembali</a>
                                <button type="submit" class="btn btn-primary">
                                    <?php echo $is_edit ? 'Update' : 'Simpan'; ?>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </main>
        </div>
    </div>

    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    
    <script>
        
        AOS.init({
            duration: 800,
            easing: 'ease-in-out',
            once: true
        });

        
        document.addEventListener('DOMContentLoaded', function() {
            
            const sidebarToggle = document.getElementById('sidebarToggle');
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.querySelector('.main-content');

            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', function() {
                    sidebar.classList.toggle('show');
                    mainContent.classList.toggle('full-width');
                });
            }

            
            if (window.innerWidth <= 768) {
                document.addEventListener('click', function(event) {
                    if (sidebar && !sidebar.contains(event.target) && !sidebarToggle.contains(event.target)) {
                        sidebar.classList.remove('show');
                        mainContent.classList.add('full-width');
                    }
                });
            }

            
            const form = document.querySelector('form');
            const nikInput = document.getElementById('nik');
            const noHpInput = document.getElementById('no_hp');
            const tanggalLahirInput = document.getElementById('tanggal_lahir');
            const passwordInput = document.getElementById('password');

            if (tanggalLahirInput) {
                const today = new Date().toISOString().split('T')[0];
                tanggalLahirInput.setAttribute('max', today);
            }

            if (nikInput) {
                nikInput.addEventListener('input', function () {
                    this.value = this.value.replace(/[^0-9]/g, '').slice(0, 16);
                });
            }

            if (noHpInput) {
                noHpInput.addEventListener('input', function () {
                    this.value = this.value.replace(/[^0-9]/g, '');
                });
            }

            if (form) {
                form.addEventListener('submit', function(event) {
                    let isValid = true;

                    
                    if (nikInput && nikInput.value.length !== 16) {
                        isValid = false;
                        nikInput.classList.add('is-invalid');
                    } else if (nikInput) {
                        nikInput.classList.remove('is-invalid');
                    }

                    
                    const isEdit = <?php echo $is_edit ? 'true' : 'false'; ?>;
                    if (!isEdit && passwordInput && passwordInput.value.length < 6) {
                        isValid = false;
                        passwordInput.classList.add('is-invalid');
                    } else if (passwordInput) {
                        passwordInput.classList.remove('is-invalid');
                    }

                    if (!isValid) {
                        event.preventDefault();
                    }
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