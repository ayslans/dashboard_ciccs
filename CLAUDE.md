# CLAUDE.md — Dashboard CICCS (Cadeia Criativa de Sobral)

Instruções para assistentes de código (Claude Code, Cursor, Copilot, Gemini/Antigravity) que trabalham neste
repositório. Este arquivo define **a stack obrigatória**, **a comunicação visual**, **o fluxo de dados** e
**as regras de engenharia**. Em caso de conflito, a ordem de prioridade é:
**(1) segurança e LGPD → (2) contratos e convenções do Joomla → (3) regras deste arquivo → (4) estética.**

> **Premissa do projeto:** o dashboard usa **as mesmas tecnologias, cores e tipografia** do site da Cadeia
> Criativa (`https://cadeiacriativa.sobral.ce.gov.br`): **extensão Joomla 6.1 em PHP 8.3, CSS puro com
> os tokens `--cc-*` do site, fontes Onest/Poppins e JavaScript vanilla**. De uma aplicação interna de
> referência vem só a composição visual (vidro, malha, rótulos, quatro barras), ver §5.
> **Não use** React, Tailwind, Vite, Node no runtime, npm em produção nem SPA. Não fazem parte deste projeto.

---

## 1. Stack de referência

O site da Cadeia Criativa usa Joomla 6.1, PHP 8.3 e MySQL/MariaDB, com template próprio. O dashboard segue a mesma base:

| Aspecto | Padrão |
|---|---|
| CMS e linguagem | Joomla 6.1, PHP 8.3 (PSR-4, namespaces) |
| Banco de dados | MySQL/MariaDB (driver `mysql`/`mysqli` do Joomla) |
| CSS | CSS puro com tokens `--cc-*`, BEM, sem Bootstrap no painel |
| Assets | `joomla.asset.json` (Web Asset Manager), JS vanilla em IIFE `'use strict'` com `defer`, sem bundler nem jQuery |
| Tipografia | **Onest** (texto) e **Poppins** (títulos) |

## 2. Ciclo de uma requisição

```
Navegador → Joomla (Administrator) → Extension → MVCFactory → Controller → Model/Service → View → tmpl
                                                                  └─ DatabaseInterface → MySQL/MariaDB
```

## 3. Informações que não entram neste repositório

Este repositório é público. Nunca registre aqui endereços, rotas, extensões, versões, configurações ou falhas de
segurança dos ambientes do site. Trate esse conteúdo em canal privado com a equipe responsável.

---

## 4. Este repositório: `dashboard_ciccs`

### 4.1 Objetivo e escopo atual (v2.0.0)

Componente Joomla que contém **só** o que o dashboard precisa: o **painel** e o **cadastro que o alimenta**,
preenchido por formulários no próprio admin do Joomla (Componentes → Painel CICCS):

| Tela | O que faz |
|---|---|
| **Painel** | Quatro cards interativos (clicar abre o detalhamento, um por vez) e filtros por ano e por promotor (`PainelIndicadoresService::montar($ano, $promotor)`; anos e promotores disponíveis vêm do cadastro inteiro, e acessos ao site ignoram o promotor). Cada detalhamento tem uma dica (`*_DICA`) e, em agendados e acessos, um atalho para o formulário (`*_ATALHO`). Em **Eventos realizados**, a primeira aba é o **menu de promotores**: lista com busca (sem acento) e ordenação (eventos, pessoas, horas, nome) e a ficha do promotor escolhido (eventos, pessoas, horas, médias, participação, tipos de ação e período), calculada em `IndicadoresDeAcoes` → `ResumoPromotor` |
| **Ações** | Lista com busca/filtros/lote + formulário com os campos da planilha "Ações padronizadas" + botão **Importar planilha** |
| **Acessos ao site** | Um total de acessos por mês (a planilha não tem esse dado) |

| Card | Regra |
|---|---|
| Eventos agendados | Ações publicadas com data **de hoje em diante** |
| Eventos realizados | Ações publicadas com data **já passada** (planilha importada = 671, "Registros padronizados" da LEIA-ME) |
| Pessoas atendidas | Soma do público das ações **realizadas** (planilha importada = 18.320, "Pessoas atendidas (com ZERO)") |
| Acessos ao site | Soma dos meses publicados no cadastro de acessos |

**Todos os tipos contam.** A categoria que a planilha chama de "ZERO" é **"Outros"** no cadastro e conta nos
totais (decisão do produto em 2026-11-09; a LEIA-ME deixava a inclusão "a definir"). A importação converte com
`TiposDeAcao::daPlanilha()` e a migração `sql/updates/mysql/2.2.0.sql` renomeou o que já estava cadastrado.

**Tom de voz:** a interface não mostra termos técnicos (planilha, LEIA-ME, ZERO, origem/situação de linha,
"fonte"). Frases curtas, que dizem o que fazer e convidam ao próximo passo. Isso vale também para as mensagens
de validação da `Domain/Acao`, que aparecem no formulário.

"Hoje" é o dia no fuso do site (`CalendarioHelper`). O componente **não** lê nem controla nada do site
(formulários, conteúdo, menus): integrações e funções de controle do site estão fora de escopo.

### 4.2 Decisões tomadas

1. **Acesso:** só no **admin** do Joomla. `core.manage` abre o componente; `core.create/edit/edit.state/delete`
   controlam o cadastro e a importação; `core.admin/options` as Opções. Sem view pública (menor privilégio).
