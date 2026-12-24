# Portal Multi-Tenant — Gestão de Organizações, Onboarding e Subscrições

Aplicação web SaaS multi-tenant que permite a um utilizador gerir várias organizações a partir de uma única conta, com isolamento independente de dados, permissões e configurações.

Inclui criação automática de organizações, onboarding self-service, gestão de membros, planos de subscrição, controlo de quotas, períodos experimentais, alterações de planos com cálculo pró-rata e auditoria de operações.

---

## Stack Tecnológica

- **Backend:** PHP `8.4.25` (requisito `^8.3`), Laravel `13.48.0` (`^13.17`), Laravel Fortify (`^1.45.0` — autenticação, 2FA e Passkeys), Laravel Sanctum (`^4.0`), Inertia Laravel (`^3.0`)
- **Frontend:** Vue (`^3.5.13`), TypeScript (`^5.2.2`), Inertia Vue (`^3.0.0`), Tailwind CSS (`^4.1.1`), Shadcn Vue, Reka UI (`^2.9.8`), `@lucide/vue` (`^1.17.0`)
- **Ferramentas:** Vite Plus (`1.8.0`), Laravel Wayfinder (`^0.1.14`)
- **Qualidade e testes:** PHPUnit (`^12.5.23`), PHPStan / Larastan (`^3.9` — Nível 7), Laravel Pint (`^1.27`), `vue-tsc` (`^3.3.13`), `vp check`

---

## Funcionalidades Implementadas

### 1. Multi-Tenancy, Isolamento e Identidade Visual

- **Gestão de organizações:** criação de múltiplos tenants a partir da mesma conta (controlada por `users.can_create_tenants` e `TenantPolicy`), com `slug` único global e eliminação lógica segura (`SoftDeletes`) exclusiva do proprietário.
- **Reutilização e integridade:** a eliminação lógica liberta o `slug` para reutilização imediata e preserva os registos de auditoria; se o tenant eliminado for o ativo, a sessão comuta para outro tenant acessível (ou limpa o contexto). Eliminar um tenant secundário não altera o contexto ativo.
- **Isolamento e sessão:** alternância instantânea entre organizações através do `TenantSelector` sempre visível no cabeçalho, sem exigir novo login, e configurações independentes por tenant.
- **Identidade visual:** exibição dinâmica do logótipo carregado ou das iniciais da empresa (preto em fundo branco) em `AppLogo`, `TenantActiveBadge`, `TenantSelector`, cartões de `/tenants` e `Dashboard`, com indicador visual da cor de branding selecionada.

### 2. Tenant Self-Service Onboarding

- **Configuração inicial:** aprovisionamento automático e transacional na criação de cada tenant, seguido de redirecionamento direto para o Wizard de 3 etapas:
    1. **Identidade e Branding:** paletas corporativas, cores hexadecimais e upload real de logótipo (`PNG`, `JPG` ou `WebP`, máx. `2 MB`, máx. `2048x2048 px`).
    2. **Equipa e Acessos:** convite de colaboradores com seleção de papel (`Admin`, `Member`, `Viewer`) e permissões granulares limitadas ao papel (passo opcional/ignorável).
    3. **Checklist de Primeira Configuração:** progresso persistido no backend e conclusão automática do onboarding global quando todas as tarefas ficam concluídas.
- **Gestão contínua:** a secção de **Identidade e Branding** mantém-se disponível em `/tenant/settings`, permitindo atualizar logótipo e cores a qualquer momento após o onboarding.

### 3. Planos, Quotas e Free Trial

- Catálogo global de planos (`plans`) com suporte a utilizadores ilimitados (`max_users = NULL`):

