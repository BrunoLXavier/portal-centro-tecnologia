# Produção na rede interna (etapa B): plano

Data: 2026-12-05 · Especificação: `docs/especificacoes/2026-12-05-producao-rede-interna.md` · ADR 0009

> Um ramo e um PR por tarefa, saindo do `main`. Testes de código só depois da verificação do Bruno. Nada roda na VM nem mexe no 8081 sem o ok escrito dele. Tarefas 1 a 4 não dependem da TI; 5 em diante, sim.

## Implementação

| Tarefa | Ramo | Arquivos | Quem |
| --- | --- | --- | --- |
| 1. SMTP autenticado (RF-64) | `producao-1-smtp` | `plg_console_centro/src/Comando/Configurar.php` (`correio()`: `smtpauth`, `smtpuser`, `smtppass`, `smtpsecure`), `compose.yaml` e `.env.exemplo` (variáveis novas, vazias), RF-64 em `docs/requisitos/requisitos.md`; pacote 1.21.2 | Claude |
| 2. Compose de produção e proxy (RF-65) | `producao-2-compose` | `compose.producao.yaml`, `ferramentas/producao/Caddyfile`, `.env.producao.exemplo` | Claude |
| 3. Agendador por cron (RF-66) | `producao-3-cron` | `centro:configurar` com a opção `--producao` (desliga o agendador preguiçoso, grava `force_ssl = 2` e `live_site` de `CENTRO_ENDERECO`), `ferramentas/producao/crontab` | Claude |
| 4. Cópias e restauração | `producao-4-copias` | `ferramentas/producao/copia.sh`, `restaurar.sh`, guia em `docs/producao.md` (instalação da VM, Docker Engine, cópia do 8081, restauração mensal, raiz do certificado, troca do SMTP por conta de serviço, passo a passo do financeiro para os centros de custo) | Claude |
| 5. Perguntas à TI | — | As seis perguntas da especificação, numa mensagem pronta para o Bruno enviar | Claude prepara; Bruno envia |
| 6. Lista dos pedidos de teste | — | Consulta só de leitura no 8081 (número, formulário, data, quem pediu), entregue ao Bruno fora do Git | Claude, com o ok do Bruno para ler o banco |
| 7. Varredura de segurança | — | `claude-security` sobre o `main` com as tarefas 1 a 4; achados altos corrigidos em PR | Claude |
| 8. Implantação | — | VM criada; cópia do 8081 levada; `centro:configurar --producao`; critérios de aceite um a um | Bruno com o Claude, por Remote Control na VM ou no PC |

## Como testar

- Tarefas 1 e 3: `composer verificar` no PC; prova num projeto do Compose de teste (porta 8083) com o Mailpit no lugar do Microsoft 365 para a autenticação (o Mailpit aceita qualquer usuário com `MP_SMTP_AUTH_ACCEPT_ANY`).
- Tarefa 2: subir `compose.producao.yaml` no PC com outro nome de projeto e portas altas (por exemplo, 8443), abrir por HTTPS e conferir o redirecionamento.
- Tarefa 4: rodar a cópia e a restauração no projeto de teste e comparar contagens de visitas, pedidos e arquivos.
- Tarefa 8: os critérios de aceite da especificação, com a evidência no PR da implantação.

## Riscos e volta atrás

- SMTP autenticado desligado pela TI: os avisos falham e ficam no registro (RN-61); volta é esvaziar `CENTRO_SMTP_USUARIO` ou apontar para o relay.
- Alerta de certificado espanta os colaboradores: distribuir a raiz pela TI ou, se a TI emitir, trocar o Caddy para o certificado dela (só o `Caddyfile` muda).
- Cópia do 8081 com pedidos de teste: a lista da tarefa 6 vai ao Bruno antes.
- Implantação falha: o 8081 continua de pé, intacto; a produção só é anunciada depois dos critérios de aceite.

## Andamento

- [ ] Especificação, ADR 0009 e plano aprovados
- [ ] Tarefas 1 a 4 implementadas e conferidas pelos checks
- [ ] Perguntas à TI enviadas e respondidas
- [ ] Verificado pelo Bruno
- [ ] Varredura de segurança
- [ ] Implantação e critérios de aceite
