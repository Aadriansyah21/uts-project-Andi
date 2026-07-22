<?php
session_start();
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit();
}

include 'config/config.php';

// ================= HAPUS PELANGGAN =================
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];

    $stmt = mysqli_prepare($conn, "DELETE FROM pelanggan WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    $ok = mysqli_stmt_execute($stmt);

    $_SESSION['flash'] = $ok
        ? ['type' => 'success', 'message' => 'Data pelanggan berhasil dihapus.']
        : ['type' => 'error', 'message' => 'Gagal menghapus data: ' . mysqli_error($conn)];

    header("Location: pelanggan.php");
    exit();
}

// ================= TAMBAH / EDIT PELANGGAN =================
if (isset($_POST['simpan'])) {
    $id = trim($_POST['id']);        // kosong = tambah, ada isi = edit
    $nama = trim($_POST['nama']);
    $alamat = trim($_POST['alamat']);
    $no_tlpn = trim($_POST['no_tlpn']);
    $email = trim($_POST['email']);

    if (empty($nama) || empty($alamat)) {
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Nama dan Alamat harus diisi.'];
        header("Location: pelanggan.php");
        exit();
    }

    if (empty($id)) {
        $stmt = mysqli_prepare($conn, "INSERT INTO pelanggan(nama, alamat, no_tlpn, email) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssss", $nama, $alamat, $no_tlpn, $email);
        $ok = mysqli_stmt_execute($stmt);

        $_SESSION['flash'] = $ok
            ? ['type' => 'success', 'message' => 'Data pelanggan berhasil ditambahkan.']
            : ['type' => 'error', 'message' => 'Gagal menambahkan data: ' . mysqli_error($conn)];
    } else {
        $id = (int)$id;
        $stmt = mysqli_prepare($conn, "UPDATE pelanggan SET nama = ?, alamat = ?, no_tlpn = ?, email = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "ssssi", $nama, $alamat, $no_tlpn, $email, $id);
        $ok = mysqli_stmt_execute($stmt);

        $_SESSION['flash'] = $ok
            ? ['type' => 'success', 'message' => 'Data pelanggan berhasil diperbarui.']
            : ['type' => 'error', 'message' => 'Gagal memperbarui data: ' . mysqli_error($conn)];
    }

    header("Location: pelanggan.php");
    exit();
}

// ================= FETCH DATA DENGAN PENCARIAN =================
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
if ($search !== '') {
    $stmt = mysqli_prepare($conn, "SELECT * FROM pelanggan WHERE nama LIKE ? ORDER BY nama ASC");
    $like_search = "%$search%";
    mysqli_stmt_bind_param($stmt, "s", $like_search);
    mysqli_stmt_execute($stmt);
    $data = mysqli_stmt_get_result($stmt);
} else {
    $data = mysqli_query($conn, "SELECT * FROM pelanggan ORDER BY id DESC");
}

$pageTitle = 'Kelola Pelanggan';
include 'includes/header.php';
include 'includes/navbar.php';
?>

<!-- FLASH ALERT MODAL -->
<?php include 'includes/flash_modal.php'; ?>

<div class="transaksi-container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 15px;">
        <h2 class="transaksi-title" style="margin-bottom: 0;"><i class="fa-solid fa-users" style="color: var(--primary-color);"></i> Data Pelanggan</h2>
        <button onclick="bukaTambah()" class="btn btn-tambah" style="margin: 0;"><i class="fa-solid fa-circle-plus"></i> Tambah Pelanggan</button>
    </div>

    <!-- SEARCH FILTER BAR -->
    <div class="transaksi-card" style="padding: 15px 20px; margin-bottom: 20px;">
        <form method="GET" style="display: flex; gap: 10px; align-items: center; margin-bottom: 0; width: 100%;">
            <input type="text" name="search" placeholder="Cari nama pelanggan..." value="<?= htmlspecialchars($search) ?>" style="margin-bottom: 0; flex: 1; padding: 10px 14px;">
            <button type="submit" class="btn btn-primary" style="margin: 0; padding: 10px 20px;"><i class="fa-solid fa-magnifying-glass"></i> Cari</button>
            <?php if ($search !== ''): ?>
                <a href="pelanggan.php" class="btn btn-kembali" style="margin: 0; padding: 10px 16px;"><i class="fa-solid fa-rotate-left"></i> Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- CUSTOMERS TABLE -->
    <table class="transaksi-table">
        <thead>
            <tr>
                <th style="width: 6%;">No</th>
                <th style="text-align: left; width: 20%;">Nama</th>
                <th style="text-align: left;">Alamat</th>
                <th style="text-align: left; width: 20%;">Email</th>
                <th style="width: 15%;">No Telepon</th>
                <th style="width: 14%;">Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no = 1; 
            if (mysqli_num_rows($data) > 0):
                while ($row = mysqli_fetch_assoc($data)): 
            ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td style="text-align: left; font-weight: 600;"><?= htmlspecialchars($row['nama']) ?></td>
                    <td style="text-align: left;"><?= htmlspecialchars($row['alamat']) ?></td>
                    <td><?= htmlspecialchars($row['email'] ?: '-') ?></td>
                    <td><?= htmlspecialchars($row['no_tlpn'] ?: '-') ?></td>
                    <td>
                        <a href="#" onclick="bukaEdit(
                            '<?= htmlspecialchars($row['id'], ENT_QUOTES) ?>',
                            '<?= htmlspecialchars($row['nama'], ENT_QUOTES) ?>',
                            '<?= htmlspecialchars($row['alamat'], ENT_QUOTES) ?>',
                            '<?= htmlspecialchars($row['no_tlpn'], ENT_QUOTES) ?>',
                            '<?= htmlspecialchars($row['email'], ENT_QUOTES) ?>'
                        ); return false;" class="btn btn-warning" style="padding: 6px 10px;"><i class="fa-solid fa-pen"></i></a>
                        <a href="#" onclick="confirmHapus(<?= $row['id'] ?>); return false;" class="btn btn-danger" style="padding: 6px 10px;"><i class="fa-solid fa-trash"></i></a>
                    </td>
                </tr>
            <?php 
                endwhile;
            else:
            ?>
                <tr>
                    <td colspan="5" style="color: var(--text-muted); padding: 30px;">Tidak ada data pelanggan ditemukan.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- ====== MODAL FORM: dipakai untuk Tambah & Edit ====== -->
