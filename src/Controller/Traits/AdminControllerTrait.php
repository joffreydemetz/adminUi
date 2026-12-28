<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\AdminUi\Controller\Traits;

use JDZ\AdminUi\Contract\AdminServiceInterface;
use JDZ\AdminUi\Contract\ListState;
use JDZ\AdminUi\Form\FiltersForm;
use JDZ\AdminUi\Form\FormView;
use JDZ\AdminUi\List\Columns;
use JDZ\AdminUi\List\Row;
use JDZ\AdminUi\Toolbar\AdminToolbar;
use JDZ\AdminUi\ValueObject\Filterbar;
use JDZ\Form\Form;
use JDZ\Form\FormData;
use JDZ\Renderer\Pager;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * One entity admin, as one shared implementation.
 *
 * The /admin plumbing on the callisto admin contract : framework task URLs
 * ({component}/list|add|edit|save|apply|publish|unpublish|trash|cancel +
 * json publish/unpublish/changeorder/setFilters/resetFilters), adminUi value
 * objects for the toolbar/columns/rows/filterbar, and the `items` / `item`
 * views (adminViewName()) rendered by the site's admin renderer.
 *
 * A consuming controller is its component slug, its title, its service, and how
 * a row and a form look — nothing else :
 *
 * ```php
 * final class FormationsController extends AdminController
 * {
 *   protected function component(): string { return 'formations'; }
 *   protected function title(): string { return 'Formations'; }
 *   protected function service(): AdminServiceInterface { return $this->service; }
 *   protected function buildRow(object $item, bool $orderValid): Row { … }
 *   protected function buildForm(?object $item, array $input = []): Form { … }
 * }
 * ```
 *
 * The site binds the trait to its own chrome once, in an abstract
 * `AdminController` carrying the six `admin*` hooks below — the same shape
 * MediasControllerTrait uses for its `mediaRender*` / `mediaState*` pair.
 *
 * ## The JS contract, which must not drift
 *
 * `jizy.admin.js` rewrites the toolbar hrefs with `?id=1,2,3` and, for a
 * button marked `data-method="post"` (publish / unpublish / trash), POSTs that
 * selection as `id` with the `_csrf` token — the tasks read the body only, so a
 * followed link changes nothing. It posts the
 * filterbar to `json/{component}/setFilters/`, expects `{success:true}` off
 * changeorder, and reads the list vData keys `ordervalid / orderDir /
 * listHeaders / items / pagination / filterbar.filterActive`. A failed save is
 * a 422 re-render of the posted values, never a redirect.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
trait AdminControllerTrait
{
    // -------------------------------------------------------- per component --

    /** The component slug (formations|photos) — drives routes + body classes. */
    abstract protected function component(): string;

    /** Human list title (toolbar h2). */
    abstract protected function title(): string;

    /** Everything this admin knows how to read and write. */
    abstract protected function service(): AdminServiceInterface;

    /** Turn an entity into an adminUi Row (label/triggers filled). */
    abstract protected function buildRow(object $item, bool $orderValid): Row;

    /** The entity admin form, values filled for $item (null = blank). */
    abstract protected function buildForm(?object $item, array $input = []): Form;

    // ------------------------------------------------------------- per site --

    /** Render one admin view through the site chrome. */
    abstract protected function adminRender(ResponseInterface $response, string $view, array $vData, string $component, string $task): ResponseInterface;

    /** Queue a message for the next page; $type is 'success' or 'error'. */
    abstract protected function adminFlash(string $message, string $type = 'success'): void;

    /** The token the admin forms must post back. */
    abstract protected function adminCsrfToken(): string;

    /** @return array{search:string, orderBy:string, limit:int} the session filter state, plus one key per filterOptions() name */
    abstract protected function adminFilterState(string $component): array;

    /**
     * Store the posted filter[...] values in the session. `search` arrives as a
     * string, `limit` as a count of rows and `orderBy` as a string, or not at all
     * when the posted value had the wrong shape; the other keys hold one value:
     * keeping only the known ones, and their valid values, is the site's.
     */
    abstract protected function adminFiltersSet(string $component, array $filter): void;

