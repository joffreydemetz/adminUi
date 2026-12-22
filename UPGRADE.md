# Upgrading

## To 3.0.0 (not released yet)

3.0.0 requires PHP 8.5 and PHPUnit 13.

- The alias traits `JDZ\AdminUi\Controller\AdminControllerTrait` and `JDZ\AdminUi\Controller\MediasControllerTrait` (deprecated since 2.0.0) are removed: `use` the ones in `JDZ\AdminUi\Controller\Traits\`.
- `adminViewName()` and `mediaView()` default to `views/<name>.twig`; in 2.x they give `views/admin/<name>.tmpl` and `views/admin/medias/<name>.tmpl`. A site that keeps its templates where they are overrides the two hooks.
- Removed: `Form\FormActions`, `ValueObject\ModalChrome` and `Filterbar::fromLegacyArray()` (deprecated since 2.4.0), and `idsFromQuery()` (deprecated since 2.3.0, replaced by `idsFromBody()`).
- The seven fluent setters declare `: static`: `Column::setType()`, `setTitle()` and `withHidden()`, `Trigger::setType()`, `AdminToolbar::setTitle()` and `setSubtitle()`, `ToolbarButton::setType()`. A subclass that overrides one declares it too.
- The `$glyphicon` parameter of `Triggers::getItemTrigger()`, `ItemActions::getItemAction()` and `AdminToolbar::getToolbarButton()` is renamed `$icon`: a call that names the argument changes.
- `declare(strict_types=1)` in every file, and parameter and return types everywhere.

### Under consideration

- `Filterbar` becomes `final` with `readonly` properties (it already has `with*()` copies).
- `RowInterface` declares the `__get()` / `__set()` / `__isset()` that `Row` has, or goes: the traits type rows as `Row`.
- One name for a column's CSS width: `$size` in `Columns::createColumn()` and `ItemTable::addColumn()`, `$width` in `Column`.
