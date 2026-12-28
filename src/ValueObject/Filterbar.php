<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\AdminUi\ValueObject;

/**
 * Filterbar represents the filter bar configuration for list views.
 * AdminControllerTrait::buildFilterbar() reads it out of a FiltersForm and hands
 * toArray(), plus `filterActive`, to the list view as `filterbar`.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
final readonly class Filterbar
{
    /**
     * @param array      $attrs     the form's attributes (action, class)
     * @param array      $hidden    the data of the fields outside the fieldsets (component, listUrl, _csrf)
     * @param array|null $searchbox the search field's data, null when there is none
     * @param array|null $limit     the limit select's data
     * @param array|null $orderby   the orderBy field's data
     * @param array      $filters   the data of each extra select
     */
    public function __construct(
        public array $attrs = [],
        public array $hidden = [],
        public ?array $searchbox = null,
        public ?array $limit = null,
        public ?array $orderby = null,
        public array $filters = [],
    ) {}

    /**
     * Create a Filterbar from form data array: a FiltersForm's toData(). Its
     * `orderby` stays null, as a FiltersForm has no orderBy field.
     */
    public static function fromFormData(array $formToData): self
    {
        return new self(
            $formToData['attrs'] ?? [],
            $formToData['fields'] ?? [],
            $formToData['fieldsets']['searchbox']['fields']['search'] ?? null,
            $formToData['fieldsets']['sorting']['fields']['limit'] ?? null,
            $formToData['fieldsets']['sorting']['fields']['orderBy'] ?? null,
            \array_values($formToData['fieldsets']['filters']['fields'] ?? []),
        );
    }

    /**
     * Convert to array for view data
     */
    public function toArray(): array
    {
        return [
            'attrs' => $this->attrs,
            'hidden' => $this->hidden,
            'searchbox' => $this->searchbox,
            'limit' => $this->limit,
            'orderby' => $this->orderby,
            'filters' => $this->filters,
        ];
    }

    /**
     * A copy with these attributes
     */
    public function withAttrs(array $attrs): self
    {
        return clone($this, ['attrs' => $attrs]);
    }

    /**
     * A copy with these hidden fields
     */
    public function withHidden(array $hidden): self
    {
        return clone($this, ['hidden' => $hidden]);
    }

    /**
     * A copy with this searchbox
     */
    public function withSearchbox(?array $searchbox): self
    {
        return clone($this, ['searchbox' => $searchbox]);
    }

    /**
     * A copy with this limit field
     */
    public function withLimit(?array $limit): self
    {
        return clone($this, ['limit' => $limit]);
    }

    /**
     * A copy with this orderby field
     */
    public function withOrderBy(?array $orderby): self
    {
        return clone($this, ['orderby' => $orderby]);
    }

    /**
     * A copy with these filters
     */
    public function withFilters(array $filters): self
    {
        return clone($this, ['filters' => $filters]);
    }

    /**
     * A copy with one more filter
     */
    public function withAddedFilter(array $filter): self
    {
        return $this->withFilters([...$this->filters, $filter]);
    }
}
