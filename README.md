# Laravel Workers — Async Queue with Redis & PostgreSQL

Projeto de estudo e referência que demonstra o uso de **filas assíncronas** no Laravel 11 com **Redis** como broker de mensagens e **PostgreSQL** para auditoria dos jobs processados, tudo orquestrado via **Docker Compose**.

A ideia central é mostrar como desacoplar o processamento de tarefas pesadas (envio de e-mail, notificações push, webhooks, etc.) do ciclo de vida de uma requisição HTTP — respondendo ao cliente em milissegundos enquanto um worker dedicado consome a fila em background.

---

## Arquitetura

```
┌─────────────┐   POST /api/notifications   ┌────────────────────┐
│   Cliente   │ ────────────────────────▶   │  app (PHP-FPM)     │
└─────────────┘                             │  Nginx → :8000     │
                                            └────────┬───────────┘
                                                     │ dispatch()
                                            ┌────────▼───────────┐
                                            │  Redis :6379       │
                                            │  (fila de jobs)    │
                                            └────────┬───────────┘
                                                     │ queue:work
                                            ┌────────▼───────────┐
                                            │  worker (PHP CLI)  │
                                            │  ProcessNotification│
                                            └────────┬───────────┘
                                                     │ INSERT/UPDATE
                                            ┌────────▼───────────┐
                                            │  PostgreSQL :5432  │
                                            │  notification_logs │
                                            └────────────────────┘
```

---

## Stack

| Tecnologia | Versão | Função |
|---|---|---|
| Laravel | 11 | Framework PHP |
| PHP | 8.3 (Alpine) | Runtime |
| Redis | 7 | Broker de filas |
| PostgreSQL | 16 | Banco de dados / auditoria |
| Nginx | Alpine | Proxy reverso |
| Docker Compose | v2 | Orquestração |

---

## Serviços Docker

| Serviço | Imagem | Porta | Função |
|---|---|---|---|
| `nginx` | nginx:alpine | `8000` | Proxy reverso para PHP-FPM |
| `app` | PHP 8.3-fpm (custom) | — | Aplicação Laravel |
| `worker` | PHP 8.3-fpm (custom) | — | Consumidor da fila Redis |
| `redis` | redis:7-alpine | `6379` | Broker de mensagens |
| `postgres` | postgres:16-alpine | `5432` | Banco de dados |

---

## Pré-requisitos

