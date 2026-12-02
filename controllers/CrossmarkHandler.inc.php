<?php

/**
 * @file plugins/generic/crossmark/controllers/CrossmarkHandler.inc.php
 *
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 */

import('classes.handler.Handler');

class CrossmarkHandler extends Handler {

	public function __construct() {
		parent::__construct();
		$this->addRoleAssignment(
			[ROLE_ID_SITE_ADMIN, ROLE_ID_MANAGER, ROLE_ID_SUB_EDITOR, ROLE_ID_ASSISTANT],
			['saveUpdates']
		);
	}

	public function authorize($request, &$args, $roleAssignments) {
		import('lib.pkp.classes.security.authorization.PublicationAccessPolicy');
		$this->addPolicy(new PublicationAccessPolicy($request, $args, $roleAssignments));
		return parent::authorize($request, $args, $roleAssignments);
	}

	public function saveUpdates($args, $request) {
		$submission  = $this->getAuthorizedContextObject(ASSOC_TYPE_SUBMISSION);
		$publication = $this->getAuthorizedContextObject(ASSOC_TYPE_PUBLICATION);

		if (!$request->checkCSRF()
			|| !Services::get('submission')->canEditPublication($submission->getId(), $request->getUser()->getId())) {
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

		$publication->setData('crossmarkUpdates', $rows ? json_encode($rows, JSON_UNESCAPED_SLASHES) : null);
		$publicationDao = DAORegistry::getDAO('PublicationDAO');
		$publicationDao->updateObject($publication);

		return new JSONMessage(true);
	}
}