| Plano                                         | Preço Mensal | Utilizadores | Armazenamento | Funcionalidades                                               |
| --------------------------------------------- | -----------: | -----------: | ------------: | ------------------------------------------------------------- |
| **Plano Inicial**                             |     `0,00 €` |        Até 3 |     `1024 MB` | Funcionalidades base                                          |
| **Plano Profissional** _(Free Trial 14 dias)_ |    `29,00 €` |       Até 15 |     `5120 MB` | Personalização Avançada de Branding, Exportação de Relatórios |
| **Plano Empresarial**                         |    `79,00 €` |   Ilimitados |    `20480 MB` | Todas as 5 funcionalidades premium                            |

- Free Trial automático de 14 dias no **Plano Profissional**, transição de trials expirados para `PastDue` sem perda de histórico (`CheckTrialExpirationAction`) e aviso preventivo a 3 dias do fim (`TrialNotificationService` e `TrialExpirationBanner`).
- **Imposição de limites no backend:** as quotas de utilizadores (contabilizando membros ativos incluindo o proprietário) e o acesso a funcionalidades premium são aplicados estritamente no servidor através do `TenantQuotaService`, do middleware `tenant.feature` e dos Gates `add-tenant-member` e `access-feature`.

### 4. Faturação Interna e Auditoria

- Ciclos de faturação calculados com base em datas reais de calendário (`current_period_starts_at` e `current_period_ends_at`).
- **Upgrade imediato:** cálculo pró-rata apurado exclusivamente no backend (`BillingCalculatorService`) com confirmação em modal Shadcn (`ProrationSummaryModal`).
- **Downgrade:** modal Shadcn (`DowngradeConfirmModal`) com duas opções:
    - **Agendar para o fim do ciclo:** mantém plano e funcionalidades atuais até ao termo do período.
    - **Aplicar agora:** transição imediata com ajuste proporcional e bloqueio automático caso os membros ativos excedam o limite do plano inferior.
- **Cancelamento irreversível:** modal Shadcn (`CancelSubscriptionModal`) com corte imediato em Free Trial, retenção de acesso até ao fim do ciclo pago e bloqueio posterior na interface, nos Form Requests e nas Actions de domínio.
- **Auditoria imutável:** registo em `subscription_audit_logs` exclusivo do proprietário, preservando histórico após eliminação de utilizadores (`nullOnDelete`) ou _soft delete_ de tenants.

### 5. Dashboard do Cliente

- Todos os indicadores apresentados correspondem exclusivamente ao **tenant ativo**: subscrição e ciclo atual, utilização de utilizadores (`PlanUsageMeter`), armazenamento, progresso de onboarding, funcionalidades premium ativas/bloqueadas e auditoria recente.
- Estado guiado de arranque quando não existe tenant ativo e redirecionamentos amigáveis para `/tenants` nas rotas dependentes de contexto.

---

## Âmbito Atual da Faturação

A faturação está implementada como **motor interno de gestão de subscrições**, abrangendo:

- Ciclos de faturação.
- Cálculos pró-rata.
- Upgrades e downgrades (agendados ou imediatos).
- Cancelamentos.
- Histórico de auditoria.

Não existe atualmente integração com gateways ou serviços externos de pagamento.

---

## Arquitetura de Isolamento e Segurança

- **`App\Support\TenantContext`:** instância `scoped` que mantém o tenant ativo durante o ciclo de vida do pedido.
- **`App\Models\Scopes\TenantScope`:** global scope que aplica automaticamente o filtro pelo `tenant_id` ativo nas consultas, impedindo a devolução de registos quando não existe um contexto válido.
- **`App\Models\Concerns\BelongsToTenant`:** trait que aplica o `TenantScope` e bloqueia em tempo de execução operações de criação, atualização e eliminação fora do tenant ativo.
- **`App\Enums\TenantRole` e `App\Enums\TenantPermission`:** hierarquia `Owner`, `Admin`, `Member` e `Viewer`, impedindo que permissões personalizadas ultrapassem os limites da função.
- **`App\Http\Middleware\ResolveWebTenant`:** resolve o tenant ativo a partir da sessão com fallback automático para o primeiro tenant acessível.
- **`App\Http\Middleware\RequireApiTenant` (`tenant.api`):** exige obrigatoriamente o cabeçalho `X-Tenant` (slug ou ID) e valida existência, estado ativo do tenant, pertença do utilizador autenticado e estado ativo da associação em `tenant_user`.
- **Inertia Shared Context (`tenantContext`):** chave global separada da prop `tenant` das páginas para evitar colisões entre contexto global e vista atual.

