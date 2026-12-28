<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\AdminUi\List;

use JDZ\Utils\Data as jData;

/**
 * One row of an admin list: the item's values in a jdz/data bag (also read and
 * written as properties, `$row->label`), its buttons, its icon triggers and a
 * disabled flag. The site's buildRow() fills one per item, and
 * AdminControllerTrait::list() hands toRowData() to the items view.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Row extends jData implements RowInterface
{
    private ItemActions $buttons;
    private Triggers $triggers;
    private bool $disabled = false;
    private string $disabledMessage = '';

    /**
     * @param array<string,mixed> $data the item's values, by column name
     */
    public function __construct(array $data = [])
    {
        $this->data = $data;
        $this->buttons = new ItemActions();
        $this->triggers = new Triggers();
    }

    /**
     * {@inheritDoc}
     */
    public function getButtons(): ItemActions
    {
        return $this->buttons;
    }

    /**
     * {@inheritDoc}
     */
    public function getTriggers(): Triggers
    {
        return $this->triggers;
    }

    /**
     * {@inheritDoc}
     */
    public function isDisabled(): bool
    {
        return $this->disabled;
    }

    /**
     * {@inheritDoc}
     */
    public function getDisabledMessage(): string
    {
        return $this->disabledMessage;
    }

    /**
     * {@inheritDoc}
     *
     * toRowData() then adds `rowIsDisabled` and `disabledMessage`.
     */
    public function disable(string $message = ''): static
    {
        $this->disabled = true;
        $this->disabledMessage = $message;
        return $this;
    }

    /**
     * `$row->label` reads get('label'): null when missing.
     */
    public function __get(string $name): mixed
    {
        return $this->get($name);
    }

    /**
     * `$row->label = 'x'` writes set('label', 'x').
     */
    public function __set(string $name, mixed $value): void
    {
        $this->set($name, $value);
    }

    /**
     * `isset($row->label)` asks has('label').
     */
    public function __isset(string $name): bool
    {
        return $this->has($name);
    }

    /**
     * The row as the items view reads it: one value per column, taken from the
     * data bag by the column's name ('' when missing); `rowIsDisabled` and
     * `disabledMessage` when the row is disabled; `actions`, the buttons' data;
     * and `triggers`, the whole Triggers data (renderer, attrs and its own
     * `triggers` list). `actions` and `triggers` overwrite a column of the same
     * name, such as the default `triggers` column.
     *
     * @param Columns $columns the list header the values are picked for
     * @return array<string,mixed>
     */
    public function toRowData(Columns $columns): array
    {
        $row = [];

        // Copy column values from the data bag
        foreach ($columns->getElements() as $column) {
            $colName = $column->getName();
            $row[$colName] = $this->get($colName, '');
        }

        // Add row disabled state
        if ($this->isDisabled()) {
            $row['rowIsDisabled'] = true;
            $row['disabledMessage'] = $this->getDisabledMessage();
        }

        // Add actions from ItemActions
        $row['actions'] = $this->getButtons()->toData()['buttons'];

        // Add the whole Triggers data, not only its list as for the actions
        $row['triggers'] = $this->getTriggers()->toData();

        return $row;
    }
}
