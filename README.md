# GOMOS

Rede social de treino em PHP (MVC) e MySQL: monte fichas, registre treinos reais, interaja com amigos e suba no ranking.

![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-MariaDB-4479A1?logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?logo=bootstrap&logoColor=white)

## Sobre

Trabalho final do curso técnico (CEET Vasco Coutinho). O GOMOS ("Treina. Posta. Supera.") é voltado a quem frequenta academia: o usuário cria fichas de treino, executa o treino em um tracker, publica o resultado no feed, comenta e curte os treinos dos amigos e disputa posições em rankings nacional, entre amigos e regional. Não usa framework: roteador, autoloader e camada de acesso a dados são próprios.

## Funcionalidades

- **Cadastro e login** com senha em hash (`password_hash`/`password_verify`). O mesmo login atende usuários comuns e administradores (tabela separada).
- **Fichas de treino**: construtor dinâmico de exercícios, fichas privadas por padrão, catálogo de exercícios na seed (88 itens) e cópia da ficha de outro atleta (entra na sua biblioteca como privada, com sufixo `(Copiado)`).
- **Workout Tracker**: execução da ficha com cronômetro, timer de descanso com bip (Web Audio API), peso e repetições reais (aceita vírgula decimal) e modal de finalização com duração, séries, volume total e foto opcional.
- **Feed**: apenas treinos realizados, com foto, nota e tabela de exercícios; curtir e comentar.
- **Perfil** em abas (histórico de treinos e fichas), edição de perfil, pedidos de amizade (adicionar, aceitar, recusar).
- **Comparador de treinos** com gráficos Chart.js.
- **Busca** de treinos na sidebar (autocomplete via `GET /treinos/buscar`) e página de pesquisa.
- **Academias**: busca, vínculo do usuário a uma academia e check-in (também gerado ao finalizar um treino).
- **Conquistas** (badges) desbloqueadas por ações e que também somam pontos.
- **Rankings**: Brasil (top 50), amigos e região (cidade/estado, filtrável por query string).
- **Painel admin**: totais e gráfico de cadastros, CRUD de academias, exercícios e conquistas, gestão de usuários e exclusão de treinos.
- **Interface responsiva** em tema escuro, com sidebar colapsável (estado salvo em `localStorage`).

### Regras de pontuação

| Ação | Pontos | Quem recebe |
|---|---|---|
| Treino realizado e publicado (finalizar no tracker) | +10 | Autor |
| Ficha copiada por outro atleta | +10 | Criador da ficha |
| Curtida recebida (descurtir remove os 3) | +3 | Dono do treino |
| Comentário feito | +1 | Comentarista |
| Cadastro concluído | +10 | Novo usuário |
| Vincular-se a uma academia | +10 | Usuário |
| Conquista desbloqueada | valor da conquista (seed: 0, 10, 15, 5, 30 e 100) | Usuário |

Curtir ou copiar o próprio treino não gera pontos. Ranking ordena por pontos e, no empate, por total de treinos.

## Arquitetura

```mermaid
flowchart LR
    A[Navegador] -->|HTTP| B[.htaccess / php -S]
    B --> C[public/index.php<br/>autoload + roteador]
    C -->|rota casada| D[Controller]
    D --> E[Model]
    E -->|PDO prepared statements| F[(MySQL gomos)]
    F --> E --> D
    D -->|require| G[View + partials]
    G -->|HTML| A
    D -.->|JSON: curtir, buscar, finalizar| A
```

