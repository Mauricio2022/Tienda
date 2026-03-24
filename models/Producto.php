<?php require_once 'config/db.php';
class Producto
{
    public static function obtenerTodos($q = '', $cat = 0, $orden = 'reciente', $id_usuario = 0)
    {
        $db = Conexion::conectar();
        $sql = "SELECT p.*, c.nombre as categoria, IFNULL(AVG(r.calificacion), 0) as promedio_estrellas, COUNT(r.id) as total_resenas, (SELECT COUNT(*) FROM favoritos WHERE id_producto = p.id AND id_usuario = ?) as es_favorito FROM productos p LEFT JOIN categorias c ON p.id_categoria = c.id LEFT JOIN resenas r ON p.id = r.id_producto WHERE 1=1";
        $tipos = "i";
        $params = [$id_usuario];
        if ($q !== '') {
            $sql .= " AND (p.nombre LIKE ? OR p.descripcion LIKE ?)";
            $like = "%" . $q . "%";
            $tipos .= "ss";
            $params[] = $like;
            $params[] = $like;
        }
        if ($cat > 0) {
            $sql .= " AND p.id_categoria = ?";
            $tipos .= "i";
            $params[] = $cat;
        }
        $sql .= " GROUP BY p.id";
        if ($orden == 'precio_asc') $sql .= " ORDER BY p.precio ASC";
        else if ($orden == 'precio_desc') $sql .= " ORDER BY p.precio DESC";
        else $sql .= " ORDER BY p.id DESC";
        $st = $db->prepare($sql);
        if (!empty($params)) $st->bind_param($tipos, ...$params);
        $st->execute();
        $res = $st->get_result();
        $p = [];
        while ($f = $res->fetch_assoc()) $p[] = $f;
        return $p;
    }
    public static function obtenerPorId($id)
    {
        $db = Conexion::conectar();
        $s = $db->prepare("SELECT p.*, c.nombre as categoria, IFNULL(AVG(r.calificacion), 0) as promedio_estrellas, COUNT(r.id) as total_resenas FROM productos p LEFT JOIN categorias c ON p.id_categoria = c.id LEFT JOIN resenas r ON p.id = r.id_producto WHERE p.id=? GROUP BY p.id");
        $s->bind_param("i", $id);
        $s->execute();
        return $s->get_result()->fetch_assoc();
    }
    public static function obtenerSimilares($id_cat, $id_prod, $limite = 4)
    {
        $db = Conexion::conectar();
        $s = $db->prepare("SELECT p.*, c.nombre as categoria, IFNULL(AVG(r.calificacion), 0) as promedio_estrellas, COUNT(r.id) as total_resenas FROM productos p LEFT JOIN categorias c ON p.id_categoria = c.id LEFT JOIN resenas r ON p.id = r.id_producto WHERE p.id_categoria=? AND p.id!=? GROUP BY p.id ORDER BY RAND() LIMIT ?");
        $s->bind_param("iii", $id_cat, $id_prod, $limite);
        $s->execute();
        $r = $s->get_result();
        $p = [];
        while ($f = $r->fetch_assoc()) $p[] = $f;
        return $p;
    }
    public static function obtenerCategorias()
    {
        $db = Conexion::conectar();
        $res = $db->query("SELECT * FROM categorias ORDER BY nombre ASC");
        $c = [];
        while ($f = $res->fetch_assoc()) $c[] = $f;
        return $c;
    }
    public static function crear($c, $n, $d, $p, $pa, $s, $i1, $i2, $i3, $i4, $i5)
    {
        $db = Conexion::conectar();
        $st = $db->prepare("INSERT INTO productos (id_categoria,nombre,descripcion,precio,precio_anterior,stock,imagen,imagen2,imagen3,imagen4,imagen5) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
        $st->bind_param("issddisssss", $c, $n, $d, $p, $pa, $s, $i1, $i2, $i3, $i4, $i5);
        return $st->execute();
    }
    public static function actualizar($id, $c, $n, $d, $p, $pa, $s, $i1, $i2, $i3, $i4, $i5)
    {
        $db = Conexion::conectar();
        $st = $db->prepare("UPDATE productos SET id_categoria=?, nombre=?, descripcion=?, precio=?, precio_anterior=?, stock=?, imagen=?, imagen2=?, imagen3=?, imagen4=?, imagen5=? WHERE id=?");
        $st->bind_param("issddisssssi", $c, $n, $d, $p, $pa, $s, $i1, $i2, $i3, $i4, $i5, $id);
        return $st->execute();
    }
    public static function eliminar($id)
    {
        $db = Conexion::conectar();
        $st = $db->prepare("DELETE FROM productos WHERE id=?");
        $st->bind_param("i", $id);
        return $st->execute();
    }
    public static function yaReseno($prod_id, $user_id)
    {
        $db = Conexion::conectar();
        $st = $db->prepare("SELECT id FROM resenas WHERE id_producto=? AND id_usuario=?");
        $st->bind_param("ii", $prod_id, $user_id);
        $st->execute();
        return $st->get_result()->num_rows > 0;
    }

    public static function obtenerResenasPorPedido($id_pedido, $id_usuario)
    {
        $db = Conexion::conectar();
        $st = $db->prepare(
            "SELECT d.id_producto FROM detalles_pedido d
             WHERE d.id_pedido = ?"
        );
        $st->bind_param("i", $id_pedido);
        $st->execute();
        $prods = $st->get_result()->fetch_all(MYSQLI_ASSOC);

        $resultado = [];
        foreach($prods as $p) {
            $st2 = $db->prepare("SELECT id FROM resenas WHERE id_producto=? AND id_usuario=?");
            $st2->bind_param("ii", $p['id_producto'], $id_usuario);
            $st2->execute();
            $resultado[$p['id_producto']] = $st2->get_result()->num_rows > 0;
        }
        return $resultado; // [id_producto => true/false]
    }

    public static function agregarResena($prod_id, $user_id, $calificacion, $comentario)
    {
        $db = Conexion::conectar();
        $st = $db->prepare("INSERT INTO resenas (id_producto, id_usuario, calificacion, comentario) VALUES (?, ?, ?, ?)");
        $st->bind_param("iiis", $prod_id, $user_id, $calificacion, $comentario);
        return $st->execute();
    }
    public static function toggleFavorito($id_prod, $id_user)
    {
        $db = Conexion::conectar();
        $c = $db->prepare("SELECT id FROM favoritos WHERE id_producto=? AND id_usuario=?");
        $c->bind_param("ii", $id_prod, $id_user);
        $c->execute();
        $res = $c->get_result();
        if ($res->num_rows > 0) {
            $d = $db->prepare("DELETE FROM favoritos WHERE id_producto=? AND id_usuario=?");
            $d->bind_param("ii", $id_prod, $id_user);
            $d->execute();
            return 'removido';
        } else {
            $i = $db->prepare("INSERT INTO favoritos (id_producto, id_usuario) VALUES (?,?)");
            $i->bind_param("ii", $id_prod, $id_user);
            $i->execute();
            return 'agregado';
        }
    }
    public static function obtenerMisFavoritos($id_usuario)
    {
        $db = Conexion::conectar();
        $s = $db->prepare("SELECT p.*, c.nombre as categoria, IFNULL(AVG(r.calificacion), 0) as promedio_estrellas, COUNT(r.id) as total_resenas, 1 as es_favorito FROM productos p JOIN favoritos f ON p.id = f.id_producto LEFT JOIN categorias c ON p.id_categoria = c.id LEFT JOIN resenas r ON p.id = r.id_producto WHERE f.id_usuario=? GROUP BY p.id ORDER BY f.id DESC");
        $s->bind_param("i", $id_usuario);
        $s->execute();
        $r = $s->get_result();
        $p = [];
        while ($f = $r->fetch_assoc()) $p[] = $f;
        return $p;
    }
    public static function obtenerResenas($id_producto)
    {
        $db = Conexion::conectar();
        $s = $db->prepare("SELECT r.*, u.usuario as nombre_usuario FROM resenas r JOIN usuarios u ON r.id_usuario = u.id WHERE r.id_producto=? ORDER BY r.fecha DESC");
        $s->bind_param("i", $id_producto);
        $s->execute();
        $r = $s->get_result();
        $resenas = [];
        while ($f = $r->fetch_assoc()) $resenas[] = $f;
        return $resenas;
    }
}

