<?php require_once 'config/db.php';
class Pedido
{
    public static function obtenerTodos($q = '')
    {
        $db = Conexion::conectar();
        $sql = "SELECT p.*, u.usuario, u.direccion FROM pedidos p JOIN usuarios u ON p.id_usuario=u.id";
        if ($q !== '') {
            $q = $db->real_escape_string($q);
            $sql .= " WHERE u.usuario LIKE '%$q%' OR p.id = '$q'";
        }
        $sql .= " ORDER BY p.fecha DESC";
        $res = $db->query($sql);
        $p = [];
        while ($f = $res->fetch_assoc()) $p[] = $f;
        return $p;
    }
    public static function obtenerPorUsuario($id_usuario)
    {
        $db = Conexion::conectar();
        $st = $db->prepare("SELECT p.*, u.direccion FROM pedidos p JOIN usuarios u ON p.id_usuario=u.id WHERE p.id_usuario=? ORDER BY p.fecha DESC");
        $st->bind_param("i", $id_usuario);
        $st->execute();
        $res = $st->get_result();
        $p = [];
        while ($f = $res->fetch_assoc()) $p[] = $f;
        return $p;
    }
    public static function actualizarEstado($id, $estado)
    {
        $db = Conexion::conectar();
        $st = $db->prepare("UPDATE pedidos SET estado=?, fecha_actualizacion=NOW() WHERE id=?");
        $st->bind_param("si", $estado, $id);
        return $st->execute();
    }
    public static function cancelar($id, $id_usuario)
    {
        $db = Conexion::conectar();
        $st = $db->prepare("UPDATE pedidos SET estado='Cancelado' WHERE id=? AND id_usuario=? AND estado IN ('Pendiente', 'Preparando')");
        $st->bind_param("ii", $id, $id_usuario);
        return $st->execute();
    }
    public static function obtenerPorId($id)
    {
        $db = Conexion::conectar();
        $s = $db->prepare("SELECT p.*, u.usuario, u.email, u.direccion, u.telefono, u.departamento, u.municipio FROM pedidos p JOIN usuarios u ON p.id_usuario=u.id WHERE p.id=?");
        $s->bind_param("i", $id);
        $s->execute();
        return $s->get_result()->fetch_assoc();
    }
    public static function obtenerDetalles($id_pedido)
    {
        $db = Conexion::conectar();
        $s = $db->prepare("SELECT d.*, p.nombre, p.imagen, (SELECT COUNT(*) FROM resenas r WHERE r.id_producto = d.id_producto AND r.id_usuario = (SELECT id_usuario FROM pedidos WHERE id = d.id_pedido LIMIT 1)) as ya_evaluado FROM detalles_pedido d JOIN productos p ON d.id_producto=p.id WHERE d.id_pedido=?");
        $s->bind_param("i", $id_pedido);
        $s->execute();
        $r = $s->get_result();
        $d = [];
        while ($f = $r->fetch_assoc()) $d[] = $f;
        return $d;
    }
}
