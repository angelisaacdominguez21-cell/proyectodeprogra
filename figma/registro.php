<?php
session_start();
include "conexion.php";

$error = "";
$mensaje = "";

if (isset($_POST['guardar'])) {

    $usuario   = trim(isset($_POST['usuario']) ? $_POST['usuario'] : '');
    $correo    = trim(isset($_POST['correo']) ? $_POST['correo'] : '');
    $password  = isset($_POST['password']) ? $_POST['password'] : '';
    $confirmar = isset($_POST['confirmar']) ? $_POST['confirmar'] : '';

    if ($usuario === '' || $correo === '' || $password === '') {
        $error = "Todos los campos son obligatorios.";
    } elseif (strlen($usuario) < 3) {
        $error = "El nombre debe tener al menos 3 letras.";
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = "Ingresa un correo electrónico válido.";
    } elseif (strlen($password) < 8 || !preg_match('/[0-9]/', $password) || !preg_match('/[a-zA-Z]/', $password)) {
        $error = "La contraseña debe tener al menos 8 caracteres, con letras y números.";
    } elseif ($password !== $confirmar) {
        $error = "Las contraseñas no coinciden.";
    } else {

        $correoSeguro = mysqli_real_escape_string($conexion, $correo);
        $existe = mysqli_query($conexion, "SELECT id FROM usuarios WHERE correo = '$correoSeguro' LIMIT 1");

        if ($existe && mysqli_num_rows($existe) > 0) {
            $error = "Este correo ya está registrado.";
        } else {
            $usuarioSeguro = mysqli_real_escape_string($conexion, $usuario);
            $cifrada = mysqli_real_escape_string($conexion, password_hash($password, PASSWORD_DEFAULT));

            $insert = mysqli_query($conexion,
                "INSERT INTO usuarios (usuario, correo, password) VALUES ('$usuarioSeguro', '$correoSeguro', '$cifrada')");

            if ($insert) {
                $mensaje = "Cuenta creada correctamente. Ya puedes iniciar sesión.";
            } else {
                $error = "No se pudo completar el registro. Intenta nuevamente.";
            }
        }
    }
}

$titulo = "Registro · GameStore";
include "header.php";
?>

<div class="auth">
    <div class="panel">
        <span class="kicker">Nuevo operador</span>
        <h1>Registro</h1>
        <p class="sub">Crea tu cuenta para comprar y guardar tus comprobantes.</p>

        <?php if ($error !== "") { ?>
            <div class="flash flash--error"><?php echo h($error); ?></div>
        <?php } ?>

        <?php if ($mensaje !== "") { ?>
            <div class="flash flash--ok"><?php echo h($mensaje); ?> <a href="login.php">Iniciar sesión</a></div>
        <?php } ?>

        <form method="POST" action="registro.php">
            <div class="field">
                <label for="usuario">Nombre de usuario</label>
                <input type="text" id="usuario" name="usuario" placeholder="Ingresa tu nombre" maxlength="100" required>
            </div>
            <div class="field">
                <label for="correo">Correo electrónico</label>
                <input type="email" id="correo" name="correo" placeholder="Ingresa tu correo" maxlength="150" required>
            </div>
            <div class="field">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" placeholder="Mínimo 8 caracteres" minlength="8" required>
                <span class="hint">Debe tener mínimo 8 caracteres, con letras y números.</span>
            </div>
            <div class="field">
                <label for="confirmar">Confirmar contraseña</label>
                <input type="password" id="confirmar" name="confirmar" placeholder="Repite tu contraseña" minlength="8" required>
            </div>

            <button class="btn btn--block" type="submit" name="guardar" value="1">Crear cuenta</button>
        </form>

        <p style="margin:1rem 0 0;font-size:.85rem">
            <a href="login.php">¿Ya tienes cuenta? Inicia sesión</a>
        </p>
    </div>
</div>

<?php include "footer.php"; ?>
