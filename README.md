# Mr Defense

Plugin de segurança para WordPress com regras de controle de acesso, proteções para o login e endpoints administrativos, registro de atividade e integração operacional com Telegram.

## Visão geral

O plugin combina listas explícitas com verificações opcionais. A proteção geral vem desativada após a ativação; configure a whitelist antes de habilitar bloqueios para manter acesso administrativo.

- **Controle de acesso:** whitelist e blacklist de endereços IPv4/IPv6, ranges, CIDRs e links/domínios/caminhos.
- **Proteções:** bloqueio de IPs listados, heurísticas de requisição, reputação AbuseIPDB, VPN/proxy, acesso residencial, wp-admin e admin-ajax, além de ajustes de sessão no login.
- **Login:** restrição geográfica ao Brasil, CAPTCHA após a primeira falha e bloqueio do IP após três falhas em até 15 minutos. IPs da whitelist são excluídos do bloqueio por falhas.
- **Autenticação em duas etapas:** envio de código de uso temporário pelo Telegram, configurado separadamente dos alertas.
- **Monitoramento:** dashboard, logs de acesso, falhas de login, XML-RPC, requisições Batch REST e requisições não autenticadas ao wp-admin.
- **Operação:** alertas, comandos e painel de controles no Telegram; páginas HTML personalizáveis para respostas HTTP; exportação e importação CSV das listas.

## Requisitos

- WordPress 6.9 ou superior (versão indicada nos metadados atuais do plugin).
- PHP 8.0 ou superior.
- Extensões PHP GD, mbstring e fileinfo para a dependência de CAPTCHA.
- Composer para instalar `gregwar/captcha`.
- Credenciais das APIs ipgeolocation.io e AbuseIPDB para os recursos correspondentes. A verificação de VPN/proxy também consulta o serviço ProxyCheck.

## Instalação e configuração inicial

1. Coloque o plugin em `wp-content/plugins/mrdefense` e ative **Mr Defense**.
2. Abra o terminal dentro da pasta `wp-content/plugins` e instale via git "git clone rotap2ti/mrdefense"
3. Na pasta `wp-content/plugins`, execute `composer install` para instalar as dependências e criar `vendor/autoload.php`.
4. Abra **Mr Defense → Configurações**, cadastre um IP administrativo confiável na whitelist e configure as integrações que pretende usar.
5. Teste as credenciais pelos botões de teste disponíveis e só então ative as proteções necessárias.
6. Se o site estiver atrás de proxy reverso, cadastre os IPs dos proxies confiáveis em **Avançado**.

As tabelas são criadas/atualizadas na ativação e em atualizações do plugin. O CAPTCHA usa a dependência Composer; sem ela, o login informa que a verificação não está instalada. O plugin também migra opções e tabelas com prefixo legado `mrdef_` para `rpmrdef_` quando a nova estrutura ainda não existe.

## Administração

Todas as páginas administrativas exigem a capacidade `manage_options`.

| Página | O que oferece |
| --- | --- |
| **Dashboard** | Indicadores, gráficos, páginas e navegadores mais frequentes e atividade recente. |
| **Controle de Acesso** | Cadastro e remoção de IPs, ranges, CIDRs e links em listas permitidas e bloqueadas. |
| **Logs** | Acesso aos relatórios de monitoramento, força bruta, Batch REST/wp-admin e XML-RPC. |
| **Mensagens** | Textos independentes por tipo de evento para alertas Telegram e páginas web de bloqueio. |
| **Páginas de bloqueio** | Prévia, edição, exclusão e restauração de modelos HTML de erro HTTP. |
| **IPs do .htaccess** | Compara IPs registrados pelo plugin com diretivas `deny from` e permite acrescentar os selecionados ao `.htaccess`. |
| **Suporte** | Ajuda contextual sobre telas, proteções, relatórios e comandos. |
| **Configurações** | Proteções, whitelist rápida, opções avançadas, integrações e operações CSV. |

### Listas de acesso

Exemplos de valores aceitos:

```text
192.0.2.10
192.0.2.10-192.0.2.30
192.0.2.0/24
2001:db8::/32
```

A ordem de decisão central é whitelist, blacklist e depois as regras configuradas. Também é possível permitir ou bloquear links/domínios e caminhos. Os formulários de consulta de range/CIDR dependem do serviço externo e da conectividade; confira os resultados antes de gravar.

### CSV

Na página de configurações é possível importar e exportar IPs e links. O formato aceito é CSV UTF-16 LE com BOM, delimitado por vírgulas e cabeçalho `lista,valor`. Os nomes da coluna `lista` são `blacklist`, `whitelist`, `links_liberados` e `links_proibidos`. O tamanho máximo de importação é 8 MB. A importação atualiza entradas existentes e ignora duplicadas; não apaga valores que não estejam no arquivo.

## Login, IP e proxy

