<?php
session_start();
include '../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['quiz_started'])) {
    $testId = $_POST['test_id'];
    $questions = $_SESSION['questions'];
    $test = $_SESSION['test_info'];

    $totalMarks = 0;
    $earnedMarks = 0;
    $results = [];

    foreach ($questions as $question) {
        $questionId = $question['id'];
        $mark = $question['mark'];
        $totalMarks += $mark;

        $userAnswer = $_POST['answer_' . $questionId] ?? null;

        // Check if answer is correct
        if ($userAnswer) {
            $checkStmt = mysqli_prepare($con, "SELECT is_correct FROM choice WHERE id = ?");
            mysqli_stmt_bind_param($checkStmt, "i", $userAnswer);
            mysqli_stmt_execute($checkStmt);
            $result = mysqli_stmt_get_result($checkStmt);
            $choice = mysqli_fetch_assoc($result);

            if ($choice && $choice['is_correct']) {
                $earnedMarks += $mark;
                $results[$questionId] = ['correct' => true, 'mark' => $mark];
            } else {
                $results[$questionId] = ['correct' => false, 'mark' => 0];
            }
            mysqli_stmt_close($checkStmt);
        } else {
            $results[$questionId] = ['correct' => false, 'mark' => 0];
        }
    }

    $percentage = ($totalMarks > 0) ? round(($earnedMarks / $totalMarks) * 100, 2) : 0;

    // Save test attempt to database (without user tracking for now)
    $startTime = date('Y-m-d H:i:s', $_SESSION['start_time']);

    $attemptStmt = mysqli_prepare($con, "INSERT INTO test_attempt (test_id, total_marks, earned_marks, percentage, started_at) VALUES (?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($attemptStmt, "iidds", $testId, $totalMarks, $earnedMarks, $percentage, $startTime);
    mysqli_stmt_execute($attemptStmt);
    $attemptId = mysqli_insert_id($con);
    mysqli_stmt_close($attemptStmt);

    // Save individual answers
    $answerStmt = mysqli_prepare($con, "INSERT INTO user_answer (attempt_id, question_id, choice_id, is_correct, marks_earned) VALUES (?, ?, ?, ?, ?)");

    foreach ($questions as $question) {
        $questionId = $question['id'];
        $userAnswer = $_POST['answer_' . $questionId] ?? null;
        $isCorrect = $results[$questionId]['correct'] ? 1 : 0;
        $marksEarned = $results[$questionId]['mark'];

        mysqli_stmt_bind_param($answerStmt, "iiiii", $attemptId, $questionId, $userAnswer, $isCorrect, $marksEarned);
        mysqli_stmt_execute($answerStmt);
    }
    mysqli_stmt_close($answerStmt);

    // Clear session
    unset($_SESSION['quiz_started']);
    unset($_SESSION['test_id']);
    unset($_SESSION['start_time']);
    unset($_SESSION['questions']);
    unset($_SESSION['test_info']);

    mysqli_close($con);
?>
    <!DOCTYPE html>
    <html lang="en">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Quiz Results</title>
        <link rel="stylesheet" href="../styles/admin_start_quiz.css" />
    </head>

    <body>
        <div class="results-container">
            <h1>Quiz Completed!</h1>
            <div class="results-summary">
                <h2><?php echo htmlspecialchars($test['test_title']); ?></h2>
                <div class="score-card">
                    <div class="score-item">
                        <span class="score-label">Your Score:</span>
                        <span class="score-value"><?php echo $earnedMarks; ?> / <?php echo $totalMarks; ?></span>
                    </div>
                    <div class="score-item">
                        <span class="score-label">Percentage:</span>
                        <span class="score-value <?php echo $percentage >= 50 ? 'pass' : 'fail'; ?>">
                            <?php echo $percentage; ?>%
                        </span>
                    </div>
                </div>

                <div class="results-details">
                    <h3>Question Results:</h3>
                    <?php foreach ($questions as $index => $question): ?>
                        <div class="result-item <?php echo $results[$question['id']]['correct'] ? 'correct' : 'incorrect'; ?>">
                            <span class="result-icon"><?php echo $results[$question['id']]['correct'] ? '✓' : '✗'; ?></span>
                            <span class="result-text">
                                Question <?php echo $index + 1; ?>:
                                <?php echo htmlspecialchars($question['question_description']); ?>
                            </span>
                            <span class="result-mark">
                                <?php echo $results[$question['id']]['mark']; ?> / <?php echo $question['mark']; ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <a href="start_quiz.php" class="back-button">Take Another Quiz</a>
            </div>
        </div>
    </body>

    </html>
<?php
} else {
    header("Location: start_quiz.php");
    exit();
}
?>