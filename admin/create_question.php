<?php
include '../includes/db.php';
?>

<body>
    <link rel="stylesheet" href="../styles/admin_create_question.css" />
    <div class="admin-create-question-container">
        <form method="post" action="create_question.php" class="admin-create-question-form">
            <textarea name="question_text" placeholder="Enter question text" required></textarea>
            <div id="options-container"></div>
            <button type="button" class="add_option_button" onclick="addOption()">Add Option</button>
            <button type="submit" class="submit_question_button">Create Question</button>
        </form>
    </div>

    <script>
        let optionCount = 0;

        function addOption() {
            optionCount++;
            const optionsContainer = document.getElementById('options-container');

            const optionDiv = document.createElement('div');
            optionDiv.className = 'option-item';
            optionDiv.innerHTML = `
                <input type="radio" name="correct_option" value="${optionCount}" required />
                <input type="text" name="option_${optionCount}" placeholder="Option ${optionCount}" required/>
                <button type="button" class="remove_option_button" onclick="removeOption(this)">Remove</button>
            `;

            optionsContainer.appendChild(optionDiv);
        }

        function removeOption(button) {
            button.parentElement.remove();
        }
    </script>
    <?php
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $questionText = $_POST['question_text'];
        $correctOption = $_POST['correct_option'];
        $options = [];

        foreach ($_POST as $key => $value) {
            if (strpos($key, 'option_') === 0) {
                $options[] = $value;
            }
        }

        // Insert question into database
        $stmt = mysqli_prepare($con, "INSERT INTO question (question_description) VALUES (?)");
        mysqli_stmt_bind_param($stmt, "s", $questionText);

        if (mysqli_stmt_execute($stmt)) {
            $questionId = mysqli_insert_id($con);

            // Insert choices into database
            $choiceStmt = mysqli_prepare($con, "INSERT INTO choice (question_id, choice_text, is_correct) VALUES (?, ?, ?)");

            foreach ($options as $index => $option) {
                $isCorrect = ($index + 1 == $correctOption) ? 1 : 0;
                mysqli_stmt_bind_param($choiceStmt, "isi", $questionId, $option, $isCorrect);
                mysqli_stmt_execute($choiceStmt);
            }

            mysqli_stmt_close($choiceStmt);

            echo "<h2>Question Created Successfully!</h2>";
            echo "<p><strong>Question:</strong> " . htmlspecialchars($questionText) . "</p>";
            echo "<ul>";
            foreach ($options as $index => $option) {
                $isCorrectLabel = ($index + 1 == $correctOption) ? " (Correct)" : "";
                echo "<li>" . htmlspecialchars($option) . $isCorrectLabel . "</li>";
            }
            echo "</ul>";
        } else {
            echo "<h2>Error creating question: " . mysqli_error($con) . "</h2>";
        }

        mysqli_stmt_close($stmt);
    }
    ?>
</body>