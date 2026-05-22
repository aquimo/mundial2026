<?php
/**
 * Página de Registro - Mundial 2026
 * Sistema público de usuários
 */

session_start();

// Se já estiver logado, redirecionar para a página principal
if (isset($_SESSION['user']['id'])) {
    header('Location: index.php');
    exit;
}

// Carregar classes necessárias
require_once __DIR__ . '/database/config.php';
require_once __DIR__ . '/backend/services/UserService.php';

// Inicializar UserService
$userService = new UserService();

// Processar registro
$message = '';
$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'nome' => $_POST['nome'] ?? '',
        'email' => $_POST['email'] ?? '',
        'username' => $_POST['username'] ?? '',
        'password' => $_POST['password'] ?? '',
        'password_confirm' => $_POST['password_confirm'] ?? '',
        'pais' => $_POST['pais'] ?? '',
        'idioma' => $_POST['idioma'] ?? 'pt',
        'notificacoes_ativas' => isset($_POST['notificacoes_ativas'])
    ];
    
    // Validar confirmação de senha
    if ($data['password'] !== $data['password_confirm']) {
        $error = 'As senhas não coincidem';
    } else {
        // Tentar registrar
        $result = $userService->register($data);
        
        if ($result['success']) {
            $message = $result['message'];
            $success = true;
        } else {
            $error = implode('<br>', array_values($result['errors']));
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro - Mundial 2026</title>
    <meta name="description" content="Cadastre-se para acompanhar a Copa do Mundo FIFA 2026">
    
    <!-- CSS -->
    <link rel="stylesheet" href="frontend/css/style.css">
    <style>
        .auth-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 2rem;
        }
        
        .auth-card {
            background: white;
            border-radius: 20px;
            padding: 3rem;
            box-shadow: 0 20px 60px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 450px;
            text-align: center;
        }
        
        .auth-logo {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        
        .auth-title {
            font-size: 1.8rem;
            color: #1e3c72;
            margin-bottom: 2rem;
            font-weight: bold;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
            text-align: left;
        }
        
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            color: #333;
            font-weight: 500;
        }
        
        .form-input {
            width: 100%;
            padding: 1rem;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s;
            box-sizing: border-box;
            background: white;
        }
        
        .form-input:focus {
            outline: none;
            border-color: #1e3c72;
            box-shadow: 0 0 0 3px rgba(30, 60, 114, 0.1);
        }
        
        select.form-input {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
            background-position: right 0.5rem center;
            background-repeat: no-repeat;
            background-size: 1.5em 1.5em;
            padding-right: 2.5rem;
        }
        
        select.form-input::-ms-expand {
            display: none;
        }
        
        optgroup {
            font-weight: bold;
            color: #1e3c72;
            background: #f8f9fa;
        }
        
        option {
            padding: 0.5rem;
            color: #333;
        }
        
        .form-help {
            font-size: 0.85rem;
            color: #666;
            margin-top: 0.3rem;
        }
        
        .btn-auth {
            width: 100%;
            padding: 1rem;
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.3s;
        }
        
        .btn-auth:hover {
            transform: translateY(-2px);
        }
        
        .auth-footer {
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #e9ecef;
        }
        
        .auth-link {
            color: #1e3c72;
            text-decoration: none;
            font-weight: 500;
        }
        
        .auth-link:hover {
            text-decoration: underline;
        }
        
        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            border: 1px solid #f5c6cb;
        }
        
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            border: 1px solid #c3e6cb;
        }
        
        .password-strength {
            margin-top: 0.5rem;
            font-size: 0.85rem;
        }
        
        .strength-weak { color: #dc3545; }
        .strength-medium { color: #ffc107; }
        .strength-strong { color: #28a745; }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-logo">🏆</div>
            <h1 class="auth-title">Criar Conta</h1>
            
            <div id="message"></div>
            
            <form id="registerForm">
                <div class="form-group">
                    <label class="form-label" for="username">Nome de Usuário</label>
                    <input type="text" id="username" class="form-input" required minlength="3" maxlength="50">
                    <div class="form-help">Mínimo 3 caracteres</div>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="email">E-mail</label>
                    <input type="email" id="email" class="form-input" required>
                    <div class="form-help">Use um e-mail válido</div>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="country">País</label>
                    <select id="country" class="form-input" required>
                        <option value="">Selecione seu país</option>
                        <optgroup label="🌍 CPLP - Comunidade dos Países de Língua Portuguesa">
                            <option value="BR">🇧🇷 Brasil</option>
                            <option value="PT">🇵🇹 Portugal</option>
                            <option value="AO">🇦🇴 Angola</option>
                            <option value="MZ">🇲🇿 Moçambique</option>
                            <option value="GW">🇬🇼 Guiné-Bissau</option>
                            <option value="CV">🇨🇻 Cabo Verde</option>
                            <option value="ST">🇸🇹 São Tomé e Príncipe</option>
                            <option value="TL">🇹🇱 Timor-Leste</option>
                            <option value="GQ">🇬🇶 Guiné Equatorial</option>
                        </optgroup>
                        <optgroup label="🌎 Outros Países">
                            <option value="US">🇺🇸 Estados Unidos</option>
                            <option value="MX">🇲🇽 México</option>
                            <option value="AR">🇦🇷 Argentina</option>
                            <option value="CL">🇨🇱 Chile</option>
                            <option value="CO">🇨🇴 Colômbia</option>
                            <option value="PE">🇵🇪 Peru</option>
                            <option value="UY">🇺🇾 Uruguai</option>
                            <option value="PY">🇵🇾 Paraguai</option>
                            <option value="BO">🇧🇴 Bolívia</option>
                            <option value="EC">🇪🇨 Equador</option>
                            <option value="VE">🇻🇪 Venezuela</option>
                            <option value="GY">🇬🇾 Guiana</option>
                            <option value="SR">🇸🇷 Suriname</option>
                            <option value="GF">🇬🇫 Guiana Francesa</option>
                            <option value="ES">🇪🇸 Espanha</option>
                            <option value="FR">🇫🇷 França</option>
                            <option value="IT">🇮🇹 Itália</option>
                            <option value="DE">🇩🇪 Alemanha</option>
                            <option value="UK">🇬🇧 Reino Unido</option>
                            <option value="NL">🇳🇱 Holanda</option>
                            <option value="BE">🇧🇪 Bélgica</option>
                            <option value="CH">🇨🇭 Suíça</option>
                            <option value="AT">🇦🇹 Áustria</option>
                            <option value="SE">🇸🇪 Suécia</option>
                            <option value="NO">🇳🇴 Noruega</option>
                            <option value="DK">🇩🇰 Dinamarca</option>
                            <option value="FI">🇫🇮 Finlândia</option>
                            <option value="RU">🇷🇺 Rússia</option>
                            <option value="CN">🇨🇳 China</option>
                            <option value="JP">🇯🇵 Japão</option>
                            <option value="KR">🇰🇷 Coreia do Sul</option>
                            <option value="IN">🇮🇳 Índia</option>
                            <option value="AU">🇦🇺 Austrália</option>
                            <option value="NZ">🇳🇿 Nova Zelândia</option>
                            <option value="ZA">🇿🇦 África do Sul</option>
                            <option value="EG">🇪🇬 Egito</option>
                            <option value="NG">🇳🇬 Nigéria</option>
                            <option value="GH">🇬🇭 Gana</option>
                            <option value="CM">🇨🇮 Camarões</option>
                            <option value="CI">🇨🇮 Costa do Marfim</option>
                            <option value="MA">🇲🇦 Marrocos</option>
                            <option value="TN">🇹🇳 Tunísia</option>
                            <option value="DZ">🇩🇿 Argélia</option>
                            <option value="CA">🇨🇦 Canadá</option>
                            <option value="JM">🇯🇲 Jamaica</option>
                            <option value="TT">🇹🇹 Trinidad e Tobago</option>
                            <option value="CR">🇨🇷 Costa Rica</option>
                            <option value="PA">🇵🇦 Panamá</option>
                            <option value="GT">🇬🇹 Guatemala</option>
                            <option value="SV">🇸🇻 El Salvador</option>
                            <option value="HN">🇭🇳 Honduras</option>
                            <option value="NI">🇳🇮 Nicarágua</option>
                        </optgroup>
                    </select>
                    <div class="form-help">Selecione seu país de origem</div>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="residenceCountry">País de Residência</label>
                    <select id="residenceCountry" class="form-input" required>
                        <option value="">Selecione seu país de residência</option>
                        <optgroup label="🌍 CPLP - Comunidade dos Países de Língua Portuguesa">
                            <option value="BR">🇧🇷 Brasil</option>
                            <option value="PT">🇵🇹 Portugal</option>
                            <option value="AO">🇦🇴 Angola</option>
                            <option value="MZ">🇲🇿 Moçambique</option>
                            <option value="GW">🇬🇼 Guiné-Bissau</option>
                            <option value="CV">🇨🇻 Cabo Verde</option>
                            <option value="ST">🇸🇹 São Tomé e Príncipe</option>
                            <option value="TL">🇹🇱 Timor-Leste</option>
                            <option value="GQ">🇬🇶 Guiné Equatorial</option>
                        </optgroup>
                        <optgroup label="🌎 Outros Países">
                            <option value="US">🇺🇸 Estados Unidos</option>
                            <option value="MX">🇲🇽 México</option>
                            <option value="AR">🇦🇷 Argentina</option>
                            <option value="CL">🇨🇱 Chile</option>
                            <option value="CO">🇨🇴 Colômbia</option>
                            <option value="PE">🇵🇪 Peru</option>
                            <option value="UY">🇺🇾 Uruguai</option>
                            <option value="PY">🇵🇾 Paraguai</option>
                            <option value="BO">🇧🇴 Bolívia</option>
                            <option value="EC">🇪🇨 Equador</option>
                            <option value="VE">🇻🇪 Venezuela</option>
                            <option value="GY">🇬🇾 Guiana</option>
                            <option value="SR">🇸🇷 Suriname</option>
                            <option value="GF">🇬🇫 Guiana Francesa</option>
                            <option value="ES">🇪🇸 Espanha</option>
                            <option value="FR">🇫🇷 França</option>
                            <option value="IT">🇮🇹 Itália</option>
                            <option value="DE">🇩🇪 Alemanha</option>
                            <option value="UK">🇬🇧 Reino Unido</option>
                            <option value="NL">🇳🇱 Holanda</option>
                            <option value="BE">🇧🇪 Bélgica</option>
                            <option value="CH">🇨🇭 Suíça</option>
                            <option value="AT">🇦🇹 Áustria</option>
                            <option value="SE">🇸🇪 Suécia</option>
                            <option value="NO">🇳🇴 Noruega</option>
                            <option value="DK">🇩🇰 Dinamarca</option>
                            <option value="FI">🇫🇮 Finlândia</option>
                            <option value="RU">🇷🇺 Rússia</option>
                            <option value="CN">🇨🇳 China</option>
                            <option value="JP">🇯🇵 Japão</option>
                            <option value="KR">🇰🇷 Coreia do Sul</option>
                            <option value="IN">🇮🇳 Índia</option>
                            <option value="AU">🇦🇺 Austrália</option>
                            <option value="NZ">🇳🇿 Nova Zelândia</option>
                            <option value="ZA">🇿🇦 África do Sul</option>
                            <option value="EG">🇪🇬 Egito</option>
                            <option value="NG">🇳🇬 Nigéria</option>
                            <option value="GH">🇬🇭 Gana</option>
                            <option value="CM">🇨🇮 Camarões</option>
                            <option value="CI">🇨🇮 Costa do Marfim</option>
                            <option value="MA">🇲🇦 Marrocos</option>
                            <option value="TN">🇹🇳 Tunísia</option>
                            <option value="DZ">🇩🇿 Argélia</option>
                            <option value="CA">🇨🇦 Canadá</option>
                            <option value="JM">🇯🇲 Jamaica</option>
                            <option value="TT">🇹🇹 Trinidad e Tobago</option>
                            <option value="CR">🇨🇷 Costa Rica</option>
                            <option value="PA">🇵🇦 Panamá</option>
                            <option value="GT">🇬🇹 Guatemala</option>
                            <option value="SV">🇸🇻 El Salvador</option>
                            <option value="HN">🇭🇳 Honduras</option>
                            <option value="NI">🇳🇮 Nicarágua</option>
                        </optgroup>
                    </select>
                    <div class="form-help">Selecione onde você reside atualmente</div>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="favoriteTeam">Equipe Favorita</label>
                    <select id="favoriteTeam" class="form-input" required>
                        <option value="">Selecione sua equipe favorita</option>
                        <optgroup label="🌎 América do Sul (CONMEBOL)">
                            <option value="BR">🇧🇷 Brasil</option>
                            <option value="AR">🇦🇷 Argentina</option>
                            <option value="UR">🇺🇾 Uruguai</option>
                            <option value="CL">🇨🇱 Chile</option>
                            <option value="CO">🇨🇴 Colômbia</option>
                            <option value="PE">🇵🇪 Peru</option>
                            <option value="PY">🇵🇾 Paraguai</option>
                            <option value="BO">🇧🇴 Bolívia</option>
                            <option value="EC">🇪🇨 Equador</option>
                            <option value="VE">🇻🇪 Venezuela</option>
                        </optgroup>
                        <optgroup label="🌎 América do Norte e Central (CONCACAF)">
                            <option value="US">🇺🇸 Estados Unidos</option>
                            <option value="MX">🇲🇽 México</option>
                            <option value="CA">🇨🇦 Canadá</option>
                            <option value="CR">🇨🇷 Costa Rica</option>
                            <option value="PA">🇵🇦 Panamá</option>
                        </optgroup>
                        <optgroup label="🌍 Europa (UEFA)">
                            <option value="DE">�� Alemanha</option>
                            <option value="FR">�� França</option>
                            <option value="ES">�� Espanha</option>
                            <option value="IT">�🇹 Itália</option>
                            <option value="UK">🏴󠁧󠁢󠁥󠁮󠁧󠁿 Inglaterra</option>
                            <option value="NL">🇳🇱 Holanda</option>
                            <option value="BE">�🇪 Bélgica</option>
                            <option value="PT">�� Portugal</option>
                            <option value="CH">�� Suíça</option>
                            <option value="AT">�🇹 Áustria</option>
                            <option value="SE">🇸🇪 Suécia</option>
                            <option value="DK">�🇰 Dinamarca</option>
                            <option value="NO">🇳� Noruega</option>
                            <option value="FI">🇫🇮 Finlândia</option>
                            <option value="CRO">�� Croácia</option>
                            <option value="POL">🇵� Polônia</option>
                            <option value="CZE">🇨� República Tcheca</option>
                            <option value="UKR">🇺🇦 Ucrânia</option>
                            <option value="RUS">�� Rússia</option>
                            <option value="ROU">�� Romênia</option>
                            <option value="SRB">�� Sérvia</option>
                            <option value="TUR">�� Turquia</option>
                            <option value="HUN">🇭� Hungria</option>
                            <option value="SVK">�� Eslováquia</option>
                            <option value="SVN">�� Eslovênia</option>
                            <option value="WAL">�󠁧󠁢󠁷󠁬󠁳󠁿 País de Gales</option>
                            <option value="SCO">�󠁧󠁢󠁳󠁣󠁴󠁿 Escócia</option>
                        </optgroup>
                        <optgroup label="🌍 África (CAF)">
                            <option value="ZA">🇿🇦 África do Sul</option>
                            <option value="NG">🇳🇬 Nigéria</option>
                            <option value="GH">🇬🇭 Gana</option>
                            <option value="CM">🇨🇮 Camarões</option>
                            <option value="CI">🇨🇮 Costa do Marfim</option>
                            <option value="MA">🇲🇦 Marrocos</option>
                            <option value="TN">🇹🇳 Tunísia</option>
                            <option value="DZ">🇩🇿 Argélia</option>
                            <option value="EG">🇪🇬 Egito</option>
                            <option value="SEN">🇸🇳 Senegal</option>
                            <option value="GUI">🇬🇳 Guiné</option>
                            <option value="MLI">🇲🇱 Mali</option>
                            <option value="GAB">🇬🇦 Gabão</option>
                            <option value="ANG">🇦🇴 Angola</option>
                            <option value="MOZ">🇲🇿 Moçambique</option>
                            <option value="TOG">🇹🇬 Togo</option>
                            <option value="NAM">🇳🇦 Namíbia</option>
                            <option value="ZAM">🇿🇲 Zâmbia</option>
                            <option value="EQG">🇬🇶 Guiné Equatorial</option>
                            <option value="MAD">🇲🇬 Madagascar</option>
                        </optgroup>
                        <optgroup label="🌏 Ásia (AFC)">
                            <option value="JP">🇯🇵 Japão</option>
                            <option value="KR">🇰🇷 Coreia do Sul</option>
                            <option value="CN">🇨🇳 China</option>
                            <option value="IR">🇮🇷 Irã</option>
                            <option value="SA">🇸🇦 Arábia Saudita</option>
                            <option value="AU">🇦🇺 Austrália</option>
                            <option value="NZ">🇳🇿 Nova Zelândia</option>
                            <option value="UAE">🇦🇪 Emirados Árabes</option>
                            <option value="QAT">🇶🇦 Catar</option>
                            <option value="UZB">🇺🇿 Uzbequistão</option>
                            <option value="IRQ">🇮🇶 Iraque</option>
                            <option value="JOR">🇯🇴 Jordânia</option>
                            <option value="KSA">🇸🇦 Arábia Saudita</option>
                            <option value="PAL">🇵🇸 Palestina</option>
                            <option value="SYR">🇸🇾 Síria</option>
                            <option value="IND">🇮🇳 Índia</option>
                            <option value="THA">🇹🇭 Tailândia</option>
                            <option value="MAS">�� Malásia</option>
                            <option value="IDN">🇮🇩 Indonésia</option>
                            <option value="PHI">🇵🇭 Filipinas</option>
                            <option value="VIE">�� Vietnã</option>
                            <option value="LEB">🇱🇧 Líbano</option>
                        </optgroup>
                    </select>
                    <div class="form-help">Selecione sua seleção favorita</div>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="password">Senha</label>
                    <input type="password" id="password" class="form-input" required minlength="6">
                    <div class="form-help">Mínimo 6 caracteres</div>
                    <div id="passwordStrength" class="password-strength"></div>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="confirmPassword">Confirmar Senha</label>
                    <input type="password" id="confirmPassword" class="form-input" required>
                    <div class="form-help">Digite a senha novamente</div>
                </div>
                
                <button type="submit" class="btn-auth">Cadastrar</button>
            </form>
            
            <div class="auth-footer">
                <p>Já tem uma conta? <a href="login.php" class="auth-link">Faça login</a></p>
                <p style="margin-top: 1rem;">
                    <a href="index.php" class="auth-link">← Voltar para o site</a>
                </p>
                <p style="margin-top: 0.5rem;">
                    <a href="noticias.php" class="auth-link">📰 Ver notícias</a>
                </p>
                    <p style="margin-top: 0.5rem;">
                        <a href="jogos.php" class="auth-link">⚽ Ver jogos</a>
                    </p>
            </div>
        </div>
    </div>

    <script>
        // Verificar força da senha
        document.getElementById('password').addEventListener('input', (e) => {
            const password = e.target.value;
            const strengthDiv = document.getElementById('passwordStrength');
            
            if (password.length < 6) {
                strengthDiv.textContent = 'Senha fraca';
                strengthDiv.className = 'password-strength strength-weak';
            } else if (password.length < 10 || !/[A-Z]/.test(password) || !/[0-9]/.test(password)) {
                strengthDiv.textContent = 'Senha média';
                strengthDiv.className = 'password-strength strength-medium';
            } else {
                strengthDiv.textContent = 'Senha forte';
                strengthDiv.className = 'password-strength strength-strong';
            }
        });

        document.getElementById('registerForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const username = document.getElementById('username').value;
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            const country = document.getElementById('country').value;
            const residenceCountry = document.getElementById('residenceCountry').value;
            const favoriteTeam = document.getElementById('favoriteTeam').value;
            const messageDiv = document.getElementById('message');
            
            // Validar campos obrigatórios
            if (!country || !residenceCountry || !favoriteTeam) {
                messageDiv.innerHTML = '<div class="error-message">Por favor, preencha todos os campos obrigatórios</div>';
                return;
            }
            
            // Validar senhas
            if (password !== confirmPassword) {
                messageDiv.innerHTML = '<div class="error-message">As senhas não coincidem</div>';
                return;
            }
            
            // Desabilitar botão
            const submitBtn = e.target.querySelector('button[type="submit"]');
            submitBtn.disabled = true;
            submitBtn.textContent = 'Cadastrando...';
            
            try {
                const response = await fetch('/api/auth/register', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ 
                        username, 
                        email, 
                        password, 
                        country, 
                        residenceCountry, 
                        favoriteTeam 
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    messageDiv.innerHTML = `<div class="success-message">${data.message}</div>`;
                    
                    // Redirecionar após 1 segundo
                    setTimeout(() => {
                        window.location.href = 'index.php';
                    }, 1000);
                } else {
                    messageDiv.innerHTML = `<div class="error-message">${data.message}</div>`;
                }
            } catch (error) {
                messageDiv.innerHTML = '<div class="error-message">Erro de conexão. Tente novamente.</div>';
            } finally {
                // Reabilitar botão
                submitBtn.disabled = false;
                submitBtn.textContent = 'Cadastrar';
            }
        });
    </script>
</body>
</html>
