// Strings created from JavaScript (demo screens, logs, toggles), in the page's language.
// The page prints them as JSON (lang/{en,ar}/web.php, key "js"); English is the fallback.
import { dyn } from '../strings-en.js';

let table = null;
const load = () => {
  if (table) return table;
  try { table = JSON.parse(document.getElementById('site-strings')?.textContent || '{}'); } catch { table = {}; }
  return table;
};

export function t(key, vars = {}) {
  let s = load()[key] ?? dyn.en[key] ?? key;
  for (const [k, v] of Object.entries(vars)) s = s.replaceAll(`:${k}`, v);
  return s;
}
