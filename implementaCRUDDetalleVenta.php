<?php
session_start(); // Inicia la sesión para poder manejar usuarios y roles

/*
=====================================
CONTROL DE ACCESO AL SISTEMA
=====================================
Verifica si el usuario ha iniciado sesión.
Si no existe la variable 'rol', se redirige
para evitar acceso no autorizado.
*/
if (!isset($_SESSION['rol'])) {
    header("Location: MenuTablas.php");
    exit(); // Detiene la ejecución por seguridad
}

/*
Se guarda el rol del usuario
Sirve para controlar permisos (empleado o cliente)
*/
$rol = $_SESSION['rol'];
$mensajeError = "";

/*
Activa errores (solo en desarrollo)
Permite detectar problemas fácilmente
*/
error_reporting(E_ALL);
ini_set('display_errors', 1);

/*
=====================================
CONEXIÓN A BASE DE DATOS
=====================================
Se importa la clase con la conexión y métodos CRUD
*/
require_once("conexionDetalleVentaCRUD.php");

/*
Se crea el objeto para usar funciones como:
insertar, eliminar, modificar, consultar
*/
$objetoConexion = new claseConexionDetalleVenta();


/*
=====================================
GUARDAR DETALLE DE VENTA
=====================================
Inserta un producto dentro de una venta
Solo empleados pueden hacerlo
*/
if (isset($_POST['guardar']) && $rol == "empleado") {

    if(empty($_POST['id_venta'])){
        die("Error: debe seleccionar una venta.");
    }

    if(empty($_POST['id_producto'])){
        die("Error: debe seleccionar un producto.");
    }

    if($_POST['cantidad'] <= 0){
        die("Error: la cantidad debe ser mayor a 0.");
    }

    $idProducto = $_POST['id_producto'];
    $cantidadVenta = $_POST['cantidad'];

    /* =========================
       🔍 OBTENER STOCK ACTUAL
    ========================= */
    $conexion = new mysqli("localhost", "root", "loonaxmax", "Panaderia", 3308);

    $stmt = $conexion->prepare("SELECT cantidad_producto FROM producto WHERE id_producto = ?");
    $stmt->bind_param("i", $idProducto);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $fila = $resultado->fetch_assoc();

    if(!$fila){
        die("Error: producto no encontrado.");
    }

    $stock = $fila['cantidad_producto'];

    /* =========================
       🚫 VALIDAR STOCK
    ========================= */
   if ($cantidadVenta > $stock) {
    $mensajeError = "No hay suficiente stock disponible 😢";
    } else {

    /* =========================
       📉 ACTUALIZAR STOCK
    ========================= */
    $nuevoStock = $stock - $cantidadVenta;

    $stmt = $conexion->prepare("UPDATE producto SET cantidad_producto = ? WHERE id_producto = ?");
    $stmt->bind_param("ii", $nuevoStock, $idProducto);
    $stmt->execute();

    /* =========================
       💾 INSERTAR DETALLE
    ========================= */
    $objetoConexion->insertar(
        $_POST['id_venta'],
        $_POST['id_producto'],
        $_POST['cantidad'],
        $_POST['subtotal']
    );

    $objetoConexion->calcularTotalVenta($_POST['id_venta']);

    header("Location: implementaCRUDDetalleVenta.php?mensaje=guardado");
    exit();
    }
}


/*
=====================================
ELIMINAR DETALLE
=====================================
Elimina un producto de una venta
*/
if (isset($_GET['eliminar']) && $rol == "empleado") {

    /*
    Se obtiene el detalle antes de eliminar
    para saber a qué venta pertenece
    */
    $detalle = $objetoConexion->seleccionarDetalle($_GET['eliminar']);
    $fila = $detalle->fetch_assoc();

    $id_venta = $fila['id_venta'];

    /* Se elimina el registro */
    $objetoConexion->eliminar($_GET['eliminar']);

    /*
    Se recalcula el total porque cambió la venta
    */
    $objetoConexion->calcularTotalVenta($id_venta);

    header("Location: implementaCRUDDetalleVenta.php?mensaje=eliminado");
    exit();
}


