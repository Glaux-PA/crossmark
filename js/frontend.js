/**
 * @file plugins/generic/crossmark/js/frontend.js
 *
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @brief Frontend script: places the Crossmark button on the article landing page.
 */

(() => {
  const targets = {
    title: [".page_title", "article h1", "main h1"],
    doi: [".item.doi"],
  };

  const place = () => {
    const button = document.querySelector(
      ".item.crossmark[data-crossmark-position]",
    );
    const selectors = targets[button?.dataset.crossmarkPosition];
    if (!selectors) {
      return;
    }
    for (const selector of selectors) {
      const anchor = document.querySelector(selector);
      if (anchor) {
        if (anchor.nextElementSibling !== button) {
          anchor.after(button);
        }
        return;
      }
    }
  };

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", place);
  } else {
    place();
  }
})();
