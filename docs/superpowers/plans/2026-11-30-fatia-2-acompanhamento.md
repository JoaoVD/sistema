# Fatia 2: Acompanhamento — Plano de Implementação

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Tela inicial "Hoje" com os blocos Responderam, Acompanhamentos de hoje e Novos para enviar, e a 2ª mensagem gerada pelo Claude sob demanda e enviada pelo WhatsApp Web.

**Architecture:** Estende o app da Fatia 1. A contagem do limite e os "lotes do dia" ficam em métodos do `Lead`. A 2ª mensagem usa um writer próprio (`FollowUpWriter`, com implementação Claude), no mesmo padrão do `MessageWriter`. As rotas de acompanhamento ficam num controller novo, e a tela Hoje em outro.

**Tech Stack:** Laravel 13, PHP 8.3, PHPUnit (`php artisan test`), Blade com o CSS do `layouts/app.blade.php`, `anthropic-ai/sdk` 1.14.

**Spec:** `docs/superpowers/specs/2026-11-30-fatia-2-acompanhamento-design.md` (base: `docs/superpowers/specs/2026-11-30-prospeccao-design.md`)

## Global Constraints

- Limite diário (`config('prospect.daily_cap')`, 20) = primeiras mensagens + acompanhamentos enviados hoje, no fuso `America/Sao_Paulo`, que já é o fuso do app.
- O acompanhamento fica devido por **dia de calendário**: `sent_at < hoje 00:00 − 2 dias`. Ou seja, quem recebeu a 1ª mensagem em qualquer horário do dia 27 aparece no dia 30.
- A sugestão de `perdido` aparece por dia de calendário: `followup_sent_at < hoje 00:00 − 3 dias`, ou seja, 4 dias depois.
- No máximo um acompanhamento por lead.
- O acompanhamento não leva a linha de descadastro.
- Modelo e opções do Claude iguais aos do `ClaudeMessageWriter`: `claude-opus-5-5`, `effort: low`, `fallbacks: 'default'`, beta `server-side-fallback-2026-07-01`.
- Envio só por clique, via `WhatsAppLink::for()`.
- A raiz `/` redireciona para `/hoje`. O menu fica: Hoje · Todos os leads · Cidades.

## Review Focus

1. **Lead que respondeu depois de a 2ª mensagem ser gerada:** "Enviar acompanhamento" é recusado e nada muda (Task 3).
2. **Telefone bloqueado depois da 1ª mensagem:** o envio do acompanhamento dá 422 (Task 3).
3. **Limite misto:** 15 primeiras mensagens + 5 acompanhamentos hoje bloqueiam tanto um novo envio quanto um novo acompanhamento (Tasks 1 e 3).
4. **Virada de dia:** 1ª mensagem enviada às 23h do dia 27 fica devida às 8h do dia 30; uma enviada no dia 28 ainda não (Task 1).
5. **Claude falha ao gerar a 2ª mensagem:** volta para a tela Hoje com um erro legível, não uma página 500, e o lead continua devido (Task 3).

---

### Task 1: Campos, limite misto e lotes do dia no `Lead`

**Files:**
- Create: `database/migrations/2026_11_30_000004_add_followup_to_leads.php`
- Modify: `app/Models/Lead.php`, `app/Http/Controllers/LeadController.php` (`send`, `index`, `updateStatus`)
- Test: `tests/Feature/FollowUpScheduleTest.php`; ajustar `tests/Feature/LeadPanelTest.php`

**Interfaces:**
- Produces:
  - Colunas `followup_message` (text, nullable) e `followup_sent_at` (timestamp, nullable, com índice), com cast datetime.
  - `Lead::messagesSentToday(): int` (estático), que soma os leads com `sent_at` hoje e os leads com `followup_sent_at` hoje.
  - `Lead::scopeFollowUpDue($q)`: status `enviado`, `followup_sent_at` nulo e `sent_at < today()->subDays(2)`.
  - `Lead::scopeSuggestLost($q)`: status `enviado` e `followup_sent_at < today()->subDays(3)`.
  - `Lead::scopeReadyToSend($q)`: status `novo`, `phone_type` celular, `message` não nula, sem telefone em `blocked_phones` (via `whereNotExists`), ordenado por `score` decrescente.
- Mudanças de comportamento:
  - `LeadController::send` passa a usar `Lead::messagesSentToday()` para checar o limite.
  - O contador "Enviados hoje" da lista também passa a usar `messagesSentToday()`.
  - `updateStatus` para `enviado` grava `sent_at = now()` se ele estiver nulo.

