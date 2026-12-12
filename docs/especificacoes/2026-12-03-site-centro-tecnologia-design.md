# Site interno do Centro de Tecnologia: documento de design

Data: 3 de dezembro de 2026
Responsável: Bruno Lopes Xavier
Situação: aprovada pelo Bruno em 3 de dezembro de 2026
Referência visual: [`mockups/2026-12-03-mockup.html`](mockups/2026-12-03-mockup.html) (página inicial; abrir no navegador e arrastar a tela do celular ou usar a barra para simular a rolagem), [`mockups/2026-12-03-telas-publicas.html`](mockups/2026-12-03-telas-publicas.html), [`mockups/2026-12-03-telas-administracao.html`](mockups/2026-12-03-telas-administracao.html) e [`mockups/2026-12-03-telas-achados.html`](mockups/2026-12-03-telas-achados.html)
Registros de decisão de arquitetura (Architecture Decision Records, ADR): [`../decisoes/0001-agenda-como-componente-proprio.md`](../decisoes/0001-agenda-como-componente-proprio.md), [`../decisoes/0002-hospedagem-local-e-rede-interna.md`](../decisoes/0002-hospedagem-local-e-rede-interna.md) e [`../decisoes/0003-componente-de-achados-reutilizavel.md`](../decisoes/0003-componente-de-achados-reutilizavel.md)

## 1. Intenção

O Centro de Tecnologia da Firjan SENAI SESI, no Parque Tecnológico da Universidade Federal do Rio de Janeiro (UFRJ), comunica suas ações internas por e-mail e por planilhas avulsas:

- a agenda semanal de visitas e eventos chega como imagem de uma planilha;
- as pautas da newsletter mensal Conecta News são recolhidas numa planilha do OneDrive;
- as notícias e os comunicados chegam por e-mails sem padrão.

O site existe para duas coisas:

1. **Colaboradores** acompanham, num só lugar e principalmente pelo celular, o que acontece na unidade: visitas, eventos e notícias.
2. **A administração da unidade** controla essas publicações de forma sistêmica: recebe pedidos e pautas, aprova, publica e mantém histórico, em vez de remontar planilhas e imagens toda semana.

O visual traduz a identidade do prédio. A treliça da fachada é lida como trama têxtil, nas cores do SENAI (azul, três institutos) e do SESI (laranja, um centro de inovação), e a escala de maturidade tecnológica (Technology Readiness Level, TRL) serve de inspiração para a animação de abertura.

## 2. Público

- **Leitores:** colaboradores da unidade, na rede interna, sem login. Uso típico: abrir no celular para ver o que acontece agora e nesta semana.
- **Contribuidores:** colaboradores que enviam pautas de notícias. Entram com conta do próprio Joomla.
- **Administração da unidade e divulgação científica da Gerência de Pesquisa e Desenvolvimento (GPD):** recebem e registram as visitas, revisam, aprovam, editam e publicam. Entram com conta do próprio Joomla, com mais permissões.
- **Demandantes de visita:** pedem a visita pelo formulário do site, sem precisar de conta, informando nome, cargo e e-mail. Quem estiver logado encontra esses campos já preenchidos. Também podem continuar pedindo por e-mail, e a administração registra o pedido no site.
- **Mantenedor técnico:** o responsável pelo projeto, com acesso de superusuário.

## 3. Objetivos, não objetivos e antiobjetivos

**Objetivos**
- Substituir a planilha de visitas e a planilha da Conecta News como ponto de entrada. O site passa a ser a fonte.
- Mostrar a agenda (agora, a seguir e a semana) e as notícias de forma legível no celular.
- Avisar conflito de sala e horário no momento do pedido e do registro da visita.
- Apresentar a unidade (números, institutos e projetos) para quem trabalha no prédio.
- Ter uma identidade visual própria, tecnológica e industrial, derivada da fachada.

**Não objetivos**
- Público externo. O site é interno.
- Envio de e-mail pelo site, com uma exceção: o aviso de pedido novo à equipe que atende (ADR 0006, a partir da fase 2 dos formulários). O e-mail da Conecta News continua saindo do Outlook, só com o link da edição.
- Reserva de salas com bloqueio. O site avisa o conflito, mas não impede.
- Importar o histórico de 2026. O e-mail serviu só para levantar requisitos.
- Integração com o Outlook ou com o Microsoft 365.

**Antiobjetivos** (o site falha, mesmo funcionando, se):
- as animações disputarem atenção com a informação, ou a trama passar por trás do texto da área de leitura;
- parecer um modelo genérico de site institucional, ou usar ícones decorativos nas seções;
- expor dados pessoais desnecessários a quem lê sem login.

## 4. Restrições

- **Plataforma:** Joomla série 6 (6.2 é a versão estável atual), com recursos nativos sempre que bastarem.
- **Custo:** nenhum recurso pago externo quando houver alternativa gratuita. Sem extensões pagas.
- **Hospedagem:** em duas etapas, descritas no ADR 0002. Primeiro um protótipo na máquina local do responsável; depois, uma máquina na rede interna, com o acesso definido com a equipe de tecnologia da informação (TI) da Firjan antes dessa etapa.
- **Rede:** a rede interna pode não alcançar a internet ou bloquear serviços externos. Fontes, scripts e imagens ficam hospedados no próprio site, sem dependência de redes de distribuição de conteúdo (CDN).
- **Dados:** nenhum segredo no repositório, em logs ou em mensagens. Nenhum dado pessoal real no repositório, em testes, em exemplos ou em capturas de tela. Os dados de exemplo são fictícios.
- **Lei Geral de Proteção de Dados (LGPD):** quem lê sem login vê só o necessário (ver 6.1).
- **Acessibilidade:** contraste mínimo de 4,5:1 no texto (nível AA das Diretrizes de Acessibilidade para Conteúdo Web, WCAG), navegação por teclado com foco visível e respeito à preferência "reduzir movimento".
- **Idioma:** português do Brasil.

## 5. Levantamento feito no e-mail

