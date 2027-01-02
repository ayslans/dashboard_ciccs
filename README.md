<a id="readme-top"></a>

<!-- PROJECT SHIELDS -->
[![Contribuidores][contributors-shield]][contributors-url]
[![Forks][forks-shield]][forks-url]
[![Estrelas][stars-shield]][stars-url]
[![Issues][issues-shield]][issues-url]
[![Licença][license-shield]][license-url]
[![LinkedIn][linkedin-shield]][linkedin-url]

<br />
<div align="center">
  <a href="https://cadeiacriativa.sobral.ce.gov.br/">
    <img src="images/logo.svg" alt="Cadeia Criativa" width="220">
  </a>

<h3 align="center">Painel CICCS</h3>

  <p align="center">
    Indicadores da Cadeia Criativa, hub de inovação de Sobral (CE), em um componente Joomla.
    <br />
    <a href="CLAUDE.md"><strong>Ver a documentação técnica »</strong></a>
    <br />
    <br />
    <a href="https://github.com/ayslans/dashboard_ciccs/issues/new">Relatar um problema</a>
    &middot;
    <a href="https://github.com/ayslans/dashboard_ciccs/issues/new">Sugerir uma melhoria</a>
  </p>
</div>

<details>
  <summary>Sumário</summary>
  <ol>
    <li>
      <a href="#sobre-o-projeto">Sobre o projeto</a>
      <ul>
        <li><a href="#tecnologias">Tecnologias</a></li>
      </ul>
    </li>
    <li>
      <a href="#primeiros-passos">Primeiros passos</a>
      <ul>
        <li><a href="#pré-requisitos">Pré-requisitos</a></li>
        <li><a href="#instalação">Instalação</a></li>
        <li><a href="#testes-e-pacote">Testes e pacote</a></li>
      </ul>
    </li>
    <li><a href="#uso">Uso</a></li>
    <li><a href="#próximos-passos">Próximos passos</a></li>
    <li><a href="#como-contribuir">Como contribuir</a></li>
    <li><a href="#licença">Licença</a></li>
    <li><a href="#contato">Contato</a></li>
    <li><a href="#agradecimentos">Agradecimentos</a></li>
  </ol>
</details>

## Sobre o projeto

![Tela do Painel CICCS com os quatro indicadores][product-screenshot]

O Painel CICCS reúne, em uma só tela do administrador do Joomla, os resultados da Cadeia Criativa. A equipe
cadastra as ações do hub e o painel calcula os indicadores.

| Indicador | O que mostra |
|---|---|
| **Eventos agendados** | Ações com data de hoje em diante |
| **Eventos realizados** | Ações com data já passada, com detalhes por promotor |
| **Pessoas atendidas** | Público das ações realizadas |
| **Acessos ao site** | Soma dos acessos mensais cadastrados |

O histórico entra pela importação de uma planilha padronizada, com 671 ações e 18.320 pessoas atendidas. A
importação pode ser repetida sem duplicar registros.

O código separa as regras de negócio do Joomla:

```
Telas (View, Controller) → Service → Domain ← Infrastructure (banco e planilha)
```

<p align="right">(<a href="#readme-top">voltar ao topo</a>)</p>

### Tecnologias

* [![Joomla][Joomla]][Joomla-url]
* [![PHP][PHP]][PHP-url]
* [![MariaDB][MariaDB]][MariaDB-url]
* [![JavaScript][JavaScript]][JavaScript-url]
* [![Docker][Docker]][Docker-url]

<p align="right">(<a href="#readme-top">voltar ao topo</a>)</p>

## Primeiros passos

O ambiente local roda inteiro em contêineres, sem PHP nem Composer na máquina.

### Pré-requisitos

* Git
* Docker com Docker Compose (no Windows, dentro da WSL)

### Instalação

1. Clone o repositório
   ```sh
   git clone https://github.com/ayslans/dashboard_ciccs.git
   cd dashboard_ciccs
   ```
2. Crie o arquivo de ambiente e troque as senhas
   ```sh
   cp docker/.env.example docker/.env
   ```
3. Suba o Joomla e o banco de dados
   ```sh
   docker compose -f docker/docker-compose.yml --env-file docker/.env up -d
   ```
4. Gere o pacote e instale o componente
   ```sh
   bash docker/instalar.sh
   ```
5. Acesse `http://localhost:8080/administrator/index.php?option=com_ciccsdashboard` com o usuário definido em
   `docker/.env`

### Testes e pacote

```sh
docker run --rm -v "$PWD":/app -w /app composer:2 composer install
docker run --rm -v "$PWD":/app -w /app --entrypoint php joomla:6.1.4-php8.3-apache vendor/bin/phpunit --testdox
docker run --rm -v "$PWD":/app -w /app --entrypoint php joomla:6.1.4-php8.3-apache build/build.php
```

O pacote instalável sai em `dist/com_ciccsdashboard-<versão>.zip`.

> [!IMPORTANT]
> Ao instalar em um site com nginx, bloqueie o acesso HTTP a
> `/administrator/components/com_ciccsdashboard/data/`. Desinstalar o componente apaga o cadastro: faça backup antes.

<p align="right">(<a href="#readme-top">voltar ao topo</a>)</p>

## Uso

No administrador do Joomla, abra **Componentes → Painel CICCS**.

