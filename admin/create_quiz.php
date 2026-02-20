<body>
    <?php include '../includes/db.php'; ?>
    <link rel="stylesheet" href="../styles/admin_create_quiz.css" />
    <div class="admin-create-quiz-container">
        <form method="post" action="create_quiz.php" class="admin-create-quiz-form">
            <input type="text" name="test_title" placeholder="Enter test title" required />
            <textarea name="test_description" placeholder="Enter test description" required></textarea>
            <div class="questions-selection">
                <?php
                $questionsResult = mysqli_query($con, "SELECT * FROM question");
                while ($question = mysqli_fetch_assoc($questionsResult)) {
                    echo '<div class="question-item">';
                    echo '<input type="checkbox" name="selected_questions[]" value="' . $question['id'] . '" />';
                    echo '<span>' . htmlspecialchars($question['question_description']) . '</span>';
                    echo '</div>';
                }
                ?>
            </div>

            <input type="number" name="time_limit" placeholder="Time limit (minutes)" required />
            <div class="shuffle-option">
                <input type="checkbox" name="is_shuffled" /> <span>Shuffle Questions</span>
                <br />
            </div>
            <button type="submit" class="submit_quiz_button">Create Test</button>
        </form>
    </div>
</body>
<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $testTitle = $_POST['test_title'];
    $testDescription = $_POST['test_description'];
    $selectedQuestions = $_POST['selected_questions'] ?? [];
    $timeLimit = $_POST['time_limit'];
    $isShuffled = isset($_POST['is_shuffled']) ? 1 : 0;

    // Insert test into database
    $stmt = mysqli_prepare($con, "INSERT INTO test (test_title, test_description, time_limit, is_shuffled) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "ssii", $testTitle, $testDescription, $timeLimit, $isShuffled);

    if (mysqli_stmt_execute($stmt)) {
        $testId = mysqli_insert_id($con);

        // Insert test questions into database
        $testQuestionStmt = mysqli_prepare($con, "INSERT INTO test_question (test_id, question_id, mark) VALUES (?, ?, ?)");

        foreach ($selectedQuestions as $questionId) {
            $mark = 1; // Default mark value
            mysqli_stmt_bind_param($testQuestionStmt, "iii", $testId, $questionId, $mark);
            mysqli_stmt_execute($testQuestionStmt);
        }

        mysqli_stmt_close($testQuestionStmt);

        echo "<h2>Test Created Successfully!</h2>";
        echo "<p><strong>Title:</strong> " . htmlspecialchars($testTitle) . "</p>";
        echo "<p><strong>Description:</strong> " . htmlspecialchars($testDescription) . "</p>";
        echo "<p><strong>Time Limit:</strong> " . htmlspecialchars($timeLimit) . " minutes</p>";
        echo "<p><strong>Shuffle Questions:</strong> " . ($isShuffled ? "Yes" : "No") . "</p>";
        echo "<p><strong>Selected Questions:</strong></p>";
        echo "<ul>";
        foreach ($selectedQuestions as $questionId) {
            $questionResult = mysqli_query($con, "SELECT question_description FROM question WHERE id = " . intval($questionId));
            if ($question = mysqli_fetch_assoc($questionResult)) {
                echo "<li>" . htmlspecialchars($question['question_description']) . "</li>";
            }
        }
        echo "</ul>";
    } else {
        echo "<h2>Error creating test: " . mysqli_error($con) . "</h2>";
    }

    mysqli_stmt_close($stmt);
}
?>