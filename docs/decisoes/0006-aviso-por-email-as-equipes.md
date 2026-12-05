# Registro de decisão de arquitetura (ADR) 0006: O site avisa por e-mail a equipe que atende cada pedido novo

Data: 2026-12-04 · Situação: Aceito · Decidido por: Bruno Xavier (respostas 1C e 13A+B do questionário dos formulários do Microsoft Forms)

## Contexto

A especificação de 03/12/2026 tinha "envio de e-mail pelo site" como não objetivo (seção 3) e a regra RN-52, "o site não envia e-mail". Em 04/12/2026, o Bruno decidiu trazer para o site os formulários do Microsoft Forms da unidade: visitas e eventos, manutenção, acesso ao Parque, registro de visitantes e o administrativo. Hoje o Forms avisa por e-mail as equipes que atendem esses pedidos (manutenção, segurança, financeiro). Sem aviso, cada equipe teria de vigiar o painel.

## Decisão

- Cada equipe que atende pedidos ganha um grupo no Joomla e uma lista no painel só com os seus pedidos, com os estados recebido, em andamento, concluído e não atendido; não atendido exige um motivo, que quem pediu lê (resposta 3A da fase 2, 04/12/2026). Quem pede acompanha em Minha área.
- A cada pedido novo, o site envia um e-mail de aviso ao endereço da equipe, guardado nas opções do site (na manutenção, um endereço para o predial e outro para o laboratório). Os pedidos de visita e de evento feitos pelo site avisam o endereço da administração (resposta 8A da fase 2, que resolveu a `PEN-007`). O e-mail diz o tipo do pedido e traz o link para o painel. Não leva dado pessoal sensível (CPF, RG, dados bancários), que fica só no painel. Exceção: o aviso de pedido de acesso à segurança leva todos os dados, CPF inclusive (resposta 11C da fase 3, RN-92; ver ADR 0007).
- O site continua sem enviar e-mail a quem pede, a visitantes ou a leitores. A recuperação de senha por e-mail (RN-51) e a Conecta News (seção 3) continuam como estão.
- O envio usa o correio nativo do Joomla (SMTP), configurado por variáveis de ambiente fora do repositório. No protótipo local, um Mailpit no Docker Compose recebe os e-mails na porta 8027, sem sair da máquina.
- Falha no envio não impede o pedido: o pedido é gravado, a falha vai para o registro do Joomla e o pedido aparece no painel do mesmo jeito.

## Alternativas descartadas

- Só a lista no painel, sem e-mail (resposta 13A pura): as equipes de manutenção, segurança e financeiro precisariam entrar no painel todo dia para descobrir pedidos novos.
- Avisar também quem pede: não foi pedido e amplia o volume de e-mail e os riscos de entrega.
- Serviço de e-mail externo pago: contraria a restrição de custo.

## Consequências

- RN-52 muda para "o site só envia o aviso de pedido novo à equipe que atende (ADR 0006)". O `centro:configurar` deixa de desligar o correio por completo: liga o envio com os dados do ambiente e mantém `mailonline` desligado enquanto não houver servidor configurado.
- Antes da segunda etapa da hospedagem (ADR 0002), a TI da Firjan precisa dizer qual servidor de e-mail a máquina da rede interna pode usar (PEN-002).
- O aviso entra a partir da fase 2 (manutenção), junto com o de visitas e eventos à administração (`docs/especificacoes/2026-12-04-formularios-fase-2.md`).
