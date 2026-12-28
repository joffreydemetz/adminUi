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

/**
 * One column of an admin list header. toData() gives its name, type, title
 * and hidden flag, with the type and the name as CSS classes and the width as
 * an inline style.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Column extends Element
{
    protected string $renderer = 'column';

    private string $type;
    private string $title;
    private string $width;
    private bool $hidden;

    /**
     * @param string $type   the cell type the view switches on, also a CSS class
     * @param string $title  the header text
     * @param bool   $hidden flagged `hidden` in the data
     * @param string $width  a raw CSS width ('60px', '10%'), written as style="width:…"; '' for none
     */
    public function __construct(string $name, string $type, string $title, bool $hidden = false, string $width = '')
    {
        $this->name = $name;
        $this->type = $type;
        $this->title = $title;
        $this->hidden = $hidden;
        $this->width = $width;
    }

    /**
     * The cell type, added as a CSS class by toData().
     */
    public function setType(string $type): static
    {
        $this->type = $type;
        return $this;
    }

    /**
     * The header text.
     */
    public function setTitle(string $title): static
    {
        $this->title = $title;
        return $this;
    }

    /**
     * Flag the column `hidden` in its data.
     */
    public function withHidden(bool $hidden = true): static
    {
        $this->hidden = $hidden;
        return $this;
    }

    /**
     * {@inheritDoc}
     *
     * Adds `name`, `type`, `title` and `hidden`, with the type and the name as
     * CSS classes after the column's own.
     */
    public function toData(): array
    {
        // for this rendering only: a type changed later must not leave its old class behind
        $styles = $this->styles;
        $this->addStyles([$this->type, $this->name]);
        $data = parent::toData();
        $this->styles = $styles;

        $data['name'] = $this->name;
        $data['type'] = $this->type;
        $data['title'] = $this->title;
        $data['hidden'] = $this->hidden;

        return $data;
    }

    /**
     * {@inheritDoc}
     *
     * Adds style="width:…" when a width is set.
     */
    public function renderAttrs(): array
    {
        $attrs = parent::renderAttrs();

        if ('' !== $this->width) {
            $attrs['style'] = 'width:' . $this->width;
        }

        return $attrs;
    }
}
