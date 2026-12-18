<?php
// header_admin.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Dreams</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" rel="stylesheet">
    <style>
        /* CSS básico para o header admin */
        :root {
            --light-blue: #d8e6f3;
            --light-purple: #e6d8f3;
            --beige: #f5f2e9;
            --brown: #8c7566;
            --gold: #d4af37;
            --dark: #333333;
            --white: #ffffff;
        }
        
        .admin-header {
            background: var(--white);
            padding: 1rem 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .admin-logo {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--dark);
        }
        
        .admin-logo span {
            color: var(--gold);
        }
        
        .admin-user {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .btn {
            padding: 8px 16px;
            border: 2px solid var(--gold);
            background: transparent;
            border-radius: 20px;
            cursor: pointer;
            font-size: 13px;
            transition: all 0.3s;
            color: var(--gold);
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        
        .btn:hover {
            background-color: var(--gold);
            color: var(--white);
        }
        
        .btn-danger {
            color: #e74c3c;
            border-color: #e74c3c;
        }
        
        .btn-danger:hover {
            background: #e74c3c;
            color: white;
        }
        
        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }
    </style>
</head>
<body>
    
    <header class="admin-header">
        <div class="admin-logo">Dreams<span>.</span> Admin</div>
        <div class="admin-user">
            <span>Bem-vindo, <?php echo htmlspecialchars($_SESSION['admin_nome'] ?? 'Admin', ENT_QUOTES, 'UTF-8'); ?></span>
            <a href="../public/index.php" class="btn btn-sm">
                <i class="ri-store-line"></i> Ver Loja
            </a>
            <a href="backoffice.php" class="btn btn-sm">
                <i class="ri-dashboard-line"></i> Dashboard
            </a>
            <a href="logout_admin.php" class="btn btn-danger btn-sm">
                <i class="ri-logout-box-line"></i> Sair
            </a>
        </div>
    </header>