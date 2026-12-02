<?php

/**
 * @file plugins/generic/crossmark/CrossmarkSettingsForm.php
 *
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @brief Settings form for the Crossmark plugin.
 */

namespace APP\plugins\generic\crossmark;

use APP\core\Application;
use APP\notification\NotificationManager;
use APP\plugins\generic\crossmark\classes\CrossmarkUpdates;
use APP\template\TemplateManager;
use PKP\form\Form;
use PKP\form\validation\FormValidatorCSRF;
use PKP\form\validation\FormValidatorInSet;
use PKP\form\validation\FormValidatorPost;
use PKP\form\validation\FormValidatorRegExp;
use PKP\notification\PKPNotification;

class CrossmarkSettingsForm extends Form
{
    public const FIELDS = ['policyDoi', 'domain', 'policyPagePath', 'buttonPosition'];

    public function __construct(public CrossmarkPlugin $plugin, public int $contextId)
    {
        parent::__construct($plugin->getTemplateResource('settings.tpl'));

        $this->addCheck(new FormValidatorRegExp($this, 'policyDoi', 'optional', 'plugins.generic.crossmark.policyDoi.invalid', CrossmarkUpdates::DOI_PATTERN));
        $this->addCheck(new FormValidatorRegExp($this, 'domain', 'optional', 'plugins.generic.crossmark.domain.invalid', '/^[a-zA-Z0-9]([a-zA-Z0-9-]*[a-zA-Z0-9])?(\.[a-zA-Z0-9]([a-zA-Z0-9-]*[a-zA-Z0-9])?)+$/'));
        $this->addCheck(new FormValidatorRegExp($this, 'policyPagePath', 'optional', 'plugins.generic.crossmark.policyPagePath.invalid', '/^[a-zA-Z0-9._-]+$/'));
        $this->addCheck(new FormValidatorInSet($this, 'buttonPosition', 'required', 'plugins.generic.crossmark.buttonPosition.invalid', CrossmarkPlugin::POSITIONS));
        $this->addCheck(new FormValidatorPost($this));
        $this->addCheck(new FormValidatorCSRF($this));
    }

    public function initData()
    {
        foreach (self::FIELDS as $field) {
            $this->setData($field, $this->plugin->getSetting($this->contextId, $field));
        }
        $this->setData('buttonPosition', $this->plugin->getButtonPosition($this->contextId));
        parent::initData();
    }

    public function readInputData()
    {
        $this->readUserVars(self::FIELDS);
        $this->setData('policyDoi', CrossmarkUpdates::cleanDoi((string) $this->getData('policyDoi')));
        foreach (['domain', 'policyPagePath', 'buttonPosition'] as $field) {
            $this->setData($field, trim((string) $this->getData($field)));
        }
        parent::readInputData();
    }

    public function fetch($request, $template = null, $display = false)
    {
        $positions = [];
        foreach (CrossmarkPlugin::POSITIONS as $position) {
            $positions[$position] = __("plugins.generic.crossmark.buttonPosition.{$position}");
        }
        TemplateManager::getManager($request)->assign([
            'pluginName' => $this->plugin->getName(),
            'crossmarkPositions' => $positions,
        ]);
        return parent::fetch($request, $template, $display);
    }

    public function execute(...$functionArgs)
    {
        foreach (self::FIELDS as $field) {
            $this->plugin->updateSetting($this->contextId, $field, (string) $this->getData($field), 'string');
        }

        $user = Application::get()->getRequest()->getUser();
        if ($user) {
            (new NotificationManager())->createTrivialNotification(
                $user->getId(),
                PKPNotification::NOTIFICATION_TYPE_SUCCESS,
                ['contents' => __('common.changesSaved')]
            );
        }

        return parent::execute(...$functionArgs);
    }
}
