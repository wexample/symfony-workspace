<?php

namespace Wexample\SymfonyWorkspace\Twig;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use Wexample\SymfonyWorkspace\Controller\WorkspaceLayoutController;
use Wexample\SymfonyWorkspace\Controller\WorkspaceSubjectStateController;
use Wexample\SymfonyWorkspace\Service\WorkspaceLayoutService;
use Wexample\SymfonyWorkspace\Service\WorkspaceSubjectStateService;
use Wexample\SymfonyWorkspace\Service\WorkspaceWidgetRegistry;

/**
 * What a page hands a workspace board:
 *
 *   {{ vue(render_pass, '@WexampleSymfonyWorkspaceBundle/components/workspace-board',
 *       workspace_board('project-dashboard', { subject: { entityName: 'project', id: project.id },
 *         widgets: ['traffic', 'errors'], layout: default_tree })) }}
 *
 * `layoutSubject` keeps the arrangement under something else than the
 * subject — `{ entityName: 'scenario_lineage', id: scenario.lineage }`: one
 * arrangement for every version of a record. `stateSubject` does the same
 * for what its widgets keep of it — a chart's view, its drawings.
 *
 * `editable` lets whoever reads the page change its arrangements for everyone:
 * the page's to say, the application knowing who it opens it to. Off, each
 * keeps their own to themselves. What allows it is a token made for this
 * page's arrangements alone, the only thing the server asks for.
 *
 * `density` sets the board at a density of its own — `slim` in a page read
 * at the default —: everything it holds, its bar and its widgets, spends
 * from that scale (the design system's `is-density-<name>`).
 *
 * The board requires the vues of the widgets it is handed, so a widget it
 * offers is one it can draw.
 *
 * A page asked with `workspace_widget` — the board opening, in a panel, the
 * widget an event no zone took opens — draws that widget alone, handed the
 * event (`workspace_event`, `workspace_detail` as JSON).
 */
