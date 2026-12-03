# Registro de decisão de arquitetura (ADR) 0004: Protótipo local em Docker, com as ferramentas também em contêiner

Data: 2026-12-03 · Situação: Proposto · Decidido por: Bruno Xavier (pendente da aprovação do plano)

## Contexto

O protótipo roda no PC do Bruno, com Windows (ADR 0002). A especificação (seção 11) prefere Docker, se já estiver disponível. O Joomla 6 pede PHP 8.3 ou mais novo e MariaDB 10.6 ou mais novo, ou MySQL 8.0.13. Lint, análise de tipos e testes precisam de PHP e Composer, que não fazem parte do Windows.

## Decisão

- `compose.yaml` na raiz sobe três serviços: `joomla` (imagem oficial `joomla:6.2.2-php8.4-apache`), `banco` (`mariadb:11.4`) e `ferramentas` (imagem `php:8.4-cli` com Composer, só para lint, tipos, arquitetura, testes e empacotamento).
- A instalação inicial do Joomla é automática, pelas variáveis `JOOMLA_*` da imagem. Senhas ficam num `.env` fora do Git; o repositório traz só `.env.exemplo`, sem valores.
- As extensões são empacotadas em zip e instaladas pela linha de comando do Joomla (`cli/joomla.php extension:install`), como seriam na rede interna.
- A estrutura do site (grupos, categorias, campos, fluxo de trabalho, menus, módulos e opções) é criada por um comando de console versionado, e o conteúdo fictício por outro. O banco não é versionado.

## Alternativas descartadas

- XAMPP ou PHP instalado no Windows: mais um ambiente para manter, versões diferentes da imagem oficial e nada reaproveitável na rede interna.
- Configurar o site à mão e versionar um dump do banco: o dump não se revisa num PR e carrega senhas com hash.
- Montar as pastas das extensões direto no contêiner: o Joomla espalha os arquivos de cada extensão por várias pastas, e links simbólicos no Windows são frágeis.

## Consequências

- O Bruno precisa do Docker Desktop no PC. A tarefa 1 do plano confere e instala, se faltar (ferramenta de desenvolvimento gratuita).
- Cada mudança de código exige reempacotar e reinstalar; o script `ferramentas/atualizar.ps1` faz isso num comando.
- O mesmo `compose.yaml` serve de ponto de partida para a máquina da rede interna, no plano da etapa B.
