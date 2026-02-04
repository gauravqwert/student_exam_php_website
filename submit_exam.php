<?php
session_start();
if(!isset($_SESSION['student_id'])) {
    http_response_code(403);
    exit();
}

include 'config/database.php';
$database = new Database();
$db = $database->getConnection();

$input = json_decode(file_get_contents('php://input'), true);
$exam_id = $input['exam_id'];
$student_id = $_SESSION['student_id'];
$answers = $input['answers'];
$time_taken = $input['time_taken'];

try {
    // Begin transaction
    $db->beginTransaction();

    // Get exam details including course_id
    $exam_query = "SELECT er.*, c.course_name 
                   FROM exam_requests er 
                   JOIN courses c ON er.course_id = c.id 
                   WHERE er.id = :exam_id";
    $exam_stmt = $db->prepare($exam_query);
    $exam_stmt->bindParam(':exam_id', $exam_id);
    $exam_stmt->execute();
    $exam_details = $exam_stmt->fetch(PDO::FETCH_ASSOC);

    if(!$exam_details) {
        throw new Exception("Exam not found");
    }

    // Calculate result
    $total_questions = 100;
    $correct_answers = 0;
    $wrong_answers = 0;
    $unattempted = 0;
    $total_marks = 0;

    // Get correct answers and calculate score
    $query = "SELECT question_number, correct_answer, marks FROM exam_questions WHERE exam_id = :exam_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':exam_id', $exam_id);
    $stmt->execute();
    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach($questions as $question) {
        $qno = $question['question_number'];
        $correct_answer = $question['correct_answer'];
        $marks = $question['marks'];
        
        if(isset($answers[$qno])) {
            if($answers[$qno] == $correct_answer) {
                $correct_answers++;
                $total_marks += $marks;
            } else {
                $wrong_answers++;
                // Negative marking (optional - remove if not needed)
                $total_marks -= 1;
            }
        } else {
            $unattempted++;
        }
    }

    // Ensure marks don't go negative
    if($total_marks < 0) {
        $total_marks = 0;
    }

    $percentage = ($total_marks / ($total_questions * 4)) * 100;
    $status = $percentage >= 40 ? 'Pass' : 'Fail';

    // Save result to exam_results table
    $query = "INSERT INTO exam_results 
              (exam_id, student_id, total_questions, correct_answers, wrong_answers, unattempted, total_marks, percentage, status, submitted_at) 
              VALUES (:exam_id, :student_id, :total_questions, :correct_answers, :wrong_answers, :unattempted, :total_marks, :percentage, :status, NOW())";
    $stmt = $db->prepare($query);
    $result = $stmt->execute([
        ':exam_id' => $exam_id,
        ':student_id' => $student_id,
        ':total_questions' => $total_questions,
        ':correct_answers' => $correct_answers,
        ':wrong_answers' => $wrong_answers,
        ':unattempted' => $unattempted,
        ':total_marks' => $total_marks,
        ':percentage' => $percentage,
        ':status' => $status
    ]);

    if(!$result) {
        throw new Exception("Failed to save exam results");
    }

    // Also save to internal_marks table
    $marks_query = "INSERT INTO internal_marks 
                   (student_id, course_id, subject, marks_obtained, total_marks, exam_date) 
                   VALUES (:student_id, :course_id, :subject, :marks_obtained, :total_marks, :exam_date)";
    $marks_stmt = $db->prepare($marks_query);
    $marks_result = $marks_stmt->execute([
        ':student_id' => $student_id,
        ':course_id' => $exam_details['course_id'],
        ':subject' => $exam_details['course_name'],
        ':marks_obtained' => $total_marks,
        ':total_marks' => $total_questions * 4,
        ':exam_date' => $exam_details['exam_date']
    ]);

    if(!$marks_result) {
        throw new Exception("Failed to save internal marks");
    }

    // Commit transaction
    $db->commit();

    header('Content-Type: application/json');
    echo json_encode([
        'success' => true, 
        'message' => 'Exam submitted successfully!',
        'result' => [
            'total_questions' => $total_questions,
            'correct_answers' => $correct_answers,
            'wrong_answers' => $wrong_answers,
            'total_marks' => $total_marks,
            'percentage' => round($percentage, 2),
            'status' => $status
        ]
    ]);

} catch (Exception $e) {
    // Rollback transaction on error
    $db->rollBack();
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false, 
        'error' => $e->getMessage()
    ]);
}
?>