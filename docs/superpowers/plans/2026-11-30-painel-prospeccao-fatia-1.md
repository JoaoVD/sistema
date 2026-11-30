# Painel de Prospecção — Fatia 1 — Plano de Implementação

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Painel Laravel local que busca pet shops e restaurantes no Google Places, analisa o site de cada um, pontua, gera uma mensagem personalizada com o Claude e permite enviá-la pelo WhatsApp Web com um clique, registrando o status.

**Architecture:** App Laravel monolítico. Serviços pequenos e testáveis isolados (`PhoneClassifier`, `PlacesClient`, `LeadImporter`, `SiteAuditor`, `LeadScorer`, `MessageComposer` + `MessageWriter`) orquestrados por um comando Artisan `prospect:run`. A interface Blade lista os leads, permite editar a mensagem, enviar e mudar status. As APIs externas ficam atrás do `Http` facade ou de uma interface, para serem falsificadas nos testes.

**Tech Stack:** PHP 8.3+, Laravel 12 (ou a estável mais recente), MySQL (produção) / SQLite em memória (testes), PHPUnit via `php artisan test`, Blade + Tailwind (o que o starter do Laravel já trouxer), SDK oficial `anthropic-ai/sdk`.

**Spec:** `docs/superpowers/specs/2026-11-30-prospeccao-design.md`

**Escopo:** só a **Fatia 1** do spec. As Fatias 2 (acompanhamento e lembretes) e 3 (números do piloto) terão planos próprios depois que esta estiver em uso. Decisão do Claude: a anti-meta "primeira mensagem em até 7 dias" pede entregar e usar antes de planejar o resto.

## Global Constraints

- Projeto na pasta `prospeccao/`. Roda no PC do dono; nada de deploy.
- Nichos: `petshop` e `restaurante`, exatamente esses valores.
- Cidades semeadas: Ribeirão Preto, Sertãozinho, Cravinhos, Jardinópolis, Brodowski, Serrana, todas com estado SP e editáveis no painel.
- Status: `novo`, `enviado`, `respondeu`, `em_negociacao`, `fechado`, `perdido`, `nao_contatar`.
- Limite diário de envios: `20`, configurável em `PROSPECT_DAILY_CAP`.
- Google: só a API oficial do Places (New). Proibido raspar o Google Maps.
- Nenhum envio automático. O WhatsApp só abre por clique do dono, via `https://web.whatsapp.com/send?phone=<e164>&text=<rawurlencode(texto)>`.
- Toda mensagem termina com a linha fixa de descadastro: `Se preferir não receber mais mensagens minhas, é só responder SAIR.`
- Um telefone marcado como `nao_contatar` vai para `blocked_phones` e nunca mais é importado nem enviado.
- A mensagem não promete economia nem valores (o modelo de preço está em aberto no spec).
- Modelo do Claude: `claude-opus-5-5`, `outputConfig: ['effort' => 'low']`, com fallback de recusa no servidor (`fallbacks: 'default'`, beta `server-side-fallback-2026-07-01`). Confira o binding PHP exato nos `examples/` do repositório do SDK, que a referência local não documenta.
- Segredos só no `.env`: `GOOGLE_PLACES_API_KEY`, `ANTHROPIC_API_KEY`.

## Review Focus

1. **Rodar a busca duas vezes para a mesma cidade:** não pode duplicar leads, e o status, a mensagem e o `sent_at` de um lead existente ficam intactos (Task 3).
2. **Formatos de telefone brasileiros** (+55, zero de tronco, fixo, 0800/4004, vazio): canal correto; um número fixo nunca recebe link de WhatsApp (Task 2).
3. **Site hostil:** timeout, SSL inválido, loop de redirecionamento ou "site" que na verdade é um link do Instagram ou Facebook. Isso vira sinal no lead e o pipeline continua (Task 4).
4. **Mensagem com acento, quebra de linha, `&`, `?` e `#`:** chega intacta no WhatsApp Web (Task 7).
5. **21º envio do dia ou duplo clique em "Enviar":** o envio é bloqueado e o status não muda duas vezes (Task 7).

