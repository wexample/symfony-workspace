# A board the reader composes

`workspace-board` is a screen of widgets the reader arranges: built on the design system's `zone-tiling`, each zone shows a widget chosen among those the page offers, the arrangement kept.

## Widgets

A widget is a service implementing `WorkspaceWidgetInterface` — any bundle ships its own, autoconfigured and collected by `WorkspaceWidgetRegistry`: a `name` the saved arrangement keeps (never rename it), a `label` and `description` (translation keys), an `icon`, and the vue drawing it. The vue receives `zone-id`, `config` (what this zone keeps of it), `subject` (the record the zone, or a split above it, is about — the board's at the top) `context` (what the page hands every widget, `workspace_board(…, { context })`: addresses, ids), `alone` (shown by itself — a zone in its own window, a widget opened in a panel —: what only matters beside other zones, a pin, is left out) and `workspace`: `emit(type, detail, { open })` → a promise of taken, `on(type, listener)` → off, `updateConfig(zoneId, config)`.

A widget that cannot show its content yet, or at all, says so as every widget does: `<workspace-widget-state>` (`components/workspace-widget-state`, its vue required): `loading` — the design system's spinner at a size of its scale, `label` naming it, in the middle of the widget, its frame kept —, else `message` — nothing to show, a failure — as the design system's empty.

A widget holding something outside the page — a process, a session — lets go of it when it is removed, and only then: `workspace.onRemove({ warning, removed })` → off. It is removed when its zone is closed, another widget is taken in its place, or the arrangement is deleted; a page left or another arrangement shown only unmounts it. `warning()` says what is lost with it, asked first (nothing returned, nothing asked), `removed()` ends it. Both optional.

## The page

```twig
{{ vue(render_pass, '@WexampleSymfonyWorkspaceBundle/components/workspace-board', workspace_board('project-dashboard', {
    subject: { entityName: 'project', id: project.id },
    widgets: ['traffic', 'errors'],
    layout: default_tree,
    live: true,
})) }}
```

`workspace_board()` hands the widgets offered (all without `widgets`), the arrangement kept, or the page's `layout`, and, when the page is `editable`, where to save it. The board requires the vues of the widgets it is handed. The board's bar ends with « Edit the layout »: while it is on, every zone hides its widget and shows, under a bar naming it with a pencil opening what can be done to it — split it, close it —, the widgets offered, the one it shows marked: picking another changes it. A zone without a widget, or with one no longer offered, shows the choice of one (narrowed by typing past eight). `zoneMenu(zone, items, workspace)` adds the page's own actions.

A widget with settings (`WorkspaceWidgetSettingsInterface::getSettingsForm()`, a form class) gets, in its zone, an icon opening them — `ph:bold/sliders`, out of « Edit the layout », to whoever may change them (`configurable` of `workspace_board()`, everyone unless the page says otherwise). The icon stands in the widget's own head, its `zone--head` holding a `data-zone-head-actions` (the design system's `zone-head-actions`), else in a bar of its own over it. The settings open in the zone, in place of the widget — the way back at the end of their title —, and what their form validates is kept with the zone as `config.settings`, the widget shown again.

## The bar

The board's bar holds, after its « Edit the layout », the page's own (`toolbar: { view }` of `workspace_board()`): what all its widgets share, chosen once — a record they all show. Its vue receives `values`, `subject`, `context` and `workspace`, and keeps what it holds with `workspace.updateValues(values)`; every widget reads it as its `scope`. It is kept with the arrangement: what is saved is `{ tree, values }` (an arrangement kept as the tree alone is still read).

