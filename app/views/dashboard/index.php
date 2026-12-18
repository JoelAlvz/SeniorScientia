<link rel="stylesheet" href="<?= base_url('css/accesibilidad.css') ?>">
<link rel="stylesheet" href="<?= base_url('css/global.css') ?>">

<script src="<?= base_url('js/accesibilidad.js') ?>"></script>

<header class="dashboard-header">
    
    <div class="header-izq-bloque">
        <img src="<?= base_url('img/logoDash.png') ?>" alt="Logotipo" class="dashboard-logo">
    </div>
    
    <div class="header-izq-info">
        <h2>Panel de Control</h2>
        <p>Hola, <strong><?= htmlspecialchars($_SESSION['user_nombre']) ?></strong> ¿Qué quieres hacer hoy?</p>
    </div>
    
    <div class="header-der">
        <a href="<?= base_url('logout') ?>" class="btn-salir-top">Cerrar Sesión</a>
    </div>
    
</header>

<?php if (isset($_SESSION['flash_error'])): ?>
    <div class="alert alert-danger">
        <?= $_SESSION['flash_error']; ?>
    </div>
    <?php unset($_SESSION['flash_error']); ?>
<?php endif; ?>

<div class="menu-container">

<?php if ($_SESSION['user_tipo'] === 'alumno'): ?>
    <script>
        setInterval(function() {
            const modalMisTareas = document.getElementById('modal-mis-tareas');
            const modalTareas = document.getElementById('modal-tareas-anteriores');
            const modalMedallas = document.getElementById('modal-medallas-popup');

            const misTareasAbierto = modalMisTareas && window.getComputedStyle(modalMisTareas).display !== 'none';
            const tareasAbierto = modalTareas && window.getComputedStyle(modalTareas).display === 'flex';
            const medallasAbierto = modalMedallas && window.getComputedStyle(modalMedallas).display === 'flex';

            // Solo recargamos si el alumno NO tiene ningún modal abierto
            if (!misTareasAbierto && !tareasAbierto && !medallasAbierto) {
                window.location.reload();
            }
        }, 20000);
    </script>
        <?php 
        $db = Database::connect();
        $id_alumno_sesion = $_SESSION['user_id'];

        $stmtCheck = $db->prepare('SELECT tutor_id FROM vinculaciones WHERE id_alumno = ? LIMIT 1');
        $stmtCheck->execute([$id_alumno_sesion]);
        $vinculacion = $stmtCheck->fetch(PDO::FETCH_ASSOC);

        $stmt = $db->prepare("
            SELECT m.*, u.nombre as nombre_tutor 
            FROM mensajes_tutores m
            JOIN usuarios u ON m.id_tutor = u.id_usuario
            WHERE m.id_alumno = ?
            ORDER BY m.fecha_envio DESC 
            LIMIT 1
        ");
        $stmt->execute([$id_alumno_sesion]);
        $nota_tutor = $stmt->fetch(PDO::FETCH_ASSOC);
        ?>

        <div class="dashboard-alumno-wrapper">

            <!-- 1. NOTA DE ALIENTO (Si existe) -->
        <?php if ($nota_tutor): ?>
            <?php $idNota = $nota_tutor['id_nota'] ?? $nota_tutor['id'] ?? md5(($nota_tutor['fecha_envio'] ?? '') . ($nota_tutor['mensaje'] ?? '')); ?>
            <div class="card-nota-aliento-container" id="nota-aliento-<?= htmlspecialchars($idNota) ?>">
                <button type="button"
                        class="btn-cerrar-nota"
                        aria-label="Cerrar nota de aliento"
                        title="Cerrar nota"
                        onclick="cerrarNotaAliento(this, '<?= htmlspecialchars($idNota) ?>')">
                    ✕
                </button>

                <div class="nota-icono">✉️</div>
                <div class="nota-contenido">
                    <h4>Nota de aliento de tu tutor(a) <strong><?= htmlspecialchars($nota_tutor['nombre_tutor']) ?></strong>:</h4>
                    <p>"<?= htmlspecialchars($nota_tutor['mensaje']) ?>"</p>
                    <small>Recibido el <?= date('d/m/Y', strtotime($nota_tutor['fecha_envio'])) ?> a las <?= date('H:i', strtotime($nota_tutor['fecha_envio'])) ?></small>
                </div>
            </div>
        <?php endif; ?>

            <!-- 2. TARJETAS PRINCIPALES (Mis Clases y Practicar) -->
            <div class="grid-aprendizaje-pro">
                <div class="card alumno-pro">
                    <div>
                        <div class="card-alumno-header">
                            <div class="card-alumno-icono">📚</div>
                            <h3>Mis Clases</h3>
                        </div>
                        <p>Aprende a usar tu ordenador paso a paso con explicaciones dinámicas.</p>
                    </div>
                    <a href="<?= base_url('cursos') ?>" class="btn-grande-premium-pro">EMPEZAR A APRENDER</a>
                </div>

                <div class="card alumno-pro">
                    <div>
                        <div class="card-alumno-header">
                            <div class="card-alumno-icono">🎮</div>
                            <h3>Practicar</h3>
                        </div>
                        <p>Juegos interactivos diseñados para mejorar tu soltura con el ratón y el teclado.</p>
                    </div>
                    <a href="<?= base_url('practica') ?>" class="btn-grande-premium-pro">PRACTICAR AHORA</a>
                </div>
            </div>
            <!-- 3. CONTENEDOR UNIFICADO: TAREAS Y MEDALLAS -->
            <div class="tareas-medallero-contenedor">
                
                <!-- CABECERA: Título a la izquierda y Botón de Medallas a la derecha al mismo nivel -->
                <div class="tareas-medallero-header">
                    <h3>
                        📋 Tareas de mi Tutor
                    </h3>
                    
                </div>

                <!-- CONTENIDO DE TAREAS (Ocupando el 100% del ancho) -->
                <div class="columna-tareas-seccion">
            <?php if ($vinculacion): ?>
                <?php 
                $rutas = [];
                $stmt = $db->prepare('
                    SELECT s.* 
                    FROM secuencias_aprendizaje s 
                    WHERE s.tutor_id = ? 
                    AND (
                        s.es_global = 1
                        OR EXISTS (
                            SELECT 1
                            FROM secuencia_alumnos sa
                            WHERE sa.id_secuencia = s.id_secuencia
                                AND sa.id_alumno = ?
                        )
                    )
                    ORDER BY s.fecha_creacion DESC
                ');
                $stmt->execute([$vinculacion['tutor_id'], $id_alumno_sesion]);
                $rutas = $stmt->fetchAll(PDO::FETCH_ASSOC);
                ?>

                <?php if ($rutas): ?>
                    <?php 
                    $ultima_tarea = $rutas[0];
                    $otras_tareas = array_slice($rutas, 1);
                    ?>

                    <div class="tareas-grid">
                        <div class="tarea-item-card tarea-reciente-card" style="border-left-color: var(--color-exito); margin-bottom: 0; width: 100%;">
                            <div>
                                <?php if ((int)($ultima_tarea['es_global'] ?? 0) === 1): ?>
                                    <span class="badge-tarea-nueva" style="background: var(--color-exito);">TAREA GLOBAL</span>
                                <?php else: ?>
                                    <span class="badge-tarea-exclusiva">⭐ ASIGNADA PARA TI</span>
                                <?php endif; ?>

                                <h4 class="titulo-tarea-destacada"><?= htmlspecialchars($ultima_tarea['titulo']) ?></h4>
                                <small class="info-tarea-destacada">Área: <strong><?= strtoupper($ultima_tarea['categoria']) ?></strong> | Asignada el: <?= date('d/m/Y', strtotime($ultima_tarea['fecha_creacion'])) ?></small>
                            </div>
                            
                            <a href="<?= base_url('practica/ver-secuencia/' . $ultima_tarea['id_secuencia']) ?>" class="btn-empezar-leccion">
                                EMPEZAR LECCIÓN
                            </a>
                        </div>
                    </div>

                           <?php if (!empty($otras_tareas)): ?>
                                <div class="desplegable-tareas-historial btn-historial-trigger" onclick="abrirModalTareas()" style="margin-top: 15px;">
                                    <a class="summary-tareas">📁 Ver todas las tareas (<?= count($rutas) ?>)</a>
                                </div>
                            <?php endif; ?>

                        <?php else: ?>
                            <div class="tareas-completadas-alerta" style="margin-bottom: 0;">
                                <p>🎉 ¡Buen trabajo! No tienes tareas pendientes de tu tutor por ahora.</p>
                                <span>Has completado con éxito todo lo que tenías asignado. ¡Sigue así!</span>
                            </div>
                        <?php endif; ?>

                    <?php else: ?>
                        <!-- Formulario de vinculación si no tiene tutor -->
                        <div class="vinculacion-box"><p>¿Tienes un tutor?</p>
                            <p style="font-size: 0.95rem; margin-bottom: 12px; color: var(--texto-secundario);">Conéctate con el código de tu tutor:</p>
                            
                            <form action="<?= base_url('perfil/vincular') ?>" method="POST" class="form-vinculacion">
                                <input type="number" name="codigo_tutor" placeholder="Ejemplo: 12" required class="input-codigo-tutor">
                                <button type="submit" class="btn-conectar-tutor" style="padding: 10px; font-size: 0.95rem;">CONECTAR</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        <!-- Modal único: Mis Tareas y Progreso -->
        <div id="modal-mis-tareas" class="modal-personalizado-backdrop" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; justify-content: center; align-items: center; z-index: 1000;">
            <div class="modal-personalizado-contenido">
                <?php
                $idAlumnoModal = (int)($_SESSION['user_id'] ?? 0);

                $stmtTareasAlumno = $db->prepare("
                    SELECT DISTINCT
                        s.id_secuencia,
                        s.titulo,
                        s.id_alumno AS id_alumno_asignado,
                        s.fecha_creacion,
                        (SELECT COUNT(*) FROM secuencia_pasos sp WHERE sp.id_secuencia = s.id_secuencia) AS total_pasos,
                        pp.ultimo_paso_completado,
                        pp.completada AS completada_progreso,
                        CASE WHEN la.id_actividad IS NOT NULL THEN 1 ELSE 0 END AS tiene_logro
                    FROM secuencias_aprendizaje s
                    LEFT JOIN secuencia_alumnos sa
                        ON sa.id_secuencia = s.id_secuencia AND sa.id_alumno = :id_alumno_sa
                    LEFT JOIN progreso_pasos pp
                        ON pp.id_actividad = s.id_secuencia AND pp.id_usuario = :id_alumno_pp
                    LEFT JOIN logros_alumnos la
                        ON la.id_actividad = s.id_secuencia AND la.id_usuario = :id_alumno_la
                    WHERE s.es_global = 1
                    OR s.id_alumno = :id_alumno_dir
                    OR sa.id_alumno IS NOT NULL
                    ORDER BY s.fecha_creacion DESC, s.id_secuencia DESC
                ");
                $stmtTareasAlumno->execute([
                    ':id_alumno_sa'  => $idAlumnoModal,
                    ':id_alumno_pp'  => $idAlumnoModal,
                    ':id_alumno_la'  => $idAlumnoModal,
                    ':id_alumno_dir' => $idAlumnoModal,
                ]);
                $tareasAlumno = $stmtTareasAlumno->fetchAll(PDO::FETCH_ASSOC);

                $totalTareas = count($tareasAlumno);
                $totalCompletadas = 0;
                foreach ($tareasAlumno as $t) {
                    if ((int)($t['completada_progreso'] ?? 0) === 1 || (int)($t['tiene_logro'] ?? 0) === 1) {
                        $totalCompletadas++;
                    }
                }
                $porcentajeGlobal = $totalTareas > 0 ? (int)round(($totalCompletadas / $totalTareas) * 100) : 0;
                ?>

                <!-- Bloque superior fijo: título, botón cerrar y resumen global -->
                <div class="modal-top-fijo">
                    <div class="modal-header-historial">
                        <h3 class="modal-titulo-historial">📋 Mis Tareas</h3>
                        <button type="button" onclick="cerrarModalMisTareas()" class="btn-cerrar-modal-tareas" aria-label="Cerrar">&times;</button>
                    </div>

                    <?php if ($totalTareas > 0): ?>
                        <div class="resumen-progreso-tareas">
                            <div class="resumen-progreso-cabecera">
                                <span>Completadas: <strong><?= $totalCompletadas ?> de <?= $totalTareas ?></strong></span>
                                <span class="resumen-progreso-porcentaje"><?= $porcentajeGlobal ?>%</span>
                            </div>
                            <div class="resumen-barra-global" aria-hidden="true">
                                <div class="resumen-barra-global-fill" style="width: <?= $porcentajeGlobal ?>%;"></div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Solo esta zona hace scroll -->
                <div class="cuerpo-tareas-historial">
                    <?php if ($totalTareas > 0): ?>
                        <div class="lista-progreso-tareas">
                            <?php foreach ($tareasAlumno as $tarea):
                                $idSec = (int)$tarea['id_secuencia'];
                                $totalPasos = max(0, (int)$tarea['total_pasos']);
                                $tieneRegistroProgreso = ($tarea['ultimo_paso_completado'] !== null || $tarea['completada_progreso'] !== null);
                                $ultimoPaso = max(0, (int)($tarea['ultimo_paso_completado'] ?? 0));
                                $estaCompleta = ((int)($tarea['completada_progreso'] ?? 0) === 1) || ((int)($tarea['tiene_logro'] ?? 0) === 1);

                                if ($estaCompleta) {
                                    $estado = 'completada';
                                    $pasoDestino = 1;
                                    $porcentaje = 100;
                                    $textoEstado = 'Completada';
                                    $textoDetalle = $totalPasos > 0 ? "{$totalPasos}/{$totalPasos} pasos" : 'Finalizada';
                                    $textoBoton = 'REPASAR';
                                } elseif ($tieneRegistroProgreso) {
                                    $estado = 'en_progreso';
                                    $pasoActualVisible = $totalPasos > 0 ? min($totalPasos, max(1, $ultimoPaso + 1)) : 1;
                                    $pasoDestino = $pasoActualVisible;
                                    $porcentaje = $totalPasos > 0 ? min(100, (int)round(($ultimoPaso / $totalPasos) * 100)) : 0;
                                    $textoEstado = 'En progreso';
                                    $textoDetalle = $totalPasos > 0
                                        ? "Te quedaste en el paso {$pasoActualVisible} de {$totalPasos}"
                                        : 'Empezada';
                                    $textoBoton = 'CONTINUAR';
                                } else {
                                    $estado = 'sin_empezar';
                                    $pasoDestino = 1;
                                    $porcentaje = 0;
                                    $textoEstado = 'Sin empezar';
                                    $textoDetalle = $totalPasos > 0 ? "0 de {$totalPasos} pasos" : 'Sin empezar';
                                    $textoBoton = 'EMPEZAR';
                                }
                            ?>
                                <div class="tarea-item-card item-historial-card card-estado-<?= $estado ?>">
                                    <div class="progreso-tarea-info">
                                        <div class="progreso-tarea-cabecera">
                                            <?php if ($estado === 'completada'): ?>
                                                <span class="icono-estado-tarea estado-completada" aria-hidden="true">✓</span>
                                            <?php elseif ($estado === 'en_progreso'): ?>
                                                <span class="icono-estado-tarea estado-en-progreso" aria-hidden="true">▶</span>
                                            <?php else: ?>
                                                <span class="icono-estado-tarea estado-sin-empezar" aria-hidden="true">○</span>
                                            <?php endif; ?>

                                            <h4 class="titulo-tarea-historial"><?= htmlspecialchars($tarea['titulo']) ?></h4>

                                        </div>

                                        <div class="progreso-tarea-meta">
                                            <span class="badge-estado-tarea badge-<?= $estado ?>"><?= $textoEstado ?></span>
                                            <small class="detalle-paso-tarea"><?= htmlspecialchars($textoDetalle) ?></small>
                                            <small class="fecha-tarea-historial">· Creado el: <?= date('d/m/Y', strtotime($tarea['fecha_creacion'])) ?></small>
                                        </div>

                                        <?php if ($totalPasos > 0): ?>
                                            <div class="barra-progreso-track" aria-hidden="true">
                                                <div class="barra-progreso-fill fill-<?= $estado ?>" style="width: <?= $porcentaje ?>%;"></div>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <a href="<?= base_url('practica/ver-secuencia/' . $idSec . '?paso=' . $pasoDestino) ?>"
                                    class="btn-empezar-leccion btn-empezar-historial btn-estado-<?= $estado ?>">
                                        <?= $textoBoton ?>
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="medallas-vacio">
                            <p class="medallas-vacio-texto">Todavía no tienes tareas asignadas.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <!-- Botón flotante y Ventana de Accesibilidad -->
        <button id="btn-accesibilidad" class="btn-flotante-accesibilidad">👁️</button>
        <div id="menu-accesibilidad" class="panel-flotante-opciones">
            <h4>Opciones de Vista</h4>
            <p class="panel-seccion-titulo">Tamaño del texto:</p>
            <div class="flex-botones-texto">
                <button onclick="cambiarTexto('normal')" class="btn-control-size-a">A</button>
                <button onclick="cambiarTexto('grande')" class="btn-control-size-a-plus">A+</button>
                <button onclick="cambiarTexto('gigante')" class="btn-control-size-a-plus-plus">A++</button>
            </div>
            <p class="panel-seccion-titulo">Ayuda para el ratón:</p>
            <button id="btn-cursor" onclick="alternarCursorEspecial()" class="btn-panel-cursor">🎯 Resaltar Ratón</button>
            <p class="panel-seccion-titulo">Asistencia por voz:</p>
            <button id="btn-voz" onclick="alternarVozAsistida()" class="btn-panel-voz">🔊 Activar Voz</button>
        </div>


    <?php elseif ($_SESSION['user_tipo'] === 'tutor'): ?>
        
        <div class="dashboard-tutor-wrapper">
            
            <div class="tutor-centro-pantalla">
                <div class="grid-aprendizaje">
                    <div class="card alumno">
                        <div>
                            <h3>Gestión de Alumnos</h3>
                            <p>Mira cómo van tus alumnos y ayúdales.</p>
                        </div>
                        <a href="<?= base_url('admin/alumnos') ?>" class="btn-grande-premium">VER MIS ALUMNOS</a>
                    </div>

                    <div class="card alumno">
                        <div>
                            <h3>Crear Contenido</h3>
                            <p>Diseña lecciones personalizadas con explicaciones y juegos.</p>
                        </div>
                        <a href="<?= base_url('practica/crear-secuencia') ?>" class="btn-grande-premium">CREAR LECCIÓN POR PASOS</a>
                    </div>

                    <div class="card alumno">
                        <div>
                            <h3>Mis Lecciones</h3>
                            <p>Revisa tus lecciones creadas y cambia quién puede verlas.</p>
                        </div>
                        <a href="<?= base_url('practica/mis-secuencias') ?>" class="btn-grande-premium">VER MIS SECUENCIAS</a>
                    </div>
                </div>
            </div>

            <div class="tutor-alumnos-box-container">
                <div class="tutor-alumnos-box">
                    <h3>Mis Alumnos Conectados:</h3>
                    <p>Tu código para que los alumnos te agreguen es: <strong class="tutor-codigo-resaltado"><?= $_SESSION['user_id'] ?></strong></p>
                    
                    <?php 
                    $db = Database::connect();
                    $stmtMisAlumnos = $db->prepare("
                        SELECT u.id_usuario, u.nombre 
                        FROM vinculaciones v
                        JOIN usuarios u ON v.id_alumno = u.id_usuario
                        WHERE v.tutor_id = ?
                        ORDER BY u.nombre ASC
                    ");
                    $stmtMisAlumnos->execute([$_SESSION['user_id']]);
                    $misAlumnosActivos = $stmtMisAlumnos->fetchAll(PDO::FETCH_ASSOC);
                    ?>

                    <?php if (!empty($misAlumnosActivos)): ?>
                        <div class="tutor-controles-lista">
                            <div class="buscador-wrapper">
                                <input type="text" id="buscar-alumno-input" placeholder="🔍 Buscar alumno por nombre..." oninput="filtrarYRenderizarAlumnos()">
                            </div>
                            <div class="botones-orden-wrapper">
                                <button type="button" class="btn-orden-filtro" onclick="cambiarOrdenAlumnos('AZ')">A-Z</button>
                                <button type="button" class="btn-orden-filtro" onclick="cambiarOrdenAlumnos('ZA')">Z-A</button>
                            </div>
                        </div>

                        <ul class="lista-alumnos-tutor" id="lista-dinamica-alumnos"></ul>
                        <div class="paginacion-wrapper" id="paginacion-alumnos-nav"></div>
                    <?php else: ?>
                        <p class="texto-vacio-alumnos">Todavía no tienes alumnos conectados. Dales tu código para empezar.</p>
                    <?php endif; ?>
                </div>
            </div>

        </div> 

        <script>
            const arrayAlumnosInicial = <?= json_encode($misAlumnosActivos) ?>;
            const baseUrlProgresos = "<?= base_url('tutor/alumno/') ?>";
        </script>

    <?php elseif ($_SESSION['user_tipo'] === 'admin'): ?>
        <div class="card admin">
            <h3>Administración Total</h3>
            <a href="<?= base_url('admin') ?>" class="btn-grande-premium">PANEL DE CONTROL</a>
        </div>
    <?php endif; ?>

</div>
<script src="<?= base_url('js/vistas/dashboard.js') ?>"></script>