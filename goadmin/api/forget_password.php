<?php
require dirname(dirname(__FILE__)) . '/inc/Connection.php';
require dirname(dirname(__FILE__)) . '/inc/Gomeet.php';
header('Content-type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

$input    = isset($data['mobile']) ? trim($data['mobile']) : '';
$password = isset($data['password']) ? trim($data['password']) : '';

if ($input === '' || $password === '') {
    echo json_encode([
        "ResponseCode" => "401",
        "Result"       => "false",
        "ResponseMsg"  => "Mobile/email and Password are required!"
    ]);
    exit;
}

// Validate password length
if (strlen($password) < 6) {
    echo json_encode([
        "ResponseCode" => "401",
        "Result"       => "false",
        "ResponseMsg"  => "Password must be at least 6 characters long!"
    ]);
    exit;
}

$input    = strip_tags(mysqli_real_escape_string($dating, $input));
$password = strip_tags(mysqli_real_escape_string($dating, $password));

$h = new Gomeet($dating);

// Detect if input is email or mobile
if (filter_var($input, FILTER_VALIDATE_EMAIL)) {
    // It's an email
    $counter = $dating->query("SELECT * FROM tbl_user WHERE email='" . $input . "'");
    $where   = "WHERE email='" . $input . "'";
    $type    = "Email";
} elseif (preg_match('/^[0-9]{7,15}$/', $input)) {
    // It's a mobile
    $counter = $dating->query("SELECT * FROM tbl_user WHERE mobile='" . $input . "'");
    $where   = "WHERE mobile='" . $input . "'";
    $type    = "Mobile";
} else {
    echo json_encode([
        "ResponseCode" => "401",
        "Result"       => "false",
        "ResponseMsg"  => "Invalid input! Must be a valid email or mobile number."
    ]);
    exit;
}

// Update password if record exists
if ($counter->num_rows > 0) {
    // ⚠️ For security, consider hashing the password before saving
    $field = ['password' => $password];
    $h->datingupdateData_Api($field, "tbl_user", $where);

    echo json_encode([
        "ResponseCode" => "200",
        "Result"       => "true",
        "ResponseMsg"  => "Password changed successfully ($type)!"
    ]);
} else {
    echo json_encode([
        "ResponseCode" => "401",
        "Result"       => "false",
        "ResponseMsg"  => "$type not found!"
    ]);
}







// <?php
// require dirname( dirname(__FILE__) ).'/inc/Connection.php';
// require dirname( dirname(__FILE__) ).'/inc/Gomeet.php';
// header('Content-type: text/json');
// $data = json_decode(file_get_contents('php://input'), true);

// $mobile = $data['mobile'];
// $password = $data['password'];
// $ccode = $data['ccode'];
// if ($mobile =='' or $password =='' or $ccode =='')
// {
// $returnArr = array("ResponseCode"=>"401","Result"=>"false","ResponseMsg"=>"Something Went wrong  try again !");
// }
// else 
// {
    
//     $mobile = strip_tags(mysqli_real_escape_string($dating,$mobile));
//     $password = strip_tags(mysqli_real_escape_string($dating,$password));
// 	$ccode = strip_tags(mysqli_real_escape_string($dating,$ccode));
    
//     $counter = $dating->query("select * from tbl_user where mobile='".$mobile."' and ccode='".$ccode."'");
    
   
    
//     if($counter->num_rows != 0)
//     {
//   $table="tbl_user";
//   $field = array('password'=>$password);
//   $where = "where mobile='".$mobile."' and ccode='".$ccode."'";
// $h = new Gomeet($dating);
// 	  $check = $h->datingupdateData_Api($field,$table,$where);
	  
//      $returnArr = array("ResponseCode"=>"200","Result"=>"true","ResponseMsg"=>"Password Changed Successfully!!!!!");    
//     }
//     else
//     {
//      $returnArr = array("ResponseCode"=>"401","Result"=>"false","ResponseMsg"=>"mobile Not Matched!!!!");  
//     }
// }

// echo json_encode($returnArr);