Quando a proteção geral está ativa, o `wp-login.php` permite IPs da whitelist ou IPs cuja geolocalização confirme o código de país `BR`. IPs na blacklist são bloqueados. A consulta de geolocalização usa cache local e a API ipgeolocation.io; se não for possível confirmar o país, o acesso ao login é negado, exceto para a whitelist.

Depois da primeira falha de autenticação, o formulário de login exige CAPTCHA. Três falhas dentro da janela de 15 minutos colocam o IP na blacklist; um login bem-sucedido limpa a contagem temporária. As falhas são registradas mesmo quando a proteção geral está desligada, mas o bloqueio automático só ocorre com a proteção ativa.

O IP encaminhado por cabeçalhos de proxy só deve ser confiado quando a conexão vem de um endereço cadastrado em **Configurações → Avançado → IPs de proxies confiáveis**. Sem proxies, deixe o campo vazio.

## Proteções e integrações

As opções individuais ficam em **Configurações → Proteções**. Entre elas estão proteção geral, 2FA, alertas Telegram, heurísticas, VPN/proxy, reputação, proteção de sessão/cookies, wp-admin, admin-ajax e acesso residencial. Integrações externas podem exigir chave e disponibilidade do provedor.

As opções avançadas incluem nível de heurística (baixo, médio, alto), modo de bloqueio, limite de User-Agent e nível de detalhe dos logs. O nível de heurística altera a sensibilidade das regras. O modo `hard` encerra requisições não relacionadas ao login que não tenham sido liberadas antes; as opções `soft` e `midl` não adicionam um bloqueio equivalente no fluxo atual. O limite de User-Agent é aplicado a requisições que não sejam de login: agentes menores que o valor configurado são bloqueados. O nível de detalhe dos logs aparece na interface, mas atualmente não muda o conteúdo registrado.

### Autenticação 2FA

Configure primeiro o bot principal do Telegram e valide as credenciais. Depois, preencha o Chat ID e o token próprios da aba **2FA** e habilite **Ativar Autenticação**. O código chega pelo bot de 2FA e é solicitado depois que usuário e senha são aceitos. A disponibilidade do controle depende da validação das credenciais do bot principal e do preenchimento dos dados de 2FA.

## Telegram

Em **Configurações → Telegram**, informe token e Chat ID do bot principal, teste o envio e use **Ativar Bot (Registrar Webhook)**. O endpoint REST de webhook é:

```text
/wp-json/rpmrdef/v1/telegram-webhook
```

O bot autoriza comandos pelo Chat ID configurado. `/painel` abre os controles de proteção. Comandos disponíveis:

| Comando | Ação |
| --- | --- |
| `/painel` | Exibe controles para ligar/desligar proteções. |
| `/ips_liberados`, `/ips_bloqueados` | Lista IPs permitidos ou bloqueados. |
| `/links_liberados`, `/links_bloqueados` | Lista links permitidos ou bloqueados. |
| `/add_ip`, `/add_link` | Inicia cadastro de IP ou link e pergunta a lista. |
| `/batch` | Resume eventos Batch REST e wp-admin não autenticado. |
| `/ultimos_ataques` | Lista ataques recentes. |
| `/bruteforce`, `/xmlrpc` | Consulta registros desses relatórios. |
| `/status` | Resume IPs e navegadores distintos por mês. |
| `/help` | Exibe a lista de comandos. |

Os alertas usam templates e mensagens configuráveis em **Mensagens**. Placeholders incluem `{message}`, `{type}`, `{ip}`, `{reason}`, `{url}`, `{date}` e `{abuseConfidenceScore}` (este último se aplica ao contexto AbuseIPDB). Campos vazios usam os textos de fallback gerais.

## Logs e dados capturados

Os relatórios incluem atividade de acesso, tentativas de autenticação, eventos Batch REST/wp-admin e requisições XML-RPC. O coletor Batch é executado mesmo quando a proteção geral está desligada. A captura de Batch é limitada a 1 MB por requisição; cabeçalhos e corpo podem conter dados sensíveis enviados pelo cliente. Restrinja o acesso aos relatórios e aplique a política de retenção adequada ao seu site. Falhas de login registram o nome de usuário e metadados do evento; senhas não são persistidas pelo registro de força bruta.

## Páginas de erro HTTP

Os modelos ficam em `block-pages/` e podem ser editados na administração. O plugin também inclui padrões em `block-pages/defaults/`. A edição aceita HTML até 128 KiB e recusa PHP, scripts, formulários, campos, handlers inline e alguns atributos/conteúdos ativos. A prévia usa um iframe isolado. Excluir um arquivo personalizado permite recorrer ao modelo padrão quando aplicável.

## Desenvolvimento

O shortcode `[rpmrdef_help title="Ajuda" id="secao"]...[/rpmrdef_help]` cria um bloco de conteúdo de ajuda com título e ID opcionais. O conteúdo interno aceita shortcodes e passa pelo filtro `wp_kses_post`.

Validar o manifesto Composer:

```sh
composer validate --no-check-publish
```

Verificar sintaxe PHP:

```sh
find . -name '*.php' -type f -print0 | xargs -0 -n1 php -l
```
