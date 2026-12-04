<?php
session_start();
require_once '../config/database.php';


if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../pages/login.php");
    exit();
}


if (isset($_GET['action']) && $_GET['action'] === 'generate_report') {
    require_once '../vendor/tecnickcom/tcpdf/tcpdf.php';

    
    if (!class_exists('PengaduanReportPDF')) {
        class PengaduanReportPDF extends TCPDF
        {
            
            public $reportLetterheadHtml = '';

            public function Header()
            {
                if ($this->reportLetterheadHtml === '') {
                    return;
                }
                $this->SetY(5);
                $this->SetFont('helvetica', '', 10);
                $this->writeHTML($this->reportLetterheadHtml, true, false, false, '', '');
            }

            public function Footer()
            {
                
                $this->SetY(-15);
                $pageWidth = $this->getPageWidth();
                $margins = $this->getMargins();
                $left = $margins['left'];
                $right = $pageWidth - $margins['right'];

                $this->SetDrawColor(0, 0, 0);
                $this->SetLineWidth(0.2);
                $this->Line($left, $this->GetY(), $right, $this->GetY());

                
                $this->SetY(-10);
                $this->SetFont('helvetica', '', 8);

                
                $this->Cell(0, 4, 'Bagian Pelayananan Desa', 0, 0, 'L');

                
                $pageText = 'Halaman ' . $this->getAliasNumPage() . ' dari ' . $this->getAliasNbPages();
                $this->Cell(0, 4, $pageText, 0, 0, 'R');
            }
        }
    }

    $nama_bulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];

    $start_date = isset($_GET['start_date']) ? trim($_GET['start_date']) : date('Y-m-01');
    $end_date = isset($_GET['end_date']) ? trim($_GET['end_date']) : date('Y-m-d');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start_date)) {
        $start_date = date('Y-m-01');
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $end_date)) {
        $end_date = date('Y-m-d');
    }
    if ($start_date > $end_date) {
        $tmp = $start_date;
        $start_date = $end_date;
        $end_date = $tmp;
    }

    $start_ts = strtotime($start_date);
    $end_ts = strtotime($end_date);
    $periode_label = date('d', $start_ts) . ' ' . $nama_bulan[(int) date('n', $start_ts)] . ' ' . date('Y', $start_ts)
        . ' - ' .
        date('d', $end_ts) . ' ' . $nama_bulan[(int) date('n', $end_ts)] . ' ' . date('Y', $end_ts);

    
    $logoImgTag = '';
    $logoCandidates = [
        __DIR__ . '/../assets/images/logo desa.png',
    ];
    foreach ($logoCandidates as $logoPath) {
        if (is_readable($logoPath)) {
            $ext = strtolower(pathinfo($logoPath, PATHINFO_EXTENSION));
            $mime = ($ext === 'jpg' || $ext === 'jpeg') ? 'image/jpeg' : 'image/png';
            $logoImgTag = '<img src="data:' . $mime . ';base64,' . base64_encode(file_get_contents($logoPath)) . '" style="width: 58px; height: auto; display: block;" alt="Logo Desa" />';
            break;
        }
    }

    $pdf = new PengaduanReportPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

    $pdf->SetCreator('Desa Sumberjaya');
    $pdf->SetAuthor('Admin Desa Sumberjaya');
    $pdf->SetTitle('Laporan Rekapitulasi Pengaduan — ' . $periode_label);
    $pdf->SetSubject('Laporan Pengaduan Desa Sumberjaya');

    $pdf->setPrintHeader(true);
    $pdf->setPrintFooter(true);
    $pdf->SetHeaderMargin(3);
    
    $pdf->SetMargins(12, 64, 12);
    $pdf->SetAutoPageBreak(true, 22);
    $pdf->SetFont('helvetica', '', 10);

    $current_date_id = date('d') . ' ' . $nama_bulan[(int) date('n')] . ' ' . date('Y');

    $letterhead = '
<div style="font-family: Times New Roman, serif;">
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="width: 15%; text-align: center; vertical-align: middle;">
                ' . ($logoImgTag !== '' ? $logoImgTag : '<div style="width:70px;height:70px;"></div>') . '
            </td>

            <td style="width: 70%; text-align: center; vertical-align: middle; line-height: 0.8;">
                <div style="font-size: 16pt; font-weight: bold;">
                    PEMERINTAH KABUPATEN BEKASI
                </div>
                <div style="font-size: 16pt; font-weight: bold;">
                    KECAMATAN TAMBUN SELATAN
                </div>
                <div style="font-size: 16pt; font-weight: bold; letter-spacing: 1px;">
                    DESA SUMBERJAYA
                </div>
                <div style="font-size: 9pt; margin-top: 3px;">
                    Jl. Raya Tambun Tambelang Kp. Warung Asem Rt. 001 Rw. 001 Kode Pos 17519
                </div>
                <div style="font-size: 9pt; font-weight: bold; margin-bottom: 10px;">
                    BEKASI
                </div>
                <div style="height: 8px;"></div>
            </td>

            <td style="width: 15%;"></td>
        </tr>
    </table>
    <div style="border-top: 4px solid black; margin: 4px 0 0 0; padding: 0; line-height: 0; font-size: 1px;">&nbsp;</div>
    <div style="text-align: center; margin: 0; padding: 0 0 6px 0; line-height: 1.1;">
        <div style="font-size: 13pt; font-weight: bold;">
            LAPORAN REKAPITULASI PENGADUAN MASYARAKAT
        </div>
        <div style="font-size: 11pt; font-weight: bold; margin-top: 2px;">
            PERIODE: ' . htmlspecialchars(strtoupper($periode_label)) . '
        </div>
    </div>