**Agenda de visitas e eventos**
- Enviada toda semana, normalmente na sexta, pela divulgação científica da GPD, como imagem de uma planilha com estas colunas: Data, Horário, Evento ou Empresa Visitante, Objetivo, Tipo de Solicitação, Unidade Solicitante, Sala e Demandante (nome e cargo).
- Salas que aparecem: Sala do Conselho (5º andar), Sala Conecta (5º andar), Sala GRT e Inovateca.
- Unidades solicitantes que aparecem: Firjan Parque Tecnológico e Firjan Sede.
- Objetivos recorrentes: visitar e conhecer a infraestrutura e as competências; reunião de projeto; reunião de prospecção; workshop.

**Conecta News**
- É mensal. As contribuições vão numa planilha do OneDrive, com uma aba por mês e prazo até o dia 5.
- Tem colunas fixas, como "Além do Crachá", sobre os colaboradores.
- As colunas exatas da planilha não foram acessadas (ver 14).

**Notícias**
- Comunicados internos (manutenção predial, por exemplo), reconhecimentos ("[NOTÍCIA BOA]") e eventos encaminhados.

**Apresentação institucional (GPD, 2026)**
- Fonte dos blocos de números, institutos e projetos.
- Está em inglês e foi feita para público externo, então o texto do site é reescrito em português.

## 6. Requisitos funcionais

Cada módulo é uma entrega separada.

### 6.0 Regra geral dos formulários

- **Seleção antes de texto livre:** todo campo que pode ser escolha é seleção (lista, data, hora, número ou sim e não). Texto livre só quando não há alternativa, como o título e o texto de uma notícia ou o nome de uma pessoa.
- **Listas geridas no Joomla:** as opções de toda lista de seleção são cadastradas e mantidas pela administração, dentro do Joomla. Nenhuma opção fica fixa no código.
- **Como as listas funcionam:** cada opção tem nome, ordem de exibição e situação (ativa ou inativa). Opção já usada não é excluída, só desativada, para não quebrar o histórico. Opção inativa some dos formulários, mas continua aparecendo nos registros antigos.
- **"Não está na lista":** quando uma lista não pode prever tudo, como as organizações visitantes, o formulário oferece "Não está na lista", que abre um campo de texto curto. A administração decide se transforma esse texto numa nova opção da lista.
- **Listas iniciais:**
  - Salas (com andar);
  - Tipos de solicitação;
  - Unidades solicitantes;
  - Objetivos da visita;
  - Organizações visitantes;
  - Cargos;
  - Motivos de recusa ou cancelamento de visita;
  - Motivos de não publicação de pauta.
  - As categorias de notícias e as edições da Conecta News já são geridas pelo próprio Joomla, como categorias e artigos.

### 6.1 Agenda de visitas e eventos (componente próprio)

**Campos de uma visita** (tipo do campo entre parênteses)
- Data (seletor de data)
- Hora de início e hora de fim (seleção em intervalos de 30 minutos, dentro do horário de funcionamento configurado pela administração)
- Organizações visitantes (uma ou mais, da lista de organizações; as que faltam, digitadas uma por linha; chamado 58)
- Objetivo (lista, com "Não está na lista")
- Tipo de solicitação (lista, com a definição de cada tipo; no pedido pelo site, a pessoa escolhe, e o tipo das opções do site já vem marcado)
- Unidade solicitante (as unidades de "Quem está no prédio", ver 6.5; a lista antiga sai e as visitas guardam o nome que tinham; chamado 59)
- Sala (lista de salas, com andar; no pedido pelo site é opcional, com a opção "Sem preferência", e a sala ocupada por visita aprovada no horário aparece marcada com o horário que a ocupa; só quem tem o cargo Gerente no perfil pode escolhê-la)
- Nome do demandante (texto, porque não há alternativa). Não é uma conta do site, mesmo quando o pedido vem de alguém logado.
- Cargo do demandante (lista)
- E-mail de contato do demandante (campo de e-mail, com validação de formato)
- Motivo de recusa ou cancelamento (lista, obrigatória ao recusar ou cancelar; aparece em "Meus envios")
- Origem: "Pedido pelo site" ou "Registrado pela administração" (automático).
- Registrado por: a conta logada que enviou ou registrou, quando houver (automático).
- Observações internas (texto, visíveis só para a administração)

**Estados**
- Fluxo normal: solicitada → aprovada → realizada.
- Desvios: solicitada → recusada, e aprovada → cancelada.
- O estado "solicitada" serve para pedidos registrados que ainda dependem de confirmação, como sala ou horário a acertar.
- A passagem para "realizada" acontece sozinha depois do horário de fim. Essa automação foi decisão minha.

**Fluxo**
- **Pelo site:** qualquer pessoa preenche o formulário "Pedir visita", sem login. O pedido entra como "solicitada". Se a pessoa estiver logada, nome e e-mail vêm da conta (e o cargo, se constar no perfil), e ela pode corrigir.
- **Por e-mail ou pessoalmente:** como hoje, e a administração registra o pedido no site, já como aprovado ou como solicitado.
- A administração aprova, recusa, ajusta ou cancela. O site não envia e-mail: a administração responde ao demandante pelo e-mail informado, usando o Outlook. Essa decisão foi minha, para manter o não objetivo de envio de e-mail.
- Só visitas aprovadas e realizadas aparecem para os leitores.
- **Proteção do formulário sem login:** campo escondido que só robôs preenchem e limite de envios por intervalo. Nada que dependa de serviço externo, como CAPTCHA on-line. Essa decisão foi minha.

**Conflito de sala**
- Há conflito quando dois registros solicitados ou aprovados usam a mesma sala com horários que se sobrepõem.
- Quem pede pelo site vê o aviso no envio, mas pode enviar mesmo assim. Esse aviso considera só visitas já aprovadas, que já são públicas, para não revelar pedidos pendentes de outras pessoas.
- A administração vê o aviso no registro, considerando também os pedidos solicitados, e pode salvar mesmo assim.
- A administração vê o conflito destacado na lista.
- Na agenda pública, o conflito só aparece entre visitas aprovadas, em texto na visita afetada, como no mockup. Conflitos com registros ainda não aprovados aparecem só para a administração, para não revelar pedidos pendentes a quem lê sem login. Essa decisão foi minha.

