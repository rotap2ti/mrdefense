# Mr Defense

Plugin WordPress para controle de acesso, listas de IP, mitigação de tentativas de login, registro de eventos e operação por bot do Telegram.

## Requisitos

- WordPress 6.9 ou superior.
- PHP 8.0 ou superior.
- Extensões PHP GD, mbstring e fileinfo para geração do CAPTCHA.
- Chave da API ipgeolocation.io para consulta de país e provedor.
- Composer para instalar a dependência Gregwar Captcha.

## Instalação

1. Instale o plugin na pasta `wp-content/plugins/mrdefense` e ative-o no WordPress.
2. Na pasta do plugin, execute `composer install` para instalar `gregwar/captcha` e gerar `vendor/autoload.php`.
3. Em **Mr Defense → Configurações**, informe a chave da API de geolocalização e confira as opções de proteção.
4. Adicione à whitelist pelo menos um endereço de administração confiável antes de ativar regras de bloqueio mais restritivas.

O plugin cria e atualiza as tabelas necessárias durante a ativação e atualização. O CAPTCHA aparece somente na tela `wp-login.php` depois da primeira falha de autenticação. A terceira falha em até 15 minutos bloqueia o IP. O bloqueio permanece na blacklist até que um administrador o remova. Erros no código 2FA também participam da contagem por IP.

## Acesso ao login e endereços IP

O `wp-login.php` aceita endereços que estejam na whitelist ou cuja localização retorne `country_code2` igual a `BR`. A consulta procura primeiro no cache do banco de dados e, quando não encontra um resultado recente, consulta a API ipgeolocation.io. O cache é atualizado e consultado novamente por até 15 minutos.

O país não pode ser confirmado se a API não responder ou se a chave estiver inválida. Nesse caso, o acesso é negado, exceto para endereços na whitelist. Configure a chave em **Mr Defense → Configurações**.

O reconhecimento de IP individual, faixa e CIDR aceita, por exemplo:

- IP individual: `192.0.2.10`
- Faixa: `192.0.2.10-192.0.2.30`
- CIDR IPv4: `192.0.2.0/24`
- CIDR IPv6: `2001:db8::/32`

Se o WordPress estiver atrás de um proxy reverso, cadastre os endereços dos proxies confiáveis em **Configurações → Avançado**. Cabeçalhos encaminhados são considerados somente quando a conexão vem de um proxy cadastrado. Deixe o campo vazio se o servidor recebe conexões diretamente.

## Menu Mensagens

Em **Mr Defense → Mensagens**, cada tipo de evento possui duas mensagens independentes: uma enviada ao Telegram e outra mostrada na página de bloqueio. Os tipos são IP na blacklist, página bloqueada, reputação, VPN ou proxy, IP não residencial, heurística, limite de requisições, falha de login, falha 2FA, restrição geográfica e outros bloqueios.

Campos específicos vazios usam a mensagem geral. A mensagem web geral é usada quando o tipo não tem uma mensagem web própria.

### Template do Telegram

A caixa **Mensagem de alerta do Telegram** é o template que envolve a mensagem específica do evento. Placeholders disponíveis:

- `{message}` — mensagem configurada para aquele tipo de evento.
- `{type}` — nome do tipo de evento.
- `{ip}` — endereço IP associado ao evento.
- `{reason}` — motivo do bloqueio.
- `{url}` — endereço requisitado.
- `{date}` — data e hora do evento.

Os campos específicos também aceitam `{ip}`, `{reason}`, `{url}`, `{date}` e `{type}`. Templates anteriores sem `{message}` continuam funcionando; o plugin acrescenta a mensagem específica ao final do texto.

## Telegram

O bot continua usando o webhook e as opções de token e Chat ID configuradas na página de configurações. Para ativá-lo:

1. Configure token e Chat ID do bot.
2. Salve as configurações.
3. Use **Ativar Bot (Registrar Webhook)**.
4. Envie `/painel` ao bot autorizado para abrir o painel de controles.

As permissões do bot continuam limitadas ao Chat ID configurado. Os novos campos de mensagem alteram o texto dos alertas; não alteram comandos, callbacks ou controles do painel.

## Heurísticas e bloqueios

As heurísticas podem ser habilitadas em **Configurações → Proteções**. O nível selecionado em **Avançado** ajusta a quantidade de padrões e os limites de detecção de scanners, erros 404 e taxa de requisições. A mensagem exibida ao visitante é editada no menu **Mensagens**.

## Desenvolvimento e verificações

Validar o manifesto Composer:

```sh
composer validate --no-check-publish
```

Verificar sintaxe PHP:

```sh
find . -name '*.php' -type f -print0 | xargs -0 -n1 php -l
```

