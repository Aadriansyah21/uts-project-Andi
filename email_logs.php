<?php
session_start();
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit();
}

include 'config/config.php';

// Pagination settings
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$start = ($page - 1) * $limit;

// Search and Filter parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';

// Build search and filter clauses
$where_clauses = [];
$params = [];
$types = '';

if ($search !== '') {
    $where_clauses[] = "(recipient LIKE ? OR subject LIKE ?)";
    $like_search = "%$search%";
    $params[] = $like_search;
    $params[] = $like_search;
    $types .= 'ss';
}

if ($status_filter !== '') {
    $where_clauses[] = "status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

$where_sql = '';
if (count($where_clauses) > 0) {
    $where_sql = 'WHERE ' . implode(' AND ', $where_clauses);
}

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM email_logs $where_sql";
if ($types !== '') {
    $stmt = mysqli_prepare($conn, $count_query);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $count_res = mysqli_stmt_get_result($stmt);
} else {
    $count_res = mysqli_query($conn, $count_query);
}
$total_rows = 0;
if ($count_res) {
    $row = mysqli_fetch_assoc($count_res);
    $total_rows = (int)$row['total'];
}
$total_pages = ceil($total_rows / $limit);
if ($total_pages < 1) $total_pages = 1;
if ($page > $total_pages) $page = $total_pages;

// Fetch filtered and paginated logs
$query = "SELECT * FROM email_logs $where_sql ORDER BY id DESC LIMIT ?, ?";
$params[] = $start;
$params[] = $limit;
$types .= 'ii';

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$data = mysqli_stmt_get_result($stmt);

$pageTitle = 'Log Notifikasi Email';
include 'includes/header.php';
include 'includes/navbar.php';
?>

<!-- FLASH ALERT MODAL -->
<?php include 'includes/flash_modal.php'; ?>

<div class="transaksi-container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 15px;">
        <h2 class="transaksi-title" style="margin-bottom: 0;">
            <i class="fa-solid fa-envelope-open-text" style="color: var(--primary-color);"></i> Log Notifikasi Email
        </h2>
    </div>

    <!-- FILTER BAR -->
    <div class="transaksi-card" style="padding: 15px 20px; margin-bottom: 20px;">
        <form method="GET" style="display: flex; gap: 10px; align-items: center; margin-bottom: 0; width: 100%; flex-wrap: wrap;">
            <input type="text" name="search" placeholder="Cari email penerima atau subjek..." value="<?= htmlspecialchars($search) ?>" style="margin-bottom: 0; flex: 2; min-width: 200px; padding: 10px 14px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 15px; background-color: var(--input-bg); color: var(--text-dark);">
            
            <select name="status" style="margin-bottom: 0; flex: 1; min-width: 150px; padding: 10px 14px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 15px; background-color: var(--input-bg); color: var(--text-dark);">
                <option value="">Semua Status</option>
                <option value="SENT" <?= $status_filter === 'SENT' ? 'selected' : '' ?>>SENT (SMTP Nyata)</option>
                <option value="SIMULATED" <?= $status_filter === 'SIMULATED' ? 'selected' : '' ?>>SIMULATED (Simulasi)</option>
            </select>

            <button type="submit" class="btn btn-primary" style="margin: 0; padding: 10px 20px;"><i class="fa-solid fa-magnifying-glass"></i> Filter</button>
            <?php if ($search !== '' || $status_filter !== ''): ?>
                <a href="email_logs.php" class="btn btn-kembali" style="margin: 0; padding: 10px 16px;"><i class="fa-solid fa-rotate-left"></i> Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- EMAIL LOGS TABLE -->
    <table class="transaksi-table">
        <thead>
            <tr>
                <th style="width: 6%;">No</th>
                <th style="text-align: left; width: 25%;">Penerima</th>
                <th style="text-align: left;">Subjek</th>
                <th style="width: 15%;">Status</th>
                <th style="width: 20%;">Waktu Pengiriman</th>
                <th style="width: 10%;">Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no = $start + 1; 
            if (mysqli_num_rows($data) > 0):
                while ($row = mysqli_fetch_assoc($data)): 
                    $status = $row['status'];
                    $status_class = $status === 'SENT' ? 'badge-selesai' : 'badge-diambil';
            ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td style="text-align: left; font-weight: 600;"><?= htmlspecialchars($row['recipient']) ?></td>
                    <td style="text-align: left;"><?= htmlspecialchars($row['subject']) ?></td>
                    <td>
                        <span class="badge <?= $status_class ?>">
                            <i class="fa-solid <?= $status === 'SENT' ? 'fa-circle-check' : 'fa-laptop-code' ?>"></i> 
                            <?= htmlspecialchars($status) ?>
                        </span>
                    </td>
                    <td><?= date('d M Y, H:i:s', strtotime($row['created_at'])) ?></td>
                    <td>
                        <button onclick="viewEmailDetail(<?= $row['id'] ?>)" class="btn btn-primary" style="padding: 6px 10px; background-color: var(--secondary-color); font-size: 12px; margin: 0;">
                            <i class="fa-solid fa-eye"></i> Detail
                        </button>
                    </td>
                </tr>
            <?php 
                endwhile;
            else:
            ?>
                <tr>
                    <td colspan="6" style="color: var(--text-muted); padding: 30px; text-align: center;">Tidak ada log email ditemukan.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- PAGINATION -->
    <?php if ($total_pages > 1): ?>
        <div style="display: flex; justify-content: center; gap: 5px; margin-top: 25px; align-items: center;">
            <a href="?page=1&search=<?= urlencode($search) ?>&status=<?= urlencode($status_filter) ?>" class="btn btn-kembali" style="padding: 6px 12px; margin: 0; <?= $page <= 1 ? 'pointer-events: none; opacity: 0.5;' : '' ?>">&laquo; Pertama</a>
            <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status_filter) ?>" class="btn btn-kembali" style="padding: 6px 12px; margin: 0; <?= $page <= 1 ? 'pointer-events: none; opacity: 0.5;' : '' ?>">&lsaquo;</a>
            
            <span style="font-size: 13px; font-weight: 700; padding: 0 10px; color: var(--text-dark);">
                Halaman <?= $page ?> dari <?= $total_pages ?>
            </span>

            <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status_filter) ?>" class="btn btn-kembali" style="padding: 6px 12px; margin: 0; <?= $page >= $total_pages ? 'pointer-events: none; opacity: 0.5;' : '' ?>">&rsaquo;</a>
            <a href="?page=<?= $total_pages ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status_filter) ?>" class="btn btn-kembali" style="padding: 6px 12px; margin: 0; <?= $page >= $total_pages ? 'pointer-events: none; opacity: 0.5;' : '' ?>">Terakhir &raquo;</a>
        </div>
    <?php endif; ?>
