<?php

namespace Wexample\SymfonyWorkspace\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Wexample\SymfonyHelpers\Controller\AbstractController;
use Wexample\SymfonyWorkspace\Service\WorkspaceSubjectStateService;
use Wexample\SymfonyWorkspace\Service\WorkspaceTokenService;

/**
 * What a widget keeps of the record its board is about
 * (WorkspaceSubjectState): kept as the arrangements are, from a page
 * that is `editable`, with the token it was handed for that record.
 */
#[Route(path: '_workspace/subject-state/', name: 'workspace_subject_state_')]
final class WorkspaceSubjectStateController extends AbstractController
{
    final public const string ROUTE_SAVE = 'save';

    // A chart's view and its drawings; past this, it is not a widget's state.
    private const int CONTENT_LENGTH_MAX = 262144;

    private const int KEY_LENGTH_MAX = 255;

    /** `{ subjectType, subjectId, key, value }`; a `value` of null forgets it. */
    #[Route(path: self::ROUTE_SAVE, name: self::ROUTE_SAVE, methods: ['POST'])]
    public function save(Request $request, WorkspaceSubjectStateService $states, WorkspaceTokenService $tokens): Response
    {
        $content = $request->getContent();
        $payload = strlen($content) <= self::CONTENT_LENGTH_MAX ? json_decode($content, true) : null;
        $payload = is_array($payload) ? $payload : [];
        $type = $payload['subjectType'] ?? null;
        $id = $payload['subjectId'] ?? null;
        $key = $payload['key'] ?? null;

        if (! is_string($type) || '' === $type || ! is_scalar($id) || '' === (string) $id
            || ! is_string($key) || '' === $key || strlen($key) > self::KEY_LENGTH_MAX
            || ! array_key_exists('value', $payload)
        ) {
            return new JsonResponse(['error' => 'Invalid state.'], Response::HTTP_BAD_REQUEST);
        }

        $tokenId = WorkspaceSubjectStateService::tokenId($type, (string) $id);
        $token = $request->headers->get('X-CSRF-Token');

        // The session's one is that of a page opened before those were signed.
        if (! $tokens->isValid($tokenId, $token) && ! $this->isCsrfTokenValid($tokenId, $token)) {
            return new JsonResponse(['error' => 'Invalid token.'], Response::HTTP_FORBIDDEN);
        }

        $states->save($type, (string) $id, $key, $payload['value']);

        return new JsonResponse(['saved' => true]);
    }
}