2. **Formulário guiado pela planilha:** campos = colunas da aba `AÇÕES PADRONIZADAS` (Data, Tipo de evento,
   Evento, Carga horária, Público, Promotor). Ano e Mês são derivados da data. Tipo = as nove categorias
   (`Domain/TiposDeAcao`, fonte única da lista). Promotor = texto com sugestões (datalist) dos promotores já
   cadastrados, por frequência (após importar: as 89 formas canônicas do dicionário da planilha); tipo e
   promotor são normalizados em maiúsculas como na planilha.
3. **Mesmas regras em todo lugar:** a entidade `Domain/Acao` valida o formulário (via `AcaoTable::check()`),
   a importação e a leitura do painel. Nada entra no cadastro que o painel não saiba contar.
4. **Importação idempotente:** `Infrastructure/Planilha/ImportadorPlanilha` insere só as linhas cuja **Origem**
   ("AÇÕES 2025 · linha 4", única por linha, `UNIQUE idx_origem`) ainda não existe, numa transação. Origem e
   **Situação** (Original/Corrigido/Imputado) ficam gravadas e não são editáveis no formulário. Cadastros
   feitos à mão têm Origem `NULL`.
5. **Banco:** `#__ciccsdashboard_acoes` e `#__ciccsdashboard_acessos` (MySQL/MariaDB, `admin/sql/`), com
   atualização versionada em `sql/updates/mysql/<versão>.sql`. Desinstalar **apaga** as tabelas (faça backup).
6. **Gráficos:** SVG gerado no servidor, com o valor escrito em cada coluna e `<title>` por coluna (sem a tabela
   "Ver dados em tabela", removida a pedido); séries exibidas com `SerieMensal::preenchida()`.
7. **Idioma:** painel monolíngue pt-BR; `en-GB` é só fallback com o mesmo texto.

### 4.3 Como mudar uma regra ou fonte

Regras dos cards: `Domain/Calculo/IndicadoresDeAcoes` (com testes em `tests/Unit/Domain`). Fonte de dados:
implemente `AcoesRepositoryInterface` ou `SerieMensalFonteInterface` num adapter novo em `Infrastructure/` e
troque **apenas** a montagem em `admin/services/provider.php` (OCP/DIP). Novo tipo de evento: só em
`TiposDeAcao::TODOS` (o formulário, os filtros e a validação passam a aceitá-lo).

### 4.4 Estrutura real

```
dashboard_ciccs/
├── CLAUDE.md · AGENTS.md · README.md · CHANGELOG.md
├── data/CADEIA CRIATIVA - AÇÕES PADRONIZADAS.xlsx   Planilha de origem (vai no pacote para o botão Importar)
├── packages/com_ciccsdashboard/
│   ├── ciccsdashboard.xml        Manifesto: namespace, SQL (install/uninstall/updates), submenu, admin, media
│   ├── script.php                Fail fast: PHP ≥ 8.3, Joomla ≥ 6.1, extensão zip
│   ├── admin/
│   │   ├── access.xml · config.xml          ACL e opções (arquivo da planilha)
│   │   ├── services/provider.php            Raiz de composição (DI)
│   │   ├── sql/                             install/uninstall + updates/mysql/2.0.0.sql
│   │   ├── forms/                           acao.xml, filter_acoes.xml, acesso.xml
│   │   ├── data/.htaccess                   Bloqueia acesso HTTP à planilha (Apache)
│   │   ├── language/{pt-BR,en-GB}/          Todas as strings (inclusive mensagens de lote *_N_ITEMS_*)
│   │   ├── layouts/                         card, detalhe, icone, grafico/{sparkline,colunas,ranking}
│   │   ├── tmpl/                            painel/default · acoes/default · acao/edit · acessos/default · acesso/edit
│   │   └── src/
│   │       ├── Domain/                      Acao, TiposDeAcao, SerieMensal, Indicador, Parcela, Painel (puros, imutáveis)
│   │       │   ├── Calculo/IndicadoresDeAcoes.php
│   │       │   └── Port/                    AcoesRepositoryInterface, SerieMensalFonteInterface
│   │       ├── Service/PainelIndicadoresService.php   Caso de uso; isola falhas por fonte
│   │       ├── Infrastructure/Banco/        AcoesBancoRepository, AcessosBancoFonte (leitura para o painel)
│   │       ├── Infrastructure/Planilha/     XlsxLeitor, PlanilhaAcoesRepository, LinhaPlanilha, ImportadorPlanilha
│   │       ├── Table/                       AcaoTable, AcessoTable (validação + auditoria created/modified)
│   │       ├── Model/                       AcoesModel, AcaoModel, AcessosModel, AcessoModel
│   │       ├── Controller/                  Display, Acoes (lote + importar), Acao, Acessos, Acesso
│   │       ├── View/                        Painel, Acoes, Acao, Acessos, Acesso
│   │       ├── Field/                       TipoacaoField (lista), PromotorField (texto + datalist)
│   │       ├── Extension/ · Helper/         CiccsdashboardComponent · FormatoHelper, CalendarioHelper
│   └── media/  joomla.asset.json · css/painel.css · js/painel.js
├── tests/  Unit/ (domínio, serviço, leitor) · Contract/ (planilha real = fórmulas da LEIA-ME e cabe no formulário)
├── build/build.php                Gera dist/com_ciccsdashboard-<versão>.zip
├── docker/  docker-compose.yml · .env.example · instalar.sh · enxugar-joomla.sh (backups/ fora do git)
└── composer.json · phpunit.xml.dist   Só desenvolvimento
```

