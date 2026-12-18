<?php
require_once __DIR__ . '/../config/config.php';
initSecureSession();
addSecurityHeaders();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dreams - Iniciar Sessão / Registrar</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" rel="stylesheet">
    <?php include '../includes/style_menssagens.php'; ?>
    <style>
        @font-face {
            font-family: 'MiSans';
            src: url('https://assets-persist.lovart.ai/agent-static-assets/MiSans-Regular.ttf') format('truetype');
            font-weight: normal;
            font-style: normal;
        }
        
        @font-face {
            font-family: 'MiSans';
            src: url('https://assets-persist.lovart.ai/agent-static-assets/MiSans-Medium.ttf') format('truetype');
            font-weight: 500;
            font-style: normal;
        }
        
        @font-face {
            font-family: 'MiSans';
            src: url('https://assets-persist.lovart.ai/agent-static-assets/MiSans-Bold.ttf') format('truetype');
            font-weight: bold;
            font-style: normal;
        }
        
        @font-face {
            font-family: 'AlimamaShuHeiTi';
            src: url('https://assets-persist.lovart.ai/agent-static-assets/AlimamaShuHeiTi-Bold.otf') format('opentype');
            font-weight: bold;
            font-style: normal;
        }

        :root {
            --light-blue: #d0e6ff;
            --light-purple: #e6d0ff;
            --white: #ffffff;
            --beige: #f5f0e6;
            --brown: #8c7566;
            --black: #333333;
            --gold: #d4af37;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'MiSans', sans-serif;
        }

        body {
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: linear-gradient(135deg, var(--light-blue), var(--light-purple));
            position: relative;
            overflow: hidden;
        }

        /* Decorative elements */
        .decorative-element {
            position: absolute;
            opacity: 0.1;
            pointer-events: none;
            z-index: 0;
        }

        .butterfly {
            font-size: 30px;
            animation: float 6s ease-in-out infinite;
            color: var(--gold);
        }

        .heart {
            font-size: 25px;
            animation: pulse 3s ease-in-out infinite;
            color: var(--brown);
        }

        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(5deg); }
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }

        .main {
            width: 90%;
            max-width: 400px;
            height: 600px; /* Aumentei a altura para caber links adicionais */
            background: var(--white);
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            position: relative;
            overflow: hidden;
            z-index: 1;
        }

        .back-button {
            position: absolute;
            top: 20px;
            left: 20px;
            width: 120px;
            height: 40px;
            display: flex;
            justify-content: center;
            align-items: center;
            color: var(--white);
            background: var(--black);
            font-size: 14px;
            font-weight: 500;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            z-index: 10;
        }

        .back-button:hover {
            background: var(--gold);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        #chk {
            display: none;
        }

        .signup, .login {
            width: 100%;
            height: 100%;
            position: absolute;
            top: 0;
            left: 0;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 40px 30px;
            transition: 0.8s ease-in-out;
        }

        .form-title {
            color: var(--black);
            font-family: 'AlimamaShuHeiTi', sans-serif;
            font-size: 28px;
            margin-bottom: 30px;
            text-align: center;
            position: relative;
        }

        .form-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 50px;
            height: 3px;
            background: var(--gold);
        }

        .form-group {
            width: 100%;
            margin-bottom: 20px;
            position: relative;
        }

        .form-input {
            width: 100%;
            height: 50px;
            padding: 0 20px;
            border: 2px solid var(--beige);
            border-radius: 25px;
            outline: none;
            font-size: 14px;
            transition: all 0.3s ease;
            background: var(--white);
        }

        .form-input:focus {
            border-color: var(--gold);
            box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
        }

        .form-input::placeholder {
            color: #aaa;
        }

        /* Password toggle button */
        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--brown);
            cursor: pointer;
            font-size: 18px;
            transition: color 0.3s ease;
            z-index: 2;
        }

        .password-toggle:hover {
            color: var(--gold);
        }

        .submit-btn {
            width: 100%;
            height: 50px;
            margin-top: 10px;
            background: var(--black);
            color: var(--white);
            border: none;
            border-radius: 25px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
        }

        .submit-btn:hover {
            background: var(--gold);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        .login {
            background: linear-gradient(45deg, var(--beige), var(--white));
            border-radius: 50% / 10%;
            transform: translateY(100%);
        }

        .login .form-title {
            color: var(--brown);
        }

        #chk:checked ~ .login {
            transform: translateY(0);
        }

        #chk:checked ~ .signup {
            transform: translateY(-100%);
        }

        /* Links adicionais */
        .additional-links {
            margin-top: 15px;
            text-align: center;
            width: 100%;
        }

        .forgot-password, .resend-verification {
            display: block;
            color: var(--brown);
            text-decoration: none;
            font-size: 13px;
            margin-bottom: 8px;
            transition: color 0.3s ease;
        }

        .forgot-password:hover, .resend-verification:hover {
            color: var(--gold);
            text-decoration: underline;
        }

        /* Responsive adjustments */
        @media (max-width: 480px) {
            .main {
                height: 550px;
                max-width: 350px;
            }
            
            .form-title {
                font-size: 24px;
                margin-bottom: 20px;
            }
            
            .form-input {
                height: 45px;
                font-size: 13px;
            }
            
            .submit-btn {
                height: 45px;
                font-size: 14px;
            }
        }

        /* Logo style */
        .logo {
            position: absolute;
            top: 20px;
            right: 20px;
            font-family: 'AlimamaShuHeiTi', sans-serif;
            font-size: 24px;
            font-weight: bold;
            color: var(--black);
            z-index: 10;
        }

        .logo span {
            color: var(--gold);
        }
    </style>
