# Registro de decisão de arquitetura (ADR) 0008: os formulários do site se configuram por um catálogo de campos no código e ajustes no banco

Data: 2026-12-04 · Situação: Aceito · Decidido por: Bruno Xavier

## Contexto

O site tem seis formulários (Pedir visita, Pedir evento, Solicitar manutenção, Pedir acesso, Pedido administrativo e Enviar notícia), feitos um a um em código. Nomes de campos e textos de ajuda ficam em arquivos de idioma e os limites em constantes; mudar qualquer um exige um desenvolvedor. A administração precisa mudar, por campo, nome, ajuda, limites, se aparece, se é obrigatório e a ordem. As regras que dependem dos campos (conflito de sala, agenda pública, cifra do CPF, caminhos do administrativo) não podem quebrar.

## Decisão

Cada formulário declara no código um catálogo dos seus blocos e campos, com os textos e limites atuais como padrão, o teto de cada limite e a trava dos campos de que uma regra depende. Uma tabela guarda só os ajustes da administração. O site desenha e confere cada formulário pela configuração efetiva (catálogo mais ajustes), e a tela Centro › Formulários edita os ajustes. Sem ajustes, tudo fica como antes. Especificação: `docs/especificacoes/2026-12-04-configuracao-dos-formularios.md`.

## Alternativas descartadas

- Construtor genérico de formulários, fluxos e telas: as partes que variam entre formulários são as regras, que um construtor não cobre sem código próprio; obrigaria a refazer as fases 1 a 5.
- Campos personalizados do Joomla (`com_fields`): guardam o valor fora das tabelas próprias e não têm limite de anexos.
- Abas nas opções do componente: reordenar em lista repetível é ruim, e a tela de opções ficaria enorme.

## Consequências

- Campo novo continua exigindo código: entra no catálogo, e a administração passa a configurá-lo.
- As conferências de obrigatório e limite deixam as constantes e passam a ler a configuração efetiva; a regra de domínio guarda só o teto.
- Os leiautes do site passam a desenhar os campos pela ordem configurada.
- Construído só depois de as fases 3 a 5 dos formulários chegarem ao `main`.
