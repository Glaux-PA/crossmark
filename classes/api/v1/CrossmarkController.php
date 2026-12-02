<?php

/**
 * @file plugins/generic/crossmark/classes/api/v1/CrossmarkController.php
 *
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 */

namespace APP\plugins\generic\crossmark\classes\api\v1;

use APP\core\Application;
use APP\facades\Repo;
use APP\plugins\generic\crossmark\classes\CrossmarkUpdates;
use APP\publication\Publication;
use APP\submission\Submission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request as IlluminateRequest;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;
use PKP\core\PKPBaseController;
use PKP\core\PKPRequest;
use PKP\security\authorization\ContextAccessPolicy;
use PKP\security\authorization\PublicationAccessPolicy;
use PKP\security\authorization\UserRolesRequiredPolicy;
use PKP\security\Role;

class CrossmarkController extends PKPBaseController
{
    public function getHandlerPath(): string
    {
        return 'crossmark';
    }

    public function getRouteGroupMiddleware(): array
    {
        return [
            'has.user',
            'has.context',
            self::roleAuthorizer([
                Role::ROLE_ID_SITE_ADMIN,
                Role::ROLE_ID_MANAGER,
                Role::ROLE_ID_SUB_EDITOR,
                Role::ROLE_ID_ASSISTANT,
            ]),
        ];
    }

    public function getGroupRoutes(): void
    {
        Route::get('{submissionId}/publications/{publicationId}', $this->get(...))
            ->name('crossmark.updates.get')
            ->whereNumber(['submissionId', 'publicationId']);

        Route::put('{submissionId}/publications/{publicationId}', $this->edit(...))
            ->name('crossmark.updates.edit')
            ->whereNumber(['submissionId', 'publicationId']);
    }

    public function authorize(PKPRequest $request, array &$args, array $roleAssignments): bool
    {
        $this->addPolicy(new UserRolesRequiredPolicy($request), true);
        $this->addPolicy(new ContextAccessPolicy($request, $roleAssignments));
        $this->addPolicy(new PublicationAccessPolicy($request, $args, $roleAssignments));
        return parent::authorize($request, $args, $roleAssignments);
    }

    public function get(IlluminateRequest $illuminateRequest): JsonResponse
    {
        $submission = $this->getAuthorizedContextObject(Application::ASSOC_TYPE_SUBMISSION);
        $publication = $this->getAuthorizedContextObject(Application::ASSOC_TYPE_PUBLICATION);

        return response()->json($this->summarise($submission, $publication), Response::HTTP_OK);
    }

    public function edit(IlluminateRequest $illuminateRequest): JsonResponse
    {
        $submission = $this->getAuthorizedContextObject(Application::ASSOC_TYPE_SUBMISSION);
        $publication = $this->getAuthorizedContextObject(Application::ASSOC_TYPE_PUBLICATION);

        if (!$this->canEdit($submission)) {
            return response()->json(['error' => __('api.submissions.403.userCantEdit')], Response::HTTP_FORBIDDEN);
        }

        $input = $illuminateRequest->input('updates', []);
        if (!is_array($input)) {
            return response()->json(['error' => __('api.400.paramNotSupported', ['param' => 'updates'])], Response::HTTP_BAD_REQUEST);
        }

        $rows = CrossmarkUpdates::normalise($input);
        $errors = CrossmarkUpdates::validate($rows);
        if ($errors) {
            $messages = [];
            foreach ($errors as $i => $keys) {
                foreach ($keys as $key) {
                    $messages[$i][] = __($key, ['row' => $i + 1]);
                }
            }
            return response()->json(['updates' => $messages], Response::HTTP_BAD_REQUEST);
        }

        $previous = CrossmarkUpdates::normalise($publication->getData('crossmarkUpdates'));
        Repo::publication()->edit($publication, ['crossmarkUpdates' => $rows ?: null]);
        $publication = Repo::publication()->get($publication->getId());

        if ($previous !== $rows
            && $publication->getData('status') === Submission::STATUS_PUBLISHED
            && $publication->getData('doiId')
            && $submission->getData('currentPublicationId') === $publication->getId()) {
            Repo::doi()->markStale([$publication->getData('doiId')]);
        }

        return response()->json($this->summarise($submission, $publication), Response::HTTP_OK);
    }

    protected function canEdit(Submission $submission): bool
    {
        $user = $this->getRequest()->getUser();
        return $user && Repo::submission()->canEditPublication($submission->getId(), $user->getId());
    }

    protected function summarise(Submission $submission, Publication $publication): array
    {
        return [
            'submissionId' => $submission->getId(),
            'publicationId' => $publication->getId(),
            'doi' => $publication->getDoi(),
            'canEdit' => $this->canEdit($submission),
            'updates' => CrossmarkUpdates::normalise($publication->getData('crossmarkUpdates')),
            'types' => CrossmarkUpdates::TYPES,
        ];
    }
}
