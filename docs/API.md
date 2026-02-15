# API Documentation

Base URL: `/api`

## Autenticação

A API usa OAuth2 via Laravel Passport. Inclua o token no header:
```
Authorization: Bearer {access_token}
```

---

## Endpoints Públicos

### POST /register
Registra novo usuário.

**Body:**
```json
{
  "name": "João Silva",
  "email": "joao@email.com",
  "password": "senha123",
  "password_confirmation": "senha123"
}
```

**Response 201:**
```json
{
  "success": true,
  "message": "Usuário registrado. Verifique seu e-mail",
  "data": {
    "user": { ... },
    "access_token": "eyJ...",
    "token_type": "Bearer"
  }
}
```

### POST /login
Autentica usuário.

**Body:**
```json
{
  "email": "joao@email.com",
  "password": "senha123",
  "two_factor_code": "123456"  // opcional, se 2FA ativo
}
```

**Response 200:**
```json
{
  "success": true,
  "message": "Login realizado com sucesso",
  "data": {
    "user": { ... },
    "access_token": "eyJ...",
    "token_type": "Bearer"
  }
}
```

**Response 403 (2FA necessário):**
```json
{
  "success": false,
  "message": "Código 2FA necessário",
  "errors": { "two_factor_required": true }
}
```

---

## Verificação de Email

### GET /email/verify/{id}/{hash}
Verifica email (link enviado por email).

### POST /email/send-verification
Envia email de verificação. **Requer autenticação.**

### POST /email/resend
Reenvia email de verificação. **Requer autenticação.**

---

## Endpoints Autenticados

### POST /logout
Revoga token atual.

### GET /me
Retorna dados do usuário autenticado.

---

## Two-Factor Authentication (2FA)

**Requer email verificado.**

### POST /2fa/enable
Inicia ativação do 2FA.

**Response:**
```json
{
  "success": true,
  "message": "Escaneie o QR Code...",
  "data": {
    "secret": "JBSWY3DPEHPK3PXP",
    "qr_code_url": "otpauth://totp/..."
  }
}
```

### POST /2fa/confirm
Confirma ativação do 2FA.

**Body:**
```json
{ "code": "123456" }
```

**Response:**
```json
{
  "success": true,
  "message": "2FA ativado com sucesso",
  "data": {
    "recovery_codes": ["abc123", "def456", ...]
  }
}
```

### POST /2fa/disable
Desativa 2FA.

**Body:**
```json
{ "code": "123456" }
```

### POST /2fa/recovery-codes
Regenera códigos de recuperação.

**Body:**
```json
{ "code": "123456" }
```

---

## Users CRUD

**Requer email verificado.**

### GET /users
Lista usuários (paginado).

**Query params:**
- `search` - Busca por nome/email
- `sort` - Campo para ordenação (id, name, email, created_at, updated_at)
- `direction` - asc ou desc
- `per_page` - Itens por página (default: 15)

**Response:**
```json
{
  "success": true,
  "data": {
    "data": [ ... ],
    "links": { ... },
    "meta": { ... }
  }
}
```

### POST /users
Cria usuário. **Admin only.**

**Body:**
```json
{
  "name": "Maria",
  "email": "maria@email.com",
  "password": "senha123"
}
```

### GET /users/{id}
Retorna usuário. Usuário comum só vê próprio perfil.

### PUT /users/{id}
Atualiza usuário. Usuário comum só atualiza próprio perfil.

**Body:**
```json
{
  "name": "Novo Nome",
  "email": "novo@email.com",
  "password": "novasenha"  // opcional
}
```

### DELETE /users/{id}
Move usuário para lixeira (soft delete). **Admin only.**

---

## Soft Deletes (Admin only)

### GET /users-trashed
Lista usuários na lixeira.

### POST /users/{id}/restore
Restaura usuário da lixeira.

### DELETE /users/{id}/force
Exclui usuário permanentemente.

---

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

---

## Rate Limiting

- Login/Register: 5 req/min por IP
- API autenticada: 60 req/min por usuário

---

## Formato de Resposta

**Sucesso:**
```json
{
  "success": true,
  "message": "Mensagem opcional",
  "data": { ... }
}
```

**Erro:**
```json
{
  "success": false,
  "message": "Descrição do erro",
  "errors": { ... }  // opcional
}
```

---

## User Resource

```json
{
  "id": 1,
  "name": "João Silva",
  "email": "joao@email.com",
  "is_admin": false,
  "email_verified_at": "2026-02-15T14:30:00.000Z",
  "two_factor_enabled": true,
  "created_at": "2026-02-15T10:00:00.000Z",
  "updated_at": "2026-02-15T14:30:00.000Z",
  "deleted_at": null
}
```