</div>
';
    $title = '';

    $pdf->reportLetterheadHtml = $letterhead;
    $pdf->AddPage();

    
    
    $rekap_query = "
        SELECT
            cat.kategori,
            IFNULL(r.diajukan, 0) AS diajukan,
            IFNULL(r.diproses, 0) AS diproses,
            IFNULL(r.ditolak, 0) AS ditolak,
            IFNULL(r.selesai, 0) AS selesai
        FROM (
            SELECT 'Infrastruktur' AS kategori
            UNION ALL SELECT 'Kesehatan'
            UNION ALL SELECT 'Pendidikan'
            UNION ALL SELECT 'Keamanan'
            UNION ALL SELECT 'Kebersihan'
            UNION ALL SELECT 'Lainnya'
        ) cat
        LEFT JOIN (
            SELECT
                p.judul AS kategori,
                COUNT(*) AS diajukan,
                SUM(CASE WHEN p.status = 'proses' THEN 1 ELSE 0 END) AS diproses,
                SUM(CASE WHEN p.status = 'ditolak' THEN 1 ELSE 0 END) AS ditolak,
                SUM(CASE WHEN p.status = 'selesai' THEN 1 ELSE 0 END) AS selesai
            FROM pengaduan p
            WHERE DATE(p.created_at) BETWEEN ? AND ?
            GROUP BY p.judul
        ) r ON r.kategori = cat.kategori
        ORDER BY cat.kategori ASC
    ";
    $st_rekap = mysqli_prepare($conn, $rekap_query);
    mysqli_stmt_bind_param($st_rekap, 'ss', $start_date, $end_date);
    mysqli_stmt_execute($st_rekap);
    $rekap_result = mysqli_stmt_get_result($st_rekap);

    $rekap_table = '
    <div style="height: 16px;"></div>
    <table style="width: 100%; border-collapse: collapse; border: 1px solid #000; margin-top: 0; table-layout: fixed;">
        <thead>
            <tr>
                <th style="border: 1px solid #000; padding: 6px; text-align: center; font-weight: bold; width: 8%;">No</th>
                <th style="border: 1px solid #000; padding: 6px; text-align: center; font-weight: bold; width: 40%;">Kategori</th>
                <th style="border: 1px solid #000; padding: 6px; text-align: center; font-weight: bold; width: 13%;">Diajukan</th>
                <th style="border: 1px solid #000; padding: 6px; text-align: center; font-weight: bold; width: 13%;">Diproses</th>
                <th style="border: 1px solid #000; padding: 6px; text-align: center; font-weight: bold; width: 13%;">Ditolak</th>
                <th style="border: 1px solid #000; padding: 6px; text-align: center; font-weight: bold; width: 13%;">Selesai</th>
            </tr>
        </thead>
        <tbody>
    ';

    $no = 1;
    $tot_diajukan = 0;
    $tot_diproses = 0;
    $tot_ditolak = 0;
    $tot_selesai = 0;

    if (mysqli_num_rows($rekap_result) === 0) {
        $rekap_table .= '
            <tr>
                <td colspan="6" style="border: 1px solid #000; padding: 10px; text-align: center;">Tidak ada data pengaduan untuk periode ini.</td>
            </tr>
        ';
    } else {
        while ($r = mysqli_fetch_assoc($rekap_result)) {
            $kategori = (string) ($r['kategori'] ?? '-');
            $diajukan = (int) ($r['diajukan'] ?? 0);
            $diproses = (int) ($r['diproses'] ?? 0);
            $ditolak = (int) ($r['ditolak'] ?? 0);
            $selesai = (int) ($r['selesai'] ?? 0);

            $tot_diajukan += $diajukan;
            $tot_diproses += $diproses;
            $tot_ditolak += $ditolak;
            $tot_selesai += $selesai;

            $rekap_table .= '
                <tr>
                    <td style="border: 1px solid #000; padding: 6px; text-align: center; width: 8%;">' . $no . '</td>
                    <td style="border: 1px solid #000; padding: 6px; width: 40%;">' . htmlspecialchars($kategori) . '</td>
                    <td style="border: 1px solid #000; padding: 6px; text-align: center; width: 13%;">' . $diajukan . '</td>
                    <td style="border: 1px solid #000; padding: 6px; text-align: center; width: 13%;">' . $diproses . '</td>
                    <td style="border: 1px solid #000; padding: 6px; text-align: center; width: 13%;">' . $ditolak . '</td>
                    <td style="border: 1px solid #000; padding: 6px; text-align: center; width: 13%;">' . $selesai . '</td>
                </tr>
            ';
            $no++;
        }
    }

    $rekap_table .= '
                <tr>
                    <td style="border: 1px solid #000; padding: 6px; width: 8%;"></td>
                    <td style="border: 1px solid #000; padding: 6px; font-weight: bold; width: 40%;">TOTAL</td>
                    <td style="border: 1px solid #000; padding: 6px; text-align: center; font-weight: bold; width: 13%;">' . $tot_diajukan . '</td>
                    <td style="border: 1px solid #000; padding: 6px; text-align: center; font-weight: bold; width: 13%;">' . $tot_diproses . '</td>
                    <td style="border: 1px solid #000; padding: 6px; text-align: center; font-weight: bold; width: 13%;">' . $tot_ditolak . '</td>
                    <td style="border: 1px solid #000; padding: 6px; text-align: center; font-weight: bold; width: 13%;">' . $tot_selesai . '</td>
                </tr>
        </tbody>
    </table>
    ';

    mysqli_stmt_close($st_rekap);

    $keterangan = '
    <div style="margin-top: 14px; font-size: 10pt;">
        <div style="font-weight: bold; margin-bottom: 4px;">Keterangan:</div>
        <table style="width: 100%; border-collapse: collapse;">
            <tr><td style="width: 18%; vertical-align: top;">- Diajukan</td><td style="width: 2%; vertical-align: top;">:</td><td>Jumlah pengaduan yang masuk</td></tr>
            <tr><td style="vertical-align: top;">- Diproses</td><td style="vertical-align: top;">:</td><td>Pengaduan yang sedang diproses</td></tr>
            <tr><td style="vertical-align: top;">- Ditolak</td><td style="vertical-align: top;">:</td><td>Pengaduan yang tidak disetujui (jika ada)</td></tr>
            <tr><td style="vertical-align: top;">- Selesai</td><td style="vertical-align: top;">:</td><td>Pengaduan yang sudah selesai ditangani</td></tr>
        </table>
    </div>
    ';

    $detail_query = "
        SELECT
            u.nama_lengkap AS nama,
            p.judul AS jenis_pengaduan,
            p.created_at AS waktu_diajukan,
            p.updated_at AS waktu_selesai,
            p.status,
            p.tanggapan
        FROM pengaduan p
        LEFT JOIN users u ON p.user_id = u.id
        WHERE DATE(p.created_at) BETWEEN ? AND ?
        ORDER BY p.created_at ASC
    ";
    $st_detail = mysqli_prepare($conn, $detail_query);
    mysqli_stmt_bind_param($st_detail, 'ss', $start_date, $end_date);
    mysqli_stmt_execute($st_detail);
    $detail_result = mysqli_stmt_get_result($st_detail);

    $detail_rows = [];
    while ($d = mysqli_fetch_assoc($detail_result)) {
        $detail_rows[] = $d;
    }
    mysqli_stmt_close($st_detail);

    $signature = '
    <table style="width: 100%; margin-top: 26px;">
        <tr>
            <td style="width: 50%;"></td>
            <td style="width: 50%; text-align: right; vertical-align: top;">
                <div style="font-size: 10pt; margin-bottom: 14px;">Sumberjaya, ' . htmlspecialchars($current_date_id) . '</div>
                <div style="font-size: 10pt; margin-bottom: 70px;">Kepala Desa</div>
                <div style="height: 150px;"></div>
                <div style="font-size: 10pt; font-weight: bold; text-decoration: underline;">Ike Rahmawati</div>
                <div style="font-size: 10pt;">NIP. 1978458192</div>
            </td>
        </tr>
    </table>
    ';

    
    $pdf->writeHTML($title . $rekap_table . $keterangan, true, false, true, false, '');

    
    $detailTitle = '<div style="margin-top: 12px; margin-bottom: 6px; font-size: 9pt; font-weight: bold;">Detail Pengaduan</div>';
    $detailHead = '
        <table style="width: 100%; border-collapse: collapse; border: 1px solid #000; table-layout: fixed; font-size: 9pt;">
            <thead>
                <tr>
                    <th style="border: 1px solid #000; padding: 5px; text-align: center; width: 6%;">No</th>
                    <th style="border: 1px solid #000; padding: 5px; text-align: center; width: 16%;">Nama</th>
                    <th style="border: 1px solid #000; padding: 5px; text-align: center; width: 22%;">Jenis Pengaduan</th>
                    <th style="border: 1px solid #000; padding: 5px; text-align: center; width: 9%;">Status</th>
                    <th style="border: 1px solid #000; padding: 5px; text-align: center; width: 20%;">Tanggapan</th>
                    <th style="border: 1px solid #000; padding: 5px; text-align: center; width: 14%;">Waktu Diajukan</th>
                    <th style="border: 1px solid #000; padding: 5px; text-align: center; width: 13%;">Waktu Selesai</th>
                </tr>
            </thead>
            <tbody>
    ';
    $detailTail = '
            </tbody>
        </table>
        <div style="margin-bottom: 12px;"></div>
    ';

    $rowsPerPage = 15;
    if (count($detail_rows) === 0) {
        $pdf->writeHTML(
            $detailTitle . $detailHead . '
                <tr>
                    <td colspan="7" style="border: 1px solid #000; padding: 8px; text-align: center;">Tidak ada detail pengaduan pada periode ini.</td>
                </tr>
            ' . $detailTail,
            true,
            false,
            true,
            false,
            ''
        );
    } else {
        $chunks = array_chunk($detail_rows, $rowsPerPage);
        $detail_no = 1;
        foreach ($chunks as $idx => $chunk) {
            if ($idx > 0) {
                $pdf->AddPage();
            }
            $rowsHtml = '';
            foreach ($chunk as $d) {
                $waktu_diajukan = !empty($d['waktu_diajukan']) ? date('d/m/Y H:i', strtotime($d['waktu_diajukan'])) : '-';
                $waktu_selesai = ($d['status'] === 'selesai' && !empty($d['waktu_selesai']))
                    ? date('d/m/Y H:i', strtotime($d['waktu_selesai']))
                    : '-';
                $status_text = ucfirst((string) ($d['status'] ?? '-'));
                $tanggapan_text = (in_array((string) ($d['status'] ?? ''), ['ditolak', 'proses'], true) && !empty($d['tanggapan']))
                    ? (string) $d['tanggapan']
                    : '-';
                $rowsHtml .= '
                    <tr>
                        <td style="border: 1px solid #000; padding: 5px; text-align: center; width: 6%;">' . $detail_no . '</td>
                        <td style="border: 1px solid #000; padding: 5px; text-align: center; width: 16%;">' . htmlspecialchars((string) ($d['nama'] ?? '-')) . '</td>
                        <td style="border: 1px solid #000; padding: 5px; text-align: center; width: 22%;">' . htmlspecialchars((string) ($d['jenis_pengaduan'] ?? '-')) . '</td>
                        <td style="border: 1px solid #000; padding: 5px; text-align: center; width: 9%;">' . htmlspecialchars($status_text) . '</td>
                        <td style="border: 1px solid #000; padding: 5px; width: 20%;">' . nl2br(htmlspecialchars($tanggapan_text)) . '</td>
                        <td style="border: 1px solid #000; padding: 5px; text-align: center; width: 14%;">' . $waktu_diajukan . '</td>
                        <td style="border: 1px solid #000; padding: 5px; text-align: center; width: 13%;">' . $waktu_selesai . '</td>
                    </tr>
                ';
                $detail_no++;
            }
            $pdf->writeHTML($detailTitle . $detailHead . $rowsHtml . $detailTail, true, false, true, false, '');
        }
    }

    
    $pdf->writeHTML($signature, true, false, true, false, '');

    $filename = 'laporan_pengaduan_' . $start_date . '_sd_' . $end_date . '_' . date('Y-m-d_H-i-s') . '.pdf';
    $pdf->Output($filename, 'D');
    exit();
}


