=== Mr Defense ===
Contributors: Rota Paralela
Tags: firewall, ip, security, brute-force, blacklist, whitelist, ajax, datacenter, vpn, proxy
Requires at least: 6.9
Tested up to: 6.9
Requires PHP: 8.0
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Bloqueador avançado para WordPress com controle de IP, detecção de VPN/Proxy, proteção contra força bruta e gerenciamento via AJAX.

== Description ==

O **Mr Defense** é um plugin de segurança avançado para WordPress, desenvolvido para controle rigoroso de acesso por IP, mitigação de ataques de força bruta e análise heurística de visitantes.

O plugin foi projetado com foco em:
- Alta performance
- Segurança defensiva
- Compatibilidade total com WordPress Core
- Uso extensivo de AJAX (sem recarregamento de página)
- Registro detalhado de eventos de segurança

---

== Principais Funcionalidades ==

### 🔒 Controle de IP
- **Whitelist e Blacklist**
- Suporte a:
  - IP único (IPv4 / IPv6)
  - Intervalos (Range)
  - CIDR
- Bloqueio imediato via `mrdef_die_blocked()`
- Contador automático de negações (`cd - Count Deny`)

---

### 🚫 Proteção contra Força Bruta
- Registro de tentativas falhas
- Log completo de:
  - IP
  - URL
  - País
  - ISP
  - Senha tentada (hash)
  - Motivo do bloqueio
- Índices otimizados para grandes volumes

---

### 🌐 Detecção Avançada de Rede
- Identificação de:
  - VPN
  - Proxy
  - Datacenter
  - ASN suspeito
- Verificação via:
  - Headers HTTP (X-Forwarded-For, Via, etc.)
  - APIs externas de reputação
- Cache recomendado para evitar consultas excessivas

---

### 🏠 Identificação de IP Residencial
- Função dedicada `mrdef_is_residential($ip)`
- Classificação baseada em:
  - ASN
  - ISP
  - Palavras-chave de datacenter
  - Reputação externa

---

### ⚙️ Interface Administrativa
- Interface moderna baseada em Bootstrap 5
- Operações 100% AJAX:
  - Adicionar IP
  - Remover IP (com `fadeOut`)
  - Consultar ranges
- Feedback visual imediato
- Nonces WordPress para todas as ações

---

### 📡 Notificações
- Integração com Telegram
- Alertas automáticos para eventos severos
- Bypass configurável para evitar notificações indevidas

---

### 📊 Logs e Auditoria
- Logs separados para:
  - Bloqueios
  - Força bruta
  - Negativas de acesso
- Índices otimizados
- Compatível com grandes bases de dados

---

== Estrutura do Banco de Dados ==

O plugin cria automaticamente suas tabelas via `dbDelta()`:

- `wipcb_ipcontrol`
- `wipcb_bforce`
- `wipcb_denial_logs`
- `wipcb_log_reg`

### Destaques técnicos:
- `AUTO_INCREMENT` nativo
- Índices para IP, data e listas
- Campo `cd` (Count Deny) para rastrear reincidências
- Charset `utf8mb4_unicode_520_ci`

---

== Segurança ==

- Todas as ações AJAX protegidas por:
  - `wp_nonce_field()`
  - `check_ajax_referer()`
- Validação rigorosa de IP
- Sanitização completa de entradas
- Retornos JSON padronizados (`wp_send_json_*`)
- Headers HTTP apropriados para bloqueio (`403 Forbidden`)

---

== AJAX e JavaScript ==

- Uso exclusivo de jQuery padrão do WordPress
- Eventos `keyup`, `submit` e `click`
- Validação de input:
  - Apenas números, pontos e hífens para IPs
- Mensagens de erro enviadas para:
  - UI
  - `console.error()` (modo debug)

---

== API Externa ==

O plugin suporta integração com serviços externos de reputação, como:

- Telegram API (SendMessage)
- IP-API
- ProxyCheck.io
- IPQualityScore

Tratamento completo de:
- Timeout
- Falha de conexão
- Respostas inválidas

---

== Página de Suporte (Oculta) ==

- Página interna do plugin:
  - Não aparece no menu lateral
  - Acessível por URL direta
- Estrutura de documentação interativa
- Âncoras para seções específicas
- Links internos dinâmicos



Menu Configurações
-> Proteções
-->
-> Limites
--> Informa o IP atual do usuário
--> Habilita o IP para realizar todos os itens disponíveis.
-> Avançado 
--> Modo de Bloqueio
--> Nível de Heurística
--> Tipo de Log
--> Mensagem de Bloqueio
-> HTTP Only Local
--> Existe a informação em Azul (Enabled) para informar quais recursos estão habilitados e em vermelho (Disabled) para informar quais recursos estão desabilitados.
--> São 4 recursos disponíveis ( HTTP Only / Only Cookies / Cookies Secure / Cookies Strict )
-> Web Hooks
--> ID Telegram - Indica o ID de usuário que irá receber as notificações em tempo real
--> Token - É a chave de registro para que este recurso funcione
--> Botão de teste de envio de mensagens
--> GEO IP URL - indica o link para para pegar informações do IP (Principais informações: ISP(Provedor), Country(Sigla do Pais)) 
--> Token - É a chave de registro para que este recurso funcione
--> Botão de teste de validação do recurso GEO IP
-> Reputação
--> AbuseIP Token - É a chave de registro para que este recurso funcione ( Link já habilitado para a versão de Janeiro de 2026 )
--> Limite - libera acesso ao IP registrado com reputação de até o valor definido
--> Registra na blacklist os IP com reputação igual ou acima do valor definido




mr-defense/
├─ mr-defense.php
├─ includes/
│  ├─ helpers-api.php
│  ├─ helpers-db.php
│  ├─ helpers-ip.php
│  ├─ helpers-notify.php
│  ├─ helpers-security.php
│  ├─ ip-check.php
│  ├─ cli.php
│  └─ admin/
│     ├─ access-control.php
│     ├─ admin-thankyou.php
│     ├─ dashboard.php
│     ├─ logs.php
│     ├─ menu.php
│     ├─ settings.php
│     ├─ support.php
├─ assets/
│  ├─ css/
│  │  ├─ bootstrap.min.css
│  │  └─ admin.css
│  └─ js/
│     ├─ bootstrap.bundle.min.js
│     └─ admin.js
└─ languages/
   └─ (vazio ou arquivos .mo/.po se necessário)
