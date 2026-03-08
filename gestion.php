<?php
include 'db.php';
session_start();

if (!isset($_SESSION['user'])) { 
    header("Location: login.html"); 
    exit(); 
}

// ELIMINACIÓN
if (isset($_GET['del'])) {
    $id = (int)$_GET['del'];
    mysqli_query($conexion, "DELETE FROM productos WHERE id=$id");
    header("Location: gestion.php");
    exit();
}

// INSERCIÓN
if (isset($_POST['add'])) {
    $nom = mysqli_real_escape_string($conexion, $_POST['nombre']);
    $cat = mysqli_real_escape_string($conexion, $_POST['categoria']);
    $cant = (int)$_POST['cantidad'];
    $prec = (float)$_POST['precio'];
    mysqli_query($conexion, "INSERT INTO productos (nombre, categoria, cantidad, precio) VALUES ('$nom', '$cat', $cant, $prec)");
    header("Location: gestion.php");
    exit();
}

// DATOS PARA WIDGETS
$res_prod = mysqli_query($conexion, "SELECT * FROM productos");
$total_prod = mysqli_num_rows($res_prod);

$res_stock = mysqli_query($conexion, "SELECT SUM(cantidad) as total FROM productos");
$fila_stock = mysqli_fetch_assoc($res_stock);
$unidades_totales = $fila_stock['total'] ?? 0;

$res_valor = mysqli_query($conexion, "SELECT SUM(cantidad * precio) as inversion FROM productos");
$fila_valor = mysqli_fetch_assoc($res_valor);
$valor_total = $fila_valor['inversion'] ?? 0;

// OBTENER CATEGORÍAS ÚNICAS (Carnes, Verduras, etc.)
$categorias_query = mysqli_query($conexion, "SELECT DISTINCT categoria FROM productos ORDER BY categoria ASC");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Inventario - StockMaster</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <h1>📦 StockMaster Pro</h1>
    <div style="display:flex; align-items:center;">
        <span style="margin-right:20px;">👤 <strong><?php echo $_SESSION['user']; ?></strong></span>
        <a href="logout.php" style="color:#ff7675; text-decoration:none; font-weight:bold;">Cerrar Sesión</a>
    </div>
</header>

<div class="content">

    <div class="widgets-container">
        <div class="widget-card widget-azul"><h4>PRODUCTOS</h4><p class="widget-numero"><?php echo $total_prod; ?></p></div>
        <div class="widget-card widget-verde"><h4>STOCK TOTAL</h4><p class="widget-numero"><?php echo $unidades_totales; ?></p></div>
        <div class="widget-card widget-naranja"><h4>VALOR (€)</h4><p class="widget-numero"><?php echo number_format($valor_total, 2); ?></p></div>
    </div>

    <div class="form-section">
        <h3 style="margin-top:0; margin-bottom:15px; color:#2c3e50;">➕ Registrar Nuevo Producto</h3>
        <form method="POST" class="form-stock">
            <input type="text" name="nombre" placeholder="Nombre (ej: Pechuga de Pollo)" required>
            <input type="text" name="categoria" placeholder="Categoría (ej: CARNES)" required>
            <input type="number" name="cantidad" placeholder="Cantidad" required>
            <input type="number" step="0.01" name="precio" placeholder="Precio Unitario" required>
            <button type="submit" name="add" class="btn-main">Guardar Producto</button>
        </form>
    </div>

    <div style="display: flex; align-items: center; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); margin-bottom: 25px; border: 1px solid #ddd; width: 100%; box-sizing: border-box; gap: 20px;">
        
        <input type="text" id="buscador" onkeyup="filtrarPorTexto()" placeholder="🔎 Buscar producto por nombre..." 
            style="flex-grow: 1; padding: 12px 20px; border: 2px solid #f1f2f6; border-radius: 8px; font-size: 15px; outline: none; transition: 0.3s; background: #f9f9f9;">
        
        <div style="display: flex; gap: 10px; flex-shrink: 0;">
            <button class="btn-filter active" onclick="filtrarPorBoton('TODOS', this)">Todos</button>
            <?php while($cat = mysqli_fetch_assoc($categorias_query)): ?>
                <button class="btn-filter" onclick="filtrarPorBoton('<?php echo strtoupper($cat['categoria']); ?>', this)">
                    <?php echo htmlspecialchars($cat['categoria']); ?>
                </button>
            <?php endwhile; ?>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Producto</th>
                <th>Categoría</th>
                <th>Stock</th>
                <th>Precio Unit.</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody id="listaProductos">
            <?php
            $productos_lista = mysqli_query($conexion, "SELECT * FROM productos ORDER BY id DESC");
            while($p = mysqli_fetch_assoc($productos_lista)):
            ?>
            <tr data-categoria="<?php echo strtoupper($p['categoria']); ?>">
                <td style="font-weight:600; color:#2c3e50;"><?php echo htmlspecialchars($p['nombre']); ?></td>
                <td><span class="categoria-tag"><?php echo htmlspecialchars($p['categoria']); ?></span></td>
                <td style="font-weight:bold;"><?php echo $p['cantidad']; ?></td>
                <td><?php echo number_format($p['precio'], 2); ?> €</td>
                <td><a href="gestion.php?del=<?php echo $p['id']; ?>" class="delete-link" onclick="return confirm('¿Seguro?')">🗑 Eliminar</a></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<script>
function filtrarPorBoton(categoria, elemento) {
    // Actualizar estilo del botón
    let botones = document.querySelectorAll('.btn-filter');
    botones.forEach(btn => btn.classList.remove('active'));
    elemento.classList.add('active');

    // Filtrar filas
    let filas = document.getElementById("listaProductos").getElementsByTagName("tr");
    for (let i = 0; i < filas.length; i++) {
        let catFila = filas[i].getAttribute("data-categoria");
        filas[i].style.display = (categoria === 'TODOS' || catFila === categoria) ? "" : "none";
    }
}

function filtrarPorTexto() {
    let input = document.getElementById("buscador");
    let filter = input.value.toUpperCase();
    let filas = document.getElementById("listaProductos").getElementsByTagName("tr");

    for (let i = 0; i < filas.length; i++) {
        let td = filas[i].getElementsByTagName("td")[0];
        if (td) {
            let txtValue = td.textContent || td.innerText;
            filas[i].style.display = (txtValue.toUpperCase().indexOf(filter) > -1) ? "" : "none";
        }
    }
}
</script>

</body>
</html>