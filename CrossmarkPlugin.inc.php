<?php

/**
 * @file plugins/generic/crossmark/CrossmarkPlugin.inc.php
 *
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @brief Crossmark plugin for OJS 3.3.
 */

import('lib.pkp.classes.plugins.GenericPlugin');

class CrossmarkPlugin extends GenericPlugin {

	const WIDGET_URL = 'https://crossmark-cdn.crossref.org/widget/v2.0/widget.js';
	const LOGO_URL   = 'https://crossmark-cdn.crossref.org/widget/v2.0/logos/CROSSMARK_Color_horizontal.svg';

	const HANDLER = 'plugins.generic.crossmark.controllers.CrossmarkHandler';

	const POSITION_TITLE   = 'title';
	const POSITION_DOI     = 'doi';
	const POSITION_SIDEBAR = 'sidebar';
	const POSITION_MAIN    = 'main';
	const POSITIONS        = [self::POSITION_TITLE, self::POSITION_DOI, self::POSITION_SIDEBAR, self::POSITION_MAIN];
	const DEFAULT_POSITION = self::POSITION_TITLE;

	public function register($category, $path, $mainContextId = NULL) {
		$success = parent::register($category, $path, $mainContextId);
		if (!$success || !Config::getVar('general', 'installed') || defined('RUNNING_UPGRADE')) return $success;

		$this->import('classes.CrossmarkUpdates');
		$this->import('classes.CrossmarkXml');

		HookRegistry::register('articlecrossrefxmlfilter::execute', [$this, 'addCrossmarkXml']);
		HookRegistry::register('Schema::get::publication', [$this, 'addPublicationProperty']);
		HookRegistry::register('Publication::validate', [$this, 'validatePublication']);

		if ($this->getEnabled($mainContextId)) {
			HookRegistry::register('TemplateManager::display', [$this, 'addCrossmarkAssets']);
			HookRegistry::register('TemplateManager::display', [$this, 'addWorkflowAssets']);
			HookRegistry::register('TemplateManager::display', [$this, 'addRetractionsList']);
			HookRegistry::register('Templates::Article::Main', [$this, 'addCrossmarkButton']);
			HookRegistry::register('Templates::Article::Details', [$this, 'addCrossmarkButton']);
			HookRegistry::register('Template::Workflow::Publication', [$this, 'addCrossmarkTab']);
			HookRegistry::register('LoadComponentHandler', [$this, 'loadCrossmarkHandler']);
		}
		return $success;
	}

	public function getDisplayName() {
		return __('plugins.generic.crossmark.displayName');
	}

	public function getDescription() {
		return __('plugins.generic.crossmark.description');
	}

	public function getContextSetting($contextId, $name) {
		return trim((string) $this->getSetting($contextId, $name));
	}

	public function getButtonPosition($contextId) {
		$position = $this->getContextSetting($contextId, 'buttonPosition');
		return in_array($position, self::POSITIONS, true) ? $position : self::DEFAULT_POSITION;
	}

	public function getActions($request, $actionArgs) {
		$actions = parent::getActions($request, $actionArgs);
		if (!$this->getEnabled()) return $actions;

		$router = $request->getRouter();
		import('lib.pkp.classes.linkAction.request.AjaxModal');
		$linkAction = new LinkAction(
			'settings',
			new AjaxModal(
				$router->url($request, null, null, 'manage', null, [
					'verb' => 'settings',
					'plugin' => $this->getName(),
					'category' => 'generic',
				]),
				$this->getDisplayName()
			),
			__('manager.plugins.settings'),
			null
		);
		array_unshift($actions, $linkAction);
		return $actions;
	}

