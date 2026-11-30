# Painel de Prospecção — Design

Data: 2026-11-30

## Intenção e porquê

O dono do projeto é desenvolvedor freelancer (sites, sistemas web e, se necessário, apps) e quer uma operação própria para **encontrar estabelecimentos que precisam de site ou sistema, abordá-los e organizar o funil**, recebendo os leads que responderem para negociar pessoalmente (por chat ou telefone; o atendimento é só remoto).

Até hoje fechou 2 clientes, nenhum por abordagem fria comprovada:
- uma **revendedora independente** (Natura, Boticário), que precisava de um sistema para se organizar;
- um **pet shop**, cujo sistema antigo era defasado e **cobrava mensalidade alta**.

O primeiro uso é um **piloto**: aprender qual mensagem e qual nicho trazem resposta, antes de escalar.

## Metas

- Encontrar pet shops e restaurantes em **Ribeirão Preto e região** via Google Places API.
- Qualificar cada um por **sinais de dor visíveis de fora**: não tem site; site fora do ar, sem HTTPS, que quebra no celular ou com tecnologia/copyright antigos; link de agendamento ou cardápio de um sistema terceiro (indica mensalidade paga a alguém); avaliações no Google reclamando de agendamento, pedido ou atendimento.
- Gerar uma **mensagem personalizada por lead**, com IA (API do Claude), citando a dor encontrada, uma variação por nicho, com a menção "sou de Ribeirão" e uma opção clara de não receber mais contato.
- Envio **semiautomático**: o dono revisa e clica em "Enviar", que abre o WhatsApp Web com o texto já preenchido (link `wa.me`). Nada sai sem o clique dele.
- Acompanhar o status de cada lead e **lembrar dos acompanhamentos** pendentes.
- Medir a taxa de resposta por nicho e por variação de mensagem.

## Não-metas

- Envio automático em massa ou automação não oficial do WhatsApp (risco de banimento do número).
- Ler as respostas do WhatsApp automaticamente. No piloto, o dono **marca manualmente** quem respondeu.
- API oficial do WhatsApp Business (fica para depois do piloto, se ele der resultado).
- Detectar o sistema interno (PDV, ERP) do estabelecimento; isso não é visível de fora.
- Revendedoras independentes (não aparecem no Maps e exigem outro canal).
- Hospedagem, acesso multiusuário ou uso no celular.

## Anti-metas (é fracasso mesmo que funcione)

- Levar mais de **7 dias** até a primeira mensagem real enviada (Fatia 1).
- Ter o número de WhatsApp do dono banido ou bloqueado por denúncias.
- Mensagens genéricas iguais para todo mundo.
- Funil com status errado porque o dono esqueceu de marcar e nada o lembrou.

## Restrições

- **Stack:** Laravel + MySQL, que é o que o dono domina e vai manter.
- **Roda no PC do dono** (local), com uso pelo navegador e envio pelo WhatsApp Web. As tarefas agendadas (lembretes, buscas) só rodam com o PC ligado; o agendador do Laravel precisa de cron ou do Agendador de Tarefas do Windows.
- **Dados:** somente a API oficial do Google Places. Raspar o Google Maps está fora (viola os termos e quebra).
- **Custos:** a cota gratuita do Google Places deve cobrir o piloto (confirmar o preço atual na configuração); a geração de mensagens custa centavos por lead.
- **LGPD:** é contato B2B com dados públicos do estabelecimento, sob interesse legítimo. Toda mensagem oferece descadastro, e quem pedir para sair entra numa lista de bloqueio que nunca mais é abordada.
- **Volume do piloto:** de 100 a 200 abordagens no total, divididas entre os dois nichos.

## Abordagens consideradas

| | Abordagem | Troca |
|---|---|---|
| A | Script em Python + Google Sheets | Primeiro envio em 2 a 4 dias e barato; limitado e feio se crescer. **Recomendada pelo Claude.** |
| **B** | **Painel web próprio (Laravel)** | **Escolhida pelo dono.** Melhor de usar, escala e vira portfólio; o risco é construir demais antes de validar. |
| C | CRM pronto + script de busca | Organização pronta, mas personalização e envio pelo WhatsApp desajeitados, e dependência de terceiros. |

