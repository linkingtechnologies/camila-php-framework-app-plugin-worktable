// views/import-wizard/index.js — import the example spreadsheets of the installed plugins
// handed over by app-boot.js when the view is mounted
let html, render, root, client;

const t = (key, ...args) => {
  let s = window.I18N?.[key] ?? key;
  args.forEach(a => { s = s.replace('%s', a); });
  return s;
};

// ── State ──────────────────────────────────────────────────────────────────

const state = {
  loading:   true,
  error:     null,        // { status, code, message } | null
  tables:    [],          // [{ name, short_title, count }]
  examples:  {},          // { short_title: { filename, filepath, plugin } }
  selected:  new Set(),
  importing: new Set(),
  queued:    new Set(),   // selected, waiting for the one before: the imports run one at a time
  results:   {},          // { name: { ok, imported, failed, total } | { ok: false, error } }
};

// ── Helpers ────────────────────────────────────────────────────────────────

function normalizeApiError(err) {
  const raw = err?.payload ?? err;
  return {
    status:  raw?.status ?? err?.status,
    code:    raw?.code,
    message: raw?.message ?? err?.message ?? t("importWizard.error.unknown"),
  };
}

// 1011 (authentication required) and 1012 (authentication failed): the session is gone.
// A 403 with any other code is a refusal: this page is for administrators.
const isSessionError = e => e?.code === 1011 || e?.code === 1012;

// What a finished import says. The API counts rows it could not insert in `failed`; showing only
// `imported` made a sheet that lost rows look like a sheet with nothing to import.
function resultText(r) {
  if (r.imported === 0 && r.failed === 0 && r.total > 0) {
    return `${t("importWizard.imported", 0)} · ${t("importWizard.nodata", r.total)}`;
  }
  return t("importWizard.imported", r.imported)
    + (r.failed > 0 ? ` · ${t("importWizard.failed", r.failed)}` : "");
}

const resultClass = r => (!r.ok ? "is-danger"
  : (r.failed > 0 || (r.imported === 0 && r.total > 0)) ? "is-warning" : "is-success");

const busy = () => state.importing.size > 0 || state.queued.size > 0;

const importable = () =>
  state.tables.filter(tbl => state.examples[tbl.short_title] && !state.results[tbl.name]);

// ── Actions ────────────────────────────────────────────────────────────────

