<?php

/**
 * @file plugins/generic/crossmark/controllers/CrossmarkHandler.php
 *
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 */

namespace APP\plugins\generic\crossmark\controllers;

use APP\core\Application;
use APP\facades\Repo;
use APP\handler\Handler;
use APP\plugins\generic\crossmark\classes\CrossmarkUpdates;
use APP\submission\Submission;
use PKP\core\JSONMessage;
use PKP\security\authorization\PublicationAccessPolicy;
use PKP\security\Role;

class CrossmarkHandler extends Handler
{
    public function __construct()
    {
        parent::__construct();
        $this->addRoleAssignment(
            [Role::ROLE_ID_SITE_ADMIN, Role::ROLE_ID_MANAGER, Role::ROLE_ID_SUB_EDITOR, Role::ROLE_ID_ASSISTANT],
            ['saveUpdates']
        );
    }

    public function authorize($request, &$args, $roleAssignments)
    {
        $this->addPolicy(new PublicationAccessPolicy($request, $args, $roleAssignments));
        return parent::authorize($request, $args, $roleAssignments);
    }

    public function saveUpdates($args, $request): JSONMessage
    {
        $submission = $this->getAuthorizedContextObject(Application::ASSOC_TYPE_SUBMISSION);
        $publication = $this->getAuthorizedContextObject(Application::ASSOC_TYPE_PUBLICATION);

        if (!$request->checkCSRF()
            || !Repo::submission()->canEditPublication($submission->getId(), $request->getUser()->getId())) {
            return new JSONMessage(false);
        }

        $rows = CrossmarkUpdates::normalise((string) $request->getUserVar('crossmarkUpdates'));
        $errors = CrossmarkUpdates::validate($rows);
        if ($errors) {
            $messages = [];
            foreach ($errors as $i => $keys) {
                foreach ($keys as $key) {
                    $messages[] = __($key, ['row' => $i + 1]);
                }
            }
            return new JSONMessage(false, $messages);
        }

        $previous = CrossmarkUpdates::normalise($publication->getData('crossmarkUpdates'));
        Repo::publication()->edit($publication, ['crossmarkUpdates' => $rows ?: null]);

        if ($previous !== $rows
            && $publication->getData('status') === Submission::STATUS_PUBLISHED
            && $publication->getData('doiId')
            && $submission->getData('currentPublicationId') === $publication->getId()) {
            Repo::doi()->markStale([$publication->getData('doiId')]);
        }

        return new JSONMessage(true);
    }
}
