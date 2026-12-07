# Piloto com usuários na Azure: guia

ADR 0013 · Especificação `docs/especificacoes/2026-12-06-piloto-na-azure.md` · Plano `docs/planos/2026-12-06-piloto-na-azure.md`

O piloto roda na VM `prometheus-vm` (grupo `prometheus-homologacao`), ligada de segunda a sexta, das 7h às 16h. Nada aqui roda sem o ok escrito do Bruno; os segredos ele digita.

## 1. Antes

1. Disco do DIPPT em HDD padrão e consumo real conferido no portal (tarefas 1 e 2 do plano).
2. Prometheus v2 com o Caddy importando `/etc/caddy/sites/*.caddy`, com a pasta `/opt/prometheus-sites` da VM montada em `/etc/caddy/sites` no serviço `proxy` (tarefa 4).
3. Memória: com o Prometheus no ar, `free -m` mostra 1,5 GB ou mais em "available"; senão, o piloto para.

## 2. Instalar

Com a VM ligada, o Bruno roda no PC, no Git Bash, na raiz do repositório (com `az login` na assinatura certa):

```sh
ferramentas/piloto/implantar.sh
```

Ele pede "PILOTO" e então: cria o usuário SMTP do piloto no ACS do Prometheus (aplicativo `centro-piloto-smtp`, cujo segredo vai direto à VM); faz a cópia do 8081 (`copia.sh`) e a envia ao contêiner `copias` (`centro-piloto/carga/`); e chama, por `az vm run-command`, o `ferramentas/piloto/preparar-vm.sh`, com banco e chave da cifra lidos do `.env` do 8081 como parâmetros protegidos. Na VM, o `preparar-vm.sh` clona o repositório em `/opt/centro`, grava o `.env.piloto` (modo 600, com `COPIAS_URL` e `AGE_CHAVE_PUBLICA` do `.env` do Prometheus e a rede do proxy dele), sobe os contêineres, restaura a carga, roda `centro:configurar --producao`, apaga a carga da VM e do blob, põe o `centro.caddy` em `/opt/prometheus-sites`, recarrega o Caddy e acrescenta o cron. No fim, mostra o código HTTP do endereço e a memória.

## 3. Desligar ou desfazer

- Liberar memória na hora: `docker compose -p centro-piloto down` (os dados ficam nos volumes).
- Tirar o endereço: apagar `/opt/prometheus-sites/centro.caddy` e recarregar o Caddy.
- Fim do piloto, com o ok do Bruno: `docker compose -p centro-piloto down -v`, tirar as linhas do cron, apagar `centro-piloto/` do contêiner `copias` e o usuário SMTP do piloto.

## 4. Entrar com a conta da Firjan

ADR 0014 · Especificação `docs/especificacoes/2026-12-07-entrar-com-a-conta-da-firjan.md`

O aplicativo "Site Centro de Tecnologia" fica no Entra da Firjan, só para contas do diretório, e pede só nome e e-mail. Nada aqui roda sem o ok escrito do Bruno.

1. No PC, no Git Bash, na raiz do repositório, com `az login` no diretório da Firjan: `ferramentas/entra/configurar.sh`. Ele pede "ENTRA" e então cadastra os endereços de retorno do 8081 e do piloto, cria um segredo de 2 anos e grava `CENTRO_ENTRA_DIRETORIO`, `CENTRO_ENTRA_APLICATIVO` e `CENTRO_ENTRA_SEGREDO` no `.env`, sem mostrá-los, e recria o contêiner `joomla` do 8081.
2. Para o piloto, com a VM ligada: `ferramentas/piloto/implantar.sh` (seção 2). Ele leva as três variáveis do `.env` ao `.env.piloto`, junto com a cópia do 8081, que substitui banco e arquivos do piloto.
3. Renovar o segredo: rodar o passo 1 antes de vencer (o anterior continua valendo até a data dele) e depois o passo 2. Segredo vencido: a entrada falha com "Não foi possível entrar com a Microsoft" e o motivo no registro `centro-entrada`.
4. Desligar: apagar as três linhas do `.env` (ou do `.env.piloto`) e recriar o contêiner `joomla`; a tela Entrar volta a ser só usuário e senha, para todos.

## 5. Atualizar o código sem trocar os dados

Respostas do Bruno de 07/12/2026: 1A (puxa o main), 2B (falha só registra), 3A (cópia antes de instalar).

- Toda vez que a VM liga, o serviço `centro-atualizar` (`ferramentas/piloto/centro-atualizar.service`) roda o `ferramentas/piloto/atualizar-vm.sh`. Ele puxa o main e compara as versões de `extensoes/*/VERSAO` com as instaladas (`/var/lib/centro-piloto/versao-instalada`). Se forem iguais, não faz nada. Se mudarem, manda a cópia cifrada ao blob (`enviar-copia.sh`), empacota com a imagem `composer:2`, instala os pacotes, renova a versão dos arquivos de mídia e roda `centro:configurar --producao`. Banco, arquivos e `.env.piloto` ficam como estão; tabelas novas entram pelos arquivos de atualização SQL.
- O que vai ao main com o ok do Bruno chega ao piloto na próxima vez que a VM ligar (seg-sex, 7h).
- Falha: o script para na etapa em que falhou, o site fica como estava e a próxima partida tenta de novo. Registro em `/var/log/centro-atualizacao.log` na VM.
- Atualizar agora, sem esperar a VM religar: no PC, no Git Bash, na raiz do repositório, `ferramentas/piloto/atualizar.sh` (pede "ATUALIZAR"). Se a VM estiver desligada, ele liga e desliga no fim. A primeira vez também instala o serviço; o `preparar-vm.sh` o instala nas VMs novas.
- Voltar atrás: restaurar a cópia do blob (seção 3) e reinstalar o pacote da versão anterior.
- `implantar.sh` (seção 2) continua servindo para trocar os dados do piloto pelos do 8081, o que apaga o que os usuários cadastraram lá.
