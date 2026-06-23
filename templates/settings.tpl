{**
 * @file plugins/generic/crossmark/templates/settings.tpl
 *
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @brief Plugin settings form template.
 *}
<script>
	$(function() {ldelim}
	$('#crossmarkSettings').pkpHandler('$.pkp.controllers.form.AjaxFormHandler');
	{rdelim});
</script>

<form class="pkp_form" id="crossmarkSettings" method="POST"
	action="{url router=$smarty.const.ROUTE_COMPONENT op="manage" category="generic" plugin=$pluginName verb="settings" save=true}">
	{csrf}

	{fbvFormArea id="crossmarkSettingsArea"}

	{fbvFormSection label="plugins.generic.crossmark.policyDoi" description="plugins.generic.crossmark.policyDoi.description"}
	{fbvElement type="text" id="policyDoi" value=$policyDoi size=$fbvStyles.size.MEDIUM}
	{/fbvFormSection}

	{fbvFormSection label="plugins.generic.crossmark.domain" description="plugins.generic.crossmark.domain.description"}
	{fbvElement type="text" id="domain" value=$domain size=$fbvStyles.size.MEDIUM}
	{/fbvFormSection}

	{fbvFormSection label="plugins.generic.crossmark.policyPagePath" description="plugins.generic.crossmark.policyPagePath.description"}
	{fbvElement type="text" id="policyPagePath" value=$policyPagePath size=$fbvStyles.size.MEDIUM}
	{/fbvFormSection}

	{/fbvFormArea}

	{fbvFormButtons submitText="common.save"}
</form>