if (isset($_POST['delete_id'])) {
    $id = (int) $_POST['delete_id'];

    
    $query = "SELECT foto FROM pengaduan WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $pengaduan = mysqli_fetch_assoc($result);

    
    if ($pengaduan && !empty($pengaduan['foto'])) {
        $file_path = "../uploads/pengaduan/" . $pengaduan['foto'];
        if (file_exists($file_path)) {
            @unlink($file_path);
        }
    }

    
    $query = "DELETE FROM pengaduan WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['success'] = "Data pengaduan berhasil dihapus!";
    } else {
        $_SESSION['error'] = "Gagal menghapus data pengaduan!";
    }

    header("Location: pengaduan.php");
    exit();
}


if (isset($_POST['update_status'])) {
    $id = (int) $_POST['pengaduan_id'];
    $status = $_POST['status'];
    $tanggapan = $_POST['tanggapan'] ?? '';
    $alasan_penolakan = $_POST['alasan_penolakan'] ?? '';

    
    $cek_query = "SELECT status FROM pengaduan WHERE id = ?";
    $cek_stmt = mysqli_prepare($conn, $cek_query);
    mysqli_stmt_bind_param($cek_stmt, "i", $id);
    mysqli_stmt_execute($cek_stmt);
    $cek_result = mysqli_stmt_get_result($cek_stmt);
    $current = mysqli_fetch_assoc($cek_result);
    mysqli_stmt_close($cek_stmt);

    if ($current && $current['status'] === 'ditolak' && $status !== 'ditolak') {
        $_SESSION['error'] = "Status pengaduan yang sudah ditolak tidak dapat diubah lagi.";
        header("Location: pengaduan.php");
        exit();
    }

    
    if ($status === 'ditolak') {
        $tanggapan = $alasan_penolakan;
    }

    $query = "UPDATE pengaduan SET status = ?, tanggapan = ?, updated_at = NOW() WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ssi", $status, $tanggapan, $id);

    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['success'] = ($status === 'ditolak')
            ? "Pengaduan berhasil ditolak."
            : "Tanggapan pengaduan berhasil disimpan!";
    } else {
        $_SESSION['error'] = "Gagal menyimpan tanggapan pengaduan!";
    }

    header("Location: pengaduan.php");
    exit();
}