	public function manage($args, $request) {
		if ($request->getUserVar('verb') !== 'settings') return parent::manage($args, $request);

		$context = $request->getContext();
		$this->import('CrossmarkSettingsForm');
		$form = new CrossmarkSettingsForm($this, $context ? $context->getId() : CONTEXT_SITE);

		if (!$request->getUserVar('save')) {
			$form->initData();
			return new JSONMessage(true, $form->fetch($request));
		}

		$form->readInputData();
		if ($form->validate()) {
			$form->execute();
			return new JSONMessage(true);
		}
		return new JSONMessage(true, $form->fetch($request));
	}

	public function addPublicationProperty($hookName, $params) {
		$schema =& $params[0];
		$schema->properties->crossmarkUpdates = (object) [
			'type' => 'string',
			'apiSummary' => false,
			'validation' => ['nullable'],
		];
		return false;
	}

	public function validatePublication($hookName, $params) {
		$errors  =& $params[0];
		$props   =  $params[2];
		$context =  Application::get()->getRequest()->getContext();
		if ($context && $this->getSetting($context->getId(), 'enabled') && array_key_exists('crossmarkUpdates', $props)) {
			$messages = CrossmarkUpdates::errorMessages($props['crossmarkUpdates']);
			if ($messages) $errors['crossmarkUpdates'] = $messages;
		}
		return false;
	}

	public function loadCrossmarkHandler($hookName, $params) {
		return $params[0] === self::HANDLER;
	}

	public function addCrossmarkTab($hookName, $args) {
		$smarty  =  $args[1];
		$output  =& $args[2];

		if (Application::get()->getRequest()->getRequestedPage() !== 'workflow') return false;

		$submission = $smarty->getTemplateVars('submission');
		if (!$submission) return false;

		$publication = $submission->getLatestPublication();
		if (!$publication) return false;

		$canEdit = (bool) $smarty->getTemplateVars('canEditPublication');

		$updates = CrossmarkUpdates::normalise($publication->getData('crossmarkUpdates'));

		$articleDoi = $publication->getStoredPubId('doi');

		$smarty->assign([
			'crossmarkUpdates'       => $updates,
			'crossmarkUpdatesJson'   => json_encode($updates, JSON_UNESCAPED_SLASHES),
			'crossmarkUpdateTypes'   => CrossmarkUpdates::TYPES,
			'crossmarkCanEdit'       => $canEdit,
			'crossmarkPublicationId' => $publication->getId(),
			'crossmarkSubmissionId'  => $submission->getId(),
			'crossmarkHasDoi'        => (bool) $articleDoi,
			'crossmarkArticleDoi'    => $articleDoi,
		]);

		$output .= $smarty->fetch($this->getTemplateResource('updatesTab.tpl'));
		return false;
	}

	public function addWorkflowAssets($hookName, $params) {
		$templateMgr = $params[0];
		$template    = $params[1];
		if ($template !== 'workflow/workflow.tpl') return false;

		$request    = Application::get()->getRequest();
		$dispatcher = Application::get()->getDispatcher();
		$saveUrl    = $dispatcher->url($request, ROUTE_COMPONENT, null, self::HANDLER, 'saveUpdates');
		$i18n = json_encode([
			'saving'  => __('common.saving'),
			'saved'   => __('form.saved'),
			'error'   => __('common.error'),
			'saveUrl' => $saveUrl,
			'dateFormatShort' => $templateMgr->getTemplateVars('dateFormatShort') ?: Config::getVar('general', 'date_format_short'),
		]);
		$templateMgr->addJavaScript(
			'crossmark-i18n',
			"window.crossmarkI18n = {$i18n};",
			['contexts' => 'backend', 'inline' => true, 'priority' => STYLE_SEQUENCE_CORE]
		);
		$templateMgr->addJavaScript(
			'crossmark-workflow',
			$request->getBaseUrl() . '/' . $this->getPluginPath() . '/js/workflow.js',
			['contexts' => 'backend', 'priority' => STYLE_SEQUENCE_LATE]
		);
		return false;
	}

