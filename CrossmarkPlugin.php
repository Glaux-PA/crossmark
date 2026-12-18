<?php

/**
 * @file plugins/generic/crossmark/CrossmarkPlugin.php
 *
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @brief Crossmark plugin for OJS 3.4.
 */

namespace APP\plugins\generic\crossmark;

use APP\core\Application;
use APP\facades\Repo;
use APP\plugins\generic\crossmark\classes\CrossmarkUpdates;
use APP\plugins\generic\crossmark\classes\CrossmarkXml;
use APP\plugins\generic\crossmark\controllers\CrossmarkHandler;
use APP\submission\Submission;
use APP\template\TemplateManager;
use DOMDocument;
use Illuminate\Support\Facades\DB;
use PKP\core\JSONMessage;
use PKP\core\PKPPageRouter;
use PKP\linkAction\LinkAction;
use PKP\linkAction\request\AjaxModal;
use PKP\plugins\GenericPlugin;
use PKP\plugins\Hook;

class CrossmarkPlugin extends GenericPlugin
{
    public const WIDGET_URL = 'https://crossmark-cdn.crossref.org/widget/v2.0/widget.js';
    public const LOGO_URL = 'https://crossmark-cdn.crossref.org/widget/v2.0/logos/CROSSMARK_Color_horizontal.svg';

    public const HANDLER = 'plugins.generic.crossmark.controllers.CrossmarkHandler';

    public const POSITION_TITLE = 'title';
    public const POSITION_DOI = 'doi';
    public const POSITION_SIDEBAR = 'sidebar';
    public const POSITION_MAIN = 'main';
    public const POSITIONS = [self::POSITION_TITLE, self::POSITION_DOI, self::POSITION_SIDEBAR, self::POSITION_MAIN];
    public const DEFAULT_POSITION = self::POSITION_TITLE;

    public function register($category, $path, $mainContextId = null)
    {
        $success = parent::register($category, $path, $mainContextId);
        if (!$success || Application::isUnderMaintenance()) {
            return $success;
        }

        Hook::add('Schema::get::publication', [$this, 'addPublicationProperty']);
        Hook::add('articlecrossrefxmlfilter::execute', [$this, 'addCrossmarkXml']);
        Hook::add('Publication::validate', [$this, 'validatePublication']);
        Hook::add('Publication::edit', [$this, 'markDoiStale']);

        if ($this->getEnabled($mainContextId)) {
            Hook::add('TemplateManager::display', [$this, 'onTemplateDisplay']);
            Hook::add('Templates::Article::Main', [$this, 'addCrossmarkButton']);
            Hook::add('Templates::Article::Details', [$this, 'addCrossmarkButton']);
            Hook::add('Template::Workflow::Publication', [$this, 'addCrossmarkTab']);
            Hook::add('LoadComponentHandler', [$this, 'loadCrossmarkHandler']);
        }

        return $success;
    }

    public function getDisplayName()
    {
        return __('plugins.generic.crossmark.displayName');
    }

    public function getDescription()
    {
        return __('plugins.generic.crossmark.description');
    }

    public function getContextSetting(int $contextId, string $name): string
    {
        return trim((string) $this->getSetting($contextId, $name));
    }

    public function getActions($request, $actionArgs)
    {
        $actions = parent::getActions($request, $actionArgs);
        if (!$this->getEnabled()) {
            return $actions;
        }

        $router = $request->getRouter();
        array_unshift($actions, new LinkAction(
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
        ));
        return $actions;
    }

