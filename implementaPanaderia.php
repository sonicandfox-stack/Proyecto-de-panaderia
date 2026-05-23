<?php
session_start();
require_once("ClasePanaderia.php");
$obj = new ClasePanaderia();

/* =========================
VERIFICAR SESIÓN
========================= */
if(!isset($_SESSION['rol'])){
    header("Location: MenuTablas.php");
    exit();
}

$tabla = $_POST['tabla'] ?? $_GET['tabla'] ?? "producto";
$editar = null;

/* =========================
ID CORRECTO SEGÚN LA TABLA
========================= */
switch ($tabla) {
    case "producto":
        $idCampo = "id_producto";
        break;

    case "cliente":
        $idCampo = "id_cliente";
        break;

    case "empleado":
        $idCampo = "id_empleado";
        break;
}

/* =========================
INSERTAR
========================= */
if (isset($_POST['guardar']) && $_SESSION['rol']=="empleado") {
    $obj->insertar($tabla, $_POST['datos']);
    header("Location: ?tabla=$tabla");
    exit();
}

/* =========================
ELIMINAR
========================= */
if (isset($_GET['eliminar']) && $_SESSION['rol']=="empleado") {
    $obj->eliminar($tabla, $idCampo, $_GET['eliminar']);
    header("Location: ?tabla=$tabla");
    exit();
}

/* =========================
MODIFICAR
========================= */
if (isset($_POST['modificar']) && $_SESSION['rol']=="empleado") {
    $obj->modificar($tabla, $_POST['datos'], $idCampo, $_POST['id']);
    header("Location: ?tabla=$tabla");
    exit();
}

/* =========================
CARGAR PARA EDITAR
========================= */
if (isset($_GET['editar']) && $_SESSION['rol']=="empleado") {
    $resultadoTemp = $obj->seleccionar($tabla);

    while ($fila = $resultadoTemp->fetch_assoc()) {
        if ($fila[$idCampo] == $_GET['editar']) {
            $editar = $fila;
            break;
        }
    }
}

$resultados = $obj->seleccionar($tabla);
?>

<!DOCTYPE html>
<html>
<head>
<title>CRUD Evaluación</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<link rel="stylesheet" href="Panaderia.css">

</head>

<body>

<!-- =========================
NAVBAR BONITO
========================= -->
<nav class="navbar navbar-dark bg-dark px-3">

    <span class="navbar-brand">Sistema de Ventas</span>

    <div class="d-flex gap-2">

        <a href="MenuTablas.php" class="btn btn-outline-light">Inicio</a>

        <a href="?tabla=producto" class="btn btn-outline-light <?= $tabla=="producto"?"active":"" ?>">
            Productos
        </a>

        <a href="?tabla=cliente" class="btn btn-outline-light <?= $tabla=="cliente"?"active":"" ?>">
            Clientes
        </a>

        <a href="?tabla=empleado" class="btn btn-outline-light <?= $tabla=="empleado"?"active":"" ?>">
            Empleados
        </a>

        <a class="btn btn-outline-light me-2" href="implementaCRUDVentas.php">
           Ventas
        </a>

        <a class="btn btn-outline-light me-2" href="implementaCRUDDetalleVenta.php">
         Detalle Ventas
        </a>

        <a href="logout.php" class="btn btn-danger">Cerrar Sesión</a>

    </div>

</nav>

<div class="container mt-4">

<h2>CRUD Panadería</h2>

<?php if($_SESSION['rol']=="empleado"){ ?>
<!-- =========================
FORMULARIO PARA EMPLEADOS
Solo los empleados pueden crear o modificar registros
========================= -->

<form method="POST">
<!-- Campos ocultos para saber qué tabla y registro se está editando -->
<input type="hidden" name="tabla" value="<?= $tabla ?>">
<input type="hidden" name="id" value="<?= $editar[$idCampo] ?? '' ?>">
<!-- FORMULARIO PRODUCTOS -->
<?php if ($tabla=="producto") { ?>

<div class="mb-2">
Nombre Producto
<input type="text" class="form-control" name="datos[nombre]" required
value="<?= $editar['nombre'] ?? '' ?>">
</div>

<div class="mb-2">
Precio
<input type="number" step="0.01" min="0" class="form-control" name="datos[precio]" required
value="<?= $editar['precio'] ?? '' ?>">
</div>

<div class="mb-2">
Cantidad Producto
<input type="number" min="0" class="form-control" name="datos[cantidad_producto]" required
value="<?= $editar['cantidad_producto'] ?? '' ?>">
</div>

<?php } ?>

<?php if ($tabla=="cliente") { ?>

<div class="mb-2">
Nombre
<input type="text" class="form-control" name="datos[nombre]" required
value="<?= $editar['nombre'] ?? '' ?>">
</div>

<div class="mb-2">
Telefono
<input type="text" class="form-control" name="datos[telefono]" required
value="<?= $editar['telefono'] ?? '' ?>">
</div>

<div class="mb-2">
Direccion
<input type="text" class="form-control" name="datos[direccion]" required
value="<?= $editar['direccion'] ?? '' ?>">
</div>

<?php } ?>

<?php if ($tabla=="empleado") { ?>

<div class="mb-2">
Nombre
<input type="text" class="form-control" name="datos[nombre]" required
value="<?= $editar['nombre'] ?? '' ?>">
</div>

<div class="mb-2">
Cargo
<input type="text" class="form-control" name="datos[cargo]" required
value="<?= $editar['cargo'] ?? '' ?>">
</div>

<div class="mb-2">
Telefono
<input type="text" class="form-control" name="datos[telefono]" required
value="<?= $editar['telefono'] ?? '' ?>">
</div>

<?php } ?>

<br>

<?php if ($editar) { ?>
<button class="btn btn-warning" name="modificar">Modificar</button>
<?php } else { ?>
<button class="btn btn-success" name="guardar">Guardar</button>
<?php } ?>

</form>

<hr>

<?php } ?>

<table class="table table-bordered table-striped">

<tr>
<?php
// Cabeceras: obtenemos los nombres de campos desde la consulta SQL
$campos = $resultados->fetch_fields();
foreach ($campos as $campo) {
    echo "<th>".$campo->name."</th>";// Nombre del campo
}
echo "<th>Acciones</th>";// Columna extra para botones
?>
</tr>

<?php
while ($fila = $resultados->fetch_assoc()) {

echo "<tr>";

foreach ($fila as $valor) {
    echo "<td>$valor</td>";
}
?>

<td>

<?php if($_SESSION['rol']=="empleado"){ ?>

<a class="btn btn-warning btn-sm"
href="?tabla=<?= $tabla ?>&editar=<?= $fila[$idCampo] ?>">
Editar
</a>

<a class="btn btn-danger btn-sm"
href="?tabla=<?= $tabla ?>&eliminar=<?= $fila[$idCampo] ?>"
onclick="return confirm('¿Eliminar registro?')">
Eliminar
</a>

<?php } else { ?>

<span class="text-muted">Solo lectura</span>

<?php } ?>

</td>

<?php
echo "</tr>";
}
?>

</table>

</div>

</body>
</html>