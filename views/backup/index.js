// views/backup/index.js — download data sheets and, for administrators, the whole application
// handed over by app-boot.js when the view is mounted
let html, render, root, client, zipParts;

const t = (key, ...args) => {
  let s = window.I18N?.[key] ?? key;
  args.forEach(a => { s = s.replace('%s', a); });
  return s;
};

// ── State ──────────────────────────────────────────────────────────────────

const state = {
  loading:  true,
  error:    null,        // { status, code, message } | null
  tables:   [],          // [{ name, id, short_title, count }]
  app:      null,        // { sqlite } — administrators only; null hides that box
  selected: new Set(),   // table names
  status:   {},          // { name: "working" | "done" | error text }
  busy:     "",          // "sheets" | "application" | "database" | ""
  appError: "",
};

// ── Helpers ────────────────────────────────────────────────────────────────

function normalizeApiError(err) {
  const raw = err?.payload ?? err;
  return {
    status:  raw?.status ?? err?.status,
    code:    raw?.code,
    message: raw?.message ?? err?.message ?? t("backup.error.unknown"),
  };
}

// 1011 (authentication required) and 1012 (authentication failed): the session is gone.
const isSessionError = e => e?.code === 1011 || e?.code === 1012;

const today = () => {
  const d = new Date();
  const two = n => String(n).padStart(2, "0");
  return `${d.getFullYear()}-${two(d.getMonth() + 1)}-${two(d.getDate())}`;
};

const available = () => state.tables.filter(tbl => Number(tbl.count) > 0);

function filenameOf(response, fallback) {
  const header = response.headers.get("Content-Disposition") || "";
  const match = header.match(/filename="?([^";]+)"?/i);
  return match ? match[1] : fallback;
}

function save(parts, name, type) {
  const url = URL.createObjectURL(new Blob(parts, { type }));
  const a = document.createElement("a");
  a.href = url;
  a.download = name;
  document.body.appendChild(a);
  a.click();
  a.remove();
  setTimeout(() => URL.revokeObjectURL(url), 60000);
}

// The Excel export of the sheet's own page: the same file its export button gives.
async function fetchSheet(tbl) {
  const name = `${tbl.short_title} ${today()}`;
  const query = new URLSearchParams({
    camila_visible_cols_only: "n",
    camila_worktable_export:  "dataonly",
    camila_pagnum:            "-1",
    camila_export_action:     "download",
    hidden:                   "camila_xls",
    camila_export_format:     "camila_xls",
    camila_xls:               "Esport",
    camila_export_filename:   name,
  });
  const response = await fetch(`cf_worktable${encodeURIComponent(tbl.id)}.php?${query}`,
    { credentials: "same-origin" });
  // without a session the page answers 200 with the sign-in form, not with a file
  const attached = (response.headers.get("Content-Disposition") || "").startsWith("attachment");
  if (!response.ok || !attached) throw new Error(t("backup.error.export"));
  return {
    name: filenameOf(response, `${name}.xls`),
    data: new Uint8Array(await response.arrayBuffer()),
  };
}

// ── Actions ────────────────────────────────────────────────────────────────

async function load() {
  state.loading = true;
  state.error = null;
  mount();
  try {
    const tables = await client.tables({ metadata: "1", count: "1" });
    state.tables = tables?.tables ?? [];
    try {
      state.app = await client.call("GET", "/worktable/backup/info");
    } catch (e) {
      const error = normalizeApiError(e);
      if (isSessionError(error) || error.status !== 403) throw e;
      state.app = null;   // not an administrator: the sheets only
    }
  } catch (e) {
    state.error = normalizeApiError(e);
  }
  state.loading = false;
  mount();
}

function toggle(name) {
  if (state.selected.has(name)) state.selected.delete(name);
  else state.selected.add(name);
  mount();
}

function toggleAll(checked) {
  available().forEach(tbl => checked ? state.selected.add(tbl.name) : state.selected.delete(tbl.name));
  mount();
}

// One sheet: its own file. Several: one ZIP with a file for each.
async function downloadSheets() {
  const chosen = available().filter(tbl => state.selected.has(tbl.name));
  if (!chosen.length) return;
  state.busy = "sheets";
  state.status = {};
  const files = [];
  for (const tbl of chosen) {
    state.status[tbl.name] = "working";
    mount();
    try {
      files.push(await fetchSheet(tbl));
      state.status[tbl.name] = "done";
    } catch (e) {
      state.status[tbl.name] = e?.message || t("backup.error.unknown");
    }
  }
  if (files.length === 1 && chosen.length === 1) {
    save([files[0].data], files[0].name, "application/vnd.ms-excel");
  } else if (files.length) {
    save(zipParts(files), `backup ${today()}.zip`, "application/zip");
  }
  state.busy = "";
  mount();
}

// The whole application, or the database file: built by the server, administrators only.
async function downloadFromServer(kind) {
  state.busy = kind;
  state.appError = "";
  mount();
  try {
    const config = window.APP_CONFIG;
    const response = await fetch(`${config.baseUrl}/worktable/backup/${kind}`, {
      credentials: "same-origin",
      headers: { [config.apiKeyHeaderName]: config.apiKeyHeaderValue },
    });
    if (!response.ok) {
      const body = await response.json().catch(() => ({}));
      throw new Error(isSessionError(body) ? t("backup.error.session") : body.message || `HTTP ${response.status}`);
    }
    const blob = await response.blob();
    save([blob], filenameOf(response, `backup-${kind}`), blob.type);
  } catch (e) {
    state.appError = e?.message || t("backup.error.unknown");
  }
  state.busy = "";
  mount();
}