**Exibição pública**
- **Cartão "Agora / A seguir":** a visita em andamento hoje e a próxima. Sem visitas no dia, mostra a próxima data com visita.
- **Agenda da semana:** ao tocar numa visita, o cartão se abre com horário completo, todas as organizações (uma por linha), tipo, objetivo e unidade solicitante (chamado 66). Visitas aprovadas e realizadas da semana corrente, de segunda a sexta. As realizadas aparecem esmaecidas. A partir de sexta ao meio-dia, a lista mostra também a semana seguinte. Essa decisão foi minha.
- **Campos visíveis sem login:** data, horário, evento ou empresa, sala e aviso de conflito.
- **Campos ocultos sem login:** demandante, e-mail de contato e observações. Isso minimiza dados pessoais, e foi decisão minha.

**Administração**
- Lista filtrável por período, sala, estado e origem, com ações em lote para aprovar e recusar. Pedidos novos vindos do site ficam em destaque até alguém abri-los.

### 6.2 Notícias (artigos nativos do Joomla)

- **Categorias iniciais:** Comunicados, Reconhecimentos, Eventos e Colunas. As colunas são subcategorias, por exemplo "Além do Crachá".
- **Nome no site:** quem envia vê sempre "notícia": "Enviar notícia" e "Minhas notícias", com o estado dizendo a fase; "pauta" fica só como termo interno da administração (chamado 28).
- **Envio de notícia:** qualquer pessoa, com ou sem login (Bruno, 04/12/2026), envia nome, cargo e e-mail (obrigatórios; já preenchidos para quem entrou), título, texto da notícia, categoria sugerida, edição da Conecta News (das abertas, opcional), foto opcional (JPEG, PNG ou WebP, até 5 MB), descrição da foto (obrigatória se houver foto) e autorização de uso de imagem. O formulário é do componente do centro, com a armadilha e o limite do pedido de visita (RN-23), e não dá a ninguém permissão de criar artigo.
- **Sugestão de notícia:** o envio fica guardado à parte, numa lista do painel. A administração abre a sugestão e escolhe "Transformar em notícia", que cria o artigo no estágio Em revisão com os campos preenchidos e o autor da sugestão como crédito, ou "Descartar", com motivo da lista de motivos de não publicação.
- **Publicação:** a administração edita e publica. A aprovação usa o fluxo de trabalho nativo do Joomla.
- **Acompanhamento:** quem entrou vê, em "Minhas notícias", as próprias notícias enviadas com o estado (Recebida, Em revisão, Publicada, Não publicada); quem não entrou vê só o resumo na confirmação. Quando a notícia não é publicada, vê o motivo escolhido pela administração na lista de motivos de não publicação.
- **Na página inicial:** com foto, as notícias marcadas "Em destaque" no Joomla; depois, só em texto, as mais recentes seguintes, na quantidade configurada no módulo Notícias (chamado 31). Notícia de uma edição da Conecta News já publicada sai daqui e dá lugar à seguinte (ver 6.3).
- **Fotos:** toda notícia pode ter uma foto. Ela é opcional, e o layout funciona com e sem ela.
  - **Notícia em destaque** (marcada "Em destaque"): a foto ocupa o topo do cartão, na largura inteira, em proporção 16:9.
  - **Demais notícias na página inicial:** só texto (chamado 31).
  - **Página da notícia:** a foto aparece no topo, na largura da coluna de leitura.
  - **Recorte e peso:** o recorte é automático pelo centro e pode ser ajustado pela administração. As imagens são reduzidas no envio para um tamanho adequado ao celular.
  - **Texto alternativo:** é obrigatório quando houver foto.
  - **Pessoas nas fotos:** a foto só é publicada com autorização de uso de imagem. A administração confirma isso ao publicar.

### 6.3 Conecta News (edição mensal)

Decisões minhas nesta seção:

- **Edição:** cada edição é um artigo próprio na categoria "Conecta News". A página imita o e-mail atual da Conecta News: faixa azul com o logo, o banner da edição (a foto do artigo) e o mês; seções da lista "Seções da Conecta News", na ordem da lista, cada uma com o título no estilo dos blocos da página inicial (achado 70); nas seções marcadas nas opções do site, as notícias aparecem inteiras, com fotos em carrossel e botão; nas demais, foto, resumo e "Ler a notícia" (chamado 68, mockup `mockups/2026-12-04-chamados-66-a-69.html`).
- **Na notícia:** campo "Seção da Conecta News" (lista), "Mais fotos" (até 10, cada uma com descrição) e "Botão" (texto e endereço), opcionais, no envio pelo site e no painel.
- **Marcação:** cada notícia tem um campo personalizado "Edição da Conecta News" (mês e ano, opcional). A página da edição lista as notícias publicadas que têm aquele mês nesse campo.
- **Publicação das notícias:** elas seguem o próprio fluxo e aparecem no site quando publicadas, sem esperar a edição sair. A edição é a compilação mensal, não uma porta de entrada.
- **Página inicial:** a Conecta News não aparece na lista, só no botão "Conecta News" ao lado de "Todas as notícias"; as edições ficam na lista da Conecta News (/conecta-news), no padrão de "Todas as notícias": filtro por ano, busca e "Ver mais", com o banner, o mês e as três primeiras notícias de cada edição (RN-45). "Todas as notícias" não lista mais as edições (achado 71). Quando a edição é publicada, as notícias dela saem dos blocos de notícias da página inicial: a página inicial é o dia a dia, a edição é a revista do mês (ver 6.2).
- O prazo de envio (dia 5) fica configurável e aparece no formulário "Enviar notícia".
- A administração publica a edição, copia o link e envia o e-mail pelo Outlook.

