# Mundial 2026 - Arquitetura do Sistema

## 📋 Visão Geral

O Mundial 2026 implementa uma arquitetura híbrida que permite operar com **JSON** (padrão atual) ou **MySQL** (futuro), sem alterações no frontend. A transição entre as duas fontes de dados é controlada por uma simples configuração.

---

## 🏗️ Arquitetura Híbrida

### Fluxo de Dados

```
Frontend (PHP Pages)
    ↓
DataProvider (Decisor)
    ↓
┌─────────────────┬─────────────────┐
│   JSON Provider │   Repositories   │
│   (Padrão)      │   (MySQL)        │
└─────────────────┴─────────────────┘
    ↓                    ↓
Arquivos JSON      Banco MySQL
```

### Decisão Dinâmica

O **DataProvider** decide dinamicamente qual fonte usar:

```php
if ($this->useDatabase) {
    return $this->teamRepository->allWithGroup();
} else {
    return $this->jsonProvider->getTeams();
}
```

---

## 📁 Estrutura de Diretórios

```
mundial2026/
├── backend/
│   ├── models/
│   │   ├── DataProvider.php          # 🔄 HÍBRIDO
│   │   ├── MatchEngine.php
│   │   ├── TimelineEngine.php
│   │   └── StandingsEngine.php
│   ├── providers/
│   │   └── JsonProvider.php          # 📁 Leitura JSON
│   ├── repositories/
│   │   ├── BaseRepository.php        # 🗄️ Base MySQL
│   │   ├── TeamRepository.php
│   │   ├── PlayerRepository.php
│   │   ├── MatchRepository.php
│   │   ├── GroupRepository.php
│   │   ├── StadiumRepository.php
│   │   └── NewsRepository.php
│   └── services/
│       ├── MatchService.php          # 🧠 Lógica Negócio
│       ├── GroupService.php
│       └── NewsService.php
├── database/
│   ├── mundial26.sql                # 🗄️ Schema MySQL
│   └── README.md                    # 📖 Documentação DB
├── data/                            # 📁 Arquivos JSON
│   ├── teams.json
│   ├── players.json
│   ├── matches.json
│   ├── groups.json
│   ├── stadiums.json
│   └── news.json
├── frontend/                        # 🎨 UI (inalterado)
│   ├── css/
│   ├── js/
│   └── assets/
└── .env                            # ⚙️ Configuração
```

---

## 🔧 Configuração Principal

### Arquivo `.env`

```env
# 🔥 CONFIGURAÇÃO PRINCIPAL
USE_DATABASE=false    # false = JSON (padrão), true = MySQL

# Configurações MySQL (quando USE_DATABASE=true)
DB_HOST=localhost
DB_NAME=mundial26
DB_USER=root
DB_PASS=
```

### Como Alternar

1. **JSON → MySQL**: `USE_DATABASE=true`
2. **MySQL → JSON**: `USE_DATABASE=false`

**Nenhuma outra alteração necessária!**

---

## 🗄️ Modelo de Dados MySQL

### Tabelas Principais

#### `teams`
- **id**, **nome**, **slug**, **grupo_id**
- **treinador**, **titulos_mundial**, **logo**, **descricao**
- **timestamps** para auditoria

#### `matches`
- **id**, **slug**, **equipa_casa_id**, **equipa_fora_id**
- **estadio_id**, **data_jogo**, **hora_jogo**
- **status**, **fase**, **golos_casa**, **golos_fora**
- **timestamps** para auditoria

#### `match_events`
- **id**, **match_id**, **minuto**, **minuto_extra**
- **tipo**, **jogador**, **assistencia**, **equipa_id**
- **descricao** para detalhes

#### `match_stats`
- **id**, **match_id** (unique)
- **posse_casa/fora**, **remates_casa/fora**
- **faltas_casa/fora**, **cantos_casa/fora**
- **estatísticas completas do jogo**

