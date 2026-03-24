<?php require_once 'config/db.php';
class Sistema
{
    public static function getConfig()
    {
        $db = Conexion::conectar();
        return $db->query("SELECT * FROM configuracion WHERE id=1")->fetch_assoc();
    }
    public static function updateConfig($t, $s, $i)
    {
        $db = Conexion::conectar();
        if (!empty($i)) {
            $st = $db->prepare("UPDATE configuracion SET hero_titulo=?, hero_subtitulo=?, hero_imagen=? WHERE id=1");
            $st->bind_param("sss", $t, $s, $i);
        } else {
            $st = $db->prepare("UPDATE configuracion SET hero_titulo=?, hero_subtitulo=? WHERE id=1");
            $st->bind_param("ss", $t, $s);
        }
        return $st->execute();
    }
    public static function toggleMantenimiento()
    {
        $db = Conexion::conectar();
        $db->query("UPDATE configuracion SET modo_mantenimiento = NOT modo_mantenimiento WHERE id=1");
    }
    public static function getLogs()
    {
        $db = Conexion::conectar();
        $res = $db->query("SELECT * FROM logs_sistema ORDER BY id DESC LIMIT 100");
        $l = [];
        while ($f = $res->fetch_assoc()) $l[] = $f;
        return $l;
    }
}
