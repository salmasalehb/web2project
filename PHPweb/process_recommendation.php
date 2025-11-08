<?php
session_start();

// Check if user is logged in and is an educator
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'educator') {
    header("Location: login.php?error=access_denied");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Database connection
    $host = 'localhost';
    $dbname = 'questify_full';
    $username = 'root';
    $password = 'root';

    $conn = new mysqli($host, $username, $password, $dbname);

    // Check connection
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    $recommendation_id = $_POST['recommendation_id'];
    $quiz_id = $_POST['quiz_id'];
    $status = $_POST['status'];
    $educator_comments = $_POST['educator_comments'] ?? '';

    // Update the recommendation status
    $update_query = "UPDATE RecommendedQuestion SET status = ?, comments = ? WHERE id = ?";
    $update_stmt = $conn->prepare($update_query);
    $update_stmt->bind_param("ssi", $status, $educator_comments, $recommendation_id);
    $update_stmt->execute();
    $update_stmt->close();

    // If approved, add the question to the quiz
    if ($status === 'approved') {
        // Get the recommended question data
        $get_rec_query = "SELECT * FROM RecommendedQuestion WHERE id = ?";
        $get_rec_stmt = $conn->prepare($get_rec_query);
        $get_rec_stmt->bind_param("i", $recommendation_id);
        $get_rec_stmt->execute();
        $result = $get_rec_stmt->get_result();
        $recommended_question = $result->fetch_assoc();
        $get_rec_stmt->close();

        // Insert into QuizQuestion table
        $insert_query = "
            INSERT INTO QuizQuestion (quizID, question, questionFigureFileName, answerA, answerB, answerC, answerD, correctAnswer)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ";
        $insert_stmt = $conn->prepare($insert_query);
        $insert_stmt->bind_param(
            "isssssss", 
            $quiz_id,
            $recommended_question['question'],
            $recommended_question['questionFigureFileName'],
            $recommended_question['answerA'],
            $recommended_question['answerB'],
            $recommended_question['answerC'],
            $recommended_question['answerD'],
            $recommended_question['correctAnswer']
        );
        $insert_stmt->execute();
        $insert_stmt->close();
    }

    $conn->close();

    // Redirect back to educator homepage
    header("Location: educator_homepage.php?message=recommendation_processed");
    exit();
} else {
    header("Location: educator_homepage.php");
    exit();
}
?>

