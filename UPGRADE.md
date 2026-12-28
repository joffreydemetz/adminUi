# Upgrading

## From 2.x to 3.0.0

3.0.0 requires **PHP 8.5**. Until you move, stay on `^2.4`: it runs on PHP 8.2 to 8.6 without a deprecation and keeps receiving fixes on the `2.4` branch.

### 1. The packages

`jdz/htmlrenderer` 2, `jdz/form` 2, `jdz/data` 3, `jdz/ui` 2 and, for the media manager, `jdz/mediamanager` 4 come with it. Read their upgrade guides if your code uses them directly; a site that sanitises rich text with `JDZ\Ui\Html\Sanitizer` has its constants to change ([ui](https://github.com/joffreydemetz/ui/blob/master/UPGRADE.md)).

### 2. The templates: icons

A button, a trigger and a toolbar button give their icon as `icon`, and `text` is plain text. In 2.x `text` held `<span class="…"></span>`. A template left as it was shows **buttons without their icon**. Replace each `{{ button.text|raw }}` and `{{ trigger.text|raw }}`:

```twig
{% if button.icon %}<span class="{{ button.icon }}"></span> {% endif %}{{ button.text }}
```

They are in the toolbar, the list rows (triggers and actions), the form buttons and the input groups. The HTML is then the same as before.

### 3. The template names

`adminViewName()` defaults to `views/<name>.twig` and `mediaView()` to `views/medias/<name>.twig`; they were `views/admin/<name>.tmpl` and `views/admin/medias/<name>.tmpl`. A site that overrode them to get the new names removes its overrides; one that keeps the old names adds them.

### Removed

| 2.x | 3.0.0 |
|---|---|
| `Controller\AdminControllerTrait`, `Controller\MediasControllerTrait` (deprecated since 2.0.0) | the traits of the same name in `Controller\Traits\` |
| `idsFromQuery()` (deprecated since 2.3.0) | `idsFromBody()` |
| `Form\FormActions` (deprecated since 2.4.0) | `AdminControllerTrait` builds the item toolbar |
| `ValueObject\ModalChrome` (deprecated since 2.4.0) | nothing used it |
| `Filterbar::fromLegacyArray()` (deprecated since 2.4.0) | `Filterbar::fromFormData()` |

### Changed

- **Parameter names**, for a call that names its arguments: `$glyphicon` is `$icon` in `getItemTrigger()`, `getItemAction()` and `getToolbarButton()`; `$size` is `$width` in `Columns::createColumn()` and `ItemTable::addColumn()`.
- **Return types**, for a subclass that overrides them: `Column::setType()`, `setTitle()` and `withHidden()`, `Trigger::setType()`, `AdminToolbar::setTitle()` and `setSubtitle()`, `ToolbarButton::setType()` declare `: static`.
- **`Filterbar`** is a `final readonly` class: use its `with…()` methods, not its properties, to change it. `ListState` and `SaveResult` are `readonly` too.
- **`FormView::setPanelState()`** sets one panel and leaves the others computed. In 2.x, one call left every other panel closed.
- **`ItemActions::addButton('x', 'primary')`** gives the classes `btn btn-primary` (it gave `btn-primary`): remove a `btn` added by hand.
- **A toolbar keeps its dividers**: `toData()` leaves out the useless ones, and no longer removes them from the toolbar.
- **`adminFiltersSet()`** never receives a list: the extra filters are single values.
## From 2.3 to 2.4.0

Nothing breaks. `FormActions`, `ModalChrome` and `Filterbar::fromLegacyArray()`
are deprecated: nothing in the sites uses them, and 3.0.0 removes them. The lowest versions of jdz/htmlrenderer,
jdz/data and jdz/form allowed go up to what adminUi already used
(`composer update jdz/adminui -W` takes them).

An upload PHP refused now answers `MEDIAMANAGER_ERROR_UPLOAD_FILE_TOO_BIG`
(`%maxFileSize%`) or `MEDIAMANAGER_ERROR_OPERATION_FAILED` (`%error%`) instead
of "no file specified": give both a text in the site's translations.

## From 2.2 to 2.3.0

**Security (S1)**: the tasks that change data no longer answer a GET. `publish`,
`unpublish` and `trash` read the selection (`id=1,2,3`) from the POST body,
`file/delete`, `file/protect` and `file/unprotect` read `fileName` from it, and
`changeorder` dropped its query-string fallback. The site's CSRF middleware
then vets every one of them. In the site, together with the package update:

```php
// config/routes.admin.php
$group->post('/' . $component . '/publish', [$controller, 'publish']);
$group->post('/' . $component . '/unpublish', [$controller, 'unpublish']);
$group->post('/' . $component . '/trash', [$controller, 'trash']);
$group->post('/json/' . $component . '/changeorder', [$controller, 'changeorder']);
$group->post('/json/' . $component . '/resetFilters', [$controller, 'resetFilters']);
$mm->post('/folder/delete', [MediasController::class, 'folderDelete']);
$mm->post('/file/delete', [MediasController::class, 'fileDelete']);
$mm->post('/file/protect', [MediasController::class, 'fileProtect']);
$mm->post('/file/unprotect', [MediasController::class, 'fileUnprotect']);
```

- A row trash trigger built by the site gets `->addDataAttr('method', 'post')`
  (the toolbar buttons the trait builds carry it already; a toolbar copied into
  a site needs it on its publish / unpublish / trash buttons).
- The admin bundle is rebuilt from the callisto-installer JS that posts what
  carries `data-method="post"`, and the media tasks when the init envelope gave
  a token. A GET that still reaches a task changes nothing.
- `idsFromQuery()` is `@deprecated` (no task reads it); `idsFromBody()` replaces it.

## From 2.0 to 2.1.0

Nothing breaks; one seam is added. The shared screens are now named through
`adminViewName()` (entity admin) and `mediaView()` (library) instead of literal
strings, and both still default to what 2.0.0 rendered:

```php
protected function adminViewName(string $name): string   // 'items', 'item'
{
  return 'views/admin/' . $name . '.tmpl';
}

protected function mediaView(string $name): string       // 'display', 'selector', …
{
  return 'views/admin/medias/' . $name . '.tmpl';
}
```

A site whose templates live under `templates/admin/` overrides one line each.
The medias controller carries its own copy because it is standalone — it does
not use `AdminControllerTrait`.

The defaults are `views/<name>.twig` since 3.0.0.

## From 1.x to 2.0.0

Two breaking changes, both one-line fixes:

- The two controller traits moved to `JDZ\AdminUi\Controller\Traits\` — update
  the `use` lines. The old names still resolve (as deprecated traits that
  compose the new ones) so an upgrade need not be atomic. They stay through
  2.x and are removed in 3.0.0 — do not rely on them.
- `adminBaseUrl()` and the new `mediaBaseUrl()` both default to `/admin`.
  A site served from another prefix must override them — the package no longer
  assumes one.
