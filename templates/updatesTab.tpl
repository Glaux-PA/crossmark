{**
 * @file plugins/generic/crossmark/templates/updatesTab.tpl
 *
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @brief Renders the Crossmark updates tab in the editorial workflow.
 *}
<tab id="crossmark" label="{translate key="plugins.generic.crossmark.updates.tabLabel"}">
	<div v-pre>
		<form class="pkp_form" id="crossmarkUpdatesForm">
			<input type="hidden" name="submissionId" value="{$crossmarkSubmissionId|escape}">
			<input type="hidden" name="publicationId" value="{$crossmarkPublicationId|escape}">

			<div class="pkpNotification" style="margin-bottom:1rem;">
				{translate key="plugins.generic.crossmark.updates.help"}
			</div>

			{if !$crossmarkHasDoi}
				<div class="pkpNotification pkpNotification--warning" style="margin-bottom:1rem;">
					{translate key="plugins.generic.crossmark.updates.noDoi"}
				</div>
			{/if}

			{if $crossmarkArticleDoi}
				<div id="crossmarkApiData" data-doi="{$crossmarkArticleDoi|escape}"
					data-updates="{$crossmarkUpdatesJson|escape}" hidden></div>
				<div id="crossmarkCrWarning" hidden class="pkpNotification pkpNotification--warning"
					style="margin-bottom:1rem;">
					<p style="margin:0 0 .5rem;">{translate key="plugins.generic.crossmark.api.warning"}</p>
					<ul id="crossmarkCrMissingList" style="margin:0 0 .75rem;"></ul>
					{if $crossmarkCanEdit}
						<button type="button" class="pkp_button" id="crossmarkImportBtn">
							{translate key="plugins.generic.crossmark.api.import"}
						</button>
					{/if}
				</div>
				<div id="crossmarkCrThirdParty" hidden class="pkpNotification" style="margin-bottom:1rem;">
					<p style="margin:0 0 .5rem;">{translate key="plugins.generic.crossmark.api.thirdParty"}</p>
					<ul id="crossmarkCrThirdPartyList" style="margin:0;"></ul>
				</div>
			{/if}

			<table class="pkp_table" id="crossmarkUpdatesTable" style="width:100%; margin-top:1em;">
				<thead>
					<tr>
						<th style="width:25%;">{translate key="plugins.generic.crossmark.updates.type"}</th>
						<th>{translate key="plugins.generic.crossmark.updates.doi"}</th>
						<th style="width:14em;">{translate key="plugins.generic.crossmark.updates.date"}</th>
						{if $crossmarkCanEdit}<th style="width:3em;"></th>{/if}
					</tr>
				</thead>
				<tbody id="crossmarkUpdatesRows">
					<tr class="crossmark-empty-row"{if $crossmarkUpdates} hidden{/if}>
						<td colspan="{if $crossmarkCanEdit}4{else}3{/if}">{translate key="plugins.generic.crossmark.updates.empty"}</td>
					</tr>
					{foreach from=$crossmarkUpdates item=row key=i}
						<tr class="crossmark-update-row">
							<td>
								<select name="updates[{$i}][type]" class="pkpFormField__input" style="width:100%;" {if !$crossmarkCanEdit}disabled{/if}>
									<option value="">—</option>
									{foreach from=$crossmarkUpdateTypes item=t}
										<option value="{$t|escape}" {if $row.type === $t}selected{/if}>
											{translate key="plugins.generic.crossmark.updates.type.`$t`"}
										</option>
									{/foreach}
								</select>
							</td>
							<td><input type="text" name="updates[{$i}][doi]" class="pkpFormField__input" style="width:100%;" value="{$row.doi|escape}"
									placeholder="10.xxxx/yyyy" {if !$crossmarkCanEdit}readonly{/if}></td>
							<td><input type="date" name="updates[{$i}][date]" class="pkpFormField__input" style="width:100%;" value="{$row.date|escape}"
									{if !$crossmarkCanEdit}readonly{/if}></td>
							{if $crossmarkCanEdit}
								<td><button type="button" class="pkp_button pkp_button_offset crossmark-remove-row"
										title="{translate key="common.delete"}">×</button></td>
							{/if}
						</tr>
					{/foreach}
				</tbody>
			</table>

			<ul id="crossmarkErrors" class="pkpNotification pkpNotification--warning" hidden style="margin:1rem 0 0; padding-left:1.75rem;"></ul>

			{if $crossmarkCanEdit}
				<div id="crossmarkUpdateRowTemplate" hidden>
					<table>
						<tbody>
							<tr class="crossmark-update-row">
								<td>
									<select name="updates[__IDX__][type]" class="pkpFormField__input" style="width:100%;">
										<option value="">—</option>
										{foreach from=$crossmarkUpdateTypes item=t}
											<option value="{$t|escape}">
												{translate key="plugins.generic.crossmark.updates.type.`$t`"}</option>
										{/foreach}
									</select>
								</td>
								<td><input type="text" name="updates[__IDX__][doi]" class="pkpFormField__input" style="width:100%;" placeholder="10.xxxx/yyyy"></td>
								<td><input type="date" name="updates[__IDX__][date]" class="pkpFormField__input" style="width:100%;"></td>
								<td><button type="button" class="pkp_button pkp_button_offset crossmark-remove-row"
										title="{translate key="common.delete"}">×</button></td>
							</tr>
						</tbody>
					</table>
				</div>
				<div style="margin-top:1em; display:flex; align-items:center; gap:.75em; flex-wrap:wrap;">
					<button type="button" class="pkp_button" id="crossmarkAddRow">
						{translate key="plugins.generic.crossmark.updates.add"}
					</button>
					<span id="crossmarkSaveStatus" class="pkpFormPage__status" style="display:none;"></span>
					<button type="submit" class="pkp_button pkp_button_primary">
						{translate key="common.save"}
					</button>
				</div>
			{/if}
		</form>
	</div>
</tab>
