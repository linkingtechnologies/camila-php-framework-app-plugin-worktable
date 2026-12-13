// views/server-info/index.js — addresses of the application and, for administrators, the computer it runs on
// handed over by app-boot.js when the view is mounted
let html, render, root, client;

const t = (key, ...args) => {
  let s = window.I18N?.[key] ?? key;
  args.forEach(a => { s = s.replace('%s', a); });
  return s;
};

// ── State ──────────────────────────────────────────────────────────────────

const state = {
  loading:       true,
  error:         null,    // { status, code, message } | null
  addresses:     [],      // [{ url, kind: "current" | "name" | "ip" }]
  system:        null,    // server answer; administrators only
  admin:         false,
  systemLoading: false,
  systemError:   "",
  copied:        "",      // the address just copied
};

let copiedTimer = null;

// ── Helpers ────────────────────────────────────────────────────────────────

function normalizeApiError(err) {
  const raw = err?.payload ?? err;
  return {
    status:  raw?.status ?? err?.status,
    code:    raw?.code,
    message: raw?.message ?? err?.message ?? t("serverInfo.error.unknown"),
  };
}

// 1011 (authentication required) and 1012 (authentication failed): the session is gone.
const isSessionError = e => e?.code === 1011 || e?.code === 1012;

const isLocalHost = host => host === "localhost" || host === "[::1]" || host.startsWith("127.");

// The server tells the names of the computer; protocol, port and folder are the ones in use
// here, which stay right behind a proxy or a mapped port.
function buildAddresses({ name, ips = [] }) {
  const { protocol, port, pathname, hostname } = window.location;
  const folder = pathname.replace(/\/[^/]*$/, "");
  const suffix = port ? `:${port}` : "";
  const candidates = [
    ...(isLocalHost(hostname) ? [] : [[hostname, "current"]]),
    ...(name && !isLocalHost(name) ? [[name, "name"]] : []),
    // the usual home and office networks first
    ...[...ips].sort((a, b) => b.startsWith("192.168.") - a.startsWith("192.168.")).map(ip => [ip, "ip"]),
  ];
  const seen = new Set();
  return candidates
    .filter(([host]) => !seen.has(host.toLowerCase()) && seen.add(host.toLowerCase()))
    .map(([host, kind]) => ({ url: `${protocol}//${host}${suffix}${folder}`, kind }));
}

function size(bytes) {
  if (bytes === null || bytes === undefined) return t("serverInfo.unavailable");
  const units = ["B", "KB", "MB", "GB", "TB"];
  let value = Number(bytes), unit = 0;
  while (value >= 1024 && unit < units.length - 1) { value /= 1024; unit++; }
  return `${value.toFixed(unit ? 1 : 0)} ${units[unit]}`;
}

const freeOf = (free, total) =>
  free === null || total === null ? t("serverInfo.unavailable") : t("serverInfo.freeOf", size(free), size(total));

// ── Actions ────────────────────────────────────────────────────────────────

async function load() {
  state.loading = true;
  state.error = null;
  mount();
  try {
    const answer = await client.call("GET", "/worktable/server/addresses");
    state.addresses = buildAddresses(answer);
    state.admin = !!answer.admin;
  } catch (e) {
    state.error = normalizeApiError(e);
  }
  state.loading = false;
  mount();
  if (state.admin && !state.error) loadSystem();
}

// Slower (the server asks the operating system), so the addresses do not wait for it.
async function loadSystem() {
  state.systemLoading = true;
  state.systemError = "";
  mount();
  try {
    state.system = await client.call("GET", "/worktable/server/system");
  } catch (e) {
    const error = normalizeApiError(e);
    if (isSessionError(error)) state.error = error;
    else state.systemError = error.message;
  }
  state.systemLoading = false;
  mount();
}

async function copy(url) {
  let done = false;
  try {
    await navigator.clipboard.writeText(url);
    done = true;
  } catch (e) {
    // over plain http on the network the clipboard API is not there
    const area = document.createElement("textarea");
    area.value = url;
    area.style.position = "fixed";
    area.style.opacity = "0";
    document.body.appendChild(area);
    area.select();
    done = document.execCommand("copy");
    area.remove();
  }
  if (!done) return;
  state.copied = url;
  clearTimeout(copiedTimer);
  copiedTimer = setTimeout(() => { state.copied = ""; mount(); }, 2000);
  mount();
}

// ── View ───────────────────────────────────────────────────────────────────

