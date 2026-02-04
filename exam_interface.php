<?php
session_start();
if(!isset($_SESSION['student_id'])) {
    header("Location: admin_login.php?type=student");
    exit();
}

if(!isset($_GET['exam_id'])) {
    header("Location: student_exams.php");
    exit();
}

$exam_id = $_GET['exam_id'];

include 'config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get exam details
$query = "SELECT er.*, c.course_name, s.full_name, s.student_id 
          FROM exam_requests er 
          JOIN courses c ON er.course_id = c.id 
          JOIN students s ON er.student_id = s.id 
          WHERE er.id = :exam_id AND er.student_id = :student_id AND er.status = 'approved'";
$stmt = $db->prepare($query);
$stmt->bindParam(':exam_id', $exam_id);
$stmt->bindParam(':student_id', $_SESSION['student_id']);
$stmt->execute();
$exam = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$exam) {
    header("Location: student_exams.php");
    exit();
}

// Check if exam already attempted
$check_query = "SELECT id FROM exam_results WHERE exam_id = :exam_id AND student_id = :student_id";
$check_stmt = $db->prepare($check_query);
$check_stmt->bindParam(':exam_id', $exam_id);
$check_stmt->bindParam(':student_id', $_SESSION['student_id']);
$check_stmt->execute();

if($check_stmt->rowCount() > 0) {
    header("Location: exam_result.php?exam_id=" . $exam_id);
    exit();
}

// Generate or get questions for this exam
$questions_query = "SELECT * FROM exam_questions WHERE exam_id = :exam_id ORDER BY question_number";
$questions_stmt = $db->prepare($questions_query);
$questions_stmt->bindParam(':exam_id', $exam_id);
$questions_stmt->execute();
$questions = $questions_stmt->fetchAll(PDO::FETCH_ASSOC);

