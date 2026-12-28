<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\AdminUi\Toolbar;

use JDZ\AdminUi\IconPrefix;

/**
 * The toolbar at the top of an admin screen (class `ca-toolbar`): buttons, a
 * title and a subtitle. Its toData() is the `toolbar` both controller traits
 * hand to their views.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class AdminToolbar extends Toolbar
{
    private string $title = '';
    private string $subtitle = '';

    /**
     * The name identifies the toolbar; it is not part of the data.
     */
    public function __construct(string $name)
    {
        parent::__construct($name);

        $this->addStyle('ca-toolbar');
    }

    /**
     * The heading the toolbar shows.
     */
    public function setTitle(string $title): static
    {
        $this->title = $title;
        return $this;
    }

    /**
     * Shown with the title: AdminControllerTrait puts the row count `(12)`
     * there on a list, Nouveau / Modifier on a form.
     */
    public function setSubtitle(string $subtitle): static
    {
        $this->subtitle = $subtitle;
        return $this;
    }

    /**
     * {@inheritDoc}
     *
     * Adds `title` and `subtitle`. The dividers that would show at either end
     * or next to another divider are left out of `buttons`.
     */
    public function toData(): array
    {
        $data = parent::toData();

        // dividers are declared around contextual buttons (beforePublish,
        // beforeTrash...) that may not have been added
        $buttons = [];
        $afterDivider = true;
        foreach ($data['buttons'] as $button) {
            $isDivider = 'divider' === ($button['type'] ?? '');
            if (!$isDivider || !$afterDivider) {
                $buttons[] = $button;
            }
            $afterDivider = $isDivider;
        }
        if ($afterDivider) {
            \array_pop($buttons);
        }

        $data['buttons'] = $buttons;
        $data['title'] = $this->title;
        $data['subtitle'] = $this->subtitle;

        return $data;
    }

    /**
     * Add a link button, or return the one already under that name: type and
     * icon are then ignored. A `divider` is a `span` classed `divider` instead
     * of `btn`.
     *
     * @param ?string $type the kind of button (see ToolbarButton::setType()); null or '' takes the name
     * @param ?string $icon an icon name ('plus', 'bin') painted through IconPrefix; null for none
     */
    public function getToolbarButton(string $name, ?string $type = null, ?string $icon = null): ToolbarButton
    {
        $button = $this->elements[$name] ?? null;
        if ($button instanceof ToolbarButton) {
            return $button;
        }

        if (!$type) {
            $type = $name;
        }

        $button = new ToolbarButton($name);
        $button->setType($type);

        if ($icon) {
            $button->setIcon(IconPrefix::for($icon));
        }

        if ('divider' === $type) {
            $button->removeStyle('btn');
            $button->addStyle('divider');
            $button->setTag('span');
        }

        $this->addElement($button);

        return $button;
    }
}
