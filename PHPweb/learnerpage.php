<?php
session_start();

// ===== SHOW ALL ERRORS =====
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ===== SIMPLE DATABASE CONNECTION =====
$conn = mysqli_connect("localhost", "root", "root", "questify_full1");
if (!$conn) {
    die("❌ Database connection failed: " . mysqli_connect_error());
}

// ===== a. Check if user is logged in and is a learner =====
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'learner') {
    header("Location: login.php?error=unauthorized");
    exit();
}

$learnerID = $_SESSION['user_id'];

// ===== b. Get learner info from database =====
$userQuery = mysqli_query($conn, "SELECT firstName, lastName, emailAddress, photoFileName FROM user WHERE id = '$learnerID' LIMIT 1");

if ($userQuery && mysqli_num_rows($userQuery) > 0) {
    $userData = mysqli_fetch_assoc($userQuery);
    $firstName = $userData['firstName'] ?? '';
    $lastName  = $userData['lastName'] ?? '';
    $email     = $userData['emailAddress'] ?? '';
    $photo     = $userData['photoFileName'] ?? '';
} else {
    $firstName = $_SESSION['first_name'] ?? '';
    $lastName  = $_SESSION['last_name'] ?? '';
    $email     = $_SESSION['email'] ?? '';
    $photo     = $_SESSION['photo'] ?? '';
}

// ===== c. Retrieve topics from DB =====
$topicsResult = mysqli_query($conn, "SELECT id, topicName FROM topic");

// ===== d/e. Retrieve quizzes =====
$filterTopic = "";
if ($_SERVER['REQUEST_METHOD'] === "POST" && isset($_POST['topic_id']) && $_POST['topic_id'] !== "all") {
    $topicID = intval($_POST['topic_id']);
    $quizSql = "
        SELECT q.id AS quizID, t.topicName, u.firstName AS educatorFN, u.lastName AS educatorLN,
               (SELECT COUNT(*) FROM quizquestion qq WHERE qq.quizID = q.id) AS questionCount
        FROM quiz q
        JOIN user u ON q.educatorID = u.id
        JOIN topic t ON q.topicID = t.id
        WHERE t.id = $topicID";
} else {
    $quizSql = "
        SELECT q.id AS quizID, t.topicName, u.firstName AS educatorFN, u.lastName AS educatorLN,
               (SELECT COUNT(*) FROM quizquestion qq WHERE qq.quizID = q.id) AS questionCount
        FROM quiz q
        JOIN user u ON q.educatorID = u.id
        JOIN topic t ON q.topicID = t.id";
}
$quizResult = mysqli_query($conn, $quizSql);

// ===== f. Retrieve recommended questions =====
$recSql = "
    SELECT 
        r.id,
        t.topicName,
        u.firstName AS educatorFN,
        u.lastName AS educatorLN,
        r.question,
        r.answerA,
        r.answerB,
        r.answerC,
        r.answerD,
        r.correctAnswer,
        r.status,
        r.comments,
        r.questionFigureFileName
    FROM recommendedquestion r
    JOIN quiz q ON r.quizID = q.id
    JOIN topic t ON q.topicID = t.id
    JOIN user u ON q.educatorID = u.id
    WHERE r.learnerID = '$learnerID'
