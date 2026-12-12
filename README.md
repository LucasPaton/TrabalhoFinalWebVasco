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

- **MVC e roteador próprios, sem framework**: o objetivo do trabalho era demonstrar a separação de responsabilidades, e a tabela de rotas com regex cobre o necessário.
- **PDO com prepared statements e singleton de conexão**: evita SQL injection e reaproveita uma conexão por requisição.
- **Ficha separada de treino realizado**: finalizar no tracker cria um novo treino público a partir da ficha, assim o feed mostra só o que foi executado e a ficha continua como template privado.
- **Pontuação centralizada em `UsuarioModel::adicionarPontos`**: os eventos chamam o mesmo método, que também dispara a conquista "Lenda dos Gomos" ao atingir 100 pontos.
- **Entrada e saída tratadas em camadas**: `Validator::sanitize` na entrada, `htmlspecialchars` nas views, upload da foto do treino restrito a jpg, jpeg, png e gif, com limite de 5 MB.

## Próximos passos

- Proteção CSRF nos formulários POST (hoje não há token).
- Mover credenciais do banco para variáveis de ambiente.
- Testes automatizados dos models de pontuação.

## Autor

Lucas Paton — [LinkedIn](https://www.linkedin.com/in/lucas-paton-120620268) · [GitHub](https://github.com/LucasPaton)
