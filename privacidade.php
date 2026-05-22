<?php
/**
 * Página de Política de Privacidade - Mundial 2026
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
$pageType = 'privacy';
$metaTags = $seoManager->renderMetaTags($pageType);
$schema = $seoManager->renderSchema($pageType);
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
                <h1>🔒 Política de Privacidade</h1>
                <p>Última atualização: <?php echo date('d/m/Y'); ?></p>
            </div>
        </section>

        <!-- Privacy Content -->
        <section class="privacy-section">
            <div class="container">
                <div class="privacy-content">
                    <div class="privacy-main">
                        <div class="privacy-intro">
                            <h2>📋 Introdução</h2>
                            <p>
                                Bem-vindo ao Mundial 2026! Esta Política de Privacidade descreve como coletamos, usamos, 
                                protegemos e compartilhamos suas informações quando você visita nosso site e utiliza nossos serviços. 
                                Estamos comprometidos em proteger sua privacidade e garantir a segurança de seus dados pessoais.
                            </p>
                        </div>

                        <div class="privacy-section">
                            <h3>🔍 Informações que Coletamos</h3>
                            
                            <h4>1. Informações Coletadas Automaticamente</h4>
                            <p>Quando você acessa nosso site, coletamos automaticamente:</p>
                            <ul>
                                <li>Endereço IP e informações de localização aproximada</li>
                                <li>Tipo de navegador e sistema operacional</li>
                                <li>Páginas visitadas e tempo de navegação</li>
                                <li>Links clicados e interações com o site</li>
                                <li>Informações do dispositivo e resolução de tela</li>
                            </ul>

                            <h4>2. Informações Fornecidas Voluntariamente</h4>
                            <p>Quando você nos contacta ou se cadastra, podemos coletar:</p>
                            <ul>
                                <li>Nome e endereço de e-mail</li>
                                <li>Mensagens e comentários enviados</li>
                                <li>Preferências e interesses declarados</li>
                                <li>Informações de perfil (quando aplicável)</li>
                            </ul>

                            <h4>3. Cookies e Tecnologias Similares</h4>
                            <p>Utilizamos cookies para:</p>
                            <ul>
                                <li>Manter suas preferências de navegação</li>
                                <li>Analizar o tráfego do site</li>
                                <li>Personalizar conteúdo e anúncios</li>
                                <li>Melhorar a experiência do usuário</li>
                            </ul>
                        </div>

                        <div class="privacy-section">
                            <h3>🎯 Como Usamos Suas Informações</h3>
                            
                            <p>Utilizamos suas informações para:</p>
                            <ul>
                                <li><strong>Fornecer e manter nossos serviços:</strong> Para entregar conteúdo sobre a Copa do Mundo 2026</li>
                                <li><strong>Melhorar o site:</strong> Analisar padrões de uso e otimizar a experiência</li>
                                <li><strong>Comunicação:</strong> Responder a suas dúvidas e enviar atualizações relevantes</li>
                                <li><strong>Personalização:</strong> Adaptar conteúdo baseado em seus interesses</li>
                                <li><strong>Análise:</strong> Gerar estatísticas agregadas e anonimizadas</li>
                                <li><strong>Segurança:</strong> Detectar e prevenir atividades fraudulentas</li>
                                <li><strong>Cumprimento legal:</strong> Atender a obrigações legais e regulatórias</li>
                            </ul>
                        </div>

                        <div class="privacy-section">
                            <h3>🔄 Compartilhamento de Informações</h3>
                            
                            <h4>1. Não Vendemos Suas Informações</h4>
                            <p>
                                Nunca vendemos, alugamos ou comercializamos suas informações pessoais com terceiros 
                                para fins de marketing sem seu consentimento explícito.
                            </p>

                            <h4>2. Compartilhamento Limitado</h4>
                            <p>Podemos compartilhar informações apenas nas seguintes circunstâncias:</p>
                            <ul>
                                <li><strong>Fornecedores de serviços:</strong> Empresas que nos ajudam a operar o site</li>
                                <li><strong>Parceiros de conteúdo:</strong> Organizações que fornecem dados sobre o torneio</li>
                                <li><strong>Requisitos legais:</strong> Quando exigido por lei ou ordem judicial</li>
                                <li><strong>Proteção de direitos:</strong> Para proteger nossos direitos e segurança</li>
                                <li><strong>Transferência de negócio:</strong> Em caso de fusão, aquisição ou venda</li>
                            </ul>
                        </div>

                        <div class="privacy-section">
                            <h3>🔐 Segurança dos Dados</h3>
                            
                            <p>Implementamos medidas robustas para proteger suas informações:</p>
                            <ul>
                                <li><strong>Criptografia:</strong> Dados transmitidos usando HTTPS</li>
                                <li><strong>Acesso restrito:</strong> Apenas pessoal autorizado pode acessar dados</li>
                                <li><strong>Monitoramento:</strong> Sistemas de detecção de intrusão</li>
                                <li><strong>Atualizações:</strong> Software e sistemas sempre atualizados</li>
                                <li><strong>Backups:</strong> Cópias de segurança regulares</li>
                            </ul>

                            <p>No entanto, nenhum sistema é 100% seguro. Não podemos garantir segurança absoluta, 
                            mas nos comprometemos a manter as melhores práticas do mercado.</p>
                        </div>

                        <div class="privacy-section">
                            <h3>🍪 Cookies e Tecnologias de Rastreamento</h3>
                            
                            <h4>1. Tipos de Cookies</h4>
                            <ul>
                                <li><strong>Essenciais:</strong> Necessários para o funcionamento básico do site</li>
                                <li><strong>Desempenho:</strong> Coletam informações sobre como o site é usado</li>
                                <li><strong>Funcionais:</strong> Lembram suas preferências e escolhas</li>
                                <li><strong>Publicidade:</strong> Usados para exibir anúncios relevantes</li>
                            </ul>

                            <h4>2. Gerenciamento de Cookies</h4>
                            <p>Você pode:</p>
                            <ul>
                                <li>Aceitar ou recusar cookies através das configurações do navegador</li>
                                <li>Configurar alertas quando cookies forem enviados</li>
                                <li>Desativar cookies específicos ou todos eles</li>
                                <li>Limpar cookies já armazenados</li>
                            </ul>

                            <p>Aviso: Desativar cookies pode afetar a funcionalidade do site.</p>
                        </div>

                        <div class="privacy-section">
                            <h3>🌍 Seus Direitos</h3>
                            
                            <p>Você tem o direito de:</p>
                            <ul>
                                <li><strong>Acesso:</strong> Saber quais informações temos sobre você</li>
                                <li><strong>Correção:</strong> Solicitar correção de informações incorretas</li>
                                <li><strong>Exclusão:</strong> Solicitar remoção de suas informações</li>
                                <li><strong>Portabilidade:</strong> Receber suas informações em formato estruturado</li>
                                <li><strong>Restrição:</strong> Limitar o processamento de seus dados</li>
                                <li><strong>Oposição:</strong> Discordar de certos usos de seus dados</li>
                            </ul>

                            <p>Para exercer esses direitos, entre em contacto conosco através do formulário de contacto.</p>
                        </div>

                        <div class="privacy-section">
                            <h3>👥 Menores de Idade</h3>
                            
                            <p>
                                Nosso site é direcionado a usuários maiores de 13 anos. Não coletamos intencionalmente 
                                informações de menores de 13 anos. Se descobrirmos que coletamos informações de 
                                alguém menor de 13 anos, tomaremos medidas para remover essas informações imediatamente.
                            </p>

                            <p>
                                Pais e responsáveis podem entrar em contacto conosco se suspeitarem que seus 
                                filhos forneceram informações ao nosso site.
                            </p>
                        </div>

                        <div class="privacy-section">
                            <h3>🌐 Transferências Internacionais</h3>
                            
                            <p>
                                Seus dados podem ser armazenados e processados em servidores localizados fora do seu país. 
                                Quando isso ocorrer, tomamos medidas para garantir que seus dados recebam o mesmo nível 
                                de proteção que teriam em seu país de origem.
                            </p>
                        </div>

                        <div class="privacy-section">
                            <h3>⏰ Retenção de Dados</h3>
                            
                            <p>
                                Mantemos suas informações apenas pelo tempo necessário para cumprir os propósitos 
                                para os quais foram coletadas, incluindo:
                            </p>
                            <ul>
                                <li>Período necessário para fornecer nossos serviços</li>
                                <li>Requisitos legais e regulatórios</li>
                                <li>Necessidades de resolução de disputas</li>
                                <li>Períodos de retenção obrigatórios por lei</li>
                            </ul>

                            <p>Após esse período, suas informações são seguramente excluídas ou anonimizadas.</p>
                        </div>

                        <div class="privacy-section">
                            <h3>📧 Comunicações de Marketing</h3>
                            
                            <p>
                                Com sua permissão, podemos enviar comunicações sobre:
                            </p>
                            <ul>
                                <li>Novidades sobre a Copa do Mundo 2026</li>
                                <li>Atualizações do site e novos recursos</li>
                                <li>Promoções e ofertas de parceiros</li>
                                <li>Conteúdo personalizado baseado em seus interesses</li>
                            </ul>

                            <p>Você pode cancelar o recebimento dessas comunicações a qualquer momento.</p>
                        </div>

                        <div class="privacy-section">
                            <h3>🔄 Alterações nesta Política</h3>
                            
                            <p>
                                Podemos atualizar esta Política de Privacidade periodicamente para refletir mudanças 
                                em nossas práticas, legislação aplicável ou nos serviços que oferecemos. 
                                Notificaremos sobre alterações significativas através:
                            </p>
                            <ul>
                                <li>Aviso destacado em nosso site</li>
                                <li>E-mail para usuários cadastrados</li>
                                <li>Notificação no próximo login</li>
                            </ul>

                            <p>Recomendamos revisar esta política regularmente.</p>
                        </div>

                        <div class="privacy-section">
                            <h3>📞 Contacto</h3>
                            
                            <p>
                                Para dúvidas, preocupações ou exercer seus direitos relacionados a esta 
                                Política de Privacidade, entre em contacto:
                            </p>
                            
                            <div class="contact-info">
                                <p><strong>E-mail:</strong> privacidade@mundial2026.com</p>
                                <p><strong>Formulário:</strong> <a href="contacto.php">Página de Contacto</a></p>
                                <p><strong>Tempo de resposta:</strong> Até 30 dias</p>
                            </div>
                        </div>
                    </div>

                    <aside class="privacy-sidebar">
                        <!-- Ad Placeholder -->
                        <div class="ad-placeholder sidebar-ad">
                            <div class="ad-label">Publicidade</div>
                            <div class="ad-content">
                                <span>300x250</span>
                            </div>
                        </div>

                        <div class="quick-links">
                            <h3>🔗 Links Rápidos</h3>
                            <ul>
                                <li><a href="#informacoes">Informações Coletadas</a></li>
                                <li><a href="#uso">Como Usamos</a></li>
                                <li><a href="#compartilhamento">Compartilhamento</a></li>
                                <li><a href="#seguranca">Segurança</a></li>
                                <li><a href="#cookies">Cookies</a></li>
                                <li><a href="#direitos">Seus Direitos</a></li>
                                <li><a href="#contacto">Contacto</a></li>
                            </ul>
                        </div>

                        <div class="privacy-tips">
                            <h3>💡 Dicas de Privacidade</h3>
                            <ul>
                                <li>Use senhas fortes e únicas</li>
                                <li>Não compartilhe suas credenciais</li>
                                <li>Mantenha seu navegador atualizado</li>
                                <li>Revise regularmente as configurações de privacidade</li>
                                <li>Desconecte-se após usar serviços compartilhados</li>
                            </ul>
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
        // Smooth scroll para links internos
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Destacar seção atual no scroll
        window.addEventListener('scroll', function() {
            const sections = document.querySelectorAll('.privacy-section');
            const links = document.querySelectorAll('.quick-links a');
            
            let current = '';
            sections.forEach(section => {
                const sectionTop = section.offsetTop;
                const sectionHeight = section.clientHeight;
                if (window.pageYOffset >= sectionTop - 100) {
                    current = section.getAttribute('id');
                }
            });

            links.forEach(link => {
                link.classList.remove('active');
                if (link.getAttribute('href') === '#' + current) {
                    link.classList.add('active');
                }
            });
        });
    </script>
</body>
</html>
