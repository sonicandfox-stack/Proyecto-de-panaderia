<?php
class claseConexionVentas {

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

    public function obtenerVentas()
    {
        return $this->conexion->query(
            "SELECT v.*, 
            c.nombre AS nombre_cliente,
             e.nombre AS nombre_empleado
             FROM Venta v
             INNER JOIN Cliente c
                ON v.id_cliente = c.id_cliente
             INNER JOIN Empleado e
                ON v.id_empleado = e.id_empleado
             ORDER BY v.id_venta ASC"
        );
    }

    public function obtenerClientes()
    {
        return $this->conexion->query(
            "SELECT * FROM Cliente ORDER BY id_cliente ASC"
        );
    }

    public function obtenerEmpleados()
    {
        return $this->conexion->query(
            "SELECT * FROM Empleado ORDER BY id_empleado ASC"
        );
    }


    public function insertar($fecha, $total_venta, $id_cliente, $id_empleado)
    {
        $total_venta = floatval($total_venta);
        $id_cliente = intval($id_cliente);
        $id_empleado = intval($id_empleado);

        return $this->conexion->query(
            "INSERT INTO Venta (fecha, total_venta, id_cliente, id_empleado)
             VALUES ('$fecha', $total_venta, $id_cliente, $id_empleado)"
        );
    }

    public function eliminar($id)
    {
        $id = intval($id);

        return $this->conexion->query(
            "DELETE FROM Venta WHERE id_venta=$id"
        );
    }


    public function seleccionarVenta($id)
    {
        $id = intval($id);

        return $this->conexion->query(
            "SELECT * FROM Venta WHERE id_venta=$id"
        );
    }


    public function modificar($id, $fecha, $total_venta, $id_cliente, $id_empleado)
    {
        $id = intval($id);
        $total_venta = floatval($total_venta);
        $id_cliente = intval($id_cliente);
        $id_empleado = intval($id_empleado);

        return $this->conexion->query(
            "UPDATE Venta SET
                fecha='$fecha',
                total_venta=$total_venta,
                id_cliente=$id_cliente,
                id_empleado=$id_empleado
             WHERE id_venta=$id"
        );
    }


    public function obtenerEstadisticas()
    {
        return $this->conexion->query(
        "SELECT 
        COUNT(*) AS total_ventas,
        SUM(total_venta) AS dinero_total,
        AVG(total_venta) AS promedio_venta
        FROM Venta"
        );
    }
}
?>