**Escolha: B**, entregue em fatias para conter o risco de atraso.

Decisões de canal tomadas na conversa:
- **Envio semiautomático** (em vez de totalmente automático, que traz risco de ban, ou de só entregar a lista).
- **Respostas marcadas à mão** no painel (em vez da API oficial do WhatsApp, cara e complexa, ou do e-mail, que esse público quase não lê).

## Fatias de entrega

1. **Fatia 1 — começar a enviar (meta: até 7 dias)**
   - Buscar no Google Places por nicho e cidade, salvando nome, endereço, telefone, site, nota, número de avaliações e link do Maps.
   - Classificar o telefone como celular ou fixo. O botão de WhatsApp só aparece para celular. Leads só com fixo vão para a fila **"sem WhatsApp"**, com link do site e do Instagram (se houver), para abordagem manual por mensagem direta no Instagram ou ligação. O painel mostra quantos leads estão nessa fila.
   - Analisar o site: acessível ou não, HTTPS, viewport mobile, sinais de idade, links de sistemas terceiros conhecidos.
   - Calcular uma pontuação de prioridade a partir dos sinais.
   - Gerar a mensagem com IA; o dono pode editar antes de enviar.
   - Lista de leads com filtros (nicho, cidade, pontuação, status) e o botão "Enviar no WhatsApp" (`wa.me` com o texto codificado), que marca o lead como `enviado` com data.
   - Status manual: `novo → enviado → respondeu → em negociação → fechado / perdido / não contatar`.
2. **Fatia 2 — acompanhamento**
   - Colunas por etapa.
   - Lembrete de acompanhamento: enviado há mais de 3 dias sem resposta, com uma segunda mensagem gerada.
   - Aviso diário ao abrir o painel: "N enviados sem status atualizado" e "N acompanhamentos para hoje".
   - Destaque dos leads em `respondeu`: esse é o "aviso para o dono tratar".
3. **Fatia 3 — números do piloto**
   - Taxa de resposta por nicho e por variação de mensagem.
   - Histórico do lead (o que foi enviado, quando, mudanças de status).

## Decidido pelo dono

- Nichos: pet shop e restaurante, com mensagens separadas.
- Região: Ribeirão Preto, Sertãozinho, Cravinhos, Jardinópolis, Brodowski e Serrana, com a lista editável no painel. Fora de Ribeirão, a mensagem diz "sou aqui de Ribeirão".
- Leads só com telefone fixo: fila separada "sem WhatsApp" (não descartar, não buscar celular automaticamente).
- Atendimento só remoto.
- Envio semiautomático pelo WhatsApp Web; respostas marcadas manualmente.
- Painel em Laravel + MySQL, rodando no PC dele.

## Decisões do Claude (o dono pode corrigir)

- **Variações de mensagem:** 2 variações por nicho (A e B), alternadas automaticamente. A variação fica gravada em cada envio desde a Fatia 1. Mais do que 2 não dá números confiáveis com 100 a 200 envios.
- **Avaliações do Google:** ficam fora da Fatia 1. A API devolve no máximo 5 avaliações, num nível de preço mais caro, e exige uma chamada de IA por lead. Isso pode entrar como opcional depois do piloto.
- **Acompanhamento:** um único acompanhamento, 3 dias após o envio. Sem resposta 4 dias depois disso, o painel sugere `perdido`, mas quem marca é o dono.
- **Limite diário de envios:** 20 por dia no número do dono, com aviso no painel ao chegar no limite, para proteger o número.

## Em aberto (decisão do dono, afeta só o texto da mensagem)

- **Modelo de preço:** cobrança única ou mensalidade? O argumento "pague menos que o sistema atual" só vale se for verdade em 12 a 24 meses. Até isso ser definido, as mensagens não prometem economia em valores.

## Deixado para quem construir

- Estrutura de tabelas, filas, organização do código.
- Lista exata de "sistemas terceiros conhecidos" a detectar (começar pelos mais comuns de agendamento pet e cardápio/delivery).
- Fórmula da pontuação de prioridade.
- Prompt de geração de mensagem (curto, tom humano, até cerca de 500 caracteres, uma dor específica, um convite leve para conversar e opção de descadastro).
- Interface (Blade/Livewire ou outra coisa no ecossistema Laravel).
