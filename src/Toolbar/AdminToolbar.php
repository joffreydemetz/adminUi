<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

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
    public function setTitle(string $title)
    {
        $this->title = $title;
        return $this;
    }

    /**
     * Shown with the title: AdminControllerTrait puts the row count `(12)`
     * there on a list, Nouveau / Modifier on a form.
     */
    public function setSubtitle(string $subtitle)
    {
        $this->subtitle = $subtitle;
        return $this;
    }

    /**
     * {@inheritDoc}
     *
     * Adds `title` and `subtitle`. The dividers left at either end or next to
     * another divider are first removed from the toolbar, for good.
     */
    public function toData(): array
    {
        // Drop dangling dividers — leading, trailing and doubled ones. Dividers
        // are declared around contextual buttons (beforePublish, beforeTrash, ...)
        // that may not have been added. The walk follows the order the buttons
        // were added in, not their position.
        $prevWasDivider = true;
        $lastDividerKey = null;
        foreach ($this->elements as $key => $button) {
            if ('divider' === $button->getType()) {
                if ($prevWasDivider) {
                    $this->removeElement($key);
                    continue;
                }
                $prevWasDivider = true;
                $lastDividerKey = $key;
            } else {
                $prevWasDivider = false;
                $lastDividerKey = null;
            }
        }
        if (null !== $lastDividerKey) {
            $this->removeElement($lastDividerKey);
        }

        $data = parent::toData();

        $data['title'] = $this->title;
        $data['subtitle'] = $this->subtitle;

        return $data;
    }

    /**
     * Add a link button, or return the one already under that name: type and
     * icon are then ignored. A `divider` is a `span` classed `divider` instead
     * of `btn`.
     *
     * @param ?string $type      the kind of button (see ToolbarButton::setType()); null or '' takes the name
     * @param ?string $glyphicon an icon name ('plus', 'bin') painted through IconPrefix; null for none
     */
    public function getToolbarButton(string $name, ?string $type = null, ?string $glyphicon = null): ToolbarButton
    {
        if ($this->hasElement($name)) {
            return $this->getElement($name);
        }

        if (!$type) {
            $type = $name;
        }

        $button = new ToolbarButton($name);
        $button->setTag('a');
        $button->setType($type);

        if ($glyphicon) {
            $button->setIcon(IconPrefix::for($glyphicon));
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