$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;


$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';


$where = [];
if ($status_filter) {
    $where[] = "p.status = '$status_filter'";
}
if ($search) {
    $where[] = "(u.nama_lengkap LIKE '%$search%' OR p.judul LIKE '%$search%' OR p.isi LIKE '%$search%')";
}
$where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";


$total_query = "SELECT COUNT(*) as total 
                FROM pengaduan p 
                LEFT JOIN users u ON p.user_id = u.id 
                $where_clause";
$total_result = mysqli_query($conn, $total_query);
$total_row = mysqli_fetch_assoc($total_result);
$total_records = $total_row['total'];
$total_pages = ceil($total_records / $per_page);


$query = "SELECT p.*, u.nama_lengkap as nama_pengirim
          FROM pengaduan p
          LEFT JOIN users u ON p.user_id = u.id
          $where_clause
          ORDER BY p.created_at DESC
          LIMIT ? OFFSET ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "ii", $per_page, $offset);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pengaduan - Admin Panel</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

    <style>
        html,
        body {
            height: 100%;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8f9fa;
        }

        :root {
            --primary-color: #1a73e8;
            --secondary-color: #34a853;
            --sidebar-width: 250px;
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
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            margin-bottom: 1.5rem;
        }

        .statistics-cards .col-md-3 {
            padding: 0.75rem;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }

        .table {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            margin-bottom: 0;
        }

        .table thead {
            background: linear-gradient(to right, rgba(26, 115, 232, 0.1), rgba(52, 168, 83, 0.1));
        }

        .table thead th {
            border: none;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.75rem;
            color: #1a73e8;
            padding: 1.2rem 1rem;
            white-space: nowrap;
        }

        .table tbody td {
            border-color: #f8f9fa;
            padding: 1.2rem 1rem;
            vertical-align: middle;
            font-size: 0.9rem;
            color: #333;
        }

        .table-hover tbody tr:hover {
            background-color: rgba(26, 115, 232, 0.05);
        }

        .badge {
            padding: 0.5rem 1rem;
            font-weight: 500;
            border-radius: 30px;
        }
    </style>
    <link rel="stylesheet" href="../assets/css/admin-responsive.css">
