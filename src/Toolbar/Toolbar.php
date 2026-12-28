<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\AdminUi\Toolbar;

use JDZ\Renderer\Contract\ElementableInterface;
use JDZ\Renderer\Element;
use JDZ\Renderer\ElementsTrait;

/**
 * A row of buttons, in position order; toData() adds them as `buttons`.
 * AdminToolbar is the one the admin screens use.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Toolbar extends Element implements ElementableInterface
{
    use ElementsTrait;

    protected string $renderer = 'toolbar';

    /**
     * The name identifies the toolbar; it is not part of the data.
     */
    public function __construct(string $name)
    {
        $this->name = $name;
    }

    /**
     * Add a button, its data-task and its type set to its name. Throws when a
     * button of that name exists.
     */
    public function addButton(string $name): ToolbarButton
    {
        $button = new ToolbarButton($name);
        $this->addElement($button);

        return $button;
    }

    /**
     * {@inheritDoc}
     *
     * Adds `buttons`, the data of every button in position order.
     */
    public function toData(): array
    {
        $data = parent::toData();

        $data['buttons'] = $this->renderElements();

        return $data;
    }
}
