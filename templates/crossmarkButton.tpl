{**
 * @file plugins/generic/crossmark/templates/crossmarkButton.tpl
 *
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @brief Renders the Crossmark button and dialog on the article landing page.
 *}
<section class="item crossmark">
	<a href="{$crossmarkDialogUrl|escape}"
	   class="crossmark-trigger"
	   style="display: inline-block; line-height: 0; cursor: pointer;">
		<img src="https://crossmark-cdn.crossref.org/widget/v2.0/logos/CROSSMARK_Color_horizontal.svg"
		     alt="CrossMark"
		     style="width: 130px; max-width: 100%; height: auto; display: inline-block;" />
	</a>
	<dialog class="crossmark-dialog" style="padding:0; border:none; border-radius:4px; box-shadow:0 4px 32px rgba(0,0,0,.35); width:min(700px,95vw); height:min(560px,90vh); overflow:hidden; position:fixed; top:50%; left:50%; transform:translate(-50%,-50%); margin:0;">
		<button class="crossmark-dialog-close" aria-label="Close" style="position:absolute; top:.5rem; right:.75rem; z-index:1; background:none; border:none; font-size:1.5rem; cursor:pointer; line-height:1; color:#555;">&times;</button>
		<iframe class="crossmark-dialog-frame" src="" style="width:100%; height:100%; border:none; display:block;"></iframe>
	</dialog>
</section>
