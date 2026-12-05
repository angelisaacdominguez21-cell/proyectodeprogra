# Publicar GameStore en un hosting PHP gratis (InfinityFree)

Esta guía deja la tienda en un URL real, tipo `https://gamestore.rf.gd`, con la base de
datos en el mismo hosting. Solo hay que hacerlo una vez.

> No se puede publicar desde Base44: la cuenta del hosting es tuya (pide correo y
> contraseña), así que los pasos se hacen en el navegador con tu cuenta.

## 1. Crear la cuenta y el sitio

1. Entra a <https://infinityfree.com> y crea una cuenta gratis.
2. En el panel, **Create Account** → elige un subdominio libre (por ejemplo
   `gamestore.rf.gd` o `gamestore.42web.io`).
3. Espera a que el panel diga **Active** (puede tardar unos minutos).

## 2. Crear la base de datos

1. Abre el panel del sitio → **MySQL Databases**.
2. Escribe el nombre `gamestore` → **Create Database**.
3. Apunta los cuatro datos que te muestra (los vas a necesitar en el paso 5):

| Dato | Ejemplo |
| --- | --- |
| Host / servidor | `sql104.infinityfree.com` |
| Nombre de la base | `if0_12345678_gamestore` |
| Usuario | `if0_12345678` |
| Contraseña | la que escribiste al crear la base |

## 3. Subir los archivos

Con **Online File Manager** o con FileZilla (FTP), dentro de la carpeta `htdocs/` sube:

```
htdocs/
├── index.php          <- el de la raíz del proyecto (manda a la tienda)
├── figma/             <- TODOS los .php y estilos.css
└── img/               <- todas las imágenes de los juegos
```

No hace falta subir `sql/`, `README.md` ni `DESPLIEGUE.md`.

## 4. Importar la base de datos

1. En el panel del sitio abre **phpMyAdmin**.
2. Selecciona tu base (`if0_12345678_gamestore`) en la lista de la izquierda.
3. Pestaña **Importar** → elige el archivo `sql/gamestore_hosting.sql` → **Continuar**.

Usa `gamestore_hosting.sql` y no `gamestore.sql`: el segundo crea la base y en el hosting
la base ya existe, así que daría error.

## 5. Conectar la página con la base

Abre `figma/conexion.php` (en el File Manager, botón de editar) y llena el bloque de
arriba con los datos del paso 2:

```php
$datosHosting = [
    'servidor' => 'sql104.infinityfree.com',
    'usuario'  => 'if0_12345678',
    'password' => 'tu-contraseña',
    'base'     => 'if0_12345678_gamestore',
];
```

Guarda. Si esos cuatro datos quedan vacíos, la página usa `localhost` / `root`, que es lo
de XAMPP, y en el hosting no va a conectar.

## 6. Probarlo

1. Abre `https://tu-subdominio.rf.gd` → debe entrar directo a la tienda.
2. En el panel → **SSL** activa el certificado gratis para que salga con candado
   (`https`). Puede tardar un rato.
3. Admin: `login.php` → renglón **Admin Terminal** → contraseña `GameStore-Admin-2026`.

## Notas del hosting gratuito

- Si la página marca error de conexión, revisa los cuatro datos del paso 5: casi siempre
  es la contraseña o que falte el prefijo `if0_...` en el nombre de la base.
- Las imágenes que subas desde el panel de administrador se guardan en `img/`; el hosting
  permite escribir ahí.
- Los planes gratuitos suspenden cuentas sin visitas y tienen límites de espacio y de
  consultas; para un proyecto escolar alcanza bien.
- Cualquier otro hosting con PHP 8 y MySQL sirve igual: solo cambian los cuatro datos del
  paso 5 y se suben los mismos archivos.
