<?php
session_start(); // Inicia sesión para manejar usuarios y roles

/*
=====================================
CONTROL DE ACCESO AL SISTEMA
=====================================
Verifica si existe una sesión activa.
Si no hay sesión (no hay rol), se redirige
al menú principal para evitar acceso no autorizado.
*/
if (!isset($_SESSION['rol'])) {
    header("Location: MenuTablas.php");
    exit(); // Detiene la ejecución del script
}

/*
Guardamos el rol del usuario en una variable local
para poder controlar permisos en diferentes secciones
*/
$rol = $_SESSION['rol'];

// Activa reporte de errores (solo útil en desarrollo)
error_reporting(E_ALL);
ini_set('display_errors', 1);

/*
=====================================
CONEXIÓN A LA BASE DE DATOS
=====================================
Incluye la clase de conexión y crea un objeto
para manejar operaciones CRUD de ventas.
*/
require_once("conexionVentaCRUD.php");
$objetoConexion = new claseConexionVentas();

/*
=====================================
GUARDAR UNA NUEVA VENTA
=====================================
Solo los EMPLEADOS pueden crear ventas
*/
if (isset($_POST['guardar']) && $rol == "empleado") {

    /*
    =====================================
    VALIDACIONES DE DATOS
    =====================================
    */

    if(empty($_POST['fecha'])){ // Fecha obligatoria
        die("Error: la fecha es obligatoria.");
    }

    if($_POST['fecha'] > date("Y-m-d")){ // Evita fecha futura
        die("Error: no se puede registrar una venta con fecha futura.");
    }

    if(empty($_POST['id_cliente'])){ // Cliente obligatorio
        die("Error: debe seleccionar un cliente.");
    }

    if(empty($_POST['id_empleado'])){ // Empleado obligatorio
        die("Error: debe seleccionar un empleado.");
    }

    /*
    Inserta la venta en la base de datos
    */
    $objetoConexion->insertar(
        $_POST['fecha'],
        $_POST['total_venta'],
        $_POST['id_cliente'],
        $_POST['id_empleado']
    );

    header("Location: implementaCRUDVentas.php?mensaje=guardado"); // Redirige al listado
    exit();
}

/*
=====================================
ELIMINAR VENTA
=====================================
Solo EMPLEADOS pueden eliminar
*/
if (isset($_GET['eliminar']) && $rol == "empleado") {

    $id = intval($_GET['eliminar']); // Asegura que el ID sea número

    if($id <= 0){ // Validación de ID
        die("Error: ID de venta inválido.");
    }

    $objetoConexion->eliminar($id); // Elimina la venta

    header("Location: implementaCRUDVentas.php?mensaje=eliminado");
    exit();
}

/*
=====================================
EDITAR VENTA
=====================================
Carga los datos de la venta para modificar
*/
$ventaEditar = null;

if (isset($_GET['editar']) && $rol == "empleado") {

    $resultado = $objetoConexion->seleccionarVenta($_GET['editar']);

    if ($resultado && $resultado->num_rows > 0) {
        $ventaEditar = $resultado->fetch_assoc(); // Guarda datos en array
    }
}

/*
=====================================
MODIFICAR VENTA
=====================================
Solo EMPLEADOS pueden modificar ventas
*/
if (isset($_POST['modificar']) && $rol == "empleado") {

    if(empty($_POST['id'])){
        die("Error: ID inválido.");
    }

    if(empty($_POST['fecha'])){
        die("Error: la fecha es obligatoria.");
    }

    if($_POST['fecha'] > date("Y-m-d")){
        die("Error: no se puede poner una fecha futura.");
    }

    $objetoConexion->modificar(
        $_POST['id'],
        $_POST['fecha'],
        $_POST['total_venta'],
        $_POST['id_cliente'],
        $_POST['id_empleado']
    );

    header("Location: implementaCRUDVentas.php?mensaje=modificado");
    exit();
}

/*
=====================================
BUSCADOR Y FILTROS
=====================================
Recibe datos de búsqueda y filtros
*/
$buscar = $_GET['buscar'] ?? "";

