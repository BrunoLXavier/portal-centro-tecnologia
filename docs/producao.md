# Produção na rede interna: guia de implantação e de cópias

Especificação: `docs/especificacoes/2026-12-05-producao-rede-interna.md` · ADR 0009 · Plano: `docs/planos/2026-12-05-producao-rede-interna.md`

Quem faz: o Bruno, com quem cuida do servidor e com o Claude (por Remote Control na VM ou no PC). Nada aqui roda sem o ok escrito do Bruno, e o 8081 fica de pé até a produção passar nos critérios de aceite.

## 1. Antes: respostas da TI

As seis perguntas da especificação (rede e IP fixo, portas 80, 443 e 587, SMTP autenticado no Microsoft 365, raiz do certificado nas máquinas, destino das cópias, recursos da VM) precisam de resposta antes do passo 2. A resposta 5 (destino das cópias) troca `/mnt/copias-centro` no `ferramentas/producao/crontab`.

## 2. A máquina virtual (VM)

1. Ubuntu Server 24.04 LTS, 2 vCPUs, 4 GB de memória, 60 GB de disco, IP fixo da rede dos colaboradores (estimativa da especificação).
2. Fuso: `sudo timedatectl set-timezone America/Sao_Paulo` (o cron das cópias usa o relógio da VM).
3. Docker Engine e o plugin do Compose pelo repositório oficial da Docker, conforme `https://docs.docker.com/engine/install/ubuntu/` (não o pacote `docker.io` do Ubuntu, que vem atrasado).
4. O repositório em `/opt/centro` (clone ou cópia da pasta; só `compose.producao.yaml` e `ferramentas/` são usados).
5. A pasta das cópias montada no destino indicado pela TI (`/mnt/copias-centro`).

## 3. Variáveis da produção

```sh
cd /opt/centro
cp .env.producao.exemplo .env.producao
chmod 600 .env.producao
nano .env.producao
```

- `BANCO_*`: os mesmos do `.env` do protótipo, porque o `configuration.php` vem na cópia do 8081.
- `CENTRO_ENDERECO`: o IP da VM, sem `http://`.
- `CENTRO_SMTP_USUARIO`, `CENTRO_SMTP_SENHA` e `CENTRO_EMAIL_REMETENTE`: a conta do Microsoft 365 (decisão 8D; trocar por uma conta de serviço depois, ver seção 8).
- `CENTRO_CHAVE_CIFRA`: a do gerenciador de senhas do Bruno. Sem a mesma chave, CPF e dados bancários copiados ficam ilegíveis.

- `CENTRO_CONVERSOR_URL`: deixe sem a linha; vale o serviço `conversor` do Compose (Gotenberg, RF-75, ADR 0011), que sobe junto, sem porta publicada, e precisa de uns 300 MB de memória a mais. Vazia (`CENTRO_CONVERSOR_URL=`), "Preencher no site" fica fora do ar e os modelos só se baixam (RN-159).

As senhas o Bruno digita na VM; nunca entram em conversa, log ou commit.

## 4. Levar o 8081 para a VM

1. Lista dos pedidos de teste (tarefa 6 do plano): o Bruno marca o que sai; o que ele marcar é apagado no 8081 por um script com contagem antes e depois, com o ok dele.
2. No PC (Git Bash, na pasta do repositório), fora do horário e com a administração avisada, para ninguém pedir nada no meio da cópia:

   ```sh
   ferramentas/producao/copia.sh _scratch/copias centro-tecnologia
   ```

   A pasta `_scratch/copias/centro-AAAAMMDD-HHMM` traz `banco.sql.gz`, os três volumes e `contagens.txt`. A partir daqui, o que for pedido no 8081 não chega à produção.