    public function manage($args, $request)
    {
        if ($request->getUserVar('verb') !== 'settings') {
            return parent::manage($args, $request);
        }

        $context = $request->getContext();
        $form = new CrossmarkSettingsForm($this, $context ? $context->getId() : Application::CONTEXT_SITE);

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

    public function addPublicationProperty(string $hookName, array $params): bool
    {
        $schema = &$params[0];
        $schema->properties->crossmarkUpdates = (object) [
            'type' => 'array',
            'description' => 'Crossmark updates: works that this publication (a notice) corrects, retracts, etc.',
            'apiSummary' => false,
            'validation' => ['nullable'],
            'items' => (object) [
                'type' => 'object',
                'properties' => (object) [
                    'type' => (object) ['type' => 'string'],
                    'doi' => (object) ['type' => 'string'],
                    'date' => (object) ['type' => 'string'],
                ],
            ],
        ];
        return Hook::CONTINUE;
    }

    public function loadCrossmarkHandler(string $hookName, array $params): bool
    {
        $component = $params[0];
        $componentInstance = &$params[2];
        if ($component !== self::HANDLER) {
            return Hook::CONTINUE;
        }

        $componentInstance = new CrossmarkHandler();
        return Hook::ABORT;
    }

    public function addCrossmarkTab(string $hookName, array $params): bool
    {
        $smarty = $params[1];
        $output = &$params[2];

        if (Application::get()->getRequest()->getRequestedPage() !== 'workflow') {
            return Hook::CONTINUE;
        }

        $submission = $smarty->getTemplateVars('submission');
        $publication = $submission?->getLatestPublication();
        if (!$publication) {
            return Hook::CONTINUE;
        }

        $updates = CrossmarkUpdates::normalise($publication->getData('crossmarkUpdates'));
        $doi = $publication->getDoi();

        $smarty->assign([
            'crossmarkUpdates' => $updates,
            'crossmarkUpdatesJson' => json_encode($updates, JSON_UNESCAPED_SLASHES),
            'crossmarkUpdateTypes' => CrossmarkUpdates::TYPES,
            'crossmarkCanEdit' => (bool) $smarty->getTemplateVars('canEditPublication'),
            'crossmarkPublicationId' => $publication->getId(),
            'crossmarkSubmissionId' => $submission->getId(),
            'crossmarkHasDoi' => (bool) $doi,
            'crossmarkArticleDoi' => $doi,
        ]);

        $output .= $smarty->fetch($this->getTemplateResource('updatesTab.tpl'));
        return Hook::CONTINUE;
    }

    public function validatePublication(string $hookName, array $params): bool
    {
        $errors = &$params[0];
        $props = $params[2];
        $context = Application::get()->getRequest()->getContext();
        if ($context && $this->getSetting($context->getId(), 'enabled') && array_key_exists('crossmarkUpdates', $props)) {
            $messages = CrossmarkUpdates::errorMessages($props['crossmarkUpdates']);
            if ($messages) {
                $errors['crossmarkUpdates'] = $messages;
            }
        }
        return Hook::CONTINUE;
    }

    public function markDoiStale(string $hookName, array $params): bool
    {
        $newPublication = $params[0];
        $publication = $params[1];
        $props = $params[2];
        if (!array_key_exists('crossmarkUpdates', $props)
            || $newPublication->getData('status') !== Submission::STATUS_PUBLISHED
            || !$newPublication->getData('doiId')
            || CrossmarkUpdates::unique(CrossmarkUpdates::normalise($props['crossmarkUpdates'])) === CrossmarkUpdates::unique(CrossmarkUpdates::normalise($publication->getData('crossmarkUpdates')))) {
            return Hook::CONTINUE;
        }

        $submission = Repo::submission()->get($newPublication->getData('submissionId'));
        if ($submission
            && $this->getSetting($submission->getData('contextId'), 'enabled')
            && $submission->getData('currentPublicationId') === $newPublication->getId()) {
            Repo::doi()->markStale([$newPublication->getData('doiId')]);
        }
        return Hook::CONTINUE;
    }

    public function addCrossmarkXml(string $hookName, array $params): bool
    {
        $doc = &$params[0];
        if (!$doc instanceof DOMDocument) {
            return Hook::CONTINUE;
        }

        $contextId = $this->resolveDepositContextId($doc);
        if (!$contextId || !$this->getSetting($contextId, 'enabled')) {
            return Hook::CONTINUE;
        }

        $policyDoi = $this->getContextSetting($contextId, 'policyDoi');
        if ($policyDoi === '') {
            return Hook::CONTINUE;
        }

        CrossmarkXml::apply(
            $doc,
            $policyDoi,
            $this->getContextSetting($contextId, 'domain'),
            function (string $articleDoi) use ($contextId): array {
                $submission = Repo::submission()->getByDoi($articleDoi, $contextId);
                $publication = $submission?->getCurrentPublication();
                return $publication ? CrossmarkUpdates::depositable($publication->getData('crossmarkUpdates')) : [];
            }
        );

        return Hook::CONTINUE;
    }

    protected function resolveDepositContextId(DOMDocument $doc): ?int
    {
        foreach ($doc->getElementsByTagName('journal_article') as $journalArticle) {
            foreach ($journalArticle->getElementsByTagName('doi') as $doiNode) {
                if ($doiNode->parentNode?->localName !== 'doi_data') {
                    continue;
                }
                $contextId = DB::table('dois')->where('doi', trim($doiNode->nodeValue))->value('context_id');
                if ($contextId) {
                    return (int) $contextId;
                }
            }
        }
        $context = Application::get()->getRequest()->getContext();
        return $context ? (int) $context->getId() : null;
    }

    public function onTemplateDisplay(string $hookName, array $params): bool
    {
        $templateMgr = $params[0];
        $template = $params[1];
        $request = Application::get()->getRequest();

        if (!$request->getRouter() instanceof PKPPageRouter) {
            return Hook::CONTINUE;
        }

        $context = $request->getContext();
        if (!$context) {
            return Hook::CONTINUE;
        }

        if ($template === 'workflow/workflow.tpl') {
            $this->addWorkflowAssets($templateMgr, $request);
        } elseif ($template === 'frontend/pages/article.tpl') {
            $this->addCrossmarkAssets($templateMgr, $request, $context->getId());
        } else {
            $this->addRetractionsList($templateMgr, $request, $context->getId());
        }

        return Hook::CONTINUE;
    }

    protected function addWorkflowAssets(TemplateManager $templateMgr, $request): void
    {
        $saveUrl = $request->getDispatcher()->url($request, Application::ROUTE_COMPONENT, null, self::HANDLER, 'saveUpdates');
        $i18n = json_encode([
            'saving' => __('common.saving'),
            'saved' => __('form.saved'),
            'error' => __('common.error'),
            'saveUrl' => $saveUrl,
            'dateFormatShort' => $templateMgr->getTemplateVars('dateFormatShort'),
        ]);
        $templateMgr->addJavaScript(
            'crossmark-i18n',
            "window.crossmarkI18n = {$i18n};",
            ['contexts' => 'backend', 'inline' => true, 'priority' => TemplateManager::STYLE_SEQUENCE_CORE]
        );
        $templateMgr->addJavaScript(
            'crossmark-workflow',
            $request->getBaseUrl() . '/' . $this->getPluginPath() . '/js/workflow.js',
            ['contexts' => 'backend', 'priority' => TemplateManager::STYLE_SEQUENCE_LATE]
        );
    }

    protected function addCrossmarkAssets(TemplateManager $templateMgr, $request, int $contextId): void
    {
        $doi = $this->getDisplayedDoi($templateMgr, $contextId);
        if (!$doi) {
            return;
        }

        $templateMgr->addHeader(
            'crossmarkDoi',
            '<meta name="dc.identifier" content="doi:' . htmlspecialchars($doi, ENT_QUOTES) . '">',
            ['contexts' => ['frontend'], 'priority' => TemplateManager::STYLE_SEQUENCE_CORE]
        );
        $templateMgr->addJavaScript(
            'crossmark-widget',
            self::WIDGET_URL,
            ['contexts' => ['frontend'], 'priority' => TemplateManager::STYLE_SEQUENCE_LATE]
        );
        if (in_array($this->getButtonPosition($contextId), [self::POSITION_TITLE, self::POSITION_DOI], true)) {
            $templateMgr->addJavaScript(
                'crossmark-frontend',
                $request->getBaseUrl() . '/' . $this->getPluginPath() . '/js/frontend.js',
                ['contexts' => ['frontend'], 'priority' => TemplateManager::STYLE_SEQUENCE_LATE]
            );
        }
    }

    public function getButtonPosition(int $contextId): string
    {
        $position = $this->getContextSetting($contextId, 'buttonPosition');
        return in_array($position, self::POSITIONS, true) ? $position : self::DEFAULT_POSITION;
    }

    public function addCrossmarkButton(string $hookName, array $params): bool
    {
        $smarty = &$params[1];
        $output = &$params[2];

        $context = Application::get()->getRequest()->getContext();
        $doi = $context ? $this->getDisplayedDoi($smarty, $context->getId()) : null;
        if (!$doi) {
            return Hook::CONTINUE;
        }

        $position = $this->getButtonPosition($context->getId());
        $hookForPosition = $position === self::POSITION_SIDEBAR ? 'Templates::Article::Details' : 'Templates::Article::Main';
        if ($hookName !== $hookForPosition) {
            return Hook::CONTINUE;
        }

        $smarty->assign([
            'crossmarkDoi' => $doi,
            'crossmarkLogoUrl' => self::LOGO_URL,
            'crossmarkPosition' => $position,
        ]);
        $output .= $smarty->fetch($this->getTemplateResource('crossmarkButton.tpl'));
        return Hook::CONTINUE;
    }

    protected function getDisplayedDoi($templateMgr, int $contextId): ?string
    {
        if ($this->getContextSetting($contextId, 'policyDoi') === '') {
            return null;
        }
        $publication = $templateMgr->getTemplateVars('publication');
        return $publication?->getDoi() ?: null;
    }

    protected function addRetractionsList(TemplateManager $templateMgr, $request, int $contextId): void
    {
        $policyPagePath = $this->getContextSetting($contextId, 'policyPagePath');
        if ($policyPagePath === ''
            || $request->getRouter()->getRequestedPage($request) !== $policyPagePath
            || !is_string($templateMgr->getTemplateVars('content'))) {
            return;
        }

        $templateMgr->assign('crossmarkRows', $this->getPublishedUpdates($request, $contextId));
        $templateMgr->addStyleSheet(
            'crossmark-updates-list',
            $request->getBaseUrl() . '/' . $this->getPluginPath() . '/css/retractionsList.css',
            ['contexts' => ['frontend']]
        );

        $listHtml = $templateMgr->fetch($this->getTemplateResource('retractionsList.tpl'));
        $templateMgr->assign('content', $templateMgr->getTemplateVars('content') . $listHtml);
    }

    protected function getPublishedUpdates($request, int $contextId): array
    {
        $publicationIds = DB::table('publication_settings as ps')
            ->join('publications as p', 'p.publication_id', '=', 'ps.publication_id')
            ->join('submissions as s', function ($join) {
                $join->on('s.submission_id', '=', 'p.submission_id')
                    ->on('s.current_publication_id', '=', 'p.publication_id');
            })
            ->where('ps.setting_name', 'crossmarkUpdates')
            ->whereNotIn('ps.setting_value', ['', 'null', '[]'])
            ->where('s.context_id', $contextId)
            ->where('p.status', Submission::STATUS_PUBLISHED)
            ->pluck('ps.publication_id');

        $rows = [];
        foreach ($publicationIds as $publicationId) {
            $publication = Repo::publication()->get((int) $publicationId);
            $submission = $publication ? Repo::submission()->get($publication->getData('submissionId')) : null;
            if (!$submission) {
                continue;
            }
            $notice = [
                'title' => $publication->getLocalizedFullTitle(),
                'url' => $request->url(null, 'article', 'view', [$submission->getBestId()]),
                'doi' => $publication->getDoi(),
            ];
            foreach (CrossmarkUpdates::depositable($publication->getData('crossmarkUpdates')) as $update) {
                $rows[] = [
                    'notice' => $notice,
                    'type' => $update['type'],
                    'date' => $update['date'],
                    'target' => $this->describeUpdatedWork($request, $contextId, $update['doi']),
                ];
            }
        }

        usort($rows, fn ($a, $b) => strcmp($b['date'], $a['date']));
        return $rows;
    }

    protected function describeUpdatedWork($request, int $contextId, string $doi): array
    {
        $submission = Repo::submission()->getByDoi($doi, $contextId);
        if ($submission && $submission->getData('status') === Submission::STATUS_PUBLISHED) {
            return [
                'title' => $submission->getCurrentPublication()->getLocalizedFullTitle(),
                'url' => $request->url(null, 'article', 'view', [$submission->getBestId()]),
                'doi' => $doi,
            ];
        }
        return ['title' => null, 'url' => 'https://doi.org/' . $doi, 'doi' => $doi];
    }
}

if (!PKP_STRICT_MODE) {
    class_alias('\APP\plugins\generic\crossmark\CrossmarkPlugin', '\CrossmarkPlugin');
}
