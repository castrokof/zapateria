(function () {
  'use strict';
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));
  const num = (v) => parseInt(String(v || '').replace(/\D/g, ''), 10) || 0;
  const pesos = (n) => '$' + n.toLocaleString('es-CO');
  const DIAS = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
  const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

  // Campos de dinero: 65000 -> 65.000
  document.addEventListener('input', (e) => {
    if (!e.target.classList.contains('dinero')) return;
    const n = num(e.target.value);
    e.target.value = n ? n.toLocaleString('es-CO') : '';
    recalcular();
  });

  // Copiar / compartir enlaces
  document.addEventListener('click', async (e) => {
    const b = e.target.closest('[data-copiar]');
    if (!b) return;
    const texto = b.dataset.copiar;
    try {
      if (navigator.share && /Android|iPhone/i.test(navigator.userAgent)) {
        await navigator.share({ url: texto });
        return;
      }
      await navigator.clipboard.writeText(texto);
      const t = b.textContent; b.textContent = '✓ Copiado'; setTimeout(() => (b.textContent = t), 1500);
    } catch (_) { prompt('Copie el enlace:', texto); }
  });

  // ---------- Formulario de trabajo ----------
  const form = $('#form-orden');
  function recalcular() {
    if (!form) return 0;
    const total = $$('.item .valor', form).reduce((s, i) => s + num(i.value), 0);
    $('#total').textContent = pesos(total);
    const ab = $('#abono');
    if (ab) $('#saldo').textContent = pesos(Math.max(0, total - num(ab.value)));
    return total;
  }

  if (form) {
    const cont = $('#items');
    let idx = $$('.item', cont).length;
    const agregar = (desc = '') => {
      cont.insertAdjacentHTML('beforeend', $('#tpl-item').innerHTML.replace(/__/g, idx++));
      const fila = cont.lastElementChild;
      if (desc) $('.desc', fila).value = desc;
      $(desc ? '.valor' : '.desc', fila).focus();
    };
    $('#agregar').addEventListener('click', () => agregar());
    cont.addEventListener('click', (e) => {
      if (!e.target.classList.contains('quitar')) return;
      if ($$('.item', cont).length > 1) e.target.closest('.item').remove();
      else $$('input', e.target.closest('.item')).forEach((i) => (i.value = i.type === 'number' ? 1 : ''));
      recalcular();
    });
    $$('.servicio').forEach((b) => b.addEventListener('click', () => {
      const vacia = $$('.item .desc', cont).find((i) => !i.value.trim());
      if (vacia) { vacia.value = b.textContent.trim(); $('.valor', vacia.closest('.item')).focus(); }
      else agregar(b.textContent.trim());
    }));

    // Abono rápido
    $$('[data-abono]').forEach((b) => b.addEventListener('click', () => {
      const total = recalcular();
      const pct = +b.dataset.abono;
      const v = pct === 100 ? total : Math.round(total * pct / 100 / 1000) * 1000;
      $('#abono').value = v ? v.toLocaleString('es-CO') : '';
      recalcular();
    }));

    // Fecha de entrega
    const fe = $('#fecha_entrega');
    const fr = $('#fecha_recibido');
    const cerrados = (fe.dataset.cerrados || '').split(',').filter((x) => x !== '').map(Number);
    const parse = (s) => { const [y, m, d] = s.split('-').map(Number); return new Date(y, m - 1, d); };
    const iso = (d) => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    const mostrarFecha = () => {
      if (!fe.value) return;
      const d = parse(fe.value);
      $('#fecha-texto').textContent = '📅 ' + DIAS[d.getDay()] + ' ' + d.getDate() + ' de ' + MESES[d.getMonth()];
      const aviso = $('#aviso-fecha');
      if (cerrados.includes(d.getDay())) {
        aviso.textContent = '⚠️ Ese día (' + DIAS[d.getDay()] + ') el negocio está cerrado.';
        aviso.classList.remove('hide');
      } else aviso.classList.add('hide');
    };
    $$('[data-dias]').forEach((b) => b.addEventListener('click', () => {
      const d = parse(fr.value || iso(new Date()));
      d.setDate(d.getDate() + (+b.dataset.dias));
      while (cerrados.includes(d.getDay())) d.setDate(d.getDate() + 1);
      fe.value = iso(d);
      mostrarFecha();
    }));
    fe.addEventListener('change', mostrarFecha);
    mostrarFecha();

    // Autocompletar cliente por teléfono
    const tel = $('#telefono');
    const lista = $('#ac-list');
    let timer;
    tel.addEventListener('input', () => {
      $('#cliente_id').value = '';
      clearTimeout(timer);
      const q = tel.value.trim();
      if (q.length < 3) { lista.style.display = 'none'; return; }
      timer = setTimeout(async () => {
        try {
          const r = await fetch(tel.dataset.buscar + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } });
          const data = await r.json();
          lista.innerHTML = '';
          data.forEach((c) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.innerHTML = '<b></b><br><small></small>';
            b.querySelector('b').textContent = c.nombre;
            b.querySelector('small').textContent = c.telefono;
            b.addEventListener('click', () => {
              $('#cliente_id').value = c.id;
              tel.value = c.telefono;
              $('#nombre').value = c.nombre;
              $('#documento').value = c.documento || '';
              $('#direccion').value = c.direccion || '';
              $('#ciudad').value = c.ciudad || '';
              lista.style.display = 'none';
            });
            lista.appendChild(b);
          });
          lista.style.display = data.length ? 'block' : 'none';
        } catch (_) { lista.style.display = 'none'; }
      }, 250);
    });
    document.addEventListener('click', (e) => { if (!e.target.closest('.ac')) lista.style.display = 'none'; });

    form.addEventListener('submit', () => {
      const b = $('button:not([type=button])', form);
      if (b) { setTimeout(() => { b.disabled = true; b.textContent = 'Guardando…'; }, 0); }
    });
    recalcular();
  }

  // PWA (instalable en Android)
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
  }
})();
