/**
 * @file plugins/generic/crossmark/js/workflow.js
 *
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @brief Workflow script: manages the Crossmark updates tab in the editorial backend.
 */

(() => {
  const i18n = window.crossmarkI18n ?? {};

  const init = () => {
    const form = document.getElementById("crossmarkUpdatesForm");
    if (!form) {
      return setTimeout(init, 200);
    }
    if (form.dataset.crossmarkInit) {
      return;
    }
    form.dataset.crossmarkInit = "1";

    const rows = document.getElementById("crossmarkUpdatesRows");
    const addBtn = document.getElementById("crossmarkAddRow");
    const tplHost = document.getElementById("crossmarkUpdateRowTemplate");
    const tplTr = tplHost?.querySelector("tr.crossmark-update-row");
    const tplHtml = tplTr?.outerHTML ?? null;
    let nextIdx = rows?.querySelectorAll("tr.crossmark-update-row").length ?? 0;

    if (addBtn && tplHtml && rows) {
      addBtn.addEventListener("click", () => {
        const html = tplHtml.replace(/__IDX__/g, String(nextIdx++));
        const wrap = document.createElement("tbody");
        wrap.innerHTML = html;
        const tr = wrap.querySelector("tr.crossmark-update-row");
        if (tr) {
          rows.appendChild(tr);
        }
      });
    }

    form.addEventListener("click", (e) => {
      if (e.target?.classList?.contains("crossmark-remove-row")) {
        e.target.closest("tr.crossmark-update-row")?.remove();
      }
    });

    const submitBtn = form.querySelector("button[type=submit]");
    const saveStatus = document.getElementById("crossmarkSaveStatus");

    const showStatus = (spinner, check, text) => {
      if (!saveStatus) {
        return;
      }
      saveStatus.className = "pkpFormPage__status";
      saveStatus.style.display = "inline-block";
      saveStatus.innerHTML =
        (spinner
          ? '<span class="pkpSpinner" aria-hidden="true"></span> '
          : "") +
        (check ? '<span class="fa fa-check" aria-hidden="true"></span> ' : "") +
        text;
    };

    const hideStatus = () => {
      if (saveStatus) {
        saveStatus.style.display = "none";
      }
    };

    // Uses the REST API directly because the component router $$$call$$$ URLs
    // are unreliable on some Apache configurations.
    form.addEventListener("submit", async (e) => {
      e.preventDefault();
      if (submitBtn) {
        submitBtn.disabled = true;
      }
      showStatus(true, false, i18n.saving ?? "");

      const submissionId = form.querySelector("[name=submissionId]").value;
      const publicationId = form.querySelector("[name=publicationId]").value;

      const rowData = [
        ...form.querySelectorAll("tr.crossmark-update-row"),
      ].reduce((acc, tr) => {
        const type = tr.querySelector("select")?.value ?? "";
        const doi =
          tr.querySelectorAll("input[type=text],input[type=date]")[0]?.value ??
          "";
        const date =
          tr.querySelectorAll("input[type=text],input[type=date]")[1]?.value ??
          "";
        if (type || doi || date) {
          acc.push({ type, doi, date });
        }
        return acc;
      }, []);

      const fd = new FormData();
      fd.append("csrfToken", window.pkp?.currentUser?.csrfToken ?? "");
      fd.append("submissionId", submissionId);
      fd.append("publicationId", publicationId);
      fd.append(
        "crossmarkUpdates",
        rowData.length ? JSON.stringify(rowData) : "",
      );

      try {
        const r = await fetch(i18n.saveUrl, {
          method: "POST",
          credentials: "same-origin",
          body: fd,
        });
        const data = await r.json();
        if (submitBtn) {
          submitBtn.disabled = false;
        }
        if (data && !data.error) {
          showStatus(false, true, i18n.saved ?? "");
          setTimeout(hideStatus, 4000);
        } else {
          showStatus(false, false, i18n.error ?? "");
        }
      } catch {
        if (submitBtn) {
          submitBtn.disabled = false;
        }
        showStatus(false, false, i18n.error ?? "");
      }
    });

    const apiData = document.getElementById("crossmarkApiData");
    if (!apiData) {
      return;
    }

    const doi = apiData.getAttribute("data-doi");
    if (!doi) {
      return;
    }

    let ojsUpdates = [];
    try {
      ojsUpdates = JSON.parse(apiData.getAttribute("data-updates") || "[]");
    } catch {}

    fetch(`https://api.crossref.org/works/${encodeURIComponent(doi)}`)
      .then((r) => r.json())
      .then((data) => {
        const crList = data?.message?.["update-to"] ?? [];
        const missing = crList.filter(
          (cu) => !ojsUpdates.some((ou) => ou.doi === cu.DOI),
        );
        if (!missing.length) {
          return;
        }
        const warn = document.getElementById("crossmarkCrWarning");
        if (warn) {
          warn.hidden = false;
          warn.dataset.missing = JSON.stringify(missing);
        }
      })
      .catch(() => {});

    document
      .getElementById("crossmarkImportBtn")
      ?.addEventListener("click", () => {
        const warn = document.getElementById("crossmarkCrWarning");
        if (!warn) {
          return;
        }

        let missing = [];
        try {
          missing = JSON.parse(warn.dataset.missing || "[]");
        } catch {}

        missing.forEach((cu) => {
          if (!tplHtml || !rows) {
            return;
          }
          const html = tplHtml.replace(/__IDX__/g, String(nextIdx++));
          const wrap = document.createElement("tbody");
          wrap.innerHTML = html;
          const tr = wrap.querySelector("tr.crossmark-update-row");
          if (!tr) {
            return;
          }

          const sel = tr.querySelector("select");
          const inputs = tr.querySelectorAll("input");
          if (sel) {
            sel.value = cu.type ?? "";
          }
          if (inputs[0]) {
            inputs[0].value = cu.DOI ?? "";
          }
          if (inputs[1]) {
            const dp = cu.updated?.["date-parts"]?.[0] ?? [];
            if (dp[0]) {
              const m = String(dp[1] ?? 1).padStart(2, "0");
              const d = String(dp[2] ?? 1).padStart(2, "0");
              inputs[1].value = `${dp[0]}-${m}-${d}`;
            }
          }
          rows.appendChild(tr);
        });

        warn.hidden = true;
      });
  };

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();
