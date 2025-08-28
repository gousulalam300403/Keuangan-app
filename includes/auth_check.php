<?php
if (!isLoggedIn()) {
    $_SESSION['flash'] = [
        'type' => 'danger',
        'message' => 'Silakan login terlebih dahulu.'
    ];
    header('Location: login.php');
    exit;
}
?>