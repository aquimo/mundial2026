# Mundial 2026 - Estrutura de Banco de Dados

## 📋 Visão Geral

Este documento descreve a estrutura completa do banco de dados MySQL do Mundial 2026, preparada para suportar todas as funcionalidades do sistema, incluindo dashboard administrativo, autenticação e migração do sistema JSON atual.

---

## 🏗️ Arquitetura do Sistema

### Fluxo de Dados

```
Frontend
    ↓
Controllers
    ↓
Services (Lógica de Negócio)
    ↓
Repositories (Persistência)
    ↓
MySQL / JSON (DataProvider decide)
```

### Sistema Híbrido

O sistema suporta duas fontes de dados:

- **JSON** (padrão atual): Arquivos estáticos em `/data/`
- **MySQL** (futuro): Banco de dados relacional completo

A troca é feita através da variável `USE_DATABASE` no `.env`.

---

## 📊 Estrutura das Tabelas

### Tabelas Principais

#### `groups`
Armazena informações dos grupos da Copa do Mundo.

**Campos:**
- `id` (PK) - Identificador único
- `nome` (VARCHAR(1)) - Letra do grupo (A, B, C, D, E, F, G, H)
- `created_at`, `updated_at` - Timestamps de controle

**Relacionamentos:**
- 1:N com `teams`
- 1:N com `group_standings`

#### `teams`
Informações completas das seleções participantes.

**Campos:**
- `id` (PK) - Identificador único
- `nome` (VARCHAR(100)) - Nome completo da seleção
- `slug` (VARCHAR(100)) - URL amigável única
- `grupo_id` (FK) - Referência ao grupo
- `treinador` (VARCHAR(100)) - Nome do técnico
- `titulos_mundial` (INT) - Quantidade de títulos mundiais
- `logo` (VARCHAR(255)) - Caminho para o logo
- `descricao` (TEXT) - Descrição detalhada

**Índices:**
- `slug` (UNIQUE) - Para URLs amigáveis
- `grupo_id` - Para consultas por grupo
- `nome` - Para buscas

#### `players`
Dados completos dos jogadores de cada seleção.

**Campos:**
- `id` (PK) - Identificador único
- `team_id` (FK) - Referência ao time
- `nome` (VARCHAR(100)) - Nome do jogador
- `slug` (VARCHAR(100)) - URL amigável
- `posicao` (ENUM) - Posição em campo
- `numero` (INT) - Número da camisa
- `idade` (INT) - Idade do jogador
- `foto` (VARCHAR(255)) - Caminho para a foto
- `descricao` (TEXT) - Descrição do jogador

**Constraints:**
- UK `(team_id, numero)` - Número único por time

#### `stadiums`
Informações dos estádios sedes do torneio.

**Campos:**
- `id` (PK) - Identificador único
- `nome` (VARCHAR(100)) - Nome do estádio
- `slug` (VARCHAR(100)) - URL amigável única
- `cidade` (VARCHAR(100)) - Cidade do estádio
- `pais` (VARCHAR(50)) - País do estádio
- `capacidade` (INT) - Capacidade de espectadores
- `imagem` (VARCHAR(255)) - Caminho para imagem
- `descricao` (TEXT) - Descrição detalhada

#### `matches`
Informações completas dos jogos/partidas.

**Campos:**
- `id` (PK) - Identificador único
- `slug` (VARCHAR(100)) - URL amigável única
- `equipa_casa_id` (FK) - Time da casa
- `equipa_fora_id` (FK) - Time visitante
- `estadio_id` (FK) - Estádio do jogo
- `data_jogo` (DATE) - Data do jogo
- `hora_jogo` (TIME) - Horário do jogo
- `status` (ENUM) - Status atual do jogo
- `fase` (ENUM) - Fase do torneio
- `golos_casa` (INT) - Gols time da casa
- `golos_fora` (INT) - Gols time visitante

**Status Possíveis:**
- `agendado` - Jogo marcado
- `pre_live` - Pré-jogo
- `primeiro_tempo` - Primeiro tempo em andamento
- `intervalo` - Intervalo
- `segundo_tempo` - Segundo tempo em andamento
- `prolongamento` - Tempo extra
- `penalties` - Disputa de penáltis
- `terminado` - Jogo finalizado

