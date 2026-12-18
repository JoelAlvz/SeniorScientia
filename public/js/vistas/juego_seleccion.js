document.addEventListener('DOMContentLoaded', () => {
    const baseUrl = document.body.getAttribute('data-base-url') || '';
    const escenario = document.getElementById('escenario');
    const papelera = document.getElementById('cesta'); 
    const marcadorPuntos = document.getElementById('puntos');
    const ID_JUEGO = 8; 

    let puntos = 0;
    const contenedorJuego = document.querySelector('.juego-seleccion-container');

    const urlParams = new URLSearchParams(window.location.search);
    const idJuegoReal = urlParams.get('id_juego') || ID_JUEGO;
    const metaValor = parseInt(urlParams.get('meta')) || 0;
    let metaAlcanzada = false;

    const btnTerminar = document.getElementById('btn-terminar-practica');
    const enlaceVolver = document.getElementById('enlace-volver-menu');
    const modal = document.getElementById('modal-confirmar-salida');
    const btnModalCancelar = document.getElementById('btn-modal-cancelar');
    const btnModalSalir = document.getElementById('btn-modal-salir-sin-guardar');

    function verificarMeta() {
        if (metaValor > 0 && !metaAlcanzada) {
            if (puntos >= metaValor) {
                metaAlcanzada = true;
                if (window.parent && window.parent !== window) {
                    window.parent.postMessage("juego_completado", "*");
                }
            }
        }
    }

    function procesarGuardadoFinal() {
        if (puntos === 0) {
            window.location.href = baseUrl + 'practica';
            return;
        }

        if (btnTerminar) {
            btnTerminar.innerText = "Guardando partida...";
            btnTerminar.disabled = true;
        }

        const datosAEnviar = new URLSearchParams();
        datosAEnviar.append('id_juego', idJuegoReal);
        datosAEnviar.append('puntos', puntos);

        fetch(baseUrl + 'practica/guardarPuntuacion', {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: datosAEnviar.toString()
        })
        .then(res => res.json())
        .then(data => {
            if (data.nuevo_record === true) {
                window.location.href = baseUrl + 'practica?juego=' + idJuegoReal + '&record=1';
            } else {
                window.location.href = baseUrl + 'practica?juego=' + idJuegoReal;
            }
        })
        .catch(err => {
            console.error("Error en la petición de guardado:", err);
            window.location.href = baseUrl + 'practica';
        });
    }

    if (btnTerminar) {
        btnTerminar.addEventListener('click', function(e) {
            e.preventDefault(); e.stopPropagation();
            procesarGuardadoFinal();
        });
    }

    if (enlaceVolver) {
        enlaceVolver.addEventListener('click', function(event) {
            event.preventDefault(); event.stopPropagation();

            if (puntos === 0) {
                window.location.href = baseUrl + 'dashboard';
                return;
            }

            if (modal) modal.style.display = 'flex';
        });
    }

    if (btnModalCancelar && modal) {
        btnModalCancelar.addEventListener('click', function(e) {
            e.preventDefault(); e.stopPropagation();
            modal.style.display = 'none';
        });
    }

    if (btnModalSalir) {
        btnModalSalir.addEventListener('click', function(e) {
            e.preventDefault(); e.stopPropagation();
            window.location.href = baseUrl + 'dashboard';
        });
    }
    // ----------------------------------------------------------

    if (contenedorJuego) {
        // Cuando el ratón entra en el juego, avisa a la página principal para ocultar el cursor resaltado
        contenedorJuego.addEventListener('mouseenter', () => {
            window.parent.postMessage('raton-dentro-del-juego', '*');
        });

        // Cuando el ratón sale del juego, avisa para volver a mostrarlo
        contenedorJuego.addEventListener('mouseleave', () => {
            window.parent.postMessage('raton-salio-del-juego', '*');
        });
    }

    const objetosIconos = [
        { icono: '📄', nombre: 'Archivo.txt' },
        { icono: '📁', nombre: 'Carpeta' },
        { icono: '🖼️', nombre: 'Imagen.jpg' },
        { icono: '🎵', nombre: 'Canción.mp3' },
        { icono: '🎬', nombre: 'Película.avi' }
    ];

    let isSelecting = false;
    let selectionBox = null;
    let startX, startY;
    let seleccionados = new Set();
    
    let isDraggingGroup = false;
    let dragStartX, dragStartY;
    let initialPositions = new Map();

    function obtenerTamanoIconoActual() {
        const esGigante = document.body.classList.contains('texto-gigante');
        const esGrande = document.body.classList.contains('texto-grande');

        if (esGigante) {
            return { ancho: 105, alto: 112 };
        }
        if (esGrande) {
            return { ancho: 92, alto: 100 };
        }
        return { ancho: 75, alto: 85 };
    }

    function reajustarIconosEscenario() {
        if (!escenario) return;
        const maxW = escenario.clientWidth;
        const maxH = escenario.clientHeight;
        const margen = 12;

        escenario.querySelectorAll('.objeto-recolectable').forEach(icon => {
            const w = icon.offsetWidth || 75;
            const h = icon.offsetHeight || 85;
            const actualX = parseFloat(icon.style.left) || margen;
            const actualY = parseFloat(icon.style.top) || margen;

            const clampedX = Math.min(Math.max(actualX, margen), Math.max(margen, maxW - w - margen));
            const clampedY = Math.min(Math.max(actualY, margen), Math.max(margen, maxH - h - margen));

            icon.style.left = `${clampedX}px`;
            icon.style.top = `${clampedY}px`;
        });
    }

    function generarEscritorio() {
        const escenarioActual = document.getElementById('escenario');
        selectionBox = document.getElementById('selection-box');
        if (!escenarioActual) return;

        // Limpiar solo los iconos
        escenarioActual.querySelectorAll('.objeto-recolectable').forEach(el => el.remove());

        seleccionados.clear();
        initialPositions.clear();

        const anchoEscenario = escenarioActual.clientWidth > 50 ? escenarioActual.clientWidth : window.innerWidth;
        const altoEscenario = escenarioActual.clientHeight > 50 ? escenarioActual.clientHeight : window.innerHeight;

        const cantidadIconos = 6;
        const { ancho: anchoIcono, alto: altoIcono } = obtenerTamanoIconoActual();

        const margenSeguridadX = 16;
        const margenSeguridadY = 16;

        const anchoMaximoUtil = anchoEscenario - anchoIcono - (margenSeguridadX * 2);
        const altoMaximoUtil = altoEscenario - altoIcono - (margenSeguridadY * 2);

        const papeleraRect = papelera ? papelera.getBoundingClientRect() : null;
        const escenarioRect = escenarioActual.getBoundingClientRect();
        const zonaPapelera = papeleraRect ? {
            left: Math.max(0, papeleraRect.left - escenarioRect.left - 8),
            top: Math.max(0, papeleraRect.top - escenarioRect.top - 8),
            width: papeleraRect.width + 16,
            height: papeleraRect.height + 16
        } : {
            left: 10,
            top: 10,
            width: 105,
            height: 115
        };

        const iconosGenerados = [];

        for (let i = 0; i < cantidadIconos; i++) {
            const data = objetosIconos[Math.floor(Math.random() * objetosIconos.length)];
            const item = document.createElement('div');
            item.className = 'objeto-recolectable';

            let posX, posY;
            let intentos = 0;
            let solapa;

            do {
                solapa = false;
                posX = Math.random() * Math.max(20, anchoMaximoUtil) + margenSeguridadX;
                posY = Math.random() * Math.max(20, altoMaximoUtil) + margenSeguridadY;

                const chocaConPapelera = (
                    posX < zonaPapelera.left + zonaPapelera.width &&
                    posX + anchoIcono > zonaPapelera.left &&
                    posY < zonaPapelera.top + zonaPapelera.height &&
                    posY + altoIcono > zonaPapelera.top
                );

                if (chocaConPapelera) {
                    solapa = true;
                    intentos++;
                    continue;
                }

                for (let existente of iconosGenerados) {
                    if (
                        posX < existente.x + anchoIcono + 8 &&
                        posX + anchoIcono + 8 > existente.x &&
                        posY < existente.y + altoIcono + 8 &&
                        posY + altoIcono + 8 > existente.y
                    ) {
                        solapa = true;
                        break;
                    }
                }
                intentos++;
            } while (solapa && intentos < 100);

            iconosGenerados.push({ x: posX, y: posY });

            item.style.left = `${posX}px`;
            item.style.top = `${posY}px`;

            item.innerHTML = `
                <div class="icon-visual">${data.icono}</div>
                <div class="icon-label">${data.nombre}</div>
            `;

            item.addEventListener('mousedown', (e) => {
                e.stopPropagation();
                iniciarArrastreGrupo(e, item);
            });

            escenarioActual.appendChild(item);
        }
    }

    window.addEventListener('resize', reajustarIconosEscenario);

    // Observa cambios en la clase del body (por ejemplo, al activar texto-grande o texto-gigante)
    const bodyObserver = new MutationObserver(() => {
        reajustarIconosEscenario();
    });
    bodyObserver.observe(document.body, { attributes: true, attributeFilter: ['class'] });

    escenario.addEventListener('mousedown', (e) => {
        isSelecting = true;
        const rect = escenario.getBoundingClientRect();
        startX = e.clientX - rect.left;
        startY = e.clientY - rect.top;

        if (selectionBox) {
            selectionBox.style.left = `${startX}px`;
            selectionBox.style.top = `${startY}px`;
            selectionBox.style.width = '0px';
            selectionBox.style.height = '0px';
            selectionBox.style.display = 'block';
        }

        escenario.querySelectorAll('.objeto-recolectable').forEach(icon => {
            icon.classList.remove('seleccionado');
        });
        seleccionados.clear();
    });

    window.addEventListener('mousemove', (e) => {
        const rect = escenario.getBoundingClientRect();

        if (isSelecting && selectionBox) {
            const currentX = e.clientX - rect.left;
            const currentY = e.clientY - rect.top;

            const width = Math.abs(currentX - startX);
            const height = Math.abs(currentY - startY);
            const left = (currentX < startX) ? currentX : startX;
            const top = (currentY < startY) ? currentY : startY;

            selectionBox.style.width = `${width}px`;
            selectionBox.style.height = `${height}px`;
            selectionBox.style.left = `${left}px`;
            selectionBox.style.top = `${top}px`;

            const boxRect = selectionBox.getBoundingClientRect();
            
            escenario.querySelectorAll('.objeto-recolectable').forEach(icon => {
                const iconRect = icon.getBoundingClientRect();

                const isInside = !(iconRect.right < boxRect.left || 
                                   iconRect.left > boxRect.right || 
                                   iconRect.bottom < boxRect.top || 
                                   iconRect.top > boxRect.bottom);

                if (isInside) {
                    icon.classList.add('seleccionado');
                    seleccionados.add(icon);
                } else {
                    icon.classList.remove('seleccionado');
                    seleccionados.delete(icon);
                }
            });
        }

        if (isDraggingGroup) {
            const dx = e.clientX - dragStartX;
            const dy = e.clientY - dragStartY;

            seleccionados.forEach(icon => {
                const posInicial = initialPositions.get(icon);
                if (posInicial) {
                    let newX = posInicial.x + dx;
                    let newY = posInicial.y + dy;

                    const anchoActual = icon.offsetWidth || 75;
                    const altoActual = icon.offsetHeight || 85;
                    
                    newX = Math.max(0, Math.min(newX, escenario.clientWidth - anchoActual));
                    newY = Math.max(0, Math.min(newY, escenario.clientHeight - altoActual));

                    icon.style.left = `${newX}px`;
                    icon.style.top = `${newY}px`;
                }
            });

            if (papelera) {
                const papeleraRect = papelera.getBoundingClientRect();
                if (e.clientX > papeleraRect.left && e.clientX < papeleraRect.right &&
                    e.clientY > papeleraRect.top && e.clientY < papeleraRect.bottom) {
                    papelera.classList.add('drag-over');
                } else {
                    papelera.classList.remove('drag-over');
                }
            }
        }
    });

    window.addEventListener('mouseup', (e) => {
        if (isSelecting) {
            isSelecting = false;
            if (selectionBox) selectionBox.style.display = 'none';
        }
        
        if (isDraggingGroup) {
            isDraggingGroup = false;
            finalizarArrastreGrupo(e);
        }
    });

    function iniciarArrastreGrupo(e, itemArrastrado) {
        if (!itemArrastrado.classList.contains('seleccionado')) {
            escenario.querySelectorAll('.objeto-recolectable').forEach(icon => icon.classList.remove('seleccionado'));
            seleccionados.clear();
            itemArrastrado.classList.add('seleccionado');
            seleccionados.add(itemArrastrado);
        }

        if (seleccionados.size === 0) return;

        isDraggingGroup = true;
        dragStartX = e.clientX;
        dragStartY = e.clientY;

        initialPositions.clear();
        seleccionados.forEach(icon => {
            initialPositions.set(icon, {
                x: parseInt(icon.style.left) || 0,
                y: parseInt(icon.style.top) || 0
            });
            icon.style.cursor = 'grabbing';
            icon.style.zIndex = '5';
        });
    }

    function finalizarArrastreGrupo(e) {
        if (!papelera) return;
        const papeleraRect = papelera.getBoundingClientRect();
        papelera.classList.remove('drag-over');
        
        const mouseX = e.clientX;
        const mouseY = e.clientY;

        const depositados = (mouseX > papeleraRect.left && mouseX < papeleraRect.right &&
                           mouseY > papeleraRect.top && mouseY < papeleraRect.bottom);

        seleccionados.forEach(icon => {
            icon.style.cursor = 'grab';
            icon.style.zIndex = '1';

            if (depositados) {
                icon.style.transform = 'scale(0)';
                icon.style.transition = 'transform 0.3s';
                setTimeout(() => icon.remove(), 300);
            }
        });

        if (depositados && seleccionados.size > 0) {
            puntos += seleccionados.size;
            marcadorPuntos.innerText = `Puntos: ${puntos}`;
            verificarMeta(); // <-- Comprueba si cumple la meta del tutor
            seleccionados.clear();
            
            setTimeout(() => {
                if (escenario.querySelectorAll('.objeto-recolectable').length === 0) {
                    generarEscritorio();
                }
            }, 350);
        }
    }

    generarEscritorio();
});