<?php
session_start();
include '../includes/db.php';

// Handle viewing a specific attempt's details
$viewAttempt = null;
$attemptAnswers = [];
if (isset($_GET['attempt_id'])) {
    $attemptId = (int)$_GET['attempt_id'];

    // Fetch attempt info with test title
    $attemptStmt = mysqli_prepare($con, "SELECT ta.*, t.test_title, t.test_description 
                                          FROM test_attempt ta 
                                          JOIN test t ON ta.test_id = t.id 
                                          WHERE ta.id = ?");
    mysqli_stmt_bind_param($attemptStmt, "i", $attemptId);
    mysqli_stmt_execute($attemptStmt);
    $attemptResult = mysqli_stmt_get_result($attemptStmt);
    $viewAttempt = mysqli_fetch_assoc($attemptResult);
    mysqli_stmt_close($attemptStmt);

    if ($viewAttempt) {
        // Fetch answers for this attempt with question text and chosen/correct choice
        $answersStmt = mysqli_prepare($con, "SELECT ua.*, q.question_description, 
                                                     c_chosen.choice_text AS chosen_text,
                                                     c_correct.choice_text AS correct_text
                                              FROM user_answer ua
                                              JOIN question q ON ua.question_id = q.id
                                              LEFT JOIN choice c_chosen ON ua.choice_id = c_chosen.id
                                              LEFT JOIN (SELECT * FROM choice WHERE is_correct = 1) c_correct 
                                                   ON c_correct.question_id = q.id
                                              WHERE ua.attempt_id = ?
                                              ORDER BY ua.id ASC");
        mysqli_stmt_bind_param($answersStmt, "i", $attemptId);
        mysqli_stmt_execute($answersStmt);
        $answersResult = mysqli_stmt_get_result($answersStmt);
        while ($row = mysqli_fetch_assoc($answersResult)) {
            $attemptAnswers[] = $row;
        }
        mysqli_stmt_close($answersStmt);
    }
}

// Handle deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_attempt'])) {
    $deleteId = (int)$_POST['delete_attempt'];

    // Delete user answers first (foreign key)
    $delAnswers = mysqli_prepare($con, "DELETE FROM user_answer WHERE attempt_id = ?");
    mysqli_stmt_bind_param($delAnswers, "i", $deleteId);
    mysqli_stmt_execute($delAnswers);
    mysqli_stmt_close($delAnswers);

    // Delete the attempt
    $delAttempt = mysqli_prepare($con, "DELETE FROM test_attempt WHERE id = ?");
    mysqli_stmt_bind_param($delAttempt, "i", $deleteId);
    mysqli_stmt_execute($delAttempt);
    mysqli_stmt_close($delAttempt);

    header("Location: attempts.php");
    exit();
}

// Fetch all attempts
$attemptsQuery = "SELECT ta.*, t.test_title 
                  FROM test_attempt ta 
                  JOIN test t ON ta.test_id = t.id 
                  ORDER BY ta.started_at DESC";
$attemptsResult = mysqli_query($con, $attemptsQuery);
$attempts = [];
while ($row = mysqli_fetch_assoc($attemptsResult)) {
    $attempts[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $viewAttempt ? 'Attempt Details' : 'Quiz Attempts'; ?></title>
    <link rel="stylesheet" href="../styles/admin_attempts.css" />
</head>

<body>

    <?php if ($viewAttempt): ?>
        <!-- Attempt Detail View -->
        <div class="attempts-container">
            <div class="detail-header">
                <a href="attempts.php" class="back-link">&larr; Back to Attempts</a>
                <h1>Attempt Details</h1>
            </div>

            <div class="attempt-summary-card">
                <h2><?php echo htmlspecialchars($viewAttempt['test_title']); ?></h2>
                <?php if (!empty($viewAttempt['test_description'])): ?>
                    <p class="test-desc"><?php echo htmlspecialchars($viewAttempt['test_description']); ?></p>
                <?php endif; ?>

                <div class="score-card">
                    <div class="score-item">
                        <span class="score-label">Score:</span>
                        <span class="score-value"><?php echo $viewAttempt['earned_marks']; ?> / <?php echo $viewAttempt['total_marks']; ?></span>
                    </div>
                    <div class="score-item">
                        <span class="score-label">Percentage:</span>
                        <span class="score-value <?php echo $viewAttempt['percentage'] >= 50 ? 'pass' : 'fail'; ?>">
                            <?php echo $viewAttempt['percentage']; ?>%
                        </span>
                    </div>
                    <div class="score-item">
                        <span class="score-label">Date:</span>
                        <span class="score-value date-value"><?php echo date('M d, Y – h:i A', strtotime($viewAttempt['started_at'])); ?></span>
                    </div>
                </div>
            </div>

            <div class="answers-section">
                <h3>Question-by-Question Review</h3>
                <?php foreach ($attemptAnswers as $index => $answer): ?>
                    <div class="answer-card <?php echo $answer['is_correct'] ? 'correct' : 'incorrect'; ?>">
                        <div class="answer-header">
                            <span class="answer-number">Question <?php echo $index + 1; ?></span>
                            <span class="answer-icon"><?php echo $answer['is_correct'] ? '✓' : '✗'; ?></span>
                        </div>
                        <p class="answer-question"><?php echo htmlspecialchars($answer['question_description']); ?></p>
                        <div class="answer-details">
                            <div class="answer-row">
                                <span class="answer-label">Your Answer:</span>
                                <span class="answer-text <?php echo $answer['is_correct'] ? 'text-correct' : 'text-incorrect'; ?>">
                                    <?php echo $answer['chosen_text'] ? htmlspecialchars($answer['chosen_text']) : '<em>No answer</em>'; ?>
                                </span>
                            </div>
                            <?php if (!$answer['is_correct']): ?>
                                <div class="answer-row">
                                    <span class="answer-label">Correct Answer:</span>
                                    <span class="answer-text text-correct"><?php echo htmlspecialchars($answer['correct_text']); ?></span>
                                </div>
                            <?php endif; ?>
                            <div class="answer-row">
                                <span class="answer-label">Marks:</span>
                                <span class="answer-text"><?php echo $answer['marks_earned']; ?> earned</span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <a href="attempts.php" class="back-button">Back to All Attempts</a>
        </div>

    <?php else: ?>
        <!-- Attempts List View -->
        <div class="attempts-container">
            <h1>Quiz Attempts</h1>

            <?php if (empty($attempts)): ?>
                <div class="empty-state">
                    <p>No quiz attempts found.</p>
                    <a href="start_quiz.php" class="back-button">Take a Quiz</a>
                </div>
            <?php else: ?>
                <div class="attempts-table-wrapper">
                    <table class="attempts-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Test</th>
                                <th>Score</th>
                                <th>Percentage</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($attempts as $index => $attempt): ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>
                                    <td><?php echo htmlspecialchars($attempt['test_title']); ?></td>
                                    <td><?php echo $attempt['earned_marks']; ?> / <?php echo $attempt['total_marks']; ?></td>
                                    <td>
                                        <span class="percentage-badge <?php echo $attempt['percentage'] >= 50 ? 'pass' : 'fail'; ?>">
                                            <?php echo $attempt['percentage']; ?>%
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y – h:i A', strtotime($attempt['started_at'])); ?></td>
                                    <td class="actions-cell">
                                        <a href="attempts.php?attempt_id=<?php echo $attempt['id']; ?>" class="btn-view">View</a>
                                        <form method="post" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this attempt?');">
                                            <input type="hidden" name="delete_attempt" value="<?php echo $attempt['id']; ?>">
                                            <button type="submit" class="btn-delete">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <a href="start_quiz.php" class="back-button">Take Another Quiz</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

</body>

</html>
<?php mysqli_close($con); ?>