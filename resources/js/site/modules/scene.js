import { t } from './strings.js';
// The phone, drawn once in code and reused by the story and How it works.
// Coordinates are local: 196 x 404, screen inset 9.
let uid = 0;

const ICON = ['#d6336c', '#c39956', '#2f7d4f', '#3b6fd8'];

const row = (y, i, label) => `
  <g transform="translate(0 ${y})" data-row>
    <rect x="21" width="154" height="34" rx="11" fill="#f3f3f1"/>
    <rect x="29" y="8" width="18" height="18" rx="5.5" fill="${ICON[i]}"/>
    <text x="55" y="21.5" font-size="10.5" font-weight="600" fill="#141213">${label}</text>
    <path d="M160 13l4 4-4 4" fill="none" stroke="#a39d97" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
  </g>`;

const stamps = () => {
  let s = '';
  for (let i = 0; i < 7; i++) {
    const x = 33 + (i % 4) * 36 + (i >= 4 ? 18 : 0);
    const y = i < 4 ? 196 : 234;
    s += i < 5
      ? `<circle cx="${x}" cy="${y}" r="14" fill="#c39956"/><path d="M${x - 5} ${y}l3.5 3.5 6.5-7" fill="none" stroke="#141213" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>`
      : `<circle cx="${x}" cy="${y}" r="13.25" fill="none" stroke="#5a5557" stroke-width="1.5" stroke-dasharray="3 3"/>`;
  }
  return s;
};

const status = `
  <g fill="#f5f4f2" data-status>
    <text x="30" y="29" font-size="10" font-weight="650">9:41</text>
    <rect x="139" y="23" width="2.4" height="4" rx=".6"/><rect x="142.6" y="21.5" width="2.4" height="5.5" rx=".6"/><rect x="146.2" y="20" width="2.4" height="7" rx=".6"/>
    <path d="M152 23.2a6 6 0 0 1 8 0M153.8 25.3a3.2 3.2 0 0 1 4.4 0" fill="none" stroke="#f5f4f2" stroke-width="1.3" stroke-linecap="round"/>
    <rect x="163.5" y="20.5" width="15" height="7.5" rx="2.2" fill="none" stroke="#f5f4f2" stroke-opacity=".5"/>
    <rect x="165" y="22" width="10" height="4.5" rx="1.2"/>
  </g>`;

