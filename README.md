# Payments API

API REST para registrar e processar transações de pagamento, feita com Laravel 12.

O projeto simula o núcleo de um sistema de pagamentos: você cadastra uma cobrança (quem paga, quanto, por qual método), e depois pede para processá-la. O processamento não acontece na hora da requisição. Ele vai para uma fila e é executado em segundo plano, como acontece num sistema real que conversa com um gateway de pagamento. O resultado final é uma transação paga ou com falha.

O projeto também inclui uma tela simples para testar tudo pelo navegador, sem precisar de Postman ou `curl`.

## Sumário

1. [Como o sistema funciona](#como-o-sistema-funciona)
2. [Ciclo de vida de uma transação](#ciclo-de-vida-de-uma-transação)
3. [Como rodar](#como-rodar)
4. [Tela de teste](#tela-de-teste)
5. [Referência da API](#referência-da-api)
6. [Estrutura do código](#estrutura-do-código)
7. [Decisões de projeto](#decisões-de-projeto)
8. [Testes](#testes)
9. [Configuração](#configuração)
10. [Fora do escopo](#fora-do-escopo)

## Como o sistema funciona

O fluxo completo, do cadastro ao resultado:

```
Cliente                API                     Fila (banco)          Worker
   │                    │                          │                   │
   │ POST /transactions │                          │                   │
   │───────────────────>│ valida e salva           │                   │
   │<───────────────────│ 201, status = pending    │                   │
   │                    │                          │                   │
   │ POST .../process   │                          │                   │
   │───────────────────>│ pending → processing     │                   │
   │                    │ coloca o job na fila────>│                   │
   │<───────────────────│ 202 Accepted             │                   │
   │                    │                          │ entrega o job────>│
   │                    │                          │                   │ consulta o gateway
   │                    │                          │                   │ processing → paid
   │                    │                          │                   │   ou → failed
   │ GET /transactions/1│                          │                   │
   │───────────────────>│                          │                   │
   │<───────────────────│ status = paid            │                   │
```

Em palavras:

1. **Cadastro.** O cliente envia os dados da cobrança. A API valida e grava a transação com status `pending` (pendente). O cliente não escolhe o status, ele sempre começa como pendente.
2. **Pedido de processamento.** O cliente chama `POST /transactions/{id}/process`. A API muda o status para `processing` e coloca um job na fila. A resposta volta imediatamente com `202 Accepted`, que significa "recebi e vou tratar", não "já terminei".
3. **Processamento em segundo plano.** Um worker (`php artisan queue:work`) pega o job da fila e executa. O job pergunta a um gateway de pagamento simulado se aprova a cobrança. Se aprovar, a transação vira `paid`. Se recusar, vira `failed`.
4. **Consulta.** O cliente consulta a transação (ou a lista) e vê o status final.

Por que usar uma fila? Cobrar num gateway real pode demorar segundos ou falhar por instabilidade de rede. Se isso acontecesse dentro da requisição, o cliente ficaria esperando e uma falha derrubaria a resposta. Com a fila, a API responde rápido, e o job pode ser repetido automaticamente se algo der errado.

### O gateway simulado

Não existe integração real com nenhum banco ou operadora. A classe `PaymentGateway` apenas aprova qualquer valor até um limite (padrão R$ 50.000,00) e recusa o que passar disso. Isso torna o comportamento previsível e fácil de testar: para ver uma falha, crie uma transação acima do limite e processe.

## Ciclo de vida de uma transação

```
pending ──> processing ──> paid
                      └──> failed
```

| Status       | Significado                                         | Pode editar/excluir? | Pode processar? |
|--------------|-----------------------------------------------------|----------------------|-----------------|
| `pending`    | Criada, ainda não enviada para processamento        | Sim                  | Sim             |
| `processing` | Na fila ou sendo processada                         | Não                  | Não             |
| `paid`       | Aprovada pelo gateway                               | Não                  | Não             |
| `failed`     | Recusada pelo gateway ou todas as tentativas falharam | Não                | Não             |

Regras importantes:

- **Só se avança, nunca se volta.** `paid` e `failed` são estados finais. Qualquer transição fora do desenho acima é rejeitada.
- **Só transações pendentes podem ser editadas ou removidas.** Depois que o processamento começa, os dados da cobrança ficam congelados.
- **Duas requisições simultâneas não processam a mesma transação duas vezes.** A mudança de status é condicionada ao status atual no banco, então só uma das duas vence.
- **O job é seguro contra repetição.** Se a fila entregar o mesmo job duas vezes, a segunda execução percebe que a transação não está mais em `processing` e não faz nada.
- **Tentativas e falha final.** Se o job lançar uma exceção, ele é repetido até 3 vezes, com espera de 5 e depois 30 segundos. Esgotadas as tentativas, a transação é marcada como `failed` e o erro vai para o log.

## Como rodar

Requisitos: PHP 8.2 ou superior, Composer e a extensão SQLite do PHP. Usando o Laravel Herd, tudo isso já vem instalado.

```bash
git clone https://github.com/CarlosSantanaM/laravel-payments-api.git
cd laravel-payments-api

composer install
cp .env.example .env
php artisan key:generate

touch database/database.sqlite     # no Windows: type nul > database\database.sqlite
php artisan migrate --seed         # cria as tabelas e 28 transações de exemplo
```

Depois suba o servidor e o worker da fila, cada um em um terminal:

```bash
php artisan serve                  # http://localhost:8000
php artisan queue:work             # processa os jobs
```

Ou os dois de uma vez:

```bash
composer dev
```

Sem o worker rodando, as transações enviadas para processamento ficam paradas em `processing`, porque ninguém está consumindo a fila.

Se você usa o Laravel Herd, o site já fica disponível em `http://nome-da-pasta.test`, e só o worker precisa ser iniciado.

## Tela de teste

Abra a raiz do site (`/`). A página oferece:

- um formulário para criar transações;
- uma tabela com filtros por status e método, e paginação;
- botões para processar e excluir (ativos só para transações pendentes);
- atualização automática a cada 4 segundos, para você ver o status mudar de `processing` para `paid` ou `failed` sem recarregar.

Ela é só HTML e JavaScript puro, em `resources/views/transactions.blade.php`, e usa a mesma API descrita abaixo.

Roteiro para testar:

1. Crie uma transação de R$ 100,00. Ela aparece como Pendente.
2. Clique em Processar. Ela vira Processando e, em poucos segundos, Pago.
3. Crie outra de R$ 60.000,00 e processe. Ela termina como Falhou, porque o gateway simulado recusa valores acima de R$ 50.000,00.
4. Tente excluir uma transação paga: o botão está desabilitado, e a API também recusaria.

## Referência da API

Todas as rotas ficam sob `/api` e respondem JSON. Para receber erros de validação em JSON usando `curl`, envie o cabeçalho `Accept: application/json`.

| Método | Rota                         | Descrição                                | Sucesso |
|--------|------------------------------|------------------------------------------|---------|
| GET    | `/transactions`              | Lista paginada, com filtros              | 200     |
| POST   | `/transactions`              | Cria uma transação pendente              | 201     |
| GET    | `/transactions/{id}`         | Exibe uma transação                      | 200     |
| PUT    | `/transactions/{id}`         | Atualiza (somente se `pending`)          | 200     |
| DELETE | `/transactions/{id}`         | Remove (somente se `pending`)            | 204     |
| POST   | `/transactions/{id}/process` | Envia para a fila (somente se `pending`) | 202     |

### Campos de uma transação

| Campo                | Tipo         | Regras                                                          |
|----------------------|--------------|-----------------------------------------------------------------|
| `payer_name`         | texto        | Obrigatório, até 255 caracteres                                 |
| `payer_document`     | texto        | Opcional, até 20 caracteres                                     |
| `amount`             | número       | Obrigatório, de 0,01 até 99.999.999,99                          |
| `method`             | texto        | Obrigatório: `pix`, `boleto`, `credit_card` ou `debit_card`     |
| `description`        | texto        | Opcional, até 255 caracteres                                    |
| `external_reference` | texto        | Opcional, até 100 caracteres, único. Não pode ser alterado depois de criado |
| `status`             | somente leitura | `pending`, `processing`, `paid` ou `failed`                  |
| `processed_at`       | somente leitura | Preenchido quando a transação vira `paid` ou `failed`        |

### Listar

```bash
curl "http://localhost:8000/api/transactions?status=paid&method=pix&per_page=5"
```

Parâmetros opcionais: `status`, `method` e `per_page` (de 1 a 100, padrão 10). A ordem é da mais recente para a mais antiga. Valores inválidos retornam `422`.

A resposta traz `data` (os itens), `links` e `meta` (página atual, total, última página).

### Criar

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

### Processar

```bash
curl -X POST http://localhost:8000/api/transactions/1/process -H "Accept: application/json"
```

Resposta `202`:

```json
{
  "message": "Transação enviada para processamento.",
  "data": { "id": 1, "status": "processing" }
}
```

(o objeto `data` completo traz todos os campos.)

### Erros

| Código | Quando acontece                                                       |
|--------|-----------------------------------------------------------------------|
| 404    | A transação não existe                                                |
| 422    | Dados inválidos, ou ação não permitida para o status atual            |

Exemplo de erro de validação:

```json
{
  "message": "The amount field must be at least 0.01.",
  "errors": { "amount": ["The amount field must be at least 0.01."] }
}
```

Exemplo de ação não permitida (tentar excluir uma transação paga):

```json
{ "message": "Só podem ser removidas transações pendentes." }
```

## Estrutura do código

```
app/
├── Enums/
│   ├── PaymentMethod.php            métodos aceitos (pix, boleto, cartões)
│   └── TransactionStatus.php        status e regras de transição
├── Exceptions/
│   └── InvalidTransactionTransition.php
├── Http/
│   ├── Controllers/
│   │   └── TransactionController.php
│   ├── Requests/                    validação de entrada
│   │   ├── ListTransactionsRequest.php
│   │   ├── StoreTransactionRequest.php
│   │   └── UpdateTransactionRequest.php
│   └── Resources/
│       └── TransactionResource.php  formato do JSON de saída
├── Jobs/
│   └── ProcessTransactionJob.php    processamento em segundo plano
├── Models/
│   └── Transaction.php
└── Services/
    └── PaymentGateway.php           gateway simulado

config/payments.php                  limite do gateway e itens por página
database/                            migrations, factory e seeder
routes/api.php                       rotas da API
resources/views/transactions.blade.php   tela de teste
tests/                               testes com Pest
```

Cada peça tem uma responsabilidade:

- **Controller:** recebe a requisição, chama o que for preciso e devolve a resposta. Não contém regras de validação.
- **Requests:** decidem se os dados de entrada são válidos antes de chegarem ao controller.
- **Resource:** define como a transação aparece no JSON (valor como número, datas no formato ISO 8601).
- **Enums:** `TransactionStatus` sabe para quais estados cada status pode ir. Assim a regra do ciclo de vida fica num único lugar.
- **Model:** guarda os dados, o filtro da listagem e o método `transitionTo()`, que é o único caminho para mudar o status.
- **Job:** pega a transação da fila, consulta o gateway e grava o resultado.
- **Service:** isola a "conversa com o gateway". Para integrar um gateway real, basta trocar essa classe.

## Decisões de projeto

- **Enums em vez de texto solto.** Evita erros de digitação em `'paid'` ou `'pending'` espalhados pelo código e permite validar entradas com `Rule::enum`.
- **Status não é preenchível em massa.** O campo `status` fica fora do `$fillable` do model. Quem chama a API não consegue criar uma transação já paga: o status só muda por `transitionTo()`.
- **Mudança de status atômica.** O `UPDATE` inclui `WHERE status = <status atual>`. Se outra requisição mudou o status no meio do caminho, nenhuma linha é atualizada e a transição é recusada.
- **Resposta `202` no processamento.** O trabalho ainda não terminou quando a API responde, então `202 Accepted` é mais correto do que `200`.
- **Índices no banco.** `status`, `method` e `created_at` têm índice, porque são usados nos filtros e na ordenação da listagem.
- **Configuração fora do código.** O limite do gateway e o tamanho da página vêm de `config/payments.php`, que lê o `.env`.

## Testes

```bash
php artisan test
```

A suíte usa Pest com um banco SQLite em memória, então não toca nos seus dados. Ela cobre:

- criação, leitura, edição e exclusão, incluindo as validações;
- filtros e paginação da listagem;
- bloqueio de edição, exclusão e processamento fora do status `pending`;
- o job: aprovação, recusa pelo gateway, execução repetida e esgotamento de tentativas;
- as transições de status permitidas e a proteção contra transição duplicada.

## Configuração

Variáveis do `.env` específicas do projeto:

| Variável                 | Padrão  | Descrição                                       |
|--------------------------|---------|-------------------------------------------------|
| `PAYMENTS_GATEWAY_LIMIT` | `50000` | Valor máximo que o gateway simulado aprova      |
| `PAYMENTS_PER_PAGE`      | `10`    | Itens por página quando `per_page` não é enviado |
| `QUEUE_CONNECTION`       | `database` | Onde os jobs ficam guardados até o worker pegar |

## Fora do escopo

Este é um projeto de portfólio, então ficaram de fora de propósito: autenticação, controle de acesso, limite de requisições, integração com gateways reais e deploy.
