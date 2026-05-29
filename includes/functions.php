<?php
function getCount($conn, $table, $where = "") {
    $query = "SELECT COUNT(*) FROM $table" . ($where ? " WHERE $where" : "");
    $result = $conn->query($query);
    return $result ? $result->fetch_row()[0] : 0;
}

function getSum($conn, $table, $column, $where = "") {
    $query = "SELECT COALESCE(SUM($column), 0) FROM $table" . ($where ? " WHERE $where" : "");
    $result = $conn->query($query);
    return $result ? $result->fetch_row()[0] : 0;
}

function safeQuery($conn, $sql) {
    $result = $conn->query($sql);
    if (!$result) {
        error_log("Query failed: " . $conn->error);
        return [];
    }
    return $result;
}
?>