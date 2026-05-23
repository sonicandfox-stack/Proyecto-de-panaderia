<?php
class claseConexionDetalleVenta {

    private $host = "localhost";
    private $usuario = "root";
    private $password = "loonaxmax";
    private $bd = "Panaderia";
    private $puerto = "3308";
    private $conexion;

    public function __construct()
    {
        $this->conexion = new mysqli(
            $this->host,
            $this->usuario,
            $this->password,
            $this->bd,
            $this->puerto
        );

        if ($this->conexion->connect_error) {
            die("Error de conexion: " . $this->conexion->connect_error);
        }
    }
    public function obtenerConexion() {
    return $this->conexion;
    }

    /* ==============================
       OBTENER LISTA DE DETALLES
    ============================== */
    public function obtenerDetalles()
    {
        return $this->conexion->query(
            "SELECT d.*, 
            v.id_venta,
            p.nombre AS nombre_producto
            FROM DetalleVenta d
            INNER JOIN Venta v ON d.id_venta = v.id_venta
            INNER JOIN Producto p ON d.id_producto = p.id_producto
            ORDER BY d.id_detalle ASC"
        );
    }

    /* ==============================
       OBTENER VENTAS
    ============================== */
    public function obtenerVentas()
    {
        return $this->conexion->query(
            "SELECT * FROM Venta ORDER BY id_venta ASC"
        );
    }

    /* ==============================
       OBTENER PRODUCTOS
    ============================== */
    public function obtenerProductos()
    {
        return $this->conexion->query(
            "SELECT * FROM Producto 
            WHERE cantidad_producto > 0 
            ORDER BY id_producto ASC"
        );
    }

    /* ==============================
       INSERTAR DETALLE
    ============================== */
    public function insertar($id_venta, $id_producto, $cantidad, $subtotal)
    {
        $id_venta = intval($id_venta);
        $id_producto = intval($id_producto);
        $cantidad = intval($cantidad);
        $subtotal = floatval($subtotal);

        return $this->conexion->query(
            "INSERT INTO DetalleVenta (id_venta,id_producto,cantidad,subtotal)
            VALUES ($id_venta,$id_producto,$cantidad,$subtotal)"
        );
    }

    /* ==============================
       ELIMINAR DETALLE
    ============================== */
    public function eliminar($id)
    {
        $id = intval($id);

        return $this->conexion->query(
            "DELETE FROM DetalleVenta WHERE id_detalle=$id"
        );
    }

    /* ==============================
       SELECCIONAR DETALLE
    ============================== */
    public function seleccionarDetalle($id)
    {
        $id = intval($id);

        return $this->conexion->query(
            "SELECT * FROM DetalleVenta WHERE id_detalle=$id"
        );
    }

    /* ==============================
       MODIFICAR DETALLE
    ============================== */
    public function modificar($id,$id_venta,$id_producto,$cantidad,$subtotal)
    {
        $id = intval($id);
        $id_venta = intval($id_venta);
        $id_producto = intval($id_producto);
        $cantidad = intval($cantidad);
        $subtotal = floatval($subtotal);

        return $this->conexion->query(
            "UPDATE DetalleVenta SET
            id_venta=$id_venta,
            id_producto=$id_producto,
            cantidad=$cantidad,
            subtotal=$subtotal
            WHERE id_detalle=$id"
        );
    }

    public function calcularTotalVenta($id_venta)
    {
        /* Convertimos el id de la venta a número entero.
        intval() evita errores y ayuda a prevenir
        problemas de seguridad como inyección SQL.
        */
        $id_venta = intval($id_venta);

        /*Esta consulta suma todos los subtotales de los productos
        que pertenecen a la venta seleccionada.*/
        /* SUMAR SUBTOTALES */
        $consulta = $this->conexion->query(
            "SELECT SUM(subtotal) AS total
             FROM DetalleVenta
             WHERE id_venta = $id_venta"
        );
 
        //Convierte el resultado de la consulta en un arreglo asociativo.
        $fila = $consulta->fetch_assoc();

        /* SI NO HAY PRODUCTOS EL TOTAL ES 0 */
        /*Si una venta no tiene productos,SUM() devuelve NULL.
        Entonces usamos:?? 0 para que el total sea 0 en lugar de NULL.*/ 
        $total = $fila['total'] ?? 0;

        /*Ahora guardamos el total calculado dentro de la tabla Venta.
        Esto mantiene actualizado el campo: total_venta*/
        /* ACTUALIZAR TOTAL EN TABLA VENTA */
        $this->conexion->query(
            "UPDATE Venta
             SET total_venta = $total
             WHERE id_venta = $id_venta"
        );

    }

}
?>