# Registro de decisão de arquitetura (ADR) 0005: Extensões do site em dois pacotes, com camadas dentro de cada componente

Data: 2026-12-03 · Situação: Proposto · Decidido por: Bruno Xavier (pendente da aprovação do plano)

## Contexto

A especificação decide um componente próprio para a agenda (ADR 0001), um componente de achados que não conhece o site (ADR 0003), um tema próprio e recursos nativos para o resto. As listas de opções (6.0) servem tanto às visitas quanto aos artigos (setor do case, motivo de não publicação) e ao perfil do usuário (cargo). O `AGENTS.md` pede Clean Architecture, com a regra de dependência conferida por ferramenta.

## Decisão

- **Pacote `pkg_centro`** (só deste site): componente `com_centro` (agenda de visitas, listas de opções, sugestões, opções do site e "Meus envios"), tema `tpl_centro`, tema filho do painel `atum_centro` (só a lista de artigos da tela 23), e os plugins `plg_fields_centro` (campos personalizados que leem as listas e as edições da Conecta News), `plg_content_centro` (regras de publicação de notícias e cases), `plg_task_centro` (visitas aprovadas viram realizadas) e `plg_console_centro` (comandos `centro:configurar` e `centro:exemplo`).
- **Pacote `pkg_achados`** (reutilizável): componente `com_achados`, `plg_system_achados` (botão e atalho em toda tela) e `plg_task_achados` (retenção das imagens). Não importa nada de `pkg_centro`.
- **Camadas em cada componente**, dentro de `administrator/src/`: `Dominio` (PHP puro), `Aplicacao` (casos de uso e portas), `Infra` (adaptadores que usam o banco e a sessão do Joomla) e as pastas do MVC do Joomla (`Controller`, `Model`, `View`, `Table`, `Field`) como interface. O `services/provider.php` de cada componente é o único lugar de composição.
- **Conferência:** o Deptrac proíbe `Dominio` de importar qualquer coisa fora dele e proíbe `Aplicacao` de importar `Infra` ou `Joomla\`. Uma segunda regra proíbe `Achados` de importar `Centro`.

## Alternativas descartadas

- Um componente para as listas e outro para a agenda: mais um componente para instalar e manter, para uma tela.
- Regras de publicação dentro do tema: editar o tema poderia mudar regra de negócio, o que a seção 9 da especificação proíbe.
- Um pacote só, com os achados dentro: impediria instalar os achados num Joomla limpo (critério de aceite).

## Consequências

- Os testes do domínio e dos casos de uso rodam com PHPUnit puro, sem Joomla nem banco.
- As listas de opções ficam no `com_centro`; o `plg_fields_centro` depende dele e é instalado no mesmo pacote.
- Quando os achados forem para um repositório próprio, basta mover `extensoes/achados/`.
