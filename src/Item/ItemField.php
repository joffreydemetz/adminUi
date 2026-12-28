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

/**
 * ItemField represents a single field within an ItemSection for read-only detail views.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class ItemField extends Element
{
    protected string $renderer = 'item.field';

    private string $type;
    private string $label;
    private mixed $value;
    private bool $emptyHidden = false;

    /**
     * The field types the item views know. The type is a free string, added as
     * a CSS class by the constructor.
     */
    public const TYPE_TEXT = 'text';
    public const TYPE_BOOL = 'bool';
    public const TYPE_HTML = 'html';
    public const TYPE_URL = 'url';
    public const TYPE_LIST = 'list';
    public const TYPE_JSON = 'json';
    public const TYPE_DATE = 'date';
    public const TYPE_ID = 'id';
    public const TYPE_EMAIL = 'email';
    public const TYPE_PHONE = 'phone';
    public const TYPE_NUMBER = 'number';
    public const TYPE_STRING = 'string';

    /**
     * The type and the name are added as CSS classes.
     *
     * @param string $type  one of the TYPE_* constants
     * @param mixed  $value handed to the view as is
     */
    public function __construct(string $name, string $type, string $label, mixed $value = null)
    {
        $this->name = $name;
        $this->type = $type;
        $this->label = $label;
        $this->value = $value;

        $this->addStyle($type);
        $this->addStyle($name);
    }

    /**
     * The value, handed to the view as is.
     */
    public function setValue(mixed $value): static
    {
        $this->value = $value;
        return $this;
    }

    /**
     * The value as given.
     */
    public function getValue(): mixed
    {
        return $this->value;
    }

    /**
     * The text shown before the value.
     */
    public function setLabel(string $label): static
    {
        $this->label = $label;
        return $this;
    }

    /**
     * The text shown before the value.
     */
    public function getLabel(): string
    {
        return $this->label;
    }

    /**
     * Change the type, in the data and as a CSS class.
     */
    public function setType(string $type): static
    {
        // the name is a class too, and can be the same word as the old type
        $this->removeStyle($this->type);
        $this->addStyles([$type, $this->name]);
        $this->type = $type;
        return $this;
    }

    /**
     * The type in the data.
     */
    public function getType(): string
    {
        return $this->type;
    }

    /**
     * The template name, `item.field`.
     */
    public function getRenderer(): string
    {
        return $this->renderer;
    }

    /**
     * Have toData() add `hidden`, true when the value is empty: null, a blank
     * string or an empty array (false and 0 are shown).
     */
    public function withEmptyHidden(bool $emptyHidden = true): static
    {
        $this->emptyHidden = $emptyHidden;
        return $this;
    }

    /**
     * Whether withEmptyHidden() is on.
     */
    public function isEmptyHidden(): bool
    {
        return $this->emptyHidden;
    }

    /**
     * {@inheritDoc}
     *
     * Adds `name`, `type`, `label` and `value`, and `hidden` when
     * withEmptyHidden() is on.
     */
    public function toData(): array
    {
        $data = parent::toData();

        $data['name'] = $this->name;
        $data['type'] = $this->type;
        $data['label'] = $this->label;
        $data['value'] = $this->value;

        if ($this->emptyHidden) {
            $data['hidden'] = $this->isEmpty();
        }

        return $data;
    }

    /**
     * Check if the field value is empty
     */
    private function isEmpty(): bool
    {
        if ($this->value === null) {
            return true;
        }

        // the explicit list: PHP 8.6 adds \f to what trim() strips by default
        if (is_string($this->value) && trim($this->value, " \n\r\t\v\0\f") === '') {
            return true;
        }

        if (is_array($this->value) && empty($this->value)) {
            return true;
        }

        // anything else is shown, a boolean false included
        return false;
    }
}
