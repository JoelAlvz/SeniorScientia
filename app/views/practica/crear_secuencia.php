<link rel="stylesheet" href="<?= base_url('css/global.css') ?>">
<link rel="stylesheet" href="<?= base_url('css/crear_secuencia.css') ?>">

<div class="secuencia-container">
    <div class="secuencia-cabecera-flex">
        <div class="secuencia-titulos">
            <h2>Diseñar Secuencia de Aprendizaje </h2>
            <p>Construye un camino a la medida de tus alumnos combinando las piezas como quieras.</p>
        </div>
        <a href="<?= base_url('dashboard') ?>" class="btn-volver-panel">Volver al Panel</a>
    </div>

    <form action="<?= base_url('practica/guardar-secuencia') ?>" method="POST" enctype="multipart/form-data">
        
        <div class="card-cabecera-secuencia">
            <div class="campo-grupo">
                <label class="label-bold">Título de la Actividad:</label>
                <input type="text" name="titulo" required placeholder="Ej: Curso rápido de manejo del Ratón" maxlength="50" class="input-titulo-secuencia">
            </div>

            <div class="columnas-seleccion-secuencia">
                <div class="campo-grupo">
                    <label class="label-bold">Visibilidad y asignación:</label>

                    <select name="modo_asignacion" id="modo_asignacion" class="select-secuencia" onchange="actualizarSelectorAlumnos()">
                        <option value="seleccion">👥 Elegir alumnos concretos (uno o varios)</option>
                        <option value="global">🌍 Global (todos mis alumnos)</option>
                        <option value="ninguno">📥 Dejar sin asignar (guardar para después)</option>
                    </select>

                    <div id="bloque-alumnos-checkbox" style="margin-top: 10px; max-height: 160px; overflow-y: auto; border: 1px solid #cbd5e1; border-radius: 10px; padding: 10px; background: #fff;">
                        <?php if (!empty($misAlumnos)): ?>
                            <?php foreach ($misAlumnos as $al): ?>
                                <label style="display:flex; align-items:center; gap:8px; padding:5px 4px; cursor:pointer;">
                                    <input type="checkbox" name="alumnos_ids[]" value="<?= (int)$al['id_usuario'] ?>" class="chk-alumno-asignacion">
                                    <span><?= htmlspecialchars($al['nombre']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <small style="color:#64748b;">No tienes alumnos vinculados todavía.</small>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="campo-grupo">
                    <label class="label-bold">Área de competencia:</label>
                    <select name="categoria" class="select-secuencia">
                        <option value="raton">🖱️ Destreza con el Ratón</option>
                        <option value="teclado">⌨️ Mecanografía y Teclado</option>
                        <option value="internet">🌐 Navegación General</option>
                    </select>
                </div>
            </div>
        </div>

        <div id="contenedor-pasos"></div>

        <div class="grid-botones-creadores">
            <button type="button" onclick="agregarPaso('texto')" class="btn-crear-paso btn-crear-texto">
                ➕ Añadir Explicación Escrita
            </button>
            <button type="button" onclick="agregarPaso('multimedia')" class="btn-crear-paso btn-crear-multimedia">
                ➕ Añadir Vídeo o Imagen
            </button>
            <button type="button" onclick="agregarPaso('juego')" class="btn-crear-paso btn-crear-juego">
                ➕ Añadir Juego Práctico
            </button>
        </div>

        <button type="submit" class="btn-guardar-secuencia">
            💾 GUARDAR Y ENVIAR RUTA COMPLETA
        </button>
    </form>
</div>
<script>
    const juegosDisponibles = <?= json_encode($juegosDisponibles) ?>;
</script>

<script src="<?= base_url('js/vistas/crear_secuencia.js') ?>"></script>