| Tela | Para quê |
|---|---|
| **Painel** | Explorar os quatro indicadores, com filtros por período e por promotor |
| **Ações** | Cadastrar eventos e importar o histórico em **Importar planilha** |
| **Acessos ao site** | Registrar o total de acessos de cada mês |

**Eventos realizados**, com a ficha de cada promotor:

![Detalhamento de eventos realizados por promotor](images/eventos-realizados.png)

**Ações**, com busca, filtros e importação do histórico:

![Lista de ações cadastradas](images/acoes.png)

**Nova ação**, com orientação em cada campo:

![Formulário de nova ação](images/nova-acao.png)

Para atualizar o histórico, substitua o arquivo em `data/`, rode os testes, instale o novo pacote e clique em
**Importar planilha**. Só as linhas novas entram.

_Regras dos indicadores, arquitetura e convenções estão no [CLAUDE.md](CLAUDE.md)._

<p align="right">(<a href="#readme-top">voltar ao topo</a>)</p>

## Próximos passos

- [x] Integração contínua com os testes em cada pull request
- [ ] Análise estática e padronização de código (PHPStan e PHPCS)
- [ ] Testes de ponta a ponta das telas

Acompanhe as propostas nas [issues abertas](https://github.com/ayslans/dashboard_ciccs/issues).

<p align="right">(<a href="#readme-top">voltar ao topo</a>)</p>

## Como contribuir

A `main` é protegida: toda mudança entra por pull request.

1. Faça um fork do projeto
2. Crie sua branch (`git checkout -b feat/minha-melhoria`)
3. Registre as mudanças com Conventional Commits (`git commit -m 'feat: minha melhoria'`)
4. Envie a branch (`git push origin feat/minha-melhoria`)
5. Abra um pull request com o que mudou, por quê e como foi verificado

O Dependabot propõe atualizações semanais de pacotes, imagens e actions. O PR-Agent comenta a revisão nos pull
requests quando o secret `OPENAI_KEY` está cadastrado; quem tem acesso ao repositório pode pedir outra com o
comentário `/review`.

<p align="right">(<a href="#readme-top">voltar ao topo</a>)</p>

## Licença

Distribuído sob a GPL-2.0-or-later. Consulte [`LICENSE.txt`](LICENSE.txt).

<p align="right">(<a href="#readme-top">voltar ao topo</a>)</p>

## Contato

Ayslan Regino: [LinkedIn](https://www.linkedin.com/in/ayslanregino/) · [GitHub](https://github.com/ayslans)

Projeto: [github.com/ayslans/dashboard_ciccs](https://github.com/ayslans/dashboard_ciccs)

<p align="right">(<a href="#readme-top">voltar ao topo</a>)</p>

## Agradecimentos

* [Cadeia Criativa](https://cadeiacriativa.sobral.ce.gov.br/), titular da marca e do logo, que não fazem parte da licença do código
* [Joomla](https://www.joomla.org)
* [Best-README-Template](https://github.com/othneildrew/Best-README-Template)

<p align="right">(<a href="#readme-top">voltar ao topo</a>)</p>

<!-- MARKDOWN LINKS & IMAGES -->
[contributors-shield]: https://img.shields.io/github/contributors/ayslans/dashboard_ciccs.svg?style=for-the-badge&label=contribuidores
[contributors-url]: https://github.com/ayslans/dashboard_ciccs/graphs/contributors
[forks-shield]: https://img.shields.io/github/forks/ayslans/dashboard_ciccs.svg?style=for-the-badge
[forks-url]: https://github.com/ayslans/dashboard_ciccs/network/members
[stars-shield]: https://img.shields.io/github/stars/ayslans/dashboard_ciccs.svg?style=for-the-badge&label=estrelas
[stars-url]: https://github.com/ayslans/dashboard_ciccs/stargazers
[issues-shield]: https://img.shields.io/github/issues/ayslans/dashboard_ciccs.svg?style=for-the-badge
[issues-url]: https://github.com/ayslans/dashboard_ciccs/issues
[license-shield]: https://img.shields.io/badge/licen%C3%A7a-GPL--2.0--or--later-0a5573?style=for-the-badge
[license-url]: LICENSE.txt
[linkedin-shield]: https://img.shields.io/badge/LinkedIn-0A66C2?style=for-the-badge
[linkedin-url]: https://www.linkedin.com/in/ayslanregino/
[product-screenshot]: images/painel.png
[Joomla]: https://img.shields.io/badge/Joomla_6.1-1A3867?style=for-the-badge&logo=joomla&logoColor=white
[Joomla-url]: https://www.joomla.org
[PHP]: https://img.shields.io/badge/PHP_8.3-777BB4?style=for-the-badge&logo=php&logoColor=white
[PHP-url]: https://www.php.net
[MariaDB]: https://img.shields.io/badge/MariaDB-003545?style=for-the-badge&logo=mariadb&logoColor=white
[MariaDB-url]: https://mariadb.org
[JavaScript]: https://img.shields.io/badge/JavaScript-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black
[JavaScript-url]: https://developer.mozilla.org/docs/Web/JavaScript
[Docker]: https://img.shields.io/badge/Docker-2496ED?style=for-the-badge&logo=docker&logoColor=white
[Docker-url]: https://www.docker.com