### 6.4 A unidade em números

- **Bloco editável pela administração:** valor e rótulo para cada número, sem fonte (chamado 32). É um artigo fixo com um campo de subformulário nativo, fora das listas de notícias (decisão minha; o mesmo vale para 6.5).
- **Números iniciais** (da apresentação):
  - 682 colaboradores;
  - 106 bolsistas de pesquisa;
  - mais de 12 mil m² de laboratórios;
  - mais de 100 projetos na carteira.
- **Fonte:** painéis internos de abril e maio de 2026.

### 6.5 Quem está no prédio

Duas listas no painel do componente do centro (chamado 33, mockup `mockups/2026-12-04-chamados-26-a-38.html`):

- **Unidades:** nome, tipo (Instituto SENAI, Centro SESI ou Área, para áreas fora dos institutos), uma linha de competências e ordem.
- **Coordenadores:** nome, e-mail institucional, ramal, celular, WhatsApp e unidade. Cada unidade pode ter vários.
- **Exibição:** cada unidade em um cartão, com os coordenadores abaixo do nome. Nome, e-mail, celular e WhatsApp (com link para conversa) aparecem para todos; o ramal, só para quem entrou (chamado 56).
- **Unidades iniciais:** Instituto SENAI de Inovação em Química Verde e Biossintéticos; Instituto SENAI de Inovação em Fibras e Integridade de Materiais; Instituto SENAI de Inovação em Sistemas Virtuais de Produção; Centro de Inovação SESI em Saúde Ocupacional.

### 6.6 Projetos da casa (retirada)

A seção "Projetos da casa" e os cases saíram do site a pedido do Bruno (chamado 34, 04/12/2026).

### 6.7 Participe

- **"Pedir visita":** abre o formulário de pedido, sem exigir login. A página também traz o e-mail do setor para quem preferir pedir por e-mail (e-mail do setor, nunca pessoal).
- **"Enviar notícia":** abre o formulário direto, também sem login (Bruno, 04/12/2026).

### 6.8 Contas e permissões

- **Leitor:** acesso público na rede, sem login.
- **Qualquer pessoa na rede:** pede visitas pelo formulário.
- **Contribuidor:** envia notícias e acompanha, em "Meus envios", o estado das próprias notícias e das visitas que pediu logado.
- **Administração (inclui a divulgação científica da GPD):** registra e gerencia visitas; aprova, edita e publica notícias; mantém todas as listas de opções (ver 6.0) e os blocos editáveis.
- **Superusuário:** configuração e manutenção.
- As contas são criadas pela administração. Cadastro aberto fica desligado (decisão minha).
- **Senha esquecida:** como o site não envia e-mail, a recuperação nativa por e-mail fica desligada. A pessoa pede à administração, que define uma senha provisória e marca a troca obrigatória no próximo acesso (recurso nativo). Essa decisão foi minha.

### 6.9 Achados (componente reutilizável)

O componente de achados registra erros, sugestões e pontos de atenção sobre o próprio site, com captura da tela marcada, e acompanha cada chamado até a implantação. É genérico e reutilizável (ADR 0003): não depende de nada do site e deve servir também ao Prometheus-Joomla. O comportamento parte do padrão do Prometheus (RF-BUG-001 a 005), com os acréscimos pedidos para este projeto. Mockups em [`mockups/2026-12-03-telas-achados.html`](mockups/2026-12-03-telas-achados.html).

**Quem usa**
- **Registrar e gerir os próprios chamados:** só quem tem login (contribuidores e administração). Leitores sem login não veem o botão.
- **Gerir todos os chamados:** a administração.
- **Ligar e desligar:** uma opção nas configurações do componente liga ou desliga o recurso inteiro. Desligado, o botão some e nada é apagado.

**Registro**
- **Acesso:** botão "Relatar achado" em toda tela do site e do painel de administração, para quem tem login, e também por atalho de teclado. O atalho preserva o estado da tela, como um menu aberto.
- **Captura:** é a parte visível da tela, feita no navegador com a biblioteca html2canvas (licença MIT, livre e gratuita). Senhas e campos marcados como sensíveis no código da tela saem cobertos automaticamente.
- **Marcações:** a pessoa desenha retângulos sobre a captura.
  - Cada marcação é numerada e tem um tipo: Erro, Atenção ou Sugestão. Os tipos vêm de uma lista protegida, com nomes editáveis.
  - Cada marcação tem um comentário obrigatório.
  - A tarja preta cobre dados sensíveis e é pintada por cima de tudo.
  - O limite é de 9 marcações por achado, ajustável nas opções.
  - As marcações ficam gravadas como dados (número, tipo, área e comentário), além de desenhadas na imagem. A imagem original, sem as marcações, não sai do navegador.
- **Descrição geral:** é obrigatória só quando não há marcações.
- **Dados técnicos anexados automaticamente:**
  - endereço da tela;
  - versão do site;
  - perfis de quem registra;
  - navegador e tamanho da tela;
  - últimos erros do navegador (até 20, cortados em 400 caracteres).
  - Antes de enviar, a pessoa pode ver tudo o que vai junto.
- **No celular:** o registro funciona igual. A marcação é feita com o dedo, e a tela se divide em dois passos: primeiro marcar, depois detalhar.
- **Limite por pessoa:** há um limite diário de achados por pessoa (opção; zero quer dizer sem limite). O limite não vale para a administração.
- **Confirmação:** a mensagem de envio aparece depois de a janela fechar.

**Estados**
- Os estados são: Aberto, Em análise, Aceito, Recusado, Em desenvolvimento e Implantado.
- Fluxo normal: Aberto → Em análise → Aceito → Em desenvolvimento → Implantado.
- Desvio: Em análise → Recusado.
- A administração pode mover para qualquer estado, inclusive voltar um Implantado para Em desenvolvimento quando a correção não resolver.
- Os estados são uma lista protegida, porque o código depende deles para saber o que está encerrado. Os nomes são editáveis, e a ordem segue o fluxo.
- Recusado e Implantado contam como encerrados.
- Toda mudança de estado fica no histórico do chamado, com quem mudou, quando e o comentário, se houver. O histórico não é editável.

