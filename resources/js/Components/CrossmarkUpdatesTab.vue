<template>
  <div class="crossmarkTab">
    <p class="text-lg-normal mb-4">
      {{ t("plugins.generic.crossmark.updates.help") }}
    </p>

    <div v-if="isLoading && !loaded" class="flex items-center gap-2">
      <PkpSpinner />
      {{ t("common.loading") }}
    </div>

    <template v-else-if="loaded">
      <PkpNotification v-if="!doi" type="warning" class="mb-4">
        {{ t("plugins.generic.crossmark.updates.noDoi") }}
      </PkpNotification>

      <PkpNotification v-if="missingFromOjs.length" type="warning" class="mb-4">
        <p>{{ t("plugins.generic.crossmark.api.warning") }}</p>
        <ul class="crossmarkTab__list">
          <li
            v-for="item in missingFromOjs"
            :key="item.label + item.doi + item.date"
          >
            {{ item.label }} · {{ item.doi }} ·
            {{ formatShortDate(item.date) }}
          </li>
        </ul>
        <PkpButton v-if="canEdit" @click="importFromCrossref">
          {{ t("plugins.generic.crossmark.api.import") }}
        </PkpButton>
      </PkpNotification>

      <PkpNotification v-if="thirdPartyUpdates.length" class="mb-4">
        <p>{{ t("plugins.generic.crossmark.api.thirdParty") }}</p>
        <ul class="crossmarkTab__list">
          <li
            v-for="item in thirdPartyUpdates"
            :key="item.source + item.label + item.doi"
          >
            {{ item.label }} · {{ item.doi }} ·
            {{ formatShortDate(item.date) }} ({{ item.source }})
          </li>
        </ul>
      </PkpNotification>

      <PkpTable>
        <PkpTableHeader>
          <PkpTableColumn>
            {{ t("plugins.generic.crossmark.updates.type") }}
          </PkpTableColumn>
          <PkpTableColumn>
            {{ t("plugins.generic.crossmark.updates.doi") }}
          </PkpTableColumn>
          <PkpTableColumn>
            {{ t("plugins.generic.crossmark.updates.date") }}
          </PkpTableColumn>
          <PkpTableColumn v-if="canEdit">
            <span class="-screenReader">{{ t("common.delete") }}</span>
          </PkpTableColumn>
        </PkpTableHeader>
        <PkpTableBody>
          <PkpTableRow v-if="!rows.length">
            <PkpTableCell :colspan="canEdit ? 4 : 3">
              {{ t("plugins.generic.crossmark.updates.empty") }}
            </PkpTableCell>
          </PkpTableRow>
          <PkpTableRow v-for="(row, index) in rows" :key="row.key">
            <PkpTableCell class="crossmarkTab__cell--type">
              <select
                v-model="row.type"
                class="pkpFormField__input crossmarkTab__input"
                :disabled="!canEdit"
                :aria-label="t('plugins.generic.crossmark.updates.type')"
                :aria-invalid="!!rowErrors[index]"
              >
                <option value="">—</option>
                <option v-for="type in types" :key="type" :value="type">
                  {{ typeLabel(type) }}
                </option>
              </select>
            </PkpTableCell>
            <PkpTableCell>
              <input
                v-model.trim="row.doi"
                type="text"
                class="pkpFormField__input crossmarkTab__input"
                placeholder="10.xxxx/yyyy"
                :readonly="!canEdit"
                :aria-label="t('plugins.generic.crossmark.updates.doi')"
                :aria-invalid="!!rowErrors[index]"
              />
            </PkpTableCell>
            <PkpTableCell class="crossmarkTab__cell--date">
              <input
                v-model="row.date"
                type="date"
                class="pkpFormField__input crossmarkTab__input"
                :readonly="!canEdit"
                :aria-label="t('plugins.generic.crossmark.updates.date')"
                :aria-invalid="!!rowErrors[index]"
              />
            </PkpTableCell>
            <PkpTableCell v-if="canEdit" class="crossmarkTab__cell--action">
              <PkpButton is-warnable @click="removeRow(index)">
                {{ t("common.delete") }}
              </PkpButton>
            </PkpTableCell>
          </PkpTableRow>
        </PkpTableBody>
      </PkpTable>

      <PkpNotification
        v-if="errorMessages.length"
        type="warning"
        class="mt-4"
        role="alert"
      >
        <ul class="crossmarkTab__list">
          <li v-for="message in errorMessages" :key="message">
            {{ message }}
          </li>
        </ul>
      </PkpNotification>

      <div v-if="canEdit" class="mt-4 flex items-center gap-2">
        <PkpButton @click="addRow">
          {{ t("plugins.generic.crossmark.updates.add") }}
        </PkpButton>
        <PkpButton is-primary :disabled="isSaving" @click="save">
          {{ t("common.save") }}
        </PkpButton>
        <PkpSpinner v-if="isSaving" />
      </div>
    </template>
  </div>
</template>

