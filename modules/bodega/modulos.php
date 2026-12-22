<?php
require_once '../../core/config.php';
verificarLogin();
require_once '../../core/bodega.php';
mbAsegurarTablas($pdo);

$esAdmin = mbEsAdmin();
require_once '../../core/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/public/css/modulos-bodega.css?v=<?= @filemtime(__DIR__ . '/../../public/css/modulos-bodega.css') ?>">

<div class="mb-pantalla" data-wpx="off">
    <div class="mb-barra" id="barraAct" aria-live="polite">
        <i class="fas fa-clock-rotate-left ba-icono"></i>
        <span class="ba-titulo">Última actualización</span>
        <span id="baDetalle">Cargando…</span>
        <span class="ba-hoy">Hoy: <b id="baHoy">0</b> <span id="baHoyTxt">actualizaciones</span></span>
        <?php if ($esAdmin): ?><a class="ba-layout" href="layout.php" title="Armar layout"><i class="fas fa-pencil-ruler"></i></a><?php endif; ?>
    </div>

    <div id="sinBodegas" class="mb-sin" hidden>
        <i class="fas fa-warehouse"></i>
        <h2>Tu operación todavía no tiene bodegas</h2>
        <p><?= $esAdmin ? 'Arma el layout: crea las bodegas y ubica los módulos tal como están en el CD.' : 'Pídele a un administrador que arme el layout de las bodegas.' ?></p>
        <?php if ($esAdmin): ?><a class="wp-btn wp-btn-primary" href="layout.php"><i class="fas fa-pencil-ruler"></i> Armar layout</a><?php endif; ?>
    </div>

    <div class="mb-container" id="contenido">
        <div class="zona-carrusel">
            <button type="button" class="flecha-lado izq" id="btnAnterior" aria-label="Bodega anterior" hidden><i class="fas fa-chevron-left"></i></button>
            <button type="button" class="flecha-lado der" id="btnSiguiente" aria-label="Bodega siguiente" hidden><i class="fas fa-chevron-right"></i></button>
            <div class="carrusel" id="carrusel">
                <div class="pista" id="pista"></div>
            </div>
        </div>

        <!-- Todos los productos marcados como disponibles para gasto -->
        <aside class="panel-gasto" aria-labelledby="tituloGasto">
            <div class="panel-gasto-head">
                <h3 id="tituloGasto"><i class="fas fa-circle-check"></i> Para gasto</h3>
                <span class="panel-gasto-num" id="numGasto">0</span>
            </div>
            <div class="panel-gasto-lista" id="listaGasto"></div>
        </aside>
    </div>
</div>

<div class="mb-tooltip" id="mbTip"></div>

<!-- Modal del módulo -->
<div class="wp-modal" id="mbModal" hidden>
    <div class="wp-modal-box" style="max-width:640px">
        <div class="wp-modal-head">
            <h2><span id="mCodigo"></span><span class="mb-chip-bod" id="mChip"></span></h2>
            <button type="button" class="wp-modal-close" data-wp-cerrar>&times;</button>
        </div>

        <div class="mb-sec">Productos en el módulo</div>
        <div class="mb-actual" id="mActual"></div>

        <div class="mb-sec">Agregar producto</div>
        <div class="mb-buscar">
            <i class="fas fa-search"></i>
            <input type="search" class="wp-input" id="mBuscar" placeholder="Busca por código o nombre del producto" autocomplete="off">
        </div>
        <div class="mb-res" id="mResultados"></div>

        <div id="bCompleto">
            <div class="mb-sec">¿El módulo está lleno?</div>
            <div class="mb-seg dos" role="group" aria-label="Módulo completo o incompleto">
                <button type="button" data-completo="1"><i class="fas fa-check"></i> Completo</button>
                <button type="button" data-completo="0"><i class="fas fa-pallet"></i> Incompleto</button>
            </div>
            <div id="cEstibas" hidden>
                <label class="wp-label" for="mEstibas" style="margin-top:.9rem">¿Cuántas estibas le caben para llenarse?</label>
                <input type="number" class="wp-input" id="mEstibas" min="1" max="9999" placeholder="Ej: 3" style="max-width:180px">
                <div class="mb-ayuda">Así los OPM saben dónde meter el producto cuando llegue.</div>
            </div>
        </div>

        <div id="bVacio">
            <div class="mb-sec">Módulo sin producto</div>
            <div class="mb-seg dos" role="group" aria-label="Estado del módulo vacío">
                <button type="button" data-bloq="0"><i class="fas fa-box-open"></i> Libre</button>
                <button type="button" data-bloq="1"><i class="fas fa-lock"></i> Bloqueado</button>
            </div>
        </div>

        <div class="wp-modal-foot mb-modal-foot">
            <button type="button" class="wp-btn wp-btn-danger" id="mVaciar"><i class="fas fa-eraser"></i> Vaciar</button>
            <span class="esp"></span>
            <button type="button" class="wp-btn wp-btn-secondary" data-wp-cerrar>Cancelar</button>
            <button type="button" class="wp-btn wp-btn-primary" id="mGuardar"><i class="fas fa-save"></i> Guardar</button>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