**Gestão pelo demandante ("Meus achados")**
- Lista dos próprios chamados, com filtro por estado e o aviso de respostas novas.
- Detalhe do chamado: captura com as marcações, histórico de estados e conversa.
- O demandante pode comentar a qualquer momento, inclusive depois de encerrado. Não muda o estado.

**Gestão pela administração**
- Lista de todos os chamados, com filtros por estado, tipo de marcação, autor e período, e destaque para os chamados com atividade não lida.
- No detalhe, a administração vê a captura ampliada, as marcações e os dados técnicos, responde na conversa e muda o estado, com comentário opcional.
- Não há exclusão: chamado encerrado fica no histórico.

**Retenção e segurança**
- **Retenção da imagem:** a imagem da captura é apagada N dias depois de o chamado ser encerrado (opção, padrão de 180 dias), por uma rotina diária. O registro do chamado continua.
- **Onde as imagens ficam:** fora das pastas públicas do site. Só saem por uma rota que confere a permissão: o autor vê as próprias, e a administração vê todas.
- **Conferência no servidor:** confere se a imagem é PNG ou JPEG e o tamanho máximo (opção).
- **Notificações:** o site não envia e-mail. As respostas aparecem em "Meus achados" e no próprio botão, que mostra quantas respostas novas existem.

**Fora do componente:** nada do site. A aparência da janela e das telas segue as cores e fontes do tema que hospeda o componente.

**Compatibilidade com o Prometheus-Joomla** (ADR 0014 de lá e PEN-202)
- O componente traz os textos em português, inglês e espanhol, porque o Prometheus é trilíngue. Neste site, só o português aparece.
- Parâmetros (limites e retenção), listas (estados e tipos de marcação) e auditoria têm pontos de extensão. Assim, um sistema hospedeiro como o Prometheus pode fornecer os dele, com vigência e domínios protegidos. Sem hospedeiro, valem as opções e listas do próprio componente.
- O botão tem um lugar previsto no cabeçalho do tema hospedeiro. O atalho de teclado é configurável, porque o Prometheus usa Ctrl+Alt+R.
- Dados pessoais saem cobertos na captura por uma faixa cinza "dado pessoal": a regra automática do `captura-cobertura.js` e os campos marcados com `data-captura="ocultar"` (RN-ACH-05, PEN-004).
- As demais diferenças de regra (estados, conversa, autor que comenta) são decididas pelo responsável na entrega 9 do Prometheus-Joomla. O componente atende este site primeiro.

## 7. Design visual

### 7.1 Conceito

A rolagem tece a fachada.

- A abertura (o **palco**) leva a trama da fibra solta à fachada pronta, inspirada nos níveis de maturidade tecnológica.
- Depois, a página vira **área de leitura**, sóbria e legível, com uma faixa lateral (a **ourela**, a borda tecida que segura o tecido) que continua a história.

A escala TRL é inspiração. Ela não aparece como régua, rótulo ou contador no site.

### 7.2 Palco (abertura)

- **Primeira visita do dia:** o palco ocupa a primeira tela e fica parado enquanto a rolagem dos primeiros ~600 px conduz a animação. Depois, a área de leitura sobe por cima e o cobre.
- **Demais visitas no mesmo dia** (no mesmo navegador): a página abre com o palco já no estado de fachada, sem animar, e mais curto, de modo que o cartão "Agora / A seguir" já apareça no fim da primeira tela. O controle é feito pela data da última visita, guardada no próprio navegador. Se o navegador não permitir guardar, a página se comporta como visita seguinte, ou seja, sem a animação.
- **Fibra (inspirada nos TRL 1 a 3):** fios curtos, tracejados e levemente tortos, que se alinham.
- **Trama (TRL 4 a 6):** os fios ficam contínuos e se entrelaçam por cima e por baixo, e a trama se fecha.
- **Fachada (TRL 7 a 9):** os fios clareiam para branco como aletas, com borda colorida acesa. Os losangos crescem à proporção da fachada (altura cerca de 1,4 vez a largura), e surgem dois painéis em losango, em dois azuis, como na fachada real do prédio (achado 80). O texto do palco fica fixo enquanto a trama anima e sai junto com o fim do palco.
- **Cores dos fios:** três azuis do SENAI para cada fio laranja do SESI, nas duas direções da trama.
- **Texto do palco:** editável nas opções do tema, como o nome na barra (chamado 63); o logo das opções do tema acima do título, dentro da placa escura (chamado 27); "Centro de Tecnologia", com a linha "Firjan SENAI SESI, Parque Tecnológico da UFRJ" e o convite "Role para tecer".
- **Fundo:** azul-noite profundo, clareando levemente na fase de fachada.
- **Contraste do texto do palco:** o título e a linha de apoio precisam de contraste garantido sobre a trama, por exemplo com uma área escura sob o texto. Sobre os fios claros da fachada, o texto pode perder leitura.

### 7.3 Área de leitura

- **Fundo e cartões:** fundo claro sólido (cerca de `#eef2f7`), cartões brancos com borda fina e nada animado atrás do texto.
- **Ordem dos blocos:**
  1. cartão "Agora / A seguir";
  2. Agenda da semana;
  3. Notícias;
  4. A unidade em números;
  5. Quem está no prédio;
  6. Participe;
  7. rodapé com o endereço.
- **Sem ícones nas seções.**
- **Destaques só por cor e posição:** "Agora" em laranja-escuro, "A seguir" em azul e conflito de sala em texto laranja-escuro.
- **Botões:** "Pedir visita" em laranja e "Enviar notícia" em azul.

### 7.4 Ourela (faixa lateral)