- [Docker](https://docs.docker.com/get-docker/) 20+
- [Docker Compose](https://docs.docker.com/compose/) v2+

Não é necessário ter PHP, Composer ou Redis instalados localmente.

---

## Como executar

### 1. Clone o repositório

```bash
git clone https://github.com/eduardoeliasap/laravel_worker.git
cd laravel_worker
```

### 2. Suba o ambiente

```bash
docker compose up -d --build
```

Na primeira execução o Docker irá:
- Construir a imagem PHP 8.3 com as extensões `pdo_pgsql` e `phpredis`
- Baixar as imagens do Redis, PostgreSQL e Nginx
- Iniciar todos os serviços

### 3. Execute as migrations

```bash
docker compose exec app php artisan migrate
```

Isso cria a tabela `notification_logs` no PostgreSQL.

### 4. Verifique se tudo está rodando

```bash
docker compose ps
```

Todos os serviços devem aparecer como `healthy` ou `running`.

---

## Como usar

### Disparar uma notificação

```bash
curl -X POST http://localhost:8000/api/notifications \
  -H "Content-Type: application/json" \
  -d '{
    "id": "notif-001",
    "type": "email",
    "recipient": "usuario@exemplo.com",
    "message": "Seu pedido foi confirmado!"
  }'
```

Resposta (`202 Accepted`):
```json
{
  "status": "queued",
  "message": "Notificação adicionada à fila com sucesso.",
  "payload": { ... }
}
```

### Acompanhar o worker em tempo real

```bash
docker compose logs -f worker
```

### Consultar os registros no PostgreSQL

```bash
docker compose exec postgres psql -U workers -d workers_db -c \
  "SELECT id, status, type, recipient, attempt, started_at, finished_at FROM notification_logs ORDER BY id DESC;"
```

---

## Como o fluxo funciona

1. O cliente faz um `POST /api/notifications`
2. O **Nginx** recebe e encaminha para o **PHP-FPM** via FastCGI
3. O `NotificationController` valida o payload e chama `ProcessNotification::dispatch()`
4. O Laravel serializa o job e executa um `LPUSH` no **Redis** — a requisição retorna `202` imediatamente
5. O **worker** (`queue:work`) está em modo `BLPOP`, aguardando jobs na fila
6. Ao receber o job, o worker instancia `ProcessNotification`, cria um registro `processing` no **PostgreSQL** e executa o `handle()`
7. Ao finalizar, atualiza o registro para `done` (ou `failed` em caso de erro)

---

## Estrutura do projeto

```
.
├── docker/
│   ├── app/
│   │   ├── Dockerfile              # PHP 8.3 + pdo_pgsql + phpredis
│   │   └── worker-entrypoint.sh   # Script de inicialização do worker
│   └── nginx/
│       └── default.conf           # Configuração do Nginx
├── src/                           # Aplicação Laravel 11
│   ├── app/
│   │   ├── Http/Controllers/
│   │   │   └── NotificationController.php
│   │   ├── Jobs/
│   │   │   └── ProcessNotification.php
│   │   └── Models/
│   │       └── NotificationLog.php
│   ├── database/migrations/
│   │   └── ..._create_notification_logs_table.php
│   └── routes/
│       └── api.php
└── docker-compose.yml
```

---

## Tabela `notification_logs`

| Coluna | Tipo | Descrição |
|---|---|---|
| `id` | bigint | PK auto-incremento |
| `job_uuid` | uuid | UUID gerado pelo Laravel Queue |
| `status` | string | `processing` · `done` · `failed` |
| `type` | string | Tipo da notificação (`email`, `push`…) |
| `recipient` | string | Destinatário |
| `payload` | jsonb | Payload completo do job |
| `attempt` | tinyint | Número da tentativa |
| `error_message` | text | Mensagem de erro (quando `failed`) |
| `started_at` | timestamp | Início do processamento |
| `finished_at` | timestamp | Fim do processamento |

---

## Factories & Seeders

O projeto utiliza **Factories** do Laravel para gerar dados falsos e realistas, úteis para popular o ambiente de desenvolvimento e escrever testes automatizados.

### Seeder — popular o banco com massa de dados

```bash
# Rodar apenas o seeder de notificações
docker compose exec app php artisan db:seed --class=NotificationLogSeeder

# Rodar todos os seeders
docker compose exec app php artisan db:seed

# Limpar o banco e reseedar do zero
docker compose exec app php artisan migrate:fresh --seed
```

O `NotificationLogSeeder` cria 70 registros distribuídos em quatro cenários:

| State | Quantidade | Descrição |
|---|---|---|
| `done` | 40 | Jobs concluídos em primeira tentativa |
| `retried` | 15 | Jobs concluídos após 2 ou 3 tentativas |
| `failed` | 10 | Jobs que esgotaram as tentativas e falharam |
| `processing` | 5 | Jobs simulando estado "em andamento" |

> **Atenção:** os registros `processing` criados pelo Seeder são apenas dados falsos inseridos diretamente no banco para fins de teste — não há nenhum job real associado no Redis e o worker nunca os processará. Para ver o ciclo completo real (`processing` → `done`), dispare um job via `POST /api/notifications`.

### Usar a Factory diretamente (Tinker ou Testes)

```bash
docker compose exec app php artisan tinker
```

```php
// 1 registro com estado padrão (done)
App\Models\NotificationLog::factory()->create();

// 10 registros que falharam
App\Models\NotificationLog::factory()->count(10)->failed()->create();

// 5 registros em processamento
App\Models\NotificationLog::factory()->count(5)->processing()->create();

// 20 registros que precisaram de retry mas concluíram
App\Models\NotificationLog::factory()->count(20)->retried()->create();
```

### States disponíveis

| State | `status` | `attempt` | `error_message` | `finished_at` |
|---|---|---|---|---|
| `done()` | `done` | 1 | `null` | preenchido |
| `failed()` | `failed` | 2 ou 3 | mensagem de erro | preenchido |
| `processing()` | `processing` | 1 | `null` | `null` |
| `retried()` | `done` | 2 ou 3 | `null` | preenchido |

---

## Comandos úteis

```bash
# Ver logs de todos os serviços
docker compose logs -f

# Monitorar operações no Redis em tempo real
redis-cli -h 127.0.0.1 -p 6379 MONITOR

# Reprocessar jobs com falha
docker compose exec app php artisan queue:retry all

# Listar jobs com falha
docker compose exec app php artisan queue:failed

# Parar o ambiente
docker compose down

# Parar e remover volumes (apaga dados do PostgreSQL)
docker compose down -v
```

