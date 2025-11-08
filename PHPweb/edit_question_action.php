<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ===== Database Connection =====
$servername = "localhost";
$username = "root";
$password = "root";
$dbname = "questify_full1";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

// ===== Get form data =====
$questionID = intval($_POST['id']);
$quizID = intval($_POST['quizID']);
$question = $conn->real_escape_string($_POST['question']);
$answerA = $conn->real_escape_string($_POST['answerA']);
$answerB = $conn->real_escape_string($_POST['answerB']);
$answerC = $conn->real_escape_string($_POST['answerC']);
$answerD = $conn->real_escape_string($_POST['answerD']);
$correctAnswer = $conn->real_escape_string($_POST['correctAnswer']);
$deleteFigure = isset($_POST['deleteFigure']) ? intval($_POST['deleteFigure']) : 0;

// ===== Get existing image filename =====
$currentImage = "";
$result = $conn->query("SELECT questionFigureFileName FROM quizquestion WHERE id = $questionID");
if ($result && $result->num_rows > 0) {
  $row = $result->fetch_assoc();
  $currentImage = $row['questionFigureFileName'];
}

// ===== Handle image logic =====
$newImageFileName = $currentImage; // default: keep old one

// Case 1: User wants to delete current figure
if ($deleteFigure === 1) {
    if (!empty($currentImage) && file_exists("uploads/" . $currentImage)) {
        unlink("uploads/" . $currentImage);
    }
    $newImageFileName = ""; // Set to empty to remove the figure
}
// Case 2: User uploaded a new figure
elseif (isset($_FILES['figure']) && $_FILES['figure']['error'] === 0) {
    $uploadDir = "uploads/";
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $fileName = time() . "_" . basename($_FILES['figure']['name']);
    $targetPath = $uploadDir . $fileName;

    if (move_uploaded_file($_FILES['figure']['tmp_name'], $targetPath)) {
        // Delete old image if exists
        if (!empty($currentImage) && file_exists($uploadDir . $currentImage)) {
            unlink($uploadDir . $currentImage);
        }
        $newImageFileName = $fileName;
    }
}

// ===== Update question in database =====
$sql = "
  UPDATE quizquestion 
  SET 
    question = '$question',
    answerA = '$answerA',
    answerB = '$answerB',
    answerC = '$answerC',
    answerD = '$answerD',
    correctAnswer = '$correctAnswer',
    questionFigureFileName = '$newImageFileName'
  WHERE id = $questionID
";

if ($conn->query($sql)) {
  header("Location: quiz_page.php?quizID=$quizID");
  exit;
} else {
  echo "<p style='color:red; text-align:center;'>Error updating question: " . $conn->error . "</p>";
}

$conn->close();
?>