---

### Task 1: Projeto, schema e modelos

**Files:**
- Create: projeto `prospeccao/` (`composer create-project laravel/laravel prospeccao`)
- Create: `database/migrations/*_create_cities_table.php`, `*_create_leads_table.php`, `*_create_blocked_phones_table.php`
- Create: `app/Models/City.php`, `app/Models/Lead.php`, `app/Models/BlockedPhone.php`
- Create: `app/Enums/LeadStatus.php`, `app/Enums/Niche.php`, `app/Enums/PhoneType.php`
- Create: `database/seeders/CitySeeder.php`, `database/factories/LeadFactory.php`, `database/factories/CityFactory.php`
- Create: `config/prospect.php`
- Test: `tests/Feature/SchemaTest.php`

**Interfaces:**
- Produces:
  - `cities`: `id`, `name` (único), `active` bool default true.
  - `leads`: `id`, `place_id` (único), `niche`, `city_id`, `name`, `address`, `phone_raw` nullable, `phone_e164` nullable, `phone_type`, `website` nullable, `maps_url`, `rating` decimal(2,1) nullable, `reviews_count` int nullable, `audit` json nullable, `audited_at` nullable, `score` int default 0, `message` text nullable, `variant` char(1) nullable, `status` default `novo`, `sent_at` nullable, `status_changed_at` nullable, timestamps.
  - `blocked_phones`: `phone_e164` único.
  - Enums com backing string: `Niche::{Petshop='petshop', Restaurante='restaurante'}`, `PhoneType::{Celular='celular', Fixo='fixo', Nenhum='nenhum'}`, `LeadStatus` com os 7 valores das Global Constraints.
  - `Lead::channel(): string`, que retorna `'whatsapp'` se `phone_type === Celular`, senão `'sem_whatsapp'`.
  - `Lead::scopeSentToday($q)`: `sent_at` no dia de hoje.
  - `config('prospect.daily_cap')` (env `PROSPECT_DAILY_CAP`, default 20), `config('prospect.third_party')` (preenchido na Task 4), `config('prospect.optout_line')`.

- [ ] **Step 1: Criar o projeto, configurar o `phpunit.xml` com SQLite `:memory:` e fazer `git init` com commit do esqueleto.**
- [ ] **Step 2: Escrever os testes que falham.**

```php
public function test_city_seeder_creates_the_six_cities(): void {
    $this->seed(CitySeeder::class);
    $this->assertEqualsCanonicalizing(
        ['Ribeirão Preto','Sertãozinho','Cravinhos','Jardinópolis','Brodowski','Serrana'],
        City::pluck('name')->all());
}
public function test_lead_channel_depends_on_phone_type(): void {
    $this->assertSame('whatsapp', Lead::factory()->make(['phone_type' => PhoneType::Celular])->channel());
    $this->assertSame('sem_whatsapp', Lead::factory()->make(['phone_type' => PhoneType::Fixo])->channel());
    $this->assertSame('sem_whatsapp', Lead::factory()->make(['phone_type' => PhoneType::Nenhum])->channel());
}
public function test_place_id_is_unique(): void {
    Lead::factory()->create(['place_id' => 'abc']);
    $this->expectException(\Illuminate\Database\QueryException::class);
    Lead::factory()->create(['place_id' => 'abc']);
}
```

- [ ] **Step 3: Rodar `php artisan test --filter=SchemaTest`.** Esperado: FAIL.
- [ ] **Step 4: Implementar as migrations, os enums, os modelos (com casts dos enums e do `audit` como array), as factories, o seeder e o `config/prospect.php`.**
- [ ] **Step 5: Rodar `php artisan test --filter=SchemaTest`.** Esperado: PASS.
- [ ] **Step 6: Commit** `feat: schema de cidades, leads e telefones bloqueados`.

