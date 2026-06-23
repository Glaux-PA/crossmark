/**
 * @file plugins/generic/crossmark/js/frontend.js
 *
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @brief Frontend script: injects the Crossmark button on the article landing page.
 */

(() => {
  const data = window.crossmarkButton ?? {};

  document.addEventListener("DOMContentLoaded", () => {
    if (document.querySelector(".item.crossmark")) {
      return;
    }

    const anchor =
      document.querySelector(".item.doi") ??
      document.querySelector(".entry_details") ??
      document.querySelector("main");
    if (!anchor) {
      return;
    }

    anchor.insertAdjacentHTML("afterend", data.html ?? "");

    const trigger = document.querySelector(".crossmark-trigger");
    const dialog = document.querySelector(".crossmark-dialog");
    const frame = dialog?.querySelector("iframe");
    const close = dialog?.querySelector(".crossmark-dialog-close");

    if (!trigger || !dialog || !frame) {
      return;
    }

    const closeDialog = () => {
      dialog.close();
      frame.src = "";
      document.body.style.overflow = "";
    };

    trigger.addEventListener("click", (e) => {
      e.preventDefault();
      frame.src = trigger.href;
      dialog.showModal();
      document.body.style.overflow = "hidden";
    });

    close?.addEventListener("click", closeDialog);

    dialog.addEventListener("click", (e) => {
      if (e.target === dialog) {
        closeDialog();
      }
    });
  });
})();
