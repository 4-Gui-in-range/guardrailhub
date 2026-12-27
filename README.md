# GuardrailHub

Approval Hub para ações críticas de agentes de IA e gateway de LLM com sanitização de PII, orçamento e fallback. O serviço recebe a intenção, aplica a política de risco, exige aprovação humana quando necessário e devolve o resultado por webhook assinado. O proxy de chat fica entre a aplicação e os provedores, mascara dados sensíveis e controla custo.

![Fila de aprovação do GuardrailHub: reembolso de R$ 5.000 aguardando decisão humana](docs/guardrailhub-painel.svg)

## Stack

- PHP 8.3+
- Laravel 13
- MySQL
- Redis
- Docker

## Fluxograma do Approval Hub

```mermaid
flowchart TD
    A["Agente de IA\nPOST /api/v1/actions\nIdempotency-Key"] --> B{"Chave já existe?"}
    B -- Sim --> B1["Retorna a ação original"]
    B -- Não --> C["PolicyEngine\nrisco e valor"]
    C -- Baixo risco --> D["AUTO_APPROVED"]
    C -- Alto risco --> E["PENDING_APPROVAL"]
    E --> F["Notifica aprovador\nPainel, WebPush, Slack ou Discord"]
    F --> G{"Decisão humana"}
    G -- Rejeitar com motivo --> H["REJECTED"]
    G -- Aprovar --> I["APPROVED"]
    G -- SLA expirado --> H
    D --> J["Fila Redis"]
    I --> J
    J --> K["Webhook HMAC-SHA256 + timestamp"]
    K --> L{"Callback 2xx?"}
    L -- Sim --> M["DELIVERED"]
    L -- Timeout ou 5xx --> N{"Tentativas < 3?"}
    N -- Sim --> O["Retry com backoff"] --> K
    N -- Não --> P["FAILED_DLQ"]
    P --> Q["Reprocessamento no painel"] --> J
```

## Fluxograma do gateway

```mermaid
flowchart TD
    A["POST /api/v1/gateway/chat\nX-Tenant-Key"] --> B{"Tenant válido e ativo?"}
    B -- Não --> B1["401"]
    B -- Sim --> C{"Rate limit e orçamento"}
    C -- Estourou --> C1["429"]
    C -- Ok --> D["Mascara PII e guarda mapa no Redis"]
    D --> E{"Circuito do primário aberto?"}
    E -- Sim --> G["Provedor de fallback"]
    E -- Não --> F["Provedor primário"]
    F -- 429, 5xx ou timeout --> H["Registra falha e abre o circuito após o limiar"]
    H --> G
    F -- Sucesso --> I["Restaura PII e registra uso"]
    G --> I
```

## Decisões

**Idempotência por agente.** `POST /api/v1/actions` exige `Idempotency-Key`. A combinação agente + chave é única. Replay devolve a ação original e não dispara webhook nem notificação de novo.

**PolicyEngine com padrão seguro.** Tipo sem política, `requires_human` ou valor acima de `max_auto_approve_amount` vai para `PENDING_APPROVAL`. Só passa sozinha a ação com política explícita e valor dentro do teto.

**Estados explícitos.** O ciclo usa enum: `AUTO_APPROVED`, `PENDING_APPROVAL`, `APPROVED`, `REJECTED`, `DELIVERED`, `FAILED_DLQ`. O webhook só sai de `AUTO_APPROVED` ou `APPROVED`.

**Dois tipos de credencial.** O agente autentica com Bearer e hash SHA-256 da chave. O aprovador usa sessão no painel ou token Sanctum. O tenant do gateway usa `X-Tenant-Key`, também hasheada.

**Aprovação humana no painel e na API.** Aprovar respeita `max_approval_amount` quando o aprovador tem teto. Rejeitar exige motivo. Pendência vencida é rejeitada pelo scheduler.

**Notificação em três canais.** Toda pendência grava aviso no painel. WebPush sai quando `GUARDRAIL_WEBPUSH_ENABLED=true` e o navegador autoriza a inscrição. Slack e Discord entram só se a URL estiver no `.env`. Sem esses canais o aprovador ainda vê o aviso no painel.

