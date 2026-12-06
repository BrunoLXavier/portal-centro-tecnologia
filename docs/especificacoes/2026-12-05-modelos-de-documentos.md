# Modelos de documentos e PDF gerado no site: especificação

Data: 2026-12-05 · Pedido por: Bruno Xavier (chamado 111) · Situação: aprovada (05/12/2026)

## Objetivo

A administração cadastra, para cada campo de arquivo dos formulários de pedido, um modelo do documento que o campo pede (por exemplo, MAT-15, FIN-007, anuência do líder, termo de compromisso). A pessoa baixa o modelo ou o preenche no site, e o site gera um PDF no estilo do modelo, que entra sozinho no campo. Hoje a pessoa precisa achar o modelo por fora, preencher no Word e anexar.

Decisões do Bruno de 05/12/2026: primeiro questionário 1A 2B 3A 4A 5A 6B (3B do questionário dos chamados 109 a 111: baixar e gerar PDF num plano só); segundo questionário 1A 2A; mockup aprovado no mesmo dia. Arquitetura no ADR 0011.

## Escopo

- **Dentro:**
  - Cadastro de modelos no painel (Centro › Cadastros, aba Modelos de documentos): o Word com marcadores, o campo de arquivo, se pede assinatura e a configuração de cada marcador.
  - Nos formulários, a faixa do modelo no campo de arquivo: "Baixar modelo (Word)" e "Preencher no site".
  - O preenchimento no site, com os valores já preenchidos do Solicitante e do formulário, e o PDF gerado entrando no campo.
  - A página "Modelos de documentos" no site, com um cartão na página Pedidos.
  - "Corrigir" um documento gerado, nas páginas "Minhas …" do pedido, enquanto ele está aberto.
  - A guarda dos valores, cifrada nos sensíveis, até o pedido acabar.
  - O conversor (Gotenberg) no Compose do protótipo e no da produção.
- **Fora:**
  - Assinatura digital pelo site (resposta 4A, não a 4D). O site não assina nada.
  - Rodapé de "preenchido por" no PDF (4B não escolhida).
  - Linhas que se repetem no Word (uma tabela com uma linha por item): o modelo preenche só marcadores simples.
  - As fotos de Enviar notícia e os formulários sem campo de arquivo (visita, manutenção, visitantes).
  - Modelo em mais de um campo: cada campo tem no máximo um modelo.

## Regras de negócio

**RN-152 (novo): onde estão os modelos.** Os campos de arquivo do Pedido administrativo (todos os documentos de RN-147, inclusive "Outros anexos"), o "De acordo" do Pedir acesso e os "Documentos" do Pedir evento aceitam um modelo cada. Um modelo pertence a um campo só. Campo sem modelo publicado fica como hoje. Origem: chamado 111, 1A.

**RN-153 (novo): o modelo.** O modelo tem nome, campo de arquivo, arquivo Word (`.docx`, até 10 MB), "pede assinatura" (sim ou não) e publicado (sim ou não). Ao receber o Word, o painel lê os marcadores `{{nome}}` do texto, das tabelas, do cabeçalho e do rodapé. Cada marcador tem:
- o nome que a pessoa vê (obrigatório);
- a ajuda, um texto curto que aparece sob o campo, como nos formulários (obrigatória, pedido do Bruno e resposta 2A do terceiro questionário, 05/12/2026);
- o tipo: texto, texto longo, data, número, valor em reais, CPF, e-mail ou telefone;
- obrigatório (sim ou não);
- sensível (sim ou não);
- de onde vem: nenhum (a pessoa digita), um campo do Solicitante ou um campo do mesmo formulário (no Pedido administrativo, também os do tipo do campo).

O mesmo marcador repetido no Word recebe o mesmo valor. O modelo só é publicado com todos os marcadores configurados, cada um com nome e ajuda. Trocar o Word refaz a lista: os marcadores que continuam mantêm a configuração, os que saíram somem, e os novos ficam "a configurar" e despublicam o modelo até serem configurados. Origem: 2B e mockup (telas 5 e 6).

**RN-154 (novo): o valor no documento.** Data sai como dd/mm/aaaa, valor em reais como "R$ 1.234,56", CPF e telefone no formato de RN-136, número como digitado. O texto é escrito como texto, sem formatação vinda da pessoa. Marcador opcional vazio some do documento. Origem: minha proposta, para o PDF seguir os formatos que o site já usa.

