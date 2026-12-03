# Pendências

Dúvidas que só o Bruno resolve e ideias novas fora do escopo. Cada pendência tem o ID `PEN-nnn`, a dúvida, quem decide e, para ideia nova, o custo estimado. Pendência resolvida sai daqui e a decisão vai para os arquivos que ela afeta.

| ID | Dúvida ou ideia | Quem decide | Custo estimado |
| --- | --- | --- | --- |
| PEN-001 | Por quanto tempo o site guarda nome, cargo e e-mail de quem pede visita (especificação, seção 14). | Bruno, com a área responsável pela LGPD na Firjan | Baixo: um parâmetro e uma rotina de limpeza |
| PEN-002 | Acesso da máquina na rede interna (endereço, quem alcança, cópias de segurança), antes da segunda etapa da hospedagem (ADR 0002). | Bruno, com a TI da Firjan | A definir com a TI |
| PEN-003 | Tons finais das cores pelo manual da marca Firjan SENAI SESI (especificação, 7.5). | Bruno | Baixo: trocar as variáveis de cor do tema |
| PEN-004 | Cobrir automaticamente, na captura dos achados, os nomes e e-mails de demandantes nas telas da administração (como faz o kid_games_android). Fica fora da versão aprovada. | Bruno | Baixo: marcar os campos com `data-captura="ocultar"` |
| PEN-005 | O plano não instala o pacote de idioma pt-BR do Joomla: hoje o site e o painel só têm en-GB, então os textos nativos (entrar, erros, painel, "Opções") aparecem em inglês, contra a interface só em português (especificação, 4). Opção: o `atualizar.ps1` baixa o pacote oficial pt-BR 6.2 do servidor de traduções do Joomla, guarda o zip em `_build/` e o instala junto com o `pkg_centro`. | Bruno | Baixo: um passo no `atualizar.ps1` e `language` pt-BR como padrão no `centro:configurar` |
