# Textos e e-mails configuráveis (PEN-008): especificação

Data: 2026-12-05 · Pedido por: Bruno Xavier · Situação: aprovada (mockup e especificação, 05/12/2026)

Decisões do questionário de 05/12/2026: 1D (todos os textos, inclusive faixas de aviso e de prazo), 2A (na tela Centro › Formulários), 3B (marcadores), 4A (texto simples). Continua a configuração dos formulários (ADR 0008, RN-114 a RN-120, RF-63), que deixou estes textos de fora.

## Objetivo

A administração muda, sem desenvolvedor, o que a pessoa lê nos formulários do site e nos e-mails de aviso: títulos e introduções das páginas e dos blocos, faixas de aviso e de prazo, textos de confirmação, e assunto e texto dos e-mails às equipes.

## Abordagens consideradas

- **A. Catálogo de textos no código, ajustes no banco, na tela dos formulários (escolhida, 2A).** Igual ao catálogo dos campos: o código declara os textos de cada formulário, com o texto de hoje como padrão e os marcadores que aceitam; o banco guarda só o que mudou.
- **B. Tela própria Centro › Textos.** Descartada: dois lugares para o mesmo formulário.
- **C. Substituições de texto do Joomla.** Quase sem código, mas mostra chaves técnicas, mistura milhares de textos do Joomla e deixa quebrar um `%d`. Descartada.
- **D. Um artigo por texto.** Dezenas de artigos soltos. Descartada.

## Escopo

- Dentro:
  - Os seis formulários do site (Pedir visita, Pedir evento, Solicitar manutenção, Pedir acesso, Pedido administrativo, Enviar notícia) e os blocos comuns Solicitante e Visitantes.
  - Por formulário: título e introdução da página; faixas de aviso e de prazo; texto da ciência; título e texto da confirmação.
  - Por bloco: título e introdução (diálogo "Editar bloco").
  - E-mails de aviso às equipes (ADR 0006): pedido novo de manutenção, de acesso e administrativo, "Enviar o que falta" do administrativo e o resumo diário da recepção: assunto e texto.
- Fora:
  - Textos do painel, do registro de achados e dos componentes do Joomla (menu, entrar, perfil), que já mudam pelo painel do Joomla.
  - Criar ou apagar textos; mudar quando uma faixa aparece (a regra continua no código).
  - Texto com formatação além de parágrafo e link (4A).
  - Outros idiomas.

## Regras de negócio

| ID | Regra | Origem |
| --- | --- | --- |
| RN-121 | A administração muda os textos do catálogo de cada formulário (página, faixas, ciência, confirmação), o título e a introdução de cada bloco e o assunto e o texto de cada e-mail de aviso; "Voltar ao padrão" desfaz. Sem nenhum texto mudado, páginas e e-mails ficam como hoje. | PEN-008, 1D, 2A |
| RN-122 | Os números e dados de cada texto entram por marcadores entre chaves (por exemplo, `{prazo_dias}`, `{numero}`). Cada texto aceita só os marcadores do seu catálogo, que são os dados que ele já mostra hoje; marcador desconhecido impede salvar; tirar um marcador é permitido, com aviso. Não há marcador de CPF nem de dado cifrado. | 3B, ADR 0006, ADR 0007 |
| RN-123 | Texto simples: linha em branco separa parágrafos, quebra simples vira quebra de linha, endereço começado por `http://`, `https://` ou `www.` vira link; nenhum HTML digitado passa. | 4A |
| RN-124 | O texto de cada e-mail precisa ter `{link}`, para quem recebe chegar à ficha; sem ele, não salva. | mockup aprovado, tela 4 |
| RN-125 | Texto com número vale para qualquer quantidade: o site não tem singular e plural para os textos mudados. | proposta minha |
| RF-67 | Tela Centro › Formulários: seção "Textos da página", "Editar bloco" e, nos formulários com aviso, "E-mails de aviso", com o editor de marcadores e a prévia (mockup, telas 1 a 4). Só a Administração, como RF-63. | 2A |

## Mockups

`docs/especificacoes/mockups/2026-12-05-textos-configuraveis.html`, aprovado pelo Bruno em 05/12/2026: telas 1 (textos da página), 2 (editar bloco), 3 (editar texto com marcadores), 4 (e-mails de aviso) e 5 (a página no site).

## Desenho

- Domínio (`Dominio/Formularios`): `TextoDoCatalogo` (chave, nome na tela, chave de idioma do padrão, marcadores aceitos, se `{link}` é obrigatório, se é longo) e `Marcadores` (lista os marcadores de um texto, confere contra os aceitos, troca pelos valores). Puros, sem Joomla.
- O padrão sai do arquivo de idioma de hoje, com `%d`, `%s` e `%1$d` trocados pelos marcadores na ordem do catálogo: o texto padrão não é copiado.
- Tabela nova `#__centro_formularios_textos` (formulário, chave, texto, alterado em, alterado por), só com o que mudou. Título e introdução do bloco usam as colunas `rotulo` e `ajuda` da linha do bloco em `#__centro_formularios_ajustes`, que hoje só guarda a ordem.
- Site: `Site\Helper\TextoConfigurado` escapa, aplica RN-123 e troca os marcadores; sem ajuste, devolve o mesmo HTML de hoje.
- E-mails: `AvisoPeloJoomla` pede o texto configurado com os valores do pedido; sem ajuste, monta como hoje.

## Critérios de aceite

- [ ] `RN-121`: mudar a introdução de Pedir visita mostra o texto novo na página; "Voltar ao padrão" volta ao de hoje. Sem nenhum ajuste, o corpo do HTML das seis páginas é igual ao de antes (comparação como na configuração dos campos).
- [ ] `RN-121`: mudar o título e a introdução do bloco "A visita" muda o site; o painel e a ficha continuam com o nome do catálogo.
- [ ] `RN-122`: `{prazo_dia}` na faixa do prazo perto desliga "Aplicar" e aparece em vermelho; `{prazo_dias}` passa e a página mostra o número calculado.
- [ ] `RN-123`: uma introdução com duas linhas em branco e `www.exemplo.invalid` vira três parágrafos e um link; `<b>` digitado aparece como texto.
- [ ] `RN-124`: o texto do aviso de manutenção sem `{link}` não salva; com ele, o e-mail chega ao Mailpit com o número, o tipo e o link certos.
- [ ] `RF-67`: um usuário do grupo Manutenção não abre a tela; a Administração abre, e a lista mostra quem mudou por último.
