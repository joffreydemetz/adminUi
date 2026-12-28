<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\AdminUi\Contract;

/**
 * One admin list window : what the filterbar holds, plus where the pager is.
 *
 * The controller builds it from its session filter state, the service unpacks
 * it into whatever scalar arguments its models take — a model never sees a
 * ListState.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
final readonly class ListState
{
    /**
     * @param int                 $limit   rows per page; 0 for all of them (the limit select's "Tous")
     * @param array<string,mixed> $filters the extra filterbar selects, by field name
     */
    public function __construct(
        public int $limit = 25,
        public int $offset = 0,
        public string $search = '',
        public string $orderBy = '',
        public array $filters = [],
    ) {}

    /**
     * From the session filter state (AdminControllerTrait::adminFilterState()):
     * search / orderBy / limit are the known keys, everything else the site
     * allow-listed is an extra filter. A limit that is not a number gives 0, so
     * all rows.
     *
     * @param array<string,mixed> $state
     */
    public static function fromFilters(array $state, int $offset = 0): self
    {
        $filters = $state;
        unset($filters['search'], $filters['orderBy'], $filters['limit']);

        return new self(
            \max(0, (int) ($state['limit'] ?? 25)),
            \max(0, $offset),
            (string) ($state['search'] ?? ''),
            (string) ($state['orderBy'] ?? ''),
            $filters,
        );
    }

    /**
     * An extra filter, cast to the type of its default : `filter('idCat')` gives
     * an int, `filter('kind', '')` a string. The default is also the answer for
     * a filter that is missing, empty or not a single value.
     */
    public function filter(string $name, int|string $default = 0): int|string
    {
        $value = $this->filters[$name] ?? null;
        if (!\is_scalar($value) || '' === $value) {
            return $default;
        }

        return \is_int($default) ? (int) $value : (string) $value;
    }
}