---

### Task 2: Classificador de telefone

**Files:**
- Create: `app/Services/PhoneClassifier.php`
- Test: `tests/Unit/PhoneClassifierTest.php`

**Interfaces:**
- Produces: `PhoneClassifier::classify(?string $raw): array{type: PhoneType, e164: ?string}`

Regras: manter só os dígitos. Remover `55` do início quando sobrarem 12 ou 13 dígitos, e um `0` de tronco quando sobrarem 11 ou 12 começando por `0`. Números `0800`, `0300`, `4004` e `3003` são `Fixo` com `e164` null. Se sobrarem 11 dígitos com o 3º dígito igual a `9`, é `Celular`. Se sobrarem 10 dígitos, é `Fixo`. Qualquer outra coisa é `Nenhum`. O `e164` é `'55'` seguido do número nacional.

- [ ] **Step 1: Escrever o teste que falha, com data provider.**

```php
public static function cases(): array { return [
    ['(16) 99123-4567',   PhoneType::Celular, '5516991234567'],
    ['+55 16 99123-4567', PhoneType::Celular, '5516991234567'],
    ['016 99123-4567',    PhoneType::Celular, '5516991234567'],
    ['+55 16 3610-1234',  PhoneType::Fixo,    '551636101234'],
    ['0800 123 4567',     PhoneType::Fixo,    null],
    ['4004-1234',         PhoneType::Fixo,    null],
    [null,                PhoneType::Nenhum,  null],
    ['123',               PhoneType::Nenhum,  null],
]; }
/** @dataProvider cases */
public function test_classify($raw, $type, $e164): void {
    $r = (new PhoneClassifier)->classify($raw);
    $this->assertSame($type, $r['type']);
    $this->assertSame($e164, $r['e164']);
}
```

- [ ] **Step 2: Rodar `php artisan test --filter=PhoneClassifierTest`.** Esperado: FAIL.
- [ ] **Step 3: Implementar `classify`.**
- [ ] **Step 4: Rodar o teste.** Esperado: PASS.
- [ ] **Step 5: Commit** `feat: classificador de telefone BR`.

---

### Task 3: Busca no Google Places e importação

**Files:**
- Create: `app/Services/PlacesClient.php`, `app/Services/LeadImporter.php`
- Test: `tests/Feature/LeadImporterTest.php`

**Interfaces:**
- Consumes: `PhoneClassifier::classify`, os modelos da Task 1.
- Produces:
  - `PlacesClient::searchText(string $query, int $maxPages = 3): array<int, array>`. Faz `POST https://places.googleapis.com/v1/places:searchText` com os headers `X-Goog-Api-Key` e `X-Goog-FieldMask: places.id,places.displayName,places.formattedAddress,places.nationalPhoneNumber,places.websiteUri,places.rating,places.userRatingCount,places.googleMapsUri,nextPageToken`. O corpo é `{textQuery, languageCode:'pt-BR', regionCode:'BR', pageSize:20, pageToken?}`. Segue `nextPageToken` até `$maxPages` e devolve os itens de `places` brutos.
  - `LeadImporter::import(Niche $niche, City $city): array{created:int, updated:int, skipped_blocked:int}`. A query é `"pet shop em {cidade}, SP"` ou `"restaurante em {cidade}, SP"`.

Regra de upsert por `place_id`: num lead existente, atualiza só os campos vindos do Places (nome, endereço, telefone, site, nota, avaliações, link do Maps) e nunca mexe em `status`, `message`, `variant` ou `sent_at`. Se o telefone classificado estiver em `blocked_phones`, o lead é pulado.

