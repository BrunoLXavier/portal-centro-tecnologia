# Registro de decisão de arquitetura (ADR) 0007: Dados pessoais sensíveis cifrados no banco, sem prazo de exclusão

Data: 2026-12-04 · Situação: Aceito · Decidido por: Bruno Xavier (respostas 1C, 9C e 14B do questionário dos formulários do Microsoft Forms)

## Contexto

Trazer para o site os formulários de acesso, de visitantes e o administrativo faz o site guardar CPF, RG, data de nascimento, passaporte, CNH, endereço, dados bancários e anexos como notas fiscais e comprovantes. O site roda numa máquina na rede interna, mantida pelo responsável (ADR 0002). A especificação pede o mínimo de dados pessoais e o alinhamento da guarda com a área responsável pela Lei Geral de Proteção de Dados (LGPD) na Firjan (seção 14, PEN-001).

## Decisão

- Os campos sensíveis (CPF, RG, data de nascimento, passaporte, CNH, endereço e dados bancários) são cifrados no banco com a extensão `sodium` do PHP (`sodium_crypto_secretbox`), com uma chave por instalação guardada numa variável de ambiente, fora do repositório e fora do banco.
- Só o grupo da equipe que atende o pedido vê esses campos decifrados no painel. Listas e filtros mostram só os últimos dígitos.
- Anexos de pedidos ficam numa pasta fora da pasta pública do site e só saem por um controlador que confere a permissão.
- Os dados não têm prazo de exclusão (resposta 14B). O histórico fica completo.
- Na fase 1 nenhum desses campos é coletado: a cifra entra com a primeira fase que os coleta (fase 3, acesso).

## Alternativas descartadas

- Cifrar e apagar num prazo definido com a área de LGPD (recomendação de 04/12/2026): o Bruno preferiu manter o histórico.
- Só a permissão do Joomla, sem cifra: uma cópia do banco exporia tudo.
- Não guardar CPF nem dados bancários: desfaria as respostas 1C e 9C.

## Consequências

- Perder a chave torna os campos ilegíveis. A chave entra nas cópias de segurança da máquina, separada da cópia do banco.
- A falta de prazo de exclusão é um risco diante da LGPD (guardar só pelo tempo necessário). Ele continua em `PEN-001` e precisa ser levado à área de LGPD antes da segunda etapa da hospedagem.
- A busca por CPF no painel precisa de um resumo (hash com chave) guardado à parte, porque o campo cifrado não pode ser filtrado.