    /** Forget the component's filter state: the next list starts from the defaults. */
    abstract protected function adminFiltersReset(string $component): void;

    // ---------------------------------------------------------------- tasks --

    /**
     * GET {component}/list/?page= — one page of rows under the session filter
     * state. A page out of range is clamped to the first or the last.
     */
    public function list(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $component = $this->component();
        // a session stored with a value of the wrong shape lists on that key's default
        $state = $this->adminFilterValues($this->adminFilterState($component)) + ['search' => '', 'orderBy' => '', 'limit' => 25];
        $limit = $state['limit'];

        $total = $this->service()->count(ListState::fromFilters($state));
        $pages = $limit > 0 ? \max(1, (int) \ceil($total / $limit)) : 1;
        $page = \max(1, \min($pages, $this->adminNumber($request->getQueryParams()['page'] ?? 1)));
        $offset = $limit > 0 ? ($page - 1) * $limit : 0;

        $orderValid = $this->orderingValid($state);

        $columns = $this->buildColumns($state);
        $items = [];
        foreach ($this->service()->list(ListState::fromFilters($state, $offset)) as $item) {
            $items[] = (object) $this->buildRow($item, $orderValid)->toRowData($columns);
        }

        $vData = [
            'component' => $component,
            'toolbar' => $this->buildToolbar($total)->toData(),
            'showFilterbar' => $this->showFilterbar(),
            'filterbar' => $this->buildFilterbar($state, $orderValid),
            'exporters' => null,
            'exportFilters' => null,
            'importers' => null,
            'back2parent' => null,
            'groupBy' => null,
            'ordervalid' => $orderValid,
            'orderDir' => \str_ends_with($state['orderBy'], 'DESC') ? 'DESC' : 'ASC',
            'total' => $total,
            'listHeaders' => $columns->toData(),
            'items' => $items,
            'pagination' => $this->buildPagination($pages, $page),
        ];

        return $this->adminRender($response, $this->adminViewName('items'), $vData, $component, 'list');
    }

    /** GET {component}/add/ — the blank form. */
    public function add(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->renderItem($response, $this->buildForm(null), null);
    }

    /** GET {component}/edit/?id= — the form of one row; an unknown id flashes notFound and redirects to the list. */
    public function edit(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $id = $this->adminNumber($request->getQueryParams()['id'] ?? 0);
        $item = $id > 0 ? $this->service()->find($id) : null;
        if (!$item) {
            $this->adminFlash($this->adminText('notFound'), 'error');

            return $this->redirect($response, $this->listUrl());
        }

        return $this->renderItem($response, $this->buildForm($item), $id);
    }

    /** POST {component}/save/ — save, then back to the list. */
    public function save(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->handleSave($request, $response, false);
    }

    /** POST {component}/apply/ — save, then back to the row's form. */
    public function apply(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->handleSave($request, $response, true);
    }

    /** {component}/cancel/ — back to the list, nothing saved. */
    public function cancel(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->redirect($response, $this->listUrl());
    }

    /** POST {component}/publish/ — publish the `id` selection, then back to the list. */
    public function publish(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->togglePublished($request, $response, 1, $this->adminText('selectionPublished'));
    }

    /** POST {component}/unpublish/ — unpublish the `id` selection, then back to the list. */
    public function unpublish(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->togglePublished($request, $response, 0, $this->adminText('selectionUnpublished'));
    }

    /** POST {component}/trash/ — delete the `id` selection, then back to the list. */
    public function trash(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $ids = $this->idsFromBody($request);
        if ($ids) {
            $this->service()->delete($ids);
            $this->adminFlash($this->adminText(\count($ids) > 1 ? 'deletedMany' : 'deleted'));
        }

        return $this->redirect($response, $this->listUrl());
    }

    /** POST /admin/json/{c}/publish/ — the Publié picto on a list row. */
    public function jsonPublish(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->jsonSetPublished($request, $response, 1);
    }

    /** POST /admin/json/{c}/unpublish/ — same picto, the other way. */
    public function jsonUnpublish(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->jsonSetPublished($request, $response, 0);
    }

