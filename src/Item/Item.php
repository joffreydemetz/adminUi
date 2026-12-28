<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\AdminUi\Item;

use JDZ\Renderer\Element;
use JDZ\Renderer\ElementsTrait;

/**
 * Item represents a read-only detail view for admin previews: titled
 * sections of labelled fields. toData() gives the sections as `sections`.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Item extends Element
{
    use ElementsTrait;

    protected string $renderer = 'item';

    /**
     * The name identifies the view; it is not part of the data.
     */
    public function __construct(string $name)
    {
        $this->name = $name;
    }

    /**
     * The template name, `item`.
     */
    public function getRenderer(): string
    {
        return $this->renderer;
    }

    /**
     * {@inheritDoc}
     *
     * Adds `sections`, the data of every section in position order.
     */
    public function toData(): array
    {
        $data = parent::toData();

        $data['sections'] = $this->renderElements();

        return $data;
    }

    /**
     * Add a section to this item. Throws when a section of that name exists.
     */
    public function addSection(string $name, string $title = ''): ItemSection
    {
        $section = new ItemSection($name, $title);
        $this->addElement($section);
        return $section;
    }

    /**
     * Get a section by name. Throws when there is none.
     */
    public function getSection(string $name): ItemSection
    {
        $section = $this->getElement($name);
        if (!$section instanceof ItemSection) {
            throw new \OutOfBoundsException('Section ' . $name . ' not found');
        }

        return $section;
    }

    /**
     * Check if a section exists
     */
    public function hasSection(string $name): bool
    {
        return $this->hasElement($name);
    }
}