---

## Principais Rotas

### Autenticação e Dashboard

- `GET /` — Página inicial
- `GET /login` / `GET /register` — Autenticação (email/palavra-passe e Passkeys)
- `GET /dashboard` — Dashboard do tenant ativo (ou arranque guiado sem tenant)

### Gestão de Organizações

- `GET /tenants` — Listagem de organizações acessíveis
- `POST /tenants` — Criação de novo tenant (redireciona para `/onboarding`)
- `POST /tenants/{tenant}/switch` — Alternância de contexto na sessão
- `DELETE /tenants/{tenant}` — Eliminação lógica segura pelo proprietário

### Onboarding

- `GET /onboarding` — Wizard de configuração inicial
- `PUT /onboarding/branding` — Atualização de cores e upload de logótipo
- `POST /onboarding/invite` — Convite de colaborador no onboarding
- `POST /onboarding/team/skip` — Ignorar temporariamente o passo de equipa
- `GET /onboarding/checklist` — Vista detalhada da checklist
- `POST /onboarding/checklist/complete` — Conclusão de etapa (chave `key` enviada no corpo do pedido)

### Membros e Configurações

- `GET /tenant/settings` / `PUT /tenant/settings` — Preferências independentes e Identidade/Branding
- `GET /tenant/members` / `POST /tenant/members` — Gestão de membros e aplicação de quotas

### Subscrições e Faturação

- `GET /billing` — Catálogo de planos e estado do ciclo atual
- `POST /billing/upgrade` — Upgrade imediato com cálculo pró-rata
- `POST /billing/downgrade` — Agendamento de downgrade para o ciclo seguinte
- `POST /billing/downgrade/immediate` — Aplicação imediata de downgrade (sujeita à quota de membros)
- `POST /billing/cancel` — Cancelamento irreversível da subscrição
- `GET /billing/audit-logs` — Histórico cronológico de auditoria (exclusivo do proprietário)

### Aliases de Redirecionamento

- `GET /tenants/onboarding` → `/onboarding`
- `GET /tenants/settings` → `/tenant/settings`
- `GET /tenants/members` → `/tenant/members`
- `GET /tenants/billing` → `/billing`

### API (Sanctum + Cabeçalho Obrigatório `X-Tenant`)

- `GET /api/user` — Dados do utilizador autenticado
- `GET /api/tenant/current` — Contexto do tenant ativo, papel e permissões efetivas
- `GET /api/tenant/settings` / `PUT /api/tenant/settings` — Consulta e atualização isolada de preferências

Respostas de proteção em `tenant.api`:

- `400 Bad Request` — Cabeçalho `X-Tenant` em falta
- `401 Unauthorized` — Não autenticado
- `403 Forbidden` — Utilizador não pertence ao tenant ou associação inativa
- `404 Not Found` — Tenant inexistente ou inativo

Exemplo de chamada API:

```powershell
curl.exe -H "Authorization: Bearer SEU_TOKEN" -H "X-Tenant: empresa-demonstracao" -H "Accept: application/json" http://localhost:8000/api/tenant/current
```

---

## Modelo de Dados

### Entidades Principais