- **Forma:** faixa de cerca de 28 px na borda esquerda da área de leitura, com uma corrente de losangos da treliça. Começa exatamente na borda superior do primeiro cartão e termina na borda inferior dos botões de "Participe", antes do rodapé, com arremates nas duas pontas.
- **Amadurecimento ao longo da página**, contínuo e sem degraus:
  - **esboço no topo:** traço cinza, tracejado e levemente torto, sobre fundo claro;
  - **projeto no meio:** linha azul precisa, com pontos de construção nos nós que aparecem e somem aos poucos;
  - **operação no fim:** aletas brancas com sombra sobre fundo grafite.
- **Escurecimento do fundo:** acontece só na metade final.
- **Marcadores de seção:** um losango azul menor, entre a faixa e o título, sem sobrepor a faixa (chamado 35). Começa tracejado e vazado, termina sólido (azul a pedido do Bruno, chamado 12).
- **Sem indicador de posição:** o losango que acompanhava a rolagem saiu a pedido do Bruno (chamado 12).

### 7.5 Cores

As cores do tema, abaixo, são as finais: o Bruno decidiu em 11/12/2026 (resposta 7C) não aplicar o manual da marca Firjan SENAI SESI.

- Azul SENAI principal: `#2b3fa6`, com tons de trama `#3d5bd9` e `#5f7cf0`.
- Laranja SESI: `#f28c28`; para texto sobre fundo claro, laranja-escuro (`#b85a00` e `#a3500a`) para manter o contraste.
- Azul-noite do palco: `#050b18` a `#0a1430`.
- Grafite da ourela: `#121b29`.
- Texto da área de leitura: `#0d1a2b`; texto secundário: `#55657a`.

### 7.6 Tipografia

- **Títulos:** Chakra Petch 500, com cantos chanfrados que ecoam as aletas.
- **Texto:** Barlow 400 e 500.
- **Horários e números:** Barlow Condensed 500.
- **Hospedagem:** todas as fontes ficam no próprio site (ver 4).
- **Tamanhos:** corpo com no mínimo 15 px no celular; textos auxiliares com no mínimo 12 px.

### 7.7 Movimento e desempenho

- **Onde há movimento:** só no palco. Na área de leitura, apenas o indicador de posição acompanha a rolagem. A ourela é fixa ao conteúdo e não anima sozinha.
- **Reduzir movimento:** o palco aparece já no estado de fachada, sem transição, e todo o resto fica igual.
- **Desempenho:**
  - a animação do palco precisa ficar fluida em celular intermediário e não pode travar a rolagem;
  - ela deixa de ser calculada quando o palco sai da tela.
  - A técnica (canvas, SVG ou outra) fica com quem constrói.
- **Rolagem:** é a rolagem nativa da página. Não há sequestro de rolagem nem rolagem simulada.

### 7.8 Telas além da página inicial

A página inicial é a página única. As demais telas públicas usam o estilo da área de leitura (fundo claro, cartões, tipografia e ourela), sem o palco, com uma barra superior escura que leva de volta ao início. Essa decisão foi minha. A barra vale em todas as telas, inclusive na inicial, acima do palco (chamado 16). Quem entrou vê nela "Relatar achado" e "Minha área" (Minhas visitas, Minhas pautas, Meus achados, Minha conta e Sair); quem não entrou vê só "Entrar", porque o logo já leva ao início (chamado 37). O logo da Firjan SENAI SESI é uma imagem só, trocada pela administração nas opções do tema, e aparece na barra e no rodapé. Mockup em [`mockups/2026-12-04-barra-e-logos.html`](mockups/2026-12-04-barra-e-logos.html) (achados 9 e 10, aprovado em 04/12/2026). Mockups em [`mockups/2026-12-03-telas-publicas.html`](mockups/2026-12-03-telas-publicas.html).

1. **Notícia:** foto no topo, categoria e data, título, texto, ligação para a edição da Conecta News de que faz parte e mais duas notícias.
2. **Todas as notícias:** filtro por categoria, lista com miniaturas quando houver foto, carregamento de mais itens e lista de edições da Conecta News. Essa tela foi decisão minha, para que notícias antigas continuem acessíveis.
3. **Edição da Conecta News:** título com mês e ano, data de publicação, apresentação curta e notícias agrupadas por categoria ou coluna, com ligação para a edição anterior e para todas as edições.
4. **Pedir visita:** formulário com data (dd/mm/aaaa), início, fim, tipo (escolha única, com a definição de cada um), organização, objetivo (escolha única, com a explicação de cada um e "Não está na lista"), sala desejada (opcional, em escolha única, com as salas ocupadas marcadas depois de data e horário), unidade solicitante, nome, cargo e e-mail. Todos são de seleção, exceto nome e e-mail. Logado, nome e e-mail já vêm preenchidos. Mostra o aviso de conflito com visitas aprovadas e, no fim, o e-mail do setor como alternativa. Mockup em [`mockups/2026-12-04-pedido-e-entrar.html`](mockups/2026-12-04-pedido-e-entrar.html) (chamados 16, 20 e 22, aprovado em 04/12/2026).
5. **Pedido de visita enviado:** confirmação com o resumo do pedido e o aviso de que a administração responde pelo e-mail informado e de que a visita aparece na agenda quando for aprovada.
6. **Entrar:** usuário e senha, a ligação "Esqueci minha senha" e o aviso de que as contas são criadas pela administração.
7. **Enviar notícia:** aberto a todos, em `/enviar-noticia`; nome, cargo, e-mail, título, texto, categoria sugerida (lista), edição da Conecta News (lista), foto opcional, descrição da foto (obrigatória se houver foto) e confirmação de autorização de uso de imagem. Mostra o prazo da próxima edição e os erros ao lado do campo. Depois do envio, uma confirmação com o resumo (RN-39).
8. **Meus envios:** para quem está logado. Lista as notícias enviadas (Em revisão, Publicada, Não publicada, com o motivo) e as visitas pedidas logado (Solicitada, Aprovada, Recusada, Cancelada).
18. **Esqueci minha senha:** explica que a senha nova vem da administração, com o e-mail do setor, porque o site não envia e-mail (ver 6.8).
19. **Trocar senha provisória:** aparece no primeiro acesso com senha provisória, pelo recurso nativo do Joomla que exige a troca.
20. **Páginas de erro e site em manutenção:** código do erro, título e texto próprios para 400, 403, 404, 500 e 503 (os outros códigos usam o texto comum), "Voltar ao início" (mais "Voltar à página anterior" no 400 e "Tentar de novo" no 500, no 503 e nos outros) e os cartões "Por onde seguir" (Agenda, Notícias, Conecta News, Pedidos e Contatos), sem item marcado no menu; "Relatar achado" para quem entrou. O site fora do ar mostra a tela de manutenção, com a mensagem da Configuração global e o login com senha. Mockup em [`mockups/2026-12-07-pagina-de-erro.html`](mockups/2026-12-07-pagina-de-erro.html) (aprovado em 07/12/2026, desde a 1.30.6).
30. **Minha conta:** no estilo do site, com nome, usuário, e-mail e cargo e o botão "Editar"; a edição mostra só esses campos e a senha (chamado 26).

