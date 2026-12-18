<?php
require_once __DIR__ . '/../config/config.php';

initSecureSession();
addSecurityHeaders();

// Destruir APENAS a sessão admin, mantendo a sessão do cliente se existir
if (isset($_SESSION['is_admin'])) {
    unset($_SESSION['is_admin']);
    unset($_SESSION['admin_id']);
    unset($_SESSION['admin_email']);
    unset($_SESSION['admin_nome']);
    unset($_SESSION['admin_nivel']);
    unset($_SESSION['recovery_access']);
}

header('Location: ../public/index.php');
exit();
?>