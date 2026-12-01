<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
?>
<?php
$db = new ClassDatabaseConnection();
$pdo = $db->pdo;

$company_id = $_GET['company_id'] ?? null;

if ($company_id) {
    $stmt = $pdo->prepare("
        SELECT vm.model_ids,
               CONCAT(vm.`brand_name`, ' ', vm.`model_name`) AS model_names,
               vm.category_id,
               vm.brand_id,
               MAX(CASE WHEN v.company_id = :company_id THEN 1 ELSE 0 END) AS has_comp_veh
        FROM `view_vehicle_model` vm
        LEFT JOIN `tbl_vehicles` v ON v.model_id = vm.model_ids
        GROUP BY vm.model_ids, vm.brand_name, vm.model_name, vm.category_id, vm.brand_id
        ORDER BY has_comp_veh DESC, vm.brand_name ASC, vm.model_name ASC
    ");
    $stmt->execute(['company_id' => $company_id]);
} else {
    $stmt = $pdo->query("
        SELECT model_ids, CONCAT(`brand_name`,' ',`model_name`) as model_names, category_id, brand_id 
        FROM `view_vehicle_model`
    ");
}

$models = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

                             
<select id="vehicleModel" name="vehicleModel"  class="form-control form-select">
    <option value="0" disabled selected>Select Model</option>

    <?php foreach ($models as $model) { ?>
        <option data-id ="<?php echo $model['category_id']; ?>" data-brand="<?php echo $model['brand_id']; ?>" value="<?php echo $model['model_ids']; ?>"><?php echo $model['model_names']; ?></option>
    <?php } ?>

</select>