**Fases Possíveis:**
- `grupo` - Fase de grupos
- `oitavas` - Oitavas de final
- `quartas` - Quartas de final
- `semi` - Semifinais
- `final` - Final
- `terceiro` - Disputa de 3º lugar

#### `match_events`
Eventos detalhados ocorridos nos jogos.

**Campos:**
- `id` (PK) - Identificador único
- `match_id` (FK) - Referência ao jogo
- `minuto` (INT) - Minuto do evento
- `minuto_extra` (INT) - Minutos adicionais
- `tipo` (ENUM) - Tipo do evento
- `jogador` (VARCHAR(100)) - Nome do jogador
- `assistencia` (VARCHAR(100)) - Nome do assistente
- `equipa_id` (FK) - Time do jogador
- `descricao` (TEXT) - Descrição do evento

**Tipos de Eventos:**
- `golo` - Gol normal
- `golo_contra` - Gol contra
- `penalti_golo` - Gol de penálti
- `penalti_falha` - Penálti perdido
- `cartao_amarelo` - Cartão amarelo
- `cartao_vermelho` - Cartão vermelho
- `substituicao` - Substituição
- `lesao` - Lesão
- `var` - Revisão VAR
- `escanteio` - Escanteio
- `defesa` - Defesa importante
- `fora_de_jogo` - Impedimento

#### `match_stats`
Estatísticas detalhadas dos jogos.

**Campos:**
- `id` (PK) - Identificador único
- `match_id` (FK UNIQUE) - Referência ao jogo
- `posse_casa` (INT) - Posse de bola time casa (%)
- `posse_fora` (INT) - Posse de bola time fora (%)
- `remates_casa` (INT) - Total de remates time casa
- `remates_fora` (INT) - Total de remates time fora
- `remates_gol_casa` (INT) - Remates ao gol time casa
- `remates_gol_fora` (INT) - Remates ao gol time fora
- `faltas_casa` (INT) - Faltas cometidas time casa
- `faltas_fora` (INT) - Faltas cometidas time fora
- `cantos_casa` (INT) - Escanteios time casa
- `cantos_fora` (INT) - Escanteios time fora
- `impedimentos_casa` (INT) - Impedimentos time casa
- `impedimentos_fora` (INT) - Impedimentos time fora

#### `group_standings`
Tabela de classificação dos grupos.

**Campos:**
- `id` (PK) - Identificador único
- `grupo_id` (FK) - Referência ao grupo
- `team_id` (FK) - Referência ao time
- `pontos` (INT) - Pontos na classificação
- `jogos` (INT) - Jogos disputados
- `vitorias` (INT) - Vitórias
- `empates` (INT) - Empates
- `derrotas` (INT) - Derrotas
- `golos_marcados` (INT) - Gols marcados
- `golos_sofridos` (INT) - Gols sofridos
- `saldo` (INT) - Saldo de gols (calculado)
- `aproveitamento` (DECIMAL) - Aproveitamento % (calculado)

**Cálculos Automáticos:**
- `saldo` = `golos_marcados` - `golos_sofridos`
- `aproveitamento` = (`pontos` * 100) / (`jogos` * 3)

#### `news`
Artigos de notícias do portal.

**Campos:**
- `id` (PK) - Identificador único
- `slug` (VARCHAR(100)) - URL amigável única
- `titulo` (VARCHAR(200)) - Título da notícia
- `categoria` (ENUM) - Categoria da notícia
- `imagem` (VARCHAR(255)) - Imagem destaque
- `resumo` (TEXT) - Resumo da notícia
- `conteudo` (LONGTEXT) - Conteúdo completo
- `destaque` (BOOLEAN) - Notícia em destaque
- `autor` (VARCHAR(100)) - Autor da notícia
- `tags` (VARCHAR(255)) - Tags separadas por vírgula

**Categorias:**
- `geral` - Notícias gerais
- `selecoes` - Notícias sobre seleções
- `jogos` - Notícias sobre jogos
- `estadios` - Notícias sobre estádios
- `analise` - Análises táticas
- `entrevista` - Entrevistas

