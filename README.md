# Mundial26

Plataforma web para cobertura da Copa do Mundo FIFA 2026, com foco em paises de lingua portuguesa e estrutura preparada para cobertura mundial.

O projeto combina funcionalidades de portal esportivo, placar ao vivo, paginas de selecoes, jogadores, estadios, noticias, classificacoes, dashboard administrativo, sistema publico de usuarios, favoritos, notificacoes e PWA.

## Estado Atual

O Mundial26 concluiu a **Etapa 9**, tornando-se uma plataforma interativa completa. O sistema agora conta com gestão de usuários, favoritos, notificações em tempo real, suporte multi-idioma e uma estrutura de PWA funcional.

APIs externas como API-Football, Football-Data.org e similares nao fazem mais parte da arquitetura principal. O sistema deve ser sustentavel, administravel internamente e independente de integracoes externas automaticas.

## 🏗️ Arquitetura Oficial

Fluxo oficial de dados:

```text
Frontend PHP / Admin
    ->
DataProvider
    ->
Repositories
    ->
MySQL
```

Fluxo de fallback:

```text
Frontend PHP / Admin
    ->
DataProvider
    ->
JsonProvider
    ->
arquivos JSON em /data
```

Regras arquiteturais importantes:

- MySQL e a fonte principal de dados.
- JSON deve permanecer apenas como fallback, compatibilidade ou base de importacao.
- O frontend nao deve acessar o banco diretamente.
- O frontend tambem nao deve depender de arquivos JSON como fonte principal.
- Nova logica deve seguir o fluxo `Frontend -> DataProvider -> Repositories -> MySQL`.
- Repositories concentram persistencia e consultas SQL.
- Services concentram logica de negocio quando a regra ultrapassa uma consulta simples.
- Controllers/API existem para rotas especificas, autenticacao, favoritos e admin, mas parte da aplicacao publica ainda usa paginas PHP diretamente com `DataProvider`.

## 🛠️ Tecnologias

- PHP 8+
- MySQL / MariaDB
- PDO
- HTML5
- CSS3
- JavaScript
- WAMP em ambiente local
- Service Worker / PWA
- Arquivos JSON como fallback
- **Segurança:** Argon2ID para senhas, CSRF Protection, Rate Limiting
- **i18n:** Sistema de tradução contextual (PT, EN, ES, FR)

Nao ha dependencias externas obrigatorias via Composer ou npm identificadas no estado atual do projeto.

## Requisitos

- Windows com WAMP, ou ambiente equivalente com Apache, PHP e MySQL.
- PHP 8.0 ou superior recomendado.
- MySQL 5.7+ ou MariaDB compativel.
- Extensoes PHP comuns habilitadas:
  - `pdo`
  - `pdo_mysql`
  - `json`
  - `mbstring`
  - `fileinfo`
  - `gd` para uploads, thumbnails e otimizacao de imagens quando usada
  - `zip` para rotinas de backup/arquivo quando usada

## Configuracao Local WAMP

Diretorio esperado em desenvolvimento:

```text
C:\wamp64\www\mundial2026
```

URL local esperada:

```text
http://localhost/mundial2026/
```

Painel administrativo:

```text
http://localhost/mundial2026/admin/
```

## Configuracao `.env`

Exemplo do estado atual:

```env
USE_DATABASE=true

DB_HOST=localhost
DB_NAME=mundial26
DB_USER=root
DB_PASS=

APP_ENV=development
APP_DEBUG=true

CACHE_ENABLED=false
```

Variaveis principais:

- `USE_DATABASE=true`: ativa MySQL como fonte principal.
- `USE_DATABASE=false`: usa JSON como fallback.
- `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`: credenciais MySQL.
- `APP_ENV`: ambiente da aplicacao.
- `APP_DEBUG`: modo debug.
- `CACHE_ENABLED`: controle geral de cache em configuracoes existentes.

## Banco de Dados MySQL

O banco principal atual e:

```text
mundial26
```

Scripts SQL disponiveis:

```text
database/mundial26.sql
database/mundial26_clean.sql
database/mundial26_fixed.sql
```

Tabelas principais previstas/implementadas:

- `groups`
- `teams`
- `players`
- `stadiums`
- `matches`
- `match_events`
- `match_stats`
- `group_standings`
- `news`
- `users`
- `favorites`
- `notifications`
- `ads`
- `system_logs`
- `user_sessions`

Comando de importacao exemplo no MySQL:

```bash
mysql -u root -p mundial26 < database/mundial26_fixed.sql
```

Em WAMP, tambem e possivel importar o SQL pelo phpMyAdmin.

## Estrutura do Projeto

