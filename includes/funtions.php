<?php
switch($_POST['functions']){
    case 'search':
        search();
        break;

    default:
        break;    
};
function search(){

    require_once 'includes/database.php';
    $search = $_POST['value'];

    $consulta = "SELECT * FROM implementos WHERE nombre LIKE '%$search%'";

    $results = mysqli_query($conexion, $consulta);
    $data = [];
    while($row = mysqli_fetch_array($results)){
        array_push($data, [
            "nombre" => $row['nombre'],
            "descricion" => $row['descripcion'],
            "proveedor" => $row['id_proveedor'],
            "cantidad" => $row['cantidad'],
            "stock_minimo" => $row['stock_minimo'],
        ]);
    };

    echo json_encode($data);

}
?>