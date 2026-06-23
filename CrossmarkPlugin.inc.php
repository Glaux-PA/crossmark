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

	const UPDATE_TYPES = [
		'addendum', 'clarification', 'correction', 'corrigendum',
		'erratum', 'expression_of_concern', 'new_edition', 'new_version',
		'partial_retraction', 'removal', 'retraction', 'withdrawal',
	];

	public function register($category, $path, $mainContextId = NULL) {
		$success = parent::register($category, $path, $mainContextId);
		if (!Config::getVar('general', 'installed') || defined('RUNNING_UPGRADE')) return $success;

		if ($success && $this->getEnabled($mainContextId)) {
			HookRegistry::register('TemplateManager::display', [$this, 'addCrossmarkAssets']);
			HookRegistry::register('TemplateManager::display', [$this, 'addWorkflowAssets']);
			HookRegistry::register('TemplateManager::display', [$this, 'addRetractionsList']);
			HookRegistry::register('articlecrossrefxmlfilter::execute', [$this, 'addCrossmarkXml']);
			HookRegistry::register('Schema::get::publication', [$this, 'addPublicationProperty']);
			HookRegistry::register('Template::Workflow::Publication', [$this, 'addCrossmarkTab']);
		}
		return $success;
	}

	public function getDisplayName() {
		return __('plugins.generic.crossmark.displayName');
	}

	public function getDescription() {
		return __('plugins.generic.crossmark.description');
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
		$verb = $request->getUserVar('verb');

		if ($verb === 'settings') {
			$this->import('CrossmarkSettingsForm');
			$form = new CrossmarkSettingsForm($this);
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

		if ($verb === 'saveUpdates') {
			if (!$request->checkCSRF()) {
				return new JSONMessage(false);
			}

			$submissionId  = (int) $request->getUserVar('submissionId');
			$publicationId = (int) $request->getUserVar('publicationId');

			$publication = Services::get('publication')->get($publicationId);
			if (!$publication || (int) $publication->getData('submissionId') !== $submissionId) {
				return new JSONMessage(false);
			}

			if (!Services::get('submission')->canEditPublication($submissionId, $request->getUser()->getId())) {
				return new JSONMessage(false);
			}

			$updates = $this->decodeUpdates((string) $request->getUserVar('crossmarkUpdates'));
			$publication->setData('crossmarkUpdates', $updates ? json_encode($updates, JSON_UNESCAPED_SLASHES) : null);
			$publicationDao = DAORegistry::getDAO('PublicationDAO'); 
			$publicationDao->updateObject($publication);

			return new JSONMessage(true);
		}

		return parent::manage($args, $request);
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

	public function addCrossmarkTab($hookName, $args) {
		$smarty  =  $args[1];
		$output  =& $args[2];

		$submission = $smarty->getTemplateVars('submission');
		if (!$submission) return false;

		$publication = $submission->getLatestPublication();
		if (!$publication) return false;

		$canEdit = (bool) $smarty->getTemplateVars('canEditPublication');

		$updates = $this->decodeUpdates($publication->getData('crossmarkUpdates'));

		$articleDoi = $publication->getStoredPubId('doi');

		$smarty->assign([
			'crossmarkUpdates'       => $updates,
			'crossmarkUpdatesJson'   => json_encode($updates, JSON_UNESCAPED_SLASHES),
			'crossmarkUpdateTypes'   => self::UPDATE_TYPES,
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
		$saveUrl    = $dispatcher->url($request, ROUTE_COMPONENT, null,
			'grid.settings.plugins.SettingsPluginGridHandler', 'manage', null, [
				'verb'     => 'saveUpdates',
				'plugin'   => $this->getName(),
				'category' => 'generic',
			]
		);
		$i18n = json_encode([
			'saving'  => __('common.saving'),
			'saved'   => __('form.saved'),
			'error'   => __('common.error'),
			'saveUrl' => $saveUrl,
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

	public function decodeUpdates($raw) {
		if (!$raw) return [];
		$decoded = json_decode($raw, true);
		if (!is_array($decoded)) return [];
		$result = [];
		foreach ($decoded as $row) {
			if (!is_array($row)) continue;
			$type = isset($row['type']) ? (string) $row['type'] : '';
			$doi  = isset($row['doi'])  ? trim((string) $row['doi'])  : '';
			$date = isset($row['date']) ? trim((string) $row['date']) : '';
			if ($type === '' && $doi === '' && $date === '') continue;
			$result[] = ['type' => $type, 'doi' => $doi, 'date' => $date];
		}
		return $result;
	}

	public function addCrossmarkAssets($hookName, $params) {
		$templateMgr = $params[0];
		$template    = $params[1];
		if ($template !== 'frontend/pages/article.tpl') return false;

		$request = Application::get()->getRequest();
		$context = $request->getContext();
		if (!$context) return false;
		$policyDoi = trim((string) $this->getSetting($context->getId(), 'policyDoi'));
		if ($policyDoi === '') return false;

		$article = $templateMgr->getTemplateVars('article');
		if (!$article) return false;
		$doi = $article->getStoredPubId('doi');
		if (!$doi) return false;

		$publication = $article->getCurrentPublication();
		$datePublished = $publication ? substr((string) $publication->getData('datePublished'), 0, 10) : '';

		$dialogUrl = 'https://crossmark.crossref.org/dialog/?doi=' . urlencode($doi) . '&domain=html';
		if ($datePublished !== '') {
			$dialogUrl .= '&date_stamp=' . urlencode($datePublished);
		}
		$templateMgr->assign('crossmarkDialogUrl', $dialogUrl);
		$buttonHtml = $templateMgr->fetch($this->getTemplateResource('crossmarkButton.tpl'));

		$buttonData = json_encode(['html' => $buttonHtml]);
		$templateMgr->addJavaScript(
			'crossmark-button-data',
			"window.crossmarkButton = {$buttonData};",
			['contexts' => 'frontend', 'inline' => true, 'priority' => STYLE_SEQUENCE_CORE]
		);
		$templateMgr->addJavaScript(
			'crossmark-frontend',
			$request->getBaseUrl() . '/' . $this->getPluginPath() . '/js/frontend.js',
			['contexts' => 'frontend', 'priority' => STYLE_SEQUENCE_LATE]
		);

		return false;
	}

	public const NS_FUNDREF   = 'http://www.crossref.org/fundref.xsd';
	public function addRetractionsList($hookName, $params) {
		$templateMgr =& $params[0];

		$request = Application::get()->getRequest();
		$router  = $request->getRouter();
		if (!($router instanceof PKPPageRouter)) return false;

		$context = $request->getContext();
		if (!$context) return false;

		$policyPagePath = trim((string) $this->getSetting($context->getId(), 'policyPagePath'));
		if ($policyPagePath === '') return false;

		if ($router->getRequestedPage($request) !== $policyPagePath) return false;

		$locale = $context->getPrimaryLocale();

		$dao    = DAORegistry::getDAO('PublicationDAO');
		$result = $dao->retrieve(
			'SELECT s.submission_id,
			        ps_upd.setting_value  AS updates,
			        ps_doi.setting_value  AS doi,
			        ps_ttl.setting_value  AS title
			 FROM   publication_settings  ps_upd
			 JOIN   publications          p    ON ps_upd.publication_id = p.publication_id
			 JOIN   submissions           s    ON p.submission_id = s.submission_id
			                                   AND s.current_publication_id = p.publication_id
			 LEFT JOIN publication_settings ps_doi ON ps_doi.publication_id = p.publication_id
			                                       AND ps_doi.setting_name = ?
			                                       AND ps_doi.locale = ?
			 LEFT JOIN publication_settings ps_ttl ON ps_ttl.publication_id = p.publication_id
			                                       AND ps_ttl.setting_name = ?
			                                       AND ps_ttl.locale = ?
			 WHERE  ps_upd.setting_name = ?
			 AND    ps_upd.locale = ?
			 AND    ps_upd.setting_value NOT IN (?, ?, ?)
			 AND    s.context_id = ?
			 ORDER  BY ps_ttl.setting_value',
			['pub-id::doi', '', 'title', $locale, 'crossmarkUpdates', '', '', 'null', '[]', $context->getId()]
		);

		$dispatcher = $request->getDispatcher();
		$articles = [];
		foreach ($result as $row) {
			$row     = (array) $row;
			$updates = json_decode($row['updates'], true);
			if (is_array($updates) && !empty($updates)) {
				$articles[] = [
					'title'   => $row['title'] ?? '',
					'doi'     => $row['doi']   ?? '',
					'url'     => $dispatcher->url($request, ROUTE_PAGE, $context->getPath(), 'article', 'view', [$row['submission_id']]),
					'updates' => $updates,
				];
			}
		}

		$templateMgr->assign([
			'crossmarkArticles'    => $articles,
			'crossmarkUpdateTypes' => self::UPDATE_TYPES,
		]);

		$templateMgr->addStyleSheet(
			'crossmark-retractions',
			$request->getBaseUrl() . '/' . $this->getPluginPath() . '/css/retractionsList.css',
			['contexts' => 'frontend']
		);

		$listHtml = $templateMgr->fetch($this->getTemplateResource('retractionsList.tpl'));
		$templateMgr->assign('content', $templateMgr->getTemplateVars('content') . $listHtml);

		return false;
	}

	public const NS_ACCESS    = 'http://www.crossref.org/AccessIndicators.xsd';
	public const NS_RELATIONS = 'http://www.crossref.org/relations.xsd';

	public function addCrossmarkXml($hookName, $params) {
		$context = Application::get()->getRequest()->getContext();
		if (!$context) return false;

		$policyDoi = trim((string) $this->getSetting($context->getId(), 'policyDoi'));
		$domain    = trim((string) $this->getSetting($context->getId(), 'domain'));
		// Domain exclusivity is not configurable; deposited as false.
		$exclusive = false;

		if ($policyDoi === '') return false;

		$doc =& $params[0];
		if (!$doc instanceof DOMDocument) return false;

		$ns = $doc->documentElement->namespaceURI ?: 'http://www.crossref.org/schema/4.3.6';
		$xpath = new DOMXPath($doc);
		$xpath->registerNamespace('cr', $ns);

		$frNs  = self::NS_FUNDREF;
		$aiNs  = self::NS_ACCESS;
		$relNs = self::NS_RELATIONS;

		// Per schema 4.3.6, crossmark must appear before archive_locations and doi_data.
		// FundRef and AccessIndicators program elements must be inside crossmark/custom_metadata.
		$submissionDao = DAORegistry::getDAO('SubmissionDAO'); 

		foreach ($xpath->query('//cr:journal_article') as $journalArticle) {
			if ($xpath->query('cr:crossmark', $journalArticle)->length > 0) continue;

			$movable = [];
			$anchor  = null;
			foreach ($journalArticle->childNodes as $child) {
				if ($child->nodeType !== XML_ELEMENT_NODE) continue;
				$cLocal = $child->localName;
				$cNs    = $child->namespaceURI;

				if ($cLocal === 'program' && ($cNs === $frNs || $cNs === $aiNs)) {
					$movable[] = $child;
					if ($anchor === null) $anchor = $child;
				} elseif ($anchor === null && (
					($cNs === $relNs && $cLocal === 'program') ||
					($cNs === $ns && ($cLocal === 'archive_locations' || $cLocal === 'doi_data'))
				)) {
					$anchor = $child;
				}
			}
			if (!$anchor) continue;

			$crossmark = $doc->createElementNS($ns, 'crossmark');
			$crossmark->appendChild($doc->createElementNS($ns, 'crossmark_version', '2'));
			$crossmark->appendChild($doc->createElementNS($ns, 'crossmark_policy', $policyDoi));

			if ($domain !== '') {
				$domains  = $doc->createElementNS($ns, 'crossmark_domains');
				$domainEl = $doc->createElementNS($ns, 'crossmark_domain');
				$domainEl->appendChild($doc->createElementNS($ns, 'domain', $domain));
				$domains->appendChild($domainEl);
				$crossmark->appendChild($domains);
				$crossmark->appendChild($doc->createElementNS(
					$ns, 'crossmark_domain_exclusive', $exclusive ? 'true' : 'false'
				));
			}

			$articleDoi = '';
			$doiNodes = $xpath->query('cr:doi_data/cr:doi', $journalArticle);
			if ($doiNodes->length > 0) {
				$articleDoi = trim($doiNodes->item(0)->nodeValue);
			}
			if ($articleDoi !== '') {
				$submission = $submissionDao->getByPubId('doi', $articleDoi, $context->getId());
				if ($submission) {
					$publication = $submission->getCurrentPublication();
					$updates = $publication ? $this->decodeUpdates($publication->getData('crossmarkUpdates')) : [];
					if ($updates) {
						$updatesEl = $doc->createElementNS($ns, 'updates');
						foreach ($updates as $u) {
							if (!in_array($u['type'], self::UPDATE_TYPES, true)) continue;
							if ($u['doi'] === '' || $u['date'] === '') continue;
							if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $u['date'])) continue;
							$updateEl = $doc->createElementNS($ns, 'update', $u['doi']);
							$updateEl->setAttribute('type', $u['type']);
							$updateEl->setAttribute('date', $u['date']);
							$updatesEl->appendChild($updateEl);
						}
						if ($updatesEl->hasChildNodes()) {
							$crossmark->appendChild($updatesEl);
						}
					}
				}
			}

			if (!empty($movable)) {
				if (in_array($anchor, $movable, true)) {
					$last = $movable[count($movable) - 1];
					$anchor = $last->nextSibling;
					while ($anchor && $anchor->nodeType !== XML_ELEMENT_NODE) {
						$anchor = $anchor->nextSibling;
					}
				}
				$customMetadata = $doc->createElementNS($ns, 'custom_metadata');
				foreach ($movable as $program) {
					$journalArticle->removeChild($program);
					$customMetadata->appendChild($program);
				}
				$crossmark->appendChild($customMetadata);
			}

			if ($anchor) {
				$journalArticle->insertBefore($crossmark, $anchor);
			} else {
				$journalArticle->appendChild($crossmark);
			}
		}

		return false;
	}
}
