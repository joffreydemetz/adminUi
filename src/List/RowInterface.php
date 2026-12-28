<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\AdminUi\List;

use JDZ\Utils\DataInterface;

/**
 * One row of an admin list: a data bag with its buttons, its icon triggers and
 * a disabled state, turned by toRowData() into what the items view reads.
 * Row is the implementation.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
interface RowInterface extends DataInterface
{
    /** The row's buttons, `actions` in toRowData(). */
    public function getButtons(): ItemActions;

    /** The row's icon links, `triggers` in toRowData(). */
    public function getTriggers(): Triggers;

    /** Whether disable() was called. */
    public function isDisabled(): bool;

    /** The message given to disable(), '' when none. */
    public function getDisabledMessage(): string;

    /** Flag the row disabled, with the message the view shows for it. */
    public function disable(string $message = ''): static;

    /**
     * Convert the row to an array suitable for list view rendering
     */
    public function toRowData(Columns $columns): array;
}