// ── View ───────────────────────────────────────────────────────────────────

function Status(name) {
  const status = state.status[name];
  if (!status) return "";
  if (status === "working") return html`<progress class="progress is-small" style="max-width:120px"></progress>`;
  if (status === "done") return html`<span class="tag is-light is-success">${t("backup.done")}</span>`;
  return html`<span class="tag is-light is-danger">${status}</span>`;
}

function Row(tbl) {
  const empty = !(Number(tbl.count) > 0);
  return html`
    <tr>
      <td class="has-text-centered" style="width:2rem">
        <input type="checkbox" .checked=${state.selected.has(tbl.name)}
          ?disabled=${empty || !!state.busy} @change=${() => toggle(tbl.name)}>
      </td>
      <td class="${empty ? "has-text-grey" : ""}">${tbl.short_title}</td>
      <td class="has-text-right has-text-grey">${t("backup.records", tbl.count ?? 0)}</td>
      <td>${Status(tbl.name)}</td>
    </tr>
  `;
}

function ErrorBox(error) {
  const session = isSessionError(error);
  return html`
    <article class="message ${session ? "is-warning" : "is-danger"}">
      <div class="message-body">
        ${session ? t("backup.error.session") : `${t("backup.error.load")} ${error.message}`}
        ${session ? html`
          <a class="button is-small is-light ml-3" href="cf_logout.php">${t("backup.btn.signout")}</a>` : ""}
        <button class="button is-small is-light ml-3" @click=${load}>
          <span class="icon"><i class="ri-refresh-line"></i></span>
          <span>${t("backup.btn.retry")}</span>
        </button>
      </div>
    </article>
  `;
}

function ServerButton(kind, icon, label, help) {
  return html`
    <div class="mb-3">
      <button class="button is-primary is-light ${state.busy === kind ? "is-loading" : ""}"
        ?disabled=${!!state.busy} @click=${() => downloadFromServer(kind)}>
        <span class="icon"><i class="${icon}"></i></span>
        <span>${label}</span>
      </button>
      <p class="help">${help}</p>
    </div>
  `;
}

function App() {
  const rows       = available();
  const allChecked = rows.length > 0 && rows.every(tbl => state.selected.has(tbl.name));
  const selected   = rows.filter(tbl => state.selected.has(tbl.name)).length;
  const ready      = !state.loading && !state.error;

  return html`
    <div class="container pt-0 pb-4">
      <div class="box spa-title-box">
        <div class="level mb-4">
          <div class="level-left">
            <p class="is-size-5">${t("backup.intro")}</p>
          </div>
          <div class="level-right">
            <button class="button is-primary ${state.busy === "sheets" ? "is-loading" : ""}"
              ?disabled=${selected === 0 || !!state.busy} @click=${downloadSheets}>
              <span class="icon"><i class="ri-download-2-line"></i></span>
              <span>${t("backup.btn.download")}${selected > 0 ? ` (${selected})` : ""}</span>
            </button>
          </div>
        </div>

        ${state.error ? ErrorBox(state.error) : ""}
        ${state.loading ? html`<progress class="progress is-small is-primary"></progress>` : ""}

        ${ready && state.tables.length === 0 ? html`
          <p class="has-text-grey is-size-5">${t("backup.empty")}</p>` : ""}

        ${ready && state.tables.length > 0 ? html`
          <table class="table is-fullwidth is-striped is-hoverable">
            <thead>
              <tr>
                <th class="has-text-centered" style="width:2rem">
                  <input type="checkbox" .checked=${allChecked}
                    ?disabled=${rows.length === 0 || !!state.busy}
                    @change=${e => toggleAll(e.target.checked)}>
                </th>
                <th>${t("backup.col.sheet")}</th>
                <th class="has-text-right">${t("backup.col.records")}</th>
                <th>${t("backup.col.status")}</th>
              </tr>
            </thead>
            <tbody>${state.tables.map(Row)}</tbody>
          </table>` : ""}
      </div>

      ${ready && state.app ? html`
        <div class="box">
          <h4 class="title is-6 mb-3">${t("backup.app.title")}</h4>
          ${state.appError ? html`
            <article class="message is-danger"><div class="message-body">${state.appError}</div></article>` : ""}
          ${ServerButton("application", "ri-archive-line", t("backup.btn.application"), t("backup.app.help"))}
          ${state.app.sqlite
            ? ServerButton("database", "ri-database-2-line", t("backup.btn.database"), t("backup.database.help")) : ""}
        </div>` : ""}

      <p class="help">${t("backup.privacy")}</p>
    </div>
  `;
}

function mount() {
  render(App(), root);
}

// ── Entry ─────────────────────────────────────────────────────────────────

export async function Backup(ctx) {
  ({ html, render, root, client } = ctx);
  const version = window.APP_CONFIG?.version || Date.now();
  ({ zipParts } = await import(`./zip.js?v=${version}`));
  // after mountSpa has rendered what we return, or that first render would overwrite a fast reply
  setTimeout(load, 0);
  return App();
}