- [ ] **Step 1: Escrever os testes que falham, usando `Http::fake` com uma resposta de 2 places sem `nextPageToken`.**
  - `test_import_creates_leads_with_classified_phone`: cria 2 leads; um com `phone_type` Celular e `e164` `5516991234567`, outro Fixo.
  - `test_reimport_does_not_duplicate_or_reset_status` (Review Focus 1): importa, marca um lead como `enviado` com `message='x'` e `sent_at`, importa de novo com o nome alterado no fake. Resultado esperado: `Lead::count()===2`, nome atualizado, status/message/sent_at iguais, retorno `updated===2`.
  - `test_blocked_phone_is_skipped`: com `BlockedPhone` de `5516991234567`, o retorno é `skipped_blocked===1` e há 1 lead.
  - `test_follows_next_page_token`: o fake devolve `nextPageToken` na 1ª página. Resultado esperado: `Http::assertSentCount(2)`, e a 2ª requisição contém `pageToken`.
- [ ] **Step 2: Rodar `php artisan test --filter=LeadImporterTest`.** Esperado: FAIL.
- [ ] **Step 3: Implementar `PlacesClient` e `LeadImporter`.** Qualquer status HTTP diferente de 2xx lança `RuntimeException` com o corpo da resposta.
- [ ] **Step 4: Rodar o teste.** Esperado: PASS.
- [ ] **Step 5: Commit** `feat: busca no Google Places e importação de leads`.

---

### Task 4: Análise do site e pontuação

**Files:**
- Create: `app/Services/SiteAuditor.php`, `app/Services/LeadScorer.php`
- Modify: `config/prospect.php` (chave `third_party`)
- Test: `tests/Feature/SiteAuditorTest.php`, `tests/Unit/LeadScorerTest.php`

**Interfaces:**
- Produces:
  - `SiteAuditor::audit(?string $url): array{has_site:bool, reachable:bool, https:bool, mobile_viewport:bool, copyright_year:?int, third_party:list<string>, error:?string}`
  - `LeadScorer::score(array $audit): int` (0–100)

Regras do auditor:
- URL nula ou com host em `instagram.com`, `facebook.com`, `linktr.ee` ou `wa.me` conta como `has_site=false`. Se for link de Instagram, guardar em `audit['social']`.
- Fazer `GET` com timeout de 10s, connect timeout de 5s e no máximo 5 redirecionamentos.
- Qualquer exceção ou status ≥ 400 dá `reachable=false` com `error` preenchido.
- `https` vale pela URL final.
- `mobile_viewport` é a presença de `<meta name="viewport"`.
- `copyright_year` é o maior ano de 4 dígitos que aparece junto de `©` ou `copyright`.
- `third_party` lista os rótulos do `config('prospect.third_party')` (domínio ⇒ rótulo) cujo domínio aparece no HTML ou na própria URL.

Lista inicial (o dono deve conferir): `goomer.app⇒Goomer`, `anota.ai⇒Anota AI`, `cardapioweb.com⇒Cardápio Web`, `ifood.com.br⇒iFood`, `saipos.com⇒Saipos`, `simples.vet⇒SimplesVet`.

Pesos do scorer (decisão do plano):

| Sinal | Pontos |
|---|---|
| `!has_site` | 40 |
| `has_site && !reachable` | 35 |
| `reachable && !https` | 15 |
| `reachable && !mobile_viewport` | 20 |
| `copyright_year` ≤ ano atual − 3 | 10 |
| `third_party` não vazio | 25 |

O total é limitado a 100.

- [ ] **Step 1: Escrever os testes que falham.**
  - Auditor, com `Http::fake`:
    - site ok com viewport, `©2019` e um `<a href="https://goomer.app/x">`: espera `reachable`, `mobile_viewport`, `copyright_year===2019` e `third_party===['Goomer']`.
    - ConnectionException (Review Focus 3): espera `reachable===false` e `error` não nulo.
    - `https://instagram.com/petx` (Review Focus 3): espera `has_site===false`, `audit['social']` preenchido e `Http::assertNothingSent()`.
    - null: espera `has_site===false`.
  - Scorer, com `Carbon::setTestNow('2026-11-30')`:
    - `['has_site'=>false]+defaults` dá `40`.
    - reachable sem https e sem viewport, com copyright 2020 e third_party `['iFood']`, dá `15+20+10+25 = 70`.
    - Todos os sinais juntos não passam de `100`.
