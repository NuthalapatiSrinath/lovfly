<?php

require "Connection.php";

class Gomeet
{
    private $dating;

    public function __construct($dating)
    {
        $this->dating = $dating;
    }

    public function datinglogin($username, $password, $tblname)
    {
        if ($tblname == "admin") {
            $q = "SELECT * FROM " . $tblname . " WHERE username='" . $username . "' AND password='" . $password . "'";
            return $this->dating->query($q)->num_rows;
        }
        $q = "SELECT * FROM " . $tblname . " WHERE email='" . $username . "' AND password='" . $password . "'";
        return $this->dating->query($q)->num_rows;
    }

    public function datinginsertdata($field, $data, $table)
    {
        $field_values = implode(",", $field);
        $data_values = implode("','", $data);
        $sql = "INSERT INTO " . $table . "(" . $field_values . ")VALUES('" . $data_values . "')";
        return $this->dating->query($sql);
    }

    public function datinginsertdata_id($field, $data, $table)
    {
        $field_values = implode(",", $field);
        $data_values = implode("','", $data);
        $sql = "INSERT INTO " . $table . "(" . $field_values . ")VALUES('" . $data_values . "')";
        $this->dating->query($sql);
        return $this->dating->insert_id;
    }

    public function datinginsertdata_Api($field, $data, $table)
    {
        $field_values = implode(",", $field);
        $data_values = implode("','", $data);
        $sql = "INSERT INTO " . $table . "(" . $field_values . ")VALUES('" . $data_values . "')";
        return $this->dating->query($sql);
    }

    public function datinginsertdata_Api_Id($field, $data, $table)
    {
        $field_values = implode(",", $field);
        $data_values = implode("','", $data);
        $sql = "INSERT INTO " . $table . "(" . $field_values . ")VALUES('" . $data_values . "')";
        $this->dating->query($sql);
        return $this->dating->insert_id;
    }

    public function datingupdateData($field, $table, $where)
    {
        $cols = [];
        foreach ($field as $key => $val) {
            $cols[] = $key . " = '" . $val . "'";
        }
        $sql = "UPDATE " . $table . " SET " . implode(", ", $cols) . " " . $where;
        return $this->dating->query($sql);
    }

    public function datingupdateData_Api($field, $table, $where)
    {
        $cols = [];
        foreach ($field as $key => $val) {
            if ($val != NULL) {
                $cols[] = $key . " = '" . $val . "'";
            }
        }
        $sql = "UPDATE " . $table . " SET " . implode(", ", $cols) . " " . $where;
        return $this->dating->query($sql);
    }

    public function datingupdateDatanull_Api($field, $table, $where)
    {
        $cols = [];
        foreach ($field as $key => $val) {
            if ($val != NULL) {
                $cols[] = $key . " = '" . $val . "'";
            } else {
                $cols[] = $key . " = NULL";
            }
        }
        $sql = "UPDATE " . $table . " SET " . implode(", ", $cols) . " " . $where;
        return $this->dating->query($sql);
    }

    public function datingupdateData_single($field, $table, $where)
    {
        $query = "UPDATE " . $table . " SET " . $field;
        $sql = $query . " " . $where;
        return $this->dating->query($sql);
    }

    public function datingDeleteData($where, $table)
    {
        $sql = "DELETE FROM " . $table . " " . $where;
        return $this->dating->query($sql);
    }

    public function datingDeleteData_Api($where, $table)
    {
        $sql = "DELETE FROM " . $table . " " . $where;
        return $this->dating->query($sql);
    }
}
?>
