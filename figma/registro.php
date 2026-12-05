<?php
session_start();
include "conexion.php";

$error = "";
$mensaje = "";

if (isset($_POST['guardar'])) {

    $usuario    = trim($_POST['usuario'] ?? '');
    $correo     = trim($_POST['correo'] ?? '');
    $password   = $_POST['password'] ?? '';
    $confirmar  = $_POST['confirmar'] ?? '';
    $claveAdmin = $_POST['clave_admin'] ?? '';

    // ===== Validaciones =====
    if ($usuario == '' || $correo == '' || $password == '') {
        $error = "Todos los campos son obligatorios.";
    } elseif (strlen($usuario) < 3) {
        $error = "El nombre debe tener al menos 3 letras.";
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = "Ingresa un correo electrónico válido.";
    } elseif (strlen($password) < 8) {
        $error = "La contraseña debe tener al menos 8 caracteres.";
    } elseif (!preg_match('/[0-9]/', $password) || !preg_match('/[a-zA-Z]/', $password)) {
        $error = "La contraseña debe tener letras y números.";
    } elseif ($password != $confirmar) {
        $error = "Las contraseñas no coinciden.";
    } elseif ($claveAdmin != '' && !hash_equals($claveAdministrador, $claveAdmin)) {
        // Si escribió una clave de administrador pero está mal, no se crea la cuenta
        $error = "La clave de administrador es incorrecta. Déjala vacía para registrarte como comprador.";
    } else {

        $correoEsc = mysqli_real_escape_string($conexion, $correo);

        // Revisar que el correo no exista (consulta directa sin preparar)
        $sqlExiste = "SELECT id FROM usuarios WHERE correo = '$correoEsc' LIMIT 1";
        $resExiste = mysqli_query($conexion, $sqlExiste);

        if ($resExiste && mysqli_fetch_assoc($resExiste)) {
            $error = "Este correo ya está registrado.";
        } else {

            // Cifrar la contraseña
            $passwordCifrado = password_hash($password, PASSWORD_DEFAULT);

            // Rol: administrador SOLO si escribió la clave secreta correcta
            // (la clave está en conexion.php). Si no, es comprador.
            if ($claveAdmin != '' && hash_equals($claveAdministrador, $claveAdmin)) {
                $rol = "administrador";
            } else {
                $rol = "comprador";
            }

            $usuarioEsc         = mysqli_real_escape_string($conexion, $usuario);
            $passwordCifradoEsc = mysqli_real_escape_string($conexion, $passwordCifrado);
            $rolEsc             = mysqli_real_escape_string($conexion, $rol);

            $sqlInsert = "INSERT INTO usuarios (usuario, correo, password, rol)
                          VALUES ('$usuarioEsc', '$correoEsc', '$passwordCifradoEsc', '$rolEsc')";
            $resInsert = mysqli_query($conexion, $sqlInsert);

            if ($resInsert) {
                if ($rol == "administrador") {
                    $mensaje = "¡Administrador registrado correctamente! Ya puedes iniciar sesión.";
                } else {
                    $mensaje = "¡Comprador registrado correctamente! Ya puedes iniciar sesión.";
                }
            } else {
                $error = "No se pudo completar el registro. Intenta nuevamente.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Registro - GameStore</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #081120;
    color: white;
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px;
}

.contenedor {
    background: #10213a;
    width: 100%;
    max-width: 420px;
    padding: 35px;
    border-radius: 15px;
    box-shadow: 0 5px 25px rgba(0,0,0,.4);
}

h1 {
    text-align: center;
    color: #38bdf8;
}

p {
    text-align: center;
    color: #cbd5e1;
}

label {
    display: block;
    margin-top: 18px;
    margin-bottom: 7px;
}

input {
    width: 100%;
    padding: 13px;
    border: 1px solid #334b68;
    border-radius: 7px;
    background: #14243d;
    color: white;
    outline: none;
}

input:focus {
    border-color: #38bdf8;
}

button {
    width: 100%;
    padding: 13px;
    margin-top: 25px;
    background: #0284c7;
    color: white;
    border: none;
    border-radius: 7px;
    font-size: 16px;
    cursor: pointer;
}

button:hover {
    background: #0369a1;
}

.enlace {
    display: block;
    text-align: center;
    margin-top: 20px;
    color: #38bdf8;
    text-decoration: none;
}

.enlace:hover {
    text-decoration: underline;
}

.error, .exito {
    padding: 12px;
    border-radius: 7px;
    text-align: center;
    margin-bottom: 15px;
}

.error {
    background: #7f1d1d;
}

.exito {
    background: #14532d;
}

.aviso {
    font-size: 12px;
    color: #94a3b8;
    text-align: left;
    margin-top: 7px;
}

</style>

</head>

<body>

<div class="contenedor">

    <h1>🎮 GameStore</h1>

    <p>Crea tu cuenta</p>

    <?php if ($error != ""): ?>

        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>

    <?php endif; ?>

    <?php if ($mensaje != ""): ?>

        <div class="exito">
            <?php echo htmlspecialchars($mensaje); ?>
            <br><br>
            <a href="login.php" style="color:white;">
                Iniciar sesión
            </a>
        </div>

    <?php endif; ?>

    <form method="POST">

        <label>Nombre de usuario</label>

        <input
            type="text"
            name="usuario"
            placeholder="Ingresa tu nombre"
            maxlength="50"
            required
        >

        <label>Correo electrónico</label>

        <input
            type="email"
            name="correo"
            placeholder="Ingresa tu correo"
            maxlength="100"
            required
        >

        <label>Contraseña</label>

        <input
            type="password"
            name="password"
            placeholder="Mínimo 8 caracteres"
            minlength="8"
            required
        >

        <label>Confirmar contraseña</label>

        <input
            type="password"
            name="confirmar"
            placeholder="Repite tu contraseña"
            minlength="8"
            required
        >

        <p class="aviso">
            La contraseña debe tener mínimo 8 caracteres, con letras y números.
        </p>

        <label>Clave de administrador (opcional)</label>

        <input
            type="password"
            name="clave_admin"
            placeholder="Solo si eres administrador"
            autocomplete="off"
        >

        <p class="aviso">
            Si no tienes la clave de administrador, déjalo vacío y tu cuenta
            se registrará como comprador.
        </p>

        <button type="submit" name="guardar">
            Crear cuenta
        </button>

    </form>

    <a class="enlace" href="login.php">
        ¿Ya tienes cuenta? Inicia sesión
    </a>

    <a class="enlace" href="index.php">
        Volver a la tienda
    </a>

</div>

</body>
</html>