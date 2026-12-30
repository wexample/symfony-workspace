<?php

namespace Wexample\SymfonyWorkspace\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Wexample\SymfonyHelpers\Controller\AbstractController;
use Wexample\SymfonyWorkspace\Entity\WorkspaceLayout;
use Wexample\SymfonyWorkspace\Service\WorkspaceLayoutService;
use Wexample\SymfonyWorkspace\Service\WorkspaceTokenService;

/**
 * Where a workspace keeps how it was cut, for everyone who opens the page —
 * and the arrangements it keeps of one page, made, chosen, renamed and
 * deleted. Who may is the page's to say (`editable` of `workspace_board()`): it
 * hands its reader the token of its own arrangements, and the token is all that
 * is asked here.
 */
#[Route(path: '_workspace/layout/', name: 'workspace_layout_')]
final class WorkspaceLayoutController extends AbstractController
{
    final public const string ROUTE_SAVE = 'save';

    final public const string ROUTE_CREATE = 'create';

    final public const string ROUTE_SELECT = 'select';

    final public const string ROUTE_RENAME = 'rename';

    final public const string ROUTE_DELETE = 'delete';

    // An arrangement is a tree of a few dozen zones; past this, it is not one.
    private const int TREE_LENGTH_MAX = 65536;

    private const int NAME_LENGTH_MAX = 255;

    /** Into the arrangement named (`id`), or the page's current one: answered with its id. */
    #[Route(path: self::ROUTE_SAVE, name: self::ROUTE_SAVE, methods: ['POST'])]
    public function save(Request $request, WorkspaceLayoutService $layoutService, WorkspaceTokenService $tokens): Response
    {
        return $this->handle($request, $tokens, function (array $payload) use ($layoutService): Response {
            if (! is_array($payload['tree'] ?? null)) {
                return $this->invalid();
            }

            $layout = $layoutService->saveTree(
                layoutKey: $payload['layoutKey'],
                tree: $payload['tree'],
                subjectType: $this->subjectType($payload),
                subjectId: $this->subjectId($payload),
                id: is_string($payload['id'] ?? null) ? $payload['id'] : null,
            );

            return $layout ? $this->answer($layout) : $this->notFound();
        });
    }

    /** One more arrangement of the page, named, starting from the tree sent, chosen at once. */
    #[Route(path: self::ROUTE_CREATE, name: self::ROUTE_CREATE, methods: ['POST'])]
    public function create(Request $request, WorkspaceLayoutService $layoutService, WorkspaceTokenService $tokens): Response
    {
        return $this->handle($request, $tokens, function (array $payload) use ($layoutService): Response {
            if (! is_array($payload['tree'] ?? null)) {
                return $this->invalid();
            }

            return $this->answer($layoutService->create(
                layoutKey: $payload['layoutKey'],
                tree: $payload['tree'],
                name: $this->name($payload),
                subjectType: $this->subjectType($payload),
                subjectId: $this->subjectId($payload),
            ));
        });
    }

    /** One of the page's arrangements chosen: answered with its tree. */
    #[Route(path: self::ROUTE_SELECT, name: self::ROUTE_SELECT, methods: ['POST'])]
    public function select(Request $request, WorkspaceLayoutService $layoutService, WorkspaceTokenService $tokens): Response
    {
        return $this->handle($request, $tokens, function (array $payload) use ($layoutService): Response {
            $layout = is_string($payload['id'] ?? null) ? $layoutService->select(
                id: $payload['id'],
                layoutKey: $payload['layoutKey'],
                subjectType: $this->subjectType($payload),
                subjectId: $this->subjectId($payload),
            ) : null;

            return $layout ? $this->answer($layout) : $this->notFound();
        });
    }

    #[Route(path: self::ROUTE_RENAME, name: self::ROUTE_RENAME, methods: ['POST'])]
    public function rename(Request $request, WorkspaceLayoutService $layoutService, WorkspaceTokenService $tokens): Response
    {
        return $this->handle($request, $tokens, function (array $payload) use ($layoutService): Response {
            $layout = is_string($payload['id'] ?? null) ? $layoutService->rename(
                id: $payload['id'],
                name: $this->name($payload),
                layoutKey: $payload['layoutKey'],
                subjectType: $this->subjectType($payload),
                subjectId: $this->subjectId($payload),
            ) : null;

            return $layout ? $this->answer($layout) : $this->notFound();
        });
    }

    /** One of the page's arrangements deleted: answered with the one it opens on now (`current`), if any is left. */
    #[Route(path: self::ROUTE_DELETE, name: self::ROUTE_DELETE, methods: ['POST'])]
    public function delete(Request $request, WorkspaceLayoutService $layoutService, WorkspaceTokenService $tokens): Response
    {
        return $this->handle($request, $tokens, function (array $payload) use ($layoutService): Response {
            $page = [
                'layoutKey' => $payload['layoutKey'],
                'subjectType' => $this->subjectType($payload),
                'subjectId' => $this->subjectId($payload),
            ];

            if (! is_string($payload['id'] ?? null) || ! $layoutService->delete($payload['id'], ...$page)) {
                return $this->notFound();
            }

            $current = $layoutService->findCurrent(...$page);

            return new JsonResponse(['current' => $current ? $this->describe($current) : null]);
        });
    }

    /**
     * What every route asks first: a payload that is an object of a reasonable
     * size, naming the page's arrangements, and the token of those.
     */
    private function handle(Request $request, WorkspaceTokenService $tokens, callable $then): Response
    {
        $content = $request->getContent();
        $payload = strlen($content) <= self::TREE_LENGTH_MAX ? json_decode($content, true) : null;

        if (! is_array($payload) || ! is_string($payload['layoutKey'] ?? null)) {
            return $this->invalid();
        }

        $tokenId = WorkspaceLayoutService::tokenId(
            $payload['layoutKey'],
            $this->subjectType($payload),
            $this->subjectId($payload),
        );

        $token = $request->headers->get('X-CSRF-Token');

        // The session's one is that of a page opened before those were signed.
        if (! $tokens->isValid($tokenId, $token) && ! $this->isCsrfTokenValid($tokenId, $token)) {
            return new JsonResponse(['error' => 'Invalid token.'], Response::HTTP_FORBIDDEN);
        }

        return $then($payload);
    }

    private function answer(WorkspaceLayout $layout): JsonResponse
    {
        return new JsonResponse($this->describe($layout));
    }

    private function describe(WorkspaceLayout $layout): array
    {
        return WorkspaceLayoutService::describe($layout) + ['tree' => $layout->getTree()];
    }

    private function invalid(): JsonResponse
    {
        return new JsonResponse(['error' => 'Invalid arrangement.'], Response::HTTP_BAD_REQUEST);
    }

    private function notFound(): JsonResponse
    {
        return new JsonResponse(['error' => 'No such arrangement.'], Response::HTTP_NOT_FOUND);
    }

    private function subjectType(array $payload): ?string
    {
        return is_string($payload['subjectType'] ?? null) ? $payload['subjectType'] : null;
    }

    private function subjectId(array $payload): ?string
    {
        return is_scalar($payload['subjectId'] ?? null) ? (string) $payload['subjectId'] : null;
    }

    // Trimmed, cut to what the column holds; empty, no name.
    private function name(array $payload): ?string
    {
        $name = is_string($payload['name'] ?? null) ? trim($payload['name']) : '';

        return '' === $name ? null : mb_substr($name, 0, self::NAME_LENGTH_MAX);
    }
}