As telas de cadastro usam o padrão nativo do admin (Atum: searchtools, jgrid, toolbar), como o `com_banners`;
o visual do site (§5) fica no painel.

---

## 5. Comunicação visual

**Cores e tipografia são as do site** (tokens `--cc-*` do `template.css` do template `cadeiacriativa`, copiados
com os mesmos nomes e valores e escopados em `.ccd`; fontes **Onest** no texto e **Poppins** nos títulos).
Da aplicação interna de referência vem a **composição**: superfícies de vidro, fundo com malha de pontos e "orbs" desfocados,
rótulos em caixa alta pequena, números grandes com `tabular-nums` e o símbolo de quatro barras coloridas.
Não reintroduza a paleta petrol/terracotta/turquoise/ochre nem a serifa dessa aplicação.

### 5.1 Tokens (fonte única: `media/css/painel.css`, bloco `.ccd`)

| Token | Valor | Uso |
|---|---|---|
| `--cc-navy` | `#0a5573` | Texto, títulos, card "Eventos realizados", aba ativa |
| `--cc-orange` / `--cc-orange-dark` / `--cc-orange-light` | `#d95a2b` / `#c2410c` / `#fff7ed` | Destaque do título e card "Pessoas atendidas" / links e ações (contraste AA) / notas |
| `--cc-teal` | `#08bfbc` | Card "Acessos ao site", foco visível |
| `--cc-amber` | `#f2a03d` | Card "Eventos agendados" |
| `--cc-aqua` | `#05f2db` | Só no gradiente do título (`.ccd-gradient-text`, igual ao site) |
| `--cc-bg` / `--cc-card` | `#f0fff0` / `rgba(255,255,255,.6)` | Fundo do painel / superfície de vidro |
| `--cc-border*`, `--cc-line`, `--cc-muted`, `--cc-input-border` | navy com transparência | Bordas, grades, texto secundário |
| `--cc-radius` / `--cc-radius-card` | `12px` / `16px` | Controles / cards |
| `--cc-shadow-*` | escala xs–lg do site | Elevação |
| `--cc-font` / `--cc-font-display` | Onest / Poppins | Texto / títulos e números |

Cada card e detalhamento recebe `.ccd-acento--{navy|orange|teal|amber}`, que define `--ccd-acento`,
`--ccd-acento-suave` e `--ccd-acento-icone`. Ícones em fundo âmbar/teal usam navy para manter contraste ≥ 3:1.

### 5.2 Regras de interface

- Grid de cards por **container query** no `.ccd`: 1, 2 ou 4 colunas (nunca 3 + 1). O painel responde à
  própria largura, porque no admin a barra lateral muda a largura útil.
- Alvos de toque ≥ 44px, foco visível (`outline` teal), `prefers-reduced-motion` desliga transições e a
  contagem dos números (o servidor já imprime o valor final).
- Sem JavaScript: todos os detalhamentos e recortes ficam visíveis e o filtro tem botão "Aplicar".
- Abas seguem o padrão WAI-ARIA (setas, Home, End); cards são `<button aria-expanded aria-controls>`.

### 5.3 Técnica (do site)

- CSS puro com custom properties, BEM com prefixo `ccd-`; nada de Tailwind ou Bootstrap no painel.
- Assets registrados em `media/joomla.asset.json` e carregados pelo Web Asset Manager na View.
- JS vanilla em IIFE `'use strict'`, `defer`, sem dependências (mesmo estilo de `nav.js`/`counters.js` do site).

### 5.4 Gráficos

SVG renderizado no servidor em JLayouts (`layouts/grafico/`), com `role="img"`, `<title>` no gráfico e em cada
coluna e o valor escrito sobre a coluna. Interatividade extra entra em JS vanilla (ex.: menu de promotores em
`layouts/promotores.php` + `media/js/painel.js`). Biblioteca JS de gráficos só por ADR.

---

## 6. Linguagem ubíqua (use estes termos no código, na UI e nos commits)

| Termo | Significado |
|---|---|
| **Cadeia Criativa / Hub** | Hub de inovação no prédio da antiga Cadeia Pública de Sobral |
| **Espaço** | Sala de Treinamento (30), Coworking (70), LinkLab (120), Átrio (200); capacidade em pessoas |
| **Reserva de Espaço** | Pedido de uso de um espaço (formulário do site) |
| **Solicitação de Evento** | Pedido para realizar um evento (sujeito a aprovação prévia) |
| **Visita / Agendamento de Visita** | Visita guiada de grupo (formulário do site) |
| **Evento / Situação** | Item da Agenda de Eventos (com_content) e seu estado (filtro `situacao`) |
| **Formulário / Submissão** | Definição e resposta de um formulário do site |
| **Recurso / Equipamento** | Itens reserváveis do hub |
| **Indicador / KPI / Período** | Métrica agregada do dashboard e a janela de tempo em que é calculada |
| **Impacto** | Pessoas Impactadas, Eventos Realizados, Startups Assistidas, Municípios Integrados |
| **Ocupação** | Horas reservadas ÷ horas disponíveis de um espaço no período |
| **Convênio tripartite** | Município (STDE), Estado (SECITECE) e União (FINEP) |
| **Parceiro / Interveniente** | Instituições parceiras (UFC, UVA, IFCE, Uninta, Sebrae, Senac…) |
| **ODS / Segmento / Público-alvo / Modalidade** | Campos de classificação das solicitações |
| **Consentimento LGPD** | Campo `lgpd`/`consentbox` obrigatório nos formulários |

