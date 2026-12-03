# 0003: Componente de achados genérico e reutilizável

Data: 3 de dezembro de 2026
Status: aceita

## Contexto

O site precisa de um canal para registrar achados (erros, sugestões e pontos de atenção) com captura da tela marcada, e para acompanhar o andamento de cada chamado. Outros projetos do responsável já têm ou preveem o mesmo recurso:

- o Prometheus, em TypeScript, tem a captura de achados pronta (RF-BUG-001 a 005);
- o Prometheus-Joomla prevê o `com_prometheus_bugs` na entrega 9 do plano, ainda não construído.

## Opções

- **A) Componente genérico e reutilizável**, construído neste projeto, sem depender do site, para o Prometheus-Joomla adotar depois.
- **B) Componente só deste site.**
- **C) Esperar o componente do Prometheus-Joomla** e adaptar.

## Decisão

Opção A.

## Consequências

- O componente (nome de trabalho `com_achados`, com o plugin de sistema que põe o botão nas telas) não conhece nada do site: não usa as tabelas nem o tema dele, e as cores vêm do tema que o hospeda.
- Estados, tipos de marcação e textos ficam em listas e opções configuráveis, para servir aos dois projetos.
- Quando o Prometheus-Joomla adotar o componente, o `com_prometheus_bugs` sai do plano dele. Essa troca é decidida lá, no repositório dele.
- Mais tarde, o componente pode ir para um repositório próprio. Enquanto só este projeto o usa, ele vive aqui, numa pasta separada.
- Há um custo extra de desenho: tudo que for específico do site precisa ficar fora do componente.
