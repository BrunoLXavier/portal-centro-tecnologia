# 0002: Hospedagem em duas etapas, local e depois rede interna

Data: 3 de dezembro de 2026
Status: aceita

## Contexto

O site é interno, para colaboradores do Centro de Tecnologia. Não há servidor definido nem orçamento para hospedagem paga.

## Opções

- **A) Servidor da TI da Firjan** com acesso corporativo. Depende da equipe de tecnologia da informação.
- **B) Máquina do responsável na rede interna**, sem login para leitura.
- **C) Protótipo local primeiro**, com a decisão de rede depois.

## Decisão

Primeiro C, depois B. O protótipo roda na máquina local do responsável. Validado o conteúdo, o site passa para uma máquina na rede interna, hospedada pelo próprio responsável.

## Consequências

- O protótipo não depende da TI e pode ser validado com a administração da unidade.
- Antes da etapa B, é preciso alinhar com a TI da Firjan a política de uso da rede, o acesso e a segurança. A primeira pergunta é como os celulares dos colaboradores alcançam a máquina: rede corporativa, Wi-Fi de visitante ou dados móveis. Se o acesso tiver de vir de fora da rede, a leitura sem login precisa ser revista.
- O plano de construção atual vai só até a etapa C. A etapa B terá plano próprio.
- Na etapa B, atualizações de segurança, cópias de segurança e disponibilidade ficam com o responsável. O Joomla a partir da 6.0 aplica sozinho as atualizações de correção e as versões menores.
- O site não pode depender de serviços externos, como fontes ou bibliotecas carregadas da internet, porque a rede interna pode bloqueá-los.
