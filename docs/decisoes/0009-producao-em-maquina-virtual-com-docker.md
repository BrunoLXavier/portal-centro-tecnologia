# Registro de decisão de arquitetura (ADR) 0009: Produção numa máquina virtual do Centro, com Docker Compose e HTTPS autoassinado

Data: 2026-12-05 · Situação: Proposto · Decidido por: Bruno Xavier (respostas 5C, 6A, 7D, 8D, 9A e 10C do questionário de 05/12/2026)

## Contexto

O ADR 0002 manda o site, depois do protótipo, para uma máquina na rede interna mantida pelo responsável. Faltava dizer qual máquina, como o site roda nela, que dados vão, por onde saem os e-mails, como se guardam as cópias e por qual endereço os colaboradores chegam. A TI da Firjan ainda não foi consultada sobre a rede (PEN-002).

## Decisão

- **Máquina:** uma máquina virtual (VM) Linux num servidor que o Centro já tem, só para o site (5C).
- **Execução:** Docker Engine com um arquivo do Compose próprio de produção, com as mesmas imagens do protótipo (Joomla 6.2.2 com PHP 8.4 e MariaDB 11.4), sem os serviços `ferramentas` e `mailpit` (6A). Docker Engine, não Docker Desktop, que pede licença paga em empresas grandes.
- **Dados:** a produção nasce de uma cópia do site local da porta 8081 (banco, arquivos do Joomla, documentos, capturas e a chave da cifra), como está (7D).
- **E-mail:** SMTP do Microsoft 365 com a conta do Bruno, autenticado, com usuário e senha só no `.env` da VM (8D). O `centro:configurar` passa a ligar autenticação e criptografia do SMTP quando o ambiente as traz.
- **Cópias:** diárias e automáticas do banco e dos volumes para um destino fora da VM; a chave da cifra guardada à parte; restauração testada uma vez por mês (9A).
- **Endereço:** pelo IP da VM, com HTTPS de certificado autoassinado (10C), servido por um proxy reverso na frente do Joomla.

## Alternativas descartadas

- Máquina dedicada, o PC do Bruno ou um servidor da TI (5A, 5B, 5D): sem máquina nova; o PC desliga e divide recursos com o Prometheus; o servidor da TI depende de prazo de outra equipe.
- Apache, PHP e MariaDB instalados direto, XAMPP ou Docker Desktop (6B a 6D): ambiente diferente do testado, frágil para servidor ou com licença paga.
- Instalação limpa, com ou sem importação (7A a 7C): o Bruno preferiu levar o site como está.
- Relay da TI, conta de serviço ou Mailpit (8A a 8C): dependem da TI ou não entregam e-mail.
- Nome interno com certificado da TI ou só HTTP (10A, 10B): o primeiro depende da TI; o segundo manda senha e CPF sem cifra pela rede.

## Consequências

- O navegador mostra um alerta de segurança até que o certificado (ou a autoridade local do proxy) seja instalado como confiável nas máquinas dos colaboradores; isso pede a TI ou um passo por máquina.
- Os pedidos feitos na verificação das fases viram pedidos da produção, com número e histórico. O plano traz a lista deles para o Bruno conferir antes da cópia.
- A senha da conta do Bruno fica no `.env` da VM; os avisos saem em nome dele; se a TI tiver desligado o SMTP autenticado no Microsoft 365, os avisos não saem até a troca por uma conta de serviço ou pelo relay da TI. Trocar é só mudar o `.env` e rodar o `centro:configurar`.
- Perder a VM sem cópia perde o site; perder a chave torna CPF e dados bancários ilegíveis.
- O endereço por IP muda se o IP da VM mudar: a VM precisa de IP fixo.
