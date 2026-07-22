    <footer class="main-footer">
        <p>&copy; <?= date('Y') ?> Laundry | Sistem Informasi Laundry Modern</p>
    </footer>

    <?php if (isset($_SESSION['email_alert'])): ?>
    <script>
        console.log("Email notification status:", <?= json_encode($_SESSION['email_alert']) ?>);
    </script>
    <?php unset($_SESSION['email_alert']); endif; ?>

    <?php if (isset($_SESSION['send_login_notification']) && $_SESSION['send_login_notification'] === true): ?>
    <script>
        // Trigger background/asynchronous call to send login notification
        fetch('api.php?action=send_login_notification')
            .then(response => response.json())
            .then(data => {
                console.log("Login notification triggered:", data);
            })
            .catch(err => {
                console.error("AJAX login notification error:", err);
            });
    </script>
    <?php endif; ?>
</body>
</html>

