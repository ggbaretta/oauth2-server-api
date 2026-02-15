# Laravel API

API REST robusta construída com Laravel 12, incluindo autenticação OAuth2, 2FA, verificação de email, CRUD de usuários com soft deletes e documentação OpenAPI.

## Recursos

- **Autenticação OAuth2** via Laravel Passport
- **Two-Factor Authentication (2FA)** com TOTP (Google Authenticator, Authy)
- **Verificação de Email**
- **CRUD de Usuários** com paginação, busca e ordenação
- **Soft Deletes** com restauração
- **Políticas de Autorização** (Policies)
- **Rate Limiting** configurável
- **Sanitização de Input**
- **Logs de Auditoria** (API, segurança, models)
- **Arquitetura em camadas** (Repository + Service Pattern)
- **Documentação OpenAPI/Swagger**

## Requisitos

- PHP 8.2+
- Composer
- MySQL/PostgreSQL/SQLite
- Redis (opcional, para cache/queue)

## Instalação

```bash
# Clonar repositório
git clone <repo-url>
cd <projeto>

# Instalar dependências
composer install

# Configurar ambiente
cp .env.example .env
php artisan key:generate

# Configurar banco de dados no .env
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=laravel
# DB_USERNAME=root
# DB_PASSWORD=

# Executar migrations
php artisan migrate

# Configurar Passport
php artisan passport:install
php artisan passport:client --personal
```

### Com Laravel Sail (Docker)

```bash
./vendor/bin/sail up -d
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan passport:install
./vendor/bin/sail artisan passport:client --personal
```

## Configuração

### Email (`.env`)

```env
MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
MAIL_FROM_ADDRESS="noreply@seuapp.com"
MAIL_FROM_NAME="${APP_NAME}"
```

### Rate Limiting

Configurado em `routes/api.php`:
- Login/Register: 5 requisições/minuto por IP
- API autenticada: 60 requisições/minuto por usuário

## Estrutura do Projeto

```
app/
├── Http/
│   ├── Controllers/Api/
│   │   ├── AuthController.php          # Login, registro, logout
│   │   ├── EmailVerificationController.php
│   │   ├── TwoFactorController.php     # 2FA
│   │   └── UserController.php          # CRUD usuários
│   ├── Middleware/
│   │   ├── EnsureEmailIsVerified.php
│   │   ├── LogApiRequests.php
│   │   └── SanitizeInput.php
│   ├── Requests/                       # Form Requests (validação)
│   └── Resources/                      # API Resources
├── Models/
│   └── User.php
├── Policies/
│   └── UserPolicy.php
├── Repositories/
│   ├── Contracts/
│   │   └── RepositoryInterface.php
│   ├── BaseRepository.php
│   └── UserRepository.php
├── Services/
│   ├── Contracts/
│   │   └── ServiceInterface.php
│   ├── BaseService.php
│   └── UserService.php
├── Traits/
│   ├── ApiResponse.php                 # Respostas padronizadas
│   ├── Auditable.php                   # Log de alterações
│   └── Filterable.php                  # Busca/filtros/ordenação
└── Providers/
    ├── AuthServiceProvider.php
    └── RepositoryServiceProvider.php

docs/
├── API.md                              # Documentação Markdown
└── openapi.yaml                        # Especificação OpenAPI 3.0

config/
└── logging.php                         # Canais: audit, api, security
```

## Endpoints da API

### Autenticação

| Método | Endpoint | Descrição | Auth |
|--------|----------|-----------|------|
| POST | `/api/register` | Registrar usuário | Não |
| POST | `/api/login` | Login | Não |
| POST | `/api/logout` | Logout | Sim |
| GET | `/api/me` | Dados do usuário | Sim |

### Verificação de Email

| Método | Endpoint | Descrição | Auth |
|--------|----------|-----------|------|
| GET | `/api/email/verify/{id}/{hash}` | Verificar email | Não |
| POST | `/api/email/send-verification` | Enviar verificação | Sim |
| POST | `/api/email/resend` | Reenviar verificação | Sim |

### Two-Factor Authentication

| Método | Endpoint | Descrição | Auth |
|--------|----------|-----------|------|
| POST | `/api/2fa/enable` | Iniciar ativação | Sim + Email |
| POST | `/api/2fa/confirm` | Confirmar ativação | Sim + Email |
| POST | `/api/2fa/disable` | Desativar | Sim + Email |
| POST | `/api/2fa/recovery-codes` | Regenerar códigos | Sim + Email |