---

### Tabelas para Dashboard/Admin

#### `users`
Gerenciamento de usuários do sistema.

**Campos:**
- `id` (PK) - Identificador único
- `nome` (VARCHAR(100)) - Nome completo
- `email` (VARCHAR(100)) - E-mail (único)
- `password` (VARCHAR(255)) - Senha hash
- `role` (ENUM) - Papel no sistema
- `avatar` (VARCHAR(255)) - Foto de perfil
- `bio` (TEXT) - Biografia
- `ativo` (BOOLEAN) - Status da conta
- `email_verificado` (BOOLEAN) - Verificação de e-mail
- `ultimo_login` (TIMESTAMP) - Último acesso

**Roles:**
- `admin` - Administrador completo
- `editor` - Editor de conteúdo
- `user` - Usuário comum

#### `favorites`
Sistema de favoritos dos usuários.

**Campos:**
- `id` (PK) - Identificador único
- `user_id` (FK) - Referência ao usuário
- `tipo` (ENUM) - Tipo de favorito
- `referencia_id` (INT) - ID do item favoritado

**Tipos de Favoritos:**
- `team` - Seleção favorita
- `match` - Jogo favorito
- `news` - Notícia favorita
- `player` - Jogador favorito
- `stadium` - Estádio favorito

#### `ads`
Gerenciamento de anúncios (AdSense).

**Campos:**
- `id` (PK) - Identificador único
- `nome` (VARCHAR(100)) - Nome do anúncio
- `posicao` (ENUM) - Posição no layout
- `codigo` (TEXT) - Código do anúncio
- `ativo` (BOOLEAN) - Status do anúncio
- `prioridade` (INT) - Prioridade de exibição
- `inicio_exibicao` (DATE) - Início da exibição
- `fim_exibicao` (DATE) - Fim da exibição

**Posições:**
- `topo` - Topo da página
- `sidebar` - Barra lateral
- `conteudo` - Meio do conteúdo
- `rodape` - Rodapé do site

#### `system_logs`
Auditoria e logs do sistema.

**Campos:**
- `id` (PK) - Identificador único
- `user_id` (FK NULL) - Usuário que realizou ação
- `acao` (VARCHAR(100)) - Ação realizada
- `tabela` (VARCHAR(50)) - Tabela afetada
- `registro_id` (INT) - ID do registro
- `dados_anteriores` (JSON) - Dados antes da alteração
- `dados_novos` (JSON) - Dados após alteração
- `ip` (VARCHAR(45)) - IP do usuário
- `user_agent` (TEXT) - User agent do navegador

#### `user_sessions`
Gerenciamento de sessões de usuários.

**Campos:**
- `id` (VARCHAR(128) PK) - ID da sessão
- `user_id` (FK) - Referência ao usuário
- `ip_address` (VARCHAR(45)) - IP da sessão
- `user_agent` (TEXT) - User agent
- `payload` (TEXT) - Dados da sessão
- `last_activity` (TIMESTAMP) - Última atividade

---

## 🎯 Views Otimizadas

### `v_matches_complete`
View com informações completas dos jogos, incluindo nomes de times e estádio.

**Campos:**
- Todos os campos de `matches`
- `equipa_casa_nome`, `equipa_casa_slug`, `equipa_casa_logo`
- `equipa_fora_nome`, `equipa_fora_slug`, `equipa_fora_logo`
- `estadio_nome`, `estadio_slug`, `estadio_cidade`, `estadio_pais`
- `grupo_nome`

### `v_group_standings`
View com classificação completa dos grupos.

**Campos:**
- Todos os campos de `group_standings`
- `grupo_nome` - Nome do grupo
- `team_nome`, `team_slug`, `team_logo` - Dados do time

**Ordenação:**
- Por grupo
- Por pontos (decrescente)
- Por saldo (decrescente)
- Por gols marcados (decrescente)

---

## ⚡ Performance e Índices

### Índices Estratégicos

#### Índices Simples
- `teams.slug` (UNIQUE) - URLs amigáveis
- `matches.data_jogo` - Consultas por data
- `matches.status` - Filtros de status
- `news.categoria` - Filtros de categoria
- `news.created_at` - Ordenação temporal

