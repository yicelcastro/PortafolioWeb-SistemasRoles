<?php
require_once "middleware.php";

// Middleware: bloquea con HTTP 403 si no es administrador
$adminActual = requerirAdministrador($pdo);
$id_sesion   = intval($adminActual['id']);

$mensaje = "";
$tipo_alerta = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' and isset($_POST['accion'])) {
    $accion = $_POST['accion'];

    if ($accion === 'crear') {
        $nuevo_nombre = trim($_POST['nombre'] ?? '');
        $nuevo_user   = trim($_POST['usuario'] ?? '');
        $nuevo_pass   = trim($_POST['password'] ?? '');
        $nuevo_rol    = intval($_POST['id_rol'] ?? 2);

        if ($nuevo_nombre !== '' and $nuevo_user !== '' and $nuevo_pass !== '') {
            $stmtDup = $pdo->prepare("SELECT id FROM usuarios WHERE usuario = :u");
            $stmtDup->execute([':u' => $nuevo_user]);
            if ($stmtDup->fetch()) {
                $mensaje = "El nombre de usuario '$nuevo_user' ya existe.";
                $tipo_alerta = "error";
            } else {
                $hash = password_hash($nuevo_pass, PASSWORD_BCRYPT);
                $stmtIns = $pdo->prepare("INSERT INTO usuarios (nombre, usuario, password, id_rol, activo) VALUES (:n, :u, :p, :r, 1)");
                $stmtIns->execute([
                    ':n' => $nuevo_nombre,
                    ':u' => $nuevo_user,
                    ':p' => $hash,
                    ':r' => $nuevo_rol
                ]);
                $mensaje = "Usuario '$nuevo_user' creado con contraseña cifrada.";
                $tipo_alerta = "exito";
            }
        } else {
            $mensaje = "Completa todos los campos para crear el usuario.";
            $tipo_alerta = "error";
        }
    } elseif ($accion === 'editar' and isset($_POST['id_usuario'])) {
        $id_obj      = intval($_POST['id_usuario']);
        $edit_nombre = trim($_POST['nombre'] ?? '');
        $edit_user   = trim($_POST['usuario'] ?? '');
        $edit_pass   = trim($_POST['password'] ?? '');
        $edit_rol    = intval($_POST['id_rol'] ?? 2);

        if ($id_obj === $id_sesion) {
            $edit_rol = intval($adminActual['id_rol']);
        }

        if ($edit_nombre !== '' and $edit_user !== '') {
            if ($edit_pass !== '') {
                $hash = password_hash($edit_pass, PASSWORD_BCRYPT);
                $stmtUpd = $pdo->prepare("UPDATE usuarios SET nombre = :n, usuario = :u, password = :p, id_rol = :r WHERE id = :id");
                $stmtUpd->execute([
                    ':n'  => $edit_nombre,
                    ':u'  => $edit_user,
                    ':p'  => $hash,
                    ':r'  => $edit_rol,
                    ':id' => $id_obj
                ]);
            } else {
                $stmtUpd = $pdo->prepare("UPDATE usuarios SET nombre = :n, usuario = :u, id_rol = :r WHERE id = :id");
                $stmtUpd->execute([
                    ':n'  => $edit_nombre,
                    ':u'  => $edit_user,
                    ':r'  => $edit_rol,
                    ':id' => $id_obj
                ]);
            }
            $mensaje = "Datos y permisos del usuario actualizados.";
            $tipo_alerta = "exito";
        }
    } elseif ($accion === 'toggle_estado' and isset($_POST['id_usuario'])) {
        $id_obj = intval($_POST['id_usuario']);
        if ($id_obj === $id_sesion) {
            $mensaje = "No puedes restringir tu propia cuenta activa.";
            $tipo_alerta = "error";
        } else {
            $nuevo_estado = intval($_POST['nuevo_estado']);
            $stmt = $pdo->prepare("UPDATE usuarios SET activo = :activo WHERE id = :id");
            $stmt->execute([':activo' => $nuevo_estado, ':id' => $id_obj]);
            $mensaje = ($nuevo_estado === 1) ? "Usuario habilitado (Activo)." : "Acceso restringido (Inactivo) para este usuario.";
            $tipo_alerta = "exito";
        }
    } elseif ($accion === 'eliminar' and isset($_POST['id_usuario'])) {
        $id_obj = intval($_POST['id_usuario']);
        if ($id_obj === $id_sesion) {
            $mensaje = "No puedes eliminar tu propia cuenta de administrador.";
            $tipo_alerta = "error";
        } else {
            $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = :id");
            $stmt->execute([':id' => $id_obj]);
            $mensaje = "Usuario eliminado permanentemente.";
            $tipo_alerta = "exito";
        }
    }
}