    /**
     * POST /admin/json/{c}/changeorder/ — {success:true} for admin.js, also when
     * `id` or `newValue` is missing and nothing moved.
     */
    public function changeorder(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $q = (array) $request->getParsedBody();
        $id = $this->adminNumber($q['id'] ?? 0);
        $newValue = $this->adminNumber($q['newValue'] ?? 0);
        if ($id > 0 && $newValue > 0) {
            $this->service()->moveOrdering($id, $newValue);
        }

        return $this->json($response, ['success' => true]);
    }

    /** POST /admin/json/{c}/setFilters/ — store filter[...] in session, through adminFiltersSet(). */
    public function setFilters(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $data = (array) $request->getParsedBody();
        $this->adminFiltersSet($this->component(), $this->adminFilterValues((array) ($data['filter'] ?? [])));

        return $this->json($response, ['success' => true]);
    }

    /**
     * The three filter keys the trait reads, typed: `search` and `orderBy` as
     * strings, `limit` as a count of rows (0 = all). The other keys are the extra
     * selects, one value each. A value of the wrong shape (a list, a limit that
     * is not a number) is dropped.
     */
    private function adminFilterValues(array $filter): array
    {
        foreach (['search', 'orderBy'] as $key) {
            if (\array_key_exists($key, $filter)) {
                if (\is_string($filter[$key]) || \is_int($filter[$key]) || \is_float($filter[$key])) {
                    $filter[$key] = (string) $filter[$key];
                } else {
                    unset($filter[$key]);
                }
            }
        }

        if (\array_key_exists('limit', $filter)) {
            if (\is_numeric($filter['limit'])) {
                $filter['limit'] = \max(0, (int) $filter['limit']);
            } else {
                unset($filter['limit']);
            }
        }

        return \array_filter($filter, static fn(mixed $value): bool => null === $value || \is_scalar($value));
    }

    /**
     * A row id, a position or a page number read from the request: 0 for a list
     * (`id[]=5`), which PHP casts to 1.
     */
    private function adminNumber(mixed $value): int
    {
        return \is_scalar($value) ? (int) $value : 0;
    }

    /** POST /admin/json/{c}/resetFilters/ — forget the filter state; {success:true}. */
    public function resetFilters(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $this->adminFiltersReset($this->component());

        return $this->json($response, ['success' => true]);
    }

    // -------------------------------------------------------------- helpers --

    /** The /admin prefix every task URL hangs off. */
    protected function adminBaseUrl(): string
    {
        return '/admin';
    }

    /**
     * Where the shared admin screens live, as this site names them.
     *
     * The package renders `items` and `item`; it does not get to decide the
     * folder or the extension they sit under. The default is
     * `views/<name>.twig`, in the admin's template folder; a site that keeps
     * them elsewhere overrides this once, in its own abstract admin controller.
     *
     * @see MediasControllerTrait::mediaView() the same seam for the library
     */
    protected function adminViewName(string $name): string
    {
        return 'views/' . $name . '.twig';
    }

    /**
     * The list header: checkbox, label, published, ordering, id and triggers.
     * The site's buildRow() fills the matching keys.
     */
    protected function buildColumns(array $state): Columns
    {
        $columns = new Columns($this->component());
        $columns->createColumn('checkbox');
        $columns->createColumn('label', 'label', $this->adminText('colLabel'));
        $columns->createColumn('published', 'boolean', $this->adminText('colPublished'));
        $columns->createColumn('ordering', 'ordering', $this->adminText('colOrdering'));
        $columns->createColumn('id', 'id', $this->adminText('colId'));
        $columns->createColumn('triggers');

        return $columns;
    }