</head>

<body>
    <div class="wrapper position-relative">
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
                    <a class="nav-link active" href="pengaduan.php">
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
            
            <button class="btn btn-primary d-md-none mb-3" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>

            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
                <div>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb bg-transparent p-0 mb-1">
                            <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Dashboard</a>
                            </li>
                            <li class="breadcrumb-item active" aria-current="page">Pengaduan</li>
                        </ol>
                    </nav>
                    <h1 class="h3 mb-0">Manajemen Pengaduan</h1>
                </div>
                <div class="mt-3 mt-md-0">
                    <form method="get" action="pengaduan.php" class="d-flex flex-wrap align-items-end gap-2">
                        <input type="hidden" name="action" value="generate_report">
                        <div>
                            <label for="laporan_start_date" class="form-label small mb-0 text-muted">Dari tanggal</label>
                            <input type="date" name="start_date" id="laporan_start_date" class="form-control form-control-sm"
                                value="<?= htmlspecialchars($_GET['start_date'] ?? date('Y-m-01')) ?>" style="min-width: 10rem;">
                        </div>
                        <div>
                            <label for="laporan_end_date" class="form-label small mb-0 text-muted">Sampai tanggal</label>
                            <input type="date" name="end_date" id="laporan_end_date" class="form-control form-control-sm"
                                value="<?= htmlspecialchars($_GET['end_date'] ?? date('Y-m-d')) ?>" style="min-width: 10rem;">
                        </div>
                        <button type="submit" class="btn btn-success btn-sm">
                            <i class="fas fa-file-pdf me-1"></i>Cetak laporan PDF
                        </button>
                    </form>
                </div>
            </div>

            
            <div class="row row-cols-1 row-cols-md-5 statistics-cards">
                <div class="col" data-aos="fade-up" data-aos-delay="100">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-subtitle mb-2 text-muted">Total</h6>
                                    <?php
                                    $total_query = "SELECT COUNT(*) as count FROM pengaduan";
                                    $total_result = mysqli_query($conn, $total_query);
                                    $total = mysqli_fetch_assoc($total_result)['count'];
                                    ?>
                                    <h2 class="card-title mb-0"><?= $total ?></h2>
                                </div>
                                <div class="bg-primary bg-opacity-10 p-3 rounded">
                                    <i class="fas fa-comments fa-2x text-primary"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col" data-aos="fade-up" data-aos-delay="200">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-subtitle mb-2 text-muted">Menunggu</h6>
                                    <?php
                                    $pending_query = "SELECT COUNT(*) as count FROM pengaduan WHERE status = 'pending'";
                                    $pending_result = mysqli_query($conn, $pending_query);
                                    $pending = mysqli_fetch_assoc($pending_result)['count'];
                                    ?>
                                    <h2 class="card-title mb-0"><?= $pending ?></h2>
                                </div>
                                <div class="bg-warning bg-opacity-10 p-3 rounded">
                                    <i class="fas fa-clock fa-2x text-warning"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col" data-aos="fade-up" data-aos-delay="300">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-subtitle mb-2 text-muted">Diproses</h6>
                                    <?php
                                    $process_query = "SELECT COUNT(*) as count FROM pengaduan WHERE status = 'proses'";
                                    $process_result = mysqli_query($conn, $process_query);
                                    $process = mysqli_fetch_assoc($process_result)['count'];
                                    ?>
                                    <h2 class="card-title mb-0"><?= $process ?></h2>
                                </div>
                                <div class="bg-info bg-opacity-10 p-3 rounded">
                                    <i class="fas fa-spinner fa-2x text-info"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col" data-aos="fade-up" data-aos-delay="400">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-subtitle mb-2 text-muted">Selesai</h6>
                                    <?php
                                    $completed_query = "SELECT COUNT(*) as count FROM pengaduan WHERE status = 'selesai'";
                                    $completed_result = mysqli_query($conn, $completed_query);
                                    $completed = mysqli_fetch_assoc($completed_result)['count'];
                                    ?>
                                    <h2 class="card-title mb-0"><?= $completed ?></h2>
                                </div>
                                <div class="bg-success bg-opacity-10 p-3 rounded">
                                    <i class="fas fa-check-circle fa-2x text-success"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col" data-aos="fade-up" data-aos-delay="500">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-subtitle mb-2 text-muted">Ditolak</h6>
                                    <?php
                                    $rejected_query = "SELECT COUNT(*) as count FROM pengaduan WHERE status = 'ditolak'";
                                    $rejected_result = mysqli_query($conn, $rejected_query);
                                    $rejected = mysqli_fetch_assoc($rejected_result)['count'];
                                    ?>
                                    <h2 class="card-title mb-0"><?= $rejected ?></h2>
                                </div>
                                <div class="bg-danger bg-opacity-10 p-3 rounded">
                                    <i class="fas fa-times-circle fa-2x text-danger"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            
            <div class="card search-card" data-aos="fade-up">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0">
                                    <i class="fas fa-search text-muted"></i>
                                </span>
                                <input type="text" class="form-control border-start-0 ps-0"
                                    placeholder="Cari berdasarkan nama pengadu, kategori pengaduan, atau isi pengaduan..."
                                    name="search"
                                    value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '' ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <select class="form-select" name="status" onchange="this.form.submit()">
                                <option value="">Semua Status</option>
                                <option value="pending" <?= isset($_GET['status']) && $_GET['status'] == 'pending' ? 'selected' : '' ?>>Menunggu</option>
                                <option value="proses" <?= isset($_GET['status']) && $_GET['status'] == 'proses' ? 'selected' : '' ?>>Sedang Diproses</option>
                                <option value="ditolak" <?= isset($_GET['status']) && $_GET['status'] == 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
                                <option value="selesai" <?= isset($_GET['status']) && $_GET['status'] == 'selesai' ? 'selected' : '' ?>>Selesai</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search me-1"></i> Cari
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            
            <?php if (isset($_SESSION['success'])): ?>
                <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
                <script>
                    document.addEventListener('DOMContentLoaded', function () {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: <?= json_encode($_SESSION['success']) ?>,
                            showConfirmButton: false,
                            timer: 2000
                        });
                    });
                </script>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
                <script>
                    document.addEventListener('DOMContentLoaded', function () {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            text: <?= json_encode($_SESSION['error']) ?>,
                            showConfirmButton: true
                        });
                    });
                </script>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <div class="card border-0 shadow-sm">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="border-0">No</th>
                                <th class="border-0">Nama Pengadu</th>
                                <th class="border-0">Kategori Pengaduan</th>
                                <th class="border-0">Isi Pengaduan</th>
                                <th class="border-0">Lampiran</th>
                                <th class="border-0">Status</th>
                                <th class="border-0">Tanggal</th>
                                <th class="border-0">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $no = $offset + 1;
                            
                            $modals = '';
                            while ($row = mysqli_fetch_assoc($result)):
                                ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= htmlspecialchars($row['nama_pengirim']) ?></td>
                                    <td><?= htmlspecialchars($row['judul']) ?></td>
                                    <td><?= htmlspecialchars(substr($row['isi'], 0, 100)) ?>...</td>
                                    <td>
                                        <?php if (isset($row['foto']) && $row['foto']): ?>
                                            <a href="../uploads/pengaduan/<?= htmlspecialchars($row['foto']) ?>"
                                                class="js-preview-file" data-title="Lampiran Pengaduan">
                                                <i class="fas fa-file"></i> Lihat Lampiran
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <span class="badge text-dark badge-<?= $row['status'] == 'pending' ? 'warning' :
                                            ($row['status'] == 'proses' ? 'info' :
                                                ($row['status'] == 'ditolak' ? 'danger' :
                                                    ($row['status'] == 'selesai' ? 'success' : 'secondary'))) ?>">
                                            <?php
                                            switch ($row['status']) {
                                                case 'pending':
                                                    echo 'Menunggu';
                                                    break;
                                                case 'proses':
                                                    echo 'Sedang Diproses';
                                                    break;
                                                case 'ditolak':
                                                    echo 'Ditolak';
                                                    break;
                                                case 'selesai':
                                                    echo 'Selesai';
                                                    break;
                                                default:
                                                    echo ucfirst($row['status']);
                                            }
                                            ?>
                                        </span>
                                    </td>
                                    <td><?= date('d/m/Y', strtotime($row['created_at'])) ?></td>
                                    <td>
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-sm btn-info" data-bs-toggle="modal"
                                                data-bs-target="#updateModal<?= $row['id'] ?>" title="Tanggapi Pengaduan"
                                                <?php echo ($row['status'] === 'selesai' || $row['status'] === 'ditolak') ? 'disabled' : ''; ?>>
                                                <i class="fas fa-comment-dots"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal"
                                                data-bs-target="#detailModal<?= $row['id'] ?>" title="Lihat Detail">
                                                <i class="fas fa-eye"></i>
                                            </button>

                                            
                                            <form action="" method="POST" class="d-inline delete-form">
                                                <input type="hidden" name="delete_id" value="<?= $row['id'] ?>">
                                                <button type="button" class="btn btn-sm btn-danger btn-delete"
                                                    title="Hapus Pengaduan" data-id="<?= $row['id'] ?>">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>

                                        </div>
                                    </td>
                                </tr>

                                <?php ob_start(); ?>
                                
                                <div class="modal fade" id="detailModal<?= $row['id'] ?>" tabindex="-1" role="dialog"
                                    aria-labelledby="detailModalLabel<?= $row['id'] ?>" aria-hidden="true">
                                    <div class="modal-dialog modal-lg" role="document">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title" id="detailModalLabel<?= $row['id'] ?>">Detail
                                                    Pengaduan</h5>
                                                <button type="button" class="close" data-bs-dismiss="modal"
                                                    aria-label="Close">
                                                    <span aria-hidden="true">&times;</span>
                                                </button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <p><strong>Nama Pengadu:</strong><br>
                                                            <?= htmlspecialchars($row['nama_pengirim']) ?></p>
                                                        <p><strong>Tanggal Pengaduan:</strong><br>
                                                            <?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></p>
                                                        <p><strong>Status:</strong><br>
                                                            <span
                                                                class="badge text-dark badge-<?= $row['status'] == 'pending' ? 'warning' :
                                                                    ($row['status'] == 'proses' ? 'info' :
                                                                        ($row['status'] == 'ditolak' ? 'danger' :
                                                                            ($row['status'] == 'selesai' ? 'success' : 'secondary'))) ?>">
                                                                <?php
                                                                switch ($row['status']) {
                                                                    case 'pending':
                                                                        echo 'Menunggu';
                                                                        break;
                                                                    case 'proses':
                                                                        echo 'Sedang Diproses';
                                                                        break;
                                                                    case 'ditolak':
                                                                        echo 'Ditolak';
                                                                        break;
                                                                    case 'selesai':
                                                                        echo 'Selesai';
                                                                        break;
                                                                    default:
                                                                        echo ucfirst($row['status']);
                                                                }
                                                                ?>
                                                            </span>
                                                        </p>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <p><strong>Kategori Pengaduan:</strong><br>
                                                            <?= htmlspecialchars($row['judul']) ?></p>
                                                        <p><strong>Lampiran:</strong><br>
                                                            <?php if (isset($row['foto']) && $row['foto']): ?>
                                                                <a href="../uploads/pengaduan/<?= htmlspecialchars($row['foto']) ?>"
                                                                    class="btn btn-sm btn-outline-primary js-preview-file"
                                                                    data-title="Lampiran Pengaduan">
                                                                    <i class="fas fa-file"></i> Lihat Lampiran
                                                                </a>
                                                            <?php else: ?>
                                                                <span class="text-muted">Tidak ada lampiran</span>
                                                            <?php endif; ?>
                                                        </p>
                                                    </div>
                                                    <div class="col-md-12">
                                                        <p><strong>Isi Pengaduan:</strong><br>
                                                            <?= nl2br(htmlspecialchars($row['isi'])) ?></p>
                                                    </div>
                                                    <?php if ($row['tanggapan']): ?>
                                                        <div class="col-md-12">
                                                            <p><strong><?= ($row['status'] === 'ditolak') ? 'Alasan Penolakan:' : 'Tanggapan Admin:' ?></strong><br>
                                                                <?= nl2br(htmlspecialchars($row['tanggapan'] ?? '')) ?></p>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary"
                                                    data-bs-dismiss="modal">Tutup</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                
                                <div class="modal fade" id="updateModal<?= $row['id'] ?>" tabindex="-1" role="dialog"
                                    aria-labelledby="updateModalLabel<?= $row['id'] ?>" aria-hidden="true"
                                    data-initial-status="<?= htmlspecialchars($row['status']) ?>">
                                    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                                        <div class="modal-content border-0">
                                            <div class="modal-header bg-primary text-white">
                                                <h5 class="modal-title" id="updateModalLabel<?= $row['id'] ?>">
                                                    <i class="fas fa-comment-dots mr-2"></i>
                                                    Tanggapi Pengaduan
                                                </h5>
                                                <button type="button" class="close text-white" data-bs-dismiss="modal"
                                                    aria-label="Close">
                                                    <span aria-hidden="true">&times;</span>
                                                </button>
                                            </div>
                                            <form action="" method="POST">
                                                <div class="modal-body p-4">
                                                    <input type="hidden" name="pengaduan_id" value="<?= $row['id'] ?>">
                                                    <div class="alert alert-info mb-4">
                                                        <h6 class="alert-heading mb-2"><i
                                                                class="fas fa-info-circle me-2"></i>Detail Pengaduan</h6>
                                                        <strong>Kategori: <?= htmlspecialchars($row['judul']) ?></strong></h6>
                                                        <small class="text-muted">Diajukan oleh
                                                            <?= htmlspecialchars($row['nama_pengirim']) ?> pada
                                                            <?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></small>
                                                    </div>
                                                    <div class="form-group">
                                                        <label class="font-weight-bold">Status Pengaduan</label>
                                                        <select name="status" class="form-control custom-select js-status-select" required>
                                                            <option value="pending" <?= $row['status'] == 'pending' ? 'selected' : '' ?>>Menunggu</option>
                                                            <option value="proses" <?= $row['status'] == 'proses' ? 'selected' : '' ?>>Sedang Diproses</option>
                                                            <option value="ditolak" <?= $row['status'] == 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
                                                            <option value="selesai" <?= $row['status'] == 'selesai' ? 'selected' : '' ?>>Selesai</option>
                                                        </select>
                                                    </div>
                                                    <div class="form-group js-wrap-tanggapan">
                                                        <label class="font-weight-bold">Tanggapan Admin</label>
                                                        <textarea name="tanggapan" class="form-control js-tanggapan" rows="4"
                                                            placeholder="Masukkan tanggapan untuk pengaduan ini..."
                                                            style="resize: none;"><?= htmlspecialchars($row['status'] === 'ditolak' ? '' : ($row['tanggapan'] ?? '')) ?></textarea>
                                                        <small class="text-muted">
                                                            Berikan tanggapan yang jelas dan solusi untuk pengaduan ini
                                                        </small>
                                                    </div>

                                                    <div class="form-group js-wrap-penolakan" style="display: none;">
                                                        <label class="font-weight-bold">Alasan Penolakan</label>
                                                        <textarea name="alasan_penolakan" class="form-control js-alasan-penolakan" rows="4"
                                                            placeholder="Masukkan alasan penolakan pengaduan ini..."
                                                            style="resize: none;"><?= htmlspecialchars($row['status'] === 'ditolak' ? ($row['tanggapan'] ?? '') : '') ?></textarea>
                                                        <small class="text-muted">
                                                            Jelaskan alasan pengaduan ditolak secara singkat dan jelas
                                                        </small>
                                                    </div>
                                                </div>
                                                <div class="modal-footer bg-light">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                                        <i class="fas fa-times mr-1"></i> Tutup
                                                    </button>
                                                    <button type="submit" name="update_status" class="btn btn-primary">
                                                        <i class="fas fa-paper-plane mr-1"></i> Kirim Tanggapan
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                <?php $modals .= ob_get_clean(); ?>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

                
                <?php if ($total_pages > 1): ?>
                    <nav aria-label="Page navigation">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link"
                                        href="?page=<?= $page - 1 ?>&status=<?= $status_filter ?>&search=<?= urlencode($search) ?>">Previous</a>
                                </li>
                            <?php endif; ?>

                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                    <a class="page-link"
                                        href="?page=<?= $i ?>&status=<?= $status_filter ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>

                            <?php if ($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link"
                                        href="?page=<?= $page + 1 ?>&status=<?= $status_filter ?>&search=<?= urlencode($search) ?>">Next</a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
        </main>
    </div>
    </div>

    <?php
    
    if (!empty($modals)) {
        echo $modals;
    }
    ?>

    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php include __DIR__ . '/../components/file_preview_modal.php'; ?>
    
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>


    <script>
        
        AOS.init({
            duration: 800,
            easing: 'ease-in-out',
            once: true
        });

        
        document.addEventListener('DOMContentLoaded', function () {
            
            const sidebarToggle = document.getElementById('sidebarToggle');
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.querySelector('.main-content');

            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', function () {
                    sidebar.classList.toggle('show');
                    mainContent.classList.toggle('full-width');
                });
            }

            
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });

            
            document.querySelectorAll('[data-chain-close][data-chain-target]').forEach(btn => {
                btn.addEventListener('click', function (e) {
                    const closeSelector = this.getAttribute('data-chain-close');
                    const targetSelector = this.getAttribute('data-chain-target');

                    const closeModalEl = document.querySelector(closeSelector);
                    const targetModalEl = document.querySelector(targetSelector);

                    if (closeModalEl && targetModalEl) {
                        
                        const bsClose = bootstrap.Modal.getInstance(closeModalEl) || new bootstrap.Modal(closeModalEl);
                        closeModalEl.addEventListener('hidden.bs.modal', function handler() {
                            
                            const backdrops = document.querySelectorAll('.modal-backdrop');
                            backdrops.forEach(b => b.remove());
                            const bsTarget = new bootstrap.Modal(targetModalEl);
                            bsTarget.show();
                            closeModalEl.removeEventListener('hidden.bs.modal', handler);
                        });
                        bsClose.hide();
                    }
                });
            });

            
            if (window.innerWidth <= 768) {
                document.addEventListener('click', function (event) {
                    if (sidebar && !sidebar.contains(event.target) && sidebarToggle && !sidebarToggle.contains(event.target)) {
                        sidebar.classList.remove('show');
                        mainContent.classList.add('full-width');
                    }
                });
            }

            
            document.querySelectorAll('.btn-delete').forEach(btn => {
                btn.addEventListener('click', function () {
                    const id = this.getAttribute('data-id');
                    
                    const form = this.closest('form');

                    Swal.fire({
                        title: "Yakin ingin menghapus?",
                        text: "Data pengaduan akan dihapus permanen!",
                        icon: "warning",
                        showCancelButton: true,
                        confirmButtonColor: "#d33",
                        cancelButtonColor: "#3085d6",
                        confirmButtonText: "Ya, hapus",
                        cancelButtonText: "Batal"
                    }).then((result) => {
                        if (result.isConfirmed) {
                            
                            if (form) {
                                form.submit();
                            } else {
                                
                                const fallbackForm = document.createElement('form');
                                fallbackForm.method = 'POST';
                                fallbackForm.action = '';
                                const input = document.createElement('input');
                                input.type = 'hidden';
                                input.name = 'delete_id';
                                input.value = id;
                                fallbackForm.appendChild(input);
                                document.body.appendChild(fallbackForm);
                                fallbackForm.submit();
                            }
                        }
                    });
                });
            });

            
            function syncUpdateModalFields(modalEl) {
                if (!modalEl) return;
                const statusSelect = modalEl.querySelector('.js-status-select');
                const wrapTanggapan = modalEl.querySelector('.js-wrap-tanggapan');
                const wrapPenolakan = modalEl.querySelector('.js-wrap-penolakan');
                const tanggapan = modalEl.querySelector('.js-tanggapan');
                const alasan = modalEl.querySelector('.js-alasan-penolakan');

                if (!statusSelect || !wrapTanggapan || !wrapPenolakan || !tanggapan || !alasan) return;

                const isDitolak = statusSelect.value === 'ditolak';
                wrapTanggapan.style.display = isDitolak ? 'none' : '';
                wrapPenolakan.style.display = isDitolak ? '' : 'none';

                
                alasan.required = isDitolak;
                tanggapan.required = false;
            }

            document.querySelectorAll('.modal[id^="updateModal"]').forEach(modalEl => {
                const initialStatus = modalEl.getAttribute('data-initial-status') || '';

                
                modalEl.addEventListener('shown.bs.modal', function () {
                    syncUpdateModalFields(modalEl);
                });

                
                const statusSelect = modalEl.querySelector('.js-status-select');
                if (statusSelect) {
                    statusSelect.addEventListener('change', function () {
                        
                        if (initialStatus === 'ditolak') {
                            statusSelect.value = 'ditolak';
                        }
                        syncUpdateModalFields(modalEl);
                    });
                }

                
                syncUpdateModalFields(modalEl);
            });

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