# Painel de Prospecção

Busca pet shops e restaurantes de Ribeirão Preto e região no Google, analisa o site de cada um, pontua quem mais precisa de site ou sistema, gera uma mensagem personalizada com o Claude e deixa você enviar pelo WhatsApp Web com um clique.

Nada é enviado sozinho: toda mensagem passa pela sua revisão e pelo seu clique. O painel limita os envios a 20 por dia, para proteger o seu número.

## Requisitos

- PHP 8.3 ou mais novo, com Composer
- MySQL (ou SQLite para testar)
- Chave da API do Google Places (New), criada no Google Cloud
- Chave da API do Claude, criada em console.anthropic.com

## Instalação

```bash
git clone https://github.com/JoaoVD/sistema.git
cd sistema
composer install
cp .env.example .env
php artisan key:generate
```

No `.env`, configure o banco (`DB_CONNECTION=mysql`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) e preencha:

```
GOOGLE_PLACES_API_KEY=...
ANTHROPIC_API_KEY=...
PROSPECT_DAILY_CAP=20
PROSPECT_SENDER_NAME="João Vitor"
```

Depois:

```bash
php artisan migrate --seed
```

O `--seed` cria as cidades: Ribeirão Preto, Sertãozinho, Cravinhos, Jardinópolis, Brodowski e Serrana. Você pode editar a lista em `/cities`.

## Uso no dia a dia

1. Busque e prepare os leads:
   ```bash
   php artisan prospect:run petshop
   php artisan prospect:run restaurante
   ```
   Opções:
   - `--city="Serrana"`: busca só nessa cidade.
   - `--skip-search`: não busca de novo no Google, só analisa e gera as mensagens que faltam.
   - `--limit=50`: limita quantas mensagens são geradas nessa rodada.
2. Abra o painel:
   ```bash
   php artisan serve
   ```
   O endereço é http://127.0.0.1:8000, que abre a tela **Hoje**. Deixe o WhatsApp Web logado no navegador.

   A tela Hoje mostra, nesta ordem, o que fazer no dia:
   - **Responderam:** trate primeiro.
   - **Acompanhamentos:** a 2ª mensagem, 3 dias depois da 1ª, gerada com um clique e enviada uma única vez.
   - **Novos para enviar:** até completar o limite de 20 mensagens do dia, que conta as 1ªs mensagens e os acompanhamentos.
3. Revise a mensagem (clique em "editar" se quiser mudar o texto) e clique em **Enviar no WhatsApp**. O WhatsApp Web abre com o texto pronto e você confirma o envio lá.
4. Quando alguém responder, mude o status para `respondeu`. Se a pessoa pedir para sair, use `nao_contatar`: o número é bloqueado para sempre.
5. Os leads **sem WhatsApp** (só telefone fixo) aparecem no filtro "Canal → Sem WhatsApp", com link do site, da rede social e do Maps, para você abordar por Instagram ou ligação.

## Custos

- **Google Places:** cada rodada faz até 3 consultas por cidade. Confira a cota gratuita atual no Google Cloud.
- **Claude:** uma chamada por mensagem gerada, ao custo de centavos.

## Testes

```bash
php artisan test
```

## Configuração

O arquivo `config/prospect.php` guarda:

- a linha de descadastro;
- o limite diário de envios;
- a lista de sistemas de terceiros que o painel detecta nos sites (Goomer, Anota AI, iFood, SimplesVet etc.). Complete essa lista com os sistemas que você vê na região.

O texto-base das mensagens está em `resources/prompts/message_system.md`. As mensagens só elogiam fatos reais (nota e avaliações no Google a partir de 4,0 com 5+ avaliações, bairro, título e descrição do site); sem esses dados, a mensagem fica mais genérica de propósito.