Listas do site (Todas as notícias, Meus envios, Meus achados): busca por texto no topo, que procura no servidor, e "Ver mais", de 10 em 10 (chamados 28 e 38). Mockups desta rodada em [`mockups/2026-12-04-chamados-26-a-38.html`](mockups/2026-12-04-chamados-26-a-38.html).

**Administração.** Usa o painel padrão do Joomla, sem a identidade visual do site. O componente de visitas cria cinco telas, com mockups em [`mockups/2026-12-03-telas-administracao.html`](mockups/2026-12-03-telas-administracao.html):

9. **Visitas:** lista com filtros (período, sala, estado, origem, só com conflito, busca), ações em lote (aprovar, recusar, cancelar), coluna de origem, pedidos novos em destaque e conflitos destacados em cada linha envolvida.
10. **Registrar ou editar visita:** formulário com todos os campos de 6.1, inclusive origem e e-mail de contato, e o aviso de conflito no topo, sem impedir o salvamento.
11. **Listas de opções:** uma tela única para manter todas as listas de 6.0. A pessoa escolhe a lista, vê as opções com ordem, situação e quantas vezes cada uma foi usada, e pode criar, ordenar, ativar e desativar. Opção já usada não pode ser excluída. Os textos digitados em "Não está na lista" aparecem como sugestões pendentes, para virar opção nova ou ser associados a uma opção existente.
31. **Notícias enviadas:** lista das sugestões de notícia (Recebida, Transformada, Descartada), com quem enviou, e a tela de cada uma com "Transformar em notícia" e "Descartar" (ver 6.2).
21. **Sugestões de "Não está na lista":** cada texto digitado vira opção nova, é associado a uma opção existente ou é descartado (o texto continua no registro).
22. **Opções do site:** horário de funcionamento, dias com visitas, tipo de solicitação já marcado nos pedidos do site, e-mail do setor, início da exibição da semana seguinte, prazo das pautas e limite de envios do formulário sem login.

As telas de notícias, pautas, edições, blocos editáveis e contas são as nativas do Joomla. Os mockups mostram os campos e as escolhas deste projeto, no mesmo arquivo:

23. **Notícias e pautas:** lista de artigos com estágio do fluxo (Em revisão, Publicada, Não publicada), edição da Conecta News, foto, autor e pauta nova em destaque.
24. **Revisar pauta ou editar notícia:** título, texto, categoria (com a sugerida pelo autor), edição da Conecta News, foto com recorte, texto alternativo, autorização de uso de imagem e motivo de não publicação.
25. **Edição da Conecta News:** mês da edição, apresentação, lista só de leitura das notícias marcadas com aquele mês e "Copiar link da edição".
26. **A unidade em números:** artigo fixo com um subformulário nativo (valor e rótulo), na ordem da página inicial.
27. **Quem está no prédio:** duas listas do componente do centro, Unidades e Coordenadores, com tela de lista e de edição para cada uma (ver 6.5; chamado 33).
28. **Case:** retirada (chamado 34).
29. **Conta de usuário:** nome, usuário, e-mail, cargo (campo do perfil), senha provisória, troca de senha exigida no próximo acesso e grupo (Contribuidor ou Administração).

**Achados** (componente reutilizável, ver 6.9). No site, as telas seguem o tema do site; no painel, o padrão do Joomla. Mockups em [`mockups/2026-12-03-telas-achados.html`](mockups/2026-12-03-telas-achados.html):

12. **Relatar achado, passo 1 (marcar):** captura da tela com as ferramentas Erro, Atenção, Sugestão, Tarja e Desfazer.
13. **Relatar achado, passo 2 (detalhar):** comentário de cada marcação, descrição geral e os dados técnicos que vão junto.
14. **Meus achados:** lista dos próprios chamados, com estado, aviso de resposta nova, busca por texto e "Ver mais".
15. **Achado (visão do demandante):** captura, marcações, histórico de estados e conversa.
16. **Achados (administração):** lista de todos os chamados, com filtros.
17. **Achado (administração):** captura ampliada, marcações, dados técnicos, conversa e mudança de estado.
30. **Opções dos achados:** ligar e desligar, atalho, limites, retenção da imagem, tamanho máximo e os nomes dos estados e dos tipos de marcação (listas protegidas).

### 7.9 Telas maiores

O projeto é pensado primeiro para o celular. Em telas largas, a área de leitura fica numa coluna central de no máximo cerca de 720 px, com a ourela na borda esquerda dessa coluna. O palco ocupa a largura inteira. Os demais detalhes de desktop ficam com quem constrói.

## 8. Abordagens consideradas

- **A) Recursos nativos do Joomla, mais tema próprio e um plugin pequeno.** Visitas como artigos com campos personalizados, aprovação pelo fluxo de trabalho nativo e um plugin para conflito de sala. Menos código, mas o formulário de visita teria cara de editor de texto e o modelo de dados ficaria frouxo. Foi a recomendação inicial.
- **B) Extensões de terceiros (calendário, formulários, newsletter).** Mais pronto, mas as versões completas costumam ser pagas e há risco de quebra a cada versão maior do Joomla.
- **C) Componente próprio para a agenda, mais recursos nativos para o resto.** Modelo de dados sob medida para visitas (estados, salas, conflito), ao custo de mais código para manter. **Escolhida pelo responsável** (ADR 0001).