$filtroCliente = $_GET['cliente'] ?? "";
$filtroEmpleado = $_GET['empleado'] ?? "";
$filtroFecha = $_GET['fecha'] ?? "";
$filtroTotal = $_GET['total'] ?? "";

/*
=====================================
OBTENER DATOS DE LA BASE
=====================================
*/
$listaVentas = $objetoConexion->obtenerVentas();
$listaClientes = $objetoConexion->obtenerClientes();
$listaEmpleados = $objetoConexion->obtenerEmpleados();

// Estadísticas generales de ventas
$estadisticas = $objetoConexion->obtenerEstadisticas()->fetch_assoc();

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>CRUD Ventas</title>

<!-- Bootstrap para estilos rápidos -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
/* =========================
FONDO GENERAL
========================= */
body {
    background: linear-gradient(180deg, #E3F2FD, #F8FBFF); /* Degradado suave */
    color: #0D47A1;
    font-family: 'Segoe UI', sans-serif;
    font-weight: 600;
}

/* =========================
NAVBAR
========================= */
.navbar {
    background: linear-gradient(90deg, #4FC3F7, #0288D1);
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.navbar .navbar-brand {
    color: #fff !important;
    font-weight: 900;
    font-size: 1.4rem;
    text-transform: uppercase;
    letter-spacing: 1px;
}

/* BOTONES NAV */
.navbar .btn {
    background-color: rgba(255,255,255,0.25);
    color: #fff;
    font-weight: 800;
    border: none;
    transition: all 0.25s ease;
}

.navbar .btn:hover {
    background-color: #fff;
    color: #0288D1;
    transform: translateY(-1px);
}

.navbar .btn.active {
    background-color: #fff;
    color: #0288D1;
    font-weight: 900;
}

/* =========================
TÍTULOS
========================= */
h2 {
    color: #01579B;
    font-weight: 900;
    letter-spacing: 1px;
    text-transform: uppercase;
}

/* =========================
FORMULARIOS
========================= */
label {
    font-weight: 800;
    color: #01579B;
}

.form-control, .form-select {
    border: 2px solid #4FC3F7;
    font-weight: 700;
    transition: 0.2s;
}

.form-control:focus, .form-select:focus {
    border-color: #0288D1;
    box-shadow: 0 0 8px rgba(79,195,247,0.6);
}

/* =========================
BOTONES
========================= */
.btn {
    font-weight: 800;
    letter-spacing: 0.5px;
    transition: all 0.2s ease;
}

/* GUARDAR */
.btn-success {
    background: linear-gradient(90deg, #4FC3F7, #0288D1);
    border: none;
}

.btn-success:hover {
    background: linear-gradient(90deg, #29B6F6, #0277BD);
    transform: scale(1.03);
}

/* MODIFICAR */
.btn-warning {
    background: linear-gradient(90deg, #81D4FA, #0288D1);
    border: none;
    color: #fff;
}

/* ELIMINAR */
.btn-danger {
    background-color: #ff6b6b;
}

/* FILTRAR */
.btn-primary {
    background: linear-gradient(90deg, #0288D1, #01579B);
    border: none;
}

/* =========================
TABLA
========================= */
.table {
    background-color: #ffffff;
    border-radius: 10px;
    overflow: hidden;
}

/* ENCABEZADO */
.table th {
    background: linear-gradient(90deg, #0288D1, #01579B);
    color: #fff;
    text-align: center;
    font-weight: 900;
}

/* CELDAS */
.table td {
    text-align: center;
    font-weight: 600;
}

/* FILAS */
.table-striped > tbody > tr:nth-of-type(odd) {
    background-color: #E1F5FE;
}

.table-hover tbody tr:hover {
    background-color: #B3E5FC;
    transition: 0.2s;
}

/* =========================
DETALLES
========================= */
hr {
    border: 2px solid #4FC3F7;
}

/* =========================
EFECTO EXTRA (TOQUE PRO)
========================= */
.table:hover {
    box-shadow: 0 0 15px rgba(79,195,247,0.4);
}

.form-control:hover, .form-select:hover {
    box-shadow: 0 0 5px rgba(79,195,247,0.3);
}

</style>
</head>

<body class="container mt-4">

<!-- ===============================
MENU DE NAVEGACION DEL SISTEMA
Permite acceder fácilmente a las tablas
=============================== -->

<nav class="navbar px-3">

    <span class="navbar-brand">Sistema de Ventas</span>

    <div class="d-flex gap-2">

        <a href="MenuTablas.php" class="btn btn-outline-light">Inicio</a>

        <a href="implementaPanaderia.php?tabla=producto" class="btn btn-outline-light">Productos</a>

        <a href="implementaPanaderia.php?tabla=cliente" class="btn btn-outline-light">Clientes</a>

        <a href="implementaPanaderia.php?tabla=empleado" class="btn btn-outline-light">Empleados</a>

        <a href="implementaCRUDVentas.php" class="btn btn-outline-light active">Ventas</a>

        <a href="implementaCRUDDetalleVenta.php" class="btn btn-outline-light">Detalle Ventas</a>

        <a href="MenuTablas.php?logout=1" class="btn btn-danger">Cerrar Sesión</a>

    </div>

</nav>

<!-- ESTADÍSTICAS -->
<h2>Estadísticas de Ventas</h2>
<p>Total de ventas: <strong><?= $estadisticas['total_ventas'] ?></strong></p>
<p>Dinero total vendido: <strong>$<?= number_format($estadisticas['dinero_total'],2) ?></strong></p>
<p>Promedio por venta: <strong>$<?= number_format($estadisticas['promedio_venta'],2) ?></strong></p>

<hr>

<!-- MENSAJES DEL SISTEMA -->
<?php if(isset($_GET['mensaje'])) { ?>
<div class="alert alert-success">
<?php
if($_GET['mensaje']=="guardado"){ echo "Venta guardada correctamente."; }
if($_GET['mensaje']=="eliminado"){ echo "Venta eliminada correctamente."; }
if($_GET['mensaje']=="modificado"){ echo "Venta modificada correctamente."; }
?>
</div>
<?php } ?>

<!-- FORMULARIO DE VENTAS (Solo empleados) -->
<h2 class="mb-3">Registrar Venta</h2>
<?php if($rol == "empleado"){ ?>
<form method="POST" action="implementaCRUDVentas.php" class="row g-3">

<input type="hidden" name="id" value="<?= htmlspecialchars($ventaEditar['id_venta'] ?? '') ?>">

<!-- Fecha -->
<div class="col-md-3">
<label class="form-label">Fecha</label>
<input type="date" class="form-control" name="fecha" max="<?= date('Y-m-d') ?>" required
value="<?= htmlspecialchars($ventaEditar['fecha'] ?? '') ?>">
</div>

<!-- Total venta -->
<div class="col-md-3">
<label class="form-label">Total Venta</label>
<input type="number" step="0.01" class="form-control" name="total_venta" readonly
placeholder="Total calculado automáticamente"
value="<?= htmlspecialchars($ventaEditar['total_venta'] ?? '') ?>">
</div>

<!-- Cliente -->
<div class="col-md-3">
<label class="form-label">Cliente</label>
<select name="id_cliente" class="form-select" required>
<option value="">Seleccione cliente</option>
<?php while($c = $listaClientes->fetch_assoc()) { ?>
<option value="<?= $c['id_cliente'] ?>" <?= ($ventaEditar['id_cliente'] ?? '') == $c['id_cliente'] ? "selected" : "" ?>>
<?= htmlspecialchars($c['nombre']) ?>
</option>
<?php } ?>
</select>
</div>

<!-- Empleado -->
<div class="col-md-3">
<label class="form-label">Empleado</label>
<select name="id_empleado" class="form-select" required>
<option value="">Seleccione empleado</option>
<?php while($e = $listaEmpleados->fetch_assoc()) { ?>
<option value="<?= $e['id_empleado'] ?>" <?= ($ventaEditar['id_empleado'] ?? '') == $e['id_empleado'] ? "selected" : "" ?>>
<?= htmlspecialchars($e['nombre']) ?>
</option>
<?php } ?>
</select>
</div>

<!-- Botón guardar/modificar -->
<div class="col-12">
<?php if ($ventaEditar) { ?>
<button class="btn btn-warning" type="submit" name="modificar">Modificar</button>
<?php } else { ?>
<button class="btn btn-success" type="submit" name="guardar">Guardar</button>
<?php } ?>
</div>

</form>
<?php } ?>

<hr class="my-4">

<!-- LISTA DE VENTAS -->
<h2>Lista de Ventas</h2>

<!-- FORMULARIO DE FILTROS -->
<form method="GET" class="row g-3 mb-4">
<div class="col-md-3"><label>Cliente</label>
<input type="text" name="cliente" class="form-control" placeholder="Nombre del cliente"
value="<?= htmlspecialchars($_GET['cliente'] ?? '') ?>"></div>

<div class="col-md-3"><label>Empleado</label>
<input type="text" name="empleado" class="form-control" placeholder="Nombre del empleado"
value="<?= htmlspecialchars($_GET['empleado'] ?? '') ?>"></div>

<div class="col-md-2"><label>Fecha</label>
<input type="date" name="fecha" class="form-control"
value="<?= htmlspecialchars($_GET['fecha'] ?? '') ?>"></div>

<div class="col-md-2"><label>Total mínimo</label>
<input type="number" step="0.01" name="total" class="form-control" placeholder="0.00"
value="<?= htmlspecialchars($_GET['total'] ?? '') ?>"></div>

<div class="col-md-2 d-flex align-items-end">
<button class="btn btn-primary w-100">Filtrar</button>
</div>
</form>

<!-- TABLA DE VENTAS -->
<table class="table table-striped table-hover">
<tr>
<th>ID</th><th>Fecha</th><th>Total Venta</th><th>Cliente</th><th>Empleado</th><th>Edición</th>
</tr>

<!--Recorre todos los registros de ventas obtenidos de la base de datos-->
<?php while ($venta = $listaVentas->fetch_assoc()) {

/*
=====================================
APLICAR FILTROS DINÁMICOS
=====================================
Cada condición verifica si se ha ingresado un filtro 
y si el registro actual no coincide, se salta con 'continue'
*/

// Filtro por cliente: si se ingresó un texto y no coincide con el nombre del cliente, saltar esta venta
if ($filtroCliente && stripos($venta['nombre_cliente'], $filtroCliente) === false) continue;

// Filtro por empleado: si se ingresó un texto y no coincide con el nombre del empleado, saltar
if ($filtroEmpleado && stripos($venta['nombre_empleado'], $filtroEmpleado) === false) continue;

// Filtro por fecha: si se ingresó una fecha y no coincide exactamente, saltar
if ($filtroFecha && $venta['fecha'] != $filtroFecha) continue;

// Filtro por total de venta: si se ingresó un valor mínimo y la venta es menor, saltar
if ($filtroTotal && $venta['total_venta'] < $filtroTotal) continue;

/*
=====================================
IMPRIMIR FILA EN LA TABLA
=====================================
Si el registro pasó todos los filtros, se muestra
*/
echo "<tr>";
// Columna ID de venta: se agrega un prefijo 'VENTA-' y se rellena con ceros a la izquierda (3 dígitos)
echo "<td>VENTA-" . str_pad($venta['id_venta'],3,"0",STR_PAD_LEFT) . "</td>";
// Columna fecha de la venta
echo "<td>" . htmlspecialchars($venta['fecha']) . "</td>";
// Columna total de venta, formateado con 2 decimales
echo "<td>$" . number_format($venta['total_venta'],2) . "</td>";

// Columna cliente, se usa htmlspecialchars para prevenir inyección de HTML
echo "<td>" . htmlspecialchars($venta['nombre_cliente']) . "</td>";

// Columna empleado, también protegida con htmlspecialchars
echo "<td>" . htmlspecialchars($venta['nombre_empleado']) . "</td>";
?>

<td>
<?php if($rol == "empleado"){ ?>
<a class="btn btn-warning btn-sm" href="?editar=<?= $venta['id_venta'] ?>">Editar</a>
<a class="btn btn-danger btn-sm" href="?eliminar=<?= $venta['id_venta'] ?>" onclick="return confirm('¿Seguro que desea eliminar esta venta?')">Eliminar</a>
<?php } ?>
</td>

<?php
echo "</tr>";
} ?>
</table>

</body>
</html>