<div class="modal-overlay" id="formModal">
    <div class="detail-box">
        <div class="detail-header">
            <h3 id="formTitle">Tambah Data Pelanggan</h3>
            <button type="button" class="detail-close-btn" onclick="tutupModal()">&times;</button>
        </div>
        <div class="detail-body">
            <form method="POST" id="formPelanggan">
                <input type="hidden" name="id" id="inputId" value="">

                <label class="form-label">Nama Pelanggan</label>
                <input type="text" name="nama" id="inputNama" placeholder="Contoh: Budi Santoso" required>

                <label class="form-label">Alamat Lengkap</label>
                <input type="text" name="alamat" id="inputAlamat" placeholder="Contoh: Jl. Sudirman No. 12" required>

                <label class="form-label">Nomor Telepon</label>
                <input type="text" name="no_tlpn" id="inputTlpn" placeholder="Contoh: 08123456789">

                <label class="form-label">Email Pelanggan</label>
                <input type="email" name="email" id="inputEmail" placeholder="Contoh: pelanggan@example.com" style="width: 100%; padding: 12px 16px; margin-bottom: 18px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 15px; background-color: var(--input-bg); color: var(--text-dark);">

                <div class="modal-actions">
                    <button type="button" class="modal-btn modal-btn-cancel" onclick="tutupModal()">Batal</button>
                    <button type="submit" name="simpan" class="modal-btn modal-btn-primary" id="btnSimpan">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function bukaTambah() {
    document.getElementById('inputId').value = '';
    document.getElementById('inputNama').value = '';
    document.getElementById('inputAlamat').value = '';
    document.getElementById('inputTlpn').value = '';
    document.getElementById('inputEmail').value = '';
    document.getElementById('formTitle').innerText = 'Tambah Data Pelanggan';
    document.getElementById('btnSimpan').innerText = 'Simpan';
    document.getElementById('formModal').classList.add('show');
}

function bukaEdit(id, nama, alamat, no_tlpn, email) {
    document.getElementById('inputId').value = id;
    document.getElementById('inputNama').value = nama;
    document.getElementById('inputAlamat').value = alamat;
    document.getElementById('inputTlpn').value = no_tlpn;
    document.getElementById('inputEmail').value = email;
    document.getElementById('formTitle').innerText = 'Edit Data Pelanggan';
    document.getElementById('btnSimpan').innerText = 'Update';
    document.getElementById('formModal').classList.add('show');
}

function tutupModal() {
    document.getElementById('formModal').classList.remove('show');
}

function confirmHapus(id) {
    Swal.fire({
        title: "Hapus Pelanggan?",
        text: "Seluruh transaksi dari pelanggan ini mungkin terpengaruh.",
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "Ya, Hapus",
        cancelButtonText: "Batal",
        confirmButtonColor: "#ef4444",
        cancelButtonColor: "#64748b"
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = "pelanggan.php?hapus=" + id;
        }
    });
}
</script>

<?php include 'includes/footer.php'; ?>