function ErrorBox(error) {
  const session = isSessionError(error);
  return html`
    <article class="message ${session ? "is-warning" : "is-danger"}">
      <div class="message-body">
        ${session ? t("serverInfo.error.session") : `${t("serverInfo.error.load")} ${error.message}`}
        ${session ? html`
          <a class="button is-small is-light ml-3" href="cf_logout.php">${t("serverInfo.btn.signout")}</a>` : ""}
        <button class="button is-small is-light ml-3" @click=${load}>
          <span class="icon"><i class="ri-refresh-line"></i></span>
          <span>${t("serverInfo.btn.retry")}</span>
        </button>
      </div>
    </article>
  `;
}

function AddressRow({ url, kind }) {
  const copied = state.copied === url;
  return html`
    <tr>
      <td><a href="${url}">${url}</a></td>
      <td><span class="tag is-light">${t(`serverInfo.tag.${kind}`)}</span></td>
      <td class="has-text-right">
        <button class="button is-small ${copied ? "is-success is-light" : ""}" @click=${() => copy(url)}>
          <span class="icon"><i class="${copied ? "ri-check-line" : "ri-file-copy-line"}"></i></span>
          <span>${copied ? t("serverInfo.copied") : t("serverInfo.btn.copy")}</span>
        </button>
      </td>
    </tr>
  `;
}

function systemRows(s) {
  const cpu = s.cpuPercent !== null ? `${s.cpuPercent}%`
    : s.loadAverage ? s.loadAverage.map(v => Number(v).toFixed(2)).join(" / ")
    : t("serverInfo.unavailable");
  return [
    [t("serverInfo.php"),         s.php],
    [t("serverInfo.memoryLimit"), s.memoryLimit],
    [t("serverInfo.disk"),        freeOf(s.diskFree, s.diskTotal)],
    [t("serverInfo.ram"),         freeOf(s.ramAvailable, s.ramTotal)],
    [s.loadAverage ? t("serverInfo.loadAverage") : t("serverInfo.cpu"), cpu],
    [t("serverInfo.database"),    size(s.databaseSize)],
    [t("serverInfo.container"),   s.container ? t("serverInfo.yes") : t("serverInfo.no")],
  ];
}

function System() {
  return html`
    <div class="box">
      <div class="level is-mobile mb-3">
        <div class="level-left"><h4 class="title is-6 mb-0">${t("serverInfo.system.title")}</h4></div>
        <div class="level-right">
          <button class="button is-small ${state.systemLoading ? "is-loading" : ""}"
            ?disabled=${state.systemLoading} @click=${loadSystem}>
            <span class="icon"><i class="ri-refresh-line"></i></span>
            <span>${t("serverInfo.btn.refresh")}</span>
          </button>
        </div>
      </div>
      ${state.systemError ? html`
        <article class="message is-danger"><div class="message-body">${state.systemError}</div></article>` : ""}
      ${state.system ? html`
        <table class="table is-fullwidth is-striped">
          <tbody>${systemRows(state.system).map(([label, value]) => html`
            <tr><th>${label}</th><td>${value}</td></tr>`)}
          </tbody>
        </table>` : ""}
    </div>
  `;
}

function App() {
  const ready = !state.loading && !state.error;
  return html`
    <div class="container pt-0 pb-4">
      <div class="box spa-title-box">
        <p class="is-size-5 mb-4">${t("serverInfo.intro")}</p>
        ${state.error ? ErrorBox(state.error) : ""}
        ${state.loading ? html`<progress class="progress is-small is-primary"></progress>` : ""}
        ${ready && state.addresses.length === 0 ? html`
          <p class="has-text-grey">${t("serverInfo.addresses.empty")}</p>` : ""}
        ${ready && state.addresses.length > 0 ? html`
          <table class="table is-fullwidth is-hoverable">
            <tbody>${state.addresses.map(AddressRow)}</tbody>
          </table>
          <p class="help">${t("serverInfo.addresses.help")}</p>` : ""}
      </div>

      ${ready && state.admin ? System() : ""}
    </div>
  `;
}

function mount() {
  render(App(), root);
}

// ── Entry ─────────────────────────────────────────────────────────────────

export async function ServerInfo(ctx) {
  ({ html, render, root, client } = ctx);
  // after mountSpa has rendered what we return, or that first render would overwrite a fast reply
  setTimeout(load, 0);
  return App();
}
