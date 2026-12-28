<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\AdminUi\List;

use JDZ\Renderer\Element;
use JDZ\Renderer\ElementsTrait;
use JDZ\AdminUi\IconPrefix;

/**
 * The icon links of one list row (edit, trash…), filled by the site's
 * buildRow(). Row::toRowData() puts its whole toData() in the row's
 * `triggers`.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Triggers extends Element
{
    use ElementsTrait;

    protected string $renderer = 'children';

    /**
     * {@inheritDoc}
     *
     * Adds `triggers`, the data of every trigger in position order.
     */
    public function toData(): array
    {
        $data = parent::toData();

        $data['triggers'] = $this->renderElements();

        return $data;
    }

    /**
     * Add a trigger, or return the one already under that name: type and icon
     * are then ignored.
     *
     * @param ?string $type the trigger's kind, added as a CSS class; null or '' takes the name
     * @param ?string $icon an icon name ('edit', 'bin') painted through IconPrefix; null for none
     */
    public function getItemTrigger(string $name, ?string $type = null, ?string $icon = null): Trigger
    {
        $trigger = $this->elements[$name] ?? null;
        if ($trigger instanceof Trigger) {
            return $trigger;
        }

        if (!$type) {
            $type = $name;
        }

        $trigger = new Trigger($name);
        $trigger->setType($type);
        if ($icon) {
            $trigger->setIcon(IconPrefix::for($icon));
        }

        $this->addElement($trigger);

        return $trigger;
    }
}
