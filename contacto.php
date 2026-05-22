<?php
/**
 * Página de Contacto - Mundial 2026
 * Página institucional para SEO e AdSense
 */

// Iniciar sessão
session_start();

// Definir constantes
define('ROOT_PATH', __DIR__);
define('BACKEND_PATH', __DIR__ . '/backend');
define('FRONTEND_PATH', __DIR__ . '/frontend');

// Carregar configurações
require_once BACKEND_PATH . '/config/config.php';

// Carregar SEO Manager
require_once BACKEND_PATH . '/models/SEOManager.php';

// Gerar meta tags
$seoManager = new SEOManager();
$pageType = 'contact';
$metaTags = $seoManager->renderMetaTags($pageType);
$schema = $seoManager->renderSchema($pageType);

// Processar formulário de contacto
$messageSent = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $subject = $_POST['subject'] ?? '';
    $message = $_POST['message'] ?? '';
    
    // Validação básica
    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $error = 'Por favor, preencha todos os campos obrigatórios.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Por favor, insira um endereço de e-mail válido.';
    } else {
        // Em um sistema real, aqui enviaria o e-mail
        // Por enquanto, apenas simula o envio
        $messageSent = true;
        
        // Salvar em log para desenvolvimento
        $logMessage = "Contacto: $name ($email) - $subject\n$message\n---\n";
        file_put_contents('contact.log', $logMessage, FILE_APPEND);
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <?php echo $metaTags; ?>
    <?php echo $schema; ?>
    
    <!-- CSS -->
    <link rel="stylesheet" href="frontend/css/style.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="frontend/assets/favicon.ico">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <h1><a href="index.php" style="text-decoration: none; color: inherit;">🏆 Mundial 2026</a></h1>
                </div>
                <nav class="nav">
                    <ul>
                        <li><a href="index.php">Início</a></li>
                        <li><a href="jogos.php">Jogos</a></li>
                        <li><a href="calendario.php">Calendário</a></li>
                        <li><a href="noticias.php">Notícias</a></li>
                        <li><a href="grupos.php">Grupos</a></li>
                    </ul>
                </nav>
                <div class="user-menu">
                    <button class="btn-login" onclick="mundial2026.showLogin()">Entrar</button>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main">
        <!-- Page Header -->
        <section class="page-header">
            <div class="container">
                <h1>📧 Contacte-nos</h1>
                <p>Estamos aqui para ajudar! Envie sua mensagem ou dúvida.</p>
            </div>
        </section>

        <!-- Contact Content -->
        <section class="contact-section">
            <div class="container">
                <div class="contact-content">
                    <div class="contact-main">
                        <?php if ($messageSent): ?>
                            <div class="success-message">
                                <h3>✅ Mensagem Enviada com Sucesso!</h3>
                                <p>Agradecemos seu contacto. Responderemos o mais breve possível.</p>
                            </div>
                        <?php endif; ?>

                        <?php if ($error): ?>
                            <div class="error-message">
                                <h3>❌ Erro no Envio</h3>
                                <p><?php echo $error; ?></p>
                            </div>
                        <?php endif; ?>

                        <div class="contact-form-wrapper">
                            <h2>📝 Envie sua Mensagem</h2>
                            <form method="POST" class="contact-form" id="contactForm">
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="name">Nome Completo *</label>
                                        <input type="text" id="name" name="name" required 
                                               value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                                               placeholder="Seu nome completo">
                                    </div>
                                    <div class="form-group">
                                        <label for="email">E-mail *</label>
                                        <input type="email" id="email" name="email" required 
                                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                                               placeholder="seu@email.com">
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="subject">Assunto *</label>
                                    <select id="subject" name="subject" required>
                                        <option value="">Selecione um assunto</option>
                                        <option value="duvida" <?php echo ($_POST['subject'] ?? '') === 'duvida' ? 'selected' : ''; ?>>
                                            Dúvida sobre o torneio
                                        </option>
                                        <option value="erro" <?php echo ($_POST['subject'] ?? '') === 'erro' ? 'selected' : ''; ?>>
                                            Reportar erro no site
                                        </option>
                                        <option value="sugestao" <?php echo ($_POST['subject'] ?? '') === 'sugestao' ? 'selected' : ''; ?>>
                                            Sugestão de melhoria
                                        </option>
                                        <option value="parceria" <?php echo ($_POST['subject'] ?? '') === 'parceria' ? 'selected' : ''; ?>>
                                            Proposta de parceria
                                        </option>
                                        <option value="outro" <?php echo ($_POST['subject'] ?? '') === 'outro' ? 'selected' : ''; ?>>
                                            Outro
                                        </option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="message">Mensagem *</label>
                                    <textarea id="message" name="message" required rows="6" 
                                              placeholder="Descreva sua mensagem detalhadamente..."><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
                                </div>

                                <div class="form-group checkbox-group">
                                    <input type="checkbox" id="privacy" name="privacy" required>
                                    <label for="privacy">
                                        Li e aceito a <a href="privacidade.php" target="_blank">Política de Privacidade</a> 
                                        e os <a href="termos.php" target="_blank">Termos de Uso</a>
                                    </label>
                                </div>

                                <button type="submit" class="btn-submit">
                                    📧 Enviar Mensagem
                                </button>
                            </form>
                        </div>
                    </div>

                    <aside class="contact-sidebar">
                        <!-- Ad Placeholder -->
                        <div class="ad-placeholder sidebar-ad">
                            <div class="ad-label">Publicidade</div>
                            <div class="ad-content">
                                <span>300x250</span>
                            </div>
                        </div>

                        <div class="contact-info">
                            <h3>📞 Informações de Contacto</h3>
                            
                            <div class="contact-item">
                                <div class="contact-icon">📧</div>
                                <div class="contact-details">
                                    <strong>E-mail</strong>
                                    <p>contacto@mundial2026.com</p>
                                </div>
                            </div>

                            <div class="contact-item">
                                <div class="contact-icon">🌐</div>
                                <div class="contact-details">
                                    <strong>Website</strong>
                                    <p>www.mundial2026.com</p>
                                </div>
                            </div>

                            <div class="contact-item">
                                <div class="contact-icon">📱</div>
                                <div class="contact-details">
                                    <strong>Redes Sociais</strong>
                                    <p>
                                        <a href="#">Twitter</a><br>
                                        <a href="#">Facebook</a><br>
                                        <a href="#">Instagram</a>
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="faq-section">
                            <h3>❓ Perguntas Frequentes</h3>
                            
                            <div class="faq-item">
                                <h4>Como acompanhar os jogos ao vivo?</h4>
                                <p>Basta acessar nossa página inicial ou a página de calendário para ver todos os jogos em tempo real.</p>
                            </div>

                            <div class="faq-item">
                                <h4>As informações são atualizadas em tempo real?</h4>
                                <p>Sim! Nossos dados são atualizados automaticamente a cada 30 segundos durante os jogos.</p>
                            </div>

                            <div class="faq-item">
                                <h4>Posso usar as informações do site?</h4>
                                <p>As informações são para uso pessoal. Para uso comercial, entre em contacto conosco.</p>
                            </div>
                        </div>

                        <!-- Ad Placeholder -->
                        <div class="ad-placeholder sidebar-ad">
                            <div class="ad-label">Publicidade</div>
                            <div class="ad-content">
                                <span>300x600</span>
                            </div>
                        </div>
                    </aside>
                </div>
            </div>
        </section>

        <!-- Office Hours Section -->
        <section class="office-hours-section">
            <div class="container">
                <div class="office-hours-content">
                    <h2>🕐 Horário de Atendimento</h2>
                    <div class="hours-grid">
                        <div class="hours-item">
                            <h3>Segunda a Sexta</h3>
                            <p>09:00 - 18:00 (UTC-3)</p>
                        </div>
                        <div class="hours-item">
                            <h3>Sábado</h3>
                            <p>10:00 - 16:00 (UTC-3)</p>
                        </div>
                        <div class="hours-item">
                            <h3>Domingo e Feriados</h3>
                            <p>12:00 - 16:00 (UTC-3)</p>
                        </div>
                        <div class="hours-item">
                            <h3>Dias de Jogo</h3>
                            <p>Atendimento especial durante jogos importantes</p>
                        </div>
                    </div>
                    
                    <div class="response-time">
                        <h3>⏱️ Tempo de Resposta</h3>
                        <ul>
                            <li><strong>E-mails:</strong> Até 24 horas úteis</li>
                            <li><strong>Dúvidas gerais:</strong> Até 12 horas</li>
                            <li><strong>Problemas técnicos:</strong> Até 6 horas</li>
                            <li><strong>Urgências:</strong> Imediato durante jogos</li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h4>Mundial 2026</h4>
                    <p>Acompanhe tudo sobre a Copa do Mundo FIFA 2026 nos Estados Unidos, Canadá e México.</p>
                </div>
                <div class="footer-section">
                    <h4>Links Úteis</h4>
                    <ul>
                        <li><a href="index.php">Início</a></li>
                        <li><a href="sobre.php">Sobre</a></li>
                        <li><a href="contacto.php">Contacto</a></li>
                        <li><a href="privacidade.php">Privacidade</a></li>
                        <li><a href="termos.php">Termos de Uso</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Redes Sociais</h4>
                    <div class="social-links">
                        <a href="#">Twitter</a>
                        <a href="#">Facebook</a>
                        <a href="#">Instagram</a>
                    </div>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2026 Mundial 2026. Todos os direitos reservados.</p>
            </div>
        </div>
    </footer>

    <!-- JavaScript -->
    <script src="frontend/js/main.js"></script>
    <script>
        // Validação do formulário
        document.getElementById('contactForm').addEventListener('submit', function(e) {
            const name = document.getElementById('name').value.trim();
            const email = document.getElementById('email').value.trim();
            const subject = document.getElementById('subject').value;
            const message = document.getElementById('message').value.trim();
            const privacy = document.getElementById('privacy').checked;

            if (!name || !email || !subject || !message || !privacy) {
                e.preventDefault();
                alert('Por favor, preencha todos os campos obrigatórios.');
                return false;
            }

            if (!email.match(/^[^\s@]+@[^\s@]+\.[^\s@]+$/)) {
                e.preventDefault();
                alert('Por favor, insira um endereço de e-mail válido.');
                return false;
            }

            if (message.length < 10) {
                e.preventDefault();
                alert('Por favor, escreva uma mensagem mais detalhada (mínimo 10 caracteres).');
                return false;
            }
        });

        // Contador de caracteres
        const messageTextarea = document.getElementById('message');
        const charCount = document.createElement('small');
        charCount.style.marginTop = '5px';
        charCount.style.display = 'block';
        charCount.style.color = '#666';
        
        messageTextarea.parentNode.appendChild(charCount);
        
        messageTextarea.addEventListener('input', function() {
            const remaining = 1000 - this.value.length;
            charCount.textContent = `${this.value.length}/1000 caracteres`;
            
            if (remaining < 100) {
                charCount.style.color = '#f44336';
            } else if (remaining < 200) {
                charCount.style.color = '#ff9800';
            } else {
                charCount.style.color = '#666';
            }
        });
    </script>
</body>
</html>