</head>
<body>
    <!-- Decorative Elements -->
    <div class="decorative-element butterfly" style="top: 10%; left: 10%;">✿</div>
    <div class="decorative-element butterfly" style="top: 70%; right: 15%;">✿</div>
    <div class="decorative-element heart" style="top: 20%; right: 10%;">♡</div>
    <div class="decorative-element heart" style="top: 80%; left: 15%;">♡</div>

    <div class="main">  
        <a href="index.php" class="back-button">
            <i class="ri-arrow-left-line"></i> Voltar
        </a>
        
        <div class="logo">Dreams<span>.</span></div>
        
        <input type="checkbox" id="chk" aria-hidden="true">

        <div class="signup">
            <form method="POST" action="registrar.php">
                <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                <h2 class="form-title">Criar Conta</h2>
                <div class="form-group">
                    <input type="text" class="form-input" name="nome" placeholder="Seu nome" required>
                </div>
                <div class="form-group">
                    <input type="email" class="form-input" name="email" placeholder="Seu email" required>
                </div>
                <div class="form-group">
                    <input type="password" class="form-input" id="signup-password" name="senha" placeholder="Password" required minlength="6">
                    <button type="button" class="password-toggle" onclick="togglePassword('signup-password', this)">
                        <i class="ri-eye-line"></i>
                    </button>
                </div>

                <button type="submit" class="submit-btn">
                    <i class="ri-user-add-line"></i> Criar Conta
                </button>
                
                <div class="additional-links">
                    <a href="recuperar_password.php" class="forgot-password">Esqueceu a password?</a>
                </div>
                
                <label for="chk" style="margin-top: 15px; font-size: 14px; color: var(--brown); cursor: pointer;">
                    Já tem uma conta? <span style="color: var(--gold); text-decoration: underline;">Iniciar Sessão</span>
                </label>
            </form>
        </div>

        <div class="login">
            <form method="POST" action="login.php">
                <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                <h2 class="form-title">Iniciar Sessão</h2>
                <div class="form-group">
                    <input type="email" class="form-input" name="email" placeholder="Email" required>
                </div>
                <div class="form-group">
                    <input type="password" class="form-input" id="login-password" name="senha" placeholder="Password" required>
                    <button type="button" class="password-toggle" onclick="togglePassword('login-password', this)">
                        <i class="ri-eye-line"></i>
                    </button>
                </div>
                <button type="submit" class="submit-btn">
                    <i class="ri-login-box-line"></i> Entrar
                </button>
                
                <div class="additional-links">
                    <a href="recuperar_password.php" class="forgot-password">Esqueceu a password?</a>
                    <a href="reenviar_verificacao.php" class="resend-verification">Reenviar email de verificação</a>
                </div>
                
                <label for="chk" style="margin-top: 15px; font-size: 14px; color: var(--brown); cursor: pointer;">
                    Não tem conta? <span style="color: var(--gold); text-decoration: underline;">Criar Conta</span>
                </label>
            </form>
        </div>
    </div>

<script>
// Função para mostrar/esconder password
function togglePassword(inputId, button) {
    const passwordInput = document.getElementById(inputId);
    const icon = button.querySelector('i');
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        icon.className = 'ri-eye-off-line';
    } else {
        passwordInput.type = 'password';
        icon.className = 'ri-eye-line';
    }
}

// Mostrar mensagens de feedback
document.addEventListener('DOMContentLoaded', function() {
    <?php if (isset($_SESSION['mensagem'])): ?>
    const mensagemRegisto = "<?php echo addslashes($_SESSION['mensagem']); ?>";
    const tipoRegisto = "<?php echo $_SESSION['tipo']; ?>";
    
    if (mensagemRegisto) {
        alert(mensagemRegisto);
        // Mudar para aba de registo se necessário
        document.getElementById('chk').checked = false;
    }
    <?php 
    unset($_SESSION['mensagem']);
    unset($_SESSION['tipo']);
    endif; 
    ?>

    <?php if (isset($_SESSION['mensagem_login'])): ?>
    const mensagemLogin = "<?php echo addslashes($_SESSION['mensagem_login']); ?>";
    const tipoLogin = "<?php echo $_SESSION['tipo_login']; ?>";
    
    if (mensagemLogin) {
        alert(mensagemLogin);
        // Mudar para aba de login se necessário
        document.getElementById('chk').checked = true;
    }
    <?php 
    unset($_SESSION['mensagem_login']);
    unset($_SESSION['tipo_login']);
    endif; 
    ?>
});
</script>
</body>
</html>
