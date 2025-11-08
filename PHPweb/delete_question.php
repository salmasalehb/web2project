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

// ===== Get question ID and quiz ID =====
if (!isset($_GET['id']) || !isset($_GET['quizID'])) {
  die("<p style='color:red; text-align:center;'>Invalid request.</p>");
}

$questionID = intval($_GET['id']);
$quizID = intval($_GET['quizID']);

// ===== Get image filename (if any) before deleting =====
$imgQuery = "SELECT questionFigureFileName FROM quizquestion WHERE id = $questionID";
$imgResult = $conn->query($imgQuery);
if ($imgResult && $imgResult->num_rows > 0) {
  $imgRow = $imgResult->fetch_assoc();
  $imageFile = $imgRow['questionFigureFileName'];

  // delete the image file if it exists
  if (!empty($imageFile) && file_exists("uploads/" . $imageFile)) {
    unlink("uploads/" . $imageFile);
  }
}

// ===== Delete the question =====
$sql = "DELETE FROM quizquestion WHERE id = $questionID";
if ($conn->query($sql)) {
  // redirect back to the quiz page
  header("Location: quiz_page.php?quizID=$quizID");
  exit;
} else {
  echo "<p style='color:red; text-align:center;'>Error deleting question: " . $conn->error . "</p>";
}

$conn->close();
?>