Classes PHP, métodos de domínio e chaves de idioma em português quando forem termos de negócio
(`CalcularOcupacaoService`, `COM_CICCSDASHBOARD_INDICADOR_OCUPACAO`). Termos técnicos do Joomla ficam em inglês
(`Controller`, `Model`, `HtmlView`, `Table`).

---

## 7. Dados

- **Fonte de verdade:** as tabelas do próprio componente, `#__ciccsdashboard_acoes` e `#__ciccsdashboard_acessos`,
  preenchidas pelos formulários do admin (e, para o histórico, pelo botão Importar planilha). O dashboard **não**
  lê nem escreve em tabelas de outras extensões do site.
- **Leitura (DIP):** o domínio depende de **Ports** (`AcoesRepositoryInterface`, `SerieMensalFonteInterface`); os
  adapters de leitura ficam em `Infrastructure/Banco/` e só consideram registros publicados (`state = 1`).
  Escrita é feita pelo MVC do Joomla (`AdminModel` + `Table`), com a validação do domínio em `Table::check()`.
- **Tabelas próprias:** sempre com `id INT UNSIGNED AUTO_INCREMENT`, `state`, `created`, `created_by`, `modified`,
  `modified_by`, `checked_out`, `checked_out_time`, charset `utf8mb4_unicode_ci` e índices nas colunas filtradas.
- **Migrações:** toda mudança de schema em `admin/sql/updates/mysql/<nova-versão>.sql`, idempotente quando
  possível, nunca destrutiva sem plano de backup. A versão do arquivo acompanha a `<version>` do manifesto.
- **Queries:** **sempre** `DatabaseQuery` com `bind()`/`whereIn()` e `quoteName()`. Concatenar entrada em SQL é
  proibido. Para "último ID inserido" use `$db->insertid()` logo após o `execute()` da **mesma** conexão
  (o PHP-FPM não intercala requisições na mesma conexão; não leve para cá a regra Node de `RETURNING`,
  porque o MySQL não tem). Prefira `Table::store()`, que já devolve a chave.
- **Transações ACID:** escritas múltiplas relacionadas dentro de `$db->transactionStart()` /
  `transactionCommit()` / `transactionRollback()` em `try/catch`.
- **Dados pessoais:** o cadastro guarda ações e totais, **não** pessoas. Não acrescente nome, e-mail, CPF/CNPJ ou
  telefone de participantes sem base legal (LGPD) e decisão registrada.

---

## 8. Autenticação, autorização e API

- **Autenticação:** a do Joomla (sessão + WebAuthn/2FA disponíveis). Não crie um sistema de login próprio.
- **Autorização:** ACL do Joomla. Declare ações em `access.xml` e verifique **em toda entrada** (controller, view,
  API): `$this->app->getIdentity()->authorise('core.manage', 'com_ciccsdashboard')` ou ação específica. Negar por
  padrão. Níveis de acesso (`Access Levels`) para itens de menu do site.
- **CSRF:** toda ação que altera estado usa `HTMLHelper::_('form.token')` no formulário e
  `$this->checkToken()` no controller. Em `fetch` do JS, envie o token de `Joomla.getOptions('csrf.token')`.
- **API (somente se necessária):** Joomla Web Services com `plg_webservices_ciccsdashboard`, formato JSON:API,
  autenticação por **token de API do Joomla** (usuário de serviço com o menor privilégio), somente `GET` para
  indicadores. Versionada em `/api/index.php/v1/ciccsdashboard/...`.

---

## 9. Ambiente, build e deploy

Não há PHP nem Composer instalados na máquina de desenvolvimento: tudo roda em containers no Docker da WSL,
com a imagem `joomla:6.1.4-php8.3-apache`. Rode a partir da raiz do repositório:

```bash
docker run --rm -v "$PWD":/app -w /app composer:2 composer install                                       # ferramentas de dev
docker run --rm -v "$PWD":/app -w /app --entrypoint php joomla:6.1.4-php8.3-apache vendor/bin/phpunit --testdox   # testes
docker run --rm -v "$PWD":/app -w /app --entrypoint php joomla:6.1.4-php8.3-apache build/build.php               # gera dist/com_ciccsdashboard-<versão>.zip
docker compose -f docker/docker-compose.yml --env-file docker/.env up -d   # Joomla 6.1.4 + MariaDB 11.4 em http://localhost:8080
bash docker/instalar.sh                                                    # build + instala/atualiza o componente no Joomla local
```

- Depois de instalar, o painel abre vazio ("Comece pelo cadastro"): em **Ações → Importar planilha** o histórico
  da planilha entra no cadastro (671 ações); importar de novo não duplica.
- `bash docker/enxugar-joomla.sh` deixa em **Components** só o Painel CICCS: **desativa** Banners, Contacts, News
  Feeds, Smart Search, Tags e Multilingual Associations e os 20 plugins/módulos que dependem deles (rotas viram
  404 no admin, no site e na API). Esses componentes são do core com `locked=1`: o Joomla não permite
  desinstalá-los, e apagar os arquivos quebraria a verificação de integridade e as atualizações do core (que os
  traria de volta). Faz backup do banco em `docker/backups/` antes; `--reverter` reativa tudo. **Só para o
  ambiente local** — no site real esses componentes atendem o site público.

