<?php
// Show PHP errors during development
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start session and check login
require_once 'config.php';
requireLogin();

if (!isEducator()) {
    header("Location: login.php");
    exit();
}

// ===== Database Connection =====
$host = 'localhost';
$dbname = 'questify_full1';
$username = 'root';
$password = 'root';
$port = '3306';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// ===== Validate quiz ID =====
if (!isset($_GET['quizID'])) {
    die("<p style='color:red; text-align:center;'>No quiz selected.</p>");
}
$quizID = intval($_GET['quizID']);
$educator_id = $_SESSION['user_id'];

echo "<!-- Debug: Logged in educator ID: $educator_id -->";
echo "<!-- Debug: Requested quiz ID: $quizID -->";

// ===== Debug: Show all quizzes for this educator =====
$debug_stmt = $pdo->prepare("SELECT q.id as quiz_id, t.topicName, u.firstName 
                            FROM quiz q 
                            JOIN topic t ON q.topicID = t.id 
                            JOIN user u ON q.educatorID = u.id 
                            WHERE q.educatorID = ?");
$debug_stmt->execute([$educator_id]);
$educator_quizzes = $debug_stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<!-- Debug: Educator's quizzes: " . json_encode($educator_quizzes) . " -->";

// ===== Check if the requested quiz exists and belongs to this educator =====
$stmt = $pdo->prepare("SELECT q.id, t.topicName, u.firstName, u.lastName 
                      FROM quiz q 
                      JOIN topic t ON q.topicID = t.id 
                      JOIN user u ON q.educatorID = u.id 
                      WHERE q.id = ?");
$stmt->execute([$quizID]);
$quizInfo = $stmt->fetch(PDO::FETCH_ASSOC);

echo "<!-- Debug: Quiz info: " . json_encode($quizInfo) . " -->";

if (!$quizInfo) {
    echo "<div style='background: #ffe6e6; padding: 20px; border-radius: 8px; margin: 20px;'>";
    echo "<h3>Debug Information:</h3>";
    echo "<p><strong>Logged in as:</strong> Educator ID $educator_id</p>";
    echo "<p><strong>Requested Quiz ID:</strong> $quizID</p>";
    echo "<p><strong>Your available quizzes:</strong></p>";
    echo "<ul>";
    foreach ($educator_quizzes as $quiz) {
        echo "<li>Quiz ID: {$quiz['quiz_id']} - Topic: {$quiz['topicName']}</li>";
    }
    echo "</ul>";
    echo "</div>";
    die("<p style='color:red; text-align:center; font-size: 1.2em;'>Quiz ID $quizID not found in the database.</p>");
}

// Check if this educator owns the quiz
$ownership_stmt = $pdo->prepare("SELECT id FROM quiz WHERE id = ? AND educatorID = ?");
$ownership_stmt->execute([$quizID, $educator_id]);
$quizOwned = $ownership_stmt->fetch();

if (!$quizOwned) {
    echo "<div style='background: #fff3cd; padding: 20px; border-radius: 8px; margin: 20px;'>";
    echo "<h3>Permission Issue:</h3>";
    echo "<p><strong>You are logged in as:</strong> Educator ID $educator_id</p>";
    echo "<p><strong>This quiz belongs to:</strong> {$quizInfo['firstName']} {$quizInfo['lastName']}</p>";
    echo "<p><strong>Quiz Topic:</strong> {$quizInfo['topicName']}</p>";
    echo "<p><strong>Your available quizzes:</strong></p>";
    echo "<ul>";
    foreach ($educator_quizzes as $quiz) {
        echo "<li><a href='quiz_page.php?quizID={$quiz['quiz_id']}'>Quiz ID: {$quiz['quiz_id']} - Topic: {$quiz['topicName']}</a></li>";
    }
    echo "</ul>";
    echo "</div>";
    die("<p style='color:red; text-align:center; font-size: 1.2em;'>You don't have permission to access this quiz. This quiz belongs to another educator.</p>");
}

$topicName = $quizInfo['topicName'];

// ===== Fetch all questions =====
$stmt = $pdo->prepare("SELECT * FROM quizquestion WHERE quizID = ?");
$stmt->execute([$quizID]);
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
$totalQuestions = count($questions);

echo "<!-- Debug: Found $totalQuestions questions for quiz $quizID -->";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Questify | <?php echo htmlspecialchars($topicName); ?> Quiz</title>
<style>
* { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
body { background-color: #f5f7fa; color: #333; }
.container { max-width: 1200px; margin: 0 auto; padding: 20px; }
header { display: flex; justify-content: space-between; align-items: center; padding: 15px 0; border-bottom: 2px solid #4a6fa5; margin-bottom: 20px; }
header img { width: 90px; height: 90px; border-radius: 12px; object-fit: cover; }
.page-title { font-size: 28px; color: #4a6fa5; font-weight: 600; }
.actions { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; background: white; padding: 15px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
.add-question-btn { background-color: #4a6fa5; color: white; border: none; padding: 10px 20px; border-radius: 4px; text-decoration: none; transition: background-color 0.3s; }
.add-question-btn:hover { background-color: #2c4d78; }
.questions-container { background: white; border-radius: 8px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1); overflow: hidden; }
.question-item { border-bottom: 1px solid #eaeaea; padding: 20px; }
.question-item:last-child { border-bottom: none; }
.question-text { font-weight: 600; margin-bottom: 10px; font-size: 1.1em; }
.correct-answer { background-color: #e6f7e6; border: 1px solid #3cb371; border-radius: 4px; padding: 8px 12px; font-weight: 500; color: #2e8b57; margin: 5px 0; }
.answer-option { padding: 6px 12px; margin: 3px 0; border-radius: 4px; }
.actions a { text-decoration: none; }
.edit-btn, .delete-btn { padding: 8px 15px; border-radius: 4px; font-weight: 500; text-decoration: none; margin-right: 10px; display: inline-block; border: none; cursor: pointer; }
.edit-btn { background-color: #f0ad4e; color: white; }
.delete-btn { background-color: #d9534f; color: white; }
.delete-btn:hover { background-color: #c9302c; }
.edit-btn:hover { background-color: #ec971f; }
.back-link { color: #4a6fa5; text-decoration: none; margin-bottom: 15px; display: inline-block; }
.back-link:hover { text-decoration: underline; }
</style>
</head>

<body>
<div class="container">
  <a href="educator_homepage.php" class="back-link">← Back to Dashboard</a>
  
  <header>
    <h1 class="page-title">Quiz: <?php echo htmlspecialchars($topicName); ?></h1>
    <img src="images/logo.png" alt="Questify Logo">
  </header>

  <div class="actions">
    <p style="font-size: 1.1em; font-weight: 500;">Total Questions: <strong><?php echo $totalQuestions; ?></strong></p>
    <a href="add_question.php?quizID=<?php echo $quizID; ?>" class="add-question-btn">+ Add Question</a>
  </div>

  <?php if ($totalQuestions > 0): ?>
  <div class="questions-container">
    <?php $qNum = 1; foreach ($questions as $q): ?>
      <div class="question-item">
        <div class="question-text">
          <?php echo $qNum++ . ". " . htmlspecialchars($q['question']); ?>
        </div>

        <?php if (!empty($q['questionFigureFileName'])): ?>
          <img src="uploads/<?php echo htmlspecialchars($q['questionFigureFileName']); ?>" style="max-width:200px; border-radius:8px; margin-bottom:10px; border: 1px solid #ddd;">
        <?php endif; ?>

        <div style="margin: 10px 0;">
          <?php foreach (['A','B','C','D'] as $ans): ?>
            <div class="<?php echo $q['correctAnswer'] == $ans ? 'correct-answer' : 'answer-option'; ?>">
              <?php echo "$ans) " . htmlspecialchars($q["answer$ans"]); ?>
            </div>
          <?php endforeach; ?>
        </div>

        <div style="margin-top:15px; padding-top:15px; border-top: 1px solid #f0f0f0;">
          <a href="edit_question.php?id=<?php echo $q['id']; ?>&quizID=<?php echo $quizID; ?>" class="edit-btn">Edit</a>
          <a href="delete_question.php?id=<?php echo $q['id']; ?>&quizID=<?php echo $quizID; ?>" class="delete-btn" onclick="return confirm('Are you sure you want to delete this question?');">Delete</a>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php else: ?>
    <div style="text-align:center; padding: 40px; background: white; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-top: 20px;">
      <p style="font-size: 1.2em; margin-bottom: 20px; color: #666;">No questions found in this quiz yet.</p>
      <a href="add_question.php?quizID=<?php echo $quizID; ?>" class="add-question-btn" style="font-size: 1.1em; padding: 12px 25px;">+ Add Your First Question</a>
    </div>
  <?php endif; ?>
</div>
</body>
</html>