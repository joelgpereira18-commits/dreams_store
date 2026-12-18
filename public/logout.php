<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../config/autologin.php';

initSecureSession();

// Usar a função de logout que já existe no ../config/autologin.php
if (function_exists('fazerLogoutAutologin')) {
    fazerLogoutAutologin($conn);
} else {
    // Fallback se a função não existir
    if (isset($_COOKIE['autologin_token'])) {
        $token = $_COOKIE['autologin_token'];
        $stmt = $conn->prepare("DELETE FROM logintokens WHERE token = ?");
        $stmt->execute([$token]);
        setcookie('autologin_token', '', time() - 3600, "/", "", true, true);
    }
}

// Destruir sessão
$_SESSION = array();

// Para garantir que o cookie de sessão também seja apagado
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(), 
        '', 
        time() - 42000,
        $params["path"], 
        $params["domain"],
        $params["secure"], 
        $params["httponly"]
    );
}

session_destroy();

// Redirecionar
header("Location: index.php");
exit();
?>