<?php
/**
 * Admin Functions - Secure Version
 * No recovery_access bypass!
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/conexao.php';
function isAdmin(): bool {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
}

function requireAdmin(): bool {
    if (!isAdmin()) {
        error_log("❌ ACESSO NEGADO: Sessão não tem is_admin");
        header('Location: login_admin.php');
        exit();
    }

    // Verify admin exists in database
    if (isset($_SESSION['admin_id'])) {
        try {
            global $pdo;
            $stmt = $pdo->prepare("SELECT id FROM administradores WHERE id = ? AND ativo = 1");
            $stmt->execute([$_SESSION['admin_id']]);
            $admin = $stmt->fetch();

            if (!$admin) {
                error_log("❌ Admin ID " . $_SESSION['admin_id'] . " não encontrado na BD");
                session_destroy();
                header('Location: login_admin.php?error=invalid_admin');
                exit();
            }
        } catch (PDOException $e) {
            error_log("❌ Erro BD em requireAdmin: " . $e->getMessage());
            session_destroy();
            header('Location: login_admin.php?error=db_error');
            exit();
        }
    }

    return true;
}

/**
 * Check if current admin is superadmin
 */
function isSuperAdmin(): bool {
    return isset($_SESSION['admin_nivel']) && $_SESSION['admin_nivel'] === 'superadmin';
}