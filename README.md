# GameStore · Tienda de videojuegos (PHP + MySQL)

Proyecto escolar de una tienda de videojuegos en línea con catálogo, carrito, compras,
comprobante imprimible y panel de administración. El código está en PHP clásico con
MySQL/MariaDB y la interfaz usa el estilo neón del diseño de Figma.

## Cómo entrar

- **Comprador:** crear una cuenta en `registro.php` e iniciar sesión en `login.php`.
- **Administrador:** en `login.php`, abrir el renglón **Admin Terminal** (también aparece
  al cerrar sesión) y escribir la contraseña `GameStore-Admin-2026`.

Un comprador no puede abrir `admin.php`: el panel solo responde a la sesión de
administrador que se crea con esa contraseña.

## Módulos del proyecto

| Módulo | Archivo | Qué hace |
| --- | --- | --- |
| Página principal | `figma/index.php` | Carrusel automático con los juegos, categorías y catálogo. |
| Catálogo y filtros | `figma/demjuegos.php`, `figma/buscar.php` | Lista los juegos de la base; busca por nombre y filtra por categoría, precio y orden. |
| Carrito | `figma/carrito.php` | Agrega, resta, elimina y vacía productos; calcula subtotales y total. |
| Registro y sesiones | `figma/registro.php`, `figma/login.php` | Valida datos, guarda contraseñas con `password_hash` y protege el acceso. |
| Compra | `figma/finalizar_compra.php` | Guarda el pedido y su detalle, baja el inventario y genera folio y comprobante imprimible. |
| Panel administrativo | `figma/admin.php` | Indicadores, CRUD de productos, categorías y usuarios, y lista de pedidos. |
| Reporte de ventas | `figma/ventas.php` | Filtra por fechas, suma ingresos, exporta CSV e imprime. |
| Diseño | `figma/estilos.css` | Estilo neón, adaptable a computadora y celular, con vista de impresión. |

## Base de datos

La base se llama `gamestore` y usa estas tablas:

- `usuarios`: cuentas de compradores (contraseña cifrada, inicios de sesión, fecha de registro).
- `categorias`: categorías del catálogo.
- `juegos`: productos con categoría, precio, stock e imagen.
- `carrito`: juegos agregados al carrito y su cantidad.
- `pedidos`: ventas con cliente, total y fecha.
- `detalle_ventas`: renglones de cada venta (juego, cantidad, precio y subtotal).

El archivo `sql/gamestore.sql` crea la base, las tablas, las relaciones y los 6 juegos de
ejemplo. Se puede importar desde phpMyAdmin o con la consola de MySQL.

## Ejecutar en localhost (XAMPP)

1. Copiar el proyecto dentro de `htdocs`.
2. Abrir phpMyAdmin e importar `sql/gamestore.sql`.
3. Revisar `figma/conexion.php`: por defecto usa `localhost`, usuario `root`, contraseña
   vacía y la base `gamestore` (los valores normales de XAMPP).
4. Abrir `http://localhost/<carpeta>/figma/`.

Las imágenes de los juegos viven en `img/` y las páginas las piden con `../img/...`.

## Publicar en internet (hosting PHP gratis)

La guía paso a paso está en [`DESPLIEGUE.md`](DESPLIEGUE.md): crear el sitio en
InfinityFree, subir `index.php`, `figma/` e `img/`, importar `sql/gamestore_hosting.sql`
y llenar los cuatro datos del hosting en `figma/conexion.php`.

## Consultas preparadas

Las consultas que reciben datos del usuario usan `mysqli_prepare` y `bind_param` mediante
el helper `consulta()` de `figma/conexion.php`. Los datos que se muestran se imprimen con
`htmlspecialchars` (helper `h()`), y los números se convierten con `(int)` / `(float)`.

## Pruebas recomendadas

1. Abrir la página principal y ver que el carrusel avance solo.
2. Buscar un juego y aplicar los filtros de categoría, precio y orden.
3. Agregar productos al carrito, cambiar cantidades y revisar el total.
4. Registrar un usuario, cerrar sesión y volver a entrar.
5. Intentar abrir `admin.php` como comprador (debe regresar al login).
6. Entrar con la contraseña de administrador y probar el CRUD de productos, categorías y
   usuarios.
7. Completar una compra, revisar el folio y mandar el comprobante a imprimir.
8. Revisar el reporte de ventas por fecha, exportarlo e imprimirlo.
9. Abrir la tienda en el celular y comprobar que el menú, el catálogo y el carrito se
   adapten.
