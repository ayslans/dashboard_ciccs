<?php

/**
 * @package     com_ciccsdashboard
 *
 * @copyright   (C) 2026 Cadeia Criativa
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace CadeiaCriativa\Component\Ciccsdashboard\Administrator\Field;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\TextField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\Database\DatabaseInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Campo "promotor": texto livre com sugestões (datalist) dos promotores já cadastrados, dos mais
 * frequentes aos menos. Depois da importação, são as formas canônicas do dicionário de promotores da
 * planilha, o que evita variantes como "Sebrae"/"SEBRAE CE".
 */
class PromotorField extends TextField
{
    /** @var string */
    protected $type = 'Promotor';

    private const LIMITE_SUGESTOES = 200;

    /** @return list<object> */
    protected function getOptions(): array
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $consulta = $db->getQuery(true)
            ->select($db->quoteName('promotor'))
            ->from($db->quoteName('#__ciccsdashboard_acoes'))
            ->where($db->quoteName('state') . ' >= 0')
            ->group($db->quoteName('promotor'))
            ->order('COUNT(*) DESC')
            ->order($db->quoteName('promotor') . ' ASC')
            ->setLimit(self::LIMITE_SUGESTOES);

        try {
            $promotores = $db->setQuery($consulta)->loadColumn() ?: [];
        } catch (\RuntimeException) {
            // Sem sugestões o campo continua funcionando como texto livre
            $promotores = [];
        }

        return array_map(static fn (string $promotor): object => HTMLHelper::_('select.option', $promotor, $promotor), $promotores);
    }
}