**Webhook assinado e DLQ.** O worker envia HMAC-SHA256 de `timestamp.payload` e o header de timestamp. Timeout ou 5xx retenta com backoff 10s, 60s e 300s. Na terceira falha a ação vai para `FAILED_DLQ` e o painel reprocessa.

**Callback protegido contra SSRF.** A URL precisa ser HTTPS fora de local/testing. Em produção, host interno ou IP privado é recusado.

**Auditoria append-only.** Criação, decisão, entrega, DLQ e expiração gravam `audit_logs` com ator, evento e snapshot. A tabela não é atualizada depois.

**Redis no caminho quente.** Fila, rate limit, orçamento mensal (`INCRBY`), mapa temporário de PII e circuit breaker ficam no Redis. MySQL guarda o estado durável.

**PII reversível só durante a chamada.** CPF, CNPJ, e-mail, cartão e telefone viram tokens antes do provedor. O mapa vive no Redis pelo TTL configurado e a resposta devolve o valor original ao tenant.

**Fallback e circuit breaker.** 429, 5xx ou timeout do primário caem no próximo provedor. Três falhas em 60s abrem o circuito por 30s e as chamadas seguintes pulam o primário enquanto houver fallback. Sem chave real, o seed usa o provedor `fake` como reserva.

**OpenAPI gerado e cacheado.** Scramble publica `/docs/api`. A spec fica em cache como JSON, porque o Laravel 13 não desserializa objeto do cache por padrão. A chave inclui a impressão das rotas e dos contratos da API; uma mudança nesses arquivos invalida o cache. O container aquece a spec na subida com `guardrail:cache-openapi`.

**Actions e jobs no lugar de controller gordo.** O controller valida HTTP. Criação, aprovação, rejeição, DLQ, expiração e chat ficam em Actions. Webhook, notificação e uso do gateway saem em jobs.

## Subir com Docker

```bash
cp .env.example .env
docker compose up --build -d
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
docker compose exec app php artisan guardrail:generate-vapid-keys --write
docker compose exec app php artisan guardrail:cache-openapi
```

O serviço `assets` inicia o Vite em modo de desenvolvimento, atualiza CSS e JavaScript automaticamente e expõe o servidor em `http://localhost:5173`. Não é necessário rodar `npm run dev` separadamente. Para gerar apenas os arquivos de produção, rode `npm ci && npm run build` ou use `docker compose run --rm assets sh -c "npm ci && npm run build"`.

Painel: http://localhost:8080/login  
Documentação da API: http://localhost:8080/docs/api  
MySQL no host: `127.0.0.1:3307` (a porta 3306 local permanece livre para outro servidor)

> **Aviso de segurança:** as credenciais abaixo existem apenas para demonstração local com o seed. Elas não devem ser usadas em ambientes compartilhados ou de produção. Antes de colocar o projeto em uso real, troque todas as senhas, chaves de API, tokens, credenciais do banco, chaves VAPID, segredos de webhook e demais valores sensíveis dos arquivos de ambiente.

Credenciais de demonstração (somente ambiente local):

- Aprovador: `aprovador@guardrailhub.test` / `password`
- Agente: `Authorization: Bearer agent-demo-key`
- Tenant do gateway: `X-Tenant-Key: tenant-demo-key`

Sem `OPENAI_API_KEY`, o provedor primário falha e o gateway usa o fallback simulado.

WebPush liga com `GUARDRAIL_WEBPUSH_ENABLED=true` e as chaves VAPID. Slack e Discord entram por `GUARDRAIL_SLACK_WEBHOOK_URL` e `GUARDRAIL_DISCORD_WEBHOOK_URL`.

## Testes

```bash
php artisan test
```

Os testes do gateway usam Redis no database `15`.

## Endpoints principais

- `POST /api/v1/auth/token`
- `POST /api/v1/actions`
- `GET /api/v1/actions/{id}`
- `POST /api/v1/actions/{id}/approve`
- `POST /api/v1/actions/{id}/reject`
- `POST /api/v1/dlq/{deliveryId}/retry`
- `POST /api/v1/gateway/chat`
- `GET /api/v1/tenants/{id}/usage`
- `POST /api/v1/tenants/{id}/budget`

## Licença

Este projeto está licenciado sob a [MIT License](LICENSE).
