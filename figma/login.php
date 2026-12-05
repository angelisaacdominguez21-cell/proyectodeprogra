<?php
session_start();
include "conexion.php";

$error = "";

if (isset($_POST['ingresar'])) {

    $correo   = trim($_POST['correo'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validar los datos
    if ($correo == '' || $password == '') {
        $error = "Completa todos los campos.";
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = "Escribe un correo válido.";
    } else {

        // Buscar al usuario. Se escapa el correo antes de incluirlo en SQL.
        // Nota: las consultas preparadas son más seguras; esta versión se deja sin ellas
        // porque así se solicitó para el proyecto.
        $correoSeguro = mysqli_real_escape_string($conexion, $correo);
        $consulta = mysqli_query($conexion,
            "SELECT * FROM usuarios WHERE correo = '$correoSeguro' LIMIT 1");

        $fila = $consulta ? mysqli_fetch_assoc($consulta) : null;

        // Comparar la contraseña cifrada con password_verify().
        if ($fila && password_verify($password, $fila['password'])) {

            session_regenerate_id(true);

            $rol = isset($fila['rol']) ? $fila['rol'] : 'comprador';

            $_SESSION['id']      = (int)$fila['id'];
            $_SESSION['usuario'] = $fila['usuario'];
            $_SESSION['correo']  = $fila['correo'];
            $_SESSION['rol']     = $rol;

            // Contar los inicios de sesión. El ID se convierte a entero.
            $idUsuario = (int)$fila['id'];
            mysqli_query($conexion,
                "UPDATE usuarios
                 SET inicios_sesion = inicios_sesion + 1
                 WHERE id = $idUsuario");

            // El administrador va a su panel; el comprador vuelve a la tienda.
            if ($rol == 'administrador') {
                header("Location: admin.php");
            } else {
                header("Location: index.php");
            }
            exit;

        } else {
            $error = "Correo o contraseña incorrectos.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Iniciar sesión - GameStore</title>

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

.registro {
    display: block;
    text-align: center;
    margin-top: 20px;
    color: #38bdf8;
    text-decoration: none;
}

.registro:hover {
    text-decoration: underline;
}

.error {
    background: #7f1d1d;
    color: white;
    padding: 12px;
    border-radius: 7px;
    text-align: center;
}
</style>
</head>

<body>

<div class="contenedor">

    <h1>🎮 GameStore</h1>
    <p>Inicia sesión en tu cuenta</p>

    <?php if ($error != ""): ?>
        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <label for="correo">Correo electrónico</label>
        <input
            type="email"
            id="correo"
            name="correo"
            placeholder="Ingresa tu correo"
            value="<?php echo htmlspecialchars($_POST['correo'] ?? ''); ?>"
            required
        >

        <label for="password">Contraseña</label>
        <input
            type="password"
            id="password"
            name="password"
            placeholder="Ingresa tu contraseña"
            required
        >

        <button type="submit" name="ingresar">
            Iniciar sesión
        </button>

    </form>

    <a class="registro" href="registro.php">
        ¿No tienes cuenta? Regístrate
    </a>

    <a class="registro" href="index.php">
        Volver a la tienda
    </a>

</div>

</body>
</html>