    /**
     * The list toolbar: add, then publish / unpublish / trash, which act on the
     * checked rows and are posted (`data-method="post"`). The subtitle is the
     * row count.
     */
    protected function buildToolbar(int $total): AdminToolbar
    {
        $component = $this->component();
        $base = $this->adminBaseUrl() . '/' . $component;
        $toolbar = new AdminToolbar($component);
        $toolbar->setTitle($this->title());
        $toolbar->setSubtitle('(' . $total . ')');

        $toolbar->getToolbarButton('add', null, 'plus')
            ->addStyle('btn-lg')
            ->setHref($base . '/add/')
            ->setTip($this->adminText('add'));

        $toolbar->getToolbarButton('beforePublish', 'divider');

        $toolbar->getToolbarButton('publish', 'selection', 'ok')
            ->setHref($base . '/publish/')
            ->setTip($this->adminText('publish'))
            ->addDataAttr('selection', $this->adminText('selectionRequired'))
            ->addDataAttr('confirm', $this->adminText('confirmPublish'))
            ->addDataAttr('method', 'post');

        $toolbar->getToolbarButton('unpublish', 'selection', 'ban-circle')
            ->setHref($base . '/unpublish/')
            ->setTip($this->adminText('unpublish'))
            ->addDataAttr('selection', $this->adminText('selectionRequired'))
            ->addDataAttr('confirm', $this->adminText('confirmUnpublish'))
            ->addDataAttr('method', 'post');

        $toolbar->getToolbarButton('beforeTrash', 'divider');

        $toolbar->getToolbarButton('trash', 'selection', 'bin')
            ->setHref($base . '/trash/')
            ->setTip($this->adminText('trash'))
            ->addDataAttr('selection', $this->adminText('selectionRequired'))
            ->addDataAttr('confirm', $this->adminText('confirmTrash'))
            ->addDataAttr('method', 'post');

        return $toolbar;
    }

    /** The filterbar arrays header.tmpl reads, from the FiltersForm toData. */
    protected function buildFilterbar(array $state, bool $orderValid): array
    {
        $filterOptions = $this->filterOptions();

        $form = new FiltersForm('filters');
        $form->withBaseUrl($this->adminBaseUrl())
            ->configure($this->component(), $this->listUrl(), $this->adminCsrfToken(), $state, $orderValid, $filterOptions)
            ->withSearchbox($this->hasSearch());
        // Values ride the FormData (bare field names) — the form lifecycle
        // overwrites any setValue() done in populate() with these.
        $values = [
            'search' => $state['search'],
            'limit' => (string) $state['limit'],
            'component' => $this->component(),
            'listUrl' => $this->listUrl(),
            '_csrf' => $this->adminCsrfToken(),
        ];
        foreach (\array_keys($filterOptions) as $name) {
            $values[$name] = (string) ($state[$name] ?? '');
        }
        $form->init(new FormData($values));

        $filterbar = Filterbar::fromFormData($form->toData())->toArray();
        // filterActive opens the bar on load (body.filterbarOpen) — a search,
        // or any extra filter off its "all" (empty / 0) value.
        $filterActive = '' !== $state['search'];
        foreach (\array_keys($filterOptions) as $name) {
            $value = (string) ($state[$name] ?? '');
            $filterActive = $filterActive || ('' !== $value && '0' !== $value);
        }
        $filterbar['filterActive'] = $filterActive;

        return $filterbar;
    }

    /**
     * The pager's data, linking to listUrl(); null when everything fits on one
     * page.
     */
    protected function buildPagination(int $pages, int $page): ?array
    {
        if ($pages <= 1) {
            return null;
        }

        $pager = new Pager();
        $pager->addStyles('pager round');
        // French arrow tooltips — the renderer defaults to Previous/Next.
        $pager->setPrevText($this->adminText('pagerPrev'));
        $pager->setNextText($this->adminText('pagerNext'));
        $pager->load($pages, $page, $this->listUrl());

        return $pager->toData();
    }

    /**
     * The searchbox is off by default: these lists are short, and the
     * framework's `code:` search vocabulary behind the old help text was never
     * ported. A component with enough rows to need it overrides this.
     */
    protected function hasSearch(): bool
    {
        return false;
    }

    /** No searchbox and no extra selects leaves nothing to open the bar for. */
    protected function showFilterbar(): bool
    {
        return $this->hasSearch() || [] !== $this->filterOptions();
    }

    /** The sort drag-reorder needs — a consumer that lists newest first returns DESC. */
    protected function orderingSort(): string
    {
        return 'ordering ASC';
    }