- `docker/.env` (fora do git) tem as credenciais **locais** de teste; `docker/.env.example` é o modelo.
- Não use `JOOMLA_EXTENSIONS_PATHS` com `dist/` montado somente leitura: o instalador do Joomla remove o zip
  depois de instalar e falha nesse caso; por isso `instalar.sh` copia o zip para dentro do container.
- No primeiro login o Joomla inicia o tour guiado (plugin *System - Guided Tours*), que redireciona para o
  Home Dashboard; no ambiente local ele foi desativado.
- O CI (`.github/workflows/ci.yml`) roda o phpunit e gera o pacote em todo PR. Ainda não existem
  phpstan/phpcs/eslint/Cypress configurados (§11.5/§11.6).

Instalação no site: **Sistema → Instalar → Extensões** (upload do zip) ou
`php cli/joomla.php extension:install --path=<zip gravável>`. No nginx do site, bloqueie
`/administrator/components/com_ciccsdashboard/data/` (o `.htaccess` da pasta só vale no Apache).

O processo de deploy do staging/produção (quem publica, como e quando) **não está documentado** aqui: pergunte
ao usuário antes de supor. Nunca rode comandos contra o staging/produção sem pedido explícito.

---

## 10. Dívida técnica

Registre a dívida deste repositório em `docs/divida-tecnica.md`. Riscos da plataforma do site seguem a regra da §3.

---

## 11. Regras de arquitetura e engenharia

### 11.1 Código limpo e princípios fundamentais

- **Código limpo / autodocumentado:** nomes com intenção e no vocabulário da §6; métodos curtos, um nível de
  abstração; `declare(strict_types=1);`, tipos em todos os parâmetros, retornos e propriedades. DocBlock no topo de
  cada arquivo (`@copyright (C) 2026 Cadeia Criativa`, `@license GPL-2.0-or-later`), como nas extensões
  existentes. Comentários explicam o **porquê**. O padrão do site é bom exemplo: `nav.js` explica o bug de foco do Chrome.
- **Responsabilidade única (SRP):** Controller só orquestra a requisição; Model só obtém dados; Service calcula
  indicadores; View prepara a saída; `tmpl/` só apresenta (sem query, sem regra). JLayout para cada componente
  visual reaproveitado.
- **Aberto-fechado (OCP):** novo indicador = nova classe que implementa `IndicadorInterface`, registrada no
  provider de DI ou descoberta por evento (`onCiccsDashboardCollectIndicadores`), sem `switch` central.
- **Substituição de Liskov (LSP):** toda implementação de um Port devolve os mesmos tipos e lança as mesmas
  exceções documentadas. Um adapter de banco e um adapter de planilha da mesma porta precisam ser
  intercambiáveis sem quebrar testes.
- **Segregação de interface (ISP):** Ports pequenos por necessidade (`ContaSubmissoesPorPeriodo`,
  `ListaReservasPorEspaco`). Não crie um "Repository de tudo".
- **Inversão de dependência / Injeção de dependência / Inversão de controle:** o container do Joomla
  (`services/provider.php`, `ServiceProviderInterface`) monta o grafo. Classes recebem dependências no construtor
  (`DatabaseInterface`, `CacheControllerFactoryInterface`, Ports). Proibido `Factory::getDbo()`,
  `Factory::getApplication()` e `new` de infraestrutura dentro de Domain/Service. Na camada Joomla (Controller/View)
  use o que o framework injeta (`$this->app`, `$this->getModel()`, `DatabaseAwareTrait`).
- **Baixo acoplamento, alta coesão, separação de conceitos:** o dashboard não conhece o HTML do template do site e
  não depende de classes `cc-*`. A integração com outros componentes passa por Ports ou eventos.
- **DRY:** uma regra, um lugar (ex.: cálculo de ocupação só em `CalcularOcupacaoService`; formatação pt-BR de
  número/data só em um helper). Não reimplemente no painel o que o cadastro (lista de Ações) já mostra:
  aponte para essas telas.
- **KISS:** a solução Joomla nativa mais simples (Form XML, ListModel, JLayout, Web Asset Manager) vence
  framework ou abstração nova.
- **YAGNI:** sem API, módulo, view de site, fila externa ou biblioteca de gráficos até uma funcionalidade real
  exigir.
- **Lei de Deméter:** nada de `$this->app->getIdentity()->getParam(...)->...` em layouts. A View entrega ao
  `tmpl` propriedades prontas (`$this->indicadores`). Domain não navega em arrays aninhados de Joomla.
- **Composição sobre herança:** estenda apenas as classes-base do Joomla (`BaseController`, `ListModel`,
  `HtmlView`, `CMSPlugin`). Reuso de comportamento próprio via traits pequenos ou serviços injetados, nunca
  hierarquias próprias com mais de um nível.

### 11.2 Paradigmas

- **Orientação a objetos:** objetos de valor imutáveis com validação no construtor (`Periodo` não aceita fim antes
  do início; `Capacidade` > 0). Entidades com comportamento (`Espaco::taxaOcupacao(Periodo)`).
