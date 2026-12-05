# Pendências

Dúvidas que só o Bruno resolve e ideias novas fora do escopo. Cada pendência tem o ID `PEN-nnn`, a dúvida, quem decide e, para ideia nova, o custo estimado. Pendência resolvida sai daqui e a decisão vai para os arquivos que ela afeta.

| ID | Dúvida ou ideia | Quem decide | Custo estimado |
| --- | --- | --- | --- |
| PEN-001 | Por quanto tempo o site guarda nome, cargo e e-mail de quem pede visita (especificação, seção 14), e o prazo para apagar CPF e anexos dos pedidos de acesso (RN-93, vazio por padrão) , dos visitantes (RN-101, vazio por padrão) e dos próximos formulários; e se o CPF pode ir no e-mail à segurança (RN-92). Levar à área de LGPD antes de os formulários irem ao ar (ADR 0007). | Bruno, com a área responsável pela LGPD na Firjan | Baixo: preencher o prazo nas opções; o e-mail sem CPF é uma linha |
| PEN-002 | Acesso da máquina na rede interna (endereço, quem alcança, cópias de segurança), antes da segunda etapa da hospedagem (ADR 0002). | Bruno, com a TI da Firjan | A definir com a TI |
| PEN-003 | Tons finais das cores pelo manual da marca Firjan SENAI SESI (especificação, 7.5). | Bruno | Baixo: trocar as variáveis de cor do tema |
| PEN-004 | Cobrir automaticamente, na captura dos achados, os nomes e e-mails de demandantes nas telas da administração (como faz o kid_games_android). Fica fora da versão aprovada. | Bruno | Baixo: marcar os campos com `data-captura="ocultar"` |
| PEN-006 | No "Pedir visita", o protótipo exige todos os campos menos a sala (6.1 só diz que a sala é opcional no site) e recusa data anterior a hoje (a especificação não diz). Confirmar as duas regras. | Bruno | Baixo: ajustar duas validações do `PedirVisita` |
| PEN-008 | Deixar a administração mudar também os títulos e textos de introdução dos blocos, os títulos das páginas e os textos de confirmação dos formulários (fora da configuração dos formulários, especificação de 04/12/2026). | Bruno | Baixo a médio: os mesmos ajustes, com mais chaves de texto no catálogo |
