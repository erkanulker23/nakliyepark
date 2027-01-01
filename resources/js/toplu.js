// Yönetim listeleri: satır seçimi ve toplu işlem düğmeleri
const secili = (s) => [...document.querySelectorAll(`${s}:checked`)].map((k) => k.value);
const yenile = () => {
  document.querySelectorAll('[data-toplu]').forEach((f) => { f.querySelector('button').disabled = !secili(f.dataset.toplu).length; });
  document.querySelectorAll('[data-hepsi]').forEach((h) => {
    const tum = document.querySelectorAll(h.dataset.hepsi).length;
    const n = secili(h.dataset.hepsi).length;
    h.checked = tum > 0 && n === tum;
    h.indeterminate = n > 0 && n < tum;
  });
};
if (document.querySelector('[data-toplu]')) {
  document.addEventListener('change', (e) => {
    if (e.target.matches('[data-hepsi]')) document.querySelectorAll(e.target.dataset.hepsi).forEach((k) => { k.checked = e.target.checked; });
    yenile();
  });
  document.querySelectorAll('[data-toplu]').forEach((f) => f.addEventListener('submit', (e) => {
    const ids = secili(f.dataset.toplu);
    if (!ids.length || (f.dataset.sor && !confirm(`${ids.length} ${f.dataset.sor}`))) { e.preventDefault(); return; }
    f.querySelector('[name=ids]').value = ids.join(',');
  }));
  addEventListener('pageshow', yenile);
}