class WorkspaceExtension extends AbstractExtension
{
    public const string PARAMETER_WIDGET = 'workspace_widget';
    public const string PARAMETER_EVENT = 'workspace_event';
    public const string PARAMETER_DETAIL = 'workspace_detail';

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly WorkspaceWidgetRegistry $widgetRegistry,
        private readonly WorkspaceLayoutService $layoutService,
        private readonly WorkspaceSubjectStateService $subjectStates,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('workspace_board', $this->workspaceBoard(...)),
            new TwigFunction('workspace_opened_widget', $this->openedWidget(...)),
        ];
    }

    /**
     * The props of a board: its key, what it is about, the widgets it offers,
     * the arrangement chosen last — or the page's `layout` —, and where to
     * keep it for everyone (`editable`).
     */
    public function workspaceBoard(string $layoutKey, array $options = []): array
    {
        $subject = $options['subject'] ?? null;
        // What the arrangement is kept under, when it is not the subject: a
        // record's lineage rather than one version of it, so that every
        // version opens on the same arrangement (`layoutSubject`).
        $layoutSubject = $options['layoutSubject'] ?? $subject;
        $subjectType = $layoutSubject['entityName'] ?? null;
        $subjectId = isset($layoutSubject['id']) ? (string) $layoutSubject['id'] : null;
        $editable = ($options['editable'] ?? false) === true;
        $current = $this->layoutService->findCurrent($layoutKey, $subjectType, $subjectId);
        // What its widgets' states are kept under, when it is not the
        // subject: a record's lineage, its versions sharing one view.
        $stateSubject = $options['stateSubject'] ?? $subject;
        $keepsStates = $editable && isset($stateSubject['entityName'], $stateSubject['id']);

        return [
            'layoutKey' => $layoutKey,
            'subject' => $subject,
            'layoutSubject' => $layoutSubject,
            'stateSubject' => $stateSubject,
            'widgets' => $this->widgetRegistry->describe(
                $this->widgetRegistry->getWidgets($options['widgets'] ?? null)
            ),
            // The bar over the board, the page's own (`{ view }`): its vue is
            // handed `values`, `subject`, `context` and `workspace`.
            'toolbar' => $this->widgetRegistry->describeToolbar($options['toolbar'] ?? null),
            'layout' => $current?->getTree() ?? ($options['layout'] ?? null),
            // The page's own arrangement, shown again once none is kept.
            'defaultLayout' => $options['layout'] ?? null,
            'saveUrl' => $editable
                ? $this->urlGenerator->generate('workspace_layout_'.WorkspaceLayoutController::ROUTE_SAVE)
                : null,
            // The arrangements the page keeps — the one shown among them —,
            // and where they are made, chosen, renamed and deleted; none offered when
            // the page wants one alone (`arrangements: false`).
            'arrangements' => $options['arrangements'] ?? true,
            // The title of the window while the arrangement shown has a name,
            // `%name%` standing for it: tabs open on several are told apart.
            'windowTitle' => $options['windowTitle'] ?? null,
            // The density the board reads at, whatever the page's (`density`:
            // fat, default, slim); the page's when none is said.
            'density' => $options['density'] ?? null,
            'layouts' => $editable ? $this->layoutService->describeAll($layoutKey, $subjectType, $subjectId) : [],
            'layoutId' => $current ? (string) $current->getId() : null,
            'layoutUrls' => $editable ? [
                'create' => $this->urlGenerator->generate('workspace_layout_'.WorkspaceLayoutController::ROUTE_CREATE),
                'select' => $this->urlGenerator->generate('workspace_layout_'.WorkspaceLayoutController::ROUTE_SELECT),
                'rename' => $this->urlGenerator->generate('workspace_layout_'.WorkspaceLayoutController::ROUTE_RENAME),
                'delete' => $this->urlGenerator->generate('workspace_layout_'.WorkspaceLayoutController::ROUTE_DELETE),
            ] : null,
            // What its widgets keep of the record it is about, whatever the
            // arrangement — a chart's view and drawings —, by name, and
            // where it is kept (WorkspaceSubjectState).
            'states' => $keepsStates
                ? (object) $this->subjectStates->findAll($stateSubject['entityName'], (string) $stateSubject['id'])
                : (object) [],
            'stateUrl' => $keepsStates
                ? $this->urlGenerator->generate('workspace_subject_state_'.WorkspaceSubjectStateController::ROUTE_SAVE)
                : null,
            // What lets this page, and no other, keep each of them.
            'saveToken' => $editable
                ? $this->csrfTokenManager->getToken(
                    WorkspaceLayoutService::tokenId($layoutKey, $subjectType, $subjectId)
                )->getValue()
                : null,
            'stateToken' => $keepsStates
                ? $this->csrfTokenManager->getToken(
                    WorkspaceSubjectStateService::tokenId($stateSubject['entityName'], (string) $stateSubject['id'])
                )->getValue()
                : null,
            'flush' => $options['flush'] ?? false,
            // Whether whoever reads the board may change its widgets'
            // settings, from an icon in their zone.
            'configurable' => $options['configurable'] ?? true,
            // What the page does from the board's bar, in its menu:
            // button-menu's items — a link, an action posted with its token,
            // a panel opened —, or `{ value, icon, label, url }`.
            'menu' => $options['menu'] ?? [],
            // The same, each an icon of its own in the bar: `[{ icon, label,
            // pressed, href, target, method, token, confirm }]`.
            'actions' => $options['actions'] ?? [],
            'live' => $options['live'] ?? false,
            // What this board is for, said to an agent by a contract
            // extending the board's — the scenario's editor, a pipeline's —:
            // the view of that `.ai.yml` (`agentContract`, the loader's
            // VueService). A file, never a text handed to the page.
            'agentContract' => $options['agentContract'] ?? null,
            // What the page hands every widget: addresses, ids, the props of
            // what a widget draws of the page's own.
            'context' => $options['context'] ?? [],
            'opened' => $this->opened(),
        ];
    }

    /**
     * The widget the page is asked to draw alone, as the board describes it —
     * `{ name, label, icon, … }` —, or none: what a page opened in a panel
     * on an event is titled by, rather than by the board it stands for.
     *
     *   {%- set opened_widget = workspace_opened_widget() -%}
     *   {%- set page_title = opened_widget ? opened_widget.label : page_title -%}
     */
    public function openedWidget(): ?array
    {
        $name = $this->opened()['widget'] ?? null;
        $widget = $name ? $this->widgetRegistry->getWidget($name) : null;

        return $widget ? $this->widgetRegistry->describe([$widget])[0] : null;
    }

    /**
     * The widget the page is asked to draw alone, and the event it is handed:
     * `{ widget, type, detail }`, or none.
     */
    private function opened(): ?array
    {
        $query = $this->requestStack->getCurrentRequest()?->query;
        $widget = $query?->get(self::PARAMETER_WIDGET);

        if (! is_string($widget) || $widget === '') {
            return null;
        }

        $type = $query->get(self::PARAMETER_EVENT);
        $detail = $query->get(self::PARAMETER_DETAIL);

        return [
            'widget' => $widget,
            'type' => is_string($type) && $type !== '' ? $type : null,
            'detail' => is_string($detail) ? json_decode($detail, true) : null,
        ];
    }
}