- [ ] **Step 1: Escrever os testes que falham**, com `travelTo(Carbon::parse('2026-11-30 08:00', 'America/Sao_Paulo'))`:
  - `test_messages_sent_today_counts_first_and_followups`: 2 leads com `sent_at` hoje, 1 com `followup_sent_at` hoje e `sent_at` dia 25, 1 com `sent_at` ontem. Esperado: `3`.
  - `test_followup_due_uses_calendar_days` (Review Focus 4): um lead `enviado` com `sent_at` em 27/11 às 23:00 está em `followUpDue`; um com `sent_at` em 28/11 às 00:30 não está; um com `followup_sent_at` preenchido não está; um `respondeu` com `sent_at` dia 20 não está.
  - `test_suggest_lost_after_four_days`: `followup_sent_at` em 26/11 entra; em 27/11 não entra.
  - `test_ready_to_send_excludes_blocked_and_orders_by_score`: os scores 30, 80 e 50 (o de 50 com telefone bloqueado) resultam em `[80, 30]`.
  - Em `LeadPanelTest`:
    - `test_send_cap_counts_followups` (Review Focus 3): 15 leads com `sent_at` hoje e 5 com `followup_sent_at` hoje fazem o envio de um lead novo voltar com erro `send`.
    - `test_manual_enviado_sets_sent_at`: o PATCH de status para `enviado` deixa `sent_at` preenchido, e um 2º PATCH não altera o valor.
- [ ] **Step 2: Rodar `php artisan test --filter='FollowUpScheduleTest|LeadPanelTest'`.** Esperado: FAIL nos testes novos.
- [ ] **Step 3: Implementar a migration, os casts, os escopos, o `messagesSentToday` e as mudanças no `LeadController`.**
- [ ] **Step 4: Rodar `php artisan test`.** Esperado: tudo PASS.
- [ ] **Step 5: Commit** `feat: limite conta acompanhamentos e escopos do dia`.

---

### Task 2: Escritor da 2ª mensagem

**Files:**
- Create: `app/Services/Messages/FollowUpWriter.php` (interface), `app/Services/Messages/ClaudeFollowUpWriter.php`, `resources/prompts/followup_system.md`
- Modify: `app/Providers/AppServiceProvider.php` (bind)
- Test: `tests/Unit/ClaudeFollowUpWriterPromptTest.php`, `tests/Feature/FollowUpComposeTest.php`
- Create: `app/Services/Messages/FollowUpComposer.php`

**Interfaces:**
- Produces:
  - `interface FollowUpWriter { public function write(array $context): string; }`. O contexto tem: `niche`, `business_name`, `sender_name`, `first_message`.
  - `ClaudeFollowUpWriter::userPrompt(array $context): string` (estático) e `write()`, com o mesmo tratamento de recusa e de texto vazio do `ClaudeMessageWriter`.
  - `FollowUpComposer::compose(Lead $lead): string`. Antes de passar a 1ª mensagem como contexto, remove dela a linha de descadastro (`config('prospect.optout_line')`) e faz `trim`. Devolve o texto do writer com `trim`, sem acrescentar nada.

Regras do `followup_system.md`, copiadas do spec:
- até cerca de 250 caracteres;
- nunca "viu minha mensagem?" nem cobrança;
- traz algo leve ou útil ligado ao tipo de negócio;
- termina com uma saída gentil;
- no máximo 1 emoji;
- não inventa fatos;
- não repete a apresentação;
- sem descadastro, assinatura ou links.

O prompt inclui o exemplo aprovado do spec, palavra por palavra.

- [ ] **Step 1: Escrever os testes que falham.**
  - `ClaudeFollowUpWriterPromptTest`: o prompt contém `Primeira mensagem enviada:` seguido do texto, `Seu nome: João Vitor` e `pet shop`.
  - `FollowUpComposeTest`, com um fake de `FollowUpWriter` que captura o contexto:
    - `test_optout_line_is_stripped_from_context`: `first_message === 'Oi!'` quando `message` é `"Oi!\n\n".optout_line`.
    - `test_returns_trimmed_writer_text`: `"  Oi de novo!  "` vira `'Oi de novo!'`.
- [ ] **Step 2: Rodar `php artisan test --filter='FollowUp'`.** Esperado: FAIL.
- [ ] **Step 3: Implementar a interface, o writer Claude, o composer, o prompt e o bind.**
- [ ] **Step 4: Rodar `php artisan test`.** Esperado: tudo PASS.
- [ ] **Step 5: Commit** `feat: geração da 2ª mensagem de acompanhamento`.

---

### Task 3: Rotas do acompanhamento (gerar, editar, enviar)

**Files:**
- Create: `app/Http/Controllers/FollowUpController.php`
- Modify: `routes/web.php`, `resources/views/leads/edit.blade.php` (textarea do acompanhamento, mostrada quando ele existe)
- Test: `tests/Feature/FollowUpFlowTest.php`

**Interfaces:**
- Consumes: `Lead::scopeFollowUpDue`, `Lead::messagesSentToday`, `FollowUpComposer::compose`, `WhatsAppLink::for`.
- Produces as rotas:
  - `POST /leads/{lead}/followup/generate` → `followup.generate`
  - `PATCH /leads/{lead}/followup` → `followup.update` (`followup_message` obrigatória, até 2000 caracteres)
  - `POST /leads/{lead}/followup/send` → `followup.send`

Regras do `generate`:
- Só para um lead em `followUpDue`; caso contrário, 422.
- Grava `followup_message` e volta com `ok`.
- Uma exceção do composer volta com o erro `followup`: "Não consegui gerar a mensagem agora: …". Nada é gravado.

