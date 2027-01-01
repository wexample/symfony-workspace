<script>
import ZoneTiling from '@wexample/symfony-design-system/components/zone-tiling/zone-tiling.vue';
import AbstractDesignSystemVueMixin from '@wexample/symfony-design-system/js/Vue/AbstractDesignSystemVueMixin';
import { uiStateGet, uiStateSet } from '@wexample/symfony-design-system/js/Helper/UiStateHelper';
import ChoiceList from '@wexample/symfony-design-system/components/choice-list/choice-list.vue';
import ButtonMenu from '@wexample/symfony-design-system/components/button-menu/button-menu.vue';
import DynamicForm from '@wexample/symfony-design-system/components/form/dynamic-form/dynamic-form.vue';
import ZoneHeadActions from '@wexample/symfony-design-system/components/zone-head-actions/zone-head-actions.vue';
import { flash } from '@wexample/symfony-design-system/js/Helper/FlashHelper';
import { layoutChromeHide } from '@wexample/symfony-design-system/js/Helper/LayoutChromeHelper';
import { loadIntoTarget, TARGET_PANEL } from '@wexample/symfony-design-system/js/Helper/TargetHelper';
import { confirmAskFor } from '@wexample/symfony-design-system/js/Helper/ConfirmHelper';
import { actionItemRun } from '@wexample/symfony-design-system/js/Helper/ActionItemHelper';
import { promiseAllSettledWithin, promiseIsLike } from '@wexample/js-helpers/Helper/Promise';
import DsButton from '@wexample/symfony-design-system/components/button/button.vue';
import { zoneSortNearest } from '../../js/Helper/ZoneHelper';

// From how many widgets the choice of one is narrowed by typing.
const PICKER_FILTER_FROM = 8;

// How long the arrangement settles before it is kept: a seam dragged is one
// change, not one per pixel.
const SAVE_DELAY_MS = 600;

// How long before what could not be kept is tried again.
const SAVE_RETRY_MS = 5000;

// How long an event is waited for once taken, while the widgets that took it
// finish what it asked of them — a slot to load.
const WORKSPACE_TAKEN_TIMEOUT_MS = 8000;

// The event a page sends the board to speak to its widgets, and the one it
// hears them on: `detail` is `{ type, detail }`.
export const WORKSPACE_EMIT_EVENT = 'workspace:emit';
export const WORKSPACE_EVENT = 'workspace:event';

const DOMAIN = 'WexampleSymfonyWorkspaceBundle.components.workspace-board.workspace-board::';

// The address parameter naming the one zone a window shows, opened apart.
export const WORKSPACE_ZONE_PARAMETER = 'workspace_zone';

// The address parameters of the page a panel opens on an event no zone
// took: the widget it shows alone, and the event handed to it (`type`,
// `detail` as JSON). Read by the server (WorkspaceExtension), handed back as
// `opened`.
export const WORKSPACE_WIDGET_PARAMETER = 'workspace_widget';
export const WORKSPACE_EVENT_PARAMETER = 'workspace_event';
export const WORKSPACE_DETAIL_PARAMETER = 'workspace_detail';

// The zone of a board opened on an event: none of the arrangement's.
const OPENED_ZONE_ID = 'workspace-opened';

// The entry each zone's bar offers while the board is arranged: its widget
// in a window of its own.
export const WORKSPACE_ACTION_OPEN_WINDOW = 'workspace:open-window';