";
$recResult = mysqli_query($conn, $recSql);

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Learner Homepage - Questify</title>
  <style>
    body {
      margin: 0;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background-color: #f4f6f9;
      color: #333;
    }
    .container {
      width: 90%;
      max-width: 1000px;
      margin: 2rem auto;
      background: white;
      padding: 2rem;
      border-radius: 12px;
      box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
    h2, h3 {
      color: #4a6fa5;
    }
    table, th, td {
      border: 1px solid #ccc;
      border-collapse: collapse;
      padding: 10px;
      text-align: left;
    }
    table {
      width: 100%;
      margin-bottom: 2rem;
    }
    .profile-img {
      width: 60px;
      height: 60px;
      object-fit: cover;
      border-radius: 50%;
    }
    footer {
      text-align: center;
      padding: 1rem;
      background: #4a6fa5;
      color: white;
      margin-top: 2rem;
    }
    button {
      background-color: #4a6fa5;
      color: white;
      border: none;
      padding: 0.6rem 1.2rem;
      border-radius: 6px;
      cursor: pointer;
      font-size: 1rem;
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
    <p><a href="logout.php">Log Out</a></p>
  </header>

  <h2>Welcome, <?php echo htmlspecialchars($firstName); ?>!</h2>

  <div class="container">
    <section>
      <h3>Your Information</h3>
      <p><strong>First Name:</strong> <?php echo htmlspecialchars($firstName); ?></p>
      <p><strong>Last Name:</strong> <?php echo htmlspecialchars($lastName); ?></p>
      <p><strong>Email:</strong> <?php echo htmlspecialchars($email); ?></p>
      <?php
$photoPath = 'uploads/' . $photo;
if (empty($photo) || !file_exists($photoPath)) {
    $photoPath = 'images/default_avatar.jpg';
}
?>
<img src="<?php echo htmlspecialchars($photoPath); ?>" class="profile-img" alt="Profile Image">

    </section>

    <hr>

    <section>
      <h3>Available Quizzes</h3>
      <form method="POST">
        <label for="topic_id">Filter by Topic:</label>
        <select name="topic_id" id="topic_id">
          <option value="all">All Topics</option>
          <?php while ($t = mysqli_fetch_assoc($topicsResult)): ?>
            <option value="<?php echo $t['id']; ?>"><?php echo htmlspecialchars($t['topicName']); ?></option>
          <?php endwhile; ?>
        </select>
        <button type="submit">Filter</button>
      </form>

      <table>
        <tr>
          <th>Topic</th>
          <th>Educator</th>
          <th>Questions</th>
          <th>Take Quiz</th>
        </tr>
        <?php while ($q = mysqli_fetch_assoc($quizResult)): ?>
        <tr>
          <td><?php echo htmlspecialchars($q['topicName']); ?></td>
          <td><?php echo "Educator " . htmlspecialchars($q['educatorFN']) . " " . htmlspecialchars($q['educatorLN']); ?></td>
          <td><?php echo $q['questionCount']; ?></td>
          <td>
            <?php if ($q['questionCount'] > 0): ?>
              <a href="take_quiz.php?quizID=<?php echo $q['quizID']; ?>">Take Quiz</a>
            <?php endif; ?>
          </td>
        </tr>
        <?php endwhile; ?>
      </table>
    </section>

    <hr>

    <section>
  <h3>Your Recommended Questions</h3>
  <table>
    <tr>
      <th>Topic</th>
      <th>Educator</th>
      <th>Question</th>
      <th>Status</th>
      <th>Comment</th>
    </tr>
    <?php while ($r = mysqli_fetch_assoc($recResult)): ?>
    <tr>
      <td><?php echo htmlspecialchars($r['topicName']); ?></td>

      <td>
        <?php
          // Fetch educator image (from DB)
          $educatorID = $r['educatorFN'] ? htmlspecialchars($r['educatorFN']) : '';
          $eduImg = '';

          $imgQuery = mysqli_query($conn, "
            SELECT photoFileName FROM user 
            WHERE firstName = '" . mysqli_real_escape_string($conn, $r['educatorFN']) . "' 
              AND lastName = '" . mysqli_real_escape_string($conn, $r['educatorLN']) . "' 
              AND userType = 'educator' 
            LIMIT 1
          ");
          if ($imgQuery && mysqli_num_rows($imgQuery) > 0) {
              $imgRow = mysqli_fetch_assoc($imgQuery);
              $eduImg = $imgRow['photoFileName'];
          }
        ?>

        <?php if (!empty($eduImg)): ?>
          <img src="uploads/<?php echo htmlspecialchars($eduImg); ?>" class="profile-img" alt="Educator">
        <?php endif; ?>

        <?php echo "Dr. " . htmlspecialchars($r['educatorFN']) . " " . htmlspecialchars($r['educatorLN']); ?>
      </td>

      <td>
        <p><strong>Q:</strong> <?php echo htmlspecialchars($r['question']); ?></p>

        <?php if (!empty($r['questionFigureFileName'])): ?>
          <img src="uploads/<?php echo htmlspecialchars($r['questionFigureFileName']); ?>" 
               width="100" height="100" 
               style="border-radius:10px; margin-top:5px;" 
               alt="Question Figure"><br>
        <?php endif; ?>

        <ul>
          <?php
            $correct = strtoupper(trim($r['correctAnswer']));
            $answers = [
              'A' => $r['answerA'],
              'B' => $r['answerB'],
              'C' => $r['answerC'],
              'D' => $r['answerD']
            ];
            foreach ($answers as $key => $ans) {
                $isCorrect = ($correct === $key);
                echo "<li style='" . ($isCorrect ? "font-weight:bold; color:green;" : "") . "'>"
                    . htmlspecialchars($ans ?? '') . "</li>";
            }
          ?>
        </ul>
      </td>

      <td><?php echo ucfirst($r['status']); ?></td>
      <td><?php echo htmlspecialchars($r['comments'] ?? ''); ?></td>
    </tr>
    <?php endwhile; ?>
  </table>
</section>

  </div>

  <footer>
    <p>© 2025 Questify. All rights reserved.</p>
  </footer>

  <?php mysqli_close($conn); ?>
</body>
</html>