Regras do `send`, nesta ordem:
1. Canal não é WhatsApp, `followup_message` vazia ou telefone bloqueado: 422.
2. Dentro de uma transação com `lockForUpdate`, se o lead não está mais em `followUpDue` (respondeu, já tem acompanhamento enviado ou mudou de status): volta com o erro `followup` "Este acompanhamento não está mais pendente."
3. `messagesSentToday() >= cap`: volta com o erro `followup` de limite diário.
4. Caso contrário, grava `followup_sent_at = now()` e redireciona para `WhatsAppLink::for($lead->phone_e164, $lead->followup_message)`.

- [ ] **Step 1: Escrever os testes que falham**, com um fake de `FollowUpWriter` e um lead devido (`sent_at` há 5 dias, status `enviado`):
  - `test_generate_stores_followup`
  - `test_generate_rejects_lead_not_due`: o `sent_at` de ontem dá 422.
  - `test_generate_failure_shows_error` (Review Focus 5): o writer lança exceção, a resposta volta com o erro `followup` e `followup_message` continua nula.
  - `test_send_followup_redirects_and_marks`: o redirect contém `web.whatsapp.com/send?phone=` e `followup_sent_at` fica preenchido.
  - `test_send_refused_after_lead_responded` (Review Focus 1): com status `respondeu`, volta com erro e `followup_sent_at` continua nulo.
  - `test_send_refused_for_blocked_phone` (Review Focus 2): dá 422.
  - `test_send_refused_at_mixed_cap` (Review Focus 3): com 20 mensagens hoje, volta com erro.
  - `test_followup_can_be_edited`
- [ ] **Step 2: Rodar `php artisan test --filter=FollowUpFlowTest`.** Esperado: FAIL.
- [ ] **Step 3: Implementar o controller, as rotas e o campo de edição.**
- [ ] **Step 4: Rodar `php artisan test`.** Esperado: tudo PASS.
- [ ] **Step 5: Commit** `feat: gerar, editar e enviar acompanhamento`.

---

### Task 4: Tela "Hoje"

**Files:**
- Create: `app/Http/Controllers/TodayController.php`, `resources/views/today.blade.php`
- Modify: `routes/web.php` (`GET /hoje` → `today`; `/` passa a redirecionar para `/hoje`), `resources/views/layouts/app.blade.php` (menu)
- Test: `tests/Feature/TodayPageTest.php`; ajustar `LeadPanelTest::test_root_redirects_to_leads` para apontar para `/hoje`

**Interfaces:**
- Consumes: `followUpDue`, `suggestLost`, `readyToSend` e `messagesSentToday`, da Task 1; as rotas `followup.*`, da Task 3; e `leads.send`, `leads.status`, `leads.edit`, da Fatia 1.

Conteúdo da página, nesta ordem:
- **Cabeçalho:** "Mensagens hoje: X/20".
- **Responderam:** todos os leads com status `respondeu`, cada um com nome, telefone, link do Maps e o seletor de status.
- **Acompanhamentos de hoje:**
  - leads em `followUpDue`: com `followup_message`, o texto e o botão "Enviar acompanhamento" (`target=_blank`); sem ela, o botão "Gerar 2ª mensagem";
  - depois, os leads em `suggestLost`, com o texto "Sem resposta há 4 dias: marcar como perdido?" e o seletor de status.
- **Novos para enviar:** `readyToSend()->limit(max(0, cap − messagesSentToday()))`, com o mesmo botão "Enviar no WhatsApp" da lista. Quando o limite foi atingido, mostra "Limite de hoje atingido. Volte amanhã".
- **Bloco vazio:** cada bloco vazio mostra uma linha em cinza ("Ninguém respondeu ainda", etc.).

- [ ] **Step 1: Escrever os testes que falham.**
  - `test_root_redirects_to_today`
  - `test_shows_responded_block`: um lead `respondeu` aparece pelo nome.
  - `test_followup_block_shows_generate_or_send`: um lead devido sem 2ª mensagem mostra "Gerar 2ª mensagem"; com ela, mostra o texto e "Enviar acompanhamento".
  - `test_suggest_lost_shown`
  - `test_new_block_limited_by_remaining_cap`: com 18 mensagens hoje e 5 prontos, aparecem só os 2 de maior pontuação.
  - `test_cap_reached_message`: com 20 hoje, aparece "Limite de hoje atingido".
- [ ] **Step 2: Rodar `php artisan test --filter=TodayPageTest`.** Esperado: FAIL.
- [ ] **Step 3: Implementar o controller, a view, as rotas e o menu.**
- [ ] **Step 4: Rodar `php artisan test`.** Esperado: tudo PASS.
- [ ] **Step 5: Verificação visual.** Popular leads de exemplo nos 3 blocos, abrir `/hoje` no navegador (Playwright) e conferir a ordem dos blocos e os botões.
- [ ] **Step 6: Commit** `feat: tela Hoje`. Atualizar o README (seção "Uso no dia a dia", passo 2: abrir em `/hoje`).