<script src="<?= BASE_URL ?>/public/js/modulos-bodega.js?v=<?= @filemtime(__DIR__ . '/../../public/js/modulos-bodega.js') ?>"></script>
<script>
(function () {
    const API = <?= json_encode(BASE_URL . '/api/bodega/modulos.php') ?>;
    const INTERVALO = 30000;   // cada bodega se queda 30 segundos (igual que el original)
    const DURACION = 1600;     // lo que dura el deslizamiento
    const { esc, ESTADOS, COLORES, tieneProductos, esIncompleto } = MB;
    const $ = (id) => document.getElementById(id);

    let bodegas = [];
    let modulo = null, bodegaModulo = null;   // módulo abierto en el modal
    let lista = [];                           // productos en edición
    let completo = true, bloqueado = false;
    let desfase = 0;                          // diferencia entre el reloj del servidor y el del equipo
    let actividad = null;

    const toast = (icon, title) => Swal.fire({ icon, title, timer: 1400, showConfirmButton: false });
    const errorSwal = (text) => Swal.fire({ icon: 'error', title: 'No se pudo', text, confirmButtonColor: '#1a1a1a' });
    function api(datos, metodo = 'POST') {
        if (metodo === 'GET') return fetch(API + '?' + new URLSearchParams(datos)).then(r => r.json());
        const fd = new FormData();
        Object.entries(datos).forEach(([k, v]) => fd.append(k, v));
        return fetch(API, { method: 'POST', body: fd }).then(r => r.json());
    }
    const fechaBonita = (f) => {
        if (!f) return '';
        const d = new Date(f.replace(' ', 'T'));
        return d.toLocaleDateString('es-CO', { day: '2-digit', month: 'short' }) + ' ' + d.toLocaleTimeString('es-CO', { hour: '2-digit', minute: '2-digit' });
    };
    const todosLosModulos = () => bodegas.flatMap(b => b.celdas.filter(c => c.tipo === 'modulo').map(m => ({ m, b })));
    const buscarModulo = (id) => todosLosModulos().find(x => x.m.id === id) || null;

    // ---------- alto: todo el espacio debajo del header, sin que nada se salga ----------
    function ajustarAlto() {
        if ($('contenido').hidden) return;
        const arriba = $('carrusel').getBoundingClientRect().top + window.scrollY;
        const alto = Math.max(360, window.innerHeight - arriba - 12);
        document.documentElement.style.setProperty('--alto-bodega', alto + 'px');
    }
    window.addEventListener('resize', ajustarAlto);

    // ---------- carga ----------
    function cargar(primera) {
        return api({ action: 'datos' }, 'GET').then(res => {
            if (!res.success) throw new Error(res.message);
            const antes = bodegas.map(b => b.id).join(',');
            bodegas = res.bodegas;
            $('sinBodegas').hidden = bodegas.length > 0;
            $('contenido').hidden = bodegas.length === 0;
            pintarActividad(res.actividad);
            if (!bodegas.length) return;
            if (primera || antes !== bodegas.map(b => b.id).join(',')) armarPista();
            else bodegas.forEach(pintarSlide);
            pintarPanel();
            if (primera) {
                ajustarAlto();
                const h = location.hash.match(/^#b(\d+)/);
                if (h) irA(+h[1]);
                programar();
            }
        }).catch(e => {
            if (primera) $('baDetalle').textContent = e.message || 'No se pudo cargar';
        });
    }

    // ---------- bodegas (cada una es un "slide" del carrusel) ----------
    const pista = $('pista');
    function armarPista() {
        pista.innerHTML = bodegas.map(b => `<div class="slide" data-bodega="${b.id}">
            <section class="bodega" aria-label="${esc(b.nombre)}">
                <div class="bodega-head"><h2><b>${esc(b.letra)}</b> ${esc(b.nombre)}</h2><div class="conteo"></div></div>
                <div class="bodega-cuerpo"></div>
            </section></div>`).join('');
        bodegas.forEach(pintarSlide);
        actualizarFlechas();
    }
    function pintarSlide(b) {
        const slide = pista.querySelector(`.slide[data-bodega="${b.id}"]`);
        if (!slide) return;
        const n = MB.conteos(b);
        slide.querySelector('.conteo').innerHTML =
            `<span><i style="background:var(--mb-normal)"></i>${n.conProducto}/${n.total} con producto</span>` +
            `<span><i style="background:var(--mb-gasto)"></i>${n.gasto} con gasto</span>` +
            `<span><i style="background:var(--mb-bloqueado)"></i>${n.bloqueados} bloqueado${n.bloqueados === 1 ? '' : 's'}</span>` +
            `<span><i class="fas fa-pallet"></i>${n.incompletos} incompleto${n.incompletos === 1 ? '' : 's'}</span>`;
        const cuerpo = slide.querySelector('.bodega-cuerpo');
        if (!b.celdas.length) {
            cuerpo.innerHTML = '<div class="mb-sin-mod"><i class="fas fa-th"></i>Esta bodega aún no tiene módulos.</div>';
            return;
        }
        MB.dibujar(cuerpo, b, { llenar: true });
    }

    // ---------- carrusel (pasa solo; se detiene mientras un módulo está abierto) ----------
    let moviendo = false, temporizador = null;
    const visibles = () => window.innerWidth <= 900 ? 1 : 2;
    const puedeRotar = () => bodegas.length > visibles();
    const anchoSlide = () => pista.firstElementChild.getBoundingClientRect().width;
    function actualizarFlechas() {
        $('btnAnterior').hidden = $('btnSiguiente').hidden = !puedeRotar();
        pista.classList.toggle('sola', bodegas.length === 1);
    }
    window.addEventListener('resize', actualizarFlechas);

    // Termina el movimiento al acabar la transición, o por tiempo si el navegador no la dibuja (pestaña oculta)
    function alTerminar(accion) {
        let hecho = false;
        const fin = (e) => {
            if (hecho || (e && e.target !== pista)) return;
            hecho = true;
            pista.removeEventListener('transitionend', fin);
            accion();
        };
        pista.addEventListener('transitionend', fin);
        setTimeout(fin, DURACION + 150);
    }
    function siguiente() {
        if (moviendo || !puedeRotar()) return;
        moviendo = true;
        pista.classList.add('animando');
        pista.style.transform = `translateX(-${anchoSlide()}px)`;
        alTerminar(() => {
            pista.classList.remove('animando');
            pista.appendChild(pista.firstElementChild);
            pista.style.transform = 'translateX(0)';
            moviendo = false;
        });
    }
    function anterior() {
        if (moviendo || !puedeRotar()) return;
        moviendo = true;
        pista.insertBefore(pista.lastElementChild, pista.firstElementChild);
        pista.style.transform = `translateX(-${anchoSlide()}px)`;
        void pista.offsetWidth;
        pista.classList.add('animando');
        pista.style.transform = 'translateX(0)';
        alTerminar(() => { pista.classList.remove('animando'); moviendo = false; });
    }
    // Deja la bodega pedida a la vista, sin animación
    function irA(id) {
        if (moviendo || !puedeRotar()) return;
        if ([...pista.children].slice(0, visibles()).some(s => +s.dataset.bodega === id)) return;
        let vueltas = 0;
        while (+pista.firstElementChild.dataset.bodega !== id && vueltas++ < bodegas.length) pista.appendChild(pista.firstElementChild);
    }
    function programar() {
        clearTimeout(temporizador);
        if (!$('mbModal').hidden || document.hidden) return;
        temporizador = setTimeout(() => { siguiente(); programar(); }, INTERVALO);
    }
    document.addEventListener('visibilitychange', programar);
    $('btnSiguiente').addEventListener('click', () => { siguiente(); programar(); });
    $('btnAnterior').addEventListener('click', () => { anterior(); programar(); });

    // ---------- panel de productos para gasto ----------
    function pintarPanel() {
        const items = [];
        todosLosModulos().forEach(({ m, b }) => (m.productos || []).forEach(p => { if (p.estado === 'gasto') items.push({ m, b, p }); }));
        items.sort((x, y) => x.m.codigo.localeCompare(y.m.codigo, 'es', { numeric: true }));
        $('numGasto').textContent = items.length;
        $('listaGasto').innerHTML = items.length ? items.map(({ m, b, p }) =>
            `<button type="button" class="item-gasto" data-id="${m.id}" title="Ir al módulo ${esc(m.codigo)}">` +
            `<span class="ig-mod">${esc(m.codigo)}</span><span class="ig-bod">${esc(b.nombre)}</span>` +
            `<span class="ig-prod">${esc(p.material)}</span><span class="ig-sku">${esc(p.id_material)}</span></button>`).join('')
            : '<div class="gasto-vacio"><i class="fas fa-box-open"></i>Ningún producto está marcado como disponible para gasto.</div>';
    }
    // Al tocar un producto del panel se muestra su bodega y se resalta el módulo
    $('listaGasto').addEventListener('click', (e) => {
        const it = e.target.closest('.item-gasto');
        if (!it) return;
        const r = buscarModulo(+it.dataset.id);
        if (!r) return;
        irA(r.b.id);
        programar();
        const btn = pista.querySelector(`.mb-mod[data-id="${r.m.id}"]`);
        if (btn) { btn.classList.remove('destacado'); void btn.offsetWidth; btn.classList.add('destacado'); }
    });

    // ---------- tooltip ----------
    const tip = $('mbTip');
    pista.addEventListener('mouseover', (e) => {
        const btn = e.target.closest('.mb-mod');
        if (!btn) return;
        const r = buscarModulo(+btn.dataset.id);
        if (!r) return;
        const m = r.m;
        let html = `<b>${esc(m.codigo)}</b>`;
        if (!tieneProductos(m)) html += m.estado === 'bloqueado' ? ' · Bloqueado sin producto' : ' · Sin producto';
        else {
            html += esIncompleto(m) ? ` · Incompleto: caben ${m.estibas_faltantes} estibas` : ' · Completo';
            html += m.productos.map(p => `<br><span class="punto-est" style="background:${COLORES[p.estado]}"></span>${esc(p.material)} <small>(${esc(p.id_material)}) · ${ESTADOS[p.estado]}</small>`).join('');
        }
        tip.innerHTML = html;
        tip.classList.add('visible');
    });
    pista.addEventListener('mousemove', (e) => {
        if (!tip.classList.contains('visible')) return;
        tip.style.left = Math.min(e.clientX + 14, window.innerWidth - tip.offsetWidth - 8) + 'px';
        tip.style.top = Math.min(e.clientY + 16, window.innerHeight - tip.offsetHeight - 8) + 'px';
    });
    pista.addEventListener('mouseout', (e) => {
        const a = e.relatedTarget && e.relatedTarget.closest ? e.relatedTarget.closest('.mb-mod') : null;
        if (!a) tip.classList.remove('visible');
    });

    // ---------- barra de última actualización ----------
    // Verde: menos de 2 h · Amarillo: menos de 8 h · Rojo: 8 h o más sin actualizar
    function textoHace(ms) {
        const min = Math.max(0, Math.floor(ms / 60000));
        if (min < 1) return 'hace un momento';
        if (min < 60) return `hace ${min} min`;
        const h = Math.floor(min / 60);
        if (h < 24) return `hace ${h} h${min % 60 ? ' ' + (min % 60) + ' min' : ''}`;
        const d = Math.floor(h / 24);
        return `hace ${d} día${d === 1 ? '' : 's'}`;
    }
    function pintarActividad(a) {
        if (a) { actividad = a; desfase = new Date(a.ahora.replace(' ', 'T')).getTime() - Date.now(); }
        if (!actividad) return;
        $('baHoy').textContent = actividad.hoy;
        $('baHoyTxt').textContent = actividad.hoy === 1 ? 'actualización' : 'actualizaciones';
        const u = actividad.ultima;
        if (!u) { $('baDetalle').innerHTML = '<b>Sin actualizaciones registradas</b>'; return; }
        const ms = Date.now() + desfase - new Date(u.creado_en.replace(' ', 'T')).getTime();
        const clase = ms < 2 * 3600e3 ? 'fresca' : ms < 8 * 3600e3 ? 'media' : 'vieja';
        const fecha = new Date(u.creado_en.replace(' ', 'T'));
        const hoy = new Date(Date.now() + desfase).toDateString() === fecha.toDateString();
        const cuando = (hoy ? 'Hoy' : fecha.toLocaleDateString('es-CO', { day: '2-digit', month: 'short' })) + ', ' + fecha.toLocaleTimeString('es-CO', { hour: '2-digit', minute: '2-digit' });
        $('baDetalle').innerHTML = `<b>${esc(cuando)}</b> <span class="ba-hace ${clase}">${textoHace(ms)}</span> · ` +
            `<span class="ba-quien">${esc(u.usuario_nombre || 'Alguien')}</span> ${u.accion === 'vaciar' ? 'vació' : 'actualizó'} el módulo <span class="ba-mod">${esc(u.codigo)}</span>`;
    }
    setInterval(() => pintarActividad(), 30000);
    // Cada minuto trae los cambios que hicieron otras personas
    setInterval(() => { if (!document.hidden && $('mbModal').hidden) cargar(false); }, 60000);

    // ---------- modal del módulo ----------
    pista.addEventListener('click', (e) => {
        const btn = e.target.closest('.mb-mod');
        if (!btn) return;
        const r = buscarModulo(+btn.dataset.id);
        if (r) abrirModal(r.m, r.b);
    });
    function abrirModal(m, b) {
        modulo = m; bodegaModulo = b;
        lista = (m.productos || []).map(p => ({ ...p }));
        completo = Number(m.completo) !== 0;
        bloqueado = m.estado === 'bloqueado';
        $('mCodigo').textContent = m.codigo;
        $('mChip').textContent = b.nombre + (m.clase ? ' · Tipo ' + m.clase : '');
        $('mEstibas').value = m.estibas_faltantes || '';
        $('mBuscar').value = '';
        $('mResultados').innerHTML = '';
        $('mVaciar').hidden = !tieneProductos(m) && m.estado !== 'bloqueado';
        tip.classList.remove('visible');
        clearTimeout(temporizador);
        pintarActual();
        WP.modal.abrir('mbModal');
    }
    $('mbModal').addEventListener('wp-cerrar', programar);
    function pintarActual() {
        const caja = $('mActual');
        $('bCompleto').hidden = !lista.length;
        $('bVacio').hidden = lista.length > 0;
        document.querySelectorAll('[data-completo]').forEach(b => b.setAttribute('aria-pressed', String((b.dataset.completo === '1') === completo)));
        document.querySelectorAll('[data-bloq]').forEach(b => b.setAttribute('aria-pressed', String((b.dataset.bloq === '1') === bloqueado)));
        $('cEstibas').hidden = completo;
        if (!lista.length) {
            caja.className = 'mb-actual sin';
            caja.textContent = 'Este módulo no tiene productos asignados.';
            return;
        }
        caja.className = 'mb-actual';
        const meta = modulo.actualizado_en ? `<div class="mb-meta">${modulo.usuario_nombre ? 'Actualizado por ' + esc(modulo.usuario_nombre) + ' el ' : 'Actualizado el '}${esc(fechaBonita(modulo.actualizado_en))}</div>` : '';
        caja.innerHTML = lista.map((p, i) =>
            `<div class="mb-fila"><div class="mb-fila-cab"><div><div class="sku">${esc(p.id_material)}</div><div class="mat">${esc(p.material)}</div></div>
             <button type="button" class="mb-quitar" data-quitar="${i}" aria-label="Quitar ${esc(p.material)}"><i class="fas fa-xmark"></i></button></div>
             <div class="mb-seg" role="group" aria-label="Estado de ${esc(p.material)}">` +
            Object.keys(ESTADOS).map(est => `<button type="button" data-i="${i}" data-estado="${est}" aria-pressed="${p.estado === est}"><i class="cuadro" style="background:${COLORES[est]}"></i>${ESTADOS[est]}</button>`).join('') +
            `</div></div>`).join('') + meta;
    }
    $('mActual').addEventListener('click', (e) => {
        const q = e.target.closest('[data-quitar]');
        if (q) { lista.splice(+q.dataset.quitar, 1); pintarActual(); return; }
        const b = e.target.closest('[data-estado]');
        if (b) { lista[+b.dataset.i].estado = b.dataset.estado; pintarActual(); }
    });
    document.querySelectorAll('[data-completo]').forEach(b => b.addEventListener('click', () => {
        completo = b.dataset.completo === '1';
        pintarActual();
        if (!completo) $('mEstibas').focus();
    }));
    document.querySelectorAll('[data-bloq]').forEach(b => b.addEventListener('click', () => { bloqueado = b.dataset.bloq === '1'; pintarActual(); }));

    let busquedaId = 0, tBuscar = null;
    $('mBuscar').addEventListener('input', () => {
        clearTimeout(tBuscar);
        const q = $('mBuscar').value.trim();
        if (q.length < 2) { $('mResultados').innerHTML = ''; return; }
        tBuscar = setTimeout(() => {
            const id = ++busquedaId;
            $('mResultados').innerHTML = '<div class="mb-res-vacio"><i class="fas fa-spinner fa-spin"></i> Buscando…</div>';
            api({ action: 'buscar_producto', q }, 'GET').then(res => {
                if (id !== busquedaId) return;
                if (!res.success) { $('mResultados').innerHTML = `<div class="mb-res-vacio">${esc(res.message)}</div>`; return; }
                if (!res.productos.length) { $('mResultados').innerHTML = '<div class="mb-res-vacio">No se encontraron productos</div>'; return; }
                $('mResultados').innerHTML = res.productos.map(p => {
                    const ya = lista.some(x => x.id_material === p.id_material);
                    return `<button type="button" class="mb-res-item${ya ? ' sel' : ''}" data-id="${esc(p.id_material)}" data-mat="${esc(p.material)}">
                            <div class="sku">${esc(p.id_material)}${ya ? ' · ya está en el módulo' : ''}</div><div class="mat">${esc(p.material)}</div></button>`;
                }).join('');
            }).catch(() => { $('mResultados').innerHTML = '<div class="mb-res-vacio">Error de conexión</div>'; });
        }, 250);
    });
    $('mResultados').addEventListener('click', (e) => {
        const it = e.target.closest('.mb-res-item');
        if (!it || it.classList.contains('sel')) return;
        lista.push({ id_material: it.dataset.id, material: it.dataset.mat, estado: 'normal' });
        bloqueado = false;
        $('mBuscar').value = '';
        $('mResultados').innerHTML = '';
        pintarActual();
        $('mBuscar').focus();
    });

    function aplicarModulo(nuevo) {
        Object.assign(modulo, nuevo);
        pintarSlide(bodegaModulo);
        pintarPanel();
        const btn = pista.querySelector(`.mb-mod[data-id="${modulo.id}"]`);
        if (btn) btn.classList.add('destacado');
    }
    const refrescarBarra = () => api({ action: 'ultima_actualizacion' }, 'GET').then(r => r.success && pintarActividad(r));
    $('mGuardar').addEventListener('click', () => {
        if (!lista.length && !bloqueado && !tieneProductos(modulo) && modulo.estado !== 'bloqueado') {
            return Swal.fire({ icon: 'info', title: 'El módulo sigue vacío', text: 'Agrega un producto o márcalo como bloqueado.', confirmButtonColor: '#1a1a1a' });
        }
        if (!lista.length && !bloqueado) return $('mVaciar').click();
        const estibas = parseInt($('mEstibas').value, 10);
        if (lista.length && !completo && !(estibas > 0)) {
            return Swal.fire({ icon: 'warning', title: 'Falta un dato', text: '¿Cuántas estibas le caben al módulo para llenarse?', confirmButtonColor: '#1a1a1a' }).then(() => $('mEstibas').focus());
        }
        const btn = $('mGuardar');
        btn.disabled = true;
        api({
            action: 'guardar_modulo', id: modulo.id,
            productos: JSON.stringify(lista.map(p => ({ id_material: p.id_material, estado: p.estado }))),
            bloqueado: bloqueado && !lista.length ? '1' : '0',
            completo: completo ? '1' : '0',
            estibas: completo ? '' : String(estibas)
        }).then(res => {
            btn.disabled = false;
            if (!res.success) return errorSwal(res.message);
            aplicarModulo(res.modulo);
            WP.modal.cerrar('mbModal');
            toast('success', `${modulo.codigo} guardado`);
            refrescarBarra();
        }).catch(() => { btn.disabled = false; errorSwal('Error de conexión.'); });
    });
    $('mVaciar').addEventListener('click', () => {
        Swal.fire({
            icon: 'warning', title: `¿Vaciar ${modulo.codigo}?`, text: 'Se quitan los productos y el estado del módulo.',
            showCancelButton: true, confirmButtonText: 'Sí, vaciar', cancelButtonText: 'Cancelar',
            confirmButtonColor: '#d63b30', cancelButtonColor: '#6c757d'
        }).then(r => {
            if (!r.isConfirmed) return;
            api({ action: 'vaciar_modulo', id: modulo.id }).then(res => {
                if (!res.success) return errorSwal(res.message);
                aplicarModulo(res.modulo);
                WP.modal.cerrar('mbModal');
                toast('success', `${modulo.codigo} vaciado`);
                refrescarBarra();
            }).catch(() => errorSwal('Error de conexión.'));
        });
    });

    cargar(true);
})();
</script>
</body>
</html>