- [ ] **Step 2: Rodar `php artisan test --filter='SiteAuditorTest|LeadScorerTest'`.** Esperado: FAIL.
- [ ] **Step 3: Implementar os dois serviços.**
- [ ] **Step 4: Rodar os testes.** Esperado: PASS.
- [ ] **Step 5: Commit** `feat: análise de site e pontuação de prioridade`.

---

### Task 5: Geração da mensagem

**Files:**
- Create: `app/Services/Messages/MessageWriter.php` (interface), `app/Services/Messages/ClaudeMessageWriter.php`, `app/Services/Messages/MessageComposer.php`, `resources/prompts/message_system.md`
- Modify: `app/Providers/AppServiceProvider.php` (bind da interface)
- Test: `tests/Feature/MessageComposerTest.php`

**Interfaces:**
- Consumes: `Lead` com `audit` e `score`.
- Produces:
  - `interface MessageWriter { public function write(array $context): string; }`
  - `MessageComposer::compose(Lead $lead): array{text:string, variant:string}`. Ele não grava nada; quem grava é a Task 6.

O `$context` enviado ao writer tem:
- `niche`, `business_name`, `city`;
- `locality`: `'sou daqui de Ribeirão'` se a cidade for Ribeirão Preto, senão `'sou aqui de Ribeirão, pertinho de vocês'`;
- `signals`: frases curtas em pt-BR derivadas do `audit`, por exemplo "não tem site", "site não abre no celular" ou "usam Goomer para cardápio";
- `variant`.

Escolha da variante: a que tiver menos leads (`variant` não nula) no mesmo nicho. Em caso de empate, `A`.
- `A` (dor): abre citando a dor encontrada.
- `B` (pergunta): abre com uma pergunta sobre a rotina, sobre como recebem agendamento ou pedido.

O composer remove espaços das pontas e anexa `"\n\n" . config('prospect.optout_line')` uma única vez.

`ClaudeMessageWriter`:
- usa o SDK com o modelo e as opções das Global Constraints e `maxTokens: 1024`;
- o system prompt vem do arquivo e tem as regras do spec: tom humano, uma dor específica, convite leve para conversar, sem prometer economia nem valores, sem emojis em excesso, até 450 caracteres, sem a linha de descadastro (o composer adiciona);
- devolve o primeiro bloco `text`;
- se `stopReason === 'refusal'` ou o texto vier vazio, lança `RuntimeException`.

- [ ] **Step 1: Escrever os testes que falham, com um fake de `MessageWriter` registrado no container.**
  - `test_appends_optout_line_once`: o fake devolve `"  Oi!  "` e o texto final é `"Oi!\n\nSe preferir não receber mais mensagens minhas, é só responder SAIR."`.
  - `test_alternates_variants_per_niche`: com 1 lead petshop `variant='A'` já existente, `compose` de outro petshop dá `variant==='B'`; o de um restaurante dá `'A'`.
  - `test_locality_phrase_depends_on_city`: o fake captura o `$context`. Para Sertãozinho, `locality` é `'sou aqui de Ribeirão, pertinho de vocês'`.
  - `test_writer_failure_bubbles_up`: o fake lança exceção e `compose` propaga (a Task 6 trata).
- [ ] **Step 2: Rodar `php artisan test --filter=MessageComposerTest`.** Esperado: FAIL.
- [ ] **Step 3: Implementar o composer, a interface, o `ClaudeMessageWriter`, o prompt e o bind.**
- [ ] **Step 4: Rodar o teste.** Esperado: PASS.
- [ ] **Step 5: Teste manual com chave real.** Rodar `php artisan tinker` e chamar `app(MessageWriter::class)->write([...])` com um contexto de exemplo. Esperado: texto em pt-BR com até ~450 caracteres e sem a linha de descadastro.
- [ ] **Step 6: Commit** `feat: geração de mensagem personalizada com Claude`.

