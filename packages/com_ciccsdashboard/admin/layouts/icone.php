<?php

/**
 * Ícones de traço (24px, stroke 2), desenhados para o painel. Decorativos: o rótulo do card dá o sentido.
 *
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/** @var array{nome: string} $displayData */
$desenhos = [
    // Calendário com relógio: eventos com data marcada
    'agenda' => '<rect x="3" y="5" width="14" height="14" rx="2"/><path d="M3 9h14M7 3v4M13 3v4"/>'
        . '<circle cx="17.5" cy="17.5" r="4.5" fill="#fff"/><path d="M17.5 15.5v2l1.5 1"/>',
    // Calendário com visto: eventos que já aconteceram
    'concluido' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/><path d="m8.5 15 2.5 2.5 5-5"/>',
    // Duas pessoas: público atendido
    'pessoas' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.6-3.6 3.2-5.5 6.5-5.5s5.9 1.9 6.5 5.5"/>'
        . '<path d="M15.5 4.8a3.5 3.5 0 0 1 0 6.4M18 14.8c1.8.7 3.1 2.4 3.5 5.2"/>',
    // Globo com cursor: acessos ao site
    'acessos' => '<circle cx="11" cy="11" r="8"/><path d="M3 11h16M11 3c2.2 2.3 3.2 5 3.2 8M11 3c-2.2 2.3-3.2 5-3.2 8s1 5.7 3.2 8"/>'
        . '<path d="m15 15 6 2-2.6 1.4L17 21z" fill="#fff"/>',
];
$desenho = $desenhos[$displayData['nome']] ?? $desenhos['concluido'];
?>
<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2"
	stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><?php echo $desenho; ?></svg>
