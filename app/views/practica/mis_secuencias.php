<link rel="stylesheet" href="<?= base_url('css/global.css') ?>">

<div class="secuencia-container" style="max-width: 960px; margin: 30px auto; padding: 20px;">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:15px; flex-wrap:wrap; margin-bottom:20px;">
        <div>
            <h2>Mis Lecciones Creadas</h2>
            <p>Consulta tus secuencias guardadas y cambia en cualquier momento quién puede verlas.</p>
        </div>
        <div class="acciones-cabecera-secuencias">
            <a href="<?= base_url('practica/crear-secuencia') ?>" class="btn-grande-premium btn-accion-cabecera">+ Nueva Lección</a>
            <a href="<?= base_url('dashboard') ?>" class="btn-volver-panel">Volver al Panel</a>
        </div>
    </div>

    <?php if (!empty($_GET['actualizado'])): ?>
        <div style="padding:12px 16px; border-radius:10px; background:#dcfce7; color:#166534; margin-bottom:20px; font-weight:600;">
            ✅ Visibilidad de la lección actualizada correctamente.
        </div>
    <?php endif; ?>

    <?php if (empty($secuencias)): ?>
        <div style="padding:24px; border-radius:12px; background:#fff; border:1px solid #cbd5e1; text-align:center;">
            <p>Aún no has creado ninguna lección personalizada.</p>
        </div>
    <?php else: ?>
        <div style="display:flex; flex-direction:column; gap:18px;">
            <?php foreach ($secuencias as $seq): ?>
                <?php
                $idSeq = (int)$seq['id_secuencia'];
                $esGlobal = (int)($seq['es_global'] ?? 0) === 1;
                $asignados = $asignacionesPorSecuencia[$idSeq] ?? [];
                $modoActual = $esGlobal ? 'global' : (!empty($asignados) ? 'seleccion' : 'ninguno');
                ?>
                <div style="background:#fff; border:1px solid #cbd5e1; border-radius:14px; padding:20px; box-shadow:0 2px 8px rgba(0,0,0,0.04);">
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px; flex-wrap:wrap; margin-bottom:14px;">
                        <div>
                            <h3 style="margin:0 0 6px 0;"><?= htmlspecialchars($seq['titulo']) ?></h3>
                            <small style="color:#475569;">
                                Área: <strong><?= strtoupper(htmlspecialchars($seq['categoria'])) ?></strong> |
                                Pasos: <strong><?= (int)$seq['total_pasos'] ?></strong> |
                                Creada: <?= date('d/m/Y H:i', strtotime($seq['fecha_creacion'])) ?>
                            </small>
                        </div>
                        <div>
                            <?php if ($modoActual === 'global'): ?>
                                <span style="background:#dcfce7; color:#166534; padding:6px 12px; border-radius:999px; font-weight:700; font-size:0.85rem;">🌍 Global</span>
                            <?php elseif ($modoActual === 'seleccion'): ?>
                                <span style="background:#e0f2fe; color:#075985; padding:6px 12px; border-radius:999px; font-weight:700; font-size:0.85rem;">👥 <?= count($asignados) ?> alumno(s)</span>
                            <?php else: ?>
                                <span style="background:#f1f5f9; color:#475569; padding:6px 12px; border-radius:999px; font-weight:700; font-size:0.85rem;">📥 Sin asignar</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <form action="<?= base_url('practica/actualizar-visibilidad') ?>" method="POST" style="border-top:1px solid #e2e8f0; padding-top:14px;">
                        <input type="hidden" name="id_secuencia" value="<?= $idSeq ?>">

                        <div style="display:flex; gap:12px; align-items:center; flex-wrap:wrap; margin-bottom:12px;">
                            <label style="font-weight:600;">Cambiar visibilidad a:</label>
                            <select name="modo_asignacion" id="modo_seq_<?= $idSeq ?>" onchange="toggleAlumnosSeq(<?= $idSeq ?>)" style="padding:8px 12px; border-radius:8px; border:1px solid #cbd5e1;">
                                <option value="seleccion" <?= $modoActual === 'seleccion' ? 'selected' : '' ?>>👥 Alumnos concretos</option>
                                <option value="global" <?= $modoActual === 'global' ? 'selected' : '' ?>>🌍 Global (todos mis alumnos)</option>
                                <option value="ninguno" <?= $modoActual === 'ninguno' ? 'selected' : '' ?>>📥 Sin asignar (guardar para después)</option>
                            </select>
                            <button type="submit" style="padding:8px 16px; border:none; border-radius:8px; background:#28a745; color:#fff; font-weight:600; cursor:pointer;">
                                Guardar cambios
                            </button>
                        </div>

                        <div id="box_alumnos_<?= $idSeq ?>" style="display:<?= $modoActual === 'seleccion' ? 'flex' : 'none' ?>; gap:12px; flex-wrap:wrap; background:#f8fafc; padding:12px; border-radius:10px; border:1px solid #e2e8f0;">
                            <?php if (!empty($misAlumnos)): ?>
                                <?php foreach ($misAlumnos as $al): ?>
                                    <?php $checked = in_array((int)$al['id_usuario'], $asignados, true) ? 'checked' : ''; ?>
                                    <label style="display:flex; align-items:center; gap:6px; background:#fff; padding:6px 10px; border-radius:8px; border:1px solid #cbd5e1; cursor:pointer;">
                                        <input type="checkbox" name="alumnos_ids[]" value="<?= (int)$al['id_usuario'] ?>" <?= $checked ?>>
                                        <span><?= htmlspecialchars($al['nombre']) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <small style="color:#64748b;">No tienes alumnos vinculados.</small>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
function toggleAlumnosSeq(idSeq) {
    const select = document.getElementById('modo_seq_' + idSeq);
    const box = document.getElementById('box_alumnos_' + idSeq);
    if (!select || !box) return;
    box.style.display = (select.value === 'seleccion') ? 'flex' : 'none';
}
</script>