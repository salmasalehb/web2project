<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start session and check permissions
session_start();
require_once 'config.php';
requireLogin();

if (!isEducator()) {
    header("Location: login.php");
    exit();
}

$servername = "localhost";
$username = "root";
$password = "root";
$dbname = "questify_full1";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Validate quiz ID and check if it belongs to the logged-in educator
if (!isset($_POST['quizID'])) {
    die("<p style='color:red; text-align:center;'>Quiz ID missing.</p>");
}

$quizID = intval($_POST['quizID']);
$educator_id = $_SESSION['user_id'];

// Verify that this quiz belongs to the logged-in educator
$check_sql = "SELECT id FROM quiz WHERE id = ? AND educatorID = ?";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("ii", $quizID, $educator_id);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

if ($check_result->num_rows === 0) {
    die("<p style='color:red; text-align:center;'>You don't have permission to add questions to this quiz, or the quiz doesn't exist.</p>");
}
$check_stmt->close();

// Get form data
$question = $conn->real_escape_string($_POST['question']);
$answerA = $conn->real_escape_string($_POST['answerA']);
$answerB = $conn->real_escape_string($_POST['answerB']);
$answerC = $conn->real_escape_string($_POST['answerC']);
$answerD = $conn->real_escape_string($_POST['answerD']);
$correctAnswer = $conn->real_escape_string($_POST['correctAnswer']);
$imageName = "";

// Handle file upload
$uploadDir = "uploads/";

if (isset($_FILES['figure']) && $_FILES['figure']['error'] == 0) {
    $imageName = time() . "_" . basename($_FILES['figure']['name']); // make filename unique
    $targetFile = $uploadDir . $imageName;

    // Create uploads directory if it doesn't exist
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    if (!move_uploaded_file($_FILES['figure']['tmp_name'], $targetFile)) {
        echo "<p style='color:red; text-align:center;'>Failed to upload image.</p>";
    }
}

// Use prepared statement to prevent SQL injection
$sql = "INSERT INTO quizquestion 
        (quizID, question, answerA, answerB, answerC, answerD, correctAnswer, questionFigureFileName)
        VALUES 
        (?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = $conn->prepare($sql);
$stmt->bind_param("isssssss", $quizID, $question, $answerA, $answerB, $answerC, $answerD, $correctAnswer, $imageName);

if ($stmt->execute()) {
    // Redirect back to the quiz page
    header("Location: quiz_page.php?quizID=$quizID");
    exit;
} else {
    echo "<p style='color:red; text-align:center;'>Error adding question: " . $stmt->error . "</p>";
    echo "<p style='color:red; text-align:center;'>Debug: Quiz ID = $quizID</p>";
}

$stmt->close();
$conn->close();
?>