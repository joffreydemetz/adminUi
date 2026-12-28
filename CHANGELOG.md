# Changelog

## 3.0.0 — 2026-12-28

Requires PHP 8.5 (tested on 8.5 and 8.6), `jdz/htmlrenderer ^2.0`, `jdz/form ^2.0`, `jdz/data ^3.0`, `jdz/ui ^2.0` and, for the media manager, `jdz/mediamanager ^4.0`. Read [UPGRADE.md](UPGRADE.md) before moving from 2.x: **the templates print the icons themselves**.

- **Fixed** — A request value sent as a list where one number is expected (`id[]=5`, `page[]=2`) read as 1: `edit` opened row 1, `save` and `apply` wrote over it, `changeorder` moved it. It is no row now, and a save is refused.
- **Fixed** — `setFilters()` drops an extra filter sent as a list, like the three known ones, and `ListState::filter()` reads one as its default.
- **Fixed** — A download whose name is not plain ASCII declares it as `filename*` (RFC 6266), with an ASCII `filename` beside it: the raw bytes were left to the browser to guess.
- **Fixed** — `mediaPublicUrlBase()` climbs as many levels as `mediaBaseUrl()` has: an admin served from `/a/b` got `../media/`, one level short.
- **Fixed** — The folder `folderCreate()` answers with is the library's own spelling (`photos//2026` came back as sent).
- **Fixed** — `AdminToolbar` leaves out the useless dividers by the order shown, not the order added, and keeps them in the toolbar: a button added after a first `toData()` had lost its divider.
- **Fixed** — `FormView::setPanelState()` leaves the other panels computed: they were all closed.
- **Fixed** — `ItemField::setType()`, and `Column::setType()` / `Trigger::setType()` after a first `toData()`, no longer leave the class of the old type.
- **Fixed** — `ItemActions::addButton()` gives a variant its `btn` class as well.
- **Changed** — `icon` and `text` are apart in the data of every button, trigger and toolbar button.
- **Changed** — `adminViewName()` and `mediaView()` default to `views/<name>.twig` and `views/medias/<name>.twig`.
- **Changed** — `Filterbar` is `final readonly`; `ListState` and `SaveResult` are `readonly`. The seven setters that had no return type declare `static`. `$glyphicon` is named `$icon`, and `$size` `$width`.
- **Changed** — `getItemTrigger()`, `getItemAction()`, `getToolbarButton()` and `createColumn()` throw when the name belongs to an element of another kind (it was a `TypeError`), and `getSection()` / `getField()` say it is not found.
- **Removed** — the alias traits of `Controller\`, `idsFromQuery()`, `Form\FormActions`, `ValueObject\ModalChrome` and `Filterbar::fromLegacyArray()`, all deprecated in 2.x.
- `strict_types` in every file. PHPUnit 13. The upgrade notes of 2.0.0 to 2.4.0 moved from the README to UPGRADE.md.

## 2.4.0 — 2026-12-22

PHP 8.2 to 8.6 compatibility; still `php >=8.2`. Read [UPGRADE.md](UPGRADE.md) for what 3.0.0 changes.

- **Fixed** — A request value sent as an array (`folder[]=x`, `m[newName][]=x`) is read as empty by every media endpoint, and as no selection by `jsonPublish()` / `jsonUnpublish()` (which now read `idsFromBody()`) and by the deprecated `idsFromQuery()`. It was cast with an "Array to string conversion" warning, and a file could be renamed `Array`.
- **Fixed** — An upload whose client file name holds a NUL byte is refused with the extension error: `SplFileInfo` threw a `ValueError`, a 500. The other media endpoints rely on jdz/mediamanager 3.1, which refuses a NUL byte in a folder or file name (PHP 8.6 file functions throw on one); every endpoint now has its NUL test.
- **Fixed** — The media envelope and the entity admin's JSON answers substitute the bytes that are not UTF-8 (a file name in Latin-1, an old label): the media screen got an empty body, `json()` a `TypeError`.
- **Fixed** — The reason a failed upload gives the browser keeps only the last segment of the server paths it names.
- **Fixed** — A stream-only upload, spooled to a temporary file, has that file deleted once the library is done with it, also when it refused the upload (`PsrUploadedFileBridge::discard()`, new). Only a failed spool was cleaned up.
- **Fixed** — `FormView::toData()` serialises the form once (it did three times). `getForm()`, `computePanelStates()` and `toData()` called before `setForm()` throw a `LogicException` saying so; it was an `Error` on an uninitialised property.
- **Fixed** — `setFilters()` hands the site's store `search` and `orderBy` as strings and `limit` as a count of rows (0 or more), and drops a value of the wrong shape (`filter[limit]=abc`, `filter[orderBy][]=x`). `list()` reads a stored value of the wrong shape as that key's default (no search, no order, 25 rows): it was a `TypeError` on every list until the filters were reset.
- **Fixed** — An upload PHP refused for its size (`UPLOAD_ERR_INI_SIZE`, `UPLOAD_ERR_FORM_SIZE`) answers `MEDIAMANAGER_ERROR_UPLOAD_FILE_TOO_BIG` with the library's ceiling, and a transfer PHP broke off (partial, no temporary folder, disk not writable, stopped by an extension) `MEDIAMANAGER_ERROR_OPERATION_FAILED` with the reason; both answered "no file specified".
- **Fixed** — `idsFromBody()` drops the ids that are not positive and counts a repeated id once: `id=4,4` deleted one row and flashed the plural message.
- `FiltersForm` flags the limit option as selected when the state holds the limit as a string (`'25'` from a session).
- `trim()` takes the explicit list, the form feed included, where adminUi trims (a field's emptiness in `ItemField`, the created folder's name, a mime, the `src` of the figure being edited), so PHP 8.6 (whose `trim()` strips it) and 8.2–8.5 give the same result.
- **Deprecated** — `Form\FormActions` (its hrefs are hardcoded under `/admin`; the trait builds the item toolbar), `ValueObject\ModalChrome` and `Filterbar::fromLegacyArray()`: nothing uses them. Removed in 3.0.0.
- Requires `jdz/form ^1.3`, whose carbon floor leaves out the releases with known advisories, `jdz/htmlrenderer ^1.0.5` and `jdz/data ^2.0.1`: the lowest versions allowed until now lack `Button::setTag()`, `ElementableInterface` and `DataInterface`, which adminUi already used. For the media manager, `jdz/mediamanager ^3.1` and `symfony/http-foundation ^7.4.27` are the versions tested and suggested, and `ext-fileinfo` is suggested.
- Tests: the XHTML download accepts PHP 8.6's `application/xhtml+xml` (8.2–8.5 read `text/xml`); `toData()` called twice gives the same columns, triggers and toolbar. PHPUnit fails on a deprecation.
- Docs: examples for the value objects; the media controller example no longer extends the entity admin; the changelog moved here.

## 2.3.0

- **Security (S1)**: publish, unpublish, trash and the media folder / file delete, protect and unprotect take their input from the POST body, so the site's CSRF check covers them and a followed link changes nothing; `changeorder` dropped its GET fallback. The trait's toolbar buttons carry `data-method="post"`; `idsFromBody()` added, `idsFromQuery()` deprecated. Sites flip the routes and rebuild the admin bundle — see [UPGRADE.md](UPGRADE.md).

## 2.2.2

- **Security (D34)**: media downloads are sandboxed (`Content-Security-Policy: sandbox`) and SVG, HTML, XML and text files go out as attachments, so none can run script in the admin origin. The envelope translates jdz/mediamanager 3.0's `filesystem.errors` (a missing library root is a message, no longer a 500); a failed upload spool no longer leaves its temporary file behind. Tested against jdz/mediamanager 3.0.

## 2.2.1

- The deprecated `Controller\AdminControllerTrait` / `MediasControllerTrait` names are kept through 2.x, removed in 3.0.0 (their docblocks still said 2.1.0). No API change.

## 2.2.0

- Docblock wording only; no API change.

## 2.1.0

- Template names come from the site: `adminViewName()` / `mediaView()` hooks (see [UPGRADE.md](UPGRADE.md)).

## 2.0.0

- Controller traits move to `Controller\Traits\`; the admin path is a hook, `adminBaseUrl()` / `mediaBaseUrl()` defaulting to `/admin` (see [UPGRADE.md](UPGRADE.md)).
