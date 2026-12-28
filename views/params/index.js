// views/params/index.js — edit the parameters of the plugin that mounts the page.
//
// The page is mounted by a dashboard of another plugin, which gives its name in
// APP_CONFIG.paramsPlugin. What is shown, which control each field gets and what
// may be written all come from GET /params: the page decides nothing about
// permissions.

// handed over by app-boot.js when the view is mounted
let html, render, root, client;

const t = (key, ...args) => {
  let s = window.I18N?.[key] ?? key;
  args.forEach(a => { s = s.replace("%s", a); });
  return s;
};

// ── State ──────────────────────────────────────────────────────────────────

const state = {
  loading: true,
  saving:  false,
  saved:   false,   // the last save changed everything it had to
  error:   null,    // why the list did not load
  params:  [],      // as the API gives them, plus `edited` and `problem`
};

// ── Helpers ────────────────────────────────────────────────────────────────

const changed = p => p.writable && p.edited !== p.value;

function loadErrorText(err) {
  if (err?.status === 401 || err?.status === 403) return t("params.error.auth");
  if (err?.status >= 500) return t("params.error.server");
  return t("params.error.load");
}

// The API answers with a reason in English: the page says it in its own words.
function saveErrorText(err, param) {
  if (err?.status === 400) return t(`params.invalid.${param.type}`);
  if (err?.status === 403) return t("params.error.forbidden");
  if (err?.status === 404) return t("params.error.notFound");
  return t("params.error.save");
}

// ── Actions ────────────────────────────────────────────────────────────────

async function load() {
  state.loading = true;
  state.error = null;
  mount();
  try {
    const plugin = window.APP_CONFIG?.paramsPlugin || "";
    const res = await client.call("GET", "/params", null, plugin ? { plugin } : {});
    state.params = (res?.params || []).map(p => ({ ...p, edited: p.value, problem: "" }));
  } catch (e) {
    state.error = loadErrorText(e);
    state.params = [];
  }
  state.loading = false;
  mount();
}

// One request for each field that changed: a refused value does not stop the others.
async function save(event) {
  event.preventDefault();
  if (state.saving) return;
  state.saving = true;
  state.saved = false;
  mount();
  let refused = 0;
  for (const p of state.params.filter(changed)) {
    const value = p.edited;
    try {
      await client.call("PUT", `/params/${encodeURIComponent(p.name)}`, { value });
      p.value = value;
      p.problem = "";
    } catch (e) {
      p.problem = saveErrorText(e, p);
      refused++;
    }
  }
  state.saving = false;
  state.saved = refused === 0;
  mount();
}

function edit(param, value) {
  param.edited = value;
  param.problem = "";
  state.saved = false;
  mount();
}

// ── View ───────────────────────────────────────────────────────────────────

function ReadOnly(p) {
  let shown = p.value;
  if (p.type === "boolean" && p.value !== "") shown = p.value === "1" ? t("params.yes") : t("params.no");
  return html`<p class=${shown === "" ? "has-text-grey" : ""}>${shown === "" ? t("params.empty") : shown}</p>`;
}

function Choice(p, id) {
  const options = p.options || [];
  // a value that is no longer among the files stays selected, so that saving
  // another field does not change it
  const missing = p.edited !== "" && !options.includes(p.edited);
  return html`
    <div class="select is-fullwidth ${p.problem ? "is-danger" : ""}">
      <select id=${id} @change=${e => edit(p, e.target.value)}>
        <option value="" ?selected=${p.edited === ""}>${t("params.none")}</option>
        ${missing ? html`<option value=${p.edited} selected>${t("params.missing", p.edited)}</option>` : ""}
        ${options.map(o => html`<option value=${o} ?selected=${o === p.edited}>${o}</option>`)}
      </select>
    </div>
  `;
}

function Control(p, id) {
  if (!p.writable) return ReadOnly(p);
  if (p.type === "boolean") {
    return html`
      <label class="checkbox">
        <input id=${id} type="checkbox" .checked=${p.edited === "1"}
          @change=${e => edit(p, e.target.checked ? "1" : "0")} />
      </label>
    `;
  }
  if (p.type === "model" || p.type === "image") return Choice(p, id);
  return html`
    <input id=${id} class="input ${p.problem ? "is-danger" : ""}"
      type=${p.type === "url" ? "url" : "text"}
      inputmode=${p.type === "integer" ? "numeric" : "text"}
      maxlength=${p.maxlength || 100000}
      .value=${p.edited}
      @input=${e => edit(p, e.target.value)} />
  `;
}

function Field(p) {
  const id = `param-${p.name}`;
  return html`
    <div class="field" data-param=${p.name}>
      <label class="label" for=${id}>${p.label}</label>
      <div class="control">${Control(p, id)}</div>
      ${p.problem ? html`<p class="help is-danger">${p.problem}</p>` : ""}
      ${p.label !== p.name ? html`<p class="help has-text-grey">${p.name}</p>` : ""}
    </div>
  `;
}

// The parameters of the plugin, group by group in the order the groups first appear;
// those outside every group share one block without a title.
function sections() {
  const found = new Map();
  for (const p of state.params.filter(p => p.plugin !== null)) {
    const id = p.group?.id || "";
    if (!found.has(id)) found.set(id, { title: p.group?.label || "", params: [] });
    found.get(id).params.push(p);
  }
  return [...found.values()];
}

function Section({ title, help, params }) {
  return html`
    <div class="box">
      ${title ? html`<h4 class="title is-5 ${help ? "mb-1" : ""}">${title}</h4>` : ""}
      ${help ? html`<p class="has-text-grey mb-3">${help}</p>` : ""}
      ${params.map(Field)}
    </div>
  `;
}

function Form() {
  const others = state.params.filter(p => p.plugin === null);
  const writable = state.params.some(p => p.writable);
  return html`
    <form @submit=${save} novalidate>
      ${sections().map(Section)}
      ${others.length
        ? Section({ title: t("params.others"), help: t("params.others.help"), params: others }) : ""}
      ${state.saved ? html`<div class="notification is-success is-light">${t("params.saved")}</div>` : ""}
      ${writable ? html`
        <button type="submit" class="button is-primary ${state.saving ? "is-loading" : ""}"
          ?disabled=${state.saving || !state.params.some(changed)}>
          <span class="icon"><i class="ri-save-line"></i></span>
          <span>${t("params.btn.save")}</span>
        </button>
      ` : ""}
    </form>
  `;
}

function App() {
  const empty = !state.loading && !state.error && state.params.length === 0;
  return html`
    <div class="container pt-0 pb-4">
      ${state.error ? html`
        <article class="message is-danger">
          <div class="message-body">
            ${state.error}
            <button type="button" class="button is-small is-light ml-3" @click=${load}>
              <span class="icon"><i class="ri-refresh-line"></i></span>
              <span>${t("params.btn.retry")}</span>
            </button>
          </div>
        </article>
      ` : ""}
      ${state.loading ? html`<progress class="progress is-small is-primary"></progress>` : ""}
      ${empty ? html`<div class="box"><p class="has-text-grey">${t("params.nothing")}</p></div>` : ""}
      ${state.params.length ? Form() : ""}
    </div>
  `;
}

function mount() {
  render(App(), root);
}

// ── Entry ─────────────────────────────────────────────────────────────────

export async function Params(ctx) {
  ({ html, render, root, client } = ctx);
  // after mountSpa has rendered what we return, or that first render would overwrite a fast reply
  setTimeout(load, 0);
  return App();
}