#### `group_standings`
- **id**, **grupo_id**, **team_id** (unique)
- **pontos**, **jogos**, **vitorias**, **empates**, **derrotas**
- **golos_marcados**, **golos_sofridos**, **saldo**
- **aproveitamento** (calculado automaticamente)

#### `news`
- **id**, **slug**, **titulo**, **categoria**
- **imagem**, **resumo**, **conteudo**, **destaque**
- **autor**, **tags**, **timestamps**

### Tabelas para Dashboard Futuro

#### `users`
- **id**, **nome**, **email**, **password**, **role**
- **avatar**, **bio**, **ativo**, **email_verificado**
- **ultimo_login**, **timestamps**

#### `favorites`
- **id**, **user_id**, **tipo**, **referencia_id**
- **created_at** para timestamp

#### `ads`
- **id**, **nome**, **posicao**, **codigo**
- **ativo**, **prioridade**, **periodo_exibicao**
- **timestamps** para controle

---

## 🏛️ Padrão Repository

### BaseRepository

Classe abstrata com funcionalidades comuns:

```php
abstract class BaseRepository {
    protected $connection;
    protected $table;
    
    // Métodos CRUD básicos
    public function all()
    public function find($id)
    public function create($data)
    public function update($id, $data)
    public function delete($id)
    
    // Métodos avançados
    public function query($conditions, $orderBy, $limit)
    public function count()
    public function exists($id)
}
```

### Exemplo: TeamRepository

```php
class TeamRepository extends BaseRepository {
    protected $table = 'teams';
    
    // Métodos específicos
    public function allWithGroup()
    public function findByGroup($groupId)
    public function findWithPlayers($id)
    public function getTeamStats($teamId)
    public function getUpcomingMatches($teamId)
}
```

---

## 🧠 Camada de Services

### Objetivo

Centralizar lógica de negócio complexa:

```php
class MatchService {
    public function getLiveMatchesWithStatus() {
        $matches = $this->matchRepository->getLiveMatches();
        
        foreach ($matches as &$match) {
            $match['status_detalhado'] = $this->calculateDetailedStatus($match);
            $match['prioridade'] = $this->calculateMatchPriority($match);
        }
        
        return $matches;
    }
}
```

### Services Implementados

- **MatchService**: Lógica de jogos ao vivo
- **GroupService**: Cálculos de classificação
- **NewsService**: Gestão de conteúdo editorial

---

## 📁 JsonProvider

### Responsabilidade

Fornecer interface compatível com repositories:

```php
class JsonProvider {
    public function getTeams() { /* ler teams.json */ }
    public function getTeamById($id) { /* buscar no array */ }
    public function calculateGroupStandings($letter) { /* cálculo */ }
}
```

### Compatibilidade

Mantém a mesma assinatura dos repositories para facilitar migração.

---

## 🔄 DataProvider Híbrido

### Decisão Dinâmica

```php
public function getTeams() {
    if ($this->useDatabase) {
        return $this->teamRepository->allWithGroup();
    } else {
        return $this->jsonProvider->getTeams();
    }
}
```

### Carregamento de Configuração

```php
private function loadEnvironment() {
    // Lê .env
    // Define $this->useDatabase
    // Inicializa repositories se necessário
}
```

### Métodos Híbridos

- ✅ `getTeams()`
- ✅ `getMatches()`
- ✅ `getNews()`
- ✅ `getStadiums()`
- ✅ `getLiveMatches()`
- ✅ `getTodayMatches()`
- ✅ `calculateGroupStandings()`

---

## 🔄 Processo de Migração

### 1. Preparação (✅ Concluído)

- [x] Criar schema MySQL completo
- [x] Implementar repositories
- [x] Criar JsonProvider
- [x] Modificar DataProvider para híbrido
- [x] Configurar USE_DATABASE

### 2. Migração de Dados (Futuro)