    /** Drag-reorder only makes sense while the ordering sort is the active one. */
    protected function orderingValid(array $state): bool
    {
        return $this->orderingSort() === $state['orderBy'];
    }

    /**
     * Extra .f-filters selects — filter field name => (value => label). The
     * current value is read off the same key in the filter state, so every
     * name here must also be an allow-listed key in the site's Filters.
     *
     * @return array<string,array<string,string>>
     */
    protected function filterOptions(): array
    {
        return [];
    }

    /**
     * The chrome's own wording. French by default — a site (or one component)
     * overrides the keys it wants to reword.
     */
    protected function adminText(string $key): string
    {
        return match ($key) {
            'notFound' => 'Élément introuvable.',
            'deleted' => 'Élément supprimé.',
            'deletedMany' => 'Éléments supprimés.',
            'saved' => 'Élément enregistré.',
            'created' => 'Élément créé.',
            'selectionPublished' => 'Sélection publiée.',
            'selectionUnpublished' => 'Sélection dépubliée.',
            'itemPublished' => 'Élément publié.',
            'itemUnpublished' => 'Élément dépublié.',
            'add' => 'Ajouter',
            'publish' => 'Publier la sélection',
            'unpublish' => 'Dépublier la sélection',
            'trash' => 'Supprimer la sélection',
            'selectionRequired' => 'Veuillez faire une sélection.',
            'confirmPublish' => 'Publier la sélection ?',
            'confirmUnpublish' => 'Dépublier la sélection ?',
            'confirmTrash' => 'Supprimer la sélection ?',
            'save' => 'Enregistrer et fermer',
            'apply' => 'Enregistrer',
            'cancel' => 'Annuler',
            'itemNew' => 'Nouveau',
            'itemEdit' => 'Modifier',
            'pagerPrev' => 'Page précédente',
            'pagerNext' => 'Page suivante',
            'colLabel' => 'Titre',
            'colPublished' => 'Publié',
            'colOrdering' => 'Ordre',
            'colId' => '#',
            default => $key,
        };
    }

    /**
     * Render the item view: the form posts to {component}/save/, with the item
     * toolbar. $id null is a new row.
     */
    protected function renderItem(ResponseInterface $response, Form $form, ?int $id): ResponseInterface
    {
        $component = $this->component();
        // The default action; admin.js sets the save / apply button's href on
        // form[name='adminForm'] before submitting it, so buildForm() names its
        // form adminForm (the FormView name below is not part of the data).
        $form->setAction($this->adminBaseUrl() . '/' . $component . '/save/');

        $view = new FormView('adminForm');
        $view->setForm($form);

        $vData = [
            'component' => $component,
            'toolbar' => $this->buildItemToolbar($id)->toData(),
            'showFilterbar' => false,
            'filterbar' => null,
            'adminFormView' => $view->toData(),
        ];

        return $this->adminRender($response, $this->adminViewName('item'), $vData, $component, 'form');
    }

    /**
     * The form toolbar: save, apply, then cancel. The subtitle says whether the
     * row is new ($id null) or edited.
     */
    protected function buildItemToolbar(?int $id): AdminToolbar
    {
        $component = $this->component();
        $base = $this->adminBaseUrl() . '/' . $component;
        $toolbar = new AdminToolbar($component);
        $toolbar->setTitle($this->title());
        $toolbar->setSubtitle($this->adminText($id ? 'itemEdit' : 'itemNew'));

        $toolbar->getToolbarButton('save', null, 'disk-saved')
            ->addStyle('btn-lg')
            ->setHref($base . '/save/')
            ->addDataAttr('task', 'save')
            ->setTip($this->adminText('save'));

        $toolbar->getToolbarButton('apply', null, 'ok')
            ->setHref($base . '/apply/')
            ->addDataAttr('task', 'apply')
            ->setTip($this->adminText('apply'));

        $toolbar->getToolbarButton('beforeCancel', 'divider');

        $toolbar->getToolbarButton('cancel', null, 'remove')
            ->setHref($base . '/cancel/')
            ->setTip($this->adminText('cancel'));

        return $toolbar;
    }

