<?php
session_start();

require_once 'config.php';
requireLogin();

if (!isEducator()) {
    header("Location: login.php");
    exit();
}

// Database connection
$host = 'localhost';
$dbname = 'questify_full1';
$username = 'root'; // Change as needed
$password = 'root'; // Change as needed

$conn = new mysqli($host, $username, $password, $dbname,3306);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$educator_id = $_SESSION['user_id'];

// Get educator information
$educator_query = "SELECT * FROM User WHERE id = ?";
$educator_stmt = $conn->prepare($educator_query);
$educator_stmt->bind_param("i", $educator_id);
$educator_stmt->execute();
$educator_result = $educator_stmt->get_result();
$educator = $educator_result->fetch_assoc();
$educator_stmt->close();

// Get educator's quizzes with statistics
$quizzes_query = "
    SELECT 
        q.id as quizID,
        t.topicName,
        COUNT(DISTINCT qq.id) as question_count,
        COUNT(DISTINCT tq.id) as taken_count,
        AVG(tq.score) as avg_score,
        AVG(qf.rating) as avg_rating,
        COUNT(DISTINCT qf.id) as feedback_count
    FROM Quiz q
    JOIN Topic t ON q.topicID = t.id
    LEFT JOIN quizquestion qq ON q.id = qq.quizID
    LEFT JOIN TakenQuiz tq ON q.id = tq.quizID
    LEFT JOIN QuizFeedback qf ON q.id = qf.quizID
    WHERE q.educatorID = ?
    GROUP BY q.id, t.topicName
    ORDER BY t.topicName
";
$quizzes_stmt = $conn->prepare($quizzes_query);
$quizzes_stmt->bind_param("i", $educator_id);
$quizzes_stmt->execute();
$quizzes_result = $quizzes_stmt->get_result();
$quizzes = $quizzes_result->fetch_all(MYSQLI_ASSOC);
$quizzes_stmt->close();

// Get pending recommended questions
$recommendations_query = "
    SELECT 
        rq.id,
        rq.question,
        rq.questionFigureFileName,
        rq.answerA,
        rq.answerB,
        rq.answerC,
        rq.answerD,
        rq.correctAnswer,
        rq.comments as learner_comments,
        rq.quizID,
        t.topicName,
        u.id as learner_id,
        u.firstName,
        u.lastName,
        u.photoFileName
    FROM RecommendedQuestion rq
    JOIN Quiz q ON rq.quizID = q.id
    JOIN Topic t ON q.topicID = t.id
    JOIN User u ON rq.learnerID = u.id
    WHERE q.educatorID = ? AND rq.status = 'pending'
    ORDER BY rq.id DESC
