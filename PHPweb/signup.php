<?php
require_once 'config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim($_POST['firstName']);
    $lastName = trim($_POST['lastName']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $userType = $_POST['userType'];
    $topics = isset($_POST['topics']) ? $_POST['topics'] : [];

    // Validate required fields
    if (empty($firstName) || empty($lastName) || empty($email) || empty($password) || empty($userType)) {
        $error = 'All fields are required';
    } elseif ($userType === 'educator' && empty($topics)) {
        $error = 'Please select at least one topic for educator account';
    } else {
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM user WHERE emailAddress = ?");
        $stmt->execute([$email]);
        
        if ($stmt->rowCount() > 0) {
            $error = 'Email address already exists';
        } else {
            // Handle file upload
            $photoFileName = DEFAULT_PHOTO;
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $fileExtension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                $photoFileName = uniqid() . '_' . time() . '.' . $fileExtension;
                $uploadPath = UPLOAD_DIR . $photoFileName;
                
                if (!move_uploaded_file($_FILES['photo']['tmp_name'], $uploadPath)) {
                    $photoFileName = DEFAULT_PHOTO;
                }
            }

            // Hash password
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            // Insert user
            $stmt = $pdo->prepare("INSERT INTO user (firstName, lastName, emailAddress, password, photoFileName, userType) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$firstName, $lastName, $email, $hashedPassword, $photoFileName, $userType]);
            $userID = $pdo->lastInsertId();

            // Create quizzes for educator and copy default questions
            if ($userType === 'educator') {
                foreach ($topics as $topicID) {
                    // Create quiz for the topic
                    $stmt = $pdo->prepare("INSERT INTO quiz (educatorID, topicID) VALUES (?, ?)");
                    $stmt->execute([$userID, $topicID]);
                    $newQuizID = $pdo->lastInsertId();
                    
                    // Copy default questions for this topic from educator ID 1 (the template educator)
                    $copyStmt = $pdo->prepare("
                        INSERT INTO quizquestion (quizID, question, questionFigureFileName, answerA, answerB, answerC, answerD, correctAnswer)
                        SELECT ?, question, questionFigureFileName, answerA, answerB, answerC, answerD, correctAnswer
                        FROM quizquestion qq
                        JOIN quiz q ON qq.quizID = q.id
                        WHERE q.topicID = ? AND q.educatorID = 1
                    ");
                    $copyStmt->execute([$newQuizID, $topicID]);
                }
            }

            // Set session and redirect
            $_SESSION['user_id'] = $userID;
            $_SESSION['user_type'] = $userType;
            $_SESSION['first_name'] = $firstName;
            
            $success = 'Registration successful! Redirecting...';
            
            // Redirect after 2 seconds
            header("Refresh: 2; URL=" . ($userType === 'educator' ? 'educator_homepage.php' : 'learnerpage.php'));
        }
    }
}

// Get topics for dropdown
$topics = $pdo->query("SELECT * FROM topic")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<!--
Click nbfs://nbhost/SystemFileSystem/Templates/Licenses/license-default.txt to change this license
Click nbfs://nbhost/SystemFileSystem/Templates/ClientSide/html.html to edit this template
-->

<html lang="en"><head>
  <meta charset="UTF-8">
  <title>Questify - Sign Up</title>
  <link rel="stylesheet" href="style.css">
  <style>
    * 
	{margin:0; 
	padding:0; 
	box-sizing:border-box;
	font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;}
	
    body {background-color:#f5f7fa;
	color:#333;
	line-height:1.6;}
	
    header {display:flex; 
	justify-content:center;
	align-items:center; 
	padding:15px 0;
	border-bottom:2px solid #4a6fa5;
	margin-bottom:20px;}
	
    header h1 {color:#4a6fa5; font-size:28px; font-weight:700;}
    .container {max-width:500px; margin:0 auto; padding:20px;}
    .card {background:white; border-radius:8px; box-shadow:0 2px 10px rgba(0,0,0,0.1); padding:30px;}
    .card h2 {text-align:center; margin-bottom:20px; color:#4a6fa5; font-size:24px;}
    input[type="text"], input[type="email"], input[type="password"], input[type="file"] {
      width:100%; padding:10px; margin:8px 0; border:1px solid #ddd; border-radius:6px; outline:none;
    }
	
    input:focus {border-color:#4a6fa5;}
	
    button {
	width:100%;
	background-color:#4a6fa5;
	color:white; 
	border:none; 
	padding:12px;
	border-radius:6px;
      font-size:16px; 
	  font-weight:600; 
	  cursor:pointer;
	  transition:background 0.3s;}
	  
    button:hover {
	background-color:#2c4d78;
	}
    .user-type-selection{
	display:flex; 
	gap:1rem; 
	justify-content:center;
	margin:1.5rem 0;}
	
    .user-type-card {
	flex:1; 
	text-align:center; 
	padding:1rem; 
	border:2px solid #ccc; 
	border-radius:10px;
	cursor: pointer;
	transition: all 0.3s ease;
	}
	
    .user-type-card:hover {
	border-color: #4a6fa5;
	background-color: #f8f9fa;
	}
	
    .user-type-card.selected {
	border-color: #4a6fa5;
	background-color: #e7f1ff;
	}
	
    footer {
	text-align:center; 
	padding:15px; 
	margin-top:30px; 
	border-top:1px solid #ddd; 
	color:#555; 
	font-size:14px;}
   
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
  
    .hidden { display: none; }
    .error { color: red; margin: 10px 0; text-align: center; font-weight: bold; }
    .success { color: green; margin: 10px 0; text-align: center; font-weight: bold; }
    
    .topics-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
        margin: 15px 0;
    }
    
    .topic-card {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 8px;
        border: 1px solid #ddd;
        border-radius: 6px;
        cursor: pointer;
        transition: background-color 0.2s;
    }
    
    .topic-card:hover {
        background-color: #f5f5f5;
    }
    
    .topic-card.selected {
        background-color: #e7f1ff;
        border-color: #4a6fa5;
    }
    
    .educator-note {
        background-color: #e7f1ff;
        border-left: 4px solid #4a6fa5;
        padding: 10px;
        margin: 10px 0;
        border-radius: 4px;
        font-size: 0.9em;
    }
  </style>
</head>
<body>
  <header>
    <img src="images/logo.png" alt="Logo" class="logo">
    <h1>Questify</h1>
  </header>

  <div class="container">
    <div class="card">
      <h2>Create an Account</h2>

      <?php if ($error): ?>
        <div class="error"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>
      
      <?php if ($success): ?>
        <div class="success"><?php echo htmlspecialchars($success); ?></div>
      <?php endif; ?>

      <div class="user-type-selection">
        <div class="user-type-card" id="learnerCard" onclick="selectUserType('learner')">
          <h3>Learner</h3>
          <p>I want to take quizzes</p>
        </div>
        <div class="user-type-card" id="educatorCard" onclick="selectUserType('educator')">
          <h3>Educator</h3>
          <p>I want to create quizzes</p>
        </div>
      </div>

      <form id="learnerForm" class="hidden" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="userType" value="learner">
        <input type="text" name="firstName" placeholder="First Name" required value="<?php echo isset($_POST['firstName']) ? htmlspecialchars($_POST['firstName']) : ''; ?>">
        <input type="text" name="lastName" placeholder="Last Name" required value="<?php echo isset($_POST['lastName']) ? htmlspecialchars($_POST['lastName']) : ''; ?>">
        <input type="email" name="email" placeholder="Email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
        <input type="password" name="password" placeholder="Password" required>
        <input type="file" name="photo" accept="image/*">
        <button type="submit">Sign Up</button>
      </form>

      <form id="educatorForm" class="hidden" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="userType" value="educator">
        <input type="text" name="firstName" placeholder="First Name" required value="<?php echo isset($_POST['firstName']) ? htmlspecialchars($_POST['firstName']) : ''; ?>">
        <input type="text" name="lastName" placeholder="Last Name" required value="<?php echo isset($_POST['lastName']) ? htmlspecialchars($_POST['lastName']) : ''; ?>">
        <input type="email" name="email" placeholder="Email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
        <input type="password" name="password" placeholder="Password" required>
        <input type="file" name="photo" accept="image/*">

        <div class="educator-note">
          <strong>Note:</strong> As an educator, you'll start with default questions for each selected topic that you can customize later.
        </div>

        <p><strong>Select topics you want to teach:</strong></p>
        <div class="topics-grid">
          <?php foreach ($topics as $topic): ?>
            <label class="topic-card">
              <input type="checkbox" name="topics[]" value="<?php echo $topic['id']; ?>" 
                     onchange="this.parentElement.classList.toggle('selected', this.checked)">
              <span><?php echo htmlspecialchars($topic['topicName']); ?></span>
            </label>
          <?php endforeach; ?>
        </div>

        <button type="submit">Sign Up</button>
      </form>
    </div>
  </div>

  <footer>
    <p>© 2025 Questify. All rights reserved.</p>
  </footer>

  <script>
    function selectUserType(type) {
      // Hide both forms
      document.getElementById("learnerForm").classList.add("hidden");
      document.getElementById("educatorForm").classList.add("hidden");

      // Remove selected class from both cards
      document.getElementById("learnerCard").classList.remove("selected");
      document.getElementById("educatorCard").classList.remove("selected");

      // Show selected form and highlight card
      if (type === "learner") {
        document.getElementById("learnerForm").classList.remove("hidden");
        document.getElementById("learnerCard").classList.add("selected");
      } else if (type === "educator") {
        document.getElementById("educatorForm").classList.remove("hidden");
        document.getElementById("educatorCard").classList.add("selected");
      }
    }

    // Add some client-side validation for educator topics
    document.addEventListener('DOMContentLoaded', function() {
      const educatorForm = document.getElementById('educatorForm');
      if (educatorForm) {
        educatorForm.addEventListener('submit', function(e) {
          const topicCheckboxes = educatorForm.querySelectorAll('input[name="topics[]"]');
          const checkedTopics = Array.from(topicCheckboxes).filter(cb => cb.checked);
          
          if (checkedTopics.length === 0) {
            e.preventDefault();
            alert('Please select at least one topic for your educator account.');
          }
        });
      }
    });
  </script>
</body></html>