- **Programação funcional:** cálculos de indicadores como funções puras (entrada → saída, sem I/O, sem
  `time()` oculto: injete `ClockInterface`/data de referência). `array_map`/`array_filter` em vez de loops que
  mutam acumuladores externos.
- **Programação reativa (front):** a interface reage a eventos do DOM e a observadores (`IntersectionObserver`,
  `ResizeObserver`, `matchMedia`), como no site. Estado do JS derivado do DOM/`dataset`; `AbortController` em todo
  `fetch` (uma nova requisição de filtro aborta a anterior; resposta abortada não atualiza a tela).
- **Programação defensiva:** valide tudo que vem de `Input` (`$this->input->getInt()`, `getCmd()`, filtros do
  `Form`), de banco e de JSON. Em JS, verifique se o elemento existe e se a API é suportada antes de usar
  (`if (!('IntersectionObserver' in window)) return;`).
- **Encapsulamento:** propriedades `private readonly` por padrão. Expor só métodos com intenção.
- **Imutabilidade de estado:** objetos de domínio `readonly`. Métodos `with*()` retornam nova instância. Em JS,
  `const` por padrão e sem mutar objetos recebidos.
- **Padrões de projeto:** MVC + Factory (`MVCFactory`), Service Provider/DI Container, Repository/Adapter (Ports),
  Strategy (indicadores e canais), Observer (eventos/plugins do Joomla), Template Method (classes-base do
  Joomla), Decorator (cache em volta do repositório). Padrão novo só quando remover duplicação ou condicional real.

### 11.3 Arquitetura

- **Domain-Driven Design / contextos delimitados:** este repositório é o contexto *Indicadores*, com modelo próprio
  (Ação, Acessos, Indicador) e cadastro próprio. Os contextos do site (*Formulários e Submissões*,
  *Agenda de Eventos*, *Visitas*) **não** são integrados. Se um dia forem, a tradução fica num
  adapter dedicado (anti-corruption layer), sem mudar o domínio.
- **Arquitetura hexagonal em camadas, dentro do componente:**
  `tmpl → View → Controller → Service (aplicação) → Domain ← Infrastructure (adapters)`.
  `Domain/` não importa `Joomla\*`. `Service/` só importa Domain e Ports.
- **Monólito modular:** o Joomla **é** o monólito modular. Cada extensão é um módulo com fronteira
  (manifesto, namespace, ACL, SQL próprios). **Não** crie microsserviços. Um serviço separado só se justifica com
  necessidade comprovada (ex.: processamento pesado) e ADR.
- **Arquitetura orientada a eventos (quando necessário):** use o dispatcher do Joomla, com classes de evento
  tipadas (`AbstractEvent`) nomeadas no passado (ex.: `AcaoCadastrada`, para invalidar um cache de indicadores).
  Os eventos de modelo do Joomla (`onContentAfterSave` etc.) já disparam no save do `AdminModel`.
- **API First / contratos de interface:** antes de implementar, escreva o contrato: interface PHP do Port,
  Form XML do filtro e, se houver API, o recurso JSON:API (campos, tipos, filtros) em `docs/api/`.
- **RESTful:** a API do Joomla é orientada a recursos (`GET /v1/ciccsdashboard/indicadores?filter[periodo]=2026-10`).
  Status: 400 validação, 401/403 auth, 404, 429, 5xx só para falha real.
- **Idempotência:** `GET` nunca altera estado. A importação da planilha é idempotente (chave única `origem`):
  repetir não duplica nem sobrescreve o que foi editado no formulário. Acessos: um registro por mês (`UNIQUE mes`).
- **Versionamento semântico:** `<version>` nos manifestos segue SemVer; `CHANGELOG.md` atualizado; o arquivo de update
  SQL tem o mesmo número da versão.

### 11.4 Testes

- **Ferramentas:** PHPUnit (unitário e integração), Cypress (sistema/E2E, o mesmo que o core do Joomla usa),
  Jest ou `node --test` só se houver JS com lógica relevante.
