<?php
// footer.php
?>
    <footer>
        <div class="footer-container">
            <div class="footer-column">
                <h3>Dreams</h3>
                <p>A Dreams é uma loja de moda comprometida em oferecer produtos de alta qualidade e design exclusivo.</p>
                <div class="social-icons">
                    <a href="https://www.facebook.com/share/1BMbDv1uoJ/"><i class="ri-facebook-fill"></i></a>
                   
                    <a href="https://www.instagram.com/dreams_svd25/"><i class="ri-instagram-line"></i></a>
                  
                </div>
            </div>
            <div class="footer-column">
                <h3>Links Rápidos</h3>
                <ul class="footer-links">
                    <li><a href="../public/sobre_nos.php">Sobre Nós</a></li>
                    <li><a href="../public/politica_privacidade.php">Política de Privacidade</a></li>
                    <li><a href="../public/termos_condicoes.php">Termos e Condições</a></li>
                    <li><a href="../public/politica_devolucoes.php">Política de Devolução</a></li>
                    <li><a href="../public/FAQ.php">FAQ</a></li>
                    <li><a href="../public/contacto.php">Contato</a></li>
                </ul>
            </div>
           
        </div>
        <div class="footer-bottom">
            <p>© 2025 Dreams. Todos os direitos reservados.</p>
        </div>
    </footer>

    <style>
        
        footer {
            background-color: var(--black);
            color: var(--white);
            padding: 60px 40px 30px;
            margin-top: 50px;
        }
        
        .footer-container {
            display: flex;
            justify-content: space-between;
            margin-bottom: 40px;
        }
        
        .footer-column {
            width: 30%;
        }
        
        .footer-column h3 {
            font-size: 18px;
            margin-bottom: 20px;
            color: var(--gold);
        }
        
        .footer-column p {
            margin-bottom: 15px;
            line-height: 1.6;
            color: #ccc;
        }
        
        .footer-links {
            list-style: none;
        }
        
        .footer-links li {
            margin-bottom: 10px;
        }
        
        .footer-links li a {
            color: #ccc;
            text-decoration: none;
            transition: color 0.3s;
        }
        
        .footer-links li a:hover {
            color: var(--gold);
        }
        
        .newsletter-form {
            display: flex;
            margin-top: 15px;
        }
        
        .newsletter-form input {
            flex-grow: 1;
            padding: 12px 15px;
            border: none;
            border-radius: 4px 0 0 4px;
            font-size: 14px;
        }
        
        .newsletter-form button {
            background-color: var(--gold);
            color: var(--black);
            border: none;
            padding: 0 20px;
            border-radius: 0 4px 4px 0;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        
        .newsletter-form button:hover {
            background-color: #c9a633;
        }
        
        .footer-bottom {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid #555;
            color: #999;
            font-size: 14px;
        }
        
        .social-icons {
            display: flex;
            justify-content: center;
            gap: 15px;
        }

        .social-icons a {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 45px;
            height: 45px;
            background: var(--color-primary);
            color: var(--color-neutral-light);
            border-radius: 50%;
            font-size: 20px;
            transition: all 0.3s ease;
            text-decoration: none;
        }

       .social-icons a {
    background: #a3c1e0; /* AZUL igual da imagem */
    color: var(--white);
}
        @media (max-width: 768px) {
            .footer-container {
                flex-direction: column;
                gap: 30px;
            }
            
            .footer-column {
                width: 100%;
            }
            
            footer {
                padding: 40px 20px 20px;
            }
        }
    </style>
</body>
</html>