/*
=====================================
EDITAR DETALLE
=====================================
Carga datos para modificar en el formulario
*/
$detalleEditar = null;

if (isset($_GET['editar']) && $rol == "empleado") {

    $resultado = $objetoConexion->seleccionarDetalle($_GET['editar']);

    // Verifica que exista el registro
    if ($resultado && $resultado->num_rows > 0) {
        $detalleEditar = $resultado->fetch_assoc();
    }
}


/*
=====================================
MODIFICAR DETALLE
=====================================
Actualiza un registro existente
*/
if (isset($_POST['modificar']) && $rol == "empleado") {

    if($_POST['cantidad'] <= 0){
        die("Error: la cantidad debe ser mayor a 0.");
    }

    $conexion = $objetoConexion->obtenerConexion();

    $idDetalle = $_POST['id'];
    $idProducto = $_POST['id_producto'];
    $cantidadNueva = $_POST['cantidad'];

    /* =========================
       🔍 OBTENER CANTIDAD ANTERIOR
    ========================= */
    $detalle = $objetoConexion->seleccionarDetalle($idDetalle);
    $filaDetalle = $detalle->fetch_assoc();

    $cantidadAnterior = $filaDetalle['cantidad'];

    /* =========================
       🔍 OBTENER STOCK ACTUAL
    ========================= */
    $stmt = $conexion->prepare("SELECT cantidad_producto FROM producto WHERE id_producto = ?");
    $stmt->bind_param("i", $idProducto);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $fila = $resultado->fetch_assoc();

    $stock = $fila['cantidad_producto'];

    /* =========================
       ♻️ DEVOLVER STOCK ANTERIOR
    ========================= */
    $stockReal = $stock + $cantidadAnterior;

    /* =========================
       🚫 VALIDAR NUEVO STOCK
    ========================= */
    if ($cantidadNueva > $stockReal) {
    $mensajeError = "No hay suficiente stock disponible 😢";
    } else {

    /* =========================
       📉 ACTUALIZAR STOCK FINAL
    ========================= */
    $nuevoStock = $stockReal - $cantidadNueva;

    $stmt = $conexion->prepare("UPDATE producto SET cantidad_producto = ? WHERE id_producto = ?");
    $stmt->bind_param("ii", $nuevoStock, $idProducto);
    $stmt->execute();

    /* =========================
       💾 ACTUALIZAR DETALLE
    ========================= */
    $objetoConexion->modificar(
        $_POST['id'],
        $_POST['id_venta'],
        $_POST['id_producto'],
        $_POST['cantidad'],
        $_POST['subtotal']
    );

    $objetoConexion->calcularTotalVenta($_POST['id_venta']);

    header("Location: implementaCRUDDetalleVenta.php?mensaje=modificado");
    exit();
    }
}


/*
=====================================
FILTROS DE BUSQUEDA
=====================================
Permiten buscar información específica
*/
$filtroProducto = $_GET['producto'] ?? "";
$filtroVenta = $_GET['venta'] ?? "";
$filtroCantidad = $_GET['cantidad'] ?? "";


/*
=====================================
OBTENER DATOS
=====================================
Se obtienen los registros desde la base de datos
*/
$listaDetalles = $objetoConexion->obtenerDetalles();
$listaVentas = $objetoConexion->obtenerVentas();
$listaProductos = $objetoConexion->obtenerProductos();

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>CRUD Detalle Venta</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>

/*
=====================================
ESTILO VISUAL
=====================================
Diseño claro para mejor visibilidad
en exposición o proyector
*/

body {
    background-color: #F8FBFF !important;
    font-family: 'Segoe UI', sans-serif;
    font-weight: 600;
}

