<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\AdminUi\List;

use JDZ\Renderer\Button;
use JDZ\Renderer\Element;
use JDZ\Renderer\ElementsTrait;
use JDZ\AdminUi\IconPrefix;

/**
 * The buttons of one list row, as opposed to its icon triggers.
 * Row::toRowData() puts their data in the row's `actions`.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class ItemActions extends Element
{
    use ElementsTrait;

    protected string $renderer = 'itemActions';

    /**
     * Add a button: a link with no href, so '#'. Throws when a button of that
     * name exists.
     *
     * @param string $style a variant added as the class `btn-<style>`, without the `btn` class getItemAction() gives; '' for none
     * @param string $icon  an icon name painted through IconPrefix; '' for none
     */
    public function addButton(string $name, string $style = '', string $icon = ''): Button
    {
        $button = new Button($name);

        if ($style) {
            $button->addStyle('btn-' . $style);
        }

        if ($icon) {
            $button->setIcon(IconPrefix::for($icon));
        }

        return $this->addElement($button);
    }

    /**
     * Add a link classed `btn btn-<style>`, or return the one already under that
     * name: the other arguments are then ignored.
     *
     * @param ?string $glyphicon an icon name painted through IconPrefix; null for none
     * @param ?string $text      the link text, not escaped; null or '' for none
     */
    public function getItemAction(string $name, string $href, string $style = 'default', ?string $glyphicon = null, ?string $text = null): Button
    {
        if ($this->hasElement($name)) {
            return $this->getElement($name);
        }

        $button = new Button($name);
        $button->addStyle('btn btn-' . $style);
        $button->setTag('a');
        $button->setHref($href);
        if ($glyphicon) {
            $button->setIcon(IconPrefix::for($glyphicon));
        }
        if ($text) {
            $button->setText($text);
        }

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
