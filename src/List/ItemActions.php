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
     * @param string $style a variant ('primary'), classed `btn btn-<style>`; '' for no class at all
     * @param string $icon  an icon name painted through IconPrefix; '' for none
     */
    public function addButton(string $name, string $style = '', string $icon = ''): Button
    {
        $button = new Button($name);

        if ($style) {
            $button->addStyles(['btn', 'btn-' . $style]);
        }

        if ($icon) {
            $button->setIcon(IconPrefix::for($icon));
        }

        $this->addElement($button);

        return $button;
    }

    /**
     * Add a link classed `btn btn-<style>`, or return the one already under that
     * name: the other arguments are then ignored.
     *
     * @param ?string $icon an icon name painted through IconPrefix; null for none
     * @param ?string $text the link text, plain; null or '' for none
     */
    public function getItemAction(string $name, string $href, string $style = 'default', ?string $icon = null, ?string $text = null): Button
    {
        $button = $this->elements[$name] ?? null;
        if ($button instanceof Button) {
            return $button;
        }

        $button = new Button($name);
        $button->addStyles('btn btn-' . $style);
        $button->setHref($href);
        if ($icon) {
            $button->setIcon(IconPrefix::for($icon));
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