export function phoneSVG() {
  const id = `ph${++uid}`;
  return `
  <defs>
    <linearGradient id="${id}-ti" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="#57504f"/><stop offset=".35" stop-color="#2a2627"/><stop offset=".7" stop-color="#1a1718"/><stop offset="1" stop-color="#4a4344"/>
    </linearGradient>
    <linearGradient id="${id}-gl" x1="0" y1="0" x2="1" y2="0">
      <stop offset="0" stop-color="#fff" stop-opacity="0"/><stop offset=".5" stop-color="#fff" stop-opacity=".07"/><stop offset="1" stop-color="#fff" stop-opacity="0"/>
    </linearGradient>
    <clipPath id="${id}"><rect x="9" y="9" width="178" height="386" rx="29"/></clipPath>
  </defs>
  <g fill="#2a2627">
    <rect x="-2.2" y="84" width="3" height="18" rx="1.2"/><rect x="-2.2" y="114" width="3" height="32" rx="1.2"/><rect x="-2.2" y="154" width="3" height="32" rx="1.2"/>
    <rect x="195.2" y="122" width="3" height="50" rx="1.2"/>
  </g>
  <rect class="sc-phone-body" width="196" height="404" rx="38" fill="url(#${id}-ti)"/>
  <rect x="1.2" y="1.2" width="193.6" height="401.6" rx="36.8" fill="none" stroke="#8a8284" stroke-opacity=".55" stroke-width="1"/>
  <rect x="5" y="5" width="186" height="394" rx="33.5" fill="#050505"/>
  <g clip-path="url(#${id})">
    <rect x="9" y="9" width="178" height="386" fill="#0e0d0d"/>
    <g data-idle>
      <circle cx="98" cy="190" r="30" fill="none" stroke="#2f2b2c"/>
      <circle cx="98" cy="190" r="44" fill="none" stroke="#221f20"/>
      <use href="#nfc" x="85" y="177" width="26" height="26"/>
      <text x="98" y="252" text-anchor="middle" font-size="11" fill="#8f8a86">${t('ph.hold')}</text>
    </g>
    <g data-page opacity="0">
      <rect x="9" y="9" width="178" height="386" fill="#ffffff"/>
      <rect x="9" y="9" width="178" height="76" fill="#141213"/>
      <path d="M9 85L187 34V85Z" fill="#c39956" opacity=".2"/>
      <circle cx="98" cy="86" r="25" fill="#ffffff"/>
      <circle cx="98" cy="86" r="21" fill="#c39956"/>
      <text x="98" y="91.5" text-anchor="middle" font-size="14" font-weight="700" fill="#141213">YB</text>
      <text x="98" y="132" text-anchor="middle" font-size="14" font-weight="650" fill="#141213">${t('business')}</text>
      <text x="98" y="147" text-anchor="middle" font-size="9" fill="#66625f">${t('ph.open')}</text>
      ${row(160, 0, t('k.instagram'))}
      ${row(200, 1, t('k.menu'))}
      ${row(240, 2, t('k.map'))}
      ${row(280, 3, t('k.review'))}
      <rect x="40" y="340" width="116" height="22" rx="11" fill="#f3f3f1"/>
      <path d="M68 349.5v-1.8a2.6 2.6 0 0 1 5.2 0v1.8M66.8 349.5h7.6v5.4h-7.6z" fill="none" stroke="#66625f" stroke-width="1.1" stroke-linejoin="round"/>
      <text x="80" y="354.5" font-size="9" font-weight="500" fill="#3a3638">/c/7Q4N</text>
    </g>
    <g data-loyalty opacity="0">
      <rect x="9" y="9" width="178" height="386" fill="#141213"/>
      <text x="25" y="76" font-size="9" fill="#a39d97" letter-spacing="1.2">${t('ph.loyalty')}</text>
      <text x="25" y="104" font-size="17" font-weight="620" fill="#f5f4f2">${t('business')}</text>
      <text x="25" y="150" font-size="10" fill="#cfcac5">${t('l.count', { n: 5, total: 7 })}</text>
      ${stamps()}
      <rect x="21" y="300" width="154" height="40" rx="12" fill="#c39956"/>
      <text x="98" y="324" text-anchor="middle" font-size="11.5" font-weight="620" fill="#141213">${t('l.tap')}</text>
    </g>
    <g data-banner opacity="0">
      <rect x="15" y="44" width="166" height="56" rx="16" fill="#2b2729" fill-opacity=".96"/>
      <rect x="25" y="56" width="32" height="32" rx="9" fill="#141213"/>
      <use href="#nfc" x="31" y="62" width="20" height="20"/>
      <text x="66" y="68" font-size="10.5" font-weight="650" fill="#ffffff">ASTREA</text>
      <text x="66" y="84" font-size="9.5" fill="#cfcac5">${t('ph.banner')}</text>
    </g>
    ${status}
    <rect x="70" y="384" width="56" height="4" rx="2" fill="#8f8a86" fill-opacity=".6"/>
    <path d="M9 9H120L40 395H9Z" fill="url(#${id}-gl)"/>
  </g>
  <rect x="71" y="17" width="54" height="16" rx="8" fill="#000"/>
  <circle cx="115" cy="25" r="3" fill="#0c1320"/>`;
}

export function mountPhones(scope = document) {
  scope.querySelectorAll('[data-phone]').forEach((g) => {
    if (!g.childElementCount) g.innerHTML = phoneSVG();
  });
}
