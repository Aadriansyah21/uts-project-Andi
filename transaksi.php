<?php
session_start();
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit();
}

include 'config/config.php';

$harga = ['Cuci Kering' => 7000, 'Cuci Setrika' => 9000, 'Setrika' => 5000];

// SIMPAN / UPDATE TRANSAKSI
if (isset($_POST['simpan'])) {
    $nama = $_POST['nama'];
    $layanan = $_POST['layanan'];
    $berat = (float)$_POST['berat'];
    $status = $_POST['status'] ?? 'Baru';
    $total = $berat * ($harga[$layanan] ?? 7000);
    $id = (int)$_POST['id'];

    if ($id > 0) {
        $stmt = mysqli_prepare($conn, "UPDATE transaksi SET nama_pelanggan = ?, layanan = ?, berat = ?, total = ?, status = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "ssddsi", $nama, $layanan, $berat, $total, $status, $id);
        $ok = mysqli_stmt_execute($stmt);
        $_SESSION['flash'] = $ok 
            ? ['type' => 'success', 'message' => 'Transaksi berhasil diperbarui.'] 
            : ['type' => 'error', 'message' => 'Gagal memperbarui transaksi: ' . mysqli_error($conn)];
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO transaksi (nama_pelanggan, layanan, berat, total, status) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssdds", $nama, $layanan, $berat, $total, $status);
        $ok = mysqli_stmt_execute($stmt);
        $_SESSION['flash'] = $ok 
            ? ['type' => 'success', 'message' => 'Transaksi baru berhasil ditambahkan.'] 
            : ['type' => 'error', 'message' => 'Gagal menambahkan transaksi: ' . mysqli_error($conn)];
    }
    header("Location: transaksi.php");
    exit();
}

// HAPUS TRANSAKSI
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $stmt = mysqli_prepare($conn, "DELETE FROM transaksi WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    $ok = mysqli_stmt_execute($stmt);
    $_SESSION['flash'] = $ok 
        ? ['type' => 'success', 'message' => 'Transaksi berhasil dihapus.'] 
        : ['type' => 'error', 'message' => 'Gagal menghapus transaksi: ' . mysqli_error($conn)];
    header("Location: transaksi.php");
    exit();
}

// EDIT DATA RETRIEVAL
$edit = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = mysqli_prepare($conn, "SELECT * FROM transaksi WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $edit_id);
    mysqli_stmt_execute($stmt);
    $edit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

// FETCH CUSTOMERS FOR DROPDOWN
$pelanggan_query = mysqli_query($conn, "SELECT nama FROM pelanggan ORDER BY nama ASC");
$pelanggan_list = [];
while ($p = mysqli_fetch_assoc($pelanggan_query)) {
    $pelanggan_list[] = $p['nama'];
}

$pageTitle = 'Transaksi Laundry';
include 'includes/header.php';
include 'includes/navbar.php';
?>

<!-- FLASH ALERT MODAL -->
<?php include 'includes/flash_modal.php'; ?>

<div class="transaksi-container">
    <h2 class="transaksi-title"><i class="fa-solid fa-file-invoice-dollar" style="color: var(--primary-color);"></i> Transaksi Laundry</h2>

    <div class="transaksi-card">
        <h3 style="font-size: 16px; font-weight: 700; margin-bottom: 15px; color: var(--text-dark);">
            <?= $edit ? '<i class="fa-solid fa-pen-to-square"></i> Edit Transaksi' : '<i class="fa-solid fa-circle-plus"></i> Buat Transaksi Baru' ?>
        </h3>
        
        <form method="POST" class="transaksi-form">
            <input type="hidden" name="id" value="<?= $edit['id'] ?? 0 ?>">
            
            <!-- Customer Dropdown -->
            <div>
                <label style="font-size: 13px; font-weight: 700; color: var(--text-muted); display: block; margin-bottom: 5px;">Pelanggan</label>
                <?php if (count($pelanggan_list) > 0): ?>
                    <select name="nama" required>
                        <option value="" disabled <?= !$edit ? 'selected' : '' ?>>Pilih Pelanggan</option>
                        <?php foreach ($pelanggan_list as $nama): ?>
                            <option value="<?= htmlspecialchars($nama) ?>" <?= (isset($edit['nama_pelanggan']) && $edit['nama_pelanggan'] == $nama) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($nama) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php else: ?>
                    <div style="font-size: 14px; padding: 12px; border-radius: 8px; border: 1px solid #fca5a5; background-color: #fef2f2; color: #ef4444; margin-bottom: 18px;">
                        Belum ada pelanggan. <a href="pelanggan.php" style="font-weight: bold; color: #dc2626; text-decoration: underline;">Tambah pelanggan dulu</a>
                    </div>
                    <input type="hidden" name="nama" value="">
                <?php endif; ?>
            </div>

            <!-- Service Selection -->
            <div>
                <label style="font-size: 13px; font-weight: 700; color: var(--text-muted); display: block; margin-bottom: 5px;">Layanan</label>
                <select name="layanan" id="layanan" onchange="hitungTotal()" required>
                    <?php foreach ($harga as $k => $v): ?>
                        <option value="<?= $k ?>" <?= (isset($edit['layanan']) && $edit['layanan'] == $k) || (isset($_GET['layanan']) && $_GET['layanan'] == $k) ? 'selected' : '' ?>>
                            <?= $k ?> - Rp <?= number_format($v, 0, ',', '.') ?>/kg
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Weight -->
            <div>
                <label style="font-size: 13px; font-weight: 700; color: var(--text-muted); display: block; margin-bottom: 5px;">Berat (Kg)</label>
                <input type="number" step="0.1" name="berat" id="berat" placeholder="Contoh: 3.5" value="<?= $edit['berat'] ?? '' ?>" required oninput="hitungTotal()">
            </div>

            <!-- Status Dropdown (Hidden on Create unless desired, show on Edit) -->
            <div>
                <label style="font-size: 13px; font-weight: 700; color: var(--text-muted); display: block; margin-bottom: 5px;">Status</label>
                <select name="status" id="status">
                    <option value="Baru" <?= (isset($edit['status']) && $edit['status'] == 'Baru') ? 'selected' : '' ?>>Baru</option>
                    <option value="Proses" <?= (isset($edit['status']) && $edit['status'] == 'Proses') ? 'selected' : '' ?>>Proses</option>
                    <option value="Selesai" <?= (isset($edit['status']) && $edit['status'] == 'Selesai') ? 'selected' : '' ?>>Selesai</option>
                    <option value="Diambil" <?= (isset($edit['status']) && $edit['status'] == 'Diambil') ? 'selected' : '' ?>>Diambil</option>
                </select>
            </div>

            <!-- Action buttons -->
            <div class="transaksi-form-full" style="display: flex; gap: 10px; margin-top: 5px; align-items: center;">
                <button type="submit" name="simpan" class="<?= $edit ? 'btn btn-warning' : 'btn btn-primary' ?>" style="margin: 0; min-width: 150px;" <?= count($pelanggan_list) == 0 ? 'disabled' : '' ?>>
                    <?= $edit ? '<i class="fa-solid fa-floppy-disk"></i> Update Transaksi' : '<i class="fa-solid fa-circle-check"></i> Simpan Transaksi' ?>
                </button>
                <?php if ($edit): ?>
                    <a href="transaksi.php" class="btn btn-kembali" style="margin: 0;"><i class="fa-solid fa-arrow-left"></i> Batal</a>
                <?php endif; ?>
                <span id="estimasi" style="color: var(--primary-color); font-weight: 800; font-size: 16px; margin-left: auto;"></span>
            </div>
        </form>
    </div>

    <!-- Export Buttons -->
    <div class="export-actions">
        <a class="btn btn-tambah" style="margin: 0;" href="export.php?format=excel"><i class="fa-solid fa-file-excel"></i> Export Excel</a>
        <a class="btn btn-primary" style="margin: 0;" href="export.php?format=word"><i class="fa-solid fa-file-word"></i> Export Word</a>
        <a class="btn btn-danger" style="margin: 0;" href="export.php?format=pdf"><i class="fa-solid fa-file-pdf"></i> Export PDF</a>
    </div>

    <!-- TRANSACTION TABLE -->
    <table class="transaksi-table">
        <thead>
            <tr>
                <th style="width: 6%;">No</th>
                <th style="text-align: left;">Nama Pelanggan</th>
                <th>Layanan</th>
                <th>Berat</th>
                <th>Total</th>
                <th>Status</th>
                <th style="width: 15%;">Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no = 1; 
            $data = mysqli_query($conn, "SELECT * FROM transaksi ORDER BY id DESC");
            if (mysqli_num_rows($data) > 0):
                while ($d = mysqli_fetch_array($data)): 
                    $status = $d['status'] ?: 'Baru';
                    $status_class = 'badge-baru';
                    if ($status == 'Proses') $status_class = 'badge-proses';
                    else if ($status == 'Selesai') $status_class = 'badge-selesai';
                    else if ($status == 'Diambil') $status_class = 'badge-diambil';
            ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td style="text-align: left; font-weight: 600;"><?= htmlspecialchars($d['nama_pelanggan']) ?></td>
                    <td><?= htmlspecialchars($d['layanan']) ?></td>
                    <td><?= htmlspecialchars($d['berat']) ?> Kg</td>
                    <td>Rp <?= number_format($d['total'], 0, ',', '.') ?></td>
                    <td><span class="badge <?= $status_class ?>"><?= $status ?></span></td>
                    <td>
                        <a href="?edit=<?= $d['id'] ?>" class="btn btn-warning" style="padding: 6px 10px;"><i class="fa-solid fa-pen"></i></a>
                        <a href="#" onclick="confirmHapus(<?= $d['id'] ?>)" class="btn btn-danger" style="padding: 6px 10px;"><i class="fa-solid fa-trash"></i></a>
                    </td>
                </tr>
            <?php 
                endwhile;
            else:
            ?>
                <tr>
                    <td colspan="7" style="color: var(--text-muted); padding: 30px;">Belum ada transaksi.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
function hitungTotal(){
    const harga = {'Cuci Kering': 7000, 'Cuci Setrika': 9000, 'Setrika': 5000};
    const berat = parseFloat(document.getElementById('berat').value);
    const layanan = document.getElementById('layanan').value;
    
    if (berat > 0) {
        const total = harga[layanan] * berat;
        document.getElementById('estimasi').innerText = 'Estimasi Total: Rp ' + total.toLocaleString('id-ID');
    } else {
        document.getElementById('estimasi').innerText = '';
    }
}

function confirmHapus(id) {
    Swal.fire({
        title: "Hapus Transaksi?",
        text: "Data transaksi yang dihapus tidak dapat dipulihkan kembali.",
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "Ya, Hapus",
        cancelButtonText: "Batal",
        confirmButtonColor: "#ef4444",
        cancelButtonColor: "#64748b"
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = "?hapus=" + id;
        }
    });
}

window.onload = hitungTotal;
</script>

<?php include 'includes/footer.php'; ?>