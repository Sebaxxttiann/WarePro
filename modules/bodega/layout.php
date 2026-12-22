<?php
require_once '../../core/config.php';
verificarLogin();
require_once '../../core/bodega.php';
if (!mbEsAdmin()) {
    header('Location: modulos.php');
    exit;
}
mbAsegurarTablas($pdo);
require_once '../../core/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/public/css/modulos-bodega.css?v=<?= @filemtime(__DIR__ . '/../../public/css/modulos-bodega.css') ?>">

<div class="wp-page" data-wpx="off">
    <section class="wp-hero">
        <div class="wp-hero-top">
            <div>
                <h1><i class="fas fa-pencil-ruler"></i> Armar layout</h1>
                <p>Crea las bodegas y ubica cada módulo, pasillo, espacio y el punto de inicio tal como están en tu CD.</p>
            </div>
            <div class="wp-hero-acciones">
                <a class="wp-btn wp-btn-ghost wp-btn-sm" href="modulos.php" id="lnkVer"><i class="fas fa-th-large"></i> Ver módulos</a>
            </div>
        </div>
    </section>

    <div id="cargando" class="wp-card"><div class="wp-empty"><i class="fas fa-spinner fa-spin"></i>Cargando…</div></div>

    <div id="sinBodegas" class="wp-card" hidden>
        <div class="wp-empty">
            <i class="fas fa-warehouse"></i>
            <b>Empieza creando tu primera bodega</b>
            <p>Luego ubicas los módulos casilla por casilla.</p>
            <button type="button" class="wp-btn wp-btn-primary" data-nueva><i class="fas fa-plus"></i> Nueva bodega</button>
        </div>
    </div>

    <div id="contenido" hidden>
        <div class="mb-tabs" id="tabs"></div>

        <div class="wp-card" style="margin-bottom:1rem">
            <div class="wp-card-body">
                <div class="mb-herr">
                    <div class="grupo" role="group" aria-label="Herramienta">
                        <button type="button" data-herr="mover" aria-pressed="true"><i class="fas fa-hand-pointer"></i> Mover</button>
                        <button type="button" data-herr="modulo"><i class="fas fa-square"></i> Módulo</button>
                        <button type="button" data-herr="espacio"><i class="fas fa-vector-square"></i> Espacio</button>
                        <button type="button" data-herr="pasillo"><i class="fas fa-road"></i> Pasillo</button>
                        <button type="button" data-herr="inicio"><i class="fas fa-person-walking"></i> Inicio</button>
                        <button type="button" data-herr="borrar"><i class="fas fa-eraser"></i> Borrar</button>
                    </div>
                    <span class="mb-tam">Filas <button type="button" data-tam="filas,-1" title="Quitar la última fila">−</button><b id="tFilas"></b><button type="button" data-tam="filas,1" title="Agregar una fila al final">+</button></span>
                    <span class="mb-tam">Columnas <button type="button" data-tam="columnas,-1" title="Quitar la última columna">−</button><b id="tCols"></b><button type="button" data-tam="columnas,1" title="Agregar una columna al final">+</button></span>
                    <span class="esp"></span>
                    <span class="mb-sin-guardar" id="sinGuardar"><i class="fas fa-circle-exclamation"></i> Sin guardar</span>
                    <button type="button" class="wp-btn wp-btn-secondary wp-btn-sm" id="btnDeshacer" disabled title="Deshacer (Ctrl+Z)"><i class="fas fa-rotate-left"></i> Deshacer</button>
                    <button type="button" class="wp-btn wp-btn-primary wp-btn-sm" id="btnGuardar" disabled><i class="fas fa-save"></i> Guardar layout</button>
                </div>
                <p class="mb-tip" id="tip"></p>
            </div>
        </div>

        <section class="mb-bodega mb-editor" id="editor" data-herr="mover">
            <div class="mb-bodega-head">
                <h2 id="bTitulo"></h2>
                <div style="display:flex;gap:.4rem;flex-wrap:wrap">
                    <button type="button" class="wp-btn wp-btn-ghost wp-btn-sm wp-btn-icon" id="bIzq" title="Mover bodega a la izquierda"><i class="fas fa-arrow-left"></i></button>
                    <button type="button" class="wp-btn wp-btn-ghost wp-btn-sm wp-btn-icon" id="bDer" title="Mover bodega a la derecha"><i class="fas fa-arrow-right"></i></button>
                    <button type="button" class="wp-btn wp-btn-ghost wp-btn-sm" id="bEditar"><i class="fas fa-pen"></i> Nombre</button>
                    <button type="button" class="wp-btn wp-btn-danger wp-btn-sm" id="bEliminar"><i class="fas fa-trash"></i> Eliminar</button>
                </div>
            </div>
            <div class="mb-scroll" id="bGrid"></div>
            <div class="mb-leyenda" id="resumen"></div>
        </section>
    </div>
</div>

