/**
 * Painel de indicadores: cada card abre o seu detalhamento (um por vez), as abas do detalhamento
 * trocam de recorte, o menu de promotores de "Eventos realizados" mostra a ficha do promotor escolhido
 * e os números contam a partir de zero na primeira vez que aparecem.
 * Sem JavaScript tudo continua legível: os detalhamentos ficam abertos e os valores já vêm do servidor.
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
(() => {
  'use strict';

  const painel = document.querySelector('[data-ccd-painel]');

  if (!painel) {
    return;
  }

  painel.classList.add('ccd--js');

  const menosMovimento = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Cards ↔ detalhamentos: abrir um fecha o outro; clicar no aberto fecha
  const cards = [...painel.querySelectorAll('[data-ccd-card]')];
  const detalheDe = (card) => document.getElementById(card.getAttribute('aria-controls'));

  const mostrar = (cardAlvo, { rolar }) => {
    const abrir = cardAlvo !== null && cardAlvo.getAttribute('aria-expanded') !== 'true';

    cards.forEach((card) => {
      const aberto = abrir && card === cardAlvo;
      const detalhe = detalheDe(card);

      card.setAttribute('aria-expanded', String(aberto));

      if (detalhe) {
        detalhe.hidden = !aberto;
      }
    });

    if (abrir && rolar) {
      detalheDe(cardAlvo)?.scrollIntoView({ behavior: menosMovimento ? 'auto' : 'smooth', block: 'nearest' });
    }
  };

  cards.forEach((card) => card.addEventListener('click', () => mostrar(card, { rolar: true })));

  // Estado inicial: só o card marcado pelo servidor fica aberto
  cards.forEach((card) => card.setAttribute('aria-expanded', 'false'));
  mostrar(painel.querySelector('[data-ccd-inicial]'), { rolar: false });

  // Abas (padrão WAI-ARIA: setas, Home e End trocam de aba)
  painel.querySelectorAll('[data-ccd-abas]').forEach((grupo) => {
    const abas = [...grupo.querySelectorAll('[role="tab"]')];

    const selecionar = (abaAlvo, focar) => {
      abas.forEach((aba) => {
        const ativa = aba === abaAlvo;
        const conteudo = document.getElementById(aba.getAttribute('aria-controls'));

        aba.setAttribute('aria-selected', String(ativa));
        aba.tabIndex = ativa ? 0 : -1;

        if (conteudo) {
          conteudo.hidden = !ativa;
        }
      });

      if (focar) {
        abaAlvo.focus();
      }
    };

    abas.forEach((aba, indice) => {
      aba.addEventListener('click', () => selecionar(aba, false));
      aba.addEventListener('keydown', (evento) => {
        const destino = {
          ArrowRight: abas[(indice + 1) % abas.length],
          ArrowLeft: abas[(indice - 1 + abas.length) % abas.length],
          Home: abas[0],
          End: abas[abas.length - 1],
        }[evento.key];

        if (destino) {
          evento.preventDefault();
          selecionar(destino, true);
        }
      });
    });

    selecionar(abas.find((aba) => aba.getAttribute('aria-selected') === 'true') || abas[0], false);
  });

  // Menu de promotores (Eventos realizados): escolher mostra a ficha; busca e ordenação filtram a lista
  const semAcento = (texto) => texto.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();

  painel.querySelectorAll('[data-ccd-promotores]').forEach((menu) => {
    const lista = menu.querySelector('ul');
    const itens = [...lista.children];
    const botoes = () => [...lista.querySelectorAll('li:not([hidden]) [data-ccd-promotor]')];
    const busca = menu.querySelector('[data-ccd-promotores-busca]');
    const ordem = menu.querySelector('[data-ccd-promotores-ordem]');
    const vazio = menu.querySelector('[data-ccd-promotores-vazio]');

    const escolher = (botao, focar) => {
      itens.forEach((item) => {
        const outro = item.querySelector('[data-ccd-promotor]');
        const escolhido = outro === botao;
        const ficha = document.getElementById(outro.getAttribute('aria-controls'));

        outro.setAttribute('aria-pressed', String(escolhido));
        outro.tabIndex = escolhido ? 0 : -1;

        if (ficha) {
          ficha.hidden = !escolhido;
        }
      });

      if (focar) {
        botao.focus();
      }
    };

    const ordenar = () => {
      const criterio = ordem?.value || 'eventos';
      const porNome = (a, b) => a.dataset.nome.localeCompare(b.dataset.nome, 'pt-BR');
      const comparar = criterio === 'nome'
        ? porNome
        : (a, b) => Number(b.dataset[criterio]) - Number(a.dataset[criterio]) || porNome(a, b);

      itens.sort(comparar).forEach((item) => lista.appendChild(item));
    };

    const filtrar = () => {
      const termo = semAcento(busca?.value.trim() || '');
      let visiveis = 0;

      itens.forEach((item) => {
        item.hidden = termo !== '' && !semAcento(item.dataset.nome).includes(termo);
        visiveis += item.hidden ? 0 : 1;
      });

      if (vazio) {
        vazio.hidden = visiveis > 0;
      }

      // Se o promotor escolhido saiu da lista, a ficha passa para o primeiro que ficou
      const escolhido = lista.querySelector('li:not([hidden]) [aria-pressed="true"]');

      if (!escolhido && botoes()[0]) {
        escolher(botoes()[0], false);
      }
    };

    itens.forEach((item) => {
      const botao = item.querySelector('[data-ccd-promotor]');

      botao.addEventListener('click', () => escolher(botao, false));
      botao.addEventListener('keydown', (evento) => {
        const visiveis = botoes();
        const indice = visiveis.indexOf(botao);
        const destino = {
          ArrowDown: visiveis[indice + 1],
          ArrowUp: visiveis[indice - 1],
          Home: visiveis[0],
          End: visiveis[visiveis.length - 1],
        }[evento.key];

        if (destino) {
          evento.preventDefault();
          escolher(destino, true);
          destino.scrollIntoView({ block: 'nearest' });
        }
      });
    });

    busca?.addEventListener('input', filtrar);
    ordem?.addEventListener('change', () => {
      ordenar();
      lista.scrollTop = 0;
    });

    escolher(itens[0].querySelector('[data-ccd-promotor]'), false);
  });

  // Filtro de período: trocar o ano já aplica (o botão "Aplicar" fica para quem está sem JS)
  painel.querySelectorAll('[data-ccd-autoenvio]').forEach((campo) => {
    campo.addEventListener('change', () => campo.form?.requestSubmit());
  });

  // Contagem dos números (mesma técnica do counters.js do site)
  const numeros = painel.querySelectorAll('[data-count-to]');

  if (menosMovimento || !numeros.length || !('IntersectionObserver' in window)) {
    return;
  }

  const DURACAO = 1600;
  const formato = new Intl.NumberFormat('pt-BR');

  const contar = (elemento) => {
    const alvo = Number(elemento.dataset.countTo);

    if (!Number.isFinite(alvo)) {
      return;
    }

    const inicio = performance.now();

    const passo = (agora) => {
      const progresso = Math.min((agora - inicio) / DURACAO, 1);

      // Cúbica de saída: arranca rápido e assenta no valor final
      elemento.textContent = formato.format(Math.floor(alvo * (1 - (1 - progresso) ** 3)));

      if (progresso < 1) {
        requestAnimationFrame(passo);
      } else {
        elemento.textContent = formato.format(alvo);
      }
    };

    requestAnimationFrame(passo);
  };

  const observador = new IntersectionObserver((entradas) => {
    entradas.forEach((entrada) => {
      if (entrada.isIntersecting) {
        observador.unobserve(entrada.target);
        contar(entrada.target);
      }
    });
  }, { threshold: 0.4 });

  numeros.forEach((numero) => observador.observe(numero));
})();