/* NAVBAR */
.navbar {
    background: linear-gradient(90deg, #4FC3F7, #0288D1) !important;
}

.navbar-brand {
    color: #fff !important;
    font-weight: 900;
    font-size: 1.4rem;
}

.navbar .btn {
    background-color: rgba(255,255,255,0.3) !important;
    color: #fff !important;
    font-weight: 800;
}

.navbar .btn:hover {
    background-color: #fff !important;
    color: #0288D1 !important;
}

/* TITULOS */
h2 {
    color: #01579B;
    font-weight: 900;
}

/* FORMULARIOS */
label {
    font-weight: 800;
}

.form-control, .form-select {
    border: 2px solid #4FC3F7 !important;
    font-weight: 700;
}

.form-control:focus, .form-select:focus {
    border-color: #0288D1 !important;
    box-shadow: 0 0 5px #4FC3F7 !important;
}

/* BOTONES */
.btn {
    font-weight: 800;
}

.btn-success {
    background-color: #4FC3F7 !important;
    border: none;
}

.btn-warning {
    background-color: #0288D1 !important;
    color: #fff !important;
    border: none;
}

.btn-danger {
    background-color: #ff6b6b !important;
}

.btn-primary {
    background-color: #0288D1 !important;
}

/* TABLA */
.table th {
    background-color: #0288D1 !important;
    color: #fff !important;
    font-weight: 900;
    text-align: center;
}

.table td {
    font-weight: 700;
    text-align: center;
}

.table-striped > tbody > tr:nth-of-type(odd) {
    background-color: #E1F5FE !important;
}

.table-hover tbody tr:hover {
    background-color: #B3E5FC !important;
}

</style>

</head>

<body class="container mt-4">

<!-- MENÚ DE NAVEGACIÓN -->
<nav class="navbar px-3">

    <span class="navbar-brand">Sistema de Ventas</span>

    <div class="d-flex gap-2">

        <!-- Navegación entre módulos -->
        <a href="MenuTablas.php" class="btn btn-outline-light">Inicio</a>

        <a href="implementaPanaderia.php?tabla=producto" class="btn btn-outline-light">Productos</a>

        <a href="implementaPanaderia.php?tabla=cliente" class="btn btn-outline-light">Clientes</a>

        <a href="implementaPanaderia.php?tabla=empleado" class="btn btn-outline-light">Empleados</a>

        <a href="implementaCRUDVentas.php" class="btn btn-outline-light">Ventas</a>

        <a href="implementaCRUDDetalleVenta.php" class="btn btn-outline-light active">Detalle Ventas</a>

        <!-- Cerrar sesión -->
        <a href="MenuTablas.php?logout=1" class="btn btn-danger">Cerrar Sesión</a>

    </div>

</nav>

<h2 class="mb-3">Registrar Detalle de Venta</h2>
<?php if(!empty($mensajeError)) { ?>
    <div class="alert alert-danger">
        <?= $mensajeError ?>
    </div>
<?php } ?>

<?php
// Solo empleados pueden ver el formulario
if($rol == "empleado"){
?>

<form method="POST" action="implementaCRUDDetalleVenta.php" class="row g-3">

<input type="hidden" name="id"
value="<?= htmlspecialchars($detalleEditar['id_detalle'] ?? '') ?>">

<!-- VENTA -->
<div class="col-md-3">
<label class="form-label">Venta</label>

<select name="id_venta" class="form-select" required>

<option value="">Seleccione venta</option>

<?php while($v = $listaVentas->fetch_assoc()) { ?>

<option value="<?= $v['id_venta'] ?>"
<?= ($detalleEditar['id_venta'] ?? '') == $v['id_venta'] ? "selected" : "" ?>>

Venta #<?= $v['id_venta'] ?>

</option>

<?php } ?>

</select>
</div>

<!-- PRODUCTO -->
<div class="col-md-3">
<label class="form-label">Producto</label>

<select name="id_producto" class="form-select" required>

<option value="">Seleccione producto</option>

<?php while($p = $listaProductos->fetch_assoc()) { ?>

<option value="<?= $p['id_producto'] ?>"
data-precio="<?= $p['precio'] ?>"
<?= ($detalleEditar['id_producto'] ?? '') == $p['id_producto'] ? "selected" : "" ?>>

<?= htmlspecialchars($p['nombre']) ?>

</option>

<?php } ?>

</select>
</div>

<!-- CANTIDAD -->
<div class="col-md-3">
<label class="form-label">Cantidad</label>

<input type="number"
class="form-control"
name="cantidad"
required
value="<?= htmlspecialchars($detalleEditar['cantidad'] ?? '') ?>">
</div>

<!-- SUBTOTAL -->
<div class="col-md-3">
<label class="form-label">Subtotal</label>

<input type="number"
step="0.01"
class="form-control"
name="subtotal"
readonly
value="<?= htmlspecialchars($detalleEditar['subtotal'] ?? '') ?>">
</div>

<div class="col-12">

<?php if ($detalleEditar) { ?>

<button class="btn btn-warning" type="submit" name="modificar">
Modificar
</button>

<?php } else { ?>

<button class="btn btn-success" type="submit" name="guardar">
Guardar
</button>

<?php } ?>

</div>

</form>

<?php } ?>

<hr class="my-4">

<h2>Lista de Detalles de Venta</h2>

<!-- FILTROS -->
<form method="GET" class="row g-3 mb-4">

<div class="col-md-3">
<label>Producto</label>
<input type="text" name="producto" class="form-control"
value="<?= htmlspecialchars($_GET['producto'] ?? '') ?>">
</div>

<div class="col-md-3">
<label>ID Venta</label>
<input type="number" name="venta" class="form-control"
value="<?= htmlspecialchars($_GET['venta'] ?? '') ?>">
</div>

<div class="col-md-3">
<label>Cantidad mínima</label>
<input type="number" name="cantidad" class="form-control"
value="<?= htmlspecialchars($_GET['cantidad'] ?? '') ?>">
</div>

<div class="col-md-3 d-flex align-items-end">
<button class="btn btn-primary w-100">Filtrar</button>
</div>

</form>

<table class="table table-striped table-hover">

<tr>
<th>ID</th>
<th>Venta</th>
<th>Producto</th>
<th>Cantidad</th>
<th>Subtotal</th>
<th>Edición</th>
</tr>

<?php

while ($detalle = $listaDetalles->fetch_assoc()) {

/* aplicar filtros dinámicos */

if ($filtroProducto && stripos($detalle['nombre_producto'], $filtroProducto) === false) {
continue;
}

if ($filtroVenta && $detalle['id_venta'] != $filtroVenta) {
continue;
}

if ($filtroCantidad && $detalle['cantidad'] < $filtroCantidad) {
continue;
}

echo "<tr>";

echo "<td>" . htmlspecialchars($detalle['id_detalle']) . "</td>";
echo "<td>Venta #" . htmlspecialchars($detalle['id_venta']) . "</td>";
echo "<td>" . htmlspecialchars($detalle['nombre_producto']) . "</td>";
echo "<td>" . htmlspecialchars($detalle['cantidad']) . "</td>";
echo "<td>$" . number_format($detalle['subtotal'],2) . "</td>";

?>

<td>

<?php if($rol == "empleado"){ ?>

<a class="btn btn-warning btn-sm"
href="?editar=<?= $detalle['id_detalle'] ?>">
Editar
</a>

<a class="btn btn-danger btn-sm"
href="?eliminar=<?= $detalle['id_detalle'] ?>"
onclick="return confirm('¿Desea eliminar el detalle?')">
Eliminar
</a>

<?php } ?>

</td>

<?php

echo "</tr>";

}

?>

</table>

<!-- SCRIPT -->
<script>

/*
Este script calcula automáticamente el subtotal
sin necesidad de recargar la página
*/

const producto = document.querySelector("select[name='id_producto']");
const cantidad = document.querySelector("input[name='cantidad']");
const subtotal = document.querySelector("input[name='subtotal']");

function calcularSubtotal(){

const precio = producto.options[producto.selectedIndex].dataset.precio;
const cant = cantidad.value;

// Multiplica precio por cantidad
if(precio && cant){
subtotal.value = (precio * cant).toFixed(2);
}

}

// Eventos que activan el cálculo en tiempo real
producto.addEventListener("change", calcularSubtotal);
cantidad.addEventListener("input", calcularSubtotal);

</script>

</body>
</html>