### Usuários

| Método | Endpoint | Descrição | Auth | Permissão |
|--------|----------|-----------|------|-----------|
| GET | `/api/users` | Listar | Sim + Email | Todos |
| POST | `/api/users` | Criar | Sim + Email | Admin |
| GET | `/api/users/{id}` | Ver | Sim + Email | Próprio/Admin |
| PUT | `/api/users/{id}` | Atualizar | Sim + Email | Próprio/Admin |
| DELETE | `/api/users/{id}` | Soft delete | Sim + Email | Admin |
| GET | `/api/users-trashed` | Listar lixeira | Sim + Email | Admin |
| POST | `/api/users/{id}/restore` | Restaurar | Sim + Email | Admin |
| DELETE | `/api/users/{id}/force` | Excluir permanente | Sim + Email | Admin |

### Query Parameters (GET /api/users)

```
?search=joao              # Busca por nome/email
&sort=created_at          # Ordenar por campo
&direction=desc           # Direção (asc/desc)
&per_page=20              # Itens por página
```

## Autenticação

A API usa OAuth2 Bearer Token. Inclua o token no header:

```
Authorization: Bearer {access_token}
```

### Fluxo de Login com 2FA

1. `POST /api/login` com email/senha
2. Se 2FA ativo, retorna `403` com `two_factor_required: true`
3. Repetir login incluindo `two_factor_code`

```json
{
  "email": "user@email.com",
  "password": "senha123",
  "two_factor_code": "123456"
}
```

## Formato de Resposta

### Sucesso

```json
{
  "success": true,
  "message": "Operação realizada",
  "data": { ... }
}
```

### Erro

```json
{
  "success": false,
  "message": "Descrição do erro",
  "errors": { ... }
}
```

## Códigos de Resposta

| Código | Descrição |
|--------|-----------|
| 200 | Sucesso |
| 201 | Criado |
| 400 | Requisição inválida |
| 401 | Não autenticado |
| 403 | Acesso negado / Email não verificado |
| 404 | Não encontrado |
| 422 | Dados inválidos |
| 429 | Rate limit excedido |

## Logs

Os logs são armazenados em `storage/logs/`:

| Arquivo | Descrição | Retenção |
|---------|-----------|----------|
| `audit.log` | Criação/atualização/exclusão de models | 90 dias |
| `api.log` | Todas as requisições API | 30 dias |
| `security.log` | Tentativas de acesso não autorizado | 90 dias |

## Documentação

- **Markdown**: `docs/API.md`
- **OpenAPI 3.0**: `docs/openapi.yaml`

### Swagger UI

```bash
# Gerar documentação
php artisan l5-swagger:generate

# Acessar
http://localhost/api/documentation
```

Ou importe `docs/openapi.yaml` no [Swagger Editor](https://editor.swagger.io).

## Arquitetura

### Repository Pattern

```php
// Uso no Service
$this->repository->filter($filters)->search($term)->paginate(15);
```

### Service Layer

```php
// Uso no Controller
$user = $this->userService->create($data);
```

### Traits

```php
// Model com busca, filtros e ordenação
class User extends Authenticatable
{
    use Filterable, Auditable;
    
    protected array $searchable = ['name', 'email'];
    protected array $sortable = ['id', 'name', 'created_at'];
}
```

### API Response

```php
// No Controller
return $this->success($data, 'Mensagem');
return $this->created($data);
return $this->error('Erro', 400);
return $this->notFound();
```

## Criando um Admin

```bash
php artisan tinker
>>> User::first()->update(['is_admin' => true])
```

## Testes

```bash
php artisan test
```

## Comandos Úteis

```bash
# Limpar cache
php artisan optimize:clear

# Listar rotas
php artisan route:list --path=api

# Gerar documentação Swagger
php artisan l5-swagger:generate
```

## Segurança

- Senhas hasheadas com bcrypt
- Tokens OAuth2 com expiração
- 2FA com TOTP (RFC 6238)
- Códigos de recuperação criptografados
- Rate limiting por IP/usuário
- Sanitização de input (XSS)
- Logs de tentativas de acesso
- Soft deletes (dados não são perdidos)

## Licença

MIT