3. Levar a pasta para a VM (pasta de rede ou `scp`).
4. Na VM:

   ```sh
   cd /opt/centro
   docker compose -f compose.producao.yaml --env-file .env.producao up -d
   ferramentas/producao/restaurar.sh /caminho/da/centro-AAAAMMDD-HHMM centro-tecnologia
   docker exec -u www-data centro-tecnologia-joomla-1 php cli/joomla.php centro:configurar --producao
   sudo crontab ferramentas/producao/crontab
   ```

   O `restaurar.sh` pede o nome do projeto de novo antes de apagar, e no fim compara as contagens com as da cópia. O `centro:configurar --producao` grava HTTPS, `live_site`, o SMTP autenticado e desliga o agendador preguiçoso (RF-64 a RF-66).

## 5. Certificado

O Caddy cria a autoridade local sozinho na primeira subida. A raiz pública, para a TI instalar nas máquinas e tirar o alerta do navegador:

```sh
docker compose -f compose.producao.yaml --env-file .env.producao cp proxy:/data/caddy/pki/authorities/local/root.crt ./raiz-centro.crt
```

Só a raiz sai da VM; a chave privada fica no volume `caddy_dados`. Se a TI emitir um certificado próprio, só o `Caddyfile` muda (`tls <certificado> <chave>`).

## 6. Conferir

Os critérios de aceite da especificação, um a um, com a evidência no PR da implantação. Só depois disso a produção é anunciada; até lá o 8081 segue como está.

## 7. Cópias e restauração mensal

- A cópia diária roda às 2h30 pelo cron (`/var/log/centro-copia.log`) e guarda 30 dias (`CENTRO_COPIA_DIAS` muda o prazo).
- Uma vez por mês, o Bruno restaura a cópia mais recente no PC, num projeto de teste que não é o 8081:

  ```sh
  docker compose -p centro-restauracao -f compose.producao.yaml -f ferramentas/producao/compose.teste.yaml \
      --env-file _scratch/restauracao/.env.producao up -d
  ferramentas/producao/restaurar.sh <pasta da cópia> centro-restauracao
  docker exec -u www-data centro-restauracao-joomla-1 php cli/joomla.php config:set live_site=https://localhost:8443
  ```

  O `.env.producao` de teste tem os mesmos `BANCO_*` e chave da produção, com `CENTRO_ENDERECO=localhost` e `CENTRO_SMTP_HOST=` vazio (nenhum aviso sai do teste). Abrir `https://localhost:8443`, entrar, ver uma visita e um pedido de acesso com o CPF decifrado, e então `docker compose -p centro-restauracao -f compose.producao.yaml -f ferramentas/producao/compose.teste.yaml down -v`. O `down -v` vale só para o projeto `centro-restauracao`; nunca para o 8081.

## 8. Depois da abertura

- SMTP: trocar a conta do Bruno por uma conta de serviço quando a TI criar uma (só `CENTRO_SMTP_*` no `.env.producao` e `centro:configurar --producao` de novo).
- Centros de custo (decisão 3D): o financeiro manda a lista (código e nome de cada centro); a Administração cadastra em Centro › Listas de opções › Centros de custo, uma opção por centro. O grupo Financeiro não edita listas (RF-61); a lista nasce vazia (RN-108) e o campo do pedido administrativo fica sem opções até lá.
- Prazos da LGPD: entram nas opções do Centro quando a área responder (PEN-001).
- Atualizar o Joomla (ADR 0015): o tema do painel (`atum_centro`) tem `index.php`, `login.php` e `preparar.php` próprios, feitos a partir do `index.php` e do `login.php` do Atum 6.2.2. Antes de atualizar o Joomla, compare os dois arquivos do Atum da versão nova (`administrator/templates/atum/`) com os da 6.2.2 e leve aos do `atum_centro` o que mudou (correções de segurança e de acessibilidade, sobretudo). O `cpanel.php` só inclui o `index.php`, como no Atum. Se o painel quebrar depois da atualização, a volta na hora é Sistema › Estilos do painel › Atum como padrão; nenhum dado muda.
