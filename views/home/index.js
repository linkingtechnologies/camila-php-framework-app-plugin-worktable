// views/home/index.js — the home page: a card for each section of the plugin
// handed over by app-boot.js when the view is mounted
let html, render, root, client;

const t = (key, ...args) => {
  let s = window.I18N?.[key] ?? key;
  args.forEach(a => { s = s.replace('%s', a); });
  return s;
};

// the sections come from the server (nav.inc.php): only what this user may open
function Section({ key, title, pages }) {
  return html`
    <div class="column is-6-tablet is-3-desktop">
      <div class="box wt-home-section">
        <p class="title is-6 mb-2">${title}</p>
        <p class="is-size-7 has-text-grey mb-3">${t(`home.section.${key}`)}</p>
        ${pages.map(p => html`
          <a class="button is-small is-fullwidth is-justify-content-flex-start mb-2" href=${p.url}>
            <span class="icon"><i class="ri-${p.icon}-line"></i></span>
            <span>${p.label}</span>
          </a>`)}
      </div>
    </div>
  `;
}

function App() {
  return html`
    <div class="container pt-0 pb-4">
      <div class="box spa-title-box">
        <h4 class="title is-6 mb-2">${t("home.welcome.title")}</h4>
        <p>${t("home.welcome.message")}</p>
      </div>
      <div class="columns is-multiline">
        ${(window.APP_CONFIG?.sections ?? []).map(Section)}
      </div>
    </div>
  `;
}

// ── Entry ─────────────────────────────────────────────────────────────────

export async function Home(ctx) {
  ({ html, render, root, client } = ctx);
  return App();
}
