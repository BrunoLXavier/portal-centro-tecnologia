# Registro de decisão de arquitetura (ADR) 0011: PDF gerado de modelo Word, preenchido pelo PHPWord e convertido num contêiner à parte (Gotenberg)

Data: 2026-12-05 · Situação: Aceito · Decidido por: Bruno Xavier (chamado 111: respostas 2B do primeiro questionário e 1A do segundo)

## Contexto

O chamado 111 pede que a administração cadastre modelos de documentos (MAT-15, FIN-007, anuência do líder, termo de compromisso) para cada campo de arquivo dos formulários, e que a pessoa possa preencher o modelo no site e receber um PDF no estilo do modelo, que entra no pedido. Não há modelos em branco: a administração vai montar cada um a partir dos documentos de hoje, que são arquivos do Word. A imagem oficial do Joomla não tem como converter Word em PDF, e o site roda na rede interna, sem serviço pago nem dado pessoal saindo dela (ADR 0002, ADR 0009).

## Decisão

- O modelo é um arquivo Word (`.docx`) com marcadores no texto, no formato `{{nome}}` (letras minúsculas, números e sublinhado).
- O preenchimento do Word é feito em PHP pelo `TemplateProcessor` da biblioteca PHPWord (`phpoffice/phpword`, gratuita, licença LGPL 3), que vai dentro do `pkg_centro`. É a primeira biblioteca de terceiros no pacote: o empacotamento passa a incluir uma pasta `vendor` própria do componente, só com as bibliotecas de execução.
- A conversão do Word preenchido em PDF é feita pelo Gotenberg (`gotenberg/gotenberg`, gratuito, licença MIT, com o LibreOffice dentro), num contêiner próprio (`conversor`) no Compose do protótipo e no da produção, sem porta publicada: o Joomla o chama pela rede do Docker (`CENTRO_CONVERSOR_URL`, padrão `http://conversor:3000`).
- O conversor fica atrás de uma porta (`ConversorDePdf`). Sem ele, ou fora do ar, o site esconde "Preencher no site" e mantém "Baixar modelo (Word)"; os formulários continuam funcionando.

## Alternativas descartadas

- Modelo montado no editor do painel e PDF por biblioteca PHP (recomendação do questionário): o Bruno preferiu o Word, que fica igual ao documento de hoje.
- LibreOffice dentro do contêiner do Joomla: deixaria de usar a imagem oficial pura, exigiria refazer a imagem a cada atualização do Joomla e trava com duas conversões ao mesmo tempo.
- Converter no computador de quem administra: a pessoa receberia Word, e o PDF não entraria sozinho no pedido.
- Serviço de conversão na internet: dados pessoais sairiam da rede da Firjan, com custo.
- PDF preenchível (campos do Acrobat): exigiria criar cada PDF num programa que a administração pode não ter.

## Consequências

- Mais um serviço no Compose e na produção (imagem de cerca de 1 GB e uns 300 MB de memória), com a versão fixada e atualizada junto com as outras imagens.
- O pacote passa a carregar bibliotecas de terceiros; a atualização delas entra no `composer.lock` e no empacotamento.
- O estilo do PDF é o do LibreOffice lendo o Word: fontes que não existem no contêiner são trocadas. A administração confere pelo botão "Testar" do painel antes de publicar.
- `docs/producao.md` ganha o serviço `conversor`.
