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

Ele pede "PILOTO" e então: cria o usuário SMTP do piloto no ACS do Prometheus (aplicativo `centro-piloto-smtp`, cujo segredo vai direto à VM); faz a cópia do 8081 (`copia.sh`) e a envia ao contêiner `copias` (`centro-piloto/carga/`); e chama, por `az vm run-command`, o `ferramentas/piloto/preparar-vm.sh`, com banco e chave da cifra lidos do `.env` do 8081 como parâmetros protegidos. Na VM, o `preparar-vm.sh` clona o repositório em `/opt/centro`, grava o `.env.piloto` (modo 600, com `COPIAS_URL` e `AGE_CHAVE_PUBLICA` do `.env` do Prometheus e a rede do proxy dele), sobe os contêineres, restaura a carga, roda `centro:configurar --producao`, apaga a carga da VM e do blob, põe o `centro.caddy` em `/opt/prometheus-sites`, recarrega o Caddy, acrescenta o cron e liga a atualização a cada vez que a VM liga (seção 5). No fim, mostra o código HTTP do endereço e a memória.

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

## 5. Atualizar a cada vez que a VM liga

O serviço `centro-atualizar` (systemd) roda o `ferramentas/piloto/atualizar-vm.sh` uma vez a cada vez que a VM liga, depois do Docker. Ele leva o `/opt/centro` ao `main` mais recente (`git pull --ff-only`) e compara o `VERSAO` de cada pacote com a versão instalada no piloto. Sem versão nova, para ali. Com versão nova, envia antes uma cópia do piloto ao contêiner `copias` (`enviar-copia.sh`), gera os pacotes na imagem das ferramentas, instala só os de versão nova, limpa a versão dos arquivos de mídia e roda `centro:configurar --producao`. Banco, arquivos e `.env.piloto` ficam como estão; tabelas novas entram pelos arquivos de atualização SQL de cada versão.

- Só chega ao piloto o que foi mesclado no `main`, e merge no `main` só com o ok do Bruno.
- Falha (cópia, `git pull`, empacotar, instalar): o script para, o site segue com a versão que tinha e o motivo fica em `/var/log/centro-atualizar.log`. Sem e-mail: confira o registro depois de uma versão nova.
- Rodar na hora, sem religar: `systemctl start centro-atualizar`.
- Na VM instalada antes deste serviço, o Bruno o liga uma vez, no PC, no Git Bash:

```sh
MSYS_NO_PATHCONV=1 az vm run-command invoke -g prometheus-homologacao -n prometheus-vm --command-id RunShellScript --scripts "git -C /opt/centro pull -q --ff-only && /opt/centro/ferramentas/piloto/instalar-atualizacao.sh"
```

- Desligar: `systemctl disable centro-atualizar` na VM.
