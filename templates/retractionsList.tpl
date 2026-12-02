{**
 * @file plugins/generic/crossmark/templates/retractionsList.tpl
 *
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @brief List of articles with post-publication updates, injected into the policy page.
 *}
<section class="crossmark_retractions">
	<h2>{translate key="plugins.generic.crossmark.retractionsList.heading"}</h2>
	<p class="crossmark_retractions__intro">{translate key="plugins.generic.crossmark.retractionsList.intro"}</p>

	{if $crossmarkRows}
		<div class="crossmark_retractions__scroll">
			<table class="crossmark_retractions__table">
				<thead>
					<tr>
						<th scope="col">{translate key="plugins.generic.crossmark.retractionsList.colArticle"}</th>
						<th scope="col">{translate key="plugins.generic.crossmark.retractionsList.colType"}</th>
						<th scope="col">{translate key="plugins.generic.crossmark.retractionsList.colNotice"}</th>
					</tr>
				</thead>
				<tbody>
					{foreach from=$crossmarkRows item=row}
						<tr>
							<td>
								{if $row.target.title}
									<a href="{$row.target.url|escape}">{$row.target.title|escape}</a>
									<span class="crossmark_retractions__doi">DOI: {$row.target.doi|escape}</span>
								{else}
									<a href="{$row.target.url|escape}">DOI: {$row.target.doi|escape}</a>
									<span class="crossmark_retractions__doi">{translate key="plugins.generic.crossmark.retractionsList.external"}</span>
								{/if}
							</td>
							<td>
								<strong>{translate key="plugins.generic.crossmark.updates.type.`$row.type`"}</strong>
								<span class="crossmark_retractions__doi">{$row.date|date_format:$dateFormatShort}</span>
							</td>
							<td>
								<a href="{$row.notice.url|escape}">{$row.notice.title|escape}</a>
								{if $row.notice.doi}
									<span class="crossmark_retractions__doi">DOI: {$row.notice.doi|escape}</span>
								{/if}
							</td>
						</tr>
					{/foreach}
				</tbody>
			</table>
		</div>
	{else}
		<p>{translate key="plugins.generic.crossmark.retractionsList.empty"}</p>
	{/if}
</section>
