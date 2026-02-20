<?php
session_start();
include '../includes/db.php';

// Check if quiz is in progress
$quizInProgress = isset($_SESSION['quiz_started']) && $_SESSION['quiz_started'];
$testId = $_SESSION['test_id'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Start Quiz</title>
    <link rel="stylesheet" href="../styles/admin_start_quiz.css" />
</head>

<body>
    <div class="admin-start-quiz-container">
        <?php if (!$quizInProgress): ?>
            <!-- Quiz Selection Form -->
            <h1>Select a Test</h1>
            <form method="post" action="start_quiz.php" class="admin-start-quiz-form">
                <select name="test_id" required>
                    <option value="" disabled selected>Select a test to start</option>
                    <?php
                    $testsResult = mysqli_query($con, "SELECT * FROM test");
                    while ($test = mysqli_fetch_assoc($testsResult)) {
                        echo '<option value="' . $test['id'] . '">' . htmlspecialchars($test['test_title']) . '</option>';
                    }
                    ?>
                </select>
                <button type="submit" name="start_quiz" class="start_quiz_button">Start Test</button>
            </form>
        <?php endif; ?>
    </div>

    <?php
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['start_quiz'])) {
        $testId = $_POST['test_id'];

        // Fetch test details
        $testStmt = mysqli_prepare($con, "SELECT * FROM test WHERE id = ?");
        mysqli_stmt_bind_param($testStmt, "i", $testId);
        mysqli_stmt_execute($testStmt);
        $testResult = mysqli_stmt_get_result($testStmt);
        $test = mysqli_fetch_assoc($testResult);

        if ($test) {
            $_SESSION['quiz_started'] = true;
            $_SESSION['test_id'] = $testId;
            $_SESSION['start_time'] = time();

            // Fetch questions with marks
            $questionsStmt = mysqli_prepare($con, "SELECT q.id, q.question_description, tq.mark 
                                               FROM question q 
                                               JOIN test_question tq ON q.id = tq.question_id 
                                               WHERE tq.test_id = ?");
            mysqli_stmt_bind_param($questionsStmt, "i", $testId);
            mysqli_stmt_execute($questionsStmt);
            $questionsResult = mysqli_stmt_get_result($questionsStmt);

            $questions = [];
            while ($question = mysqli_fetch_assoc($questionsResult)) {
                $questions[] = $question;
            }

            // Shuffle questions if needed
            if ($test['is_shuffled']) {
                shuffle($questions);
            }

            $_SESSION['questions'] = $questions;
            $_SESSION['test_info'] = $test;

            mysqli_stmt_close($questionsStmt);
            mysqli_stmt_close($testStmt);

            header("Location: start_quiz.php");
            exit();
        }
    }

    if ($quizInProgress && isset($_SESSION['test_info'])):
        $test = $_SESSION['test_info'];
        $questions = $_SESSION['questions'];
        $startTime = $_SESSION['start_time'];
        $timeLimit = $test['time_limit'] * 60; // Convert to seconds
    ?>
        <div class="quiz-container">
            <div class="quiz-header">
                <h1><?php echo htmlspecialchars($test['test_title']); ?></h1>
                <p><?php echo htmlspecialchars($test['test_description']); ?></p>
                <div class="quiz-info">
                    <span class="time-limit">Time Remaining: <span id="timer"><?php echo $test['time_limit']; ?>:00</span></span>
                </div>
            </div>

            <form method="post" action="submit_quiz.php" id="quizForm">
                <input type="hidden" name="test_id" value="<?php echo $testId; ?>">

                <?php foreach ($questions as $index => $question): ?>
                    <div class="question-card">
                        <div class="question-header">
                            <span class="question-number">Question <?php echo $index + 1; ?></span>
                            <span class="question-mark"><?php echo $question['mark']; ?> mark(s)</span>
                        </div>
                        <p class="question-text"><?php echo htmlspecialchars($question['question_description']); ?></p>

                        <?php
                        // Fetch choices
                        $choicesStmt = mysqli_prepare($con, "SELECT * FROM choice WHERE question_id = ?");
                        mysqli_stmt_bind_param($choicesStmt, "i", $question['id']);
                        mysqli_stmt_execute($choicesStmt);
                        $choicesResult = mysqli_stmt_get_result($choicesStmt);

                        $choices = [];
                        while ($choice = mysqli_fetch_assoc($choicesResult)) {
                            $choices[] = $choice;
                        }
                        mysqli_stmt_close($choicesStmt);
                        ?>

                        <div class="choices-container">
                            <?php foreach ($choices as $choice): ?>
                                <label class="choice-label">
                                    <input type="radio" name="answer_<?php echo $question['id']; ?>"
                                        value="<?php echo $choice['id']; ?>" required>
                                    <span><?php echo htmlspecialchars($choice['choice_text']); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <button type="submit" class="submit-quiz-button">Submit Quiz</button>
            </form>
        </div>

        <script>
            // Timer functionality
            const timeLimit = <?php echo $timeLimit; ?>;
            const startTime = <?php echo $startTime; ?>;
            const timerDisplay = document.getElementById('timer');
            const quizForm = document.getElementById('quizForm');

            function updateTimer() {
                const currentTime = Math.floor(Date.now() / 1000);
                const elapsedTime = currentTime - startTime;
                const remainingTime = timeLimit - elapsedTime;

                if (remainingTime <= 0) {
                    clearInterval(timerInterval);
                    alert('Time is up! Submitting your quiz...');
                    quizForm.submit();
                    return;
                }

                const minutes = Math.floor(remainingTime / 60);
                const seconds = remainingTime % 60;
                timerDisplay.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;

                // Warning when 1 minute left
                if (remainingTime <= 60) {
                    timerDisplay.style.color = '#dc3545';
                    timerDisplay.style.fontWeight = 'bold';
                }
            }

            const timerInterval = setInterval(updateTimer, 1000);
            updateTimer();

            // Prevent accidental page refresh
            let isSubmitting = false;

            quizForm.addEventListener('submit', function() {
                isSubmitting = true;
            });

            window.addEventListener('beforeunload', function(e) {
                if (!isSubmitting) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            });
        </script>
    <?php endif; ?>

</body>

</html>