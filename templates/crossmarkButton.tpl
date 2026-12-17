{**
 * @file plugins/generic/crossmark/templates/crossmarkButton.tpl
 *
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @brief Renders the Crossmark button on the article landing page.
 *}
<section class="item crossmark crossmark--{$crossmarkPosition|escape}" data-crossmark-position="{$crossmarkPosition|escape}">
	<a href="https://crossmark.crossref.org/dialog?doi={$crossmarkDoi|escape:'url'}&amp;domain=html" data-target="crossmark" class="crossmark_button">
		<img src="{$crossmarkLogoUrl|escape}" width="150" style="width:150px;max-width:100%;height:auto;" alt="{translate key="plugins.generic.crossmark.button.alt"}">
	</a>
</section>