**RN-155 (novo): no formulário.** O campo com modelo publicado mostra o nome do modelo, se pede assinatura, "Baixar modelo (Word)" e, com o conversor no ar, "Preencher no site". O campo continua aceitando arquivo solto, com os limites de hoje (RN-109, RN-118); o PDF gerado conta como um dos arquivos do campo. Origem: 1A, 3A.

**RN-156 (novo): preencher no site.** "Preencher no site" abre o preenchimento sobre o formulário, com um campo para cada marcador, na ordem em que aparecem no Word, com o nome e a ajuda configurados.
- O marcador com origem vem preenchido com o valor que está no formulário naquele momento, com a marca "do Solicitante" ou "do formulário". A pessoa pode mudar o valor ali sem mudar o formulário (5A).
- Os tipos são conferidos como nos formulários (RN-136, RN-138). O obrigatório vazio impede gerar.
- "Gerar PDF" preenche o Word e o converte. Sem assinatura, o PDF entra no campo como arquivo anexado, com "Ver", "Refazer" e "Tirar" (3A). Com assinatura, o PDF não entra no pedido: a faixa mostra "Baixar para assinar", os três passos (preencher, assinar pelo gov.br ou à mão, anexar) e o campo espera o PDF assinado como arquivo solto (4A).
- "Refazer" reabre o preenchimento com os valores da vez anterior e troca o PDF.
- A conversão tem até 30 segundos; se falhar, a pessoa vê "Não foi possível gerar o PDF agora. Baixe o modelo e anexe o arquivo." e o formulário segue.
- Gerar não exige login, como os formulários; o PDF gerado e os valores ficam presos à sessão até o envio. Se o pedido não for enviado, a rotina diária apaga o que tiver mais de 24 horas. Para o conversor não virar serviço aberto, valem até 20 gerações por sessão e 200 no site inteiro por hora; passado o limite, a pessoa vê o aviso e baixa o modelo.

**RN-157 (novo): o que fica guardado.** No envio, o PDF gerado vira anexo do pedido, com as regras dos anexos de hoje, e os valores do preenchimento ficam guardados com o pedido, os sensíveis cifrados (ADR 0007). Quando o pedido chega ao fim (administrativo: concluído ou não atendido; acesso: liberado ou não atendido; evento: realizado, recusado ou cancelado), os valores se apagam e fica só o PDF. A mudança de estado apaga na hora, e a rotina diária apaga o que tiver escapado. Origem: 6B e 2A do segundo questionário.

**RN-158 (novo): corrigir.** Nas páginas "Minhas …" do site (Minhas visitas na aba de eventos, Minhas solicitações de acesso, Meus pedidos administrativos), enquanto o pedido não chegou ao fim, cada documento gerado no site tem "Corrigir": reabre o preenchimento com os valores guardados, e o PDF novo entra no pedido como versão nova, sem apagar a anterior.
- A equipe do pedido recebe o aviso por e-mail de "documento corrigido", sem nome e sem dados sensíveis (ADR 0006).
- Documento que pede assinatura não entra corrigido: "Corrigir" gera o PDF para baixar e assinar, e o assinado chega pelo caminho que o pedido já tem (no administrativo, "Enviar o que falta" em aguardando correção).
- Arquivo anexado pela pessoa, sem o site gerar, não tem "Corrigir".
- O painel mostra as versões na ficha do pedido, com o nome do documento e a data.
Origem: 6B e mockup (tela 4).

**RN-159 (novo): conversor fora do ar.** O site confere se o conversor responde, no máximo uma vez por minuto. Fora do ar, some "Preencher no site", o campo mostra "Preencher no site está fora do ar agora. Baixe o modelo, preencha no Word e anexe o arquivo." e "Corrigir" fica indisponível com a mesma frase. O painel mostra o aviso no topo da lista de modelos. Origem: ADR 0011 e mockup (tela 7).

**RN-160 (novo): a página Modelos de documentos.** A página lista os modelos publicados, agrupados pelo formulário e, no Pedido administrativo, pelo tipo, com o campo, se pede assinatura, "Baixar (Word)" e "Abrir o pedido". Só baixa: preencher acontece dentro do formulário. A página Pedidos ganha o cartão "Modelos de documentos". Sem modelo publicado, a página diz "Nenhum modelo publicado ainda." Origem: 1A e mockup (tela 3).

