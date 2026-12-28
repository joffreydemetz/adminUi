<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\AdminUi\List;

use JDZ\Renderer\Button;

/**
 * One icon link of a list row: a link Button whose type is added as a CSS
 * class. Built by Triggers::getItemTrigger().
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Trigger extends Button
{
    private string $type = '';

    /**
     * The trigger's kind, added as a CSS class by toData().
     */
    public function setType(string $type): static
    {
        $this->type = $type;
        return $this;
    }

    /**
     * {@inheritDoc}
     *
     * The type is a CSS class after the trigger's own.
     */
    public function toData(): array
    {
        // for this rendering only: a type changed later must not leave its old class behind
        $styles = $this->styles;
        $this->addStyles([$this->type]);
        $data = parent::toData();
        $this->styles = $styles;

        return $data;
    }
}
