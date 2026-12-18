document.addEventListener("DOMContentLoaded", function() {
    const urlParams = new URLSearchParams(window.location.search);
    // Cambia 10 por el id_juego real que te haya dado MySQL al insertar en `juegos`
    const idJuegoReal = urlParams.get('id_juego') || 10;
    const base_url_php = document.body.getAttribute('data-base-url') || '';

    const metaValor = parseInt(urlParams.get('meta')) || 0;

    const contenedorLetras = document.getElementById("contenedor-letras");
    const cajaPantalla = document.getElementById("caja-pantalla-frase");
    const ayudaTecla = document.getElementById("ayuda-tecla");
    const marcador = document.getElementById("marcador-frases");

    const btnTerminar = document.getElementById('btn-terminar-frases');
    const enlaceVolver = document.getElementById('enlace-volver-menu');
    const modal = document.getElementById('modal-confirmar-salida');
    const btnModalCancelar = document.getElementById('btn-modal-cancelar');
    const btnModalSalir = document.getElementById('btn-modal-salir-sin-guardar');

    const bancoFrasesTildes = [
        "ME GUSTA EL CAFÉ",
        "EL ORDENADOR ES FÁCIL",
        "VIVA LA MÚSICA",
        "LLAMA POR TELÉFONO",
        "UN DÍA FELIZ",
        "EL CANTO DEL PÁJARO",
        "MI MAMÁ ME MIMA",
        "EL ÁRBOL VERDE",
        "UN RATÓN RÁPIDO",
        "ESCRIBO CON ÁNIMO",
        "EL CAMIÓN ROJO",
        "MÁS PRÁCTICA CADA DÍA",
        "LA LÁMPARA ENCENDIDA",
        "EL LEÓN VALIENTE",
        "TÚ PUEDES LOGRARLO",
        "EL SÁBADO PASEAMOS",
        "MÚSICA Y ALEGRÍA",
        "UN BUEN SOFÁ"
    ];

    const vocalesConTilde = {
        "Á": "A con tilde (Á)",
        "É": "E con tilde (É)",
        "Í": "I con tilde (Í)",
        "Ó": "O con tilde (Ó)",
        "Ú": "U con tilde (Ú)"
    };

    let fraseActual = "";
    let indiceActual = 0;
    let frasesCompletadas = 0;
    let metaAlcanzada = false;

    function cargarNuevaFrase() {
        contenedorLetras.innerHTML = "";

        fraseActual = bancoFrasesTildes[Math.floor(Math.random() * bancoFrasesTildes.length)];
        indiceActual = 0;

        for (let i = 0; i < fraseActual.length; i++) {
            const span = document.createElement("span");
            span.classList.add("letra-frase");

            if (fraseActual[i] === " ") {
                span.innerHTML = "&nbsp;";
                span.style.borderBottomColor = "transparent";
                span.style.backgroundColor = "transparent";
            } else {
                span.innerText = fraseActual[i];
                if (vocalesConTilde[fraseActual[i]]) {
                    span.classList.add("letra-tilde");
                }
            }
            contenedorLetras.appendChild(span);
        }

        actualizarAyudaMecanografia();
    }

    function actualizarAyudaMecanografia() {
        const spans = contenedorLetras.getElementsByClassName("letra-frase");

        for (let s of spans) {
            s.classList.remove("letra-actual");
        }

        if (indiceActual < fraseActual.length && ayudaTecla) {
            spans[indiceActual].classList.add("letra-actual");
            const siguienteChar = fraseActual[indiceActual];

            if (siguienteChar === " ") {
                ayudaTecla.innerText = "Siguiente tecla: [ BARRA ESPACIADORA ] (la tecla grande)";
            } else if (vocalesConTilde[siguienteChar]) {
                ayudaTecla.innerText = "Siguiente tecla: [ " + siguienteChar + " ] — ¡Lleva tilde! (" + vocalesConTilde[siguienteChar] + ")";
            } else {
                ayudaTecla.innerText = "Siguiente tecla: [ " + siguienteChar + " ]";
            }
        }
    }

    window.addEventListener("keydown", function(evento) {
        if (modal && modal.style.display === 'flex') return;

        let teclaPulsada = evento.key.toUpperCase();

        if (evento.key === " ") {
            evento.preventDefault();
            teclaPulsada = " ";
        }

        if (indiceActual >= fraseActual.length) return;

        const caracterEsperado = fraseActual[indiceActual];

        if (teclaPulsada === caracterEsperado) {
            const spans = contenedorLetras.getElementsByClassName("letra-frase");
            spans[indiceActual].classList.add("letra-acertada");
            indiceActual++;

            if (indiceActual < fraseActual.length) {
                actualizarAyudaMecanografia();
            } else {
                frasesCompletadas++;
                if (marcador) marcador.innerText = "Frases completadas: " + frasesCompletadas;

                if (metaValor > 0 && !metaAlcanzada) {
                    if (frasesCompletadas >= metaValor) {
                        metaAlcanzada = true;
                        if (ayudaTecla) ayudaTecla.innerText = "¡Fabuloso! Objetivo alcanzado.";
                        if (window.parent && window.parent !== window) {
                            window.parent.postMessage("juego_completado", "*");
                        }
                        return;
                    }
                }

                setTimeout(cargarNuevaFrase, 600);
            }
        } else {
            if (evento.key !== "Shift" && evento.key !== "Control" && evento.key !== "Alt" && evento.key !== "Dead") {
                cajaPantalla.classList.add("animacion-error");
                setTimeout(() => {
                    cajaPantalla.classList.remove("animacion-error");
                }, 400);
            }
        }
    });

    setInterval(() => {
        if (modal && modal.style.display !== 'flex') {
            window.focus();
        }
    }, 1000);

    cargarNuevaFrase();

    function procesarGuardadoFinal() {
        if (frasesCompletadas === 0) {
            window.location.href = base_url_php + 'practica';
            return;
        }

        if (btnTerminar) {
            btnTerminar.innerText = "Guardando partida...";
            btnTerminar.disabled = true;
        }

        const datosAEnviar = new URLSearchParams();
        datosAEnviar.append('id_juego', idJuegoReal);
        datosAEnviar.append('puntos', frasesCompletadas);

        fetch(base_url_php + 'practica/guardarPuntuacion', {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: datosAEnviar.toString()
        })
        .then(res => res.json())
        .then(data => {
            if (data.nuevo_record === true) {
                window.location.href = base_url_php + 'practica?juego=' + idJuegoReal + '&record=1';
            } else {
                window.location.href = base_url_php + 'practica?juego=' + idJuegoReal;
            }
        })
        .catch(err => {
            console.error("Error en la petición de guardado:", err);
            window.location.href = base_url_php + 'practica';
        });
    }

    if (btnTerminar) {
        btnTerminar.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            procesarGuardadoFinal();
        });
    }

    if (enlaceVolver) {
        enlaceVolver.addEventListener('click', function(event) {
            event.preventDefault();
            event.stopPropagation();

            if (frasesCompletadas === 0) {
                window.location.href = base_url_php + 'dashboard';
                return;
            }

            if (modal) modal.style.display = 'flex';
        });
    }

    if (btnModalCancelar && modal) {
        btnModalCancelar.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            modal.style.display = 'none';
        });
    }

    if (btnModalSalir) {
        btnModalSalir.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            window.location.href = base_url_php + 'dashboard';
        });
    }

    if (window.self !== window.top) {
        document.addEventListener('mousemove', function() {
            window.parent.postMessage('raton-dentro-del-juego', '*');
        });

        document.addEventListener('mouseleave', function() {
            window.parent.postMessage('raton-salio-del-juego', '*');
        });
    }
});