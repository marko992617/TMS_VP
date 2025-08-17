<?php
require 'config.php';

function addTour($data) {
    global $pdo;
    $sql = "INSERT INTO tours 
        (date, driver_id, vehicle_id, ors_id, delivery_type, km, fuel_cost, amortization, allowance, loading_time, loading_loc, unloading_loc, route, note)
        VALUES 
        (:date, :driver, :vehicle, :ors_id, :delivery_type, :km, :fuel, :amort, :allowance, :load_time, :load_loc, :unload_loc, :route, :note)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($data);
}

function updateTour($data) {
    global $pdo;
    $sql = "UPDATE tours SET 
            date=:date,
            driver_id=:driver,
            vehicle_id=:vehicle,
            ors_id=:ors_id,
            delivery_type=:delivery_type,
            km=:km,
            fuel_cost=:fuel,
            amortization=:amort,
            allowance=:allowance,
            loading_time=:load_time,
            loading_loc=:load_loc,
            unloading_loc=:unload_loc,
            route=:route,
            note=:note
            WHERE id=:id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($data);
}

function deleteTour($id) {
    global $pdo;
    $stmt = $pdo->prepare("DELETE FROM tours WHERE id = ?");
    $stmt->execute([$id]);
}

function getTours($filters = []) {
    global $pdo;
    $sql = "SELECT t.*, 
                   d.name AS driver, 
                   v.plate AS vehicle
            FROM tours t
            LEFT JOIN drivers d ON t.driver_id = d.id
            LEFT JOIN vehicles v ON t.vehicle_id = v.id
            WHERE 1";
    $params = [];
    if (!empty($filters['driver'])) {
        $sql .= " AND t.driver_id = :driver";
        $params[':driver'] = $filters['driver'];
    }
    if (!empty($filters['vehicle'])) {
        $sql .= " AND t.vehicle_id = :vehicle";
        $params[':vehicle'] = $filters['vehicle'];
    }
    if (!empty($filters['from'])) {
        $sql .= " AND t.date >= :from";
        $params[':from'] = $filters['from'];
    }
    if (!empty($filters['to'])) {
        $sql .= " AND t.date <= :to";
        $params[':to'] = $filters['to'];
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getDrivers() {
    global $pdo;
    return $pdo->query("SELECT * FROM drivers")->fetchAll();
}

function getVehicles() {
    global $pdo;
    return $pdo->query("SELECT * FROM vehicles")->fetchAll();
}

function calculateAmortization($vehicleId, $km) {
    // TODO: implement amortization logic
    return 0;
}

function calculateAllowance($driverId) {
    // TODO: implement allowance logic
    return 0;
}

function getVehicleIdByPlate($plate) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT id FROM vehicles WHERE plate = ?");
    $stmt->execute([$plate]);
    $v = $stmt->fetch();
    return $v ? $v['id'] : null;
}
?>