## 9. Decisões de como construir já tomadas

- A agenda de visitas é um componente próprio do Joomla, com tabelas próprias, formulário, estados, conflito de sala e lista na administração.
- Notícias e Conecta News usam artigos, categorias e fluxo de trabalho nativos.
- Números, institutos e projetos são conteúdo editável pela administração. Se serão módulos, campos personalizados ou parte do componente, fica com quem constrói.
- A página única e as animações vivem num tema próprio, separado do conteúdo. Editar texto no Joomla nunca quebra a animação.
- O site não envia e-mail.

## 10. Escopo do plano de construção

O plano de construção vai até o **protótipo funcionando na máquina local** do responsável, com conteúdo fictício, validado com a administração da unidade. O componente de achados entra no protótipo, porque é o canal da própria validação.

A ida para a rede interna fica fora deste plano e terá um plano próprio, depois da conversa com a TI da Firjan (ADR 0002). Essa conversa precisa responder, antes de tudo, como os celulares dos colaboradores alcançam o site: rede corporativa, Wi-Fi de visitante ou dados móveis.

## 11. O que fica com quem constrói

- Estrutura interna do componente, nomes de tabelas e modelo de permissões no sistema de controle de acesso do Joomla.
- Técnica de desenho da trama do palco e da ourela.
- Detalhes do layout de desktop dentro de 7.9.
- Testes automatizados, seguindo o padrão do repositório (só depois da verificação humana).
- Ambiente local do protótipo, preferindo Docker se já estiver disponível na máquina.

## 12. Critérios de aceite principais

- Uma pessoa sem login pede uma visita numa sala que já tem visita aprovada no mesmo horário, vê o aviso, envia mesmo assim, e o pedido chega à administração como "solicitada", com origem "Pedido pelo site" e conflito destacado.
- Uma pessoa logada abre "Pedir visita" e encontra nome e e-mail preenchidos.
- A administração registra uma visita numa sala já ocupada no mesmo horário, vê o aviso, salva mesmo assim e vê o conflito destacado na lista.
- Na primeira visita do dia, o palco anima com a rolagem. Na segunda visita do mesmo dia, no mesmo navegador, a página abre com a fachada pronta e o cartão "Agora / A seguir" visível na primeira tela.
- Uma visita aprovada ou realizada aparece na agenda pública. Uma visita solicitada, recusada ou cancelada não aparece, nem como aviso de conflito.
- Um leitor sem login não vê nome nem e-mail de demandante em lugar nenhum, nem a existência de pedidos pendentes.
- A administração cria uma nova sala na tela de listas, e ela aparece no formulário de pedido sem nenhuma mudança de código. Desativar uma opção a tira dos formulários sem alterar visitas antigas.
- Nos formulários públicos, só nome, e-mail, título, texto e descrição da foto aceitam texto livre, além do campo "Não está na lista".
- Uma pessoa logada registra um achado com duas marcações (um Erro e uma Sugestão) e uma tarja. A imagem gravada mostra as marcações e a tarja, a original não sai do navegador, e o chamado aparece em "Meus achados" como Aberto.
- A administração responde e muda o estado para Em análise. O autor vê a resposta e o novo estado, com o aviso de resposta nova no botão.
- O componente de achados é instalado e funciona num Joomla limpo, sem as extensões do site.
- Uma notícia com foto e sem texto alternativo não pode ser publicada. Notícias com e sem foto ficam alinhadas na lista.
- Com "reduzir movimento" ativado, o palco aparece estático já como fachada.
- O site funciona com a máquina desconectada da internet (fontes e scripts locais).

## 13. Fora do escopo desta versão

- Integração com o calendário do Outlook ou com as salas do Microsoft 365.
- Envio de e-mail, notificações automáticas e newsletter enviada pelo site, fora o aviso às equipes do ADR 0006.
- Os formulários do Microsoft Forms da unidade entram no site em cinco fases, cada uma com especificação própria; a primeira é `2026-12-04-formularios-fase-1.md`.
- Busca, comentários e versão em inglês.

## 14. Riscos e pendências

- **TI da Firjan:** hospedar numa máquina pessoal na rede corporativa pode contrariar a política de TI. Alinhar antes da etapa de rede interna.
- **Acesso pelo celular:** se os celulares usam Wi-Fi de visitante ou dados móveis, não alcançam uma máquina da rede interna. Se o acesso tiver de vir de fora, o modelo de leitura sem login precisa ser revisto.
- **Registro centralizado:** o ganho depende de os pedidos por e-mail também serem registrados no site, e não continuarem na planilha em paralelo.
- **Dados de contato:** o site guarda nome, cargo e e-mail de quem pede visita. Definir com a área responsável pela LGPD na Firjan por quanto tempo esses dados ficam guardados.
- **Resposta manual:** sem envio de e-mail pelo site, a administração precisa responder cada pedido pelo Outlook. Se o volume crescer, vale rever o não objetivo de envio de e-mail.
- **Reservas paralelas:** se salas continuarem sendo reservadas fora do site (no Outlook, por exemplo), o aviso de conflito perde confiabilidade.
- **Adoção:** o site só substitui as planilhas se a administração, a divulgação científica da GPD e quem envia pautas passarem a usá-lo. Vale envolvê-los no teste do protótipo.
- **Cores da marca:** confirmar os tons no manual da marca.
- **Planilha da Conecta News:** as colunas reais não foram vistas. Os campos da pauta em 6.2 podem precisar de ajuste.
- **Joomla 6.2:** confirmar no plano que os recursos nativos usados (fluxo de trabalho, envio de artigos pelo site e campos personalizados) funcionam como esperado nessa versão.
