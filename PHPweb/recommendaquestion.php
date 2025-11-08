<?php
session_start();

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
$conn = mysqli_connect("localhost", "root", "root", "questify_full");
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Make sure user is logged in and is a learner
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'learner') {
    header("Location: login.php?error=unauthorized");
    exit();
}

$learnerID = $_SESSION['user_id'];

// ===== Get topics and quizzes =====
$topicsResult = mysqli_query($conn, "SELECT * FROM topic");
$quizResult   = mysqli_query($conn, "
    SELECT q.id, t.topicName, u.firstName, u.lastName 
    FROM quiz q
    JOIN topic t ON q.topicID = t.id
    JOIN user u ON q.educatorID = u.id
");

// ===== Handle form submission =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quizID = intval($_POST['quiz']); // user selects quiz, not educator/topic separately
    $questionText = mysqli_real_escape_string($conn, $_POST['question']);
    $answerA = mysqli_real_escape_string($conn, $_POST['choice1']);
    $answerB = mysqli_real_escape_string($conn, $_POST['choice2']);
    $answerC = mysqli_real_escape_string($conn, $_POST['choice3']);
    $answerD = mysqli_real_escape_string($conn, $_POST['choice4']);
    $correct = $_POST['correct'];

    // Handle optional image upload
    $figureFile = '';
    if (isset($_FILES['figure']) && $_FILES['figure']['error'] === UPLOAD_ERR_OK) {
        $fileExt = pathinfo($_FILES['figure']['name'], PATHINFO_EXTENSION);
        $figureFile = uniqid() . '_' . time() . '.' . $fileExt;
        move_uploaded_file($_FILES['figure']['tmp_name'], 'uploads/' . $figureFile);
    }

    // Insert into DB
    $insertSQL = "
        INSERT INTO recommendedquestion
        (quizID, learnerID, question, questionFigureFileName, answerA, answerB, answerC, answerD, correctAnswer, status)
        VALUES
        ('$quizID', '$learnerID', '$questionText', '$figureFile', '$answerA', '$answerB', '$answerC', '$answerD', '$correct', 'pending')
    ";

    if (mysqli_query($conn, $insertSQL)) {
        header("Location: learnerpage.php?success=1");
        exit();
    } else {
        echo "<p style='color:red; text-align:center;'>Error saving question: " . mysqli_error($conn) . "</p>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Recommend a Question</title>
  <style>
    body {
      margin: 0;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background-color: #f4f6f9;
      color: #333;
    }
    .container {
      width: 90%;
      max-width: 800px;
      margin: 2rem auto;
      background: white;
      padding: 2rem;
      border-radius: 12px;
      box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
    h2 {
      color: #4a6fa5;
    }
    label {
      font-weight: bold;
    }
    input[type="text"], select, textarea, input[type="file"] {
      padding: 8px;
      width: 100%;
      border: 1px solid #ccc;
      border-radius: 6px;
    }
    button {
      background-color: #4a6fa5;
      color: white;
      border: none;
      padding: 0.8rem 1.2rem;
      border-radius: 6px;
      cursor: pointer;
      font-size: 1rem;
    }
    button:hover {
      background-color: #3b5883;
    }
    header {
      display:flex;
      align-items:center;
      justify-content:center;
      gap:12px;
      padding:15px 0;
      border-bottom:2px solid #4a6fa5;
      margin-bottom:20px;
    }
    header h1 { color:#4a6fa5; font-size:28px; font-weight:700; }
    header img { width:90px; height:90px; border-radius:12px; object-fit:cover; }
  </style>
</head>
<body>
  <header>
    <img src="images/logo.png" alt="Questify Logo">
    <h1>Questify</h1>
    <p><a href="learnerpage.php">Back to Homepage</a></p>
  </header>

  <div class="container">
    <h2>Recommend a New Question</h2>
    <form method="POST" enctype="multipart/form-data">
      
      <label for="quiz">Select Quiz (Topic - Educator):</label>
      <select id="quiz" name="quiz" required>
        <option value="">-- Select Quiz --</option>
        <?php while ($q = mysqli_fetch_assoc($quizResult)): ?>
          <option value="<?php echo $q['id']; ?>">
            <?php echo htmlspecialchars($q['topicName'] . " - " . $q['firstName'] . " " . $q['lastName']); ?>
          </option>
        <?php endwhile; ?>
      </select>

      <label for="question">Question Text:</label>
      <textarea id="question" name="question" rows="3" required></textarea>

      <label>Answer choices:</label>
      <input type="text" name="choice1" placeholder="Choice 1" required>
      <input type="text" name="choice2" placeholder="Choice 2" required>
      <input type="text" name="choice3" placeholder="Choice 3" required>
      <input type="text" name="choice4" placeholder="Choice 4" required>

      <label for="correct">Correct Answer:</label>
      <select id="correct" name="correct" required>
        <option value="">Select the correct choice</option>
        <option value="A">Choice 1</option>
        <option value="B">Choice 2</option>
        <option value="C">Choice 3</option>
        <option value="D">Choice 4</option>
      </select>

      <label for="figure">Upload an Optional Figure:</label>
      <input type="file" name="figure" accept="image/*">

      <button type="submit">Submit Recommendation</button>
    </form>
  </div>

  <footer>
    <p>© 2025 Questify. All rights reserved.</p>
  </footer>
</body>
</html>
