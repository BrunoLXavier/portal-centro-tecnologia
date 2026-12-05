# Pendências

Dúvidas que só o Bruno resolve e ideias novas fora do escopo. Cada pendência tem o ID `PEN-nnn`, a dúvida, quem decide e, para ideia nova, o custo estimado. Pendência resolvida sai daqui e a decisão vai para os arquivos que ela afeta.

| ID | Dúvida ou ideia | Quem decide | Custo estimado |
| --- | --- | --- | --- |
| PEN-001 | Por quanto tempo o site guarda nome, cargo e e-mail de quem pede visita (especificação, seção 14), e o prazo para apagar CPF e anexos dos pedidos de acesso (RN-93, vazio por padrão) , dos visitantes (RN-101, vazio por padrão) e dos próximos formulários; e se o CPF pode ir no e-mail à segurança (RN-92). Levar à área de LGPD antes de os formulários irem ao ar (ADR 0007). | Bruno, com a área responsável pela LGPD na Firjan | Baixo: preencher o prazo nas opções; o e-mail sem CPF é uma linha |
| PEN-002 | Acesso da máquina na rede interna (endereço, quem alcança, cópias de segurança), antes da segunda etapa da hospedagem (ADR 0002). | Bruno, com a TI da Firjan | A definir com a TI |
| PEN-003 | Tons finais das cores pelo manual da marca Firjan SENAI SESI (especificação, 7.5). | Bruno | Baixo: trocar as variáveis de cor do tema |
| PEN-004 | Cobrir automaticamente, na captura dos achados, os nomes e e-mails de demandantes nas telas da administração (como faz o kid_games_android). Fica fora da versão aprovada. | Bruno | Baixo: marcar os campos com `data-captura="ocultar"` |
| PEN-009 | As escolhas dos caminhos do Pedido administrativo (por exemplo Forma de envio, AR e Seguro, nos Correios) não levam o atributo `required`: o navegador não as confere, e o resumo antes de enviar (RN-133) abre sem elas; quem segura é o servidor, que devolve o formulário com o bloco marcado. Achado na tarefa 10 da melhoria dos formulários. | Bruno | Baixo: pôr `required` nas escolhas obrigatórias do `CamposDoCaminho` |
| PEN-010 | O telefone do perfil (Minha conta) é conferido e gravado no formato pelo servidor (RN-131), mas não ganha o formato enquanto se digita, como nos formulários (RN-136): a página é do `com_users`. | Bruno | Baixo: o `plg_fields_centro` carregar o `formatos-site.js` e pôr `data-formato` no campo |
