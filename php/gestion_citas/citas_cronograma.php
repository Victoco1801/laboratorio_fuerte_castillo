<?php
require_once 'includes/auth.php';
require_once 'includes/database.php';

function mostrarCronograma($conexion) {
    // 1. Filtros
    $tipo_filtro = isset($_GET['tipo_f']) ? $_GET['tipo_f'] : 'dia';
    $fecha_inicio = isset($_GET['start']) ? $_GET['start'] : date('Y-m-d');
    $fecha_fin = ($tipo_filtro == 'dia') ? $fecha_inicio : (isset($_GET['end']) ? $_GET['end'] : date('Y-m-d'));

    // 2. Consulta de Citas (Agregamos c.fecha al ORDER BY)
    $sql_citas = "SELECT c.*, p.cedula, p.tipo_persona AS paciente_tipo_persona, p.nombre as p_nom, p.apellido as p_ape,
                  GROUP_CONCAT(e.nombre SEPARATOR ', ') AS lista_examenes
                  FROM citas c
                  INNER JOIN pacientes p ON c.paciente_id = p.id
                  LEFT JOIN citas_examenes ce ON ce.cita_id = c.id
                  LEFT JOIN examenes e ON e.id = ce.examen_id
                  WHERE c.fecha BETWEEN ? AND ?
                  GROUP BY c.id
                  ORDER BY c.fecha ASC, c.hora ASC";
    
    $stmt = $conexion->prepare($sql_citas);
    $stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
    $stmt->execute();
    $res_citas = $stmt->get_result();

    $resumen_conteo = []; 
    ?>

    <div class="users-container">
        <div class="page-header" style="position: relative; justify-content: center;">
            <a href="?page=dashboard&section=citas" class="btn btn-secondary" style="position: absolute; left: 0; top: 50%; transform: translateY(-50%);">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
            <h2 style="margin: 0 auto; text-align: center;"><i class="fas fa-calendar-check"></i> Cronograma y Carga de Trabajo</h2>
        </div>

        <div class="search-container" style="margin: 0 auto 25px auto; padding: 25px; background: #fff; border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 2px 10px rgba(0,0,0,0.02); display: flex; justify-content: center; align-items: center; max-width: 100%;">
            <form method="GET" class="search-form" style="margin: 0 auto; display: block; width: fit-content;">
                <input type="hidden" name="page" value="dashboard">
                <input type="hidden" name="section" value="citas">
                <input type="hidden" name="action" value="cronograma">
                
                <div style="display: flex; flex-wrap: wrap; gap: 30px; align-items: center; justify-content: center; width: 100%;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <input type="radio" name="tipo_f" value="dia" id="f_dia" <?= $tipo_filtro == 'dia' ? 'checked' : '' ?> onchange="this.form.submit()" style="cursor: pointer; width: 18px; height: 18px;">
                        <label for="f_dia" style="margin: 0; cursor: pointer; white-space: nowrap;"><strong>Día:</strong></label>
                        <input type="date" name="start" value="<?= $fecha_inicio ?>" class="search-input" style="width: 180px; margin: 0;" onchange="this.form.submit()">
                    </div>

                    <div style="display: flex; align-items: center; gap: 10px;">
                        <input type="radio" name="tipo_f" value="rango" id="f_rango" <?= $tipo_filtro == 'rango' ? 'checked' : '' ?> onchange="this.form.submit()" style="cursor: pointer; width: 18px; height: 18px;">
                        <label for="f_rango" style="margin: 0; cursor: pointer; white-space: nowrap;"><strong>Rango:</strong></label>
                        <input type="date" name="start_r" value="<?= $fecha_inicio ?>" class="search-input" style="width: 150px; margin: 0;" <?= $tipo_filtro != 'rango' ? 'disabled' : '' ?>>
                        <input type="date" name="end" value="<?= $fecha_fin ?>" class="search-input" style="width: 150px; margin: 0;" <?= $tipo_filtro != 'rango' ? 'disabled' : '' ?>>
                        <button type="submit" class="btn btn-primary" style="margin-left: 5px; height: 40px; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="users-table">
                <thead>
                    <tr>
                        <th><?= ($tipo_filtro == 'rango') ? 'Fecha y Hora' : 'Hora' ?></th>
                        <th>Paciente</th>
                        <th>Exámenes Programados</th>
                        <th>Estado</th>
                        <th style="text-align: center;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($res_citas->num_rows > 0): ?>
                        <?php while ($c = $res_citas->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <?php if ($tipo_filtro == 'rango'): ?>
                                        <div style="font-size: 0.8rem; color: #718096; margin-bottom: 2px;">
                                            <i class="far fa-calendar-alt"></i> <?= date('d/m/Y', strtotime($c['fecha'])) ?>
                                        </div>
                                    <?php endif; ?>
                                    <strong style="color: #3498db; font-size: 1rem;">
                                        <i class="far fa-clock"></i> <?= date('h:i A', strtotime($c['hora'])) ?>
                                    </strong>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars(formatCedulaPrefix($c['paciente_tipo_persona'] ?? '', $c['cedula'] ?? '')) ?></strong><br>
                                    <?= htmlspecialchars($c['p_nom'] . " " . $c['p_ape']) ?>
                                </td>
                                <td>
                                    <div style="display: flex; flex-wrap: wrap; gap: 4px;">
                                        <?php 
                                        if ($c['lista_examenes']) {
                                            $exs = explode(', ', $c['lista_examenes']);
                                            foreach($exs as $e) {
                                                echo '<span style="background:#edf2f7; color:#2d3748; padding:2px 8px; border-radius:4px; font-size:0.75rem; border:1px solid #cbd5e0;">'.$e.'</span>';
                                                $resumen_conteo[$e] = ($resumen_conteo[$e] ?? 0) + 1;
                                            }
                                        } else {
                                            echo '<span style="color: #a0aec0; font-style: italic;">Sin exámenes</span>';
                                        }
                                        ?>
                                    </div>
                                </td>
                                <td>
                                    <?php 
                                        $badge_class = ($c['estado'] == 'asistio') ? 'role_tecnico' : 'role_administrador';
                                        echo "<span class='role_badge $badge_class'>" . ucfirst($c['estado']) . "</span>";
                                    ?>
                                </td>
                                <td class="actions" style="text-align: center;">
                                    <a href="?page=dashboard&section=citas&action=view&id=<?= $c['id'] ?>" class="btn-action btn-view" title="Ver"><i class="fas fa-eye"></i></a>
                                    <a href="?page=dashboard&section=citas&action=edit&id=<?= $c['id'] ?>" class="btn-action btn-edit" title="Editar"><i class="fas fa-edit"></i></a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="no-data">No hay citas para mostrar.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if (!empty($resumen_conteo)): ?>
            <div style="margin-top: 40px; padding: 25px; background: #f8fafc; border-radius: 12px; border: 1px solid #e2e8f0;">
                <h3 style="color: #2d3748; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-microscope" style="color: #3498db;"></i> Resumen de Carga de Trabajo
                </h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 15px;">
                    <?php foreach ($resumen_conteo as $nombre => $total): ?>
                        <div style="background: white; border-left: 4px solid #3498db; padding: 15px; border-radius: 6px; box-shadow: 0 2px 4px rgba(0,0,0,0.04); display: flex; justify-content: space-between; align-items: center;">
                            <span style="font-size: 0.9rem; font-weight: 700; color: #4a5568;"><?= htmlspecialchars($nombre) ?></span>
                            <span style="font-size: 1.2rem; font-weight: 800; color: #3498db;"><?= $total ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <?php
}