- **TDD:** regras dos cards (`IndicadoresDeAcoes`) e validações da `Acao` começam pelo teste.
- **BDD:** cenários Dado/Quando/Então em linguagem ubíqua ("Dado uma ação de workshop cadastrada para amanhã,
  Quando abro o painel, Então ela conta em Eventos agendados e seu público ainda não entra em Pessoas atendidas").
- **Unitários:** `Domain/` e `Service/` sem Joomla e sem banco (fakes dos Ports).
- **Integração:** adapters contra MariaDB do docker com fixtures; nunca contra staging/produção.
- **Contrato:** `tests/Contract` fixa a planilha real: importada, ela precisa reproduzir as fórmulas da aba
  LEIA-ME "com ZERO" (671 eventos realizados, 18.320 pessoas atendidas) e caber nas regras do formulário. Se a planilha mudar
  de estrutura, o teste quebra antes da importação.
- **Ponta-a-ponta:** login no admin local → abrir dashboard → filtrar período → conferir KPIs e acessibilidade
  (axe).
- **Cobertura:** ≥ 80% em `Domain/` e `Service/`. Cobertura é indicador, não meta; teste sem asserção é proibido.

### 11.5 Qualidade, processo e documentação

- **Padronização:** PHP no **Joomla Coding Standard** (`joomla/coding-standards`, PSR-12 + regras Joomla) via
  `phpcs`/`php-cs-fixer`. JS no padrão dos scripts do site: IIFE, `'use strict'`, `const`, arrow functions, sem
  dependências, `defer`, comentário de cabeçalho. CSS com BEM `ccd-` e Stylelint.
- **Análise estática:** PHPStan nível ≥ 6 com stubs do Joomla; ESLint; Stylelint. Zero avisos novos.
- **Internacionalização:** toda string visível vem de `Text::_('COM_CICCSDASHBOARD_...')`. pt-BR é obrigatório,
  en-GB é espelho.
- **Acessibilidade:** WCAG 2.1 AA (requisito de site público). Contraste dos tokens verificado, foco
  visível, gráficos com alternativa textual.
- **Refatoração contínua e revisão de código:** commits pequenos; refatoração separada de mudança de
  comportamento; PR com "o quê / por quê / como testei / riscos".
- **Documentação como código:** README, este arquivo, `CHANGELOG.md`, ADRs em `docs/adr/NNNN-*.md` e
  contrato da API em `docs/api/` mudam no mesmo commit do código.
- **Controle de versão:** git com Conventional Commits (`feat:`, `fix:`, `refactor:`, `test:`, `docs:`,
  `chore:`). Nunca commitar `.env`, dumps de banco, zips de `dist/`, `vendor/` ou `node_modules/`.

### 11.6 CI/CD e infraestrutura

- **Integração contínua:** em todo PR, rode phpcs, phpstan, phpunit, eslint, stylelint, build do zip, instalação do zip
  num Joomla limpo em container e Cypress smoke. Falha bloqueia o merge.
- **Entrega contínua:** artefato = `com_ciccsdashboard-<semver>.zip` gerado uma vez pelo CI e promovido
  (staging → produção). Nunca refaça o build para outro ambiente.
- **Implantação contínua:** somente para o staging, e só se o usuário configurar. Produção é por promoção
  manual aprovada.
- **Infraestrutura como código / GitOps:** `docker/` (ambiente local) e qualquer configuração de servidor
  (vhost nginx, PHP-FPM pool, cron do scheduler) versionados no repositório. Nada configurado à mão sem
  registro.
- **Containerização / orquestração:** containers para desenvolvimento e CI (imagem oficial `joomla` com PHP 8.3 +
  `mariadb`). A infraestrutura de produção fica fora deste repositório.
  Orquestrador (Kubernetes) não se aplica hoje (YAGNI).
- **Twelve-Factor:** configuração no `config.xml` do componente e no `configuration.php` do site, nunca em código;
  logs pelo `Log` do Joomla; build separado de release e de execução; paridade dev/prod com mesmas versões de
  PHP, MariaDB e Joomla.
- **Feature flags:** parâmetros booleanos em `config.xml` (`enable_api`, `enable_public_view`), padrão
  desligado, lidos via `ComponentHelper::getParams()`. Remova a flag quando a funcionalidade estabilizar.
- **Canary / Blue-Green:** com um único servidor Joomla, a liberação gradual é feita por flag e por nível de acesso
  (liberar primeiro para um grupo de usuários). Blue-green exige um segundo ambiente e banco replicado. Registre
  em ADR se um dia for necessário.

### 11.7 Segurança e privacidade (DevSecOps)

- **Segurança por design / modelagem de ameaças (STRIDE) antes de cada funcionalidade nova:** quem acessa, que
  dado pessoal aparece, o que acontece se o filtro for manipulado, qual o custo de uma query pesada (DoS).
- **Zero Trust / menor privilégio:** toda requisição é autenticada e autorizada, inclusive chamadas internas e
  da API. Usuário de serviço da API só com leitura. O usuário do banco da aplicação não precisa de
  `DROP`/`GRANT`.
- **Validação de entrada:** `Input` com filtro tipado (`getInt`, `getCmd`, `getString`), Form XML com
  `validate`/`filter`, datas e enums validados no objeto de valor. Rejeite cedo.
- **Sanitização / saída:** escape **tudo** no `tmpl`: `$this->escape()` / `htmlspecialchars(..., ENT_QUOTES,
  'UTF-8')`. Em JS, use `textContent`; `innerHTML` com dado dinâmico é proibido. Atributos SVG com dado do usuário
  também são escapados.
- **Gestão de segredos:** tokens de API, credenciais SMTP e chaves de webhook ficam em parâmetros protegidos ou
  variáveis de ambiente do servidor. Nunca no repositório, em logs, em `Joomla.getOptions()` ou no HTML.
- **Privacidade por design (LGPD):** minimização (agregados), finalidade declarada, integração com o
  componente de Privacidade do Joomla se armazenar dado pessoal,
  retenção definida para snapshots, e nada de dado pessoal em logs.
- **Supply chain:** `composer audit` e `npm audit` no CI. Bibliotecas de terceiros vendorizadas com versão e
  licença registradas. Prefira assets da própria instalação do Joomla (`media/vendor`).

### 11.8 Dados, desempenho e escalabilidade

- **Escalabilidade vertical** é o modelo atual. Ajuste `pm.max_children` e índices
  antes de pensar em mais servidores.
- **Escalabilidade horizontal / balanceamento de carga (quando necessário):** exige sessão compartilhada
  (handler de sessão em banco ou Redis), `media/` e `images/` em storage compartilhado e cache distribuído. O
  código deve ser stateless desde já: nada gravado em disco local fora de `cache/`/`tmp/` do Joomla.
- **Cache:** agregados caros passam pelo cache do Joomla (`CacheControllerFactoryInterface`, grupo
  `com_ciccsdashboard`, TTL em `config.xml`), invalidado por evento de nova submissão. Cache distribuído (Redis
  como handler do Joomla) só com mais de um nó.
- **Processamento assíncrono:** recálculo de snapshots e envio de relatórios rodam como **tarefa do Task
  Scheduler** (`plg_task_ciccsdashboard`), nunca no request do usuário. Recomende cron com `scheduler:run`.
- **Filas / consistência eventual (quando necessário):** o Task Scheduler já é a fila. Fila externa
  (RabbitMQ/Redis) só com volume que justifique. Indicadores podem ser eventualmente consistentes: mostre "atualizado
  em dd/mm hh:mm".
- **Teorema CAP:** dashboard analítico prioriza disponibilidade. Em falha da fonte, exibe o último snapshot com
  aviso, em vez de erro.
- **CQRS (forma leve, permitida):** escrita pelo MVC do Joomla (Model/Table) e leitura do painel por adapters
  próprios (`Infrastructure/Banco`). Tabelas de agregado só se o volume exigir. **Event Sourcing e Saga: não
  adotar** (YAGNI). Não há fluxo de escrita distribuído.

### 11.9 Resiliência

- **Degradação graciosa:** cada card de KPI é independente. Se um indicador falhar, o card mostra "indisponível" e
  o resto do dashboard funciona. Sem JS, a página continua legível (valores impressos pelo servidor).
- **Fail fast:** `script.php` aborta a instalação se faltar PHP ≥ 8.3, Joomla ≥ 6.1 ou a extensão zip do PHP.
  Configuração inválida gera erro claro no admin, nunca valor silenciosamente errado.
- **Tolerância a falhas:** exceções capturadas na borda (Controller/View) e logadas. O usuário vê mensagem
  amigável via `enqueueMessage`, sem stack trace e sem SQL.
- **Circuit breaker / timeouts:** se o dashboard consumir algo externo (webhook, API), use timeout explícito no
  `HttpFactory`, retry com backoff só para operação idempotente, e circuit breaker simples (contador de falhas
  em cache) com fallback para o snapshot.
- **Rate limiting:** endpoints de API e exportações (CSV/PDF) com limite por usuário/IP (`limit_req` no nginx,
  mais um contador no componente). Responda 429.
- **Alta disponibilidade / recuperação de desastres / backups:** o dashboard não cria estado insubstituível
  (snapshots podem ser recalculados). Documente no README o que precisa entrar no backup do site (tabelas
  `#__ciccsdashboard_*`) e teste a restauração. Antes de migração de schema, backup obrigatório (Akeeba ou dump).

### 11.10 Observabilidade

- **Logs estruturados:** `Log::add()` com categoria `com_ciccsdashboard` e contexto (`usuario_id`, `indicador`,
  `periodo`, `duracao_ms`), sem dado pessoal. Ações administrativas também via **Action Logs** do Joomla.
- **Métricas:** tempo de cálculo por indicador, taxa de acerto do cache, falhas por adapter, duração das tarefas
  do scheduler. Exponha no próprio admin (seção "Saúde do dashboard") antes de pensar em Prometheus.
- **Rastreamento distribuído:** não se aplica a um monólito. Propague um `request_id` nos logs para correlacionar
  requisição, tarefa e notificação.
- **Monitoramento contínuo:** health check simples (rota que verifica banco e a última execução da tarefa) e
  alerta se a tarefa de recálculo não rodar no intervalo esperado.

### 11.11 Dependências e dívida técnica

- Runtime usa só o que o Joomla 6 já entrega. Composer/npm são ferramentas de desenvolvimento. Dependência
  nova no zip exige ADR (licença compatível com GPL, manutenção ativa, tamanho).
- Atualizações de dependências em PR próprio, com changelog lido e CI verde.
- Dívida técnica nova vai para `docs/divida-tecnica.md`, com causa e proposta. Pague em incrementos junto de tarefas reais.

---

## 12. Checklist antes de concluir uma tarefa

- [ ] Stack respeitada: PHP 8.3 + Joomla 6 MVC + CSS com tokens `--cc-*` do site + JS vanilla; nada de React/Tailwind/bundler.
- [ ] Cores e tipografia do site (§5.1), composição de referência (vidro, malha, quatro barras) e acessível (contraste, foco, `prefers-reduced-motion`).
- [ ] Formulário, importação e painel usam a mesma `Domain/Acao`; `vendor/bin/phpunit` verde (inclui o contrato com a planilha).
- [ ] Camadas respeitadas: sem query em `tmpl`, sem `Factory::` em Domain/Service, dependências via provider.
- [ ] ACL verificada, token CSRF em ações de escrita, entrada filtrada e saída escapada.
- [ ] Queries com `bind()`/`quoteName()`; migração SQL versionada se o schema mudou.
- [ ] Strings em arquivos de idioma pt-BR/en-GB.
- [ ] Testes adicionados; phpcs, phpstan, phpunit e eslint executados, ou declarado que não foi possível rodar.
- [ ] Nada executado contra staging/produção; nenhum segredo ou dado pessoal em código, log ou commit.
- [ ] Documentação (README, CHANGELOG, ADR, este arquivo) atualizada se arquitetura ou contrato mudaram.
