<?php
class ClasePanaderia{

    private $host = "localhost";
    private $usuario = "root";
    private $password = "loonaxmax";
    private $bd = "Panaderia";
    private $puerto = 3308;
    private $conexion;

    /* */
    public function __construct()
    {
        $this->conexion = new mysqli($this->host, $this->usuario, $this->password, $this->bd, $this->puerto);
        if($this->conexion->connect_error)
            {
                die("error de conexion:". $this->conexion->connect_error);
            }
    }

   public function insertar($tabla, $datos) {
    $campos = implode(",", array_keys($datos));
    $valores = "'" . implode("','", array_values($datos)) . "'";
    $sql = "INSERT INTO $tabla ($campos) VALUES ($valores)";

    if (!$this->conexion->query($sql)) {
        die("Error en INSERT: " . $this->conexion->error);
    }

    return true;
}

    public function seleccionar($tabla) {
        return $this->conexion->query("SELECT * FROM $tabla");
    }

    public function eliminar($tabla, $idCampo, $id) {
        return $this->conexion->query("DELETE FROM $tabla WHERE $idCampo='$id'");
    }

    public function modificar($tabla, $datos, $idCampo, $id) {
        $set = "";
        foreach ($datos as $campo => $valor) {
            $set .= "$campo='$valor',";
        }
        $set = rtrim($set, ",");
        return $this->conexion->query("UPDATE $tabla SET $set WHERE $idCampo='$id'");
    }
}
?>