// If no questions exist, create sample questions (in real scenario, admin should create questions)
if(count($questions) === 0) {
    // Create sample questions for demonstration
    for($i = 1; $i <= 100; $i++) {
        $query = "INSERT INTO exam_questions (exam_id, question_number, question_text, option_a, option_b, option_c, option_d, correct_answer, marks) 
                  VALUES (:exam_id, :qno, :question, :a, :b, :c, :d, :correct, :marks)";
        $stmt = $db->prepare($query);
        $stmt->execute([
            ':exam_id' => $exam_id,
            ':qno' => $i,
            ':question' => "Sample question $i for " . $exam['course_name'] . "?",
            ':a' => 'Option A',
            ':b' => 'Option B', 
            ':c' => 'Option C',
            ':d' => 'Option D',
            ':correct' => ['A','B','C','D'][rand(0,3)],
            ':marks' => 1
        ]);
    }
    
    // Reload questions
    $questions_stmt->execute();
    $questions = $questions_stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Store exam start time in session if not already set
if(!isset($_SESSION['exam_start_time'][$exam_id])) {
    $_SESSION['exam_start_time'][$exam_id] = time();
    $_SESSION['exam_duration'] = 120 * 60; // 120 minutes in seconds
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Interface - NSVT®-AEC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
            overflow-x: hidden;
        }
        .exam-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 0;
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .question-palette {
            position: fixed;
            right: 0;
            top: 70px;
            width: 300px;
            height: calc(100vh - 70px);
            background: white;
            border-left: 1px solid #dee2e6;
            overflow-y: auto;
            padding: 20px;
        }
        .question-container {
            margin-right: 320px;
            margin-top: 70px;
            padding: 20px;
            min-height: calc(100vh - 70px);
        }
        .question-box {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .question-number {
            font-size: 1.2rem;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 15px;
        }
        .option-label {
            display: block;
            padding: 12px 15px;
            margin: 8px 0;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
        }
        .option-label:hover {
            border-color: #667eea;
            background-color: #f8f9ff;
        }
        .option-label.selected {
            border-color: #28a745;
            background-color: #d4edda;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(40, 167, 69, 0.2);
        }
        .option-label input[type="radio"] {
            position: absolute;
            opacity: 0;
            cursor: pointer;
        }
        .palette-btn {
            width: 40px;
            height: 40px;
            margin: 5px;
            border: 2px solid #dee2e6;
            border-radius: 5px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s ease;
        }
        .palette-btn.answered {
            background-color: #28a745;
            color: white;
            border-color: #28a745;
        }
        .palette-btn.current {
            background-color: #667eea;
            color: white;
            border-color: #667eea;
            transform: scale(1.1);
        }
        .palette-btn.not-visited {
            background-color: #f8f9fa;
            color: #6c757d;
        }
        .palette-btn.marked {
            background-color: #ffc107;
            color: white;
            border-color: #ffc107;
        }
        .timer {
            font-size: 1.5rem;
            font-weight: bold;
            background: rgba(255,255,255,0.2);
            padding: 10px 20px;
            border-radius: 10px;
            transition: all 0.3s ease;
        }
        .timer.warning {
            background: #ffc107;
            color: #000;
            animation: pulse 1s infinite;
        }
        .timer.danger {
            background: #dc3545;
            color: white;
            animation: pulse 0.5s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        /* Custom Alert Styles */
        .custom-alert {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            z-index: 9999;
            min-width: 400px;
            max-width: 500px;
            animation: alertSlideIn 0.3s ease-out;
        }

        .alert-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 9998;
            animation: fadeIn 0.3s ease-out;
        }

        .alert-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 15px 15px 0 0;
            text-align: center;
        }

        .alert-body {
            padding: 30px 20px;
            text-align: center;
            font-size: 1.1rem;
        }

        .alert-footer {
            padding: 20px;
            display: flex;
            justify-content: center;
            gap: 15px;
        }

        .alert-btn {
            padding: 10px 25px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            min-width: 100px;
        }

        .alert-btn-confirm {
            background: #28a745;
            color: white;
        }

        .alert-btn-confirm:hover {
            background: #218838;
            transform: translateY(-2px);
        }

        .alert-btn-cancel {
            background: #6c757d;
            color: white;
        }

        .alert-btn-cancel:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        .alert-icon {
            font-size: 3rem;
            margin-bottom: 15px;
        }

        @keyframes alertSlideIn {
            from {
                opacity: 0;
                transform: translate(-50%, -60%);
            }
            to {
                opacity: 1;
                transform: translate(-50%, -50%);
            }
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        /* Navigation buttons */
        .nav-btn {
            padding: 10px 25px;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .nav-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }

        /* Block overlay for page reload prevention */
        .block-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.8);
            color: white;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            z-index: 10000;
            font-size: 1.5rem;
            text-align: center;
        }

        .block-overlay i {
            font-size: 4rem;
            margin-bottom: 20px;
            color: #dc3545;
        }

        /* Responsive design */
        @media (max-width: 991.98px) {
            .question-palette {
                width: 250px;
            }
            .question-container {
                margin-right: 270px;
            }
        }

        @media (max-width: 767.98px) {
            .question-palette {
                position: relative;
                width: 100%;
                height: auto;
                top: 0;
                margin-top: 70px;
            }
            .question-container {
                margin-right: 0;
                margin-top: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Block Overlay (hidden by default) -->
    <div id="blockOverlay" class="block-overlay" style="display: none;">
        <i class="fas fa-exclamation-triangle"></i>
        <h3>Exam in Progress!</h3>
        <p>You cannot leave this page during the exam.</p>
        <p>Please return to the exam immediately.</p>
        <button class="btn btn-primary mt-3" onclick="hideBlockOverlay()">
            Return to Exam
        </button>
    </div>

    <!-- Exam Header -->
    <div class="exam-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h4 class="mb-0">
                        <i class="fas fa-graduation-cap"></i>
                        NSVT®-AEC - <?php echo htmlspecialchars($exam['course_name']); ?>
                    </h4>
                    <small>Student: <?php echo htmlspecialchars($exam['full_name']); ?> (<?php echo htmlspecialchars($exam['student_id']); ?>)</small>
                </div>
                <div class="col-md-6 text-end">
                    <div class="timer" id="examTimer">02:00:00</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Question Palette -->
    <div class="question-palette">
        <h5 class="mb-3">Question Palette</h5>
        <div class="mb-3">
            <span class="badge bg-success me-2">Answered</span>
            <span class="badge bg-primary me-2">Current</span>
            <span class="badge bg-warning me-2">Marked</span>
            <span class="badge bg-secondary">Not Visited</span>
        </div>
        <div id="questionPalette">
            <?php for($i = 1; $i <= 100; $i++): ?>
                <div class="palette-btn not-visited" data-question="<?php echo $i; ?>" onclick="showQuestion(<?php echo $i; ?>)">
                    <?php echo $i; ?>
                </div>
            <?php endfor; ?>
        </div>
        
        <div class="mt-4">
            <button class="btn btn-success w-100 mb-2" onclick="submitExam()">
                <i class="fas fa-paper-plane"></i> Submit Exam
            </button>
            <button class="btn btn-warning w-100 mb-2" onclick="markForReview()">
                <i class="fas fa-flag"></i> Mark for Review
            </button>
            <button class="btn btn-outline-secondary w-100" onclick="saveProgress()">
                <i class="fas fa-save"></i> Save Progress
            </button>
        </div>
    </div>

    <!-- Question Container -->
    <div class="question-container">
        <div id="questionArea">
            <!-- Questions will be loaded here dynamically -->
        </div>
        
        <div class="d-flex justify-content-between mt-4">
            <button class="btn btn-primary nav-btn" onclick="previousQuestion()" id="prevBtn">
                <i class="fas fa-arrow-left"></i> Previous
            </button>
            <button class="btn btn-primary nav-btn" onclick="nextQuestion()" id="nextBtn">
                Next <i class="fas fa-arrow-right"></i>
            </button>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Exam configuration
        const examId = <?php echo $exam_id; ?>;
        const totalQuestions = 100;
        const examDuration = 120 * 60 * 1000; // 120 minutes (2 hours) in milliseconds
        let currentQuestion = 1;
        let answers = {};
        let markedQuestions = {};
        let startTime = <?php echo $_SESSION['exam_start_time'][$exam_id] * 1000; ?>; // Server time in milliseconds
        let timerInterval;
        let examSubmitted = false;
        let blockNavigation = true;

        // Calculate remaining time from server
        function getRemainingTime() {
            const now = new Date().getTime();
            const elapsed = now - startTime;
            return Math.max(0, examDuration - elapsed);
        }

        // Custom alert function
        function showCustomAlert(message, type = 'confirm', title = 'Confirm Submission') {
            return new Promise((resolve) => {
                // Create overlay
                const overlay = document.createElement('div');
                overlay.className = 'alert-overlay';
                
                // Create alert
                const alert = document.createElement('div');
                alert.className = 'custom-alert';
                
                const icon = type === 'confirm' ? 'fa-question-circle' : 
                            type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle';
                const iconColor = type === 'confirm' ? '#667eea' : 
                                type === 'success' ? '#28a745' : '#dc3545';
                
                alert.innerHTML = `
                    <div class="alert-header">
                        <h4 class="mb-0"><i class="fas ${icon}"></i> ${title}</h4>
                    </div>
                    <div class="alert-body">
                        <div class="alert-icon" style="color: ${iconColor};">
                            <i class="fas ${icon}"></i>
                        </div>
                        <p class="mb-0">${message}</p>
                    </div>
                    <div class="alert-footer">
                        ${type === 'confirm' ? `
                            <button class="alert-btn alert-btn-confirm" onclick="closeAlert(true)">
                                <i class="fas fa-check"></i> OK
                            </button>
                            <button class="alert-btn alert-btn-cancel" onclick="closeAlert(false)">
                                <i class="fas fa-times"></i> Cancel
                            </button>
                        ` : `
                            <button class="alert-btn alert-btn-confirm" onclick="closeAlert(true)">
                                <i class="fas fa-check"></i> OK
                            </button>
                        `}
                    </div>
                `;
                
                document.body.appendChild(overlay);
                document.body.appendChild(alert);
                
                // Handle escape key
                const handleEscape = (e) => {
                    if (e.key === 'Escape') {
                        closeAlert(false);
                    }
                };
                
                document.addEventListener('keydown', handleEscape);
                
                // Close alert function
                window.closeAlert = (result) => {
                    document.removeEventListener('keydown', handleEscape);
                    document.body.removeChild(overlay);
                    document.body.removeChild(alert);
                    resolve(result);
                };
            });
        }

        // Show success message
        function showSuccessMessage(message) {
            return showCustomAlert(message, 'success', 'Success!');
        }

        // Show error message  
        function showErrorMessage(message) {
            return showCustomAlert(message, 'error', 'Error!');
        }

        // Show block overlay
        function showBlockOverlay() {
            document.getElementById('blockOverlay').style.display = 'flex';
        }

        // Hide block overlay
        function hideBlockOverlay() {
            document.getElementById('blockOverlay').style.display = 'none';
        }

        // Initialize exam
        document.addEventListener('DOMContentLoaded', function() {
            loadQuestion(currentQuestion);
            startTimer();
            loadSavedProgress();
            
            // Auto-save every 30 seconds
            setInterval(saveProgress, 30000);
            
            // Initialize option selection handlers
            initializeOptionSelection();
            
            // Setup navigation blocking
            setupNavigationBlocking();
        });

        // Setup navigation blocking
        function setupNavigationBlocking() {
            // Prevent back button
            history.pushState(null, null, location.href);
            window.onpopstate = function(event) {
                history.pushState(null, null, location.href);
                showBlockOverlay();
            };

            // Prevent refresh
            window.onbeforeunload = function(e) {
                if (!examSubmitted && blockNavigation) {
                    e.preventDefault();
                    e.returnValue = '';
                    showBlockOverlay();
                    return 'You are in the middle of an exam. Are you sure you want to leave?';
                }
            };

            // Block keyboard shortcuts for refresh
            document.addEventListener('keydown', function(e) {
                // Block F5, Ctrl+R, Ctrl+Shift+R, etc.
                if ((e.ctrlKey && e.key === 'r') || 
                    (e.ctrlKey && e.key === 'R') ||
                    (e.key === 'F5') ||
                    (e.ctrlKey && e.shiftKey && e.key === 'R')) {
                    e.preventDefault();
                    showBlockOverlay();
                }
            });

            // Block right-click context menu
            document.addEventListener('contextmenu', function(e) {
                e.preventDefault();
                showBlockOverlay();
            });
        }

        // Allow navigation (call this when exam is submitted)
        function allowNavigation() {
            examSubmitted = true;
            blockNavigation = false;
            window.onbeforeunload = null;
            window.onpopstate = null;
        }

        // Timer function
        function startTimer() {
            let remainingTime = getRemainingTime();
            
            timerInterval = setInterval(function() {
                remainingTime -= 1000;
                
                if (remainingTime <= 0) {
                    clearInterval(timerInterval);
                    submitExam();
                    return;
                }
                
                const hours = Math.floor(remainingTime / (1000 * 60 * 60));
                const minutes = Math.floor((remainingTime % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((remainingTime % (1000 * 60)) / 1000);
                
                const timerText = `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
                document.getElementById('examTimer').textContent = timerText;
                
                // Change color based on remaining time
                const timerElement = document.getElementById('examTimer');
                timerElement.classList.remove('warning', 'danger');
                if (hours === 0 && minutes < 30) {
                    timerElement.classList.add('warning');
                }
                if (hours === 0 && minutes < 10) {
                    timerElement.classList.add('danger');
                }
            }, 1000);
        }

        // Load question
        function loadQuestion(questionNumber) {
            currentQuestion = questionNumber;
            
            // Use AJAX to get question data
            fetch(`get_question.php?exam_id=${examId}&question=${questionNumber}`)
                .then(response => response.json())
                .then(data => {
                    displayQuestion(data);
                    updatePalette();
                })
                .catch(error => {
                    console.error('Error loading question:', error);
                    // Fallback to local questions array
                    displayQuestion(getLocalQuestion(questionNumber));
                });
        }

        function displayQuestion(question) {
            const questionArea = document.getElementById('questionArea');
            let optionsHtml = '';
            
            ['A', 'B', 'C', 'D'].forEach(option => {
                const isSelected = answers[currentQuestion] === option;
                optionsHtml += `
                    <label class="option-label ${isSelected ? 'selected' : ''}" for="option_${option}">
                        <input type="radio" name="answer" id="option_${option}" value="${option}" 
                               ${isSelected ? 'checked' : ''} style="display: none;">
                        <strong>${option}.</strong> ${question['option_' + option.toLowerCase()]}
                    </label>
                `;
            });
            
            questionArea.innerHTML = `
                <div class="question-box">
                    <div class="question-number">Question ${question.question_number}</div>
                    <div class="question-text mb-4">
                        <p class="lead">${question.question_text}</p>
                    </div>
                    <div class="options">
                        ${optionsHtml}
                    </div>
                </div>
            `;
            
            // Re-initialize option selection handlers after DOM update
            initializeOptionSelection();
        }

        // Initialize option selection handlers
        function initializeOptionSelection() {
            const optionLabels = document.querySelectorAll('.option-label');
            optionLabels.forEach(label => {
                label.addEventListener('click', function(e) {
                    // Remove selected class from all options
                    optionLabels.forEach(l => l.classList.remove('selected'));
                    
                    // Add selected class to clicked option
                    this.classList.add('selected');
                    
                    // Get the selected value
                    const radioInput = this.querySelector('input[type="radio"]');
                    const selectedValue = radioInput.value;
                    
                    // Update answers
                    selectAnswer(selectedValue);
                });
            });
        }

        function selectAnswer(answer) {
            answers[currentQuestion] = answer;
            updatePalette();
            saveProgress();
        }

        function markForReview() {
            markedQuestions[currentQuestion] = true;
            updatePalette();
            saveProgress();
            showSuccessMessage(`Question ${currentQuestion} marked for review.`);
        }

        function updatePalette() {
            // Update all palette buttons
            for(let i = 1; i <= totalQuestions; i++) {
                const btn = document.querySelector(`.palette-btn[data-question="${i}"]`);
                if (!btn) continue;
                
                btn.classList.remove('answered', 'current', 'not-visited', 'marked');
                
                if(i === currentQuestion) {
                    btn.classList.add('current');
                } else if(markedQuestions[i]) {
                    btn.classList.add('marked');
                } else if(answers[i]) {
                    btn.classList.add('answered');
                } else {
                    btn.classList.add('not-visited');
                }
            }
        }

        function showQuestion(questionNumber) {
            loadQuestion(questionNumber);
        }

        function previousQuestion() {
            if(currentQuestion > 1) {
                loadQuestion(currentQuestion - 1);
            }
        }

        function nextQuestion() {
            if(currentQuestion < totalQuestions) {
                loadQuestion(currentQuestion + 1);
            }
        }

        async function saveProgress() {
            const progress = {
                exam_id: examId,
                answers: answers,
                marked_questions: markedQuestions,
                current_question: currentQuestion,
                time_spent: (new Date().getTime() - startTime)
            };
            
            localStorage.setItem(`exam_${examId}_progress`, JSON.stringify(progress));
            
            // Show auto-save notification
            const saveBtn = document.querySelector('.btn-outline-secondary');
            const originalText = saveBtn.innerHTML;
            saveBtn.innerHTML = '<i class="fas fa-check"></i> Saved';
            saveBtn.classList.remove('btn-outline-secondary');
            saveBtn.classList.add('btn-outline-success');
            
            setTimeout(() => {
                saveBtn.innerHTML = originalText;
                saveBtn.classList.remove('btn-outline-success');
                saveBtn.classList.add('btn-outline-secondary');
            }, 2000);
            
            // Also save to server
            try {
                await fetch('save_exam_progress.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(progress)
                });
            } catch (error) {
                console.error('Error saving progress to server:', error);
            }
        }

        function loadSavedProgress() {
            const saved = localStorage.getItem(`exam_${examId}_progress`);
            if(saved) {
                const progress = JSON.parse(saved);
                answers = progress.answers || {};
                markedQuestions = progress.marked_questions || {};
                currentQuestion = progress.current_question || 1;
                updatePalette();
            }
        }

        async function submitExam() {
            const confirmed = await showCustomAlert(
                'Are you sure you want to submit the exam? You cannot retake it.<br><br>' +
                '<strong>Exam Summary:</strong><br>' +
                `Total Questions: ${totalQuestions}<br>` +
                `Answered: ${Object.keys(answers).length}<br>` +
                `Marked for Review: ${Object.keys(markedQuestions).length}<br><br>` +
                '<small class="text-muted">Make sure you have reviewed all answers before submitting.</small>',
                'confirm',
                'Confirm Exam Submission'
            );
            
            if(confirmed) {
                clearInterval(timerInterval);
                allowNavigation(); // Allow navigation after submission
                
                const examData = {
                    exam_id: examId,
                    answers: answers,
                    time_taken: (new Date().getTime() - startTime)
                };
                
                try {
                    // Show loading state
                    const submitBtn = document.querySelector('.btn-success');
                    const originalText = submitBtn.innerHTML;
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
                    submitBtn.disabled = true;
                    
                    const response = await fetch('submit_exam.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify(examData)
                    });
                    
                    const data = await response.json();
                    
                    if(data.success) {
                        await showSuccessMessage(
                            'Exam submitted successfully!<br><br>' +
                            '<strong>Your exam has been recorded.</strong><br>' +
                            '<small>Redirecting to results page...</small>'
                        );
                        localStorage.removeItem(`exam_${examId}_progress`);
                        // Clear session exam data
                        await fetch('clear_exam_session.php?exam_id=' + examId);
                        window.location.href = 'exam_result.php?exam_id=' + examId;
                    } else {
                        throw new Error(data.error || 'Failed to submit exam');
                    }
                    
                } catch (error) {
                    console.error('Error:', error);
                    await showErrorMessage(
                        `Error submitting exam: ${error.message}<br><small>Please try again or contact administrator.</small>`
                    );
                    
                    // Restore button
                    const submitBtn = document.querySelector('.btn-success');
                    submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> Submit Exam';
                    submitBtn.disabled = false;
                }
            }
        }

        // Fallback function for local questions
        function getLocalQuestion(questionNumber) {
            return {
                question_number: questionNumber,
                question_text: `Sample question ${questionNumber} for the exam?`,
                option_a: 'Option A',
                option_b: 'Option B',
                option_c: 'Option C', 
                option_d: 'Option D'
            };
        }

        // Keyboard navigation
        document.addEventListener('keydown', function(e) {
            if(e.key === 'ArrowLeft') {
                previousQuestion();
            } else if(e.key === 'ArrowRight') {
                nextQuestion();
            } else if(e.key >= '1' && e.key <= '9') {
                // Number keys for quick navigation
                const num = parseInt(e.key);
                if(num <= totalQuestions) {
                    showQuestion(num);
                }
            } else if(e.key === 'm' || e.key === 'M') {
                markForReview();
            }
        });
    </script>
</body>
</html>