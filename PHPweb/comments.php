<?php
session_start();

// Check if user is logged in and is an educator
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'educator') {
    header("Location: login.php?error=access_denied");
    exit();
}

// Check if quiz_id is provided
if (!isset($_GET['quiz_id'])) {
    header("Location: educator_homepage.php?error=no_quiz_id");
    exit();
}

$quiz_id = $_GET['quiz_id'];

// Database connection
$host = 'localhost';
$dbname = 'questify_full';
$username = 'root'; // Change as needed
$password = 'root'; // Change as needed

$conn = new mysqli($host, $username, $password, $dbname , 3306);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get quiz and topic information
$quiz_query = "
    SELECT q.id, t.topicName 
    FROM Quiz q 
    JOIN Topic t ON q.topicID = t.id 
    WHERE q.id = ? AND q.educatorID = ?
";
$quiz_stmt = $conn->prepare($quiz_query);
$quiz_stmt->bind_param("ii", $quiz_id, $_SESSION['user_id']);
$quiz_stmt->execute();
$quiz_result = $quiz_stmt->get_result();
$quiz = $quiz_result->fetch_assoc();
$quiz_stmt->close();

if (!$quiz) {
    header("Location: educator_homepage.php?error=quiz_not_found");
    exit();
}

// Get all feedback for this quiz with learner information, ordered from newest to oldest
$feedback_query = "
    SELECT qf.rating, qf.comments, qf.date, u.firstName, u.lastName
    FROM QuizFeedback qf
    JOIN User u ON qf.learnerID = u.id
    WHERE qf.quizID = ?
    ORDER BY qf.date DESC
";
$feedback_stmt = $conn->prepare($feedback_query);
$feedback_stmt->bind_param("i", $quiz_id);
$feedback_stmt->execute();
$feedback_result = $feedback_stmt->get_result();
$feedbacks = $feedback_result->fetch_all(MYSQLI_ASSOC);
$feedback_stmt->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Comments Page</title>
  <style>
    :root {
      --primary:#4a6fa5; 
      --accent:#6d28d9; 
      --danger:#e2293f;
    }

    body {
      font-family: Segoe UI, Tahoma, Geneva, Verdana, sans-serif;
      margin: 20px;
      background-color: #f5f7fa;
      color: #333;
    }

    .container {
      max-width: 800px;
      margin: auto;
    }

    
    h2 {
      text-align: center;
      margin-bottom: 10px;
      color: var(--primary);
      font-size: 28px;
      font-weight: bold;
    }

    .subtitle {
      text-align: center;
      font-size: 14px;
      color: #777;
      margin-bottom: 25px;
    }

    
    .comment-box {
      background: #fff;
      border: 1px solid #ddd;
      border-radius: 8px;
      padding: 15px 20px;
      margin-bottom: 20px;
      box-shadow: 0 2px 6px rgba(0,0,0,0.08);
      transition: transform 0.2s ease;
    }

    .comment-box:hover {
      transform: scale(1.01);
    }

    .stars {
      color: #FFD700;
      font-size: 18px;
      margin-bottom: 8px;
    }

    .comment-text {
      font-size: 15px;
      color: #444;
      margin: 5px 0 10px;
      line-height: 1.5;
    }

    .date {
      font-size: 0.85em;
      color: #666;
      display: block;
      text-align: right;
    }

    .user-info {
        font-size: 0.9em;
        color: #4a6fa5;
        margin-bottom: 5px;
        font-weight: 500;
    }
    
    .no-comments {
        text-align: center;
        padding: 40px;
        color: #666;
        font-style: italic;
        background: white;
        border-radius: 8px;
        border: 2px dashed #ddd;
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
    
    .back-link {
      display: block;
      width: fit-content;
      margin: 30px auto 0;
      text-decoration: none;
      color: #fff;
      background: linear-gradient(90deg, var(--primary), #2f4c73);
      padding: 12px 22px;
      border-radius: 30px;
      font-weight: bold;
      font-size: 15px;
      text-align: center;
      box-shadow: 0 4px 6px rgba(0,0,0,0.2);
      transition: all 0.3s ease;
    }

    .back-link:hover {
      background: linear-gradient(90deg, #2f4c73, #1d334d);
      transform: translateY(-2px);
    }
   
  </style>
</head>
<body>
<header>
    <img src="images/logo.png" alt="Questify Logo">
    </header>

  <div class="container">
   
    <h2 id="quiz-title">Comments for <?php echo htmlspecialchars($quiz['topicName']); ?> Quiz</h2>
    <p class="subtitle">Comments are shown from newest to oldest</p>

    <?php if (count($feedbacks) > 0): ?>
        <?php foreach ($feedbacks as $feedback): ?>
        <div class="comment-box">
            <div class="stars">
                <?php
                // Generate star rating display
                $rating = $feedback['rating'];
                for ($i = 1; $i <= 5; $i++) {
                    if ($i <= $rating) {
                        echo '⭐';
                    } else {
                        echo '☆';
                    }
                }
                ?>
                <span style="color: #666; font-size: 14px; margin-left: 8px;">(<?php echo $rating; ?>/5)</span>
            </div>
            
            <div class="user-info">
                From: <?php echo htmlspecialchars($feedback['firstName'] . ' ' . $feedback['lastName']); ?>
            </div>
            
            <?php if (!empty($feedback['comments'])): ?>
                <p class="comment-text">"<?php echo htmlspecialchars($feedback['comments']); ?>"</p>
            <?php else: ?>
                <p class="comment-text" style="color: #999; font-style: italic;">No comment provided</p>
            <?php endif; ?>
            
            <span class="date">
                <?php 
                // Format the date nicely
                $date = new DateTime($feedback['date']);
                echo $date->format('d M Y');
                ?>
            </span>
        </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="no-comments">
            <h3>No comments yet</h3>
            <p>This quiz hasn't received any feedback yet.</p>
        </div>
    <?php endif; ?>

    <!-- Back link -->
    <a href="educator_homepage.php" class="back-link">⬅ Back to Educator Homepage</a>
  </div>

</body>
</html>