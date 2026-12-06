# Registro de decisão de arquitetura (ADR) 0013: Piloto com usuários na Azure, dentro da VM do Prometheus v2

Data: 2026-12-06 · Situação: Proposto · Decidido por: Bruno Xavier (respostas 1A, 2D, 3C, 4A, 5A e 6A do questionário de 06/12/2026)

## Contexto

O Bruno quer pôr o site no ar fora do PC dele para os testes com usuários, antes da produção na VM interna (ADR 0009), que ainda espera as respostas da TI. A única nuvem à mão é a assinatura "Bruno Xavier - VSPS": crédito mensal de US$ 50 do Visual Studio Professional, que pelos termos da Microsoft é só para desenvolvimento e teste, de uso pessoal, e que suspende a assinatura inteira quando o crédito acaba. O Prometheus v2 já roda lá (VM `prometheus-vm`, Standard_B2s, 4 GB, ligada de segunda a sexta das 7h às 16h), com custo estimado pelo próprio projeto entre US$ 33 e 58 por mês.

## Decisão

- **Papel:** a Azure recebe só um piloto para captura de testes com usuários; a produção continua na VM interna do Centro (ADR 0009) (1A).
- **Máquina:** os contêineres do site (MariaDB, Joomla e conversor) rodam na VM do Prometheus, num projeto do Compose próprio (`centro-piloto`), sem proxy próprio; o Caddy do Prometheus atende os dois endereços (2D).
- **Acesso:** aberto à internet, com o painel e os formulários sob o login do Joomla (3C).
- **Endereço:** um nome público gratuito com certificado do Let's Encrypt, que o Caddy obtém e renova sozinho (4A).
- **Cópias:** diárias, no armazenamento de blobs frio da conta de cópias do Prometheus, num contêiner próprio, apagadas depois de 30 dias (5A).
- **Crédito:** o disco da VM DIPPT, parada, passa de SSD Premium para HDD padrão, para sobrar crédito (6A).

## Alternativas descartadas

- Produção direto na VSPS (1B): fere os termos do crédito e põe dados de colaboradores numa conta pessoal.
- VM própria para o site (2A a 2C): de US$ 26 a 53 por mês, somados ao Prometheus, passam do crédito.
- Serviços gerenciados (2E): mais caros e exigem reescrever volumes, conversor e agendador.
- Acesso só pelos IPs da Firjan ou por VPN (3A, 3D): o primeiro depende da TI; o segundo custa mais que o crédito.
- IP com certificado próprio ou domínio comprado (4B a 4D): alerta no navegador, dependência da TI ou domínio pessoal.

## Consequências

- O site do piloto só está no ar no horário da VM do Prometheus (segunda a sexta, 7h às 16h); rotinas e cópias rodam nesse horário.
- Os dois sistemas dividem 4 GB de memória: o plano mede a sobra antes de instalar e desiste se ela não couber.
- O Prometheus v2 precisa de uma mudança pequena no repositório dele (o Caddy importa os endereços de outros projetos).
- O crédito continua no limite: o orçamento da assinatura avisa a 50, 80 e 100%; se ele acabar, a Azure suspende o piloto e o Prometheus até o mês seguinte.
- O piloto termina quando a produção interna abrir; os recursos dele se apagam com o ok do Bruno.