```bash
# 1. Backup dos dados JSON
cp -r data/ data_backup/

# 2. Importar schema MySQL
mysql -u root -p mundial26 < database/mundial26.sql

# 3. Ativar modo MySQL
sed -i 's/USE_DATABASE=false/USE_DATABASE=true/' .env

# 4. Executar script de migração
php scripts/migrate_json_to_mysql.php
```

### 3. Validação (Futuro)

```php
// Testar compatibilidade
$provider = new DataProvider();
$teamsJson = $provider->getTeams(); // Antes
$teamsMySQL = $provider->getTeams(); // Depois
```

---

## 🚀 Benefícios da Arquitetura

### 🔄 Flexibilidade Total

- **JSON**: Desenvolvimento rápido, sem dependências
- **MySQL**: Performance, escalabilidade, dashboard
- **Migração Zero-Downtime**: Alternar com uma linha

### 🏗️ Separação de Responsabilidades

- **Frontend**: Focado em UI, sem lógica de dados
- **DataProvider**: Decisor inteligente de fonte
- **Repositories**: Acesso a dados puro
- **Services**: Lógica de negócio complexa

### 🔧 Manutenibilidade

- **Código Limpo**: Cada camada com responsabilidade clara
- **Testabilidade**: Repositories e services isolados
- **Extensibilidade**: Fácil adicionar novas funcionalidades

---

## 📊 Performance Considerations

### JSON (Atual)

✅ **Prós:**
- Sem dependências externas
- Desenvolvimento rápido
- Fácil backup/versionamento

❌ **Contras:**
- Carrega todo arquivo em memória
- Dificulta consultas complexas
- Sem otimizações de índices

### MySQL (Futuro)

✅ **Prós:**
- Índices otimizados
- Queries eficientes
- Escalabilidade
- Dashboard administrativo

❌ **Contras:**
- Requer servidor MySQL
- Mais complexidade inicial

---

## 🔐 Segurança e Best Practices

### ✅ Implementado

- **Prepared Statements**: Proteção contra SQL injection
- **Validação de Dados**: Em repositories
- **Error Handling**: Try/catch em todos os métodos
- **Logging**: Erros registrados

### 🔜 Futuras Implementações

- **Autenticação**: Tabela `users` preparada
- **Permissões**: Campo `role` implementado
- **Auditoria**: Tabela `system_logs` pronta
- **Sessões**: Tabela `user_sessions` configurada

---

## 🎯 Próximos Passos

### ETAPA 7: Dashboard/Admin

Com a arquitetura híbrida pronta, o próximo passo é:

1. **Dashboard Administrativo Completo**
   - CRUD para todas as entidades
   - Sistema de autenticação
   - Gestão de usuários e permissões
   - Relatórios e estatísticas

2. **Funcionalidades Avançadas**
   - Sistema de favoritos
   - Notificações em tempo real
   - Analytics e relatórios
   - Gestão de anúncios AdSense

3. **Performance e Escalabilidade**
   - Cache inteligente
   - Otimização de queries
   - Balanceamento de carga
   - CDN para assets

---

## 📝 Conclusão

A arquitetura híbrida do Mundial 2026 oferece:

✅ **Migração Sem Impacto**: Frontend continua funcionando  
✅ **Escolha de Tecnologia**: JSON ou MySQL quando quiser  
✅ **Código Limpo**: Separação clara de responsabilidades  
✅ **Futuro-Proof**: Preparado para dashboard e monetização  
✅ **Performance**: Otimizado para ambas as fontes  
✅ **Segurança**: Best practices implementadas  

**O sistema está 100% preparado para a próxima etapa!**

---

## 🚀 Status Atual

- ✅ **Modelagem MySQL**: Completa
- ✅ **Repositories**: Implementados
- ✅ **Services**: Criados
- ✅ **DataProvider Híbrido**: Funcional
- ✅ **JsonProvider**: Separado
- ✅ **Configuração**: USE_DATABASE implementada
- ✅ **Documentação**: Completa

**🎯 Pronto para ETAPA 7: Dashboard/Admin!**
