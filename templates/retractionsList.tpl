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

	{if $crossmarkArticles}
		<div class="crossmark_retractions__scroll">
			<table class="crossmark_retractions__table">
				<thead>
					<tr>
						<th>{translate key="plugins.generic.crossmark.retractionsList.colArticle"}</th>
						<th>{translate key="plugins.generic.crossmark.retractionsList.colType"}</th>
						<th>{translate key="plugins.generic.crossmark.retractionsList.colDate"}</th>
					</tr>
				</thead>
				<tbody>
					{foreach from=$crossmarkArticles item=article}
						{foreach from=$article.updates item=update}
							<tr>
								<td>
									<a href="{$article.url|escape}">{$article.title|escape}</a>
									{if $article.doi}
										<span class="crossmark_retractions__doi">{$article.doi|escape}</span>
									{/if}
								</td>
								<td>{translate key="plugins.generic.crossmark.updates.type.`$update.type`"}</td>
								<td>{$update.date|escape}</td>
							</tr>
						{/foreach}
					{/foreach}
				</tbody>
			</table>
		</div>
	{else}
		<p>{translate key="plugins.generic.crossmark.retractionsList.empty"}</p>
	{/if}
</section>