#### Índices Compostos
- `matches(data_jogo, status, fase)` - Listagem de jogos
- `news(categoria, destaque, created_at)` - Listagem de notícias
- `match_events(match_id, tipo, minuto)` - Timeline de eventos
- `group_standings(grupo_id, pontos DESC, saldo DESC)` - Classificação

#### Índices de Performance
- `idx_standings_grupo_pontos` - Classificação otimizada
- `idx_events_match_tipo_minuto` - Timeline rápida
- `idx_news_categoria_destaque_created` - Notícias em destaque

---

## 🔧 Triggers Automáticos

### `tr_standings_update_saldo`
**Quando:** INSERT em `group_standings`
**Ação:** Calcula automaticamente:
- `saldo` = `golos_marcados` - `golos_sofridos`
- `aproveitamento` = (`pontos` * 100) / (`jogos` * 3)

### `tr_standings_update_saldo_update`
**Quando:** UPDATE em `group_standings`
**Ação:** Recalcula saldo e aproveitamento

---

## 🔄 Migração JSON → MySQL

### Mapeamento de Arquivos

| Arquivo JSON | Tabela MySQL | Observações |
|-------------|---------------|-------------|
| `teams.json` | `teams` | Migração direta |
| `players.json` | `players` | Relacionamento com teams |
| `matches.json` | `matches` | + `match_events` + `match_stats` |
| `groups.json` | `groups` + `group_standings` | Separar grupos e classificação |
| `stadiums.json` | `stadiums` | Migração direta |
| `news.json` | `news` | Migração direta |

### Processo de Migração

1. **Backup dos dados JSON**
2. **Criação da estrutura MySQL**
3. **Migração dos dados principais** (teams, groups, stadiums)
4. **Migração dos relacionamentos** (players, matches)
5. **Migração dos dados auxiliares** (events, stats, news)
6. **Validação dos dados migrados**
7. **Ativação do modo MySQL**

---

## 🔐 Segurança e Integridade

### Foreign Keys
- Todas as relações importantes possuem FKs
- `ON DELETE RESTRICT` para dados críticos
- `ON DELETE CASCADE` para dados dependentes

### Constraints
- Slugs únicos para URLs amigáveis
- Números de camisa únicos por time
- E-mails únicos de usuários
- Composição única de favoritos

### Auditoria
- Logs automáticos de todas as alterações
- Rastreamento de IP e user agent
- Dados anteriores e posteriores em JSON

---

## 📈 Escalabilidade

### Particionamento (Futuro)
- `matches` por data/ano
- `system_logs` por mês
- `user_sessions` por semana

### Otimizações
- Views para consultas complexas
- Índices compostos para filtros múltiplos
- Cache de classificação em memória

### Backup e Recuperação
- Backup diário automático
- Logs binários para recuperação pontual
- Replicação master-slave (futuro)

---

## 🚀 Preparação para Dashboard

### Funcionalidades Suportadas

1. **CRUD Completo**
   - Times, jogadores, jogos, notícias
   - Usuários e permissões
   - Anúncios e configurações

2. **Autenticação**
   - Login/logout seguro
   - Sessões gerenciadas
   - Recuperação de senha

3. **Sistema de Favoritos**
   - Marcar times, jogos, notícias
   - Lista personalizada
   - Notificações futuras

4. **Auditoria Completa**
   - Log de todas as alterações
   - Rastreamento de usuários
   - Relatórios de atividade

5. **Gestão de Anúncios**
   - Integração AdSense
   - Controle de exibição
   - Estatísticas de cliques

---

## 📝 Conclusão

Esta estrutura de banco de dados está preparada para:

✅ **Migração imediata** do sistema JSON atual  
✅ **Dashboard administrativo** completo  
✅ **Sistema de usuários** e autenticação  
✅ **Performance otimizada** com índices estratégicos  
✅ **Integridade referencial** total  
✅ **Auditoria e logs** completos  
✅ **Escalabilidade** futura  
✅ **Integração AdSense** preparada  

A arquitetura permite que o frontend continue funcionando sem alterações, enquanto o backend pode operar com JSON ou MySQL através do DataProvider híbrido.
