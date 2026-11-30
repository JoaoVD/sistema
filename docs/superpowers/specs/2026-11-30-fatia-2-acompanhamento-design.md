# Fatia 2: Acompanhamento — Design

Data: 2026-11-30. Complementa `2026-11-30-prospeccao-design.md`.

## Intenção

No piloto, o que gera resultado é responder rápido a quem respondeu e não esquecer o acompanhamento. O dono precisa abrir o painel e ver **o que fazer hoje**, não o funil inteiro (o funil fica para a Fatia 3).

## Metas

- A tela inicial passa a ser **Hoje**, com 3 blocos nesta ordem:
  1. **Responderam:** leads com status `respondeu`. O lead sai do bloco quando o dono muda o status.
  2. **Acompanhamentos de hoje:**
     - leads `enviado` com `sent_at` há 3 dias ou mais e sem acompanhamento enviado: mostrar a 2ª mensagem, ou o botão para gerá-la, e o botão de envio;
     - leads `enviado` com acompanhamento enviado há 4 dias ou mais: sugestão de marcar `perdido` (quem marca é o dono).
  3. **Novos para enviar:** `novo`, celular, com mensagem e telefone não bloqueado, por pontuação decrescente, limitados ao que falta do limite do dia.
- **2ª mensagem (acompanhamento):**
  - gerada pelo Claude, sob demanda, quando o dono clica, para não gastar com quem já respondeu;
  - recebe a 1ª mensagem como contexto;
  - até cerca de 250 caracteres;
  - nunca "viu minha mensagem?";
  - traz algo leve ou útil e termina com uma saída gentil;
  - editável antes do envio;
  - sai na mesma conversa do WhatsApp Web, pelo mesmo mecanismo de link.
- **Limite diário de 20:** passa a contar primeiras mensagens mais acompanhamentos.
- **Status `enviado` marcado à mão:** grava `sent_at` se estiver vazio.
- **A lista atual continua** como "Todos os leads".

Exemplo de tom aprovado:

> Oi de novo! Sei que a rotina de pet shop é corrida, então vou ser breve 😊 Se em algum momento fizer sentido organizar os agendamentos de banho e tosa num lugar só, é só me chamar que eu te mostro como ficaria. E se não for o momento, tudo certo também, obrigado pela atenção!

## Não-metas

- Colunas por etapa e arrastar e soltar (opção B, descartada).
- O aviso "N enviados sem status" (redundante com o acompanhamento).
- Mais de um acompanhamento por lead.
- Geração automática em lote dos acompanhamentos.
- Linha de descadastro no acompanhamento (já foi enviada na 1ª mensagem, na mesma conversa).

## Abordagens consideradas

- **A. Tela "Hoje"** — escolhida pelo dono: responde o que fazer agora e não precisa de arrastar e soltar.
- **B. Colunas por etapa** — descartada: mostra o funil, mas não o que fazer hoje, e com 200 leads as colunas viram listas enormes.
- **C. As duas** — descartada: o dobro de tela para manter.

## Decisões do Claude (o dono pode corrigir)

- A 2ª mensagem é gerada por um botão na própria tela Hoje, e não ao abrir a página, para a página não ficar lenta esperando o Claude.
- A 2ª mensagem não recebe a linha de descadastro.