<script setup>
import { computed, ref, watch } from "vue";

const props = defineProps({
  submission: { type: Object, required: true },
  publication: { type: Object, required: true },
});

const { useLocalize } = pkp.modules.useLocalize;
const { useUrl } = pkp.modules.useUrl;
const { useFetch } = pkp.modules.useFetch;
const { useNotify } = pkp.modules.useNotify;
const { useDate } = pkp.modules.useDate;
const { t } = useLocalize();
const { notify } = useNotify();
const { formatShortDate } = useDate();

const loaded = ref(false);
const isLoading = ref(false);
const isSaving = ref(false);
const canEdit = ref(false);
const doi = ref(null);
const types = ref([]);
const rows = ref([]);
const rowErrors = ref({});
const crossrefUpdates = ref([]);
let rowKey = 0;

const endpoint = computed(
  () => `crossmark/${props.submission.id}/publications/${props.publication.id}`,
);

function typeLabel(type) {
  return t(`plugins.generic.crossmark.updates.type.${type}`);
}

function toRows(updates) {
  return (updates || []).map((u) => ({ ...u, key: rowKey++ }));
}

function applyResponse(data) {
  canEdit.value = !!data.canEdit;
  doi.value = data.doi || null;
  types.value = data.types || [];
  rows.value = toRows(data.updates);
  rowErrors.value = {};
  loaded.value = true;
}

async function load() {
  isLoading.value = true;
  const requested = endpoint.value;
  const { apiUrl } = useUrl(requested);
  const { data, fetch } = useFetch(apiUrl);
  await fetch();
  if (requested !== endpoint.value) {
    return;
  }
  isLoading.value = false;
  if (data.value) {
    applyResponse(data.value);
    checkCrossref();
  }
}

function addRow() {
  rows.value.push({ type: "", doi: "", date: "", key: rowKey++ });
}

function removeRow(index) {
  rows.value.splice(index, 1);
  rowErrors.value = {};
}

const errorMessages = computed(() =>
  Object.values(rowErrors.value).flat().filter(Boolean),
);

async function save() {
  isSaving.value = true;
  const { apiUrl } = useUrl(endpoint.value);
  const { data, validationError, fetch } = useFetch(apiUrl, {
    method: "PUT",
    body: {
      updates: rows.value
        .map(({ type, doi, date }) => ({ type, doi, date }))
        .filter((r) => r.type || r.doi || r.date),
    },
    expectValidationError: true,
  });
  await fetch();
  isSaving.value = false;

  if (validationError.value) {
    rowErrors.value = validationError.value.updates || {};
    return;
  }
  if (data.value) {
    applyResponse(data.value);
    notify(t("form.saved"), "success");
  }
}

async function checkCrossref() {
  crossrefUpdates.value = [];
  if (!doi.value) {
    return;
  }
  const requested = doi.value;
  try {
    const response = await window.fetch(
      `https://api.crossref.org/works/${encodeURIComponent(requested)}`,
    );
    if (!response.ok) {
      return;
    }
    const json = await response.json();
    if (requested !== doi.value) {
      return;
    }
    crossrefUpdates.value = (json?.message?.["update-to"] || []).map((u) => {
      const parts = u.updated?.["date-parts"]?.[0] || [];
      const date = parts[0]
        ? `${parts[0]}-${String(parts[1] || 1).padStart(2, "0")}-${String(parts[2] || 1).padStart(2, "0")}`
        : "";
      const type = types.value.includes(u.type) ? u.type : "";
      return {
        type,
        label: type ? typeLabel(type) : u.label || u.type,
        doi: u.DOI || "",
        date,
        source: u.source || "publisher",
      };
    });
  } catch {
    crossrefUpdates.value = [];
  }
}

function sameUpdate(a, b) {
  return a.type === b.type && a.doi.toLowerCase() === b.doi.toLowerCase();
}

const missingFromOjs = computed(() =>
  crossrefUpdates.value.filter(
    (cu) =>
      cu.source === "publisher" &&
      !rows.value.some((row) => sameUpdate(row, cu)),
  ),
);

const thirdPartyUpdates = computed(() =>
  crossrefUpdates.value.filter((cu) => cu.source !== "publisher"),
);

function importFromCrossref() {
  missingFromOjs.value.forEach(({ type, doi, date }) => {
    rows.value.push({ type, doi, date, key: rowKey++ });
  });
}

watch(
  () => props.publication.id,
  () => {
    loaded.value = false;
    load();
  },
  { immediate: true },
);
</script>

<style>
.crossmarkTab__list {
  margin: 0.5rem 0;
  padding-inline-start: 1.25rem;
  list-style: disc;
}
.crossmarkTab__input {
  width: 100%;
  box-sizing: border-box;
}
.crossmarkTab__cell--type {
  width: 14rem;
}
.crossmarkTab__cell--date {
  width: 11rem;
}
.crossmarkTab__cell--action {
  width: 1%;
  white-space: nowrap;
}
</style>
