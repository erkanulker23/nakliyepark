// İl seçilince ilçeler, ilçe seçilince mahalleler dolar. Kayıtlı değer listede yoksa kaybolmaz, seçili kalır.
let iller;
const al = (yol) => fetch(yol, { headers: { Accept: 'application/json' } }).then((r) => r.json()).then((r) => r.data || []);

function doldur(secim, ilk, adlar, secili) {
  secim.replaceChildren(new Option(ilk, ''), ...adlar.map((ad) => new Option(ad, ad)));
  if (secili && !adlar.includes(secili)) secim.append(new Option(secili, secili));
  secim.value = secili || '';
}

document.querySelectorAll('[data-yer]').forEach((kutu) => {
  const [il, ilce, mah] = ['il', 'ilce', 'mahalle'].map((t) => kutu.querySelector(`[data-yer-${t}]`));
  if (!il || !ilce) return;
  let ilceler = [];
  const mahalleler = (secili) => {
    if (!mah) return;
    const bu = ilceler.find((i) => i.name === ilce.value);
    doldur(mah, ilce.value ? 'Mahalle seçin' : 'Önce ilçe seçin', bu ? bu.neighborhoods.map((m) => m.name) : [], secili);
  };
  const yukle = async (ilkAcilis) => {
    const ad = il.value;
    const eskiIlce = ilkAcilis ? ilce.dataset.secili : '';
    const eskiMah = ilkAcilis ? mah?.dataset.secili : '';
    ilceler = [];
    try {
      iller ??= al('/api/turkey/provinces');
      const bu = (await iller).find((p) => p.name === ad);
      const liste = bu ? await al(`/api/turkey/districts?province_id=${bu.id}`) : [];
      if (il.value !== ad) return;
      ilceler = liste;
      doldur(ilce, ad ? 'İlçe seçin' : 'Önce il seçin', ilceler.map((i) => i.name), eskiIlce);
    } catch {
      iller = undefined;
      doldur(ilce, 'Liste yüklenemedi, sayfayı yenileyin', [], eskiIlce);
    }
    mahalleler(eskiMah);
  };
  il.addEventListener('change', () => yukle(false));
  ilce.addEventListener('change', () => mahalleler(''));
  if (il.value) yukle(true);
});
