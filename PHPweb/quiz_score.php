<?php
require_once 'config.php';


requireLogin();

if (!isLearner()) {
    header("Location: login.php");
    exit();
}

// Calculate score and process feedback
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quizID = $_POST['quizID'];
    $rating = $_POST['rating'];
    $comments = trim($_POST['comments']);
    
    // Insert feedback
    $stmt = $pdo->prepare("INSERT INTO quizfeedback (quizID, learnerID, rating, comments, date) VALUES (?, ?, ?, ?, CURDATE())");
    $stmt->execute([$quizID, $_SESSION['user_id'], $rating, $comments]);
    
    header("Location: learnerpage.php");
    exit();
}

// Get quiz results from session or calculate
$score = isset($_SESSION['quiz_score']) ? $_SESSION['quiz_score'] : 0;
$quizID = isset($_SESSION['quiz_id']) ? $_SESSION['quiz_id'] : 0;
$totalQuestions = isset($_SESSION['total_questions']) ? $_SESSION['total_questions'] : 1;

$percentage = ($score / $totalQuestions) * 100;

// Get quiz details
$stmt = $pdo->prepare("
    SELECT q.*, t.topicName, u.firstName, u.lastName, u.photoFileName 
    FROM quiz q 
    JOIN topic t ON q.topicID = t.id 
    JOIN user u ON q.educatorID = u.id 
    WHERE q.id = ?
");
$stmt->execute([$quizID]);
$quiz = $stmt->fetch(PDO::FETCH_ASSOC);

// Record taken quiz
if ($quizID && !isset($_SESSION['quiz_recorded'])) {
    $stmt = $pdo->prepare("INSERT INTO takenquiz (quizID, learnerID, score) VALUES (?, ?, ?)");
    $stmt->execute([$quizID, $_SESSION['user_id'], $percentage]);
    $_SESSION['quiz_recorded'] = true;
}
?>
<!DOCTYPE html>
<!--
Click nbfs://nbhost/SystemFileSystem/Templates/Licenses/license-default.txt to change this license
Click nbfs://nbhost/SystemFileSystem/Templates/ClientSide/html.html to edit this template
-->
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Quiz Score and Feedback</title>
  <style>
    :root {
      --primary: #4a6fa5;
      --accent: #6d28d9;
      --danger: #e2293f;
      --light: #f9f9f9;
      --dark: #1f2937;
    }

    * {
      box-sizing: border-box;
      font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
      margin: 0;
      padding: 0;
    }

    body {
      background: var(--light);
      color: var(--dark);
      display: flex;
      flex-direction: column;
      min-height: 100vh;
    }

    header {
      background: var(--primary);
      color: white;
      text-align: center;
      padding: 1rem;
    }

    .container {
      flex: 1;
      padding: 2rem;
      max-width: 900px;
      margin: auto;
    }

    .card {
      background: white;
      border-radius: 12px;
      padding: 1.5rem;
      margin-bottom: 1.5rem;
      box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    }

    h2, h3 {
      margin-bottom: 1rem;
      color: var(--primary);
    }

    .btn {
      display: inline-block;
      padding: 0.6rem 1.2rem;
      border-radius: 8px;
      text-decoration: none;
      font-size: 0.95rem;
      transition: all 0.3s;
      margin-top: 1rem;
      cursor: pointer;
    }

    .btn-outline {
      border: 2px solid var(--primary);
      color: var(--primary);
      background: transparent;
    }
    .btn-outline:hover {
      background: var(--primary);
      color: white;
    }

    .btn-primary {
      background: var(--accent);
      color: white;
      border: none;
    }
    .btn-primary:hover {
      background: #5b21b6;
    }

    .score-display {
      font-size: 1.2rem;
      font-weight: bold;
      color: green;
      margin: 1rem 0;
    }

    .educator-info {
      display: flex;
      align-items: center;
      gap: 1rem;
      margin: 1rem 0;
    }

    .educator-info img {
      width: 60px;
      height: 60px;
      border-radius: 50%;
      object-fit: cover;
    }

    .video-container {
      margin: 1rem auto;
      border-radius: 12px;
      overflow: hidden;
      max-width: 600px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }

    .video-container video {
      display: block;
      width: 100%;
      height: auto;
    }

    form {
      display: flex;
      flex-direction: column;
      gap: 1rem;
    }

    label {
      font-weight: bold;
      color: var(--dark);
    }

    select, textarea {
      padding: 0.6rem;
      border-radius: 8px;
      border: 1px solid #ccc;
      font-size: 1rem;
      resize: vertical;
    }

    textarea {
      min-height: 100px;
    }

    footer {
      background: var(--primary);
      color: white;
      text-align: center;
      padding: 1rem;
      margin-top: auto;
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
      color: white;
      font-size:28px;
      font-weight:700;
    }
  </style>
</head>
<body>
  <header>
    <img src="images/logo.png" alt="Questify Logo">
    <h1>Questify</h1>
  </header>

  <div class="container">
    <div class="card">
      <h2>Quiz in <?php echo htmlspecialchars($quiz['topicName']); ?></h2>
      <a href="learnerpage.php" class="btn btn-outline">Back to Homepage</a>

      <div class="educator-info">
        <img src="uploads/<?php echo htmlspecialchars($quiz['photoFileName']); ?>" alt="Educator Photo" onerror="this.src='images/Educator.png'">
        <span><strong>Educator:</strong> <?php echo htmlspecialchars($quiz['firstName'] . ' ' . $quiz['lastName']); ?></span>
      </div>

      <div class="score-display">Quiz Score: <?php echo number_format($percentage, 1); ?>%</div>

      <div class="video-container">
        <video id="resultVideo" autoplay muted controls>
<source id="videoSource" src="<?= $scorePercent >= 50 ? 'congrats.mp4' : 'Keep Going.mp4' ?>" type="video/mp4">
          Your browser does not support the video tag.
        </video>
      </div>
    </div>

    <div class="card">
      <h3>Feedback about Quiz:</h3>
      <form method="POST">
        <input type="hidden" name="quizID" value="<?php echo $quizID; ?>">
        
        <label for="rating">Rating (out of 5):</label>
        <select id="rating" name="rating" required>
          <option value="1">1 - Poor</option>
          <option value="2">2 - Fair</option>
          <option value="3" selected>3 - Good</option>
          <option value="4">4 - Very Good</option>
          <option value="5">5 - Excellent</option>
        </select>

        <label for="comments">Comments:</label>
        <textarea id="comments" name="comments" rows="5" placeholder="Write your feedback..."></textarea>

        <button type="submit" class="btn btn-primary">Submit Feedback</button>
      </form>
    </div>
  </div>

  <footer>
    <p>&copy; 2025 Questify. All rights reserved.</p>
  </footer>

  <script>
    const score = <?php echo $percentage; ?>;
    const video = document.getElementById("resultVideo");
    const source = document.getElementById("videoSource");
    
    if (score < 50) {
      source.src = "Keep Going.mp4";
    } else {
      source.src = "congrats.mp4";
    }
    
    video.load();
  </script>
</body>
</html>
