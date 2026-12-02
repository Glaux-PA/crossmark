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

    const syncEmptyRow = () => {
      const empty = rows?.querySelector("tr.crossmark-empty-row");
      if (empty) {
        empty.hidden = !!rows.querySelector("tr.crossmark-update-row");
      }
    };

    const typeLabel = (cu) =>
      form
        .querySelector(`select option[value="${cu.type}"]`)
        ?.textContent.trim() ||
      cu.label ||
      cu.type;

    if (addBtn && tplHtml && rows) {
      addBtn.addEventListener("click", () => {
        const html = tplHtml.replace(/__IDX__/g, String(nextIdx++));
        const wrap = document.createElement("tbody");
        wrap.innerHTML = html;
        const tr = wrap.querySelector("tr.crossmark-update-row");
        if (tr) {
          rows.appendChild(tr);
          syncEmptyRow();
        }
      });
    }

    form.addEventListener("click", (e) => {
      if (e.target?.classList?.contains("crossmark-remove-row")) {
        e.target.closest("tr.crossmark-update-row")?.remove();
        syncEmptyRow();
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

    const errorList = document.getElementById("crossmarkErrors");
    const showErrors = (messages) => {
      if (!errorList) {
        return;
      }
      errorList.replaceChildren(
        ...messages.map((message) => {
          const li = document.createElement("li");
          li.textContent = message;
          return li;
        }),
      );
      errorList.hidden = !messages.length;
    };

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
        if (data && data.status) {
          showErrors([]);
          showStatus(false, true, i18n.saved ?? "");
          setTimeout(hideStatus, 4000);
        } else {
          showErrors(Array.isArray(data?.content) ? data.content : []);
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

    const toDate = (cu) => {
      const dp = cu.updated?.["date-parts"]?.[0] ?? [];
      if (!dp[0]) {
        return "";
      }
      const m = String(dp[1] ?? 1).padStart(2, "0");
      const d = String(dp[2] ?? 1).padStart(2, "0");
      return `${dp[0]}-${m}-${d}`;
    };

    const formatDate = (iso) => {
      const format = i18n.dateFormatShort;
      if (!iso || !format) {
        return iso;
      }
      const [y, m, d] = iso.split("-").map(Number);
      const date = new Date(y, m - 1, d);
      const month = (style) =>
        date.toLocaleDateString(document.documentElement.lang || undefined, {
          month: style,
        });
      const parts = {
        Y: String(y),
        y: String(y).slice(-2),
        m: String(m).padStart(2, "0"),
        n: String(m),
        d: String(d).padStart(2, "0"),
        j: String(d),
        F: month("long"),
        M: month("short"),
      };
      return format.replace(/[YymndjFM]/g, (code) => parts[code]);
    };

    const fillList = (id, items) => {
      const list = document.getElementById(id);
      if (!list) {
        return;
      }
      list.replaceChildren(
        ...items.map((cu) => {
          const li = document.createElement("li");
          li.textContent = [
            typeLabel(cu),
            cu.DOI,
            formatDate(toDate(cu)),
            cu.source === "publisher" ? "" : `(${cu.source})`,
          ]
            .filter(Boolean)
            .join(" · ");
          return li;
        }),
      );
    };

    fetch(`https://api.crossref.org/works/${encodeURIComponent(doi)}`)
      .then((r) => r.json())
      .then((data) => {
        const crList = (data?.message?.["update-to"] ?? []).map((cu) => ({
          ...cu,
          source: cu.source || "publisher",
        }));
        const missing = crList.filter(
          (cu) =>
            cu.source === "publisher" &&
            !ojsUpdates.some(
              (ou) =>
                ou.type === cu.type &&
                (ou.doi || "").toLowerCase() === (cu.DOI || "").toLowerCase(),
            ),
        );
        const thirdParty = crList.filter((cu) => cu.source !== "publisher");

        if (thirdParty.length) {
          fillList("crossmarkCrThirdPartyList", thirdParty);
          const box = document.getElementById("crossmarkCrThirdParty");
          if (box) {
            box.hidden = false;
          }
        }
        if (!missing.length) {
          return;
        }
        fillList("crossmarkCrMissingList", missing);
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
            inputs[1].value = toDate(cu);
          }
          rows.appendChild(tr);
          syncEmptyRow();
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
