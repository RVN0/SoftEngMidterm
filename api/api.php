<?php

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../lib/db.php';
require_once '../lib/User.php';

$database = new Database();
$db = $database->getConnection();

if($db === null) {
    http_response_code(500);
    echo json_encode(array("message" => "Database connection failed."));
    exit();
}

$user = new User($db);

$request_method = $_SERVER["REQUEST_METHOD"];
$request_uri = $_SERVER['REQUEST_URI'];

$path = parse_url($request_uri, PHP_URL_PATH);
$path_parts = explode('/', trim($path, '/'));


$endpoint = end($path_parts);


$input = json_decode(file_get_contents("php://input"), true);

switch($request_method) {
    case 'GET':
        if($endpoint === 'users') {
            $users = $user->readAll();
            if($users) {
                http_response_code(200);
                echo json_encode(array(
                    "success" => true,
                    "data" => $users,
                    "count" => count($users)
                ));
            } else {
                http_response_code(404);
                echo json_encode(array(
                    "success" => false,
                    "message" => "No users found."
                ));
            }
        } elseif(is_numeric($endpoint)) {
            $user_data = $user->readOne($endpoint);
            if($user_data) {
                http_response_code(200);
                echo json_encode(array(
                    "success" => true,
                    "data" => $user_data
                ));
            } else {
                http_response_code(404);
                echo json_encode(array(
                    "success" => false,
                    "message" => "User not found."
                ));
            }
        } else {
            http_response_code(404);
            echo json_encode(array(
                "success" => false,
                "message" => "Endpoint not found."
            ));
        }
        break;

    case 'POST':
        if($endpoint === 'users') {
            // Create new user
            if(!empty($input['username']) && !empty($input['firstname']) && 
               !empty($input['lastname']) && !empty($input['password'])) {
                
                if($user->usernameExists($input['username'])) {
                    http_response_code(400);
                    echo json_encode(array(
                        "success" => false,
                        "message" => "Username already exists."
                    ));
                    break;
                }

                $user->username = $input['username'];
                $user->firstname = $input['firstname'];
                $user->lastname = $input['lastname'];
                $user->is_admin = isset($input['is_admin']) ? (bool)$input['is_admin'] : false;
                $user->password = $input['password'];

                if($user->create()) {
                    http_response_code(201);
                    echo json_encode(array(
                        "success" => true,
                        "message" => "User created successfully."
                    ));
                } else {
                    http_response_code(500);
                    echo json_encode(array(
                        "success" => false,
                        "message" => "Unable to create user."
                    ));
                }
            } else {
                http_response_code(400);
                echo json_encode(array(
                    "success" => false,
                    "message" => "Missing required fields."
                ));
            }
        } elseif($endpoint === 'login') {
            // User login
            if(!empty($input['username']) && !empty($input['password'])) {
                $user_data = $user->verifyLogin($input['username'], $input['password']);
                if($user_data) {
                    http_response_code(200);
                    echo json_encode(array(
                        "success" => true,
                        "message" => "Login successful.",
                        "data" => $user_data
                    ));
                } else {
                    http_response_code(401);
                    echo json_encode(array(
                        "success" => false,
                        "message" => "Invalid username or password."
                    ));
                }
            } else {
                http_response_code(400);
                echo json_encode(array(
                    "success" => false,
                    "message" => "Username and password are required."
                ));
            }
        } elseif($endpoint === 'logout') {
            // User logout
            session_start();
            
            session_unset();
            session_destroy();
            
            http_response_code(200);
            echo json_encode(array(
                "success" => true,
                "message" => "Logout successful."
            ));
        } else {
            http_response_code(404);
            echo json_encode(array(
                "success" => false,
                "message" => "Endpoint not found."
            ));
        }
        break;

    case 'PUT':
        if(is_numeric($endpoint)) {
            // Update user
            if(!empty($input['username']) && !empty($input['firstname']) && 
               !empty($input['lastname'])) {
                
                if($user->usernameExists($input['username'], $endpoint)) {
                    http_response_code(400);
                    echo json_encode(array(
                        "success" => false,
                        "message" => "Username already exists."
                    ));
                    break;
                }

                $user->id = $endpoint;
                $user->username = $input['username'];
                $user->firstname = $input['firstname'];
                $user->lastname = $input['lastname'];
                $user->is_admin = isset($input['is_admin']) ? (bool)$input['is_admin'] : false;
                
                if(!empty($input['password'])) {
                    $user->password = $input['password'];
                }

                if($user->update()) {
                    http_response_code(200);
                    echo json_encode(array(
                        "success" => true,
                        "message" => "User updated successfully."
                    ));
                } else {
                    http_response_code(500);
                    echo json_encode(array(
                        "success" => false,
                        "message" => "Unable to update user."
                    ));
                }
            } else {
                http_response_code(400);
                echo json_encode(array(
                    "success" => false,
                    "message" => "Missing required fields."
                ));
            }
        } else {
            http_response_code(404);
            echo json_encode(array(
                "success" => false,
                "message" => "Endpoint not found."
            ));
        }
        break;

    case 'DELETE':
        if(is_numeric($endpoint)) {
            // Delete user
            $user->id = $endpoint;
            
            if($user->delete()) {
                http_response_code(200);
                echo json_encode(array(
                    "success" => true,
                    "message" => "User deleted successfully."
                ));
            } else {
                http_response_code(500);
                echo json_encode(array(
                    "success" => false,
                    "message" => "Unable to delete user."
                ));
            }
        } else {
            http_response_code(404);
            echo json_encode(array(
                "success" => false,
                "message" => "Endpoint not found."
            ));
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(array(
            "success" => false,
            "message" => "Method not allowed."
        ));
        break;
}
?>