```text
mundial2026/
├── admin/
│   ├── index.php
│   ├── login.php
│   ├── matches.php
│   ├── live-matches.php
│   ├── teams.php
│   ├── players.php
│   ├── news.php
│   ├── ads.php
│   ├── backup.php
│   ├── security.php
│   ├── logger.php
│   ├── upload-handler.php
│   └── assets/
├── backend/
│   ├── api/
│   ├── backup/
│   ├── cache/
│   ├── config/
│   ├── controllers/
│   ├── i18n/
│   ├── models/
│   ├── performance/
│   ├── providers/
│   ├── repositories/
│   └── services/
├── data/
│   ├── teams.json
│   ├── players.json
│   ├── matches.json
│   ├── groups.json
│   ├── stadiums.json
│   └── news.json
├── database/
│   ├── migrations/
│   ├── mundial26.sql
│   ├── mundial26_clean.sql
│   └── mundial26_fixed.sql
├── frontend/
│   ├── css/
│   └── js/
├── lang/
├── logs/
├── uploads/
├── backups/
├── index.php
├── jogos.php
├── match.php
├── noticias.php
├── times.php
├── grupos.php
├── calendario.php
├── busca.php
├── register.php
├── login.php
├── logout.php
├── profile.php
├── favorites.php
├── notifications.php
├── sitemap.php
├── robots.txt
├── manifest.json
└── sw.js
```

## Modulos Backend

### DataProvider

Arquivo central:

```text
backend/models/DataProvider.php
```

Responsabilidades:

- Decidir entre MySQL e JSON com base em `USE_DATABASE`.
- Expor metodos de leitura usados pelas paginas publicas e pelo admin.
- Centralizar dados de selecoes, jogadores, jogos, noticias, estadios, grupos, classificacoes, timeline e jogos ao vivo.
- Manter compatibilidade entre o formato historico JSON e a estrutura MySQL.

### Repositories

Diretorio:

```text
backend/repositories/
```

Repositories existentes:

- `BaseRepository`
- `TeamRepository`
- `PlayerRepository`
- `MatchRepository`
- `GroupRepository`
- `StadiumRepository`
- `NewsRepository`
- `UserRepository`
- `FavoriteRepository`
- `NotificationRepository`

Responsabilidade:

- Conexao e queries MySQL via PDO.
- CRUD e consultas especificas por entidade.
- Preservar a separacao entre acesso a dados e apresentacao.

### Services

Diretorio:

```text
backend/services/
```

Services existentes:

- `MatchService`
- `GroupService`
- `NewsService`
- `UserService`
- `FavoriteService`

Responsabilidade:

- Logica de negocio.
- Regras de usuarios, favoritos, status de jogos, classificacoes e noticias.

### Providers

Diretorio:

```text
backend/providers/
```

Provider existente:

- `JsonProvider`

Responsabilidade:

- Ler dados em `/data/*.json` quando `USE_DATABASE=false` ou para compatibilidade.

## Funcionalidades Implementadas

### Site Publico

- Homepage dinamica.
- Jogos de hoje.
- Jogos ao vivo.
- Pagina de detalhes de jogo.
- Timeline/eventos de jogo.
- Estatisticas de jogo.
- Paginas de calendario.
- Paginas de grupos/classificacao.
- Paginas de selecoes.
- Paginas de noticias.
- Busca.
- Paginas institucionais como sobre, contacto, termos e privacidade.

### Sistema de Jogos

- Status de jogo.
- Jogos agendados, ao vivo e finalizados.
- Eventos de timeline.
- Estatisticas.
- Classificacao por grupos.
- Calculo/simulacao por engines internas.

### Dashboard/Admin

- Login admin.
- Dashboard com estatisticas.
- CRUD/gestao de jogos.
- Gestao de jogos ao vivo.
- CRUD/gestao de selecoes.
- CRUD/gestao de jogadores.
- CRUD/gestao de noticias.
- Gestao de anuncios.
- Upload de imagens.
- Backup.
- Logs e sistema de seguranca admin.

### Usuarios, Favoritos e Notificacoes

- Registro publico.
- Login/logout publico.
- Perfil de usuario.
- Repositories e services para usuarios.
- Favoritos multi-tipo no modelo novo:
  - selecoes
  - jogos
  - noticias
  - jogadores
  - estadios
- Estrutura de notificacoes.
- Base para feed personalizado.

### SEO

- `robots.txt`
- `sitemap.php`
- Meta tags em paginas publicas.
- Open Graph em estrutura existente.
- `SEOManager` em `backend/models/SEOManager.php`.
- Schema.org em estrutura existente.

### PWA

- `manifest.json`
- `sw.js`
- Estrategias de cache no Service Worker.
- Preparacao para offline parcial.
- Preparacao para push notifications e background sync.

### Cache e Performance

- `backend/cache/CacheManager.php`
- `backend/performance/PerformanceOptimizer.php`
- Cache em arquivos preparado.
- Minificacao e headers de performance em estrutura existente.
- Service Worker com cache client-side.

No estado atual, `CACHE_ENABLED=false` no `.env`, entao cache server-side pode estar desativado por configuracao, apesar dos modulos existirem.

### Backup

- `backend/backup/BackupManager.php`
- `admin/backup.php`
- Suporte a backup de banco, JSON, uploads e logs em estrutura existente.
- Diretorio `backups/`.