---

### Task 6: Comando `prospect:run`

**Files:**
- Create: `app/Console/Commands/ProspectRun.php`
- Test: `tests/Feature/ProspectRunTest.php`

**Interfaces:**
- Consumes: `LeadImporter::import`, `SiteAuditor::audit`, `LeadScorer::score`, `MessageComposer::compose`.
- Produces: `php artisan prospect:run {niche} {--city=*} {--skip-search} {--limit=50}`

O fluxo, nesta ordem:
1. Se não houver `--skip-search`, importar para cada cidade ativa (ou só as de `--city`, pelo nome).
2. Auditar e pontuar os leads do nicho com `audited_at` nulo.
3. Compor a mensagem para os leads do nicho com `status=novo`, canal `whatsapp` e `message` nula, em ordem de `score` decrescente, até `--limit`.

Se `compose` falhar num lead, registrar um aviso, deixar `message` nula e seguir. No fim, imprimir uma tabela com: importados, atualizados, bloqueados, auditados, mensagens geradas, falhas e quantos ficaram sem WhatsApp.

- [ ] **Step 1: Escrever os testes que falham, com o importer, o auditor e o writer falsificados.**
  - `test_runs_full_pipeline_for_niche`: termina com exit 0, os leads ficam com `audited_at`, `score` e `message`.
  - `test_composer_failure_does_not_stop_run`: o writer falha no 1º lead e funciona no 2º. Esperado: 1 com mensagem, 1 sem, exit 0 e a saída contém `falhas` com o valor `1`.
  - `test_sem_whatsapp_leads_get_no_message`: um lead fixo fica com `message` nula.
- [ ] **Step 2: Rodar `php artisan test --filter=ProspectRunTest`.** Esperado: FAIL.
- [ ] **Step 3: Implementar o comando.**
- [ ] **Step 4: Rodar o teste.** Esperado: PASS.
- [ ] **Step 5: Commit** `feat: comando prospect:run`.

---

### Task 7: Painel de leads e envio

**Files:**
- Create: `app/Http/Controllers/LeadController.php`, `resources/views/leads/index.blade.php`, `resources/views/leads/edit.blade.php`, `resources/views/layouts/app.blade.php`
- Create: `app/Services/WhatsAppLink.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/LeadPanelTest.php`, `tests/Unit/WhatsAppLinkTest.php`

**Interfaces:**
- Consumes: os modelos e enums da Task 1 e `config('prospect.daily_cap')`.
- Produces as rotas:
  - `GET /leads` com os filtros `niche`, `city_id`, `status`, `channel`, `min_score`, ordenado por `score` decrescente e paginado de 50 em 50.
  - `GET /leads/{lead}/edit` e `PATCH /leads/{lead}/message`.
  - `POST /leads/{lead}/send`. O formulário usa `target="_blank"`; a rota redireciona para o link do WhatsApp.
  - `PATCH /leads/{lead}/status`.
- Produces `WhatsAppLink::for(string $e164, string $text): string`, que monta `https://web.whatsapp.com/send?phone={e164}&text={rawurlencode($text)}`.

Regras do `send`, checadas nesta ordem:
1. Se o lead não tem canal `whatsapp`, não tem `message`, ou o telefone está em `blocked_phones`: 422.
2. Se o status não é `novo` (duplo clique): redirecionar de volta com o erro "já enviado" e não mudar nada.
3. Se `Lead::sentToday()->count() >= daily_cap`: redirecionar de volta com o erro "limite diário de 20 atingido" e não mudar nada.
4. Caso contrário, em transação com `lockForUpdate`: `status=enviado`, `sent_at=now()`, `status_changed_at=now()`, depois redirect para `WhatsAppLink::for(...)`.

