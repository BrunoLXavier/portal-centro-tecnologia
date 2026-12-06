# Piloto com usuários na Azure: especificação

Data: 2026-12-06 · Pedido por: Bruno Xavier · Situação: aprovada (06/12/2026) · ADR 0013

## Objetivo

Pôr uma cópia do site do 8081 no ar, na internet, para testes com usuários antes da produção interna (ADR 0009), sem passar do crédito de US$ 50 por mês da assinatura Azure "Bruno Xavier - VSPS", que o Prometheus v2 já usa.

## Escopo

- Dentro: um projeto do Compose `centro-piloto` na VM `prometheus-vm`; o endereço público com HTTPS pelo Caddy do Prometheus; a cópia do 8081 (banco, volumes e a mesma chave da cifra); e-mail pelo Azure Communication Services (ACS) do Prometheus; rotinas pelo cron da VM; cópias diárias no blob frio; o disco da VM DIPPT em HDD padrão.
- Fora: a produção (continua no ADR 0009); domínio da Firjan; restrição por IP; mudanças no código do site; qualquer recurso pago novo na Azure.

## Decisões do questionário de 06/12/2026

1A piloto na VSPS, produção na VM interna · 2D dentro da VM do Prometheus · 3C aberto à internet, só com login · 4A nome grátis com Let's Encrypt · 5A blob frio, 30 dias · 6A disco do DIPPT em HDD padrão. Dados do piloto: cópia do 8081 como está (cartão de 06/12/2026).

## Como fica

- **Contêineres:** `compose.piloto.yaml`, com `banco`, `joomla` e `conversor` iguais ao `compose.producao.yaml`, sem o `proxy`. O `joomla` entra também na rede `prometheus_default` do Prometheus, com o apelido `centro-joomla`, e não publica porta.
- **Endereço:** o rótulo DNS da Azure é um por IP e já é do Prometheus. O piloto usa `centro.<IP com traços>.sslip.io`, um DNS público gratuito que devolve o próprio IP; o Let's Encrypt emite certificado para ele. Reserva, se o sslip.io falhar: um segundo IP público com rótulo próprio (US$ 3,65 por mês, com ok do Bruno).
- **Proxy:** o `Caddyfile` do Prometheus passa a importar `/etc/caddy/sites/*.caddy` (mudança no repositório do Prometheus v2); o piloto põe lá o `centro.caddy`, com o mesmo `request_body` de 115 MB do `ferramentas/producao/Caddyfile` e `reverse_proxy centro-joomla:80`.
- **Configuração:** `centro:configurar --producao` com `CENTRO_ENDERECO` = o nome sslip.io (HTTPS, `live_site`, SMTP, agendador pelo cron).
- **E-mail:** SMTP do ACS (`smtp.azurecomm.net`, porta 587, TLS) com um usuário SMTP próprio do piloto, remetente `DoNotReply@….azurecomm.net`. Os e-mails podem cair no lixo eletrônico, como no Prometheus.
- **Horário:** a VM fica ligada de segunda a sexta, das 7h às 16h. O cron das tarefas roda a cada minuto; a cópia, às 15h30.
- **Cópias:** `ferramentas/piloto/enviar-copia.sh` chama o `copia.sh` com o projeto `centro-piloto`, cifra o resultado com o `age` (chave pública no `.env.piloto`, privada com o Bruno) e envia pelo `azcopy`, com a identidade da VM, ao contêiner `copias` da conta `promcopias…`, sob `centro-piloto/`. A identidade e a regra de 30 dias do Prometheus já valem para esse contêiner: nada novo na Azure.

## Custo

Preços da API oficial da Azure em 06/12/2026, Brasil Sul. A VM, o disco e o IP já são pagos pelo Prometheus; o piloto soma menos de US$ 1 por mês (blob frio a US$ 0,0177 por GB, ACS por mensagem). O disco do DIPPT em HDD padrão economiza cerca de US$ 12 por mês. O total da assinatura depende do consumo real, que o Bruno confere no portal antes da tarefa 3.

## Riscos aceitos pelo Bruno

- Dados reais (nomes, e-mails, CPF e dados bancários cifrados) numa assinatura pessoal de desenvolvimento e teste, cujos termos não cobrem produção. Agenda e notícias reais visíveis a qualquer pessoa na internet; a tela de entrada do painel exposta a tentativas de senha. Vai contra a regra 12 do `AGENTS.md` e pede cuidado com a LGPD (PEN-001); decisão do Bruno em 06/12/2026.
- Se o crédito acabar, a Azure suspende a assinatura: piloto e Prometheus ficam fora do ar até o mês seguinte.
- Os dois sistemas dividem 4 GB de memória e 4 GB de troca em disco.

## Critérios de aceite

- [ ] Antes de instalar, com o Prometheus no ar, a VM mostra pelo menos 1,5 GB de memória disponível (`free -m`); se não mostrar, o piloto para aqui.
- [ ] `https://centro.<IP>.sslip.io` abre o site com certificado válido, e `http://` leva a `https://`.
- [ ] O Prometheus continua respondendo `/saude` com `"situacao":"ok"` depois da instalação.
- [ ] As contagens do `restaurar.sh` batem com as da cópia do 8081, e um pedido de acesso mostra o CPF decifrado no painel.
- [ ] Um pedido de visita feito no piloto gera o e-mail de aviso pelo ACS.
- [ ] "Preencher no site" de um modelo gera o PDF (conversor no ar).
- [ ] A cópia das 15h30 aparece em `copias/centro-piloto/`, cifrada.
- [ ] O disco do DIPPT está em HDD padrão.
