<?php
/**
 * Página de Termos de Uso - Mundial 2026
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
$pageType = 'terms';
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
                <h1>📋 Termos de Uso</h1>
                <p>Última atualização: <?php echo date('d/m/Y'); ?></p>
            </div>
        </section>

        <!-- Terms Content -->
        <section class="terms-section">
            <div class="container">
                <div class="terms-content">
                    <div class="terms-main">
                        <div class="terms-intro">
                            <h2>📖 Introdução e Aceitação</h2>
                            <p>
                                Bem-vindo ao Mundial 2026! Estes Termos de Uso ("Termos") regem seu acesso e uso 
                                do nosso site e serviços relacionados. Ao acessar ou usar nosso site, você concorda 
                                expressamente com estes Termos. Se não concordar com estes Termos, não use nosso site.
                            </p>
                            <p>
                                Estes Termos se aplicam a todos os usuários, incluindo visitantes, cadastrados 
                                e aqueles que contribuem com conteúdo. Recomendamos ler atentamente todos os termos.
                            </p>
                        </div>

                        <div class="terms-section">
                            <h3>🏆 Descrição dos Serviços</h3>
                            
                            <p>O Mundial 2026 oferece:</p>
                            <ul>
                                <li><strong>Informações sobre a Copa do Mundo 2026:</strong> Jogos, resultados, classificações</li>
                                <li><strong>Atualizações em tempo real:</strong> Estatísticas e lances durante os jogos</li>
                                <li><strong>Conteúdo editorial:</strong> Notícias, análises e artigos sobre o torneio</li>
                                <li><strong>Dados históricos:</strong> Informações sobre seleções, jogadores e estádios</li>
                                <li><strong>Recursos interativos:</strong> Calendário, filtros e busca personalizada</li>
                            </ul>

                            <p>
                                Reservamo-nos o direito de modificar, suspender ou descontinuar qualquer parte 
                                dos serviços a qualquer momento, sem aviso prévio.
                            </p>
                        </div>

                        <div class="terms-section">
                            <h3>👤 Obrigações do Usuário</h3>
                            
                            <h4>1. Uso Aceitável</h4>
                            <p>Você concorda em:</p>
                            <ul>
                                <li>Usar o site apenas para fins legais e autorizados</li>
                                <li>Respeitar os direitos de outros usuários e terceiros</li>
                                <li>Fornecer informações verdadeiras e atualizadas</li>
                                <li>Manter suas credenciais de acesso seguras</li>
                                <li>Reportar problemas ou erros encontrados</li>
                            </ul>

                            <h4>2. Comportamento Proibido</h4>
                            <p>Você não pode:</p>
                            <ul>
                                <li>Violar qualquer lei aplicável local, nacional ou internacional</li>
                                <li>Infringir direitos de propriedade intelectual</li>
                                <li>Publicar conteúdo ofensivo, difamatório ou ilegal</li>
                                <li>Tentar obter acesso não autorizado a nossos sistemas</li>
                                <li>Interferir ou sobrecarregar nossos servidores</li>
                                <li>Coletar informações de outros usuários sem consentimento</li>
                                <li>Usar o site para fins comerciais não autorizados</li>
                                <li>Distribuir malware, vírus ou código malicioso</li>
                            </ul>
                        </div>

                        <div class="terms-section">
                            <h3>📝 Conteúdo do Usuário</h3>
                            
                            <h4>1. Direitos sobre Conteúdo</h4>
                            <p>
                                Você mantém os direitos sobre qualquer conteúdo que enviar ou postar em nosso site. 
                                Ao postar conteúdo, você nos concede uma licença mundial, não exclusiva, 
                                isenta de royalties para usar, reproduzir, modificar e distribuir seu conteúdo.
                            </p>

                            <h4>2. Responsabilidade pelo Conteúdo</h4>
                            <p>
                                Você é o único responsável pelo conteúdo que posta. Não endossamos e não 
                                somos responsáveis por opiniões, avaliações ou recomendações de usuários.
                            </p>

                            <h4>3. Conteúdo Inapropriado</h4>
                            <p>
                                Reservamo-nos o direito de remover qualquer conteúdo que consideremos 
                                inapropriado, incluindo mas não limitado a:
                            </p>
                            <ul>
                                <li>Conteúdo ilegal ou que viole direitos de terceiros</li>
                                <li>Discurso de ódio, discriminação ou assédio</li>
                                <li>Spam, publicidade não autorizada ou conteúdo enganoso</li>
                                <li>Informações falsas ou difamatórias</li>
                                <li>Conteúdo sexualmente explícito ou violento</li>
                            </ul>
                        </div>

                        <div class="terms-section">
                            <h3>🔒 Privacidade e Proteção de Dados</h3>
                            
                            <p>
                                Sua privacidade é importante para nós. O tratamento de seus dados pessoais 
                                está descrito em nossa <a href="privacidade.php">Política de Privacidade</a>, 
                                que faz parte integrante destes Termos.
                            </p>

                            <p>
                                Ao usar nossos serviços, você concorda com a coleta, uso e compartilhamento 
                                de suas informações conforme descrito em nossa Política de Privacidade.
                            </p>
                        </div>

                        <div class="terms-section">
                            <h3>📊 Propriedade Intelectual</h3>
                            
                            <h4>1. Nossos Direitos</h4>
                            <p>
                                Todo o conteúdo do Mundial 2026, incluindo mas não limitado a textos, 
                                imagens, logos, gráficos, design, código e funcionalidades, é protegido 
                                por direitos autorais, marcas registradas e outras leis de propriedade intelectual.
                            </p>

                            <h4>2. Uso Permitido</h4>
                            <p>Você pode:</p>
                            <ul>
                                <li>Acessar e usar nosso site para uso pessoal e não comercial</li>
                                <li>Compartilhar links para nossas páginas</li>
                                <li>Citar pequenos trechos com atribuição adequada</li>
                                <li>Baixar conteúdo para uso offline pessoal</li>
                            </ul>

                            <h4>3. Uso Proibido</h4>
                            <p>Você não pode:</p>
                            <ul>
                                <li>Copiar, reproduzir ou distribuir nosso conteúdo sem autorização</li>
                                <li>Usar nossos logos ou marcas registradas</li>
                                <li>Extrair dados em massa ou criar bancos de dados</li>
                                <li>Usar nosso conteúdo para fins comerciais sem permissão</li>
                                <li>Modificar ou criar trabalhos derivados</li>
                            </ul>
                        </div>

                        <div class="terms-section">
                            <h3>🔗 Links de Terceiros</h3>
                            
                            <p>
                                Nosso site pode conter links para sites de terceiros, incluindo parceiros, 
                                patrocinadores e fontes de notícias. Não somos responsáveis pelo conteúdo, 
                                práticas de privacidade ou políticas desses sites.
                            </p>

                            <p>
                                O acesso a sites de terceiros é por sua conta e risco. Recomendamos 
                                ler os termos de uso e políticas de privacidade desses sites antes de usá-los.
                            </p>
                        </div>

                        <div class="terms-section">
                            <h3>⚠️ Limitação de Responsabilidade</h3>
                            
                            <h4>1. Disponibilidade do Serviço</h4>
                            <p>
                                Nosso site é fornecido "como está" e "quando disponível". Não garantimos 
                                disponibilidade ininterrupta ou livre de erros. Podemos suspender temporariamente 
                                o serviço para manutenção, atualizações ou outras razões técnicas.
                            </p>

                            <h4>2. Exclusão de Garantias</h4>
                            <p>
                                Na máxima extensão permitida por lei, excluímos todas as garantias, 
                                expressas ou implícitas, incluindo mas não limitado a:
                            </p>
                            <ul>
                                <li>Acurácia ou confiabilidade das informações</li>
                                <li>Compatibilidade com seu dispositivo ou navegador</li>
                                <li>Ausência de vírus ou outros componentes prejudiciais</li>
                                <li>Qualidade ou adequação para um propósito específico</li>
                            </ul>

                            <h4>3. Limitação de Danos</h4>
                            <p>
                                Em nenhuma circunstância seremos responsáveis por danos indiretos, 
                                incidentais, especiais ou consequenciais, incluindo perda de lucros, 
                                dados ou oportunidades, resultantes do uso ou incapacidade de usar nosso site.
                            </p>
                        </div>

                        <div class="terms-section">
                            <h3>🔄 Indenização</h3>
                            
                            <p>
                                Você concorda em indenizar e manter o Mundial 2026 e seus diretores, 
                                funcionários e agentes isentos de qualquer reivindicação, perda, dano, 
                                despesa ou custo (incluindo honorários advocatícios) decorrentes de:
                            </p>
                            <ul>
                                <li>Seu uso do site</li>
                                <li>Violação destes Termos</li>
                                <li>Violação de direitos de terceiros</li>
                                <li>Conteúdo que você postar ou compartilhar</li>
                            </ul>
                        </div>

                        <div class="terms-section">
                            <h3>🛡️ Segurança</h3>
                            
                            <p>
                                Implementamos medidas razoáveis para proteger a segurança do site e seus dados. 
                                No entanto, a segurança na internet não pode ser garantida 100%. Você é 
                                responsável por:
                            </p>
                            <ul>
                                <li>Manter seu dispositivo e navegador seguros</li>
                                <li>Proteger suas senhas e informações de acesso</li>
                                <li>Reportar imediatamente qualquer atividade suspeita</li>
                                <li>Não compartilhar suas credenciais com terceiros</li>
                            </ul>
                        </div>

                        <div class="terms-section">
                            <h3>📅 Duração e Término</h3>
                            
                            <h4>1. Duração</h4>
                            <p>
                                Estes Termos permanecem em vigor enquanto você usa nosso site. O acesso 
                                contínuo ao site constitui aceitação contínua destes Termos.
                            </p>

                            <h4>2. Término por Você</h4>
                            <p>
                                Você pode parar de usar nosso site a qualquer momento. Se tiver uma conta, 
                                pode solicitar seu encerramento através do nosso formulário de contacto.
                            </p>

                            <h4>3. Término por Nós</h4>
                            <p>
                                Podemos suspender ou encerrar seu acesso ao site a qualquer momento, 
                                especialmente se:
                            </p>
                            <ul>
                                <li>Você violar estes Termos</li>
                                <li>Seu comportamento prejudicar outros usuários ou o site</li>
                                <li>Exigência legal ou regulatória</li>
                                <li>Razões de segurança ou proteção do site</li>
                            </ul>
                        </div>

                        <div class="terms-section">
                            <h3>⚖️ Lei Aplicável e Jurisdição</h3>
                            
                            <p>
                                Estes Termos são regidos pelas leis do Brasil, sem consideração a conflitos 
                                de princípios legais. Qualquer disputa decorrente destes Termos será 
                                resolvida nos tribunais competentes do Brasil.
                            </p>

                            <p>
                                Se alguma disposição destes Termos for considerada inexequível, as 
                                disposições restantes permanecerão em pleno vigor e efeito.
                            </p>
                        </div>

                        <div class="terms-section">
                            <h3>📧 Comunicações</h3>
                            
                            <p>
                                Todas as comunicações relacionadas a estes Termos devem ser feitas por 
                                escrito através dos canais oficiais indicados em nossa página de contacto. 
                                Consideramo-nos recebidas as comunicações no momento do envio.
                            </p>

                            <p>
                                Podemos enviar comunicações eletrônicas relacionadas aos nossos serviços, 
                                incluindo atualizações destes Termos, avisos de manutenção e informações 
                                relevantes sobre a Copa do Mundo 2026.
                            </p>
                        </div>

                        <div class="terms-section">
                            <h3>🔄 Alterações dos Termos</h3>
                            
                            <p>
                                Reservamo-nos o direito de modificar estes Termos a qualquer momento. 
                                Alterações significativas serão comunicadas através:
                            </p>
                            <ul>
                                <li>Aviso destacado em nosso site</li>
                                <li>E-mail para usuários cadastrados</li>
                                <li>Notificação no próximo acesso ao site</li>
                            </ul>

                            <p>
                                O uso continuado do site após alterações constitui aceitação dos novos Termos. 
                                Recomendamos revisar estes Termos regularmente.
                            </p>
                        </div>

                        <div class="terms-section">
                            <h3>📞 Contacto</h3>
                            
                            <p>
                                Para dúvidas, esclarecimentos ou reportar violações destes Termos, 
                                entre em contacto:
                            </p>
                            
                            <div class="contact-info">
                                <p><strong>E-mail:</strong> termos@mundial2026.com</p>
                                <p><strong>Formulário:</strong> <a href="contacto.php">Página de Contacto</a></p>
                                <p><strong>Tempo de resposta:</strong> Até 15 dias úteis</p>
                            </div>
                        </div>
                    </div>

                    <aside class="terms-sidebar">
                        <!-- Ad Placeholder -->
                        <div class="ad-placeholder sidebar-ad">
                            <div class="ad-label">Publicidade</div>
                            <div class="ad-content">
                                <span>300x250</span>
                            </div>
                        </div>

                        <div class="quick-links">
                            <h3>🔗 Navegação Rápida</h3>
                            <ul>
                                <li><a href="#aceitacao">Aceitação dos Termos</a></li>
                                <li><a href="#servicos">Descrição dos Serviços</a></li>
                                <li><a href="#obrigacoes">Obrigações do Usuário</a></li>
                                <li><a href="#conteudo">Conteúdo do Usuário</a></li>
                                <li><a href="#privacidade">Privacidade</a></li>
                                <li><a href="#propriedade">Propriedade Intelectual</a></li>
                                <li><a href="#responsabilidade">Limitação de Responsabilidade</a></li>
                                <li><a href="#alteracoes">Alterações dos Termos</a></li>
                            </ul>
                        </div>

                        <div class="terms-summary">
                            <h3>📋 Resumo dos Pontos Principais</h3>
                            <ul>
                                <li>✅ Uso pessoal e não comercial</li>
                                <li>📚 Respeito aos direitos autorais</li>
                                <li>🤝 Comportamento adequado e respeitoso</li>
                                <li>🔒 Proteção de dados pessoais</li>
                                <li>⚠️ Uso por sua conta e risco</li>
                                <li>📝 Conteúdo apropriado obrigatório</li>
                                <li>🔄 Termos podem ser atualizados</li>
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
            const sections = document.querySelectorAll('.terms-section');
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

        // Contador de leitura estimado
        function calculateReadingTime() {
            const content = document.querySelector('.terms-main');
            const text = content.textContent;
            const wordsPerMinute = 200;
            const words = text.trim().split(/\s+/).length;
            const minutes = Math.ceil(words / wordsPerMinute);
            
            const readingTime = document.createElement('div');
            readingTime.className = 'reading-time';
            readingTime.innerHTML = `⏱️ Tempo de leitura estimado: ${minutes} minutos`;
            
            const intro = document.querySelector('.terms-intro');
            intro.appendChild(readingTime);
        }

        // Executar quando a página carregar
        document.addEventListener('DOMContentLoaded', calculateReadingTime);
    </script>
</body>
</html>