- `public/index.php` registra um autoloader PSR-4 simples (`App\`), inicia a sessão e resolve a URL contra uma tabela de rotas (`{param}` vira grupo de regex). Rota sem correspondência devolve 404 com página temática.
- Controllers validam sessão e entrada, chamam os models e carregam a view. Alguns endpoints respondem JSON (curtir, buscar treinos, finalizar treino).
- Models concentram o SQL via PDO com prepared statements. `Database` é um singleton que tenta as portas 3306 e 3307 e cai para `localhost`.
- Views são PHP puro com partials (header, navbar, sidebar, footer).

### Roteamento

Não há framework: o front controller monta uma tabela `método -> padrão -> Controller@ação` e converte cada `{param}` em grupo de regex na hora de casar a URL. A primeira rota que casar vence, então a ordem de registro importa (`/treino/criar` e `/treino/comparar` vêm antes de `/treino/{id}`).

```php
foreach ($routes[$method] as $routePattern => $controllerAction) {
    // /perfil/{username} -> @^/perfil/([^/]+)$@
    $regex = preg_replace('/\{[a-zA-Z0-9_]+\}/', '([^/]+)', $routePattern);
    $regex = '@^' . $regex . '$@';
    if (preg_match($regex, $path, $matches)) {
        array_shift($matches);
        $params = $matches;
        $matched = $controllerAction;
        break;
    }
}
// depois: new $controllerName() e call_user_func_array([$controller, $actionName], $params)
```

O `BASE_PATH` é calculado a partir de `SCRIPT_NAME`, por isso o mesmo código roda na raiz (`php -S`) ou em subpasta do XAMPP sem configuração.

## Modelo de dados

13 tabelas InnoDB em `utf8mb4`, criadas por `gomos/database/gomos.sql`. As chaves estrangeiras usam `ON DELETE CASCADE` para dados que pertencem ao usuário ou ao treino e `ON DELETE SET NULL` onde o vínculo é opcional (academia do usuário, treino do check-in).

```mermaid
erDiagram
    ACADEMIAS ||--o{ USUARIOS : "academia_id, SET NULL"
    USUARIOS ||--o{ TREINOS : "cria"
    TREINOS ||--o{ EXERCICIOS_TREINO : "contem, CASCADE"
    USUARIOS ||--o{ CURTIDAS : "curte"
    TREINOS ||--o{ CURTIDAS : "recebe"
    USUARIOS ||--o{ COMENTARIOS : "escreve"
    TREINOS ||--o{ COMENTARIOS : "recebe"
    USUARIOS ||--o{ AMIZADES : "solicitante_id"
    USUARIOS ||--o{ AMIZADES : "receptor_id"
    USUARIOS ||--o{ CHECK_INS_ACADEMIA : "faz"
    ACADEMIAS ||--o{ CHECK_INS_ACADEMIA : "recebe"
    TREINOS |o--o{ CHECK_INS_ACADEMIA : "treino_id, SET NULL"
    USUARIOS ||--o{ USUARIO_CONQUISTAS : "desbloqueia"
    CONQUISTAS ||--o{ USUARIO_CONQUISTAS : "concedida"
    USUARIOS ||--o{ RANKING_HISTORICO : "snapshot mensal"

    USUARIOS {
        int id PK
        varchar username UK
        varchar email UK
        varchar senha "hash bcrypt"
        enum nivel_fitness
        int academia_id FK
        varchar cidade
        char estado
        int total_treinos "contador desnormalizado"
        int total_curtidas "contador desnormalizado"
        int pontos_ranking
        tinyint ativo
    }
    TREINOS {
        int id PK
        int usuario_id FK
        varchar titulo
        enum tipo_treino "A, B, C, ABC, PPL, Full"
        varchar grupo_muscular
        int duracao_minutos
        tinyint publico "0 ficha, 1 treino realizado"
        varchar foto
        int total_curtidas
        int total_comentarios
        int total_visualizacoes
    }
    EXERCICIOS_TREINO {
        int id PK
        int treino_id FK
        varchar nome_exercicio
        int series
        varchar repeticoes
        decimal peso_kg
        int descanso_segundos
        int ordem
    }
    CURTIDAS {
        int id PK
        int usuario_id FK
        int treino_id FK
    }
    COMENTARIOS {
        int id PK
        int treino_id FK
        int usuario_id FK
        text texto
    }
    AMIZADES {
        int id PK
        int solicitante_id FK
        int receptor_id FK
        enum status "pendente, aceita, recusada"
    }
    ACADEMIAS {
        int id PK
        varchar nome
        varchar cidade
        char estado
        int total_membros
        tinyint verificada
    }
    CHECK_INS_ACADEMIA {
        int id PK
        int usuario_id FK
        int academia_id FK
        int treino_id FK "opcional"
        timestamp data_checkin
    }
    CONQUISTAS {
        int id PK
        varchar nome UK
        int pontos_necessarios "pontos concedidos ao desbloquear"
    }
    USUARIO_CONQUISTAS {
        int id PK
        int usuario_id FK
        int conquista_id FK
    }
    RANKING_HISTORICO {
        int id PK
        int usuario_id FK
        int pontos
        int mes
        int ano
    }
    EXERCICIOS_CATALOGO {
        int id PK
        varchar nome UK
        varchar grupo_muscular
        tinyint aprovado
    }
    ADMIN_USUARIOS {
        int id PK
        varchar email UK
        varchar senha "hash bcrypt"
        int nivel_acesso "1 moderador, 2 superadmin"
    }
```

- **Unicidade garantida pelo banco:** `curtidas (usuario_id, treino_id)`, `amizades (solicitante_id, receptor_id)` e `usuario_conquistas (usuario_id, conquista_id)` têm `UNIQUE KEY`. É isso que impede curtida dupla e conquista repetida, não uma checagem na aplicação.
- **Ficha e treino realizado na mesma tabela:** `treinos.publico = 0` é ficha (template privado) e `publico = 1` é treino executado, que aparece no feed.
- **Tabelas soltas:** `exercicios_catalogo` alimenta o construtor de fichas, mas `exercicios_treino` guarda o nome copiado, sem chave estrangeira. `admin_usuarios` é separada de `usuarios`. `ranking_historico` existe na seed, mas nenhum código grava nela.

## Fluxo principal: finalizar treino, check-in, pontos e conquistas

```mermaid
sequenceDiagram
    actor A as Atleta
    participant JS as Tracker em iniciar.php
    participant TC as TreinoController
    participant TM as TreinoModel
    participant UM as UsuarioModel
    participant AM as AcademiaModel
    participant DB as MySQL
    A->>JS: conclui series no tracker e clica em finalizar
    JS->>TC: POST /treino/finalizar/id com duracao, observacao, exercicios em JSON e foto
    TC->>TC: Session check, valida extensao e tamanho da foto
    TC->>TM: criar com publico = 1
    TM->>DB: BEGIN
    TM->>DB: INSERT treinos e INSERT exercicios_treino
    TM->>DB: UPDATE usuarios total_treinos + 1, pontos_ranking + 10
    opt grupo muscular contem peito
        TM->>UM: desbloquearConquista Primeiro Supino
        UM->>DB: INSERT usuario_conquistas
        Note over UM,DB: UNIQUE KEY barra repeticao, se inseriu soma os pontos da conquista
    end
    TM->>DB: COMMIT
    TC->>AM: registrarCheckin na academia do usuario
    AM->>DB: INSERT check_ins_academia com treino_id
    AM->>UM: desbloquearConquista Membro Ativo
    TC-->>JS: JSON status sucesso
    JS-->>A: modal de resumo e redirecionamento
```

`desbloquearConquista` tenta o `INSERT` e trata a violação da `UNIQUE KEY` como "já tinha": só quando a linha entra é que os pontos da conquista são somados, via `adicionarPontos`, que por sua vez verifica se o usuário passou de 100 pontos para liberar "Lenda dos Gomos".

## Detalhes de implementação

- **Transação na criação de treino:** `TreinoModel::criar` envolve o treino, os exercícios, o contador e os pontos em `beginTransaction`/`commit`, com `rollBack` e relançamento da exceção no `catch`. Como `Database` é singleton, as chamadas a `UsuarioModel` dentro do bloco usam a mesma conexão e entram na mesma transação.
- **Contadores desnormalizados recalculados por subconsulta:** ao curtir, `treinos.total_curtidas` é recalculado com `UPDATE treinos t SET total_curtidas = (SELECT COUNT(*) FROM curtidas WHERE treino_id = t.id)` e o total do usuário com `SUM` sobre os treinos dele. Recalcular evita que o contador derive ao longo do tempo, ao custo de uma agregação por clique.
- **Ranking em SQL:** os três rankings ordenam por `pontos_ranking DESC, total_treinos DESC`. O de amigos usa `IN` sobre um `UNION` das amizades aceitas nos dois sentidos; a posição geral do usuário é `COUNT(*) + 1` dos usuários ativos com mais pontos (ou mesmos pontos e mais treinos).
- **Filtro regional com SQL montado de forma segura:** `obterRankingRegiao` concatena só trechos fixos (`AND cidade = :cidade`) e liga os valores com `bindValue`, inclusive o `LIMIT`.
- **PDO configurado de forma estrita:** `ERRMODE_EXCEPTION`, `FETCH_ASSOC` e `ATTR_EMULATE_PREPARES => false`, ou seja, prepared statements reais no servidor. A conexão tenta as portas 3306 e 3307 e depois `localhost`, para funcionar em XAMPP com MySQL em porta alternativa.
- **Sessão como autorização:** `Session::check()` e `Session::checkAdmin()` no início de cada ação protegida redirecionam para `/login` com mensagem flash. Usuário e admin usam chaves de sessão diferentes (`usuario_id`, `admin_id`).

## Segurança

O que o projeto faz:

- Senhas com `password_hash` (bcrypt) e verificação com `password_verify`, tanto para usuários quanto para administradores.
- Todas as consultas com valores externos passam por prepared statements; as poucas chamadas a `query()` usam SQL fixo, sem variável.
- Entrada de formulários tratada por `Validator::sanitize` (`strip_tags` + `htmlspecialchars`), com validação de e-mail por `filter_var` e senha mínima de 6 caracteres.
- Upload da foto do treino restrito por extensão (jpg, jpeg, png, gif) e tamanho (5 MB), salvo com nome derivado de `md5`.
- `Options -Indexes` no `.htaccess` e `UNIQUE KEY` no banco para as regras de unicidade.

O que ainda não faz (ver limitações): token CSRF, `session_regenerate_id` no login, controle de visibilidade de fichas privadas e escape em todos os pontos de saída.

## Stack

| Camada | Tecnologia |
|---|---|
| Backend | PHP 8.x, MVC próprio, PDO |
| Banco | MySQL / MariaDB (`utf8mb4`) |
| Frontend | HTML, CSS, JavaScript, Bootstrap 5.3, jQuery + jQuery UI, Font Awesome, Chart.js (via CDN) |
| Fontes | Bebas Neue e Inter |
| Servidor | Apache com `mod_rewrite` (XAMPP) ou servidor embutido do PHP |

## Como rodar

Pré-requisitos: PHP 8.x com `pdo_mysql` e um MySQL/MariaDB local. As bibliotecas de frontend vêm de CDN, então é preciso internet.

### 1. Banco de dados

O script cria o banco `gomos` (`CREATE DATABASE IF NOT EXISTS`) e popula tabelas e dados de exemplo.

Pelo phpMyAdmin: abra `http://localhost/phpmyadmin/`, aba **Importar**, escolha `gomos/database/gomos.sql` e execute.

Ou pela linha de comando:

```bash
mysql -u root -p < gomos/database/gomos.sql
```

A conexão está em `gomos/app/config/Database.php` (usuário `root`, senha vazia, banco `gomos`). Ajuste lá se o seu MySQL for diferente.

### 2a. Com XAMPP (Apache)

1. Ative o `mod_rewrite` no `httpd.conf` e confirme `AllowOverride All` para o `htdocs`.
2. Copie a pasta do projeto para `C:\xampp\htdocs\TrabalhoFinalWebVasco`.
3. Inicie **Apache** e **MySQL** no painel do XAMPP.
4. Acesse `http://localhost/TrabalhoFinalWebVasco/gomos/`.

### 2b. Com o servidor embutido do PHP

Na raiz do repositório:

```bash
php -S localhost:8000 -t gomos/public
```

Acesse `http://localhost:8000/`. O servidor embutido encaminha URLs inexistentes para `index.php`, então o `.htaccess` não é necessário.

### Credenciais de teste

Todos os usuários da seed usam a senha `123456`.

| Perfil | Login |
|---|---|
| Usuário avançado | `ramon@dino.com` ou `ramondino` |
| Usuário avançado | `renato@cariani.com` ou `rcariani` |
| Usuário intermediário | `carol@borba.com` ou `carolborba` |
| Usuário iniciante | `lcspaton@gmail.com` ou `lucaspaton` |
| Administrador | `admin@gomos.com` |
| Moderador | `moderador@gomos.com` |

O login de administrador é feito apenas pelo e-mail.

## Testes

O projeto não tem testes automatizados. A verificação feita foi `php -l` em todos os arquivos PHP e requisições às rotas públicas (`/`, `/sobre`, `/login`, assets) com `php -S`.

## Estrutura do projeto

```
index.php                      Redireciona a raiz para gomos/public/
gomos/
├── .htaccess                  Encaminha tudo para public/
├── database/gomos.sql         Schema (13 tabelas) e dados de exemplo
├── public/
│   ├── index.php              Autoloader, rotas e resolução
│   ├── .htaccess              URLs amigáveis (reescreve para index.php)
│   └── assets/                css/, js/ (main.js, treino.js), img/
└── app/
    ├── config/Database.php    Conexão PDO singleton
    ├── controllers/           Auth, Usuario, Treino, Feed, Ranking, Academia, Admin, Landing
    ├── models/                Usuario, Treino, Exercicio, Ranking, Academia, Amizade, Comentario
    ├── helpers/               Session (sessão e flashes), Validator (sanitização)
    └── views/                 landing, auth, feed, perfil, treino, ranking, academia, admin, partials
```

## Decisões técnicas

- **MVC e roteador próprios em vez de Laravel/Slim:** o objetivo do trabalho era demonstrar a separação de responsabilidades, e uma tabela de rotas com regex cobre o necessário em um arquivo. Custo: sem middleware, cada ação repete `Session::check()` e não há proteção CSRF pronta.
- **PDO com prepared statements e singleton de conexão:** evita SQL injection e reaproveita uma conexão por requisição, o que também permite que models diferentes participem da mesma transação. Custo: credenciais fixas na classe e acoplamento global.
- **Ficha e treino realizado na mesma tabela, separados por `publico`:** finalizar no tracker cria um novo treino público a partir da ficha, então o feed mostra só o que foi executado e a ficha continua como template. Custo: a coluna carrega dois significados (visibilidade e tipo) e toda consulta precisa lembrar do filtro.
- **Contadores desnormalizados em `usuarios` e `treinos`:** feed e ranking leem números prontos em vez de agregar curtidas e treinos a cada página. Custo: os contadores precisam ser mantidos em cada evento (curtir, comentar, excluir).
- **Regras de pontuação no model, perto do evento:** cada ação soma seus pontos onde acontece; conquistas e pontos extras passam por `UsuarioModel::adicionarPontos` e `desbloquearConquista`. Custo: a criação de treino e o cadastro somam pontos direto no SQL, sem passar por `adicionarPontos`, então a checagem dos 100 pontos não roda nesses dois eventos.

## Limitações conhecidas

- **Sem CSRF:** todos os formulários POST (curtir, excluir treino, ações de admin) aceitam requisição de outra origem com a sessão do usuário.
- **XSS armazenado no treino realizado:** a observação e os nomes de exercício enviados ao finalizar o treino são gravados sem sanitização e impressos sem `htmlspecialchars` em `feed/index.php` e `treino/visualizar.php`. Fichas criadas pelo formulário passam por `Validator::sanitize`; o caminho do tracker não.
- **Fichas privadas acessíveis por ID:** `TreinoModel::buscarPorId` não filtra `publico` nem dono, então `/treino/{id}` e `/treino/iniciar/{id}` abrem a ficha privada de qualquer usuário logado.
- **Check-in na academia 1 por padrão:** ao finalizar um treino, quem não tem academia vinculada recebe check-in na academia de ID 1.
- **Sessão:** sem `session_regenerate_id` após o login; `display_errors` está ligado em `public/index.php` e uma falha de conexão imprime a mensagem do PDO.
- **Conquista "Lenda dos Gomos" atrasada:** os +10 do treino realizado não passam por `adicionarPontos`, então quem chega a 100 pontos por um treino só recebe a conquista no próximo evento que pontuar.
- **`ranking_historico` sem uso:** a tabela existe e tem seed, mas nenhum código grava snapshots mensais.
- **Sem testes automatizados** e sem CI; a verificação é manual.

## Próximos passos

- Proteção CSRF nos formulários POST (hoje não há token).
- Escapar a saída em todas as views e filtrar fichas privadas por dono em `buscarPorId`.
- Mover credenciais do banco para variáveis de ambiente.
- Testes automatizados dos models de pontuação.

## Autor

Lucas Paton — [LinkedIn](https://www.linkedin.com/in/lucas-paton-120620268) · [GitHub](https://github.com/LucasPaton)
