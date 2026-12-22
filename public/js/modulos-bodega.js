/* Módulos de bodega: pinta la cuadrícula de una bodega (lo usan la vista y el editor) */
(function () {
    const ESTADOS = { normal: 'En espera', gasto: 'Disponible para gasto', bloqueado: 'Bloqueado' };
    const COLORES = { normal: 'var(--mb-normal)', gasto: 'var(--mb-gasto)', bloqueado: 'var(--mb-bloqueado)' };
    const ICONOS = ['', 'fa-dungeon', 'fa-shield-halved', 'fa-triangle-exclamation', 'fa-battery-full', 'fa-fire-extinguisher',
        'fa-truck-ramp-box', 'fa-toilet', 'fa-building', 'fa-box-open', 'fa-recycle', 'fa-ban', 'fa-door-open', 'fa-dolly',
        'fa-pallet', 'fa-boxes-stacked', 'fa-kit-medical', 'fa-square'];

    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const tieneProductos = (m) => !!(m && m.productos && m.productos.length);
    const esIncompleto = (m) => tieneProductos(m) && Number(m.completo) === 0 && m.estibas_faltantes;
    const clave = (f, c) => f + '-' + c;
    const tam = (x) => ({ an: x.tipo === 'pasillo' ? 1 : Math.max(1, x.ancho || 1), al: x.tipo === 'pasillo' ? 1 : Math.max(1, x.alto || 1) });

    /** Texto blanco o negro según qué tan claro sea el color de fondo. */
    function tinta(hex) {
        const m = /^#?([0-9a-f]{6})$/i.exec(hex || '');
        if (!m) return '#fff';
        const n = parseInt(m[1], 16), r = n >> 16, g = (n >> 8) & 255, b = n & 255;
        return (r * 299 + g * 587 + b * 114) / 1000 > 160 ? '#1a1a1a' : '#fff';
    }

    /** Contenido de un módulo según lo que tiene guardado. */
    function contenidoModulo(m) {
        let cuerpo;
        if (tieneProductos(m)) {
            const vis = m.productos.slice(0, 3);
            cuerpo = '<span class="mb-prods">' + vis.map(p =>
                `<span class="mb-prod est-${esc(p.estado)}"><span>${esc(p.material)}</span></span>`).join('') + '</span>';
            if (m.productos.length > 3) cuerpo += `<span class="mb-mas">+${m.productos.length - 3}</span>`;
        } else if (m.estado === 'bloqueado') {
            cuerpo = '<span class="mb-prods"><span class="mb-prod est-bloqueado"><span><i class="fas fa-lock"></i> Bloqueado</span></span></span>';
        } else {
            cuerpo = '<span class="mb-vacio-txt">Sin producto</span>';
        }
        const chip = esIncompleto(m) ? `<span class="mb-chip" title="Le caben ${m.estibas_faltantes} estibas más"><i class="fas fa-pallet"></i><span class="txt">Caben </span>${m.estibas_faltantes}</span>` : '';
        const letra = m.clase ? `<span class="mb-letra" title="Tipo ${esc(m.clase)}">${esc(m.clase)}</span>` : '';
        return cuerpo + `<span class="mb-top"><span class="mb-codigo">${esc(m.codigo)}</span>${chip}${letra}</span>`;
    }

    function pintarModulo(btn, m) {
        const n = (m.productos || []).length;
        btn.className = 'mb-mod' + (!n && m.estado !== 'bloqueado' ? ' vacio' : '') + (n === 1 || (!n && m.estado === 'bloqueado') ? ' uno' : '') + (n > 1 ? ' varios' : '');
        btn.innerHTML = contenidoModulo(m);
        btn.setAttribute('aria-label', 'Módulo ' + m.codigo);
    }

    function pintarEspacio(el, e) {
        el.className = 'mb-espacio';
        el.style.setProperty('--esp', e.color || '#6b7280');
        el.style.color = tinta(e.color);
        el.innerHTML = (e.icono ? `<i class="fas ${esc(e.icono)}"></i>` : '') + `<span>${esc(e.etiqueta)}</span>`;
        el.title = e.etiqueta;
    }

    const ubicar = (el, f, c, an = 1, al = 1) => {
        el.style.gridColumn = `${c + 1} / span ${an}`;
        el.style.gridRow = `${f + 1} / span ${al}`;
    };

    /**
     * Tramos de pasillo: une las casillas de pasillo seguidas en un solo bloque
     * (primero hacia abajo y, si no sigue hacia abajo, hacia la derecha).
     */
    function tramos(pasillos) {
        const hay = new Set(pasillos.map(p => clave(p.fila, p.col)));
        const usado = new Set();
        const res = [];
        pasillos.slice().sort((a, b) => a.fila - b.fila || a.col - b.col).forEach(p => {
            if (usado.has(clave(p.fila, p.col))) return;
            let al = 1, an = 1;
            while (hay.has(clave(p.fila + al, p.col)) && !usado.has(clave(p.fila + al, p.col))) al++;
            if (al === 1) while (hay.has(clave(p.fila, p.col + an)) && !usado.has(clave(p.fila, p.col + an))) an++;
            for (let i = 0; i < al; i++) for (let j = 0; j < an; j++) usado.add(clave(p.fila + i, p.col + j));
            res.push({ fila: p.fila, col: p.col, al, an });
        });
        return res;
    }

    /** Ancho de cada columna: las que solo tienen pasillo quedan más angostas (como en el original). */
    function anchos(bodega, llenar) {
        const cols = Array.from({ length: bodega.columnas }, () => ({ pasillo: 0, otro: 0 }));
        (bodega.celdas || []).forEach(x => {
            const { an } = tam(x);
            for (let j = x.col; j < x.col + an && j < bodega.columnas; j++) cols[j][x.tipo === 'pasillo' ? 'pasillo' : 'otro']++;
        });
        if (llenar) return cols.map(c => c.pasillo && !c.otro ? 'minmax(0, .5fr)' : 'minmax(0, 1fr)').join(' ');
        return cols.map(c => c.pasillo && !c.otro ? 'minmax(var(--mb-min-pasillo), .5fr)' : 'minmax(var(--mb-min), 1fr)').join(' ');
    }

    /**
     * Dibuja la bodega en `contenedor`.
     * opciones.editor: casillas vacías clicables, pasillos casilla por casilla y manija para cambiar tamaño.
     * opciones.llenar: la cuadrícula se encoge para caber completa en su contenedor (pantalla del televisor).
     * Cada elemento lleva data-f / data-c (su esquina) y los módulos data-id.
     */
    function dibujar(contenedor, bodega, opciones = {}) {
        const editor = !!opciones.editor, llenar = !!opciones.llenar;
        const grid = document.createElement('div');
        grid.className = 'mb-grid' + (editor ? ' en-editor' : '');
        grid.style.gridTemplateColumns = anchos(bodega, llenar);
        grid.style.gridTemplateRows = `repeat(${bodega.filas}, ${llenar ? 'minmax(0, 1fr)' : 'minmax(var(--mb-celda), 1fr)'})`;

        const celdas = bodega.celdas || [];
        const tieneInicio = bodega.inicio_fila !== null && bodega.inicio_fila !== undefined;

        if (editor) {
            for (let f = 0; f < bodega.filas; f++) for (let c = 0; c < bodega.columnas; c++) {
                const v = document.createElement('div');
                v.className = 'mb-vacia';
                v.dataset.f = f; v.dataset.c = c;
                ubicar(v, f, c);
                grid.appendChild(v);
            }
        }

        // pasillos
        const pasillos = celdas.filter(x => x.tipo === 'pasillo');
        if (editor) {
            pasillos.forEach(p => {
                const el = document.createElement('div');
                el.className = 'mb-pasillo item';
                el.dataset.f = p.fila; el.dataset.c = p.col;
                ubicar(el, p.fila, p.col);
                grid.appendChild(el);
            });
        } else {
            tramos(pasillos).forEach(t => {
                const el = document.createElement('div');
                const vertical = t.al >= t.an;
                const largo = Math.max(t.al, t.an);
                el.className = 'mb-pasillo ' + (vertical ? 'v' : 'h');
                ubicar(el, t.fila, t.col, t.an, t.al);
                const [ida, vuelta] = vertical ? ['fa-arrow-down', 'fa-arrow-up'] : ['fa-arrow-right', 'fa-arrow-left'];
                let html = '';
                if (largo >= 3) html += `<span class="mb-placa">${esc(bodega.letra)}</span>`;
                if (largo >= 4) html += [.25, .75].map(pos => `<span class="mb-flechas" style="--pos:${pos * 100}%"><i class="fas ${ida}"></i><i class="fas ${vuelta}"></i></span>`).join('');
                el.innerHTML = html;
                grid.appendChild(el);
            });
        }

        // módulos y espacios
        celdas.filter(x => x.tipo !== 'pasillo').forEach(x => {
            const { an, al } = tam(x);
            let el;
            if (x.tipo === 'modulo') {
                el = document.createElement('button');
                el.type = 'button';
                el.dataset.id = x.id || '';
                el.dataset.codigo = x.codigo;
                pintarModulo(el, x);
            } else {
                el = document.createElement('div');
                pintarEspacio(el, x);
            }
            el.classList.add('item');
            if (an > 1 || al > 1) el.classList.add('grande');
            if (al > an) el.classList.add('alto');
            el.dataset.f = x.fila; el.dataset.c = x.col;
            ubicar(el, x.fila, x.col, an, al);
            if (editor) el.insertAdjacentHTML('beforeend', '<span class="mb-manija" title="Arrastra para cambiar el tamaño"></span>');
            grid.appendChild(el);
        });

        if (tieneInicio) {
            const ini = document.createElement('div');
            ini.className = 'mb-inicio';
            ini.title = 'Inicio de la bodega';
            ini.dataset.f = bodega.inicio_fila; ini.dataset.c = bodega.inicio_col;
            ini.dataset.inicio = '1';
            ini.innerHTML = '<span class="txt">INICIO</span><span class="ico"><i class="fas fa-person-walking"></i></span>';
            ubicar(ini, bodega.inicio_fila, bodega.inicio_col);
            grid.appendChild(ini);
        }

        contenedor.innerHTML = '';
        contenedor.appendChild(grid);
        return grid;
    }

    /** Conteos de la cabecera de una bodega. */
    function conteos(bodega) {
        const mods = (bodega.celdas || []).filter(c => c.tipo === 'modulo');
        return {
            total: mods.length,
            conProducto: mods.filter(tieneProductos).length,
            gasto: mods.filter(m => (m.productos || []).some(p => p.estado === 'gasto')).length,
            bloqueados: mods.filter(m => m.estado === 'bloqueado' || (m.productos || []).some(p => p.estado === 'bloqueado')).length,
            incompletos: mods.filter(esIncompleto).length
        };
    }

    window.MB = { ESTADOS, COLORES, ICONOS, esc, tieneProductos, esIncompleto, dibujar, pintarModulo, pintarEspacio, contenidoModulo, conteos, clave, tam, tinta };
})();
