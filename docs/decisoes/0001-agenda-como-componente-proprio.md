# 0001: Agenda de visitas como componente próprio do Joomla

Data: 3 de dezembro de 2026
Status: aceita

## Contexto

O site interno do Centro de Tecnologia precisa receber pedidos de visita, aprová-los, publicá-los e avisar conflito de sala e horário. Hoje esse controle é feito numa planilha, enviada semanalmente como imagem por e-mail.

## Opções

- **A) Recursos nativos do Joomla:** visitas como artigos com campos personalizados, aprovação pelo fluxo de trabalho nativo e um plugin para conflito de sala. Pouco código, mas modelo de dados frouxo e formulário pouco adequado.
- **B) Extensões de terceiros** de calendário e formulários. Mais pronto, mas tende a ser pago e a quebrar em atualizações maiores do Joomla.
- **C) Componente próprio** para visitas, com recursos nativos para o restante (notícias, Conecta News e blocos editáveis).

## Decisão

Opção C.

## Consequências

- O modelo de dados da visita (estados, salas, horários e conflito) fica sob medida, e o formulário de pedido é próprio.
- Há mais código para manter, e ele precisa acompanhar as versões maiores do Joomla, que saem a cada dois anos.
- Notícias e Conecta News continuam nativos, o que limita o código próprio à agenda.
