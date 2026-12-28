<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\AdminUi\Item;

use JDZ\AdminUi\List\Column;
use JDZ\AdminUi\List\Columns;
use JDZ\Renderer\Element;
use JDZ\Renderer\ElementsTrait;

/**
 * ItemTable represents a table within an Item for displaying tabular data (e.g., purchases line items).
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class ItemTable extends Element
{
    use ElementsTrait;

    protected string $renderer = 'item.table';

    private Columns $columns;
    private array $rows = [];

    /**
     * The columns are a Columns named `<name>_columns`. The name is not part of
     * the data.
     */
    public function __construct(string $name)
    {
        $this->name = $name;
        $this->columns = new Columns($name . '_columns');
    }

    /**
     * Add a column to the table, or return the one already under that name: the
     * other arguments are then ignored.
     *
     * @param string $type   the cell type the view switches on, also a CSS class; '' takes the name
     * @param string $title  the header text
     * @param bool   $hidden flagged `hidden` in the column's data
     * @param string $width  a raw CSS width ('60px', '10%'), written as style="width:…"; '' for none
     */
    public function addColumn(string $name, string $type = '', string $title = '', bool $hidden = false, string $width = ''): Column
    {
        return $this->columns->createColumn($name, $type, $title, $hidden, $width);
    }

    /**
     * Get the columns collection
     */
    public function getColumns(): Columns
    {
        return $this->columns;
    }

    /**
     * Add a row to the table.
     *
     * @param array<string,mixed> $data column name => value, handed to the view as is
     */
    public function addRow(array $data): static
    {
        $this->rows[] = $data;
        return $this;
    }

    /**
     * Set all rows at once, replacing those added before.
     *
     * @param array<array<string,mixed>> $rows
     */
    public function setRows(array $rows): static
    {
        $this->rows = $rows;
        return $this;
    }

    /**
     * Get all rows
     */
    public function getRows(): array
    {
        return $this->rows;
    }

    /**
     * {@inheritDoc}
     *
     * Adds `columns` (the data of every column) and `rows` (as given).
     */
    public function toData(): array
    {
        $data = parent::toData();

        $data['columns'] = $this->columns->toData()['columns'];
        $data['rows'] = $this->rows;

        return $data;
    }
}