	public function addCrossmarkAssets($hookName, $params) {
		$templateMgr = $params[0];
		$template    = $params[1];
		if ($template !== 'frontend/pages/article.tpl') return false;

		$request = Application::get()->getRequest();
		$context = $request->getContext();
		if (!$context) return false;

		$doi = $this->getDisplayedDoi($templateMgr, $context->getId());
		if (!$doi) return false;

		$templateMgr->addHeader(
			'crossmarkDoi',
			'<meta name="dc.identifier" content="doi:' . htmlspecialchars($doi, ENT_QUOTES) . '">',
			['contexts' => 'frontend', 'priority' => STYLE_SEQUENCE_CORE]
		);
		$templateMgr->addJavaScript(
			'crossmark-widget',
			self::WIDGET_URL,
			['contexts' => 'frontend', 'priority' => STYLE_SEQUENCE_LATE]
		);
		if (in_array($this->getButtonPosition($context->getId()), [self::POSITION_TITLE, self::POSITION_DOI], true)) {
			$templateMgr->addJavaScript(
				'crossmark-frontend',
				$request->getBaseUrl() . '/' . $this->getPluginPath() . '/js/frontend.js',
				['contexts' => 'frontend', 'priority' => STYLE_SEQUENCE_LATE]
			);
		}
		return false;
	}

	public function addCrossmarkButton($hookName, $params) {
		$smarty =& $params[1];
		$output =& $params[2];

		$context = Application::get()->getRequest()->getContext();
		$doi = $context ? $this->getDisplayedDoi($smarty, $context->getId()) : null;
		if (!$doi) return false;

		$position = $this->getButtonPosition($context->getId());
		$hookForPosition = $position === self::POSITION_SIDEBAR ? 'Templates::Article::Details' : 'Templates::Article::Main';
		if ($hookName !== $hookForPosition) return false;

		$smarty->assign([
			'crossmarkDoi'      => $doi,
			'crossmarkLogoUrl'  => self::LOGO_URL,
			'crossmarkPosition' => $position,
		]);
		$output .= $smarty->fetch($this->getTemplateResource('crossmarkButton.tpl'));
		return false;
	}

	protected function getDisplayedDoi($templateMgr, $contextId) {
		if ($this->getContextSetting($contextId, 'policyDoi') === '') return null;
		$publication = $templateMgr->getTemplateVars('publication');
		$doi = $publication ? $publication->getStoredPubId('doi') : null;
		return $doi ? $doi : null;
	}

	public function addRetractionsList($hookName, $params) {
		$templateMgr =& $params[0];

		$request = Application::get()->getRequest();
		$router  = $request->getRouter();
		if (!($router instanceof PKPPageRouter)) return false;

		$context = $request->getContext();
		if (!$context) return false;

		$policyPagePath = $this->getContextSetting($context->getId(), 'policyPagePath');
		if ($policyPagePath === '') return false;

		if ($router->getRequestedPage($request) !== $policyPagePath) return false;
		if (!is_string($templateMgr->getTemplateVars('content'))) return false;

		$templateMgr->assign('crossmarkRows', $this->getPublishedUpdates($request, $context->getId()));

		$templateMgr->addStyleSheet(
			'crossmark-updates-list',
			$request->getBaseUrl() . '/' . $this->getPluginPath() . '/css/retractionsList.css',
			['contexts' => 'frontend']
		);

		$listHtml = $templateMgr->fetch($this->getTemplateResource('retractionsList.tpl'));
		$templateMgr->assign('content', $templateMgr->getTemplateVars('content') . $listHtml);

		return false;
	}