async function load() {
  state.loading = true;
  state.error = null;
  mount();
  try {
    const [tables, examples] = await Promise.all([
      client.tables({ metadata: "1", count: "1" }),
      client.call("GET", "/worktable/import/examples"),
    ]);
    state.tables   = tables?.tables ?? [];
    state.examples = examples?.byTable ?? {};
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
  importable().forEach(tbl => checked ? state.selected.add(tbl.name) : state.selected.delete(tbl.name));
  mount();
}

async function doImport(name, filepath) {
  state.importing.add(name);
  mount();
  try {
    const res = await client.importTable(name, filepath);
    state.results[name] = {
      ok:       true,
      imported: res.imported ?? 0,
      failed:   res.failed ?? 0,
      total:    res.total ?? res.imported ?? 0,
    };
  } catch (e) {
    const error = normalizeApiError(e);
    state.results[name] = {
      ok: false,
      error: isSessionError(error) ? t("importWizard.error.session") : error.message,
    };
  }
  state.importing.delete(name);
  mount();
}

// One sheet at a time, in the order of the list. Started together they would write to the database
// together, and SQLite takes one writer at a time: rows failed, more or less at random.
async function runImports() {
  const jobs = state.tables
    .filter(tbl => state.selected.has(tbl.name))
    .map(tbl => ({ name: tbl.name, filepath: state.examples[tbl.short_title]?.filepath }));
  state.selected.clear();
  jobs.forEach(({ name }) => state.queued.add(name));
  mount();
  for (const { name, filepath } of jobs) {
    state.queued.delete(name);
    await doImport(name, filepath);
  }
}

// ── View ───────────────────────────────────────────────────────────────────

function Status(tbl) {
  const result = state.results[tbl.name];
  if (state.importing.has(tbl.name)) {
    return html`<progress class="progress is-small" style="max-width:160px"></progress>`;
  }
  if (state.queued.has(tbl.name)) return html`<span class="tag is-light">${t("importWizard.queued")}</span>`;
  if (result) {
    return html`<span class="tag is-light ${resultClass(result)}">
      ${result.ok ? resultText(result) : result.error}
    </span>`;
  }
  return html`<span class="has-text-grey">—</span>`;
}

function Row(tbl) {
  const example = state.examples[tbl.short_title];
  return html`
    <tr>
      <td class="has-text-centered" style="width:2rem">
        ${example && !state.results[tbl.name] ? html`
          <input type="checkbox" .checked=${state.selected.has(tbl.name)} ?disabled=${busy()}
            @change=${() => toggle(tbl.name)}>` : ""}
      </td>
      <td>${tbl.short_title}</td>
      <td>
        ${example ? html`
          <span class="is-size-7">${example.filename}</span>
          <span class="is-size-7 has-text-grey ml-1">(${example.plugin})</span>
          ${tbl.count > 0 ? html`
            <span class="tag is-warning is-light ml-2">${t("importWizard.records", tbl.count)}</span>` : ""}
        ` : html`<span class="has-text-grey">—</span>`}
      </td>
      <td>${Status(tbl)}</td>
    </tr>
  `;
}

function ErrorBox(error) {
  const session = isSessionError(error);
  const refused = !session && error.status === 403;
  return html`
    <article class="message ${session ? "is-warning" : "is-danger"}">
      <div class="message-body">
        ${session ? t("importWizard.error.session")
          : refused ? t("importWizard.error.admin")
          : `${t("importWizard.error.load")} ${error.message}`}
        ${session ? html`
          <a class="button is-small is-light ml-3" href="cf_logout.php">${t("importWizard.btn.signout")}</a>` : ""}
        ${refused ? "" : html`
          <button class="button is-small is-light ml-3" @click=${load}>
            <span class="icon"><i class="ri-refresh-line"></i></span>
            <span>${t("importWizard.btn.retry")}</span>
          </button>`}
      </div>
    </article>
  `;
}

function App() {
  const rows        = importable();
  const allChecked  = rows.length > 0 && rows.every(tbl => state.selected.has(tbl.name));
  const selected    = state.selected.size;
  const warnTables  = state.tables.filter(tbl => state.selected.has(tbl.name) && tbl.count > 0);
  const incomplete  = Object.values(state.results).some(r => r.ok && resultClass(r) === "is-warning");
  const noExamples  = !state.tables.some(tbl => state.examples[tbl.short_title]);
  const ready       = !state.loading && !state.error;

  return html`
    <div class="container pt-0 pb-4">
      <div class="box spa-title-box">
        <div class="level mb-4">
          <div class="level-left">
            <p class="is-size-5">${t("importWizard.intro")}</p>
          </div>
          <div class="level-right">
            <button class="button is-primary ${busy() ? "is-loading" : ""}"
              ?disabled=${selected === 0 || busy()} @click=${runImports}>
              <span class="icon"><i class="ri-upload-2-line"></i></span>
              <span>${t("importWizard.btn.import")}${selected > 0 ? ` (${selected})` : ""}</span>
            </button>
          </div>
        </div>

        ${state.error ? ErrorBox(state.error) : ""}

        ${warnTables.length > 0 ? html`
          <article class="message is-warning">
            <div class="message-body">
              ${t("importWizard.warn.nonempty")}
              <ul style="margin-top:0.4rem;margin-left:1rem;list-style:disc">
                ${warnTables.map(tbl => html`
                  <li><strong>${tbl.short_title}</strong> (${t("importWizard.records", tbl.count)})</li>`)}
              </ul>
            </div>
          </article>` : ""}

        ${incomplete ? html`
          <article class="message is-warning">
            <div class="message-body">${t("importWizard.warn.failed")}</div>
          </article>` : ""}

        ${state.loading ? html`<progress class="progress is-small is-primary"></progress>` : ""}

        ${ready && state.tables.length === 0 ? html`
          <p class="has-text-grey is-size-5">${t("importWizard.empty")}</p>` : ""}

        ${ready && state.tables.length > 0 && noExamples ? html`
          <article class="message is-info">
            <div class="message-body">${t("importWizard.noExamples")}</div>
          </article>` : ""}

        ${ready && state.tables.length > 0 ? html`
          <table class="table is-fullwidth is-striped is-hoverable">
            <thead>
              <tr>
                <th class="has-text-centered" style="width:2rem">
                  ${rows.length > 0 ? html`
                    <input type="checkbox" .checked=${allChecked} ?disabled=${busy()}
                      @change=${e => toggleAll(e.target.checked)}>` : ""}
                </th>
                <th>${t("importWizard.col.sheet")}</th>
                <th>${t("importWizard.col.file")}</th>
                <th>${t("importWizard.col.status")}</th>
              </tr>
            </thead>
            <tbody>${state.tables.map(Row)}</tbody>
          </table>` : ""}
      </div>
    </div>
  `;
}

function mount() {
  render(App(), root);
}

// ── Entry ─────────────────────────────────────────────────────────────────

export async function ImportWizard(ctx) {
  ({ html, render, root, client } = ctx);
  // after mountSpa has rendered what we return, or that first render would overwrite a fast reply
  setTimeout(load, 0);
  return App();
}