</div>

<!-- ====== DETAIL MODAL ====== -->
<div class="modal-overlay" id="emailDetailModal">
    <div class="detail-box" style="max-width: 700px; width: 95%;">
        <div class="detail-header">
            <h3>Detail Notifikasi Email</h3>
            <button type="button" class="detail-close-btn" onclick="closeModal()">&times;</button>
        </div>
        <div class="detail-body" style="padding: 24px; max-height: 80vh; overflow-y: auto;">
            <div style="margin-bottom: 20px; background: var(--bg-light); border: 1px solid var(--border-color); padding: 15px; border-radius: 10px;">
                <div style="display: flex; margin-bottom: 8px;">
                    <span style="width: 100px; font-weight: bold; color: var(--text-muted); font-size: 13px;">Penerima:</span>
                    <span id="detailRecipient" style="font-weight: 600; color: var(--text-dark); font-size: 14px;"></span>
                </div>
                <div style="display: flex; margin-bottom: 8px;">
                    <span style="width: 100px; font-weight: bold; color: var(--text-muted); font-size: 13px;">Subjek:</span>
                    <span id="detailSubject" style="font-weight: 600; color: var(--text-dark); font-size: 14px;"></span>
                </div>
                <div style="display: flex; margin-bottom: 8px;">
                    <span style="width: 100px; font-weight: bold; color: var(--text-muted); font-size: 13px;">Waktu:</span>
                    <span id="detailDate" style="color: var(--text-dark); font-size: 14px;"></span>
                </div>
                <div style="display: flex; margin-bottom: 8px; align-items: center;">
                    <span style="width: 100px; font-weight: bold; color: var(--text-muted); font-size: 13px;">Status:</span>
                    <span id="detailStatus"></span>
                </div>
            </div>

            <div style="border: 1px solid var(--border-color); border-radius: 8px; overflow: hidden; background: white;">
                <div style="background: var(--th-bg); padding: 8px 16px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Pratinjau HTML Email</span>
                </div>
                <div style="padding: 20px; overflow-x: auto; background-color: #f8fafc;" id="detailBodyContainer">
                    <!-- HTML content will be loaded here -->
                </div>
            </div>

            <div class="modal-actions" style="margin-top: 25px;">
                <button type="button" class="modal-btn modal-btn-cancel" onclick="closeModal()" style="margin: 0; width: 100%; display: flex; justify-content: center;">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
function viewEmailDetail(id) {
    // Fetch details using API
    fetch('api.php?action=email_detail&id=' + id)
        .then(response => response.json())
        .then(res => {
            if (res.status === 'success') {
                const data = res.data;
                document.getElementById('detailRecipient').innerText = data.recipient;
                document.getElementById('detailSubject').innerText = data.subject;
                document.getElementById('detailDate').innerText = data.created_at;
                
                const statusBadge = document.getElementById('detailStatus');
                if (data.status === 'SENT') {
                    statusBadge.className = 'badge badge-selesai';
                    statusBadge.innerHTML = '<i class="fa-solid fa-circle-check"></i> SENT';
                } else {
                    statusBadge.className = 'badge badge-diambil';
                    statusBadge.innerHTML = '<i class="fa-solid fa-laptop-code"></i> SIMULATED';
                }
                
                // Load HTML Body into the preview box
                document.getElementById('detailBodyContainer').innerHTML = data.body;
                
                // Show modal
                document.getElementById('emailDetailModal').classList.add('show');
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal',
                    text: res.message || 'Gagal memuat detail email.'
                });
            }
        })
        .catch(err => {
            console.error(err);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Terjadi kesalahan sistem saat memuat data.'
            });
        });
}

function closeModal() {
    document.getElementById('emailDetailModal').classList.remove('show');
}
</script>

<?php include 'includes/footer.php'; ?>