    /**
     * Hand the posted body to the service. A failure flashes its messages and
     * re-renders the form with the posted values and a 422; a success flashes
     * saved or created and redirects to the row's form ($stay) or the list.
     * The row id is the body's `id`, none or 0 for a new row; a list (`id[]=5`)
     * flashes notFound and saves nothing.
     */
    protected function handleSave(ServerRequestInterface $request, ResponseInterface $response, bool $stay): ResponseInterface
    {
        $data = (array) $request->getParsedBody();
        if (\is_array($data['id'] ?? null)) {
            $this->adminFlash($this->adminText('notFound'), 'error');

            return $this->redirect($response, $this->listUrl());
        }

        $id = $this->adminNumber($data['id'] ?? 0) ?: null;

        $result = $this->service()->save($data, $id);

        if (!$result->isOk()) {
            $this->adminFlash(\implode(' ', $result->errors), 'error');
            $item = $id ? $this->service()->find($id) : null;

            return $this->renderItem($response->withStatus(422), $this->buildForm($item, $data), $id);
        }

        $this->adminFlash($this->adminText($id ? 'saved' : 'created'));

        if ($stay) {
            return $this->redirect($response, $this->adminBaseUrl() . '/' . $this->component() . '/edit/?id=' . $result->id);
        }

        return $this->redirect($response, $this->listUrl());
    }

    /**
     * Set the `id` selection's published flag to $to (1 or 0), flash $message
     * when there was a selection, and redirect to the list.
     */
    protected function togglePublished(ServerRequestInterface $request, ResponseInterface $response, int $to, string $message): ResponseInterface
    {
        $ids = $this->idsFromBody($request);
        if ($ids) {
            $this->service()->setPublished($ids, $to);
            $this->adminFlash($message);
        }

        return $this->redirect($response, $this->listUrl());
    }

    /**
     * What publish()/unpublish() do, answered as JSON so the row can repaint
     * itself instead of the list reloading. `id` rides the POST body (csv
     * accepted, like the toolbar tasks); the site's CSRF check covers it. No
     * selection answers `error`.
     */
    private function jsonSetPublished(ServerRequestInterface $request, ResponseInterface $response, int $to): ResponseInterface
    {
        $ids = $this->idsFromBody($request);

        if (!$ids) {
            return $this->json($response, ['error' => $this->adminText('notFound')]);
        }

        $this->service()->setPublished($ids, $to);

        return $this->json($response, [
            'success' => true,
            'published' => $to,
            'message' => $this->adminText(1 === $to ? 'itemPublished' : 'itemUnpublished'),
        ]);
    }

    /**
     * The selection publish / unpublish / trash act on: `id=1,2,3` in the POST
     * body (jizy.admin.js posts the toolbar selection and the row trash link).
     * An array value is no selection; an id that is not positive is dropped, a
     * repeated one counts once.
     *
     * @return array<int>
     */
    protected function idsFromBody(ServerRequestInterface $request): array
    {
        $raw = ((array) $request->getParsedBody())['id'] ?? '';
        if (!\is_string($raw)) {
            return [];
        }

        $ids = \array_filter(\array_map('intval', \explode(',', $raw)), static fn(int $id): bool => $id > 0);

        return \array_values(\array_unique($ids));
    }

    /** The component's list URL, where most tasks redirect. */
    protected function listUrl(): string
    {
        return $this->adminBaseUrl() . '/' . $this->component() . '/list/';
    }

    /** A 302 to $url. */
    protected function redirect(ResponseInterface $response, string $url): ResponseInterface
    {
        return $response->withHeader('Location', $url)->withStatus(302);
    }

    /** Write $payload as the JSON body; the bytes that are not UTF-8 are substituted. */
    protected function json(ResponseInterface $response, array $payload): ResponseInterface
    {
        // text that is not UTF-8 (a latin-1 label from an old table) is substituted, never an empty body
        $response->getBody()->write((string) \json_encode($payload, \JSON_INVALID_UTF8_SUBSTITUTE));

        return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
    }
}