	protected function getPublishedUpdates($request, $contextId) {
		$dao    = DAORegistry::getDAO('PublicationDAO');
		$result = $dao->retrieve(
			'SELECT ps.publication_id
			 FROM   publication_settings ps
			 JOIN   publications p ON ps.publication_id = p.publication_id
			 JOIN   submissions  s ON p.submission_id = s.submission_id
			                       AND s.current_publication_id = p.publication_id
			 WHERE  ps.setting_name = ?
			 AND    ps.setting_value NOT IN (?, ?, ?)
			 AND    s.context_id = ?
			 AND    p.status = ?',
			['crossmarkUpdates', '', 'null', '[]', (int) $contextId, STATUS_PUBLISHED]
		);

		$dispatcher = $request->getDispatcher();
		$rows = [];
		foreach ($result as $row) {
			$row = (array) $row;
			$publication = Services::get('publication')->get((int) $row['publication_id']);
			$submission = $publication ? Services::get('submission')->get($publication->getData('submissionId')) : null;
			if (!$submission) continue;

			$notice = [
				'title' => $publication->getLocalizedFullTitle(),
				'url'   => $dispatcher->url($request, ROUTE_PAGE, null, 'article', 'view', [$submission->getBestId()]),
				'doi'   => $publication->getStoredPubId('doi'),
			];
			foreach (CrossmarkUpdates::depositable($publication->getData('crossmarkUpdates')) as $update) {
				$rows[] = [
					'notice' => $notice,
					'type'   => $update['type'],
					'date'   => $update['date'],
					'target' => $this->describeUpdatedWork($request, $contextId, $update['doi']),
				];
			}
		}

		usort($rows, function ($a, $b) {
			return strcmp($b['date'], $a['date']);
		});
		return $rows;
	}

	protected function describeUpdatedWork($request, $contextId, $doi) {
		$submissionDao = DAORegistry::getDAO('SubmissionDAO');
		$submission = $submissionDao->getByPubId('doi', $doi, $contextId);
		if ($submission && (int) $submission->getData('status') === STATUS_PUBLISHED) {
			return [
				'title' => $submission->getCurrentPublication()->getLocalizedFullTitle(),
				'url'   => $request->getDispatcher()->url($request, ROUTE_PAGE, null, 'article', 'view', [$submission->getBestId()]),
				'doi'   => $doi,
			];
		}
		return ['title' => null, 'url' => 'https://doi.org/' . $doi, 'doi' => $doi];
	}

	public function addCrossmarkXml($hookName, $params) {
		$doc =& $params[0];
		if (!$doc instanceof DOMDocument) return false;

		$contextId = $this->resolveDepositContextId($doc);
		if (!$contextId || !$this->getSetting($contextId, 'enabled')) return false;

		$policyDoi = $this->getContextSetting($contextId, 'policyDoi');
		if ($policyDoi === '') return false;

		CrossmarkXml::apply(
			$doc,
			$policyDoi,
			$this->getContextSetting($contextId, 'domain'),
			function ($articleDoi) use ($contextId) {
				$submissionDao = DAORegistry::getDAO('SubmissionDAO');
				$submission = $submissionDao->getByPubId('doi', $articleDoi, $contextId);
				$publication = $submission ? $submission->getCurrentPublication() : null;
				return $publication ? CrossmarkUpdates::depositable($publication->getData('crossmarkUpdates')) : [];
			}
		);

		return false;
	}

	protected function resolveDepositContextId(DOMDocument $doc) {
		$dao = DAORegistry::getDAO('PublicationDAO');
		foreach ($doc->getElementsByTagName('journal_article') as $journalArticle) {
			foreach ($journalArticle->getElementsByTagName('doi') as $doiNode) {
				if (!$doiNode->parentNode || $doiNode->parentNode->localName !== 'doi_data') continue;
				$result = $dao->retrieve(
					'SELECT s.context_id
					 FROM   publication_settings ps
					 JOIN   publications p ON ps.publication_id = p.publication_id
					 JOIN   submissions  s ON p.submission_id = s.submission_id
					 WHERE  ps.setting_name = ? AND ps.setting_value = ?',
					['pub-id::doi', trim($doiNode->nodeValue)]
				);
				foreach ($result as $row) {
					$row = (array) $row;
					return (int) $row['context_id'];
				}
			}
		}
		$context = Application::get()->getRequest()->getContext();
		return $context ? (int) $context->getId() : null;
	}
}
