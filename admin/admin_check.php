<?php
/**
 * Admin Check - Secure Version
 * No recovery_access bypass!
 */

require_once __DIR__ . '/../config/config.php';

function isAdmin(): bool {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
}

function requireAdmin(): void {
    if (!isAdmin()) {
        error_log("❌ requireAdmin: Session missing is_admin, redirecting to login");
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
                error_log("❌ Admin not found in DB: " . $_SESSION['admin_id']);
                session_destroy();
                header('Location: login_admin.php?error=admin_not_found');
                exit();
            }
        } catch (PDOException $e) {
            error_log("❌ DB error verifying admin: " . $e->getMessage());
            session_destroy();
            header('Location: login_admin.php?error=db_error');
            exit();
        }
    }
}