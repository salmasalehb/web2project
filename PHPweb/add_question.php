<?php
// ===== Get quiz ID from URL =====
if (!isset($_GET['quizID'])) {
  die("<p style='color:red; text-align:center;'>No quiz selected.</p>");
}
$quizID = intval($_GET['quizID']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Add Question</title>
  <style>
    body { font-family: Arial, sans-serif; background:#f5f7fa; padding:20px; }
    .form-container { background:#fff; padding:25px; border-radius:8px; max-width:700px; margin:auto; box-shadow:0 2px 10px rgba(0,0,0,0.08); }
    h1 { text-align:center; color:#4a6fa5; margin-bottom:10px;}
    label { display:block; margin-top:12px; font-weight:600; }
    select, input[type="text"], input[type="file"] { width:100%; padding:10px; margin-top:6px; border:1px solid #ccc; border-radius:6px; }
    .btn { margin-top:18px; width:100%; padding:12px; background:#4a6fa5; color:white; border:none; border-radius:6px; font-weight:700; cursor:pointer; }
    .btn:hover{ background:#2c4d78; }
    .note { font-size:13px; color:#666; margin-top:6px; }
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
  </style>
</head>
<body>
  <div class="form-container">
      <header>
        <img src="images/logo.png" alt="Questify Logo">
        <h1>Add New Question</h1>
      </header>

      
    <form action="add_question_action.php" method="POST" enctype="multipart/form-data">
  <input type="hidden" name="quizID" value="<?php echo htmlspecialchars($_GET['quizID']); ?>">


        <label for="question">Question</label>
        <input type="text" id="question" name="question" required>

        <label for="figure">Add a figure (optional)</label>
        <input type="file" id="figure" name="figure" accept="image/*">
        <div class="note">You can upload an image (optional).</div>

        <label for="optionA">Option A</label>
        <input type="text" id="optionA" name="answerA" required>

        <label for="optionB">Option B</label>
        <input type="text" id="optionB" name="answerB" required>

        <label for="optionC">Option C</label>
        <input type="text" id="optionC" name="answerC" required>

        <label for="optionD">Option D</label>
        <input type="text" id="optionD" name="answerD" required>

        <label for="correct">Correct Answer</label>
        <select id="correct" name="correctAnswer" required>
          <option value="A">A</option>
          <option value="B">B</option>
          <option value="C">C</option>
          <option value="D">D</option>
        </select>

        <button type="submit" class="btn">Add Question</button>
      </form>
  </div>
</body>
</html>
