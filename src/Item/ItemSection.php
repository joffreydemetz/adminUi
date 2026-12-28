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
 * ItemSection represents a titled section within an Item (read-only detail view).
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class ItemSection extends Element
{
    use ElementsTrait;

    protected string $renderer = 'item.section';

    /**
     * @param string $title the heading shown above the fields; '' for none
     */
    public function __construct(string $name, private string $title = '')
    {
        $this->name = $name;
    }

    /**
     * The heading shown above the fields.
     */
    public function setTitle(string $title): static
    {
        $this->title = $title;
        return $this;
    }

    /**
     * The heading, '' when none.
     */
    public function getTitle(): string
    {
        return $this->title;
    }

    /**
     * The template name, `item.section`.
     */
    public function getRenderer(): string
    {
        return $this->renderer;
    }

    /**
     * {@inheritDoc}
     *
     * Adds `title` and `fields`, the data of every field in position order.
     */
    public function toData(): array
    {
        $data = parent::toData();

        $data['title'] = $this->title;
        $data['fields'] = $this->renderElements();

        return $data;
    }

    /**
     * Add a field to this section. Throws when a field of that name exists.
     *
     * @param string $type one of the ItemField::TYPE_* the views know
     */
    public function addField(string $name, string $type, string $label, mixed $value = null): ItemField
    {
        $field = new ItemField($name, $type, $label, $value);
        $this->addElement($field);
        return $field;
    }

    /**
     * Get a field by name. Throws when there is none.
     */
    public function getField(string $name): ItemField
    {
        $field = $this->getElement($name);
        if (!$field instanceof ItemField) {
            throw new \OutOfBoundsException('Field ' . $name . ' not found');
        }

        return $field;
    }

    /**
     * Check if a field exists
     */
    public function hasField(string $name): bool
    {
        return $this->hasElement($name);
    }
}
