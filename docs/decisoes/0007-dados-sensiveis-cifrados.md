# Registro de decisão de arquitetura (ADR) 0007: Dados pessoais sensíveis cifrados no banco, com prazo de exclusão configurável

Data: 2026-12-04 · Situação: Aceito · Decidido por: Bruno Xavier (respostas 1C, 9C e 14B do questionário dos formulários do Microsoft Forms; respostas 1B, 11C e 12B da fase 3)

## Contexto

Trazer para o site os formulários de acesso, de visitantes e o administrativo faz o site guardar CPF, RG, data de nascimento, passaporte, CNH, endereço, dados bancários e anexos como notas fiscais e comprovantes. O site roda numa máquina na rede interna, mantida pelo responsável (ADR 0002). A especificação pede o mínimo de dados pessoais e o alinhamento da guarda com a área responsável pela Lei Geral de Proteção de Dados (LGPD) na Firjan (seção 14, PEN-001).

## Decisão

- Os campos sensíveis (CPF, RG, data de nascimento, passaporte, CNH, endereço e dados bancários) são cifrados no banco com a extensão `sodium` do PHP (`sodium_crypto_secretbox`), com uma chave por instalação guardada na variável de ambiente `CENTRO_CHAVE_CIFRA`, fora do repositório e fora do banco, gerada pelo comando `centro:chave`. Sem a chave, o formulário que coleta esses campos fica fora do ar e nada é gravado (resposta 12B da fase 3).
- Só o grupo da equipe que atende o pedido vê esses campos decifrados no painel. Listas e filtros mostram só os últimos dígitos.
- Anexos de pedidos ficam numa pasta fora da pasta pública do site e só saem por um controlador que confere a permissão.
- Cada formulário que guarda esses campos tem nas opções um prazo para apagá-los depois do fim do pedido, vazio por padrão, que significa nunca (resposta 1B da fase 3, que substitui a 14B). Uma tarefa diária apaga os campos sensíveis e os anexos; o resto do pedido fica no histórico.
- O CPF é opcional no pedido de acesso (fase 3). O aviso por e-mail à segurança leva o CPF em claro (resposta 11C da fase 3), por exceção ao ADR 0006.
- Na fase 1 nenhum desses campos é coletado: a cifra entra com a primeira fase que os coleta (fase 3, acesso, `docs/especificacoes/2026-12-04-formularios-fase-3.md`).

## Alternativas descartadas

- Construir sem prazo e só pôr no ar depois da resposta da área de LGPD (recomendação da fase 3): o Bruno preferiu deixar o prazo pronto nas opções.
- Parar a fase 3, ou guardar sem CPF, até a área de LGPD responder: atrasaria as fases 3 e 4.
- Só a permissão do Joomla, sem cifra: uma cópia do banco exporia tudo.
- Não guardar CPF nem dados bancários: desfaria as respostas 1C e 9C.

## Consequências

- Perder a chave torna os campos ilegíveis. A chave entra nas cópias de segurança da máquina, separada da cópia do banco.
- Enquanto o prazo ficar vazio, guardar sem prazo é um risco diante da LGPD (guardar só pelo tempo necessário), e o CPF no e-mail sai da máquina sem a cifra. Os dois continuam em `PEN-001`, para a área de LGPD definir o prazo antes de os formulários irem ao ar.
- A busca por CPF no painel precisa de um resumo (hash com chave) guardado à parte, porque o campo cifrado não pode ser filtrado.
