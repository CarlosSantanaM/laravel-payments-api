# Payments API

API REST de transações de pagamento feita com Laravel 12. Permite cadastrar, consultar, editar e remover transações, e enviar uma transação para processamento assíncrono por fila.

## Stack

- PHP 8.2+ e Laravel 12
- SQLite (padrão), com filas no driver `database`
- Pest para testes

## Instalação

```bash
git clone https://github.com/CarlosSantanaM/laravel-payments-api.git
cd laravel-payments-api
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Para processar as transações enviadas, mantenha um worker rodando em outro terminal:

```bash
php artisan queue:work
```

## Tela de teste

A rota `/` exibe uma página simples para criar, filtrar, processar e excluir transações usando a própria API. A lista é atualizada a cada 4 segundos, então o worker da fila precisa estar rodando para ver o status mudar de `processing` para `paid` ou `failed`.

## Endpoints

Todas as rotas ficam sob `/api` e respondem em JSON.

| Método | Rota                              | Descrição                           |
|--------|-----------------------------------|-------------------------------------|
| GET    | `/transactions`                   | Lista paginada, com filtros         |
| POST   | `/transactions`                   | Cria uma transação                  |
| GET    | `/transactions/{id}`              | Exibe uma transação                 |
| PUT    | `/transactions/{id}`              | Atualiza (somente se `pending`)     |
| DELETE | `/transactions/{id}`              | Remove (somente se `pending`)       |
| POST   | `/transactions/{id}/process`      | Envia para a fila de processamento  |

### Listagem

Parâmetros opcionais: `status` (`pending`, `processing`, `paid`, `failed`), `method` (`pix`, `boleto`, `credit_card`, `debit_card`) e `per_page` (1 a 100, padrão 10).

```bash
curl "http://localhost:8000/api/transactions?status=paid&method=pix&per_page=5"
```

### Criação

```bash
curl -X POST http://localhost:8000/api/transactions \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{
    "payer_name": "Maria Silva",
    "payer_document": "12345678900",
    "amount": 150.50,
    "method": "pix",
    "description": "Pedido #1",
    "external_reference": "ORD-001"
  }'
```

Resposta `201`:

```json
{
  "data": {
    "id": 1,
    "payer_name": "Maria Silva",
    "payer_document": "12345678900",
    "amount": 150.5,
    "method": "pix",
    "status": "pending",
    "description": "Pedido #1",
    "external_reference": "ORD-001",
    "processed_at": null,
    "created_at": "2025-11-20T14:00:00+00:00",
    "updated_at": "2025-11-20T14:00:00+00:00"
  }
}
```

### Processamento

`POST /api/transactions/{id}/process` muda o status para `processing` e dispara um job. O job consulta um gateway simulado, que aprova valores até `PAYMENTS_GATEWAY_LIMIT` e recusa os demais.

O ciclo de vida de uma transação é:

```
pending → processing → paid
                     ↘ failed
```

O job tenta até 3 vezes. Se todas falharem, a transação é marcada como `failed`.

## Testes

```bash
php artisan test
```

## Estrutura

```
app/
├── Enums/          status e método de pagamento
├── Http/
│   ├── Controllers/
│   ├── Requests/   validação
│   └── Resources/  formato das respostas
├── Jobs/           processamento assíncrono
├── Models/
└── Services/       gateway simulado
```
