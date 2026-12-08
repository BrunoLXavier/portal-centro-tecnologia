# Registro de decisão de arquitetura (ADR) 0015: painel no visual do site, sobre o Atum

Data: 2026-12-08 · Situação: Aceito · Decidido por: Bruno Xavier (respostas 1A, 2A e 7A do achado 122)

## Contexto

O Bruno quer que todo o painel siga o visual do site (achado 122), inclusive as telas do próprio Joomla. Hoje o tema do painel é o `atum_centro`, filho do Atum. Ele inclui os arquivos `index.php` e `login.php` do Atum e soma um `user.css` com as nossas cores e fontes (RN-171).

O desenho que ele aprovou mexe em pontos que o CSS sozinho não alcança:

- a barra do site no lugar do cabeçalho do Atum;
- o título da tela no conteúdo, e não no cabeçalho;
- a faixa de trama sob a barra;
- a tela de entrar com a trama ao fundo.

As telas do Joomla dependem das classes e dos scripts do Atum (menu, barra de ações, alertas, diálogo, modo escuro).

## Decisão

1. **O Atum continua por baixo.** O `atum_centro` segue filho do Atum, e todo o desenho das peças (cores, cantos, botões, campos, tabelas, abas) é CSS sobre as classes do Atum e do Bootstrap. Funções e scripts são os do Joomla.
2. **Dois leiautes próprios no tema filho.** O `index.php` e o `login.php` do `atum_centro` deixam de incluir os do Atum e passam a ser cópias adaptadas dos do Atum 6.2.2, com um comentário que diz a versão de origem.
   - **`index.php`:** troca o cabeçalho pela barra do site, põe a faixa de trama e leva a posição `title` para o conteúdo.
   - **`login.php`:** desenha a entrada com a trama.
   - **`preparar.php`:** a preparação comum aos dois (favicon, cores, CSS do Centro, modo escuro e acessibilidade), para não repetir o código nos dois leiautes.
   - **O resto fica igual ao do Atum:** as posições de módulos, o menu, a barra de ações, as mensagens, os scripts e o modo escuro.
3. **Os módulos da barra:** o `centro:configurar` despublica os módulos da posição `status` do painel que saem da barra (RN-189), sem apagá-los.
4. **O CSS dividido:** o tema registra os arquivos do Centro no próprio `index.php`, para nenhum passar de 300 linhas:
   - **`user.css`:** as cores e as fontes;
   - **`centro-pecas.css`:** as peças;
   - **`centro-moldura.css`:** a barra, o menu e o título;
   - **`centro-telas.css`:** as telas do Centro.

## Alternativas descartadas

- **Tema de administração próprio, sem o Atum (1D):** cada versão do Joomla poderia quebrar as telas nativas, que dependem do Atum, e o custo seria muito maior.
- **Só CSS, sem leiautes próprios:** o título não sairia do cabeçalho e a barra continuaria com as pílulas do Atum, contra as respostas 2A e 7A.
- **Mover o título e a barra por JavaScript depois de carregar:** a página piscaria a cada abertura, e o resultado ficaria frágil diante de mudanças no HTML do Atum.

## Consequências

- **Atualização do Joomla:** quem atualizar o Joomla passa a conferir o `index.php` e o `login.php` do Atum contra as cópias (o comentário diz a versão de origem). O passo entra no `docs/producao.md` e na seção 15 do `AGENTS.md`.
- **Volta atrás:** desligar o estilo `atum_centro` na tela de estilos do painel devolve o Atum padrão, sem mexer em dados.
- **Telas novas do Joomla:** pegam o visual pelo CSS das peças. Uma peça nova do Joomla que o CSS não cobre aparece com o desenho do Atum até alguém ajustar.