<!-- Nueva / editar bodega -->
<div class="wp-modal" id="mdBodega" hidden>
    <div class="wp-modal-box" style="max-width:560px">
        <div class="wp-modal-head"><h2 id="mbTitulo"><i class="fas fa-warehouse"></i> Nueva bodega</h2><button type="button" class="wp-modal-close" data-wp-cerrar>&times;</button></div>
        <div style="display:grid;grid-template-columns:1fr 140px;gap:1rem">
            <div><label class="wp-label" for="fNombre">Nombre *</label><input class="wp-input" id="fNombre" maxlength="60" placeholder="Ej: Bodega B"></div>
            <div><label class="wp-label" for="fLetra">Sigla *</label><input class="wp-input" id="fLetra" maxlength="4" placeholder="Ej: B" style="text-transform:uppercase"></div>
        </div>
        <div class="mb-ayuda">La sigla va al inicio del código de cada módulo (B1, B2, B3…) y en la placa del pasillo.</div>
        <div id="fNueva">
            <label class="wp-label" style="margin-top:1rem">¿Cómo quieres empezar?</label>
            <div class="mb-seg dos" role="group" aria-label="Plantilla">
                <button type="button" data-plantilla="central" aria-pressed="true"><i class="fas fa-grip-lines-vertical"></i> Pasillo central</button>
                <button type="button" data-plantilla="vacia" aria-pressed="false"><i class="fas fa-border-none"></i> En blanco</button>
            </div>
            <div id="fCentral" class="mb-campos" style="margin-top:1rem">
                <div><label class="wp-label" for="fPorLado">Módulos por lado</label><input type="number" class="wp-input" id="fPorLado" min="1" max="39" value="7"></div>
                <div class="mb-ayuda" style="align-self:end">Una columna de módulos a cada lado del pasillo, numerados desde el inicio. Después los mueves o cambias de tamaño.</div>
            </div>
            <div id="fVacia" class="mb-campos" hidden style="margin-top:1rem">
                <div><label class="wp-label" for="fFilas">Filas</label><input type="number" class="wp-input" id="fFilas" min="1" max="40" value="8"></div>
                <div><label class="wp-label" for="fCols">Columnas</label><input type="number" class="wp-input" id="fCols" min="1" max="40" value="5"></div>
            </div>
        </div>
        <div class="wp-modal-foot">
            <button type="button" class="wp-btn wp-btn-secondary" data-wp-cerrar>Cancelar</button>
            <button type="button" class="wp-btn wp-btn-primary" id="fGuardar"><i class="fas fa-check"></i> Guardar</button>
        </div>
    </div>
</div>

<!-- Editar módulo -->
<div class="wp-modal" id="mdModulo" hidden>
    <div class="wp-modal-box" style="max-width:480px">
        <div class="wp-modal-head"><h2><i class="fas fa-square"></i> Módulo</h2><button type="button" class="wp-modal-close" data-wp-cerrar>&times;</button></div>
        <div class="mb-campos">
            <div><label class="wp-label" for="eCodigo">Código *</label><input class="wp-input" id="eCodigo" maxlength="12" style="text-transform:uppercase"></div>
            <div><label class="wp-label" for="eClase">Tipo</label><input class="wp-input" id="eClase" maxlength="3" placeholder="Ej: A" style="text-transform:uppercase"></div>
            <div><label class="wp-label" for="eAncho">Ancho (casillas)</label><input type="number" class="wp-input" id="eAncho" min="1" max="<?= MB_MAX_TAM ?>"></div>
            <div><label class="wp-label" for="eAlto">Alto (casillas)</label><input type="number" class="wp-input" id="eAlto" min="1" max="<?= MB_MAX_TAM ?>"></div>
        </div>
        <div class="mb-ayuda" id="eInfo"></div>
        <div class="wp-modal-foot mb-modal-foot">
            <button type="button" class="wp-btn wp-btn-danger" id="eBorrar"><i class="fas fa-trash"></i> Quitar</button>
            <span class="esp"></span>
            <button type="button" class="wp-btn wp-btn-secondary" data-wp-cerrar>Cancelar</button>
            <button type="button" class="wp-btn wp-btn-primary" id="eAplicar"><i class="fas fa-check"></i> Aplicar</button>
        </div>
    </div>
</div>

<!-- Espacio (no es módulo) -->
<div class="wp-modal" id="mdEspacio" hidden>
    <div class="wp-modal-box" style="max-width:600px">
        <div class="wp-modal-head"><h2><i class="fas fa-vector-square"></i> <span id="spTitulo">Espacio</span></h2><button type="button" class="wp-modal-close" data-wp-cerrar>&times;</button></div>
        <div class="mb-campos tres">
            <div><label class="wp-label" for="spNombre">Nombre *</label><input class="wp-input" id="spNombre" maxlength="40" placeholder="Escribe el nombre del espacio"></div>
            <div><label class="wp-label" for="spAncho">Ancho</label><input type="number" class="wp-input" id="spAncho" min="1" max="<?= MB_MAX_TAM ?>"></div>
            <div><label class="wp-label" for="spAlto">Alto</label><input type="number" class="wp-input" id="spAlto" min="1" max="<?= MB_MAX_TAM ?>"></div>
        </div>
        <div class="mb-sec">Color</div>
        <div class="mb-colores" id="spColores"></div>
        <div class="mb-sec">Ícono</div>
        <div class="mb-iconos" id="spIconos"></div>
        <div class="mb-sec">Así se verá</div>
        <div class="mb-espacio mb-previa" id="spPrevia"></div>
        <div class="wp-modal-foot mb-modal-foot">
            <button type="button" class="wp-btn wp-btn-danger" id="spBorrar"><i class="fas fa-trash"></i> Quitar</button>
            <span class="esp"></span>
            <button type="button" class="wp-btn wp-btn-secondary" data-wp-cerrar>Cancelar</button>
            <button type="button" class="wp-btn wp-btn-primary" id="spAplicar"><i class="fas fa-check"></i> Aplicar</button>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
