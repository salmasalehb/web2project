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

// ===== Get Question ID and Quiz ID =====
if (!isset($_GET['id']) || !isset($_GET['quizID'])) {
  die("<p style='color:red; text-align:center;'>Invalid request.</p>");
}

$questionID = intval($_GET['id']);
$quizID = intval($_GET['quizID']);

// ===== Retrieve question data =====
$sql = "SELECT * FROM quizquestion WHERE id = $questionID";
$result = $conn->query($sql);

if (!$result || $result->num_rows == 0) {
  die("<p style='color:red; text-align:center;'>Question not found.</p>");
}

$row = $result->fetch_assoc();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Question</title>
  <style>
    body { font-family: Arial, sans-serif; background:#f5f7fa; padding:20px; }
    .form-container { background:#fff; padding:25px; border-radius:8px; max-width:700px; margin:auto; box-shadow:0 2px 10px rgba(0,0,0,0.08); }
    h1, h2 { text-align:center; color:#4a6fa5; margin-bottom:10px;}
    label { display:block; margin-top:12px; font-weight:600; }
    select, input[type="text"], input[type="file"], textarea { width:100%; padding:10px; margin-top:6px; border:1px solid #ccc; border-radius:6px; }
    .btn { margin-top:18px; padding:12px; background:#4a6fa5; color:white; border:none; border-radius:6px; font-weight:700; cursor:pointer; }
    .btn-full { width:100%; }
    .btn-danger { background:#d9534f; }
    .btn-danger:hover { background:#c9302c; }
    .btn:hover{ background:#2c4d78; }
    .note { font-size:13px; color:#666; margin-top:6px; }
    /* Smaller figure styling */
    #current-figure img { 
      max-width: 150px; 
      max-height: 150px;
      display:block; 
      margin-bottom:10px; 
      border-radius:6px; 
      box-shadow:0 1px 4px rgba(0,0,0,0.15);
      object-fit: contain;
    }
    .figure-actions { display: flex; gap: 10px; margin-top: 10px; }
    .current-figure-container { 
      background: #f8f9fa; 
      padding: 15px; 
      border-radius: 6px; 
      margin: 10px 0; 
      border-left: 4px solid #4a6fa5; 
    }
    .figure-preview { 
      display: flex; 
      align-items: center; 
      gap: 15px; 
      margin-top: 10px; 
    }
    .figure-info { 
      flex: 1; 
      font-size: 14px; 
      color: #666; 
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
  </style>
</head>
<body>
 <header>
    <img src="images/logo.png" alt="Questify Logo">
  </header>

  <div class="form-container">
    <h2>Edit Question</h2>
    <form action="edit_question_action.php" method="POST" enctype="multipart/form-data">

      <!-- hidden inputs -->
      <input type="hidden" name="id" value="<?php echo $questionID; ?>">
      <input type="hidden" name="quizID" value="<?php echo $quizID; ?>">

      <label>Question:</label>
      <textarea name="question" required><?php echo htmlspecialchars($row['question']); ?></textarea>

      <?php if (!empty($row['questionFigureFileName'])): ?>
        <div class="current-figure-container">
          <p><strong>Current Figure:</strong></p>
          <div class="figure-preview">
            <div id="current-figure">
              <img src="uploads/<?php echo htmlspecialchars($row['questionFigureFileName']); ?>" 
                   alt="Current Figure"
                   onerror="this.style.display='none'">
            </div>
            <div class="figure-info">
              <p><strong>File:</strong> <?php echo htmlspecialchars($row['questionFigureFileName']); ?></p>
              <p><strong>Size:</strong> 150px × 150px (preview)</p>
            </div>
          </div>
          <div class="figure-actions">
            <button type="button" class="btn btn-danger" onclick="deleteCurrentFigure()">Delete Current Figure</button>
          </div>
          <input type="hidden" name="currentFigureFileName" value="<?php echo htmlspecialchars($row['questionFigureFileName']); ?>">
        </div>
      <?php endif; ?>

      <label>Change Figure (optional):</label>
      <input type="file" name="figure" accept="image/*" id="figureInput">
      <div class="note">If you upload a new image, it will replace the current one. Maximum preview size: 150px × 150px</div>

      <label>Answer A:</label>
      <input type="text" name="answerA" value="<?php echo htmlspecialchars($row['answerA']); ?>" required>

      <label>Answer B:</label>
      <input type="text" name="answerB" value="<?php echo htmlspecialchars($row['answerB']); ?>" required>

      <label>Answer C:</label>
      <input type="text" name="answerC" value="<?php echo htmlspecialchars($row['answerC']); ?>" required>

      <label>Answer D:</label>
      <input type="text" name="answerD" value="<?php echo htmlspecialchars($row['answerD']); ?>" required>

      <label>Correct Answer:</label>
      <select name="correctAnswer" required>
        <option value="A" <?php if($row['correctAnswer']=='A') echo 'selected'; ?>>A</option>
        <option value="B" <?php if($row['correctAnswer']=='B') echo 'selected'; ?>>B</option>
        <option value="C" <?php if($row['correctAnswer']=='C') echo 'selected'; ?>>C</option>
        <option value="D" <?php if($row['correctAnswer']=='D') echo 'selected'; ?>>D</option>
      </select>

      <!-- Hidden field to track figure deletion -->
      <input type="hidden" name="deleteFigure" id="deleteFigure" value="0">

      <button type="submit" class="btn btn-full">Save Changes</button>
    </form>
    <p style="text-align:center; margin-top:15px;">
      <a href="quiz_page.php?quizID=<?php echo $quizID; ?>">Back to Quiz</a>
    </p>
  </div>

  <script>
    function deleteCurrentFigure() {
      if (confirm('Are you sure you want to delete the current figure? This action cannot be undone.')) {
        document.getElementById('deleteFigure').value = '1';
        document.getElementById('figureInput').value = '';
        
        // Hide the current figure display
        const figureContainer = document.querySelector('.current-figure-container');
        if (figureContainer) {
          figureContainer.innerHTML = '<p style="color: #d9534f; font-weight: bold;">Figure will be deleted when you save changes.</p>';
        }
      }
    }

    // Preview new image when selected
    document.getElementById('figureInput').addEventListener('change', function(e) {
      const file = e.target.files[0];
      if (file) {
        // Reset delete flag if user uploads a new image
        document.getElementById('deleteFigure').value = '0';
      }
    });
  </script>
</body>
</html>