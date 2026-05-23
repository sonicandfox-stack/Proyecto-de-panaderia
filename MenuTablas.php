<?php
session_start();

/*
=====================================
PROCESAR LOGIN
=====================================
*/
if(isset($_POST['login'])){

    $usuario = $_POST['usuario'];
    $password = $_POST['password'];

    if($usuario == "empleado" && $password == "123"){
        $_SESSION['rol'] = "empleado";
        $_SESSION['usuario'] = "Empleado";
        header("Location: MenuTablas.php");
        exit();
    }
    elseif($usuario == "cliente" && $password == "123"){
        $_SESSION['rol'] = "cliente";
        $_SESSION['usuario'] = "Cliente";
        header("Location: MenuTablas.php");
        exit();
    }
    else{
        $error = "Usuario o contraseña incorrectos";
    }
}

if(isset($_GET['logout'])){
    session_destroy();
    header("Location: MenuTablas.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<title>Menu del Sistema</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>

/* =========================
FONDO
========================= */
body {
    background: linear-gradient(180deg, #E3F2FD, #F8FBFF);
    font-family: 'Segoe UI', sans-serif;
}

/* =========================
TÍTULO
========================= */
h1 {
    text-align: center;
    font-weight: 900;
    color: #01579B;
    margin-bottom: 30px;
    text-transform: uppercase;
}

/* =========================
CARD LOGIN / CONTENIDO
========================= */
.card {
    border: none;
    border-radius: 15px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}

/* =========================
BOTONES
========================= */
.btn {
    font-weight: 700;
    letter-spacing: 0.5px;
}

.btn-primary {
    background: linear-gradient(90deg, #4FC3F7, #0288D1);
    border: none;
}

.btn-primary:hover {
    background: linear-gradient(90deg, #29B6F6, #0277BD);
}

.btn-success {
    background-color: #4FC3F7;
    border: none;
}

.btn-warning {
    background-color: #0288D1;
    color: #fff;
    border: none;
}

.btn-danger {
    background-color: #ff6b6b;
    border: none;
}

/* =========================
MENÚ (CARDS)
========================= */
.menu-card {
    padding: 20px;
    border-radius: 15px;
    background: white;
    text-align: center;
    transition: 0.3s;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.menu-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(79,195,247,0.4);
}

.menu-card h5 {
    font-weight: 800;
    color: #0288D1;
}

/* =========================
CONTENEDOR
========================= */
.container {
    max-width: 900px;
}

</style>

</head>

<body class="container mt-5">

<h1>Menú del Sistema</h1>

<?php if(!isset($_SESSION['rol'])){ ?>

<div class="card p-4 mx-auto" style="max-width: 400px;">

<h4 class="mb-3 text-center">Iniciar Sesión</h4>

<?php if(isset($error)){ ?>
<div class="alert alert-danger"><?= $error ?></div>
<?php } ?>

<form method="POST">

<div class="mb-3">
<label>Usuario</label>
<input type="text" name="usuario" class="form-control" required>
</div>

<div class="mb-3">
<label>Contraseña</label>
<input type="password" name="password" class="form-control" required>
</div>

<button class="btn btn-primary w-100" name="login">Entrar</button>

</form>

</div>

<?php } else { ?>

<div class="alert alert-success text-center">
Bienvenido <?= $_SESSION['usuario'] ?> (<?= $_SESSION['rol'] ?>)
</div>

<?php if($_SESSION['rol']=="empleado"){ ?>
<div class="alert alert-info text-center">
Modo Administrador
</div>
<?php } ?>

<?php if($_SESSION['rol']=="cliente"){ ?>
<div class="alert alert-warning text-center">
Modo Cliente
</div>
<?php } ?>

<div class="text-center mb-4">
<a href="?logout=1" class="btn btn-danger">Cerrar sesión</a>
</div>

<div class="row g-3">

<?php if($_SESSION['rol']=="empleado"){ ?>

<div class="col-md-4">
<a href="implementaCRUDVentas.php">
<div class="menu-card">
<h5>Ventas</h5>
<p>Gestionar ventas</p>
</div>
</a>
</div>

<div class="col-md-4">
<a href="implementaCRUDDetalleVenta.php">
<div class="menu-card">
<h5>Detalle Ventas</h5>
<p>Ver detalles</p>
</div>
</a>
</div>

<div class="col-md-4">
<a href="implementaPanaderia.php?tabla=producto">
<div class="menu-card">
<h5>Productos</h5>
<p>Administrar productos</p>
</div>
</a>
</div>

<div class="col-md-4">
<a href="implementaPanaderia.php?tabla=cliente">
<div class="menu-card">
<h5>Clientes</h5>
<p>Gestionar clientes</p>
</div>
</a>
</div>

<div class="col-md-4">
<a href="implementaPanaderia.php?tabla=empleado">
<div class="menu-card">
<h5>Empleados</h5>
<p>Administrar empleados</p>
</div>
</a>
</div>

<?php } ?>

<?php if($_SESSION['rol']=="cliente"){ ?>

<div class="col-md-4">
<a href="implementaPanaderia.php?tabla=producto">
<div class="menu-card">
<h5>Productos</h5>
</div>
</a>
</div>

<div class="col-md-4">
<a href="implementaCRUDVentas.php">
<div class="menu-card">
<h5>Ventas</h5>
</div>
</a>
</div>

<div class="col-md-4">
<a href="implementaCRUDDetalleVenta.php">
<div class="menu-card">
<h5>Detalle</h5>
</div>
</a>
</div>

<?php } ?>

</div>

<?php } ?>

</body>
</html>