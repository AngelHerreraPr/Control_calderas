/**
 * Interfaz de semáforo de bloques faltantes y barra de confirmación
 * para Captura Extemporánea (Nómina 3732 - Reyna).
 */
(function () {
    let bloquesActuales = [];
    let intervaloActual = 4;

    function formatearFechaMX(ymd) {
        if (!ymd || ymd.length !== 10) return ymd || '-';
        const p = ymd.split('-');
        return `${p[2]}/${p[1]}/${p[0]}`;
    }

    function calcularRangoHora(horaStr, intervalo) {
        if (!horaStr) return '-';
        const h = parseInt(horaStr.split(':')[0], 10);
        if (isNaN(h)) return horaStr;
        const ini = Math.floor(h / intervalo) * intervalo;
        const fin = ini + intervalo - 1;
        return `${String(ini).padStart(2, '0')}:00 - ${String(fin).padStart(2, '0')}:59`;
    }

    function obtenerBloqueInicio(horaStr, intervalo) {
        if (!horaStr) return '';
        const h = parseInt(horaStr.split(':')[0], 10);
        if (isNaN(h)) return '';
        const ini = Math.floor(h / intervalo) * intervalo;
        return `${String(ini).padStart(2, '0')}:00`;
    }

    window.actualizarResumenExtemp = function () {
        const chk = document.getElementById('chk_extemporaneo');
        const activo = !!(chk && chk.checked);
        const resumen = document.getElementById('resumen_extemp');
        if (!resumen) return;

        if (!activo) {
            resumen.style.display = 'none';
            return;
        }

        const inpFecha = document.getElementById('input_fecha');
        const inpHora = document.getElementById('input_hora');
        const cfg = window.EXTEMP_CFG || {};
        const fechaVal = inpFecha ? inpFecha.value : '';
        const horaVal = inpHora ? inpHora.value : '';
        const bloqueSel = obtenerBloqueInicio(horaVal, intervaloActual);
        const rangoTxt = calcularRangoHora(horaVal, intervaloActual);

        // Resaltar el botón correspondiente
        document.querySelectorAll('#contenedor_bloques_extemp .btn-bloque-item').forEach(btn => {
            if (btn.disabled) return;
            const esSel = (btn.dataset.hora === bloqueSel);
            btn.classList.toggle('btn-bloque-sel', esSel);
        });

        // Verificar si el bloque elegido ya está guardado
        const infoBloque = bloquesActuales.find(b => b.hora === bloqueSel);
        if (infoBloque && infoBloque.guardado) {
            resumen.style.display = 'block';
            resumen.style.background = '#fee2e2';
            resumen.style.borderColor = '#dc2626';
            resumen.style.color = '#991b1b';
            resumen.innerHTML = `⚠️ El bloque <b>${rangoTxt}</b> del <b>${formatearFechaMX(fechaVal)}</b> ya está guardado (hora ${infoBloque.hora_real}). Selecciona un bloque <b>Faltante</b>.`;
            return;
        }

        resumen.style.display = 'block';
        resumen.style.background = '#dbeafe';
        resumen.style.borderColor = '#1a73e8';
        resumen.style.color = '#1e3a8a';
        resumen.innerHTML = `📌 <b>Captura extemporánea activa:</b> ${cfg.equipo || 'Equipo'} &nbsp;|&nbsp; Fecha: <b>${formatearFechaMX(fechaVal)}</b> &nbsp;|&nbsp; Bloque: <b>${rangoTxt}</b> (Hora: <b>${horaVal || '--:--'}</b>)`;
    };

    window.cargarBloquesExtemp = function () {
        const chk = document.getElementById('chk_extemporaneo');
        const contenedor = document.getElementById('contenedor_bloques_extemp');
        const estadoLbl = document.getElementById('estado_bloques_extemp');
        const inpFecha = document.getElementById('input_fecha');
        const cfg = window.EXTEMP_CFG;

        if (!chk || !chk.checked || !contenedor || !inpFecha || !cfg) {
            window.actualizarResumenExtemp();
            return;
        }

        const fecha = inpFecha.value;
        if (!fecha) return;

        if (estadoLbl) estadoLbl.textContent = 'Consultando bloques en la base de datos...';
        contenedor.innerHTML = '';

        const url = `consultar_bloques.php?tipo=${encodeURIComponent(cfg.tipo)}&equipo=${encodeURIComponent(cfg.equipo)}&fecha=${encodeURIComponent(fecha)}&_=${Date.now()}`;

        fetch(url, { cache: 'no-store' })
            .then(r => r.json())
            .then(data => {
                if (!data || !data.ok) {
                    if (estadoLbl) estadoLbl.textContent = 'No se pudieron consultar los bloques.';
                    return;
                }
                bloquesActuales = data.bloques || [];
                intervaloActual = data.intervalo || 4;

                const faltantes = bloquesActuales.filter(b => !b.guardado);
                const guardados = bloquesActuales.filter(b => b.guardado);

                if (estadoLbl) {
                    const revTxt = (intervaloActual === 4) ? 'Cada 4h (Rev. 001)' : 'Cada 2h (Rev. 000)';
                    if (faltantes.length === 0) {
                        estadoLbl.innerHTML = `✅ <b>Todos los bloques (${guardados.length}/${bloquesActuales.length}) ya están guardados</b> para el ${formatearFechaMX(fecha)} · ${revTxt}`;
                    } else {
                        estadoLbl.innerHTML = `<b>${faltantes.length} faltante(s)</b> · ${guardados.length} guardado(s) el ${formatearFechaMX(fecha)} · ${revTxt}`;
                    }
                }

                contenedor.innerHTML = '';
                bloquesActuales.forEach(b => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.dataset.hora = b.hora;
                    btn.className = 'btn-bloque-item ' + (b.guardado ? 'btn-bloque-ok' : 'btn-bloque-pend');

                    if (b.guardado) {
                        btn.disabled = true;
                        btn.title = `Ya guardado a las ${b.hora_real} (Nómina ${b.nomina || '-'})`;
                        btn.innerHTML = `✅ ${b.hora} <small>(${b.hora_real})</small>`;
                    } else {
                        btn.title = `Bloque faltante ${b.rango} — clic para seleccionar`;
                        btn.innerHTML = `⏳ ${b.hora} <small>Faltante</small>`;
                        btn.onclick = function () {
                            if (typeof window.fijarHoraExtemp === 'function') {
                                window.fijarHoraExtemp(b.hora);
                            } else {
                                const inpH = document.getElementById('input_hora');
                                if (inpH) inpH.value = b.hora;
                            }
                            window.actualizarResumenExtemp();
                        };
                    }
                    contenedor.appendChild(btn);
                });

                // Si la hora actual cae en un bloque ya guardado y hay faltantes, preseleccionar el primer faltante
                const inpHora = document.getElementById('input_hora');
                if (inpHora && faltantes.length > 0) {
                    const bActual = obtenerBloqueInicio(inpHora.value, intervaloActual);
                    const infoAct = bloquesActuales.find(b => b.hora === bActual);
                    if (!infoAct || infoAct.guardado) {
                        if (typeof window.fijarHoraExtemp === 'function') {
                            window.fijarHoraExtemp(faltantes[0].hora);
                        } else {
                            inpHora.value = faltantes[0].hora;
                        }
                    }
                }

                window.actualizarResumenExtemp();
            })
            .catch(() => {
                if (estadoLbl) estadoLbl.textContent = 'Error de conexión al consultar bloques.';
            });
    };

    // Inyectar estilos compartidos del semáforo de bloques
    if (!document.getElementById('extemp-ui-styles')) {
        const st = document.createElement('style');
        st.id = 'extemp-ui-styles';
        st.textContent = `
            .estado-bloques-lbl { font-size: 12.5px; color: #334155; margin: 6px 0 8px 0; }
            .btn-bloque-item {
                border-radius: 8px;
                padding: 7px 11px;
                font-size: 13px;
                font-weight: bold;
                cursor: pointer;
                transition: all 0.15s ease;
                display: inline-flex;
                align-items: center;
                gap: 4px;
            }
            .btn-bloque-item small { font-weight: normal; font-size: 11px; opacity: 0.9; }
            .btn-bloque-ok {
                background: #dcfce7;
                color: #166534;
                border: 1.5px solid #86efac;
                cursor: not-allowed;
                opacity: 0.85;
            }
            .btn-bloque-pend {
                background: #fff7ed;
                color: #c2410c;
                border: 1.5px solid #fb923c;
            }
            .btn-bloque-pend:hover {
                background: #ffedd5;
                border-color: #ea580c;
                transform: translateY(-1px);
            }
            .btn-bloque-sel {
                background: #1a73e8 !important;
                color: #ffffff !important;
                border-color: #1558b0 !important;
                box-shadow: 0 0 0 3px rgba(26, 115, 232, 0.25);
            }
            .resumen-extemp {
                display: none;
                border: 2px solid #1a73e8;
                border-radius: 10px;
                padding: 12px 14px;
                margin: 12px 0 8px 0;
                font-size: 13.5px;
                line-height: 1.45;
            }
        `;
        document.head.appendChild(st);
    }
})();