// A screen the reader composes: zones cut and sized as in a zone-tiling, each
// showing a widget chosen among those the page offers (WorkspaceWidgetInterface
// on the server, handed as `widgets`), the arrangement kept for everyone who
// opens the page — or in the reader's own state where the page is not
// `editable`. A page keeps several, named, chosen and made from the start of the board's bar.
//
// The widgets speak to each other through the board (`workspace.emit(type,
// detail)`, `workspace.on(type, listener)`), and to the rest of the page: each
// event is told on the board's element (`workspace:event`), and the page
// speaks to them by sending it `workspace:emit`. With `live`, what the server
// publishes about the subject reaches them as the `live` event.
//
// A zone — or a split, for a section — may be about a record of its own
// (`subject`); a widget is handed the nearest one, the board's at the top.
//
// Every widget stands in the same frame — a zone that scrolls —, its root a
// `zone--content` of the design system: the room round it the zone's own, or
// none (`zone--content--flush`) for a widget that insets itself — a stage, a
// thread. A zone opens in a window of its own (`workspace_zone` in the
// address): the same page, its widget alone under the board's bar.
//
// A listener returns `true` when it shows what the event names — a slot's
// editor, the slot —; a widget only following it, or pinned to something
// else, returns nothing. Told with `{ nearest: true }`, it is for one of them
// alone: asked one after the other, the nearest zone first, until one takes
// it. An event told with `{ open: true }` that no zone
// takes opens the widget offered that is opened by it (`opens`, WorkspaceWidgetOpeningInterface) in a panel: the same page,
// the widget alone under the board's bar (`opened`), handed the event as its
// zone would have heard it, kept with nothing. Told with `{ apart: true }` —
// a key held on the click —, it is opened so whatever the zones show. A
// widget opened so speaks to the page's board too: what it tells, the
// board's zones hear (`workspace:event` of a board of the same key). The zones that took it flash a
// moment — the reader sees what answered, even what showed it already: each
// zone's widget is handed the board's words bound to its zone (`apiFor`).
export default {
  template: '#vue-template-wexample-symfony-workspace-bundle-components-workspace-board-workspace-board',

  mixins: [AbstractDesignSystemVueMixin],

  components: {
    DsButton,
    ButtonMenu,
    ChoiceList,
    DynamicForm,
    ZoneHeadActions,
    ZoneTiling
  },

  props: {
    layoutKey: {
      type: String,
      required: true
    },
    // { entityName, id }: what the whole board is about.
    subject: {
      type: Object,
      default: null
    },
    // { entityName, id }: what the arrangement is kept under — the subject,
    // unless the page names another: a record's lineage, its versions sharing
    // one arrangement.
    layoutSubject: {
      type: Object,
      default: null
    },
    // { entityName, id }: what its widgets' states are kept under — the
    // subject, unless the page names another: a record's lineage, its
    // versions sharing one view.
    stateSubject: {
      type: Object,
      default: null
    },
    // Several arrangements kept by name, picked in its bar; off, the page's
    // one alone, nothing to pick.
    arrangements: {
      type: Boolean,
      default: true
    },
    // The density the board reads at — `fat`, `default`, `slim` (the design
    // system's) —, whatever the page's; the page's when left null.
    density: {
      type: String,
      default: null
    },
    // The title of the window while the arrangement shown has a name, which
    // stands for `%name%`; the page's own when it has none, or when left null.
    windowTitle: {
      type: String,
      default: null
    },
    // [{ name, label, description, icon, view, sizing, settingsForm }]:
    // `sizing`, how a widget sizes its zone itself
    // (WorkspaceWidgetSizingInterface); `settingsForm`, the form of its own
    // settings (WorkspaceWidgetSettingsInterface).
    widgets: {
      type: Array,
      default: () => []
    },
    // The arrangement kept, or the page's own; none, a single empty zone.
    layout: {
      type: Object,
      default: null
    },
    // The page's own arrangement, shown again once none is kept.
    defaultLayout: {
      type: Object,
      default: null
    },
    // Whether whoever reads the board may change its widgets' settings,
    // from an icon in their zone.
    configurable: {
      type: Boolean,
      default: true
    },
    saveUrl: {
      type: String,
      default: null
    },
    // The arrangements the page keeps, `[{ id, name }]`, the
    // one shown (`layoutId`, none before the first is kept), and where they
    // are made, chosen, renamed and deleted (`{ create, select, rename,
    // delete }`).
    layouts: {
      type: Array,
      default: () => []
    },
    layoutId: {
      type: String,
      default: null
    },
    layoutUrls: {
      type: Object,
      default: null
    },
    saveToken: {
      type: String,
      default: null
    },
    // What its widgets keep of the record it is about, whatever the
    // arrangement — a chart's view and drawings —, by the name each keeps it
    // under (WorkspaceSubjectState); where it is kept, and the
    // token for it, on an `editable` page. The reader's ui state otherwise.
    states: {
      type: Object,
      default: () => ({})
    },
    stateUrl: {
      type: String,
      default: null
    },
    stateToken: {
      type: String,
      default: null
    },
    flush: {
      type: Boolean,
      default: false
    },
    // What the page does from the board's bar, beside arranging it — a
    // download, an action posted, a panel opened —, in a menu at its end:
    // button-menu's items (`href`, `method`, `token`, `target`…), or
    // `{ value, icon, label, url }`, an item with a `url` going there.
    menu: {
      type: Array,
      default: () => []
    },
    // What the page does from the board's bar, each an icon of its own
    // before arranging it: `{ icon, label, pressed }` and what it does —
    // `href`, `target`, `method`, `token`, `confirm` (ActionItemHelper).
    actions: {
      type: Array,
      default: () => []
    },
    live: {
      type: Boolean,
      default: false
    },
    // The bar over the whole board — what all its widgets share, chosen once:
    // `{ view }`. What it holds reaches every widget as its `scope`, and is
    // kept with the arrangement.
    toolbar: {
      type: Object,
      default: null
    },
    // What the page hands every widget besides the subject — the addresses
    // and ids a widget of this page reads —, as the widget's `context`.
    context: {
      type: Object,
      default: () => ({})
    },
    // `(zone, items, board) => items`: the page's own entries in a zone's menu.
    zoneMenu: {
      type: Function,
      default: null
    },
    // `{ widget, type, detail }`: the widget this board shows alone — opened
    // in a panel on an event no zone took —, and that event.
    opened: {
      type: Object,
      default: null
    }
  },

  data() {
    return {
      // The page's header and footer put away, the board taking their room:
      // kept for every board of its kind (`ui.workspace.chrome.<layoutKey>`).
      chromeHidden: false,
      // What is kept: `{ tree, values }` — the arrangement, and what the bar
      // holds. An arrangement kept before the bar was is the tree alone.
      ...this.readKept(this.saveUrl ? this.layout : uiStateGet(this.app, this.stateKey(), this.layout)),
      // The board being arranged: its zones offer what can be done to them.
      editing: false,
      // The zones showing their widget's settings in its place, by their id.
      settingsOpen: {},
      layoutList: [...this.layouts],
      currentLayoutId: this.layoutId,
      // The window's title as the page gave it.
      pageTitle: document.title,
      // An arrangement being named in the bar: `{ mode: 'create'|'rename', value }`.
      naming: null,
      // What could not be kept, tried again until it is: the arrangement,
      // or what a widget keeps of the record, by its name.
      unkept: [],
      // The widgets' vues are loaded with the page, after the board may have
      // drawn: they are looked for once the app says everything is in.
      widgetsReady: false,
      // The zone this window shows alone, opened apart from the board.
      soloZoneId: new URLSearchParams(window.location.search).get(WORKSPACE_ZONE_PARAMETER),
      // The widget this board shows alone, opened on an event: a zone of
      // its own, kept with nothing.
      openedZone: this.opened ? { id: OPENED_ZONE_ID, widget: this.opened.widget, config: {} } : null
    };
  },

  computed: {
    widgetsByName() {
      return Object.fromEntries(this.widgets.map((widget) => [widget.name, widget]));
    },

    // What is done to the arrangements, in the menu beside their field.
    layoutMenuItems() {
      return [
        { value: 'create', label: this.t('layouts.create'), icon: 'ph:bold/plus' },
        { value: 'rename', label: this.t('layouts.rename'), icon: 'ph:bold/pencil-simple' },
        // The page's own, never kept, has nothing to delete.
        ...(this.currentLayoutId
          ? [{ value: 'delete', label: this.t('layouts.delete'), icon: 'ph:bold/trash' }]
          : [])
      ];
    },

    currentLayoutName() {
      return this.layoutList.find((layout) => layout.id === this.currentLayoutId)?.name || null;
    },

    // Arranging the board, then the page's own actions.
    boardMenuItems() {
      return this.menu;
    },

    // The widgets as the choice list reads them, by their name.
    pickerChoices() {
      return this.widgets.map((widget) => ({
        value: widget.name,
        label: widget.label,
        icon: widget.icon,
        description: widget.description
      }));
    },

    pickerFilterFrom() {
      return PICKER_FILTER_FROM;
    },

    // The zone shown alone, while it still is one of the board's; gone from
    // it, the board whole.
    soloZone() {
      if (this.openedZone) {
        return this.openedZone;
      }

      return this.soloZoneId && this.tree ? this.findZone(this.tree, this.soloZoneId) : null;
    },

    // This page without the zone it shows alone.
    boardUrl() {
      const url = new URL(window.location.href);
      [WORKSPACE_ZONE_PARAMETER, WORKSPACE_WIDGET_PARAMETER, WORKSPACE_EVENT_PARAMETER, WORKSPACE_DETAIL_PARAMETER]
        .forEach((parameter) => url.searchParams.delete(parameter));

      return url.toString();
    },

    // Each zone's subject, the nearest one above it holding.
    subjects() {
      const subjects = {};
      const walk = (node, inherited) => {
        const subject = node.subject ?? inherited;

        subjects[node.id] = subject;
        (node.children ?? []).forEach((child) => walk(child, subject));
      };

      if (this.tree) {
        walk(this.tree, this.subject);
      }

      return subjects;
    }
  },

  created() {
    this.listeners = new Map();
    // The zone each listener speaks for, when a zone's widget took it.
    this.listenerZones = new WeakMap();
    this.zoneApis = new Map();
    // What each zone's widget has to do once removed for good (`onRemove`).
    this.removals = new Map();
    // The event this board was opened on, for the first to listen for it.
    this.openedEvent = this.opened?.type ? { type: this.opened.type, detail: this.opened.detail } : null;
    this.definitions = {};
    this.saveTimer = null;
    // What the widgets keep of the subject as they last said it, and the
    // keeping of each under way: a widget mounted again reads its own last.
    this.subjectStates = { ...(this.states ?? {}) };
    this.stateTimers = new Map();
    this.retryTimers = new Map();
    // What a widget is handed to speak through: the board's words, not the
    // board itself.
    this.api = Object.freeze({
      layoutKey: this.layoutKey,
      emit: (type, detail, options) => this.emit(type, detail, options),
      on: (type, listener) => this.on(type, listener),
      updateConfig: (zoneId, config) => this.updateZone(zoneId, { config }),
      // What the bar holds, kept with the arrangement.
      updateValues: (values) => this.onValuesChange(values),
      // What a widget keeps of the record the board is about, by a name of
      // its own — `chart:<market>` —, whatever the arrangement: read as it
      // was last said, kept once it settles (`saveState`, null forgetting it).
      state: (key) => this.subjectState(key),
      saveState: (key, value) => this.saveSubjectState(key, value)
    });
  },

  watch: {
    currentLayoutName: {
      immediate: true,
      handler(name) {
        if (this.windowTitle) {
          document.title = name ? this.windowTitle.replace('%name%', () => name) : this.pageTitle;
        }
      }
    }
  },

  mounted() {
    this.runWhenAppReady(() => {
      this.widgetsReady = true;
    });
    this.setChromeHidden(uiStateGet(this.app, this.chromeStateKey(), false), false);
    this.$el.addEventListener(WORKSPACE_EMIT_EVENT, this.onPageEmit);
    document.addEventListener(WORKSPACE_EVENT, this.onOtherBoardEvent);

    if (this.live && this.subject) {
      this.app.services.liveUpdates?.connectToEntity({
        entityName: this.subject.entityName,
        id: this.subject.id,
        owner: this,
        onMessage: (connection, payload) => this.emit('live', payload)
      });
    }
  },

  beforeUnmount() {
    layoutChromeHide(false);
    this.$el.removeEventListener(WORKSPACE_EMIT_EVENT, this.onPageEmit);
    document.removeEventListener(WORKSPACE_EVENT, this.onOtherBoardEvent);
    this.app.services.liveUpdates?.disconnectOwner(this);
    window.clearTimeout(this.saveTimer);
    this.isLeft = true;
    this.retryTimers.forEach((timer) => window.clearTimeout(timer));
    // What was said and not kept yet, kept now: the page is left.
    [...this.stateTimers.keys()].forEach((key) => this.keepSubjectState(key));
  },

  methods: {
    chromeStateKey() {
      return `ui.workspace.chrome.${this.layoutKey}`;
    },

    // The page's header and footer put away or shown again, and kept so.
    setChromeHidden(hidden, keep = true) {
      this.chromeHidden = Boolean(hidden);
      layoutChromeHide(this.chromeHidden);

      if (keep) {
        uiStateSet(this.app, this.chromeStateKey(), this.chromeHidden);
      }
    },

    t(key, args) {
      return this.trans(`${DOMAIN}${key}`, args);
    },

    renderIcon(name) {
      return name ? this.app.getServiceOrFail('icon').icon(name) : '';
    },

    subjectState(key) {
      if (!(key in this.subjectStates) && !this.stateUrl && this.keptStateSubject()) {
        this.subjectStates[key] = uiStateGet(this.app, this.subjectStateKey(key), null);
      }

      return this.subjectStates[key] ?? null;
    },

    // Kept a moment after the last change — a chart zoomed with the wheel
    // says so at every notch —, one keeping per name.
    saveSubjectState(key, value) {
      this.subjectStates[key] = value;

      if (!this.keptStateSubject()) {
        return;
      }

      window.clearTimeout(this.stateTimers.get(key));
      this.stateTimers.set(key, window.setTimeout(() => this.keepSubjectState(key), 800));
    },

    keepSubjectState(key) {
      window.clearTimeout(this.stateTimers.get(key));
      this.stateTimers.delete(key);
      const value = this.subjectStates[key] ?? null;

      if (!this.stateUrl) {
        uiStateSet(this.app, this.subjectStateKey(key), value);

        return;
      }

      const kept = this.keptStateSubject();
      const body = JSON.stringify({ subjectType: kept.entityName, subjectId: kept.id, key, value });

      void fetch(this.stateUrl, {
        method: 'POST',
        // Sent even as the page is left, as far as the browser carries it.
        keepalive: body.length < 60000,
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': this.stateToken ?? '' },
        body
      })
        .then((response) => response.ok, () => false)
        .then((ok) => this.tellKept(`state:${key}`, ok, () => this.keepSubjectState(key)));
    },

    // Whether `what` was kept: said while it is not, and tried again.
    tellKept(what, kept, retry) {
      window.clearTimeout(this.retryTimers.get(what));
      this.retryTimers.delete(what);
      this.unkept = this.unkept.filter((item) => item !== what);

      if (!kept && !this.isLeft) {
        this.unkept.push(what);
        this.retryTimers.set(what, window.setTimeout(retry, SAVE_RETRY_MS));
      }
    },

    subjectStateKey(key) {
      const kept = this.keptStateSubject();

      return ['ui.workspace.state', kept.entityName, kept.id, key].join('.');
    },

    keptStateSubject() {
      return this.stateSubject ?? this.subject;
    },

    stateKey() {
      const kept = this.layoutSubject ?? this.subject;

      return ['ui.workspace.layout', this.layoutKey, kept?.entityName, kept?.id]
        .filter((part) => part !== undefined && part !== null)
        .join('.');
    },

    // The vue of a widget, as the loader registered it: the page required it.
    // Asked before its script is in, it is not there yet, and asked again
    // once the app is ready.
    widgetComponent(name) {
      return this.vueComponent(this.widgetsByName[name]);
    },

    toolbarComponent() {
      return this.vueComponent(this.toolbar);
    },

    // `view` resolved by the server as the loader registers it.
    vueComponent(item) {
      if (!item || !this.widgetsReady) {
        return null;
      }

      const { view } = item;

      if (!this.definitions[view] && this.app.getBundleClassDefinition(`vue:${view}`)) {
        this.definitions[view] = this.app
          .getServiceOrFail('vue')
          .initComponent(view, this.rootComponent);
      }

      return this.definitions[view] ?? null;
    },

    // What an agent reads (`workspace-board.ai.yml`): the zones and the
    // widget each shows, the arrangements; what this board is for, a
    // contract of the page's extending it (`agentContract`).
    getAgentLabel() {
      return this.layoutKey;
    },

    getAgentState() {
      const shown = this.agentZones().filter((zone) => zone.widget);
      const current = this.layoutList.find((layout) => layout.id === this.currentLayoutId);

      return {
        ...(current ? { arrangement: this.layoutLabel(current) } : {}),
        widgets: shown.map((zone) => this.widgetsByName[zone.widget]?.label ?? zone.widget),
        ...(this.soloZone ? { alone: true } : {}),
        ...(this.editing ? { arranging: true } : {})
      };
    },

    getAgentFrameElement() {
      return this.$el;
    },

    // What the user does not see now is not given to the agent: the board's
    // bar under a widget opened in a panel, the widgets while the screen is
    // arranged — kept drawn, hidden, so they keep their state (zone-tiling).
    isAgentChildShown(child) {
      if (this.openedZone && this.$refs.bar?.contains(child.el)) {
        return false;
      }

      return !(this.editing && this.inZoneContent(child.el));
    },

    // A widget pointed at while the screen is arranged: arranging is done, as
    // the user would leave it to see the widgets again.
    async revealAgentChild(child) {
      if (this.editing && this.inZoneContent(child.el)) {
        this.editing = false;
        await this.$nextTick();
      }
    },

    inZoneContent(el) {
      const content = el?.closest('.zone-tiling--content');

      return Boolean(content && this.$el.contains(content));
    },

    getAgentActions() {
      return {
        widgets: () => {
          const zones = this.agentZones();
          const shown = new Set(zones.map((zone) => zone.widget).filter(Boolean));

          return {
            zones: zones.map((zone) => ({
              zone: zone.id,
              widget: zone.widget ?? null,
              label: this.widgetsByName[zone.widget]?.label ?? null,
              ...(this.widgetsByName[zone.widget]?.description ? { shows: this.widgetsByName[zone.widget].description } : {}),
              ...(this.subjects[zone.id] && this.subjects[zone.id] !== this.subject ? { about: this.subjects[zone.id] } : {})
            })),
            offered: this.widgets
              .filter((widget) => !shown.has(widget.name))
              .map((widget) => ({ widget: widget.name, label: widget.label })),
            ...(this.soloZone ? { alone: true } : {})
          };
        },
        layouts: () => this.layoutList.map((layout) => ({
          layout: this.layoutLabel(layout),
          current: layout.id === this.currentLayoutId
        }))
      };
    },

    // The zones shown — the one alone in the window when it is —, the
    // arrangement's leaves: a split holds zones, a zone holds a widget.
    agentZones() {
      const zones = [];
      const walk = (node) => {
        if (!node) {
          return;
        }

        if (node.children?.length) {
          node.children.forEach(walk);
        } else {
          zones.push(node);
        }
      };

      walk(this.soloZone ?? this.tree);

      return zones;
    },

    // A zone showing a widget offered: drawn, or about to be.
    showsWidget(zone) {
      return Boolean(zone.widget && this.widgetsByName[zone.widget]);
    },

    // What a zone is called while the board is arranged: its widget's name.
    zoneLabel(zone) {
      return this.widgetsByName[zone.widget]?.label ?? null;
    },

    // How the widget a zone shows sizes it, if it does: `{ height: 'content' }`.
    // Not while the board is arranged: the zone shows the widgets to choose
    // from, not its widget, and is sized by hand like any other.
    zoneSizing(zone) {
      return this.editing ? null : this.widgetsByName[zone.widget]?.sizing ?? null;
    },

    // The form of the settings of the widget a zone shows, if it has some.
    settingsFormOf(zone) {
      return this.widgetsByName[zone.widget]?.settingsForm ?? null;
    },

    // Whether a zone offers its widget's settings: it has some, and whoever
    // reads the board may change them (`configurable`).
    configurableZone(zone) {
      return this.configurable && Boolean(this.settingsFormOf(zone));
    },

    openSettings(zone) {
      this.settingsOpen = { ...this.settingsOpen, [zone.id]: true };
    },

    closeSettings(zone) {
      const { [zone.id]: closed, ...open } = this.settingsOpen;
      this.settingsOpen = open;
    },

    // Its settings validated by their form's processor: kept with the zone,
    // read by its widget, shown again.
    saveSettings(zone, { values }) {
      this.updateZone(zone.id, { config: { ...(zone.config || {}), settings: values } });
      this.closeSettings(zone);
    },

    // A widget taken for a zone, by its name.
    async pick(zone, name) {
      if (name && name !== zone.widget && await this.removeWidgets([zone])) {
        this.updateZone(zone.id, { widget: name, config: {} });
      }
    },

    // Widgets about to go for good — their zone closed, another one taken in
    // their place —: what would be lost with them asked first, then each told.
    // Whether they may go.
    async removeWidgets(zones) {
      const removals = this.removalsOf(zones);

      if (!(await this.confirmRemoval(removals))) {
        return false;
      }

      removals.forEach((removal) => removal.removed?.());

      return true;
    },

    removalsOf(zones) {
      return zones.flatMap((zone) => [...(this.removals.get(zone.id) ?? [])]);
    },

    // One question for all of them, the same warning said once, after the
    // caller's own (`message`); nothing to say, nothing asked.
    async confirmRemoval(removals, message = null, accept = null) {
      const messages = new Set([message, ...removals.map((removal) => removal.warning?.())].filter(Boolean));

      if (!messages.size) {
        return true;
      }

      const question = document.createElement('span');

      question.dataset.confirmMessage = [...messages].join(' ');

      if (accept) {
        question.dataset.confirmAccept = accept;
      }

      return confirmAskFor(this.app, question);
    },

    // A zone's bar while the board is arranged: its widget opened apart
    // first, once it has one, then what the tiling and the page offer.
    zoneMenuItems(zone, items) {
      const own = this.showsWidget(zone) ? [{
        value: WORKSPACE_ACTION_OPEN_WINDOW,
        icon: 'ph:bold/arrow-square-out',
        label: this.t('zone.open_window'),
        run: () => window.open(this.zoneUrl(zone), '_blank', 'noopener')
      }, { separator: true }] : [];
      const all = [...own, ...items];

      return this.zoneMenu ? this.zoneMenu(zone, all, this.api) : all;
    },

    zoneUrl(zone) {
      const url = new URL(window.location.href);
      url.searchParams.set(WORKSPACE_ZONE_PARAMETER, zone.id);

      return url.toString();
    },

    findZone(node, id) {
      if (node.id === id) {
        return node;
      }

      for (const child of node.children ?? []) {
        const found = this.findZone(child, id);

        if (found) {
          return found;
        }
      }

      return null;
    },

    // What a zone carries changed: through the tiling, or — a zone shown
    // alone, with no tiling — in the tree itself.
    updateZone(zoneId, patch) {
      if (zoneId === this.openedZone?.id) {
        this.openedZone = { ...this.openedZone, ...patch };

        return;
      }

      if (this.$refs.tiling) {
        this.$refs.tiling.update(zoneId, patch);

        return;
      }

      const tree = JSON.parse(JSON.stringify(this.tree));
      const zone = this.findZone(tree, zoneId);

      if (zone) {
        Object.assign(zone, patch);
        this.onTreeChange(tree);
      }
    },

    readKept(kept) {
      return kept && 'tree' in kept
        ? { tree: kept.tree, values: kept.values ?? {} }
        : { tree: kept, values: {} };
    },

    onTreeChange(tree) {
      this.tree = tree;
      this.scheduleSave();
      this.emit('layout', tree);
    },

    onValuesChange(values) {
      this.values = values;
      this.scheduleSave();
      this.emit('values', values);
    },

    scheduleSave() {
      window.clearTimeout(this.saveTimer);
      this.saveTimer = window.setTimeout(() => {
        this.saveTimer = null;
        this.save();
      }, SAVE_DELAY_MS);
    },

    // Kept for everyone where the page is `editable`, in the reader's own
    // state otherwise. A failed save loses nothing on screen, and is told: the
    // page reloaded would.
    async save() {
      if (!this.saveUrl) {
        uiStateSet(this.app, this.stateKey(), { tree: this.tree, values: this.values });

        return;
      }

      try {
        const layout = await this.postLayout(this.saveUrl, {
          ...this.layoutScope(),
          id: this.currentLayoutId,
          tree: { tree: this.tree, values: this.values }
        });

        this.knowLayout(layout);
        this.tellKept('layout', true);
      } catch {
        this.tellKept('layout', false, () => this.save());
      }
    },

    // What is kept now, rather than once it settles: before another
    // arrangement is shown.
    async saveNow() {
      if (this.saveTimer) {
        window.clearTimeout(this.saveTimer);
        this.saveTimer = null;
        await this.save();
      }
    },

    layoutScope() {
      const kept = this.layoutSubject ?? this.subject;

      return {
        layoutKey: this.layoutKey,
        subjectType: kept?.entityName ?? null,
        subjectId: kept?.id ?? null
      };
    },

    async postLayout(url, payload) {
      const response = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': this.saveToken ?? '' },
        body: JSON.stringify(payload)
      });

      if (!response.ok) {
        throw new Error(`The arrangement could not be kept (${response.status}).`);
      }

      return response.json();
    },

    // An arrangement the server answered with: the one shown, listed.
    knowLayout(layout) {
      if (!layout?.id) {
        return;
      }

      this.currentLayoutId = layout.id;
      this.layoutList = this.layoutList.some((item) => item.id === layout.id)
        ? this.layoutList.map((item) => (item.id === layout.id ? { id: layout.id, name: layout.name } : item))
        : [...this.layoutList, { id: layout.id, name: layout.name }];
    },

    // Its tree and what its bar holds drawn, as when the page opens on it.
    showLayout(layout) {
      const kept = this.readKept(layout.tree);

      this.knowLayout(layout);
      this.tree = kept.tree;
      this.values = kept.values;
      this.emit('layout', this.tree);
      this.emit('values', this.values);
    },

    layoutLabel(layout) {
      return layout.name || this.t('layouts.unnamed');
    },

    async selectLayout(id) {
      if (!id || id === this.currentLayoutId) {
        return;
      }

      await this.saveNow();
      this.showLayout(await this.postLayout(this.layoutUrls.select, { ...this.layoutScope(), id }));
    },

    runAction(action) {
      actionItemRun(this.app, action);
    },

    onBoardMenu(item) {
      if (item.url) {
        // A download, or the page's other address: the board stays.
        window.location.assign(item.url);
      }
    },

    onLayoutMenu(item) {
      if (item.value === 'delete') {
        this.deleteLayout();

        return;
      }

      const current = this.layoutList.find((layout) => layout.id === this.currentLayoutId);

      this.naming = { mode: item.value, value: item.value === 'rename' ? (current?.name ?? '') : '' };
      this.$nextTick(() => this.$refs.namingInput?.focus());
    },

    // The one shown, asked first; then the one the server chose among those
    // left, or the page's own.
    async deleteLayout() {
      const id = this.currentLayoutId;
      const removals = this.removalsOf(this.tree ? this.agentZones() : []);
      const message = this.t('layouts.delete_confirm', {
        '%name%': this.layoutLabel(this.layoutList.find((layout) => layout.id === id) ?? {})
      });

      if (!(await this.confirmRemoval(removals, message, this.t('layouts.delete')))) {
        return;
      }

      // What was still to be kept of it goes with it.
      window.clearTimeout(this.saveTimer);
      this.saveTimer = null;

      const { current } = await this.postLayout(this.layoutUrls.delete, { ...this.layoutScope(), id });

      removals.forEach((removal) => removal.removed?.());
      this.layoutList = this.layoutList.filter((layout) => layout.id !== id);
      this.currentLayoutId = null;
      this.showLayout(current ?? { tree: this.defaultLayout });
    },

    // A new arrangement, empty, or the one shown renamed; the one shown is
    // kept first when it never was, so that it stays in the list.
    async submitNaming() {
      const { mode, value } = this.naming;

      this.naming = null;

      if (mode === 'create') {
        if (this.currentLayoutId) {
          await this.saveNow();
        } else {
          window.clearTimeout(this.saveTimer);
          this.saveTimer = null;
          await this.save();
        }

        this.showLayout(await this.postLayout(this.layoutUrls.create, {
          ...this.layoutScope(),
          name: value,
          tree: { tree: null, values: {} }
        }));

        return;
      }

      if (!this.currentLayoutId) {
        window.clearTimeout(this.saveTimer);
        await this.save();
      }

      this.knowLayout(await this.postLayout(this.layoutUrls.rename, {
        ...this.layoutScope(),
        id: this.currentLayoutId,
        name: value
      }));
    },

    // Told to the widgets listening, then to the page; taken by none of
    // them and told to `open`, the widget opened by it in a panel. Whether a
    // widget took it — once those that took it have done what it asked of
    // them (`tell`), or have been waited for long enough. `from`, the zone
    // telling it.
    async emit(type, detail, { open = false, apart = false, nearest = false } = {}, from = null) {
      // Wanted apart: the widget opened by it, whatever the zones show.
      if (apart && this.widgets.some((item) => (item.opens ?? []).includes(type))) {
        this.openPanel(type, detail);

        return true;
      }

      const { taken, pending } = this.tell(type, detail, nearest, from);

      this.$el?.dispatchEvent(new CustomEvent(WORKSPACE_EVENT, {
        bubbles: true,
        detail: { layoutKey: this.layoutKey, type, detail, nearest }
      }));

      if (open && !taken) {
        this.openPanel(type, detail);
      }

      await promiseAllSettledWithin(pending, WORKSPACE_TAKEN_TIMEOUT_MS);

      return taken;
    },

    // Told to the widgets listening: taken when one of them shows it —
    // answering `true`, or a promise kept once it has done what it was told,
    // a slot loaded —, the zones that did flashed. Whether one took it, and
    // what is still being done. For the nearest alone (`nearest`), nobody is
    // asked past the first to take it.
    tell(type, detail, nearest = false, from = null) {
      const zones = [];
      const pending = [];

      const listeners = [...(this.listeners.get(type) ?? [])];

      for (const listener of nearest ? this.sortNearest(listeners, from) : listeners) {
        const answer = listener(detail);

        if (answer === true || promiseIsLike(answer)) {
          zones.push(this.listenerZones.get(listener) ?? null);
        }

        if (promiseIsLike(answer)) {
          pending.push(answer);
        }

        if (nearest && zones.length) {
          break;
        }
      }

      this.flashZones(zones.filter(Boolean));

      return { taken: zones.length > 0, pending };
    },

    // By how near their zones are to the one telling, as they are on screen;
    // as they came when none is: the page speaking, a zone alone.
    sortNearest(listeners, from) {
      const boxOf = (zoneId) => (zoneId ? this.zoneElement(zoneId)?.getBoundingClientRect() ?? null : null);
      const box = boxOf(from);

      return box ? zoneSortNearest(listeners, box, (listener) => boxOf(this.listenerZones.get(listener))) : listeners;
    },

    zoneElement(id) {
      return this.$el?.querySelector(`[data-zone-id="${CSS.escape(id)}"]`);
    },

    // Once they have drawn what they took: a zone of the board, not one
    // alone in its window — nothing beside it to tell it from.
    flashZones(zoneIds) {
      if (!zoneIds.length || this.soloZone) {
        return;
      }

      this.$nextTick(() => zoneIds.forEach((id) => {
        flash(this.zoneElement(id));
      }));
    },

    // The board's words for the widget of one zone: what it listens to, and
    // what it does once removed, is known as that zone's.
    apiFor(zoneId) {
      if (!this.zoneApis.has(zoneId)) {
        this.zoneApis.set(zoneId, Object.freeze({
          ...this.api,
          emit: (type, detail, options) => this.emit(type, detail, options, zoneId),
          on: (type, listener) => this.on(type, listener, zoneId),
          onRemove: (removal) => this.onRemove(zoneId, removal)
        }));
      }

      return this.zoneApis.get(zoneId);
    },

    // A widget holding something outside the page — a process, a session —:
    // `{ warning, removed }`, both optional. `warning()` says what is lost with
    // it, or nothing; `removed()` lets go of it. Only when it goes for good:
    // not when the page is left, another arrangement shown or the zone moved,
    // where the widget is only unmounted. Returns what forgets it.
    onRemove(zoneId, removal) {
      if (!this.removals.has(zoneId)) {
        this.removals.set(zoneId, new Set());
      }

      this.removals.get(zoneId).add(removal);

      return () => this.removals.get(zoneId)?.delete(removal);
    },

    // Returns what stops listening; a widget calls it as it goes. The event
    // this board was opened on reaches the first to listen for it.
    on(type, listener, zoneId = null) {
      if (zoneId) {
        this.listenerZones.set(listener, zoneId);
      }

      if (!this.listeners.has(type)) {
        this.listeners.set(type, new Set());
      }

      this.listeners.get(type).add(listener);

      if (this.openedEvent?.type === type) {
        const { detail } = this.openedEvent;

        this.openedEvent = null;
        queueMicrotask(() => listener(detail));
      }

      return () => this.listeners.get(type)?.delete(listener);
    },

    // The widget offered that is opened by the event, alone in a panel —
    // this page, asked to draw it alone —; none, nothing.
    openPanel(type, detail) {
      const widget = this.widgets.find((item) => (item.opens ?? []).includes(type));

      if (!widget) {
        return;
      }

      const url = new URL(this.boardUrl);
      url.searchParams.set(WORKSPACE_WIDGET_PARAMETER, widget.name);
      url.searchParams.set(WORKSPACE_EVENT_PARAMETER, type);
      url.searchParams.set(WORKSPACE_DETAIL_PARAMETER, JSON.stringify(detail ?? null));

      loadIntoTarget(this.app, TARGET_PANEL, url.toString());
    },

    // What a board of the same page key told — a widget opened apart, in a
    // panel —, heard by this one's zones; not its own, not told back.
    onOtherBoardEvent(event) {
      if (this.opened || this.$el?.contains(event.target) || event.detail?.layoutKey !== this.layoutKey || !event.detail?.type) {
        return;
      }

      this.tell(event.detail.type, event.detail.detail, event.detail.nearest);
    },

    onPageEmit(event) {
      if (event.detail?.type) {
        // Not told back to the page: it is the page speaking.
        (this.listeners.get(event.detail.type) ?? []).forEach((listener) => listener(event.detail.detail));
      }
    }
  }
};
</script>
