<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\AdminUi\ValueObject;

/**
 * Filterbar represents the filter bar configuration for list views.
 * AdminControllerTrait::buildFilterbar() reads it out of a FiltersForm and hands
 * toArray(), plus `filterActive`, to the list view as `filterbar`.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Filterbar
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
    public static function fromFormData(array $formToData): static
    {
        $data = $formToData['fieldsets']['filters']['fields'] ?? [];

        $filters = [];
        foreach ($data as $field) {
            $filters[] = $field;
        }

        return new static(
            $formToData['attrs'] ?? [],
            $formToData['fields'] ?? [],
            $formToData['fieldsets']['searchbox']['fields']['search'] ?? null,
            $formToData['fieldsets']['sorting']['fields']['limit'] ?? null,
            $formToData['fieldsets']['sorting']['fields']['orderBy'] ?? null,
            $filters,
        );
    }

    /**
     * Create a Filterbar from the current framework format
     *
     * @deprecated since 2.4.0, removed in 3.0.0: build the bar with fromFormData() from a FiltersForm
     */
    public static function fromLegacyArray(array $legacyData): static
    {
        return new static(
            $legacyData['attrs'] ?? [],
            $legacyData['hidden'] ?? [],
            $legacyData['searchbox'] ?? null,
            $legacyData['limit'] ?? null,
            $legacyData['orderby'] ?? null,
            $legacyData['filters'] ?? [],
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
    public function withAttrs(array $attrs): static
    {
        $new = clone $this;
        $new->attrs = $attrs;
        return $new;
    }

    /**
     * A copy with these hidden fields
     */
    public function withHidden(array $hidden): static
    {
        $new = clone $this;
        $new->hidden = $hidden;
        return $new;
    }

    /**
     * A copy with this searchbox
     */
    public function withSearchbox(?array $searchbox): static
    {
        $new = clone $this;
        $new->searchbox = $searchbox;
        return $new;
    }

    /**
     * A copy with this limit field
     */
    public function withLimit(?array $limit): static
    {
        $new = clone $this;
        $new->limit = $limit;
        return $new;
    }

    /**
     * A copy with this orderby field
     */
    public function withOrderBy(?array $orderby): static
    {
        $new = clone $this;
        $new->orderby = $orderby;
        return $new;
    }

    /**
     * A copy with these filters
     */
    public function withFilters(array $filters): static
    {
        $new = clone $this;
        $new->filters = $filters;
        return $new;
    }

    /**
     * A copy with one more filter
     */
    public function withAddedFilter(array $filter): static
    {
        $new = clone $this;
        $new->filters[] = $filter;
        return $new;
    }
}
