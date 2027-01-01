<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Administrator\Field;

use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Domain\TiposDeAcao;
use CadeiaCriativa\Component\Ciccsdashboard\Administrator\Helper\FormatoHelper;
use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/** Campo "tipoacao": as nove categorias de Tipo de evento da planilha (fonte única: TiposDeAcao). */
class TipoacaoField extends ListField
{
    /** @var string */
    protected $type = 'Tipoacao';

    /** @return list<object> */
    protected function getOptions(): array
    {
        $opcoes = parent::getOptions();

        foreach (TiposDeAcao::TODOS as $tipo) {
            $opcoes[] = HTMLHelper::_('select.option', $tipo, FormatoHelper::tipo($tipo));
        }

        return $opcoes;
    }
}