<script src="<?= BASE_URL ?>/public/js/modulos-bodega.js?v=<?= @filemtime(__DIR__ . '/../../public/js/modulos-bodega.js') ?>"></script>
<script>
(function () {
    const API = <?= json_encode(BASE_URL . '/api/bodega/modulos.php') ?>;
    const MAX = <?= MB_MAX_LADO ?>;
    const MAX_TAM = <?= MB_MAX_TAM ?>;
    const { esc, clave, tam } = MB;
    const $ = (id) => document.getElementById(id);
    const TIPS = {
        mover: 'Arrastra módulos, espacios, pasillos o el inicio para moverlos. Para cambiar el tamaño, jala la esquina amarilla. Toca un módulo o espacio para editarlo.',
        modulo: 'Toca una casilla vacía o arrastra sobre varias para poner módulos seguidos. El código se pone solo y lo puedes cambiar.',
        espacio: 'Arrastra sobre las casillas para marcar el área de un espacio que no es módulo (jaula PNC, zona segura…). Luego le pones nombre y color.',
        pasillo: 'Toca o arrastra sobre las casillas vacías para pintar el pasillo.',
        inicio: 'Toca la casilla donde empieza el recorrido de la bodega (libre o en un pasillo).',
        borrar: 'Toca o arrastra sobre lo que quieras quitar. Nada se pierde hasta que guardes.'
    };
    const COLORES = ['#7c3aed', '#0d9488', '#ea580c', '#2563eb', '#dc2626', '#475569', '#0f766e', '#65a30d', '#374151', '#db2777', '#ca8a04', '#0891b2'];

    let bodegas = [];
    let actual = 0;
    let b = null;              // copia en edición de la bodega actual
    let guardado = '';         // foto del último estado guardado
    let historial = [];        // para deshacer
    let herr = 'mover';

    const toast = (icon, title) => Swal.fire({ icon, title, timer: 1600, showConfirmButton: false });
    const errorSwal = (text) => Swal.fire({ icon: 'error', title: 'No se pudo', text, confirmButtonColor: '#1a1a1a' });
    function api(datos, metodo = 'POST') {
        if (metodo === 'GET') return fetch(API + '?' + new URLSearchParams(datos)).then(r => r.json());
        const fd = new FormData();
        Object.entries(datos).forEach(([k, v]) => fd.append(k, v));
        return fetch(API, { method: 'POST', body: fd }).then(r => r.json());
    }

    // ---------- estado ----------
    const foto = () => JSON.stringify({ f: b.filas, c: b.columnas, i: [b.inicio_fila, b.inicio_col],
        x: b.celdas.map(c => [c.id || 0, c.fila, c.col, c.tipo, tam(c).an, tam(c).al, c.codigo || '', c.clase || '', c.etiqueta || '', c.color || '', c.icono || '']).sort() });
    const hayCambios = () => b && foto() !== guardado;
    const copiar = (bod) => ({ ...bod, celdas: bod.celdas.map(c => ({ ...c, productos: (c.productos || []).slice() })) });
    function recordar() {
        historial.push(JSON.stringify(b));
        if (historial.length > 80) historial.shift();
    }
    function deshacer() {
        if (!historial.length) return;
        b = JSON.parse(historial.pop());
        pintar();
    }
    const hayInicio = () => b.inicio_fila !== null && b.inicio_fila !== undefined;
    const esInicio = (f, c) => hayInicio() && b.inicio_fila === f && b.inicio_col === c;

    /** Qué elemento ocupa cada casilla (los módulos y espacios grandes ocupan varias). */
    function mapa(ignorar) {
        const m = new Map();
        b.celdas.forEach(x => {
            if (x === ignorar) return;
            const { an, al } = tam(x);
            for (let i = 0; i < al; i++) for (let j = 0; j < an; j++) m.set(clave(x.fila + i, x.col + j), x);
        });
        return m;
    }
    const enCasilla = (f, c) => mapa().get(clave(f, c)) || null;
    /** ¿Cabe un elemento de an×al con esquina en (f,c)? `cubreInicio` = no puede quedar encima del inicio. */
    function cabe(f, c, an, al, ignorar, cubreInicio = true) {
        if (f < 0 || c < 0 || f + al > b.filas || c + an > b.columnas) return false;
        const m = mapa(ignorar);
        for (let i = 0; i < al; i++) for (let j = 0; j < an; j++) {
            if (m.has(clave(f + i, c + j))) return false;
            if (cubreInicio && esInicio(f + i, c + j)) return false;
        }
        return true;
    }

    function codigosUsados(excepto) {
        const usados = new Set();
        bodegas.forEach((bod, i) => { if (i !== actual) bod.celdas.forEach(c => c.codigo && usados.add(c.codigo)); });
        b.celdas.forEach(c => { if (c.codigo && c !== excepto) usados.add(c.codigo); });
        return usados;
    }
    function siguienteCodigo() {
        const usados = codigosUsados();
        let n = 1;
        b.celdas.forEach(c => {
            const m = c.codigo && c.codigo.startsWith(b.letra) && c.codigo.slice(b.letra.length).match(/^(\d+)$/);
            if (m) n = Math.max(n, +m[1] + 1);
        });
        while (usados.has(b.letra + n)) n++;
        return b.letra + n;
    }

    // ---------- carga ----------
    function cargar(irAId) {
        return api({ action: 'datos' }, 'GET').then(res => {
            if (!res.success) throw new Error(res.message);
            bodegas = res.bodegas;
            $('cargando').hidden = true;
            $('sinBodegas').hidden = bodegas.length > 0;
            $('contenido').hidden = bodegas.length === 0;
            if (!bodegas.length) { b = null; return; }
            let i = bodegas.findIndex(x => x.id === irAId);
            if (i < 0) i = Math.min(actual, bodegas.length - 1);
            abrirBodega(i);
        }).catch(e => { $('cargando').hidden = false; $('cargando').innerHTML = '<div class="wp-empty"><i class="fas fa-exclamation-triangle"></i>' + esc(e.message || 'No se pudo cargar') + '</div>'; });
    }
    function abrirBodega(i) {
        actual = i;
        b = copiar(bodegas[i]);
        guardado = foto();
        historial = [];
        history.replaceState(null, '', '#b' + b.id);
        $('lnkVer').href = 'modulos.php#b' + b.id;
        pintarTabs();
        pintar();
    }
    function cambiarBodega(i) {
        if (i === actual) return;
        if (!hayCambios()) return abrirBodega(i);
        Swal.fire({
            icon: 'question', title: 'Tienes cambios sin guardar', text: '¿Qué hacemos con los cambios de ' + b.nombre + '?',
            showDenyButton: true, showCancelButton: true, confirmButtonText: 'Guardar y seguir', denyButtonText: 'Descartar', cancelButtonText: 'Quedarme',
            confirmButtonColor: '#1a1a1a', denyButtonColor: '#d9382c'
        }).then(r => {
            if (r.isConfirmed) guardar().then(ok => ok && abrirBodega(i));
            else if (r.isDenied) abrirBodega(i);
        });
    }

    // ---------- pintar ----------
    function pintarTabs() {
        $('tabs').innerHTML = bodegas.map((x, i) =>
            `<button type="button" class="mb-tab${i === actual ? ' activa' : ''}" data-i="${i}"><b>${esc(x.letra)}</b>${esc(x.nombre)}</button>`).join('') +
            '<button type="button" class="wp-btn wp-btn-secondary wp-btn-sm" data-nueva><i class="fas fa-plus"></i> Nueva bodega</button>';
    }
    $('tabs').addEventListener('click', (e) => {
        const t = e.target.closest('.mb-tab');
        if (t) cambiarBodega(+t.dataset.i);
    });

    function pintar() {
        $('bTitulo').innerHTML = `<b>${esc(b.letra)}</b> ${esc(b.nombre)}`;
        $('tFilas').textContent = b.filas;
        $('tCols').textContent = b.columnas;
        $('bIzq').disabled = actual === 0;
        $('bDer').disabled = actual === bodegas.length - 1;
        MB.dibujar($('bGrid'), b, { editor: true });
        const n = (t) => b.celdas.filter(c => c.tipo === t).length;
        $('resumen').innerHTML = `<span><i class="fas fa-square"></i> ${n('modulo')} módulos</span>` +
            `<span><i class="fas fa-vector-square"></i> ${n('espacio')} espacios</span>` +
            `<span><i class="fas fa-road"></i> ${n('pasillo')} casillas de pasillo</span>` +
            `<span><i class="fas fa-person-walking"></i> ${hayInicio() ? 'Inicio marcado' : '<b style="color:#b45309">Falta marcar el inicio</b>'}</span>`;
        const cambios = hayCambios();
        $('sinGuardar').classList.toggle('si', cambios);
        $('btnGuardar').disabled = !cambios;
        $('btnDeshacer').disabled = !historial.length;
    }

    // ---------- herramientas ----------
    document.querySelectorAll('[data-herr]').forEach(btn => btn.addEventListener('click', () => ponerHerr(btn.dataset.herr)));
    function ponerHerr(h) {
        herr = h;
        document.querySelectorAll('.grupo [data-herr]').forEach(x => x.setAttribute('aria-pressed', String(x.dataset.herr === h)));
        $('editor').dataset.herr = h;
        $('tip').innerHTML = '<i class="fas fa-lightbulb"></i> ' + TIPS[h];
    }
    ponerHerr('mover');

    document.querySelectorAll('[data-tam]').forEach(btn => btn.addEventListener('click', () => {
        const [lado, d] = btn.dataset.tam.split(',');
        const nuevo = b[lado] + (+d);
        if (nuevo < 1 || nuevo > MAX) return toast('info', `Entre 1 y ${MAX} ${lado}`);
        const nombre = lado === 'filas' ? 'fila' : 'columna';
        if (+d < 0) {
            const ocupada = b.celdas.some(x => lado === 'filas' ? x.fila + tam(x).al > nuevo : x.col + tam(x).an > nuevo);
            if (ocupada) return Swal.fire({ icon: 'info', title: `La última ${nombre} no está vacía`, text: `Mueve o borra lo que hay en ella antes de quitarla.`, confirmButtonColor: '#1a1a1a' });
        }
        recordar();
        b[lado] = nuevo;
        if (hayInicio() && (b.inicio_fila >= b.filas || b.inicio_col >= b.columnas)) { b.inicio_fila = null; b.inicio_col = null; }
        pintar();
    }));

    // Herramientas de pintar en una casilla. Devuelve true si cambió algo.
    function aplicar(f, c) {
        const x = enCasilla(f, c);
        if (herr === 'modulo' && !x && !esInicio(f, c)) {
            b.celdas.push({ id: null, fila: f, col: c, tipo: 'modulo', ancho: 1, alto: 1, codigo: siguienteCodigo(), clase: null, estado: 'normal', completo: 1, productos: [] });
            return true;
        }
        if (herr === 'pasillo' && !x) {
            b.celdas.push({ id: null, fila: f, col: c, tipo: 'pasillo', ancho: 1, alto: 1 });
            return true;
        }
        if (herr === 'borrar') {
            if (x) { b.celdas.splice(b.celdas.indexOf(x), 1); return true; }
            if (esInicio(f, c)) { b.inicio_fila = null; b.inicio_col = null; return true; }
        }
        return false;
    }

    // ---------- gestos con mouse o dedo: pintar, mover, cambiar tamaño, marcar área ----------
    let gesto = null;
    const grid = () => $('bGrid').querySelector('.mb-grid');
    const casillaBajo = (x, y) => {
        const g = grid();
        if (!g) return null;
        const r = g.getBoundingClientRect();
        if (x < r.left || x > r.right || y < r.top || y > r.bottom) return null;
        // ubica la casilla por las vacías (siempre existen en el editor)
        const vacias = g.querySelectorAll('.mb-vacia');
        for (const v of vacias) {
            const q = v.getBoundingClientRect();
            if (x >= q.left - 4 && x <= q.right + 4 && y >= q.top - 4 && y <= q.bottom + 4) return { f: +v.dataset.f, c: +v.dataset.c };
        }
        return null;
    };
    function sombra(f, c, an, al, ok) {
        let s = grid().querySelector('.mb-sombra');
        if (!s) { s = document.createElement('div'); s.className = 'mb-sombra'; grid().appendChild(s); }
        s.style.gridColumn = `${c + 1} / span ${an}`;
        s.style.gridRow = `${f + 1} / span ${al}`;
        s.classList.toggle('no', !ok);
    }
    const quitarSombra = () => { const s = grid() && grid().querySelector('.mb-sombra'); if (s) s.remove(); };

    $('bGrid').addEventListener('pointerdown', (e) => {
        if (e.button > 0) return;
        const el = e.target.closest('[data-f]');
        if (!el) return;
        const f = +el.dataset.f, c = +el.dataset.c;
        const esIni = !!el.dataset.inicio;
        const x = el.classList.contains('item') ? b.celdas.find(k => k.fila === f && k.col === c && (el.classList.contains('mb-pasillo') ? k.tipo === 'pasillo' : k.tipo !== 'pasillo')) : null;
        e.preventDefault();

        // cambiar tamaño desde la esquina (con cualquier herramienta menos borrar)
        if (e.target.closest('.mb-manija') && x && herr !== 'borrar') {
            gesto = { tipo: 'tam', x, an: tam(x).an, al: tam(x).al, ok: true };
            return;
        }
        if (herr === 'inicio') {
            const ocupa = enCasilla(f, c);
            if (ocupa && ocupa.tipo !== 'pasillo') return toast('info', 'El inicio va en una casilla libre o en un pasillo');
            recordar();
            b.inicio_fila = f; b.inicio_col = c;
            return pintar();
        }
        if (herr === 'mover' || (x && x.tipo !== 'pasillo' && (herr === 'modulo' || herr === 'espacio')) || (esIni && herr !== 'borrar')) {
            if (!x && !esIni) return;
            const bajo = casillaBajo(e.clientX, e.clientY) || { f, c };
            gesto = { tipo: 'mover', x, esIni, f, c, df: bajo.f - f, dc: bajo.c - c, px: e.clientX, py: e.clientY, origen: el, fantasma: null, destino: null };
            return;
        }
        if (herr === 'espacio') {
            if (enCasilla(f, c)) return;
            gesto = { tipo: 'area', f, c, f2: f, c2: c };
            sombra(f, c, 1, 1, cabe(f, c, 1, 1));
            return;
        }
        recordar();
        const cambio = aplicar(f, c);
        if (!cambio) historial.pop();
        gesto = { tipo: 'pintar', hecho: new Set([clave(f, c)]), cambio };
        if (cambio) pintar();
    });

    document.addEventListener('pointermove', (e) => {
        if (!gesto) return;
        const cas = casillaBajo(e.clientX, e.clientY);
        if (gesto.tipo === 'pintar') {
            if (!cas || gesto.hecho.has(clave(cas.f, cas.c))) return;
            gesto.hecho.add(clave(cas.f, cas.c));
            if (!gesto.cambio) recordar();
            if (aplicar(cas.f, cas.c)) { gesto.cambio = true; pintar(); } else if (!gesto.cambio) historial.pop();
            return;
        }
        if (gesto.tipo === 'area') {
            if (!cas) return;
            gesto.f2 = cas.f; gesto.c2 = cas.c;
            const f = Math.min(gesto.f, cas.f), c = Math.min(gesto.c, cas.c);
            const an = Math.abs(cas.c - gesto.c) + 1, al = Math.abs(cas.f - gesto.f) + 1;
            sombra(f, c, an, al, an <= MAX_TAM && al <= MAX_TAM && cabe(f, c, an, al));
            return;
        }
        if (gesto.tipo === 'tam') {
            if (!cas) return;
            const x = gesto.x;
            const an = Math.min(MAX_TAM, Math.max(1, cas.c - x.col + 1));
            const al = Math.min(MAX_TAM, Math.max(1, cas.f - x.fila + 1));
            gesto.an = an; gesto.al = al;
            gesto.ok = cabe(x.fila, x.col, an, al, x);
            sombra(x.fila, x.col, an, al, gesto.ok);
            return;
        }
        // mover
        if (!gesto.fantasma) {
            if (Math.hypot(e.clientX - gesto.px, e.clientY - gesto.py) < 6) return;
            const r = gesto.origen.getBoundingClientRect();
            gesto.fantasma = gesto.origen.cloneNode(true);
            gesto.fantasma.classList.add('mb-fantasma');
            gesto.fantasma.style.width = r.width + 'px';
            gesto.fantasma.style.height = r.height + 'px';
            document.body.appendChild(gesto.fantasma);
            gesto.origen.classList.add('arrastrando');
        }
        gesto.fantasma.style.left = e.clientX + 'px';
        gesto.fantasma.style.top = e.clientY + 'px';
        if (cas) {
            const f = cas.f - gesto.df, c = cas.c - gesto.dc;
            gesto.destino = { f, c };
            const { an, al } = gesto.x ? tam(gesto.x) : { an: 1, al: 1 };
            sombra(f, c, an, al, destinoValido(f, c));
        }
        const sc = $('bGrid').getBoundingClientRect();
        if (e.clientX > sc.right - 30) $('bGrid').scrollLeft += 12;
        if (e.clientX < sc.left + 30) $('bGrid').scrollLeft -= 12;
    });

    /** Destino de un arrastre: libre, o intercambio con un elemento del mismo tamaño. */
    function destinoValido(f, c) {
        const g = gesto;
        if (g.esIni) {
            const o = enCasilla(f, c);
            return f >= 0 && c >= 0 && f < b.filas && c < b.columnas && (!o || o.tipo === 'pasillo');
        }
        const { an, al } = tam(g.x);
        if (cabe(f, c, an, al, g.x, g.x.tipo !== 'pasillo')) return true;
        return !!socio(f, c);
    }
    function socio(f, c) {
        const x = gesto.x;
        const o = b.celdas.find(k => k !== x && k.fila === f && k.col === c && k.tipo !== 'pasillo' === (x.tipo !== 'pasillo'));
        if (!o || tam(o).an !== tam(x).an || tam(o).al !== tam(x).al) return null;
        // los dos caben en la posición del otro
        const m = mapa();
        const { an, al } = tam(x);
        for (let i = 0; i < al; i++) for (let j = 0; j < an; j++) {
            const k = m.get(clave(f + i, c + j));
            if (k && k !== o && k !== x) return null;
        }
        return o;
    }

    function terminarGesto(e) {
        if (!gesto) return;
        const g = gesto;
        gesto = null;
        quitarSombra();
        if (g.tipo === 'pintar') return pintar();
        if (g.tipo === 'area') {
            const f = Math.min(g.f, g.f2), c = Math.min(g.c, g.c2);
            const an = Math.abs(g.c2 - g.c) + 1, al = Math.abs(g.f2 - g.f) + 1;
            if (an > MAX_TAM || al > MAX_TAM) return toast('info', `Un espacio puede tener máximo ${MAX_TAM} casillas por lado`);
            if (!cabe(f, c, an, al)) return toast('info', 'Ese espacio choca con algo que ya está ubicado');
            return abrirEspacio(null, { fila: f, col: c, ancho: an, alto: al });
        }
        if (g.tipo === 'tam') {
            const x = g.x;
            if (!g.ok) { pintar(); return toast('info', 'No cabe: choca con otro elemento o con el inicio'); }
            if (g.an === tam(x).an && g.al === tam(x).al) return;
            recordar();
            x.ancho = g.an; x.alto = g.al;
            return pintar();
        }
        // mover
        if (g.fantasma) g.fantasma.remove();
        g.origen.classList.remove('arrastrando');
        if (!g.fantasma) {   // fue un toque
            if (e.type === 'pointerup' && g.x) {
                if (g.x.tipo === 'modulo') abrirModulo(g.x);
                else if (g.x.tipo === 'espacio') abrirEspacio(g.x);
            }
            return;
        }
        const d = g.destino;
        if (!d || (d.f === g.f && d.c === g.c)) return;
        gesto = g;
        const valido = destinoValido(d.f, d.c);
        const otro = valido && g.x ? socio(d.f, d.c) : null;
        gesto = null;
        if (!valido) return toast('info', 'No cabe ahí');
        recordar();
        if (g.esIni) { b.inicio_fila = d.f; b.inicio_col = d.c; return pintar(); }
        if (otro && !cabe(d.f, d.c, tam(g.x).an, tam(g.x).al, g.x, g.x.tipo !== 'pasillo')) { otro.fila = g.x.fila; otro.col = g.x.col; }
        g.x.fila = d.f; g.x.col = d.c;
        pintar();
    }
    document.addEventListener('pointerup', terminarGesto);
    document.addEventListener('pointercancel', terminarGesto);

    // ---------- editar un módulo ----------
    let editando = null;
    function abrirModulo(x) {
        editando = x;
        $('eCodigo').value = x.codigo || '';
        $('eClase').value = x.clase || '';
        $('eAncho').value = tam(x).an;
        $('eAlto').value = tam(x).al;
        const n = (x.productos || []).length;
        $('eInfo').textContent = n ? `Tiene ${n} producto${n === 1 ? '' : 's'} guardado${n === 1 ? '' : 's'}: se conservan si lo mueves, le cambias el código o el tamaño.` : 'Módulo sin productos.';
        WP.modal.abrir('mdModulo');
        setTimeout(() => $('eCodigo').select(), 80);
    }
    function leerTam(idAn, idAl, x, f, c) {
        const an = parseInt($(idAn).value, 10), al = parseInt($(idAl).value, 10);
        if (!(an >= 1 && an <= MAX_TAM && al >= 1 && al <= MAX_TAM)) { toast('warning', `El tamaño va de 1 a ${MAX_TAM} casillas`); return null; }
        if (!cabe(f, c, an, al, x)) { toast('warning', 'Con ese tamaño choca con otro elemento o se sale de la bodega'); return null; }
        return { an, al };
    }
    $('eAplicar').addEventListener('click', () => {
        const codigo = $('eCodigo').value.trim().toUpperCase();
        const clase = $('eClase').value.trim().toUpperCase().replace(/[^A-Z0-9]/g, '');
        if (!/^[A-Z0-9][A-Z0-9-]{0,11}$/.test(codigo)) return toast('warning', 'Código inválido (solo letras, números y guion)');
        if (codigosUsados(editando).has(codigo)) return toast('warning', `El código ${codigo} ya existe`);
        const t = leerTam('eAncho', 'eAlto', editando, editando.fila, editando.col);
        if (!t) return;
        recordar();
        Object.assign(editando, { codigo, clase: clase || null, ancho: t.an, alto: t.al });
        WP.modal.cerrar('mdModulo');
        pintar();
    });
    ['eCodigo', 'eClase', 'eAncho', 'eAlto'].forEach(id => $(id).addEventListener('keydown', (e) => { if (e.key === 'Enter') $('eAplicar').click(); }));
    $('eBorrar').addEventListener('click', () => {
        recordar();
        b.celdas.splice(b.celdas.indexOf(editando), 1);
        WP.modal.cerrar('mdModulo');
        pintar();
    });

    // ---------- editar / crear un espacio ----------
    let espEditando = null, espNuevo = null, espColor = COLORES[0], espIcono = '';
    $('spIconos').innerHTML = MB.ICONOS.map(ic => `<button type="button" data-ic="${ic}" title="${ic ? ic.replace('fa-', '') : 'Sin ícono'}">${ic ? `<i class="fas ${ic}"></i>` : '<i class="fas fa-xmark" style="opacity:.35"></i>'}</button>`).join('');
    function pintarColores() {
        $('spColores').innerHTML = COLORES.map(c => `<button type="button" data-color="${c}" style="background:${c}" aria-pressed="${c === espColor}" title="${c}"></button>`).join('') +
            `<input type="color" id="spColorLibre" value="${espColor}" title="Otro color">`;
    }
    function previa() {
        MB.pintarEspacio($('spPrevia'), { etiqueta: $('spNombre').value.trim() || 'Nombre del espacio', color: espColor, icono: espIcono });
        $('spPrevia').classList.add('mb-previa');
        $('spIconos').querySelectorAll('[data-ic]').forEach(x => x.setAttribute('aria-pressed', String(x.dataset.ic === espIcono)));
        $('spColores').querySelectorAll('[data-color]').forEach(x => x.setAttribute('aria-pressed', String(x.dataset.color === espColor)));
    }
    function abrirEspacio(x, nuevo) {
        espEditando = x;
        espNuevo = nuevo || null;
        const base = x || nuevo;
        espColor = x ? x.color : COLORES[0];
        espIcono = x ? (x.icono || '') : '';
        $('spTitulo').textContent = x ? 'Editar espacio' : 'Nuevo espacio';
        $('spNombre').value = x ? x.etiqueta : '';
        $('spAncho').value = tam(base).an || base.ancho;
        $('spAlto').value = tam(base).al || base.alto;
        $('spBorrar').hidden = !x;
        pintarColores();
        previa();
        WP.modal.abrir('mdEspacio');
    }
    $('spColores').addEventListener('click', (e) => { const c = e.target.closest('[data-color]'); if (c) { espColor = c.dataset.color; $('spColorLibre').value = espColor; previa(); } });
    $('spColores').addEventListener('input', (e) => { if (e.target.id === 'spColorLibre') { espColor = e.target.value; previa(); } });
    $('spIconos').addEventListener('click', (e) => { const c = e.target.closest('[data-ic]'); if (c) { espIcono = c.dataset.ic; previa(); } });
    $('spNombre').addEventListener('input', previa);
    $('spAplicar').addEventListener('click', () => {
        const etiqueta = $('spNombre').value.trim();
        if (!etiqueta) return toast('warning', 'Ponle un nombre al espacio');
        const pos = espEditando || espNuevo;
        const t = leerTam('spAncho', 'spAlto', espEditando, pos.fila, pos.col);
        if (!t) return;
        recordar();
        if (espEditando) Object.assign(espEditando, { etiqueta, color: espColor, icono: espIcono || null, ancho: t.an, alto: t.al });
        else b.celdas.push({ id: null, fila: pos.fila, col: pos.col, tipo: 'espacio', ancho: t.an, alto: t.al, etiqueta, color: espColor, icono: espIcono || null });
        WP.modal.cerrar('mdEspacio');
        pintar();
    });
    $('spNombre').addEventListener('keydown', (e) => { if (e.key === 'Enter') $('spAplicar').click(); });
    $('spBorrar').addEventListener('click', () => {
        recordar();
        b.celdas.splice(b.celdas.indexOf(espEditando), 1);
        WP.modal.cerrar('mdEspacio');
        pintar();
    });

    // ---------- guardar ----------
    function guardar() {
        const ids = new Set(b.celdas.map(c => c.id).filter(Boolean));
        const perdidos = bodegas[actual].celdas.filter(c => c.tipo === 'modulo' && (!ids.has(c.id) || b.celdas.find(k => k.id === c.id).tipo !== 'modulo') && (c.productos || []).length);
        const confirmar = perdidos.length ? Swal.fire({
            icon: 'warning', title: 'Vas a quitar módulos con producto',
            html: 'Se borra lo que tienen guardado: <b>' + perdidos.map(c => esc(c.codigo)).join(', ') + '</b>',
            showCancelButton: true, confirmButtonText: 'Sí, guardar', cancelButtonText: 'Revisar', confirmButtonColor: '#d9382c'
        }).then(r => r.isConfirmed) : Promise.resolve(true);
        return confirmar.then(ok => {
            if (!ok) return false;
            $('btnGuardar').disabled = true;
            return api({
                action: 'guardar_layout', bodega_id: b.id, filas: b.filas, columnas: b.columnas,
                inicio: JSON.stringify(hayInicio() ? [b.inicio_fila, b.inicio_col] : null),
                celdas: JSON.stringify(b.celdas.map(c => ({ id: c.id || 0, fila: c.fila, col: c.col, tipo: c.tipo, ancho: tam(c).an, alto: tam(c).al,
                    codigo: c.codigo || '', clase: c.clase || '', etiqueta: c.etiqueta || '', color: c.color || '', icono: c.icono || '' })))
            }).then(res => {
                if (!res.success) { errorSwal(res.message); pintar(); return false; }
                toast('success', 'Layout guardado');
                return cargar(b.id).then(() => true);
            }).catch(() => { errorSwal('Error de conexión.'); pintar(); return false; });
        });
    }
    $('btnGuardar').addEventListener('click', guardar);
    $('btnDeshacer').addEventListener('click', deshacer);
    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z' && !e.target.closest('input, textarea') && document.querySelector('.wp-modal:not([hidden])') === null) { e.preventDefault(); deshacer(); }
    });
    window.addEventListener('beforeunload', (e) => { if (hayCambios()) { e.preventDefault(); e.returnValue = ''; } });

    // ---------- bodegas: crear / editar / eliminar / ordenar ----------
    let bodegaEditando = null, plantilla = 'central';
    document.addEventListener('click', (e) => { if (e.target.closest('[data-nueva]')) abrirBodegaModal(null); });
    $('bEditar').addEventListener('click', () => abrirBodegaModal(bodegas[actual]));
    function abrirBodegaModal(bod) {
        bodegaEditando = bod;
        $('mbTitulo').innerHTML = bod ? '<i class="fas fa-pen"></i> Editar bodega' : '<i class="fas fa-warehouse"></i> Nueva bodega';
        $('fNombre').value = bod ? bod.nombre : '';
        $('fLetra').value = bod ? bod.letra : '';
        delete $('fLetra').dataset.tocada;
        $('fNueva').hidden = !!bod;
        WP.modal.abrir('mdBodega');
    }
    document.querySelectorAll('[data-plantilla]').forEach(btn => btn.addEventListener('click', () => {
        plantilla = btn.dataset.plantilla;
        document.querySelectorAll('[data-plantilla]').forEach(x => x.setAttribute('aria-pressed', String(x === btn)));
        $('fCentral').hidden = plantilla !== 'central';
        $('fVacia').hidden = plantilla !== 'vacia';
    }));
    $('fNombre').addEventListener('input', () => {
        if (bodegaEditando || $('fLetra').dataset.tocada) return;
        const m = $('fNombre').value.trim().match(/(?:bodega\s+)?([A-Za-z0-9]{1,4})$/i);
        $('fLetra').value = m ? m[1].toUpperCase() : '';
    });
    $('fLetra').addEventListener('input', () => { $('fLetra').dataset.tocada = '1'; });

    // Pasillo central: módulos a la izquierda numerados de abajo hacia arriba y a la derecha de arriba hacia abajo
    function celdasPlantilla(letra, porLado) {
        const celdas = [];
        let n = 1;
        for (let f = porLado - 1; f >= 0; f--) celdas.push({ fila: f, col: 0, tipo: 'modulo', codigo: letra + n++ });
        for (let f = 0; f < porLado; f++) celdas.push({ fila: f, col: 2, tipo: 'modulo', codigo: letra + n++ });
        for (let f = 0; f <= porLado; f++) celdas.push({ fila: f, col: 1, tipo: 'pasillo' });
        return celdas;
    }
    $('fGuardar').addEventListener('click', () => {
        const nombre = $('fNombre').value.trim();
        const letra = $('fLetra').value.trim().toUpperCase().replace(/[^A-Z0-9]/g, '');
        if (!nombre) return toast('warning', 'Escribe el nombre de la bodega');
        if (!letra) return toast('warning', 'Escribe la sigla (ej: B)');
        if (bodegaEditando && hayCambios()) return toast('info', 'Guarda primero los cambios del layout');
        const datos = { action: 'guardar_bodega', nombre, letra };
        let porLado = 0;
        if (bodegaEditando) datos.id = bodegaEditando.id;
        else if (plantilla === 'central') {
            porLado = parseInt($('fPorLado').value, 10);
            if (!(porLado >= 1 && porLado < MAX)) return toast('warning', `Módulos por lado: entre 1 y ${MAX - 1}`);
            datos.filas = porLado + 1;
            datos.columnas = 3;
        } else {
            datos.filas = parseInt($('fFilas').value, 10);
            datos.columnas = parseInt($('fCols').value, 10);
        }
        if (!bodegaEditando && hayCambios()) return toast('info', 'Guarda primero los cambios del layout');
        $('fGuardar').disabled = true;
        api(datos).then(res => {
            if (!res.success) { $('fGuardar').disabled = false; errorSwal(res.message); return null; }
            if (!porLado) return res;
            return api({
                action: 'guardar_layout', bodega_id: res.id, filas: porLado + 1, columnas: 3,
                inicio: JSON.stringify([porLado, 1]), celdas: JSON.stringify(celdasPlantilla(letra, porLado))
            }).then(r2 => { if (!r2.success) errorSwal(r2.message); return res; });
        }).then(res => {
            $('fGuardar').disabled = false;
            if (!res || !res.success) return;
            WP.modal.cerrar('mdBodega');
            toast('success', bodegaEditando ? 'Bodega actualizada' : 'Bodega creada');
            cargar(res.id);
        }).catch(() => { $('fGuardar').disabled = false; errorSwal('Error de conexión.'); });
    });

    $('bEliminar').addEventListener('click', () => {
        const bod = bodegas[actual];
        const mods = bod.celdas.filter(c => c.tipo === 'modulo');
        const conProd = mods.filter(c => (c.productos || []).length).length;
        Swal.fire({
            icon: 'warning', title: `¿Eliminar ${bod.nombre}?`,
            html: `Se borran sus ${mods.length} módulos${conProd ? ` y lo que tienen guardado (<b>${conProd} con producto</b>)` : ''}. Esto no se puede deshacer.`,
            showCancelButton: true, confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar', confirmButtonColor: '#d9382c'
        }).then(r => {
            if (!r.isConfirmed) return;
            api({ action: 'eliminar_bodega', id: bod.id }).then(res => {
                if (!res.success) return errorSwal(res.message);
                toast('success', 'Bodega eliminada');
                guardado = foto();
                actual = Math.max(0, actual - 1);
                cargar();
            });
        });
    });

    function moverBodega(d) {
        const j = actual + d;
        if (j < 0 || j >= bodegas.length) return;
        const orden = bodegas.slice();
        [orden[actual], orden[j]] = [orden[j], orden[actual]];
        api({ action: 'ordenar_bodegas', ids: JSON.stringify(orden.map(x => x.id)) }).then(res => {
            if (!res.success) return errorSwal(res.message);
            bodegas = orden;
            actual = j;
            pintarTabs();
            pintar();
        });
    }
    $('bIzq').addEventListener('click', () => moverBodega(-1));
    $('bDer').addEventListener('click', () => moverBodega(1));

    const h = location.hash.match(/^#b(\d+)/);
    cargar(h ? +h[1] : null);
})();
</script>
</body>
</html>