**RF-74 (novo): painel.** Aba "Modelos de documentos" em Centro › Cadastros (RF-72), com a mesma permissão da aba Listas de opções: lista (busca pelo nome; colunas Modelo, Formulário › campo, Assinatura, Marcadores, com "N de M" e destaque quando falta configurar, e Publicado) e ficha (nome, campo, Word com Trocar e Baixar, pede assinatura, publicado, tabela de marcadores com nome, ajuda, tipo, obrigatório, sensível e origem, e "Testar", que gera um PDF com valores de exemplo de cada tipo, sem guardar nada).

**RF-75 (novo): conversor.** Serviço `conversor` (Gotenberg) no `compose.yaml` e no `compose.producao.yaml`, sem porta publicada, com a versão fixada; endereço em `CENTRO_CONVERSOR_URL`. Vazio, o site trata como fora do ar (RN-159).

**Alterações:** RN-109 e RN-147 passam a citar RN-155 (o PDF gerado é um dos arquivos do campo); RF-69 (a página Pedidos) ganha o cartão "Modelos de documentos"; RF-72 ganha a aba de RF-74.

**Pendências:** PEN-001 passa a citar os valores dos documentos gerados (RN-157), que têm prazo próprio (o fim do pedido) mas guardam dado pessoal enquanto o pedido está aberto.

**Ponto de partida (resposta 1A do terceiro questionário):** quando a tarefa terminar, nada fica sem descrição.
- Os modelos iniciais são montados a partir dos documentos preenchidos achados no e-mail do Bruno (termo de compromisso da frota SL-006, ficha do produto, justificativa de preço e técnica, solicitação de enquadramento NIT, termo de referência): os dados apagados, os marcadores no lugar e a ajuda escrita em cada marcador. O campo de arquivo de cada um é proposto no plano e conferido pelo Bruno na instalação. Os Word ficam só no site local e na pasta do projeto, nunca no Git, porque vêm de documentos reais.
- Todo campo dos formulários do site que hoje não tem ajuda ganha uma, gravada pelo painel (configuração dos formulários, RN-114) no site local, com cópia do banco antes. A lista dos textos vai ao Bruno antes de gravar.

## Mockups

`docs/especificacoes/mockups/2026-12-05-modelos-de-documentos.html`, aprovado em 05/12/2026: campo de arquivo com modelo (três estados), preencher no site, página Modelos de documentos, corrigir num pedido aberto, lista e ficha do painel, conversor fora do ar.

## Critérios de aceite

- [ ] `RN-153`: quando a administração envia um Word com `{{nome}}`, `{{cpf}}` e `{{destino}}`, então a ficha lista os três como "a configurar" e recusa publicar até os três terem nome e tipo.
- [ ] `RN-153`: quando a administração troca o Word por um que não tem `{{cpf}}` e tem `{{lider}}`, então `{{cpf}}` some, `{{nome}}` e `{{destino}}` mantêm a configuração e o modelo fica não publicado.
- [ ] `RN-155`: quando o campo tem modelo publicado, então o formulário mostra "Baixar modelo (Word)" e "Preencher no site"; sem modelo, o campo fica igual ao de hoje.
- [ ] `RN-156`: quando a pessoa abre "Preencher no site" com o Solicitante preenchido, então os marcadores com origem no Solicitante vêm preenchidos e marcados, e "Gerar PDF" com um obrigatório vazio é recusado com a mensagem no campo.
- [ ] `RN-156`: quando o modelo não pede assinatura, então o PDF gerado aparece no campo com "Ver", "Refazer" e "Tirar" e vai no envio como anexo do pedido.
- [ ] `RN-156`: quando o modelo pede assinatura, então o PDF gerado não vai no envio e o campo continua pedindo o arquivo assinado.
- [ ] `RN-157`: quando o pedido passa a concluído (ou ao fim do formulário dele), então os valores guardados se apagam e o PDF continua na ficha.
- [ ] `RN-157`: quando um valor é marcado como sensível, então ele não aparece em claro no banco.
- [ ] `RN-158`: quando a pessoa corrige um documento de um pedido aberto, então o pedido passa a ter a versão 2 ao lado da 1 e a equipe recebe o aviso sem dados pessoais.
- [ ] `RN-159`: quando o conversor está parado, então o formulário mostra só "Baixar modelo (Word)" com o aviso, e o envio do pedido funciona.
- [ ] `RN-160`: quando há modelos publicados, então a página os mostra agrupados pelo formulário e o cartão aparece na página Pedidos.