### Seguranca

- Login admin.
- Sessoes.
- CSRF em telas admin.
- Headers de seguranca em `admin/security.php`.
- Sanitizacao e validacao.
- Prepared statements via PDO nos repositories.
- Password hashing.
- Rate limiting em estrutura admin.
- Logs.

## Sistema Hibrido

O sistema hibrido deve ser entendido como estrategia de compatibilidade, nao como prioridade igual entre fontes.

Prioridade atual:

```text
1. MySQL
2. JSON fallback
3. JSON importacao/compatibilidade
```

Nao e objetivo reconstruir dependencia de APIs externas para dados principais.

## Etapas Concluidas

Com base nos arquivos e modulos existentes, o projeto ja passou por:

- Estrutura inicial PHP/HTML/CSS/JS.
- Modelagem MySQL.
- Migracao conceitual JSON -> MySQL.
- Repositories por entidade.
- DataProvider hibrido.
- Paginas publicas dinamicas.
- Sistema de jogos, status, timeline e classificacoes.
- Dashboard/admin.
- Uploads.
- Backup/logs.
- SEO.
- PWA.
- Usuarios, favoritos e notificacoes em estrutura inicial/avancada.

## Etapa Atual

Etapa atual de trabalho:

```text
Estabilizacao arquitetural e consolidacao MySQL
```

Objetivos imediatos:

- Alinhar documentacao ao estado real.
- Confirmar MySQL como fonte principal.
- Remover referencias obsoletas a APIs externas como arquitetura principal.
- Identificar inconsistencias entre rotas, paginas, services, repositories e documentacao.
- Preparar a base para evolucoes futuras sem quebrar compatibilidade.

## Problemas Conhecidos Atualmente

Os pontos abaixo foram identificados por leitura estrutural e devem ser validados antes de mudancas funcionais:

- Documentos antigos ainda mencionam JSON como padrao ou APIs externas como obrigatorias.
- Alguns arquivos/links sao referenciados mas nao aparecem na arvore atual, como `team.php`, `player.php`, `stadium.php`, `favorites.php`, `notifications.php`, `settings.php` e algumas paginas esperadas no admin.
- Parte do JavaScript em `frontend/js/main.js` e `frontend/js/match-engine.js` ainda busca `/data/*.json` diretamente, o que conflita com a diretriz de MySQL como fonte principal.
- `backend/api/index.php` possui endpoints publicos de dados marcados como temporariamente desativados.
- Ha duas abordagens coexistindo para favoritos: controllers/API simples por time e services/repositories multi-tipo.
- `UserService` referencia `APP_URL`, mas essa constante nao parece carregada no bootstrap principal do servico.
- `UserService` usa chamadas como `findById`; e necessario confirmar compatibilidade com `UserRepository`/`BaseRepository`.
- `DataProvider::getGroups()` ainda usa leitura JSON direta, mesmo com `USE_DATABASE=true`.
- O manifesto PWA e o Service Worker mencionam rotas/assets que podem nao existir ainda.
- Algumas paginas publicas podem misturar formatos de campos historicos do JSON com campos vindos do MySQL, exigindo normalizacao cuidadosa.

## Proximos Passos Previstos

Prioridades tecnicas recomendadas:

1. Consolidar `DataProvider` para garantir retorno consistente entre MySQL e JSON.
2. Remover acesso direto do frontend aos arquivos JSON.
3. Reativar ou alinhar endpoints internos da API conforme a arquitetura MySQL.
4. Corrigir links para paginas inexistentes ou criar planejamento formal para elas.
5. Unificar a estrategia de usuarios/favoritos/notificacoes.
6. Revisar constantes globais e bootstrap de configuracao.
7. Validar schema MySQL contra repositories reais.
8. Criar uma matriz de telas existentes vs rotas vs arquivos.
9. Revisar PWA para apontar apenas para assets e rotas reais.
10. Atualizar `ARCHITECTURE.md` e documentos de etapas depois do README.

## Regras de Desenvolvimento

- Nao adicionar dependencia externa sem necessidade.
- Nao reintroduzir APIs externas como fonte principal.
- Nao acessar banco diretamente no frontend.
- Nao acessar JSON diretamente no frontend como fonte principal.
- Preservar compatibilidade com WAMP e hospedagem compartilhada.
- Priorizar performance, SEO, seguranca e estabilidade.
- Alteracoes de arquitetura devem respeitar o fluxo `Frontend -> DataProvider -> Repositories -> MySQL`.

## Resumo

O Mundial26 e uma plataforma PHP/MySQL avancada para cobertura do Mundial 2026. O estado atual deve ser tratado como uma aplicacao administravel internamente, com MySQL como fonte principal e JSON apenas como fallback/compatibilidade.

O foco imediato nao e adicionar grandes funcionalidades, mas estabilizar a base, alinhar os modulos existentes e preparar o projeto para crescimento com seguranca durante a Copa do Mundo FIFA 2026.