- `users` _(coluna adicionada: `can_create_tenants`)_
- `tenants` _(`owner_id`, `name`, `slug` único, `is_active`, `deleted_at`)_
- `tenant_user` _(`tenant_id`, `user_id`, `role`, `permissions`, `is_active`, `joined_at`)_
- `tenant_settings` _(`tenant_id` único, `timezone`, `locale`, `date_format`, `theme`, `logo_path`, `primary_color`, `secondary_color`, `notifications_enabled`, `preferences`)_
- `tenant_onboardings` _(`tenant_id` único, `current_step`, `is_completed`, `completed_at`)_
- `tenant_checklist_items` _(`tenant_id`, `key`, `title`, `description`, `action_url`, `is_completed`, `completed_at`, `sort_order`)_
- `plans` _(`name`, `slug` único, `price_cents`, `currency`, `billing_period`, `max_users` anulável, `max_storage_mb`, `trial_days`, `features`)_
- `subscriptions` _(`tenant_id`, `plan_id`, `pending_plan_id`, `status`, `trial_ends_at`, `trial_warning_sent_at`, `starts_at`, `current_period_starts_at`, `current_period_ends_at`, `ends_at`, `canceled_at`)_
- `subscription_audit_logs` _(`tenant_id`, `subscription_id`, `user_id`, `action`, `from_plan_id`, `to_plan_id`, `prorated_amount_cents`, `currency`, `description`, `metadata`, `created_at`)_

### Relações Principais

- Um utilizador pode pertencer a vários tenants através da tabela `tenant_user` e ser proprietário de múltiplos tenants através de `tenants.owner_id`.
- Cada tenant possui configurações (`tenant_settings`), um registo de onboarding (`tenant_onboardings`) e os respetivos itens de checklist (`tenant_checklist_items`).
- Cada tenant mantém um histórico de subscrições (`subscriptions`) associado a planos globais (`plans`), resolvendo a subscrição corrente através de `latestOfMany`.
- Cada subscrição mantém o respetivo histórico imutável de operações em `subscription_audit_logs`.

---

## Instalação e Execução Local

### 1. Requisitos do Sistema

- PHP 8.3 ou superior
- Composer
- Node.js e npm
- Base de dados suportada pela configuração Laravel utilizada (SQLite pré-configurado por defeito)

### 2. Instalação das Dependências

```powershell
composer install
npm install
```

### 3. Configuração do Ambiente

```powershell
copy .env.example .env
php artisan key:generate
php artisan storage:link
```

### 4. Configuração da Base de Dados

O ficheiro `.env` está pré-configurado para SQLite (`DB_CONNECTION=sqlite`). Em `config/database.php`, a ligação SQLite utiliza `WAL` e `busy_timeout = 5000` por defeito para evitar bloqueios em ambiente Windows com processos concorrentes.

Caso pretenda utilizar MySQL, MariaDB ou PostgreSQL, ajuste as variáveis `DB_*` no ficheiro `.env`.

### 5. Execução das Migrations e Seeders

```powershell
php artisan migrate --seed
```

### 6. Inicialização da Aplicação

```powershell
composer run dev
```

Aceder no navegador a **`http://localhost:8000`**.

---

## Utilizador de Demonstração

Nos ambientes `local` e `testing`, ao executar o seeder (`php artisan migrate --seed` ou `php artisan db:seed`), o `DatabaseSeeder` idempotente cria automaticamente um utilizador e um tenant de demonstração (nunca executado em produção):

- **Email:** `test@example.com`
- **Password:** `password`
- **Tenant inicial:** `Empresa Demonstração` (`empresa-demonstracao`, Plano Profissional em Free Trial de 14 dias)

---

## Qualidade e Testes

```powershell
composer lint
composer ci:check
npm run build
```

O comando `composer ci:check` executa em cadeia: `vp check`, `vue-tsc --noEmit`, `pint --parallel --test`, `phpstan analyse --memory-limit=512M` (Nível 7) e `php artisan test`.

Última execução de validação:

- 133 testes aprovados.
- 600 asserções.
- PHPStan Nível 7 sem erros.
- Laravel Pint sem problemas de formatação.
- `vp check` e `vue-tsc` sem erros.