";
$recommendations_stmt = $conn->prepare($recommendations_query);
$recommendations_stmt->bind_param("i", $educator_id);
$recommendations_stmt->execute();
$recommendations_result = $recommendations_stmt->get_result();
$recommendations = $recommendations_result->fetch_all(MYSQLI_ASSOC);
$recommendations_stmt->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Educator Dashboard | Quiz System</title>
    <script src="script.js" defer></script>
   
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f5f7fa;
            color: #333;
            line-height: 1.6;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 2px solid #4a6fa5;
            margin-bottom: 20px;
        }
        
        .welcome {
            font-size: 24px;
            color: #4a6fa5;
            font-weight: 600;
        }
        
        .logout a {
            color: #e2293f;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }
        
        .logout a:hover {
            color: #b51d2f;
            text-decoration: underline;
        }
        
        .educator-info {
            display: flex;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            padding: 20px;
            margin-bottom: 30px;
        }
        
        .educator-photo {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #4a6fa5;
            margin-right: 30px;
        }
        
        .educator-details {
            flex: 1;
        }
        
        .educator-details h2 {
            color: #4a6fa5;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eaeaea;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 15px;
        }
        
        .info-item {
            margin-bottom: 10px;
        }
        
        .info-label {
            font-weight: 600;
            color: #555;
        }
        
        section {
            margin-bottom: 40px;
        }
        
        h2 {
            color: #4a6fa5;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #4a6fa5;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
            overflow: hidden;
        }
        
        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #eaeaea;
        }
        
        th {
            background-color: #4a6fa5;
            color: white;
            font-weight: 600;
        }
        
        tr:hover {
            background-color: #f9f9f9;
        }
        
        .topic-link {
            color: #4a6fa5;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }
        
        .topic-link:hover {
            color: #2c4d78;
            text-decoration: underline;
        }
        
        .comments-link {
            color: #e2293f;
            text-decoration: none;
            font-weight: 500;
        }
        
        .comments-link:hover {
            text-decoration: underline;
        }
        
        .question-container {
            background: #f9f9f9;
            padding: 15px;
            border-radius: 6px;
            border-left: 4px solid #4a6fa5;
        }
        
        .question-text {
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        .question-figure {
            max-width: 100%;
            margin-bottom: 10px;
            border-radius: 4px;
        }
        
        .answer-option {
            margin: 5px 0;
            padding: 5px;
        }
        
        .correct-answer {
            background-color: #e6f7e6;
            border: 1px solid #3cb371;
            border-radius: 4px;
            padding: 8px;
            font-weight: 500;
            color: #2e8b57;
        }
        
        .review-form textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            resize: vertical;
            margin-bottom: 10px;
        }
        
        .approval-options {
            display: flex;
            gap: 15px;
            margin-bottom: 10px;
        }
        
        .submit-btn {
            background-color: #4a6fa5;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 500;
            transition: background-color 0.3s;
        }
        
        .submit-btn:hover {
            background-color: #2c4d78;
        }
        
        .learner-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .learner-photo {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .topic-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 15px;
            font-weight: 500;
            font-size: 0.9em;
        }
        
        .math-badge {
            background-color: #ff7675;
            color: white;
        }
        
        .science-badge {
            background-color: #74b9ff;
            color: white;
        }
        
        .history-badge {
            background-color: #fdcb6e;
            color: white;
        }
        
        .english-badge {
            background-color: #55efc4;
            color: white;
        }
        
        @media (max-width: 768px) {
            .educator-info {
                flex-direction: column;
                align-items: center;
                text-align: center;
            }
            
            .educator-photo {
                margin-right: 0;
                margin-bottom: 20px;
            }
            
            table {
                display: block;
                overflow-x: auto;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
        }
        
        header {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            padding: 15px 0;
            border-bottom: 2px solid #4a6fa5;
            margin-bottom: 20px;
        }

        header img {
            width: 90px;
            height: 90px;
            border-radius: 12px;       
            object-fit: cover;         
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            box-shadow: 0 2px 6px rgba(0,0,0,0.15);
        }

        header img:hover {
            transform: scale(1.1) rotate(-3deg);
            box-shadow: 0 4px 12px rgba(0,0,0,0.25);
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <img src="images/logo.png" alt="Questify Logo">
            <div class="welcome">Welcome <?php echo htmlspecialchars($educator['firstName']); ?></div>
            <div class="logout"><a href="logout.php">Log-out</a></div>
        </header>
        
        <div class="educator-info">
            <img src="<?php echo !empty($educator['photoFileName']) ? 'uploads/' . htmlspecialchars($educator['photoFileName']) : 'https://randomuser.me/api/portraits/women/12.jpg'; ?>" 
                 alt="Educator Photo" class="educator-photo">
            <div class="educator-details">
                <h2>Educator Information</h2>
                <div class="info-grid">
                    <div class="info-item"><span class="info-label">First Name:</span> <?php echo htmlspecialchars($educator['firstName']); ?></div>
                    <div class="info-item"><span class="info-label">Last Name:</span> <?php echo htmlspecialchars($educator['lastName']); ?></div>
                    <div class="info-item"><span class="info-label">Email:</span> <?php echo htmlspecialchars($educator['emailAddress']); ?></div>
                    <div class="info-item"><span class="info-label">User Type:</span> <?php echo htmlspecialchars(ucfirst($educator['userType'])); ?></div>
                </div>
            </div>
        </div>
        
        <section class="quizzes-section">
            <h2>Your Quizzes</h2>
            <?php if (count($quizzes) > 0): ?>
            
         
            
            
            <table>
                <thead>
                    <tr>
                        <th>Topic</th>
                        <th>Number of Questions</th>
                        <th>Quiz Statistics</th>
                        <th>Quiz Feedback</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($quizzes as $quiz): ?>
                    <tr>
                        <td>
                            <a href="quiz_page.php?quizID=<?php echo $quiz['quizID']; ?>" class="topic-link">
                                <span class="topic-badge 
                                    <?php 
                                    $topic_class = strtolower($quiz['topicName']);
                                    echo $topic_class . '-badge';
                                    ?>">
                                    <?php echo htmlspecialchars($quiz['topicName']); ?>
                                </span>
                            </a>
                        </td>
                        <td><?php echo $quiz['question_count']; ?></td>
                        <td>
                            <?php if ($quiz['taken_count'] > 0): ?>
                                Number of Quiz Takers: <?php echo $quiz['taken_count']; ?><br>
                                Average Score: <?php echo number_format($quiz['avg_score'], 1); ?>%
                            <?php else: ?>
                                Quiz not taken yet
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($quiz['feedback_count'] > 0): ?>
                                Average Rating: <?php echo number_format($quiz['avg_rating'], 1); ?>/5<br>
                                <a href="comments.php?quizID=<?php echo $quiz['quizID']; ?>" class="comments-link">View Comments</a>
                            <?php else: ?>
                                No feedback yet
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
                <p>No quizzes found. <a href="create_quiz.php">Create your first quiz</a></p>
            <?php endif; ?>
        </section>
        
        <section class="recommendations-section">
            <h2>Question Recommendations</h2>
            <?php if (count($recommendations) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Topic</th>
                        <th>Learner</th>
                        <th>Question</th>
                        <th>Review</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recommendations as $rec): ?>
                    <tr>
                        <td>
                            <span class="topic-badge 
                                <?php 
                                $topic_class = strtolower($rec['topicName']);
                                echo $topic_class . '-badge';
                                ?>">
                                <?php echo htmlspecialchars($rec['topicName']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="learner-info">
                                <img src="<?php echo !empty($rec['photoFileName']) ? 'uploads/' . htmlspecialchars($rec['photoFileName']) : 'https://randomuser.me/api/portraits/men/32.jpg'; ?>" 
                                     alt="Learner Photo" class="learner-photo">
                                <span><?php echo htmlspecialchars($rec['firstName'] . ' ' . $rec['lastName']); ?></span>
                            </div>
                        </td>
                        <td>
                            <div class="question-container">
                                <div class="question-text"><?php echo htmlspecialchars($rec['question']); ?></div>
                                <?php if (!empty($rec['questionFigureFileName'])): ?>
                                    <img src="uploads/<?php echo htmlspecialchars($rec['questionFigureFileName']); ?>" 
                                         alt="Question Figure" class="question-figure">
                                <?php endif; ?>
                                <div class="answer-option <?php echo $rec['correctAnswer'] === 'A' ? 'correct-answer' : ''; ?>">A) <?php echo htmlspecialchars($rec['answerA']); ?></div>
                                <div class="answer-option <?php echo $rec['correctAnswer'] === 'B' ? 'correct-answer' : ''; ?>">B) <?php echo htmlspecialchars($rec['answerB']); ?></div>
                                <div class="answer-option <?php echo $rec['correctAnswer'] === 'C' ? 'correct-answer' : ''; ?>">C) <?php echo htmlspecialchars($rec['answerC']); ?></div>
                                <div class="answer-option <?php echo $rec['correctAnswer'] === 'D' ? 'correct-answer' : ''; ?>">D) <?php echo htmlspecialchars($rec['answerD']); ?></div>
                                <?php if (!empty($rec['learner_comments'])): ?>
                                    <div style="margin-top: 10px; font-style: italic;">
                                        <strong>Learner's note:</strong> <?php echo htmlspecialchars($rec['learner_comments']); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <form class="review-form" action="process_recommendation.php" method="POST">
                                <input type="hidden" name="recommendation_id" value="<?php echo $rec['id']; ?>">
                                <input type="hidden" name="quiz_id" value="<?php echo $rec['quizID']; ?>">
                                <textarea name="educator_comments" placeholder="Comment for the learner..." rows="3"></textarea>
                                <div class="approval-options">
                                    <label>
                                        <input type="radio" name="status" value="approved" required> Approve
                                    </label>
                                    <label>
                                        <input type="radio" name="status" value="disapproved" required> Disapprove
                                    </label>
                                </div>
                                <button type="submit" class="submit-btn">Submit Review</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
                <p>No pending question recommendations.</p>
            <?php endif; ?>
        </section>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const deleteButtons = document.querySelectorAll('.delete-btn');
            
            deleteButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    const confirmDelete = confirm('Are you sure you want to delete this question?');
                    
                    if (confirmDelete) {
                        alert('Question deleted successfully!');
                    }
                });
            });
        });
    </script>
</body>
</html>