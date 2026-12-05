# Produção na rede interna (etapa B): especificação

Data: 2026-12-05 · Pedido por: Bruno Xavier · Situação: rascunho

Decisões do questionário de 05/12/2026 (5C 6A 7D 8D 9A 10C), registradas no ADR 0009. Base: ADR 0002 (etapa B), ADR 0007 (cifra) e a PEN-002 (rede, com a TI).

## Objetivo

Os colaboradores do prédio passam a usar o site por um endereço da rede interna, com os dados do protótipo, os avisos por e-mail funcionando e cópias de segurança diárias. O site deixa de depender do PC do Bruno.

## Escopo

- Dentro: arquivo do Compose de produção com proxy HTTPS; SMTP autenticado no `centro:configurar`; agendador por cron; script de cópias e de restauração; cópia do site local para a VM; lista dos pedidos de teste; guia de implantação; passo a passo do financeiro para os centros de custo (decisão 3D); varredura de segurança antes de abrir.
- Fora: criar a VM e o servidor (Bruno, com quem cuida do servidor); DNS e certificado da TI (10A ficou para depois); acesso de fora da rede (ADR 0002); mudar regra de negócio; os prazos da LGPD (entram nas opções quando a área responder, PEN-001).

## Regras e requisitos

- `RF-64` (novo): o `centro:configurar` liga a autenticação do SMTP quando `CENTRO_SMTP_USUARIO` está no ambiente, com a senha de `CENTRO_SMTP_SENHA` e a criptografia de `CENTRO_SMTP_SEGURANCA` (`tls` ou `ssl`); sem usuário, segue como hoje (sem autenticação). A senha nunca vai para log nem para a saída do comando.
- `RF-65` (novo): na produção, o site só responde por HTTPS; HTTP leva a HTTPS. O Joomla grava `force_ssl = 2` e `live_site` com o endereço da VM.
- `RF-66` (novo): na produção, as tarefas agendadas rodam por um cron da VM a cada minuto (`scheduler:run`), e o agendador preguiçoso fica desligado, para o resumo diário da recepção (RN-104) sair na hora mesmo sem visita ao site. Proposta minha.
- Limites do PHP iguais aos do protótipo: 11 MB por arquivo e 110 MB por envio (`ferramentas/php-envios.ini`, RN-109).

## Arquitetura da produção

```
colaborador ──HTTPS 443──► proxy (Caddy, certificado interno) ──► joomla:80 ──► banco (MariaDB)
                                                    │
                                     SMTP 587 STARTTLS ──► smtp.office365.com
cron da VM: scheduler:run (1 min) · cópia diária (banco + volumes) ──► destino fora da VM
```

- `compose.producao.yaml`: `banco`, `joomla` (sem porta publicada) e `proxy` (Caddy, portas 80 e 443, `tls internal`). Volumes com os mesmos nomes do protótipo, para a restauração da cópia ser direta.
- Proxy Caddy com `tls internal`: gera a autoridade local e o certificado do IP sozinho; a raiz pública da autoridade pode ser instalada nas máquinas para tirar o alerta. Proposta minha, no lugar de um certificado autoassinado gerado à mão, que vence e não tem raiz para distribuir.

## Cópia do site local para a produção (7D)

1. Lista dos pedidos feitos durante a verificação (número, formulário, data, quem pediu), tirada do 8081 para o Bruno conferir. Nada é apagado sem o ok dele; o que ele marcar sai antes da cópia, num script com contagem antes e depois.
2. Cópia do banco (`mariadb-dump`) e dos volumes `joomla_html`, `achados_capturas` e `centro_documentos`.
3. Na VM: restaurar, ajustar `live_site`, `force_ssl` e o SMTP pelo `centro:configurar`, com a mesma `CENTRO_CHAVE_CIFRA` do protótipo (sem ela, CPF e dados bancários copiados ficam ilegíveis).

## Cópias de segurança (9A)

- Script `ferramentas/producao/copia.sh`, pelo cron da VM, todo dia de madrugada: `mariadb-dump` compactado e `tar` dos três volumes, com data no nome, para um destino fora da VM (pasta de rede ou disco do servidor, a definir com quem cuida do servidor); guarda 30 dias.
- A chave da cifra não entra na cópia: fica no gerenciador de senhas do Bruno (pendência 4).
- `ferramentas/producao/restaurar.sh`: restaura uma cópia numa VM ou num projeto do Compose de teste. Uma vez por mês, o Bruno restaura a cópia mais recente no PC e confere o site (roteiro curto no guia).

## Perguntas para a TI e para quem cuida do servidor

1. A VM pode ficar na rede dos colaboradores, com IP fixo? Quem alcança: rede cabeada, Wi-Fi corporativo, Wi-Fi de visitante?
2. Portas 80 e 443 de entrada liberadas para a VM; porta 587 de saída para `smtp.office365.com`.
3. O SMTP autenticado está ligado para a conta do Bruno no Microsoft 365? Se não, qual o caminho (conta de serviço ou relay)?
4. A TI aceita distribuir a raiz do certificado interno nas máquinas, para tirar o alerta do navegador?
5. Onde guardar as cópias diárias fora da VM?
6. Recursos da VM: 2 vCPUs, 4 GB de memória e 60 GB de disco (estimativa minha, para o site, as cópias locais de trânsito e o crescimento de anexos em um ano).

## Critérios de aceite

- [ ] `RF-64`: com usuário, senha e `tls` no `.env`, um pedido de manutenção novo manda o aviso pelo Microsoft 365; a senha não aparece na saída do `centro:configurar` nem em log.
- [ ] `RF-65`: `http://<IP>` leva a `https://<IP>`; o site e o painel abrem por HTTPS.
- [ ] `RF-66`: com o agendador preguiçoso desligado, o resumo da recepção sai na hora cheia configurada sem visita ao site.
- [ ] A produção abre com as mesmas visitas, notícias e edições da Conecta News do 8081, e um pedido de acesso antigo mostra o CPF decifrado para a Segurança.
- [ ] A cópia diária aparece no destino; a restauração dela num projeto de teste abre o site com os mesmos dados.
- [ ] Um envio administrativo com 10 anexos de 10 MB passa.
- [ ] A varredura de segurança (`claude-security`) não deixa achado alto aberto.
- [ ] Os prazos da LGPD estão preenchidos nas opções, ou o Bruno decidiu abrir sem eles, por escrito.
