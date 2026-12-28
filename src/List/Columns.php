<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\AdminUi\List;

use JDZ\Renderer\Element;
use JDZ\Renderer\ElementsTrait;

/**
 * The header of an admin list: its columns, in position order. Its toData()
 * is the `listHeaders` the items view paints the table head from, and
 * Row::toRowData() picks one value per column of the same set.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Columns extends Element
{
    use ElementsTrait;

    protected string $renderer = 'columns';

    /**
     * The name identifies the set (the component slug in AdminControllerTrait);
     * it is not part of the data.
     */
    public function __construct(string $name)
    {
        $this->name = $name;
    }

    /**
     * {@inheritDoc}
     *
     * Adds `columns`, the data of every column in position order.
     */
    public function toData(): array
    {
        $data = parent::toData();

        $data['columns'] = $this->renderElements();

        return $data;
    }

    /**
     * Add a column, or return the one already under that name: the other
     * arguments are then ignored.
     *
     * @param string $type   the cell type the view switches on, also a CSS class; '' takes the name
     * @param string $title  the header text
     * @param bool   $hidden flagged `hidden` in the column's data
     * @param string $width  a raw CSS width ('60px', '10%'), written as style="width:…"; '' for none
     */
    public function createColumn(string $name, string $type = '', string $title = '', bool $hidden = false, string $width = ''): Column
    {
        $column = $this->elements[$name] ?? null;
        if ($column instanceof Column) {
            return $column;
        }

        if ('' === $type) {
            $type = $name;
        }

        $column = new Column($name, $type, $title, $hidden, $width);
        $this->addElement($column);

        return $column;
    }
}
