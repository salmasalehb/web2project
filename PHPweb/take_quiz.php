<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ===== Database Connection =====
$servername = "localhost";
$username = "root";
$password = "root";
$dbname = "questify_full1"; // FIXED: Changed to correct database name

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

// ===== Check for quiz ID =====
if (!isset($_GET['quizID'])) {
  die("<p style='color:red; text-align:center;'>No quiz selected.</p>");
}
$quizID = intval($_GET['quizID']);

// ===== Retrieve quiz + topic + educator details =====
$quizQuery = "
  SELECT q.id, t.topicName, u.firstName, u.lastName, u.photoFileName
  FROM quiz q
  JOIN topic t ON q.topicID = t.id
  JOIN user u ON q.educatorID = u.id  -- FIXED: Changed to user table
  WHERE q.id = $quizID
";
$quizResult = $conn->query($quizQuery);
if (!$quizResult || $quizResult->num_rows == 0) {
  die("<p style='color:red; text-align:center;'>Quiz not found.</p>");
}
$quizData = $quizResult->fetch_assoc();

// ===== Retrieve questions =====
$qSql = "SELECT * FROM quizquestion WHERE quizID = $quizID";
$qResult = $conn->query($qSql);
$questions = [];

if ($qResult && $qResult->num_rows > 0) {
  while ($row = $qResult->fetch_assoc()) {
    $questions[] = $row;
  }
}

// ===== Randomly select up to 5 questions =====
shuffle($questions);
if (count($questions) > 5) {
  $questions = array_slice($questions, 0, 5);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title><?php echo htmlspecialchars($quizData['topicName']); ?> Quiz</title>
  
   <style>
    body { 
	font-family: Arial, sans-serif; 
	background:#f5f7fa; 
	margin:0; 
	padding:20px; 
	color:#333; }
	
    .container { 
	background:#fff; 
	padding:25px; 
	border-radius:8px; 
	max-width:800px; 
	margin:auto; 
	box-shadow:0 2px 10px rgba(0,0,0,0.08); }
  
    h2 { 
	text-align:center; 
	color:#4a6fa5; 
	margin-bottom:20px; }
  
    .quiz-info { 
	text-align:center; 
	margin-bottom:20px; }
	
    .quiz-info h2 { margin-bottom:8px; }
	
    .quiz-info p { 
	color:#555; 
	font-size:14px; }
  
    .question {
	margin-bottom:20px; 
	padding:15px; 
	border:1px solid #ddd; 
	border-radius:8px; 
	background:#fafafa; }
	
    .question p { 
	font-weight:600; 
	margin-bottom:10px; }
	
    .choices label { 
	display:block; 
	margin:6px 0; 
	font-weight:normal; }
	
    .choices input { margin-right:8px; }
  
    button[type="submit"] { 
      display:block; 
      width:100%; 
      padding:12px; 
      background:#4a6fa5; 
      color:white; 
      border:none; 
      border-radius:6px; 
      font-weight:700; 
      cursor:pointer; 
      margin-top:15px; 
    }
    button[type="submit"]:hover { background:#2c4d78; }
  
   
    header {
      display:flex;
      align-items:center;
      justify-content:center;
      gap:12px;
      padding:15px 0;
      border-bottom:2px solid #4a6fa5;
      margin-bottom:20px;
    }

    header img {
      width:90px;
      height:90px;
      border-radius:12px;       
      object-fit:cover;         
      transition:transform 0.3s ease, box-shadow 0.3s ease;
      box-shadow:0 2px 6px rgba(0,0,0,0.15);
    }

    header img:hover {
      transform:scale(1.1) rotate(-3deg);
      box-shadow:0 4px 12px rgba(0,0,0,0.25);
    }

    header h1 {
      color:#4a6fa5;
      font-size:28px;
      font-weight:700;
    }

    .educator-photo {
      width:70px;
      height:70px;
      border-radius:50%;
      object-fit:cover;
      margin-top:8px;
    }
    
  </style>
</head>

<body>
  <header>
    <img src="images/logo.png" alt="Questify Logo">
    <h1>Questify - Take Quiz</h1>
  </header>

  <main> 
    <div class="container">
          
      <div class="quiz-info">
        <h2>Quiz in <?php echo htmlspecialchars($quizData['topicName']); ?></h2>
        <p>
          <?php if (!empty($quizData['photoFileName'])): ?>
            <img id="eduPhoto" class="educator-photo" src="uploads/<?php echo htmlspecialchars($quizData['photoFileName']); ?>" alt="Educator Photo">
          <?php endif; ?>
          <br><strong>By: <?php echo htmlspecialchars($quizData['firstName'] . ' ' . $quizData['lastName']); ?></strong>
        </p>
      </div>

      <form action="quiz_score.php" method="POST">
        <input type="hidden" name="quizID" value="<?php echo $quizID; ?>">

        <?php
        $qNum = 1;
        foreach ($questions as $q):
        ?>
          <div class="question">
            <p><?php echo $qNum++ . ". " . htmlspecialchars($q['question']); ?>
              <?php if (!empty($q['questionFigureFileName'])): ?>
                <br><img src="uploads/<?php echo htmlspecialchars($q['questionFigureFileName']); ?>" alt="Question Image" style="max-width:150px; display:block; margin-top:10px;">
              <?php endif; ?>
            </p>

            <input type="hidden" name="questionIDs[]" value="<?php echo $q['id']; ?>">

            <div class="choices">
              <label><input type="radio" name="q<?php echo $q['id']; ?>" value="A" required>A- <?php echo htmlspecialchars($q['answerA']); ?></label>
              <label><input type="radio" name="q<?php echo $q['id']; ?>" value="B" required>B- <?php echo htmlspecialchars($q['answerB']); ?></label>
              <label><input type="radio" name="q<?php echo $q['id']; ?>" value="C" required>C- <?php echo htmlspecialchars($q['answerC']); ?></label>
              <label><input type="radio" name="q<?php echo $q['id']; ?>" value="D" required>D- <?php echo htmlspecialchars($q['answerD']); ?></label>
            </div>
          </div>
        <?php endforeach; ?>

        <?php if (count($questions) > 0): ?>
          <button type="submit">Submit Quiz</button>
        <?php else: ?>
          <p style="text-align:center; color:#666;">No questions available in this quiz.</p>
        <?php endif; ?>
      </form>
    </div>
  </main> 
</body>
</html>