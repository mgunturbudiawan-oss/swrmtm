/**
 * Component runtime ("hydration").
 *
 * Every server component (components/{group}/{name}.php) marks its root element with
 * data-component="{group}/{name}". The runtime:
 *   - finds every marked element and records it as a component instance,
 *   - imports the matching JS module assets/js/components/{group}/{name}.js on demand
 *     (only modules listed in config.components, and only when the component is on the page),
 *   - calls the module's setup(app) once, then mount(el, app) for each instance,
 *   - calls the cleanup returned by mount() when the instance leaves the page (router swap).
 *
 * A component module:
 *   export default {
 *     setup(app) { … },                       // optional, once per page load (delegated listeners)
 *     mount(el, app) { …; return () => {…} }, // optional, per instance; return a cleanup
 *   };
 */

const instances = new Map(); // element -> { name, cleanup }
const modules = new Map(); // name -> Promise<module|null>
const ready = new Set(); // names whose setup() ran
let available = new Set();
let version = '';

export function configure(config, ver) {
  available = new Set(config.components || []);
  version = ver ? `?ver=${ver}` : '';
}

function load(name) {
  if (!available.has(name)) return Promise.resolve(null);
  if (!modules.has(name)) {
    modules.set(name, import(`../components/${name}.js${version}`)
      .then((m) => m.default || null)
      .catch((e) => { console.error(`[sm] could not load component "${name}"`, e); return null; }));
  }
  return modules.get(name);
}

function mountInstance(el, name, mod, app) {
  const inst = instances.get(el);
  if (!inst || inst.cleanup !== undefined || !el.isConnected) return;
  inst.cleanup = null;
  if (!mod) return;
  try {
    if (mod.setup && !ready.has(name)) { ready.add(name); mod.setup(app); }
    if (mod.mount) {
      const cleanup = mod.mount(el, app);
      if (typeof cleanup === 'function') inst.cleanup = cleanup;
    }
    el.dispatchEvent(new CustomEvent('sm:mount', { bubbles: true, detail: { name } }));
  } catch (e) {
    console.error(`[sm] component "${name}" failed to mount`, e);
  }
}

function destroy(el) {
  const inst = instances.get(el);
  if (!inst) return;
  instances.delete(el);
  if (typeof inst.cleanup === 'function') {
    try { inst.cleanup(); } catch (e) { console.error(`[sm] cleanup of "${inst.name}" failed`, e); }
  }
}

/** Register + mount every component inside root (root included). Returns a promise for when modules are mounted. */
export function hydrate(root, app) {
  // forget instances whose element left the document
  instances.forEach((inst, el) => { if (!el.isConnected) destroy(el); });
  const els = [];
  if (root.matches && root.matches('[data-component]')) els.push(root);
  root.querySelectorAll('[data-component]').forEach((el) => els.push(el));
  return Promise.all(els.map((el) => {
    if (instances.has(el)) return null;
    const name = el.getAttribute('data-component');
    instances.set(el, { name, cleanup: undefined });
    return load(name).then((mod) => mountInstance(el, name, mod, app));
  }));
}

/** Clean up every component inside the given roots (before the router replaces them). */
export function dehydrate(roots) {
  instances.forEach((inst, el) => {
    if (!el.isConnected || roots.some((r) => r && r.contains(el))) destroy(el);
  });
}

/** Snapshot of the components on the page: [{ name, el, interactive }] (for debugging). */
export function list() {
  return Array.from(instances, ([el, inst]) => ({ name: inst.name, el, interactive: available.has(inst.name) }));
}
