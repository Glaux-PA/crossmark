<?php

/**
 * @file plugins/generic/crossmark/CrossmarkSettingsForm.inc.php
 *
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @brief Settings form for the Crossmark plugin.
 */

import('lib.pkp.classes.form.Form');

class CrossmarkSettingsForm extends Form {

	/** @var CrossmarkPlugin */
	public $plugin;

	public function __construct($plugin) {
		parent::__construct($plugin->getTemplateResource('settings.tpl'));
		$this->plugin = $plugin;

		$this->addCheck(new FormValidatorRegExp($this, 'policyDoi', 'optional', 'plugins.generic.crossmark.policyDoi.invalid', '/^10\.\d{4,9}\/.+$/'));
		$this->addCheck(new FormValidatorRegExp($this, 'domain', 'optional', 'plugins.generic.crossmark.domain.invalid', '/^[a-zA-Z0-9][a-zA-Z0-9.\-]*[a-zA-Z0-9]$/'));
		$this->addCheck(new FormValidatorPost($this));
		$this->addCheck(new FormValidatorCSRF($this));
	}

	public function initData() {
		$context = Application::get()->getRequest()->getContext();
		$contextId = $context ? $context->getId() : CONTEXT_SITE;
		foreach (['policyDoi', 'domain', 'policyPagePath'] as $field) {
			$this->setData($field, $this->plugin->getSetting($contextId, $field));
		}
		parent::initData();
	}

	public function readInputData() {
		$this->readUserVars(['policyDoi', 'domain', 'policyPagePath']);
		parent::readInputData();
	}

	public function fetch($request, $template = null, $display = false) {
		$templateMgr = TemplateManager::getManager($request);
		$templateMgr->assign('pluginName', $this->plugin->getName());
		return parent::fetch($request, $template, $display);
	}

	public function execute(...$functionArgs) {
		$context = Application::get()->getRequest()->getContext();
		$contextId = $context ? $context->getId() : CONTEXT_SITE;
		foreach (['policyDoi', 'domain', 'policyPagePath'] as $field) {
			$this->plugin->updateSetting($contextId, $field, trim((string) $this->getData($field)), 'string');
		}

		import('classes.notification.NotificationManager');
		$notificationMgr = new NotificationManager();
		$notificationMgr->createTrivialNotification(
			Application::get()->getRequest()->getUser()->getId(),
			NOTIFICATION_TYPE_SUCCESS,
			['contents' => __('common.changesSaved')]
		);

		return parent::execute(...$functionArgs);
	}
}
