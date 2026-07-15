<?php
// Panggil session_start() di halaman pemanggil SEBELUM include file ini
// jika belum dipanggil. Pastikan juga CDN SweetAlert2 sudah dimuat di <head>:
// <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
$flash = null;
if (isset($_SESSION['flash'])) {
    $flash = $_SESSION['flash']; // ['type' => 'success'|'error', 'message' => '...']
    unset($_SESSION['flash']);
}
?>
<?php if ($flash): ?>
<script>
    Swal.fire({
        icon: "<?= $flash['type'] === 'success' ? 'success' : 'error' ?>",
        title: "<?= $flash['type'] === 'success' ? 'Berhasil!' : 'Gagal!' ?>",
        text: "<?= addslashes($flash['message']) ?>",
        confirmButtonColor: "<?= $flash['type'] === 'success' ? '#198754' : '#dc3545' ?>"
    });
</script>
<?php endif; ?>