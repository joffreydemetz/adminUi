<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\AdminUi\Toolbar;

use JDZ\Renderer\Button;

/**
 * A toolbar button: a link classed `btn`, with `data-task` set to its name and
 * a `type` that toData() adds to the data (jizy.admin.js reads both). A
 * divider is a `span` of type `divider`, see AdminToolbar::getToolbarButton().
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class ToolbarButton extends Button
{
    protected string $renderer = 'toolbar.button';
    private string $type = '';

    /**
     * The type starts as the name.
     */
    public function __construct(string $name)
    {
        parent::__construct($name);

        $this->addStyle('btn');
        $this->addDataAttr('task', $this->name);

        if ('' === $this->type) {
            $this->type = $this->name;
        }
    }

    /**
     * The kind of button: its name unless set.
     */
    public function getType(): string
    {
        return $this->type;
    }

    /**
     * The kind of button: 'divider' for a separator, 'selection' for one that
     * acts on the checked rows (AdminControllerTrait). It does not change
     * data-task.
     */
    public function setType(string $type)
    {
        $this->type = $type;
        return $this;
    }

    /**
     * {@inheritDoc}
     *
     * Adds `type` when it is not empty.
     */
    public function toData(): array
    {
        $data = parent::toData();

        if ('' !== $this->type) {
            $data['type'] = $this->type;
        }

        return $data;
    }

    /**
     * {@inheritDoc}
     *
     * A divider `span` skips the checks.
     */
    protected function validate(): void
    {
        // divider strip separators render as <span class="divider"> — no link semantics
        if ('divider' === $this->type && 'span' === $this->tag) {
            return;
        }

        parent::validate();
    }
}