$rolesRaw = $pdo->query("SELECT id, descripcion, estatus FROM roles ORDER BY id ASC")->fetchAll();
$roles = [];
foreach ($rolesRaw as $r) {
    $roles[intval($r['id'])] = !empty($r['descripcion']) ? $r['descripcion'] : ((intval($r['estatus']) === 1) ? 'Administrador' : 'Usuario estándar');
}

$usuarios = $pdo->query("SELECT id, nombre, usuario, password, id_rol, activo FROM usuarios ORDER BY id ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administrador - Yicel Castro</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #161822; color: #e0e0e0; min-height: 100vh; padding: 2.5rem 4%; display: flex; justify-content: center; align-items: flex-start; }
        .tarjeta-panel { background: #222533; border-radius: 16px; padding: 2rem 2.2rem; width: 100%; max-width: 1200px; box-shadow: 0 12px 35px rgba(0, 0, 0, 0.45); border: 1px solid rgba(255, 255, 255, 0.08); }
        .cabecera-panel { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.8rem; padding-bottom: 1.2rem; border-bottom: 1px solid rgba(255, 255, 255, 0.08); }
        .titulo-panel h1 { font-size: 1.65rem; color: #ffffff; font-weight: 700; }
        .titulo-panel h1 span { color: #4dd0e1; }
        .titulo-panel p { font-size: 0.92rem; color: #9aa0b8; margin-top: 0.25rem; }
        .botones-superiores { display: flex; gap: 0.75rem; flex-wrap: wrap; }
        .btn-top { padding: 0.6rem 1.1rem; border-radius: 8px; font-weight: 600; font-size: 0.88rem; text-decoration: none; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 0.4rem; }
        .btn-nuevo { background: #e0f7fa; color: #006064; }
        .btn-portafolio { background: #69f0ae; color: #003319; }
        .btn-salir { background: #ff8a65; color: #3e1100; }
        .alerta { padding: 0.85rem 1rem; border-radius: 10px; margin-bottom: 1.2rem; font-size: 0.92rem; font-weight: 600; text-align: center; }
        .alerta-exito { background: rgba(105, 240, 174, 0.15); border: 1px solid #69f0ae; color: #69f0ae; }
        .alerta-error { background: rgba(255, 138, 101, 0.15); border: 1px solid #ff8a65; color: #ff8a65; }
        .tabla-scroll { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 820px; }
        th { text-align: left; padding: 0.9rem 0.8rem; font-size: 0.82rem; text-transform: uppercase; letter-spacing: 0.5px; color: #8f96b3; border-bottom: 1px solid rgba(255, 255, 255, 0.1); }
        td { padding: 0.95rem 0.8rem; border-bottom: 1px solid rgba(255, 255, 255, 0.06); font-size: 0.93rem; color: #e6e9f4; }
        .badge-hash { background: rgba(77, 208, 225, 0.12); color: #4dd0e1; padding: 0.25rem 0.6rem; border-radius: 6px; font-size: 0.8rem; font-family: monospace; }
        .switch-btn { background: none; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 0.55rem; color: #ffffff; font-weight: 600; font-size: 0.88rem; }
        .switch-pista { width: 44px; height: 22px; border-radius: 20px; position: relative; transition: background 0.25s ease; display: inline-block; }
        .switch-pista.on { background: #4caf50; }
        .switch-pista.off { background: #555a70; }
        .switch-bola { width: 16px; height: 16px; background: #ffffff; border-radius: 50%; position: absolute; top: 3px; transition: left 0.25s ease; }
        .switch-pista.on .switch-bola { left: 25px; }
        .switch-pista.off .switch-bola { left: 3px; }
        .acciones-fila { display: flex; gap: 0.5rem; align-items: center; }
        .btn-editar { background: #ffd54f; color: #332500; border: none; padding: 0.42rem 0.8rem; border-radius: 6px; font-weight: 700; font-size: 0.82rem; cursor: pointer; }
        .btn-eliminar { background: #ff8a65; color: #3b0d00; border: none; padding: 0.42rem 0.8rem; border-radius: 6px; font-weight: 700; font-size: 0.82rem; cursor: pointer; }
        .modal-fondo { display: none; position: fixed; inset: 0; background: rgba(0, 0, 0, 0.72); justify-content: center; align-items: center; z-index: 2000; padding: 1rem; }
        .modal-fondo.abierto { display: flex; }
        .modal-caja { background: #222533; border: 1px solid #4dd0e1; border-radius: 14px; padding: 1.8rem; width: 100%; max-width: 430px; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.6); }
        .modal-caja h3 { color: #4dd0e1; margin-bottom: 1.2rem; }
        .campo-modal { display: flex; flex-direction: column; gap: 0.35rem; margin-bottom: 1rem; }
        .campo-modal label { font-size: 0.86rem; color: #b0b6ce; }
        .campo-modal input, .campo-modal select { background: #161822; border: 1px solid #3c425c; color: #ffffff; padding: 0.65rem 0.8rem; border-radius: 8px; font-size: 0.92rem; }
        .modal-acciones { display: flex; gap: 0.7rem; margin-top: 1.2rem; }
        .btn-guardar-modal { flex: 1; background: #4dd0e1; color: #002b30; border: none; padding: 0.7rem; border-radius: 8px; font-weight: 700; cursor: pointer; }
        .btn-cerrar-modal { flex: 1; background: transparent; color: #ccc; border: 1px solid #555; padding: 0.7rem; border-radius: 8px; cursor: pointer; }
    </style>
</head>
<body>

    <div class="tarjeta-panel">
        <div class="cabecera-panel">
            <div class="titulo-panel">
                <h1>Panel de <span>Administrador</span></h1>
                <p>Hola, <?php echo htmlspecialchars($adminActual['nombre']); ?></p>
            </div>

            <div class="botones-superiores">
                <button type="button" class="btn-top btn-nuevo" onclick="abrirModalCrear()">👤+ Nuevo Usuario</button>
                <a href="portafolio.php" class="btn-top btn-portafolio">🌐 Ver Portafolio</a>
                <a href="logout.php" class="btn-top btn-salir">🚪 Cerrar Sesión</a>
            </div>
        </div>

        <?php if ($mensaje !== ""): ?>
            <div class="alerta <?php echo ($tipo_alerta === 'exito') ? 'alerta-exito' : 'alerta-error'; ?>">
                <?php echo htmlspecialchars($mensaje); ?>
            </div>
        <?php endif; ?>

        <div class="tabla-scroll">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Usuario</th>
                        <th>Rol</th>
                        <th>Seguridad</th>
                        <th>Estado</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usuarios as $u): ?>
                        <?php
                            $uid    = intval($u['id']);
                            $rid    = intval($u['id_rol']);
                            $activo = intval($u['activo']) === 1;
                            $esTu   = ($uid === $id_sesion);
                            $cifrada = (strpos($u['password'], '$2y$') === 0);
                        ?>
                        <tr>
                            <td><?php echo $uid; ?></td>
                            <td><strong><?php echo htmlspecialchars($u['nombre']); ?></strong></td>
                            <td><?php echo htmlspecialchars($u['usuario']); ?></td>
                            <td><?php echo htmlspecialchars($roles[$rid] ?? 'Usuario estándar'); ?></td>
                            <td>
                                <span class="badge-hash">
                                    <?php echo $cifrada ? '🔒 Cifrada (bcrypt)' : '⚠️ Pendiente de cifrar'; ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($esTu): ?>
                                    <span style="color: #69f0ae; font-weight: bold;">Activo (Tú)</span>
                                <?php else: ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="accion" value="toggle_estado">
                                        <input type="hidden" name="id_usuario" value="<?php echo $uid; ?>">
                                        <input type="hidden" name="nuevo_estado" value="<?php echo $activo ? 0 : 1; ?>">
                                        <button type="submit" class="switch-btn">
                                            <span class="switch-pista <?php echo $activo ? 'on' : 'off'; ?>">
                                                <span class="switch-bola"></span>
                                            </span>
                                            <span><?php echo $activo ? 'Activo' : 'Inactivo'; ?></span>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="acciones-fila">
                                    <button type="button" class="btn-editar"
                                        onclick="abrirModalEditar(
                                            <?php echo $uid; ?>,
                                            '<?php echo htmlspecialchars($u['nombre'], ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($u['usuario'], ENT_QUOTES); ?>',
                                            <?php echo $rid; ?>,
                                            <?php echo $esTu ? 'true' : 'false'; ?>
                                        )">
                                        ✏️ Editar
                                    </button>

                                    <?php if (!$esTu): ?>
                                        <form method="POST" onsubmit="return confirm('¿Eliminar permanentemente a <?php echo htmlspecialchars($u['nombre'], ENT_QUOTES); ?>?');">
                                            <input type="hidden" name="accion" value="eliminar">
                                            <input type="hidden" name="id_usuario" value="<?php echo $uid; ?>">
                                            <button type="submit" class="btn-eliminar">🗑️ Eliminar</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL NUEVO USUARIO -->
    <div class="modal-fondo" id="modalCrear">
        <div class="modal-caja">
            <h3>Nuevo Usuario</h3>
            <form method="POST">
                <input type="hidden" name="accion" value="crear">
                <div class="campo-modal">
                    <label>Nombre completo</label>
                    <input type="text" name="nombre" required>
                </div>
                <div class="campo-modal">
                    <label>Usuario</label>
                    <input type="text" name="usuario" required>
                </div>
                <div class="campo-modal">
                    <label>Contraseña (se cifrará con bcrypt)</label>
                    <input type="password" name="password" required>
                </div>
                <div class="campo-modal">
                    <label>Rol / Permiso</label>
                    <select name="id_rol">
                        <?php foreach ($roles as $id_r => $nom_r): ?>
                            <option value="<?php echo $id_r; ?>"><?php echo htmlspecialchars($nom_r); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="modal-acciones">
                    <button type="submit" class="btn-guardar-modal">Guardar Usuario</button>
                    <button type="button" class="btn-cerrar-modal" onclick="cerrarModales()">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL EDITAR USUARIO -->
    <div class="modal-fondo" id="modalEditar">
        <div class="modal-caja">
            <h3>Editar Usuario y Permisos</h3>
            <form method="POST">
                <input type="hidden" name="accion" value="editar">
                <input type="hidden" name="id_usuario" id="edit_id">
                <div class="campo-modal">
                    <label>Nombre completo</label>
                    <input type="text" name="nombre" id="edit_nombre" required>
                </div>
                <div class="campo-modal">
                    <label>Usuario</label>
                    <input type="text" name="usuario" id="edit_usuario" required>
                </div>
                <div class="campo-modal">
                    <label>Nueva contraseña (déjala vacía para conservar la actual)</label>
                    <input type="password" name="password" id="edit_password" placeholder="••••••••">
                </div>
                <div class="campo-modal" id="grupo_edit_rol">
                    <label>Rol / Permiso</label>
                    <select name="id_rol" id="edit_rol">
                        <?php foreach ($roles as $id_r => $nom_r): ?>
                            <option value="<?php echo $id_r; ?>"><?php echo htmlspecialchars($nom_r); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="modal-acciones">
                    <button type="submit" class="btn-guardar-modal">Actualizar</button>
                    <button type="button" class="btn-cerrar-modal" onclick="cerrarModales()">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function abrirModalCrear() {
            document.getElementById('modalCrear').classList.add('abierto');
        }
        function abrirModalEditar(id, nombre, usuario, idRol, esTu) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_nombre').value = nombre;
            document.getElementById('edit_usuario').value = usuario;
            document.getElementById('edit_password').value = '';
            document.getElementById('edit_rol').value = idRol;
            document.getElementById('grupo_edit_rol').style.display = esTu ? 'none' : 'flex';
            document.getElementById('modalEditar').classList.add('abierto');
        }
        function cerrarModales() {
            document.getElementById('modalCrear').classList.remove('abierto');
            document.getElementById('modalEditar').classList.remove('abierto');
        }
    </script>

</body>
</html>