A board offering one arrangement alone (`arrangements: false` of `workspace_board()`) has no picker of them in its bar: it opens on the page's, rearranged in place. What the page does from the bar — an action posted with its token, a panel opened — goes in it as icons of their own (`actions` of `workspace_board()`: `{ icon, label, pressed, href, target, method, token, confirm }`, run by the design system's ActionItemHelper), before arranging the board; `menu` holds the same in a menu at its end, for what is rarer. Its first icon, a chevron, puts the page's header and footer away — the board taking the whole window — and shows them again (`layoutChromeHide()`, the design system's `layout--chrome-hidden`); kept for every board of its kind (`ui.workspace.chrome.<layoutKey>`), let go when the board is. A board read at a density of its own — packed tight in a roomier page — says which (`density` of `workspace_board()`: `fat`, `default`, `slim`, the design system's `is-density-<name>` on its root): its bar, its zones and its widgets spend from that scale, the page around it from the page's. `windowTitle` titles the window while the arrangement shown has a name, `%name%` standing for it (`'selfish · %name%'`); without a name, the page's own title stays.

## Events

Widgets speak through the board. Every event is told on the board's element as `workspace:event` (`{ layoutKey, type, detail }`), and the page speaks to the widgets by dispatching `workspace:emit` (`{ type, detail }`) on it. With `live`, what the server publishes about the subject reaches them as `live`. The board also tells `layout` when the arrangement changes.

`emit(type, detail, { open: true })` is for an event the reader expects to see answered — a slot's id pointed at. A listener returns `true` when it shows what the event names (a slot's editor, the slot), or a promise kept once it has finished showing it — the slot loaded —; a widget only following the event, or pinned to something else, returns nothing (an `async` listener returns a promise, and takes the event). `emit` resolves to whether one took it, once those answering a promise are done, 8 s at most (`promiseAllSettledWithin` of js-helpers): what told it — an agent opening a slot — goes on from what the page shows then, not from what it is about to show. Taken by none, it opens the widget offered that declares it among its opening events (`WorkspaceWidgetOpeningInterface::getOpeningEvents()`, sent as `opens`) in a panel of the design system: the same page asked with `workspace_widget`, `workspace_event` and `workspace_detail` (JSON), which `workspace_board()` reads from the request and hands the board as `opened` — the widget alone under the board's bar, the event handed to its first listener of that type, as its zone would have heard it. That board keeps nothing: its widget's `config` lives as long as the panel, and an event its widget tells reaches the panel's board alone. No widget declares the event, nothing opens. An event told without `open` — a selection that follows the pointer — never opens anything.

`emit(type, detail, { nearest: true })` is for one widget alone, where several may show the same thing: they are asked one after the other, the zone nearest to the one telling first (`js/Helper/ZoneHelper.ts`), until one takes it. A block of the tracks pressed changes the terminal beside them, not every terminal of the board.

A widget that changes what it shows on an event may be held where it is, by a pin: `<workspace-pin>` (`components/workspace-pin`, its vue required), given its `zone-id`, `config`, `workspace` and `alone`, keeps it as `config.pinned` and draws nothing where the widget is `alone`. Listening is still the widget's: `config.pinned`, it returns nothing.

## Keeping it

`WorkspaceLayout` (`workspace_layout`): `layoutKey`, `subjectType`/`subjectId`, `owner` (an account, or none: offered to everyone), the `tree` and its `treeVersion`. The board saves a settled change (`POST _workspace/layout/save`, with the page's token) where the page is `editable`; elsewhere each reader's arrangement is kept in their ui state (`ui.workspace.layout.<key>[.<entity>.<id>]`: the `ui.` keys are the ones handed to the browser). An application installing the bundle migrates the table.

Who may is the page's to say, the application knowing who it opens it to: `editable: true` of `workspace_board()`, off by default. The bar's select of arrangements — made, chosen, renamed, deleted — comes with it. A new one is empty, whatever the page's `layout`; the last one deleted, the board shows the page's `layout` again.

```twig
workspace_board('project-dashboard', { subject: subject, editable: is_granted('EDIT', project) })
```

The bundle asks for no account and no role: an `editable` page hands its reader a token made for its own arrangements (`WorkspaceLayoutService::tokenId()`), which opens those and no other page's. It is signed (`WorkspaceTokenService`), not kept in the session, which a page left open outlives; it is worth something for thirty days, to the account it was made for alone (nobody, where the reader was signed in as nobody).

What could not be kept is said at the foot of the board, and tried again every five seconds until it is: until then it is on screen alone, and a page reloaded loses it.

## What a widget keeps of the record

What belongs to the record the board is about rather than to its arrangement — a chart's zoom, where it stood, what was drawn on it — is kept apart from the tree: an arrangement switched, the zone moved, the widget finds it. `workspace.state(key)` reads it, as it was last said; `workspace.saveState(key, value)` says it, kept a moment after the last change (a wheel zooming says so at every notch), `null` forgetting it. The key is the widget's own — a strategy's chart keeps one per market, `chart:<market>`. `WorkspaceSubjectState` (`workspace_subject_state`): `subjectType`/`subjectId` (the board's `subject`, or the `stateSubject` it is handed — `{ entityName: 'strategy_lineage', id: strategy.lineage }`, every version of a record on the same view), `stateKey`, the `value` as JSON; handed with the board (`states`), kept from an `editable` page (`POST _workspace/subject-state/save`, a token made for that record), shared by everyone who opens the record, as its arrangements are. Elsewhere it is kept in the reader's ui state (`ui.workspace.state.<entity>.<id>.<key>`, under the same subject). A board about nothing keeps nothing of it. An application installing the bundle migrates this table too.
