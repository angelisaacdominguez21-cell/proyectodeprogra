<?php
session_start();
include "conexion.php";

$error = "";
$aviso = "";

// Si viene de cerrar_sesion.php, se avisa y se muestra el renglón de administrador
if (isset($_GET['salir'])) {
    $aviso = "Sesión cerrada correctamente. Si eres administrador, usa el renglón de abajo.";
}

// ===============================================
// INICIAR SESIÓN COMO COMPRADOR
// ===============================================
if (isset($_POST['ingresar'])) {

    $correo   = trim(isset($_POST['correo']) ? $_POST['correo'] : '');
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if ($correo === '' || $password === '') {
        $error = "Completa todos los campos.";
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = "Escribe un correo válido.";
    } else {
        // El correo se escapa antes de meterlo en la consulta (sin consultas preparadas)
        $correoSeguro = mysqli_real_escape_string($conexion, $correo);
        $consulta = mysqli_query($conexion, "SELECT * FROM usuarios WHERE correo = '$correoSeguro' LIMIT 1");
        $fila = $consulta ? mysqli_fetch_assoc($consulta) : null;

        if ($fila && password_verify($password, $fila['password'])) {
            session_regenerate_id(true);

            $_SESSION['id']      = (int)$fila['id'];
            $_SESSION['usuario'] = $fila['usuario'];
            $_SESSION['correo']  = $fila['correo'];

            $idUsuario = (int)$fila['id'];
            mysqli_query($conexion, "UPDATE usuarios SET inicios_sesion = inicios_sesion + 1 WHERE id = $idUsuario");

            header("Location: index.php");
            exit;
        } else {
            $error = "Correo o contraseña incorrectos.";
        }
    }
}

// ===============================================
// ACCESO DE ADMINISTRADOR (contraseña del panel)
// ===============================================
if (isset($_POST['admin_clave'])) {
    $clave = isset($_POST['admin_clave']) ? $_POST['admin_clave'] : '';

    if (hash_equals($claveAdministrador, $clave)) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        header("Location: admin.php");
        exit;
    } else {
        $error = "Contraseña de administrador incorrecta.";
    }
}

$titulo = "Acceso · GameStore";
include "header.php";
?>

<div class="auth">

    <div class="panel">
        <span class="kicker">Acceso</span>
        <h1>Entrar</h1>
        <p class="sub">Usa tu cuenta para finalizar compras y guardar tus comprobantes.</p>

        <?php if ($aviso !== "") { ?>
            <div class="flash"><?php echo h($aviso); ?></div>
        <?php } ?>

        <?php if ($error !== "") { ?>
            <div class="flash flash--error"><?php echo h($error); ?></div>
        <?php } ?>

        <form method="POST" action="login.php">
            <div class="field">
                <label for="correo">Correo electrónico</label>
                <input type="email" id="correo" name="correo" placeholder="tucorreo@ejemplo.com" required>
            </div>
            <div class="field">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" placeholder="Tu contraseña" required>
            </div>
            <button class="btn btn--block" type="submit" name="ingresar" value="1">Iniciar sesión</button>
        </form>

        <p style="margin:1rem 0 0;font-size:.85rem">
            <a href="registro.php">¿No tienes cuenta? Regístrate</a>
        </p>
    </div>

    <!-- RENGLÓN DE CONTRASEÑA DE ADMINISTRADOR -->
    <div class="terminal">
        <div class="terminal__title">Admin Terminal</div>

        <?php if (isset($_GET['salir'])) { ?>
            <p class="muted" style="font-size:.8rem;margin-bottom:.7rem">
                Renglón de administrador · escribe la contraseña para abrir el panel.
            </p>
            <form method="POST" action="login.php">
                <input type="password" name="admin_clave" placeholder="Contraseña de administrador" autocomplete="off" required>
                <button type="submit">Entrar</button>
            </form>
        <?php } else { ?>
            <details>
                <summary>Acceso de administrador</summary>
                <form method="POST" action="login.php">
                    <input type="password" name="admin_clave" placeholder="Contraseña de administrador" autocomplete="off" required>
                    <button type="submit">Entrar</button>
                </form>
            </details>
        <?php } ?>
    </div>

</div>

<?php include "footer.php"; ?>
