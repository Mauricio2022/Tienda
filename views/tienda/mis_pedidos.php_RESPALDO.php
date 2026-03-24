
<div id="modalResena" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(15,23,42,0.8); z-index:99999; align-items:center; justify-content:center; backdrop-filter: blur(4px);">
    <div style="background:white; width:90%; max-width:450px; padding:30px; border-radius:20px; position:relative; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2);">
        <button onclick="document.getElementById('modalResena').style.display='none'" style="position:absolute; top:15px; right:20px; background:none; border:none; font-size:28px; cursor:pointer; color:#94a3b8;">&times;</button>
        <h2 style="margin-top:0; color:#1e293b; text-align:center;">⭐ Calificar Pedido #<span id="res_id_pedido_txt"></span></h2>
        
        <form action="index.php?c=tienda&a=guardarResena" method="POST" style="margin-top: 20px;">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
            <input type="hidden" name="id_pedido" id="res_id_pedido" value="">
            
            <label style="display:block; margin-bottom:10px; font-weight:bold; color:#475569;">Puntuación (1 al 5):</label>
            <select name="estrellas" style="width:100%; padding:12px; border-radius:10px; border:1px solid #cbd5e1; margin-bottom:20px; font-size:16px; outline:none;">
                <option value="5">⭐⭐⭐⭐⭐ Excelente</option>
                <option value="4">⭐⭐⭐⭐ Muy Bueno</option>
                <option value="3">⭐⭐⭐ Bueno</option>
                <option value="2">⭐⭐ Regular</option>
                <option value="1">⭐ Malo</option>
            </select>
            
            <label style="display:block; margin-bottom:10px; font-weight:bold; color:#475569;">Cuéntanos tu experiencia:</label>
            <textarea name="comentario" rows="4" required placeholder="Me encantó el producto..." style="width:100%; padding:12px; border-radius:10px; border:1px solid #cbd5e1; margin-bottom:20px; font-family:inherit; resize:none; outline:none; box-sizing:border-box;"></textarea>
            
            <button type="submit" style="width:100%; background:#f59e0b; color:white; border:none; padding:15px; border-radius:10px; font-size:16px; font-weight:bold; cursor:pointer; transition: background 0.3s;">
                Enviar Reseña 🚀
            </button>
        </form>
    </div>
</div>

<style>
    .btn-calificar { background:#f59e0b; color:white; border:none; padding:6px 12px; border-radius:8px; font-weight:bold; cursor:pointer; transition:all 0.3s; display:inline-flex; align-items:center; gap:5px; margin-left: 5px; }
    .btn-calificar:hover { background:#d97706; transform:translateY(-2px); }
</style>

<script>
function abrirResena(idPedido) {
    document.getElementById('res_id_pedido').value = idPedido;
    document.getElementById('res_id_pedido_txt').innerText = idPedido;
    document.getElementById('modalResena').style.display = 'flex';
}

document.addEventListener("DOMContentLoaded", function() {
    let filas = document.querySelectorAll("table tbody tr");
    filas.forEach(fila => {
        let texto = fila.innerText.toLowerCase();
        if(texto.includes('entregado') || texto.includes('completado')) {
            let celdaAcciones = fila.querySelector('td:last-child');
            if(celdaAcciones && !celdaAcciones.innerHTML.includes('btn-calificar')) {
                let matchId = fila.innerHTML.match(/#(\d+)/);
                if(matchId) {
                    celdaAcciones.innerHTML += `<button onclick="abrirResena(${matchId[1]})" class="btn-calificar">⭐ Calificar</button>`;
                }
            }
        }
    });
});
</script>
</body></html>