Regras do `status`: aceita qualquer `LeadStatus` e grava `status_changed_at`. Para `nao_contatar` com `phone_e164`, faz `BlockedPhone::firstOrCreate`.

O topo da lista mostra três contadores: "Enviados hoje X/20", "Sem WhatsApp: N" e "Novos com mensagem: N". As linhas sem WhatsApp mostram o telefone, o site e o Instagram (`audit['social']`), sem botão de envio.

- [ ] **Step 1: Escrever os testes que falham.**
  - `WhatsAppLinkTest` (Review Focus 4): para `for('5516991234567', "Olá, João & cia!\nTudo bem? #pet")`, a query `text` decodificada com `rawurldecode` é idêntica ao original e o link começa com `https://web.whatsapp.com/send?phone=5516991234567&text=`.
  - `test_send_marks_lead_and_redirects_to_whatsapp`: redirect para um link `web.whatsapp.com`, `status===enviado` e `sent_at` não nulo.
  - `test_send_blocked_after_daily_cap` (Review Focus 5): com 20 leads `sent_at` hoje, o 21º recebe redirect back com erro de sessão e continua `novo`.
  - `test_double_send_does_not_change_twice` (Review Focus 5): o 2º POST não altera `sent_at` e volta com erro.
  - `test_send_rejected_for_landline`: dá 422.
  - `test_nao_contatar_blocks_phone`: o PATCH com status `nao_contatar` cria um `BlockedPhone`.
  - `test_index_filters_by_channel`: `?channel=sem_whatsapp` só lista leads fixos ou sem telefone.
- [ ] **Step 2: Rodar `php artisan test --filter='LeadPanelTest|WhatsAppLinkTest'`.** Esperado: FAIL.
- [ ] **Step 3: Implementar `WhatsAppLink`, o controller, as rotas e as views.**
- [ ] **Step 4: Rodar os testes.** Esperado: PASS.
- [ ] **Step 5: Verificação manual.** Com `php artisan serve`, abrir `/leads`, enviar um lead de teste com o seu próprio celular como telefone e confirmar que o WhatsApp Web abre com o texto e os acentos intactos.
- [ ] **Step 6: Commit** `feat: painel de leads com envio pelo WhatsApp Web`.

---

### Task 8: Cidades editáveis

**Files:**
- Create: `app/Http/Controllers/CityController.php`, `resources/views/cities/index.blade.php`
- Modify: `routes/web.php`, `resources/views/layouts/app.blade.php` (link no menu)
- Test: `tests/Feature/CityPanelTest.php`

**Interfaces:**
- Produces as rotas `GET /cities`, `POST /cities` (com `name`, obrigatório e único) e `PATCH /cities/{city}/toggle`. O `prospect:run` já usa `active`.

- [ ] **Step 1: Escrever os testes que falham.**
  - Adicionar `Batatais` cria a cidade como ativa.
  - Adicionar uma cidade duplicada dá erro de validação.
  - O toggle inverte `active`.
- [ ] **Step 2: Rodar `php artisan test --filter=CityPanelTest`.** Esperado: FAIL.
- [ ] **Step 3: Implementar.**
- [ ] **Step 4: Rodar `php artisan test` (a suíte inteira).** Esperado: tudo PASS.
- [ ] **Step 5: Commit** `feat: cidades editáveis no painel`.

---

## Como usar ao final da Fatia 1 (o README do projeto deve trazer isto)

1. Preencher `GOOGLE_PLACES_API_KEY`, `ANTHROPIC_API_KEY` e o MySQL no `.env`; rodar `php artisan migrate --seed`.
2. Rodar `php artisan prospect:run petshop` e `php artisan prospect:run restaurante`.
3. Subir o painel com `php artisan serve`, abrir `/leads` e revisar, editar e enviar até 20 mensagens por dia.
4. Quando alguém responder no WhatsApp, mudar o status para `respondeu`.
