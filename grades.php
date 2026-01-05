<?php
require_once 'config.php';
$conn = getConnection();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $grade = getLetterGrade($_POST['numeric_grade']);
                $stmt = $conn->prepare("INSERT INTO grades (enrollment_id, grade, numeric_grade, remarks, graded_date) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("isdss", $_POST['enrollment_id'], $grade, $_POST['numeric_grade'], $_POST['remarks'], $_POST['graded_date']);
                $stmt->execute();
                $stmt->close();
                break;
                
            case 'edit':
                $grade = getLetterGrade($_POST['numeric_grade']);
                $stmt = $conn->prepare("UPDATE grades SET numeric_grade=?, grade=?, remarks=?, graded_date=? WHERE id=?");
                $stmt->bind_param("dsssi", $_POST['numeric_grade'], $grade, $_POST['remarks'], $_POST['graded_date'], $_POST['id']);
                $stmt->execute();
                $stmt->close();
                break;
                
            case 'delete':
                $stmt = $conn->prepare("DELETE FROM grades WHERE id=?");
                $stmt->bind_param("i", $_POST['id']);
                $stmt->execute();
                $stmt->close();
                break;
        }
        header("Location: grades.php");
        exit();
    }
}

// Get all grades with student and course information
$grades = $conn->query("
    SELECT g.*, 
           s.student_id, s.first_name, s.last_name,
           c.course_code, c.course_name,
           e.id as enrollment_id
    FROM grades g
    JOIN enrollments e ON g.enrollment_id = e.id
    JOIN students s ON e.student_id = s.id
    JOIN courses c ON e.course_id = c.id
    ORDER BY g.graded_date DESC
");

// Get enrollments without grades
$enrollments_without_grades = $conn->query("
    SELECT e.id, 
           s.student_id, s.first_name, s.last_name,
           c.course_code, c.course_name
    FROM enrollments e
    JOIN students s ON e.student_id = s.id
    JOIN courses c ON e.course_id = c.id
    LEFT JOIN grades g ON e.id = g.enrollment_id
    WHERE g.id IS NULL
    ORDER BY s.first_name
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grades - SIS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
    <link rel="icon" type="image/svg+xml" href="https://site-assets.fontawesome.com/releases/v6.5.0/svgs/solid/school.svg">
</head>
<body>
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h2><i class="fas fa-graduation-cap"></i> SIS</h2>
            <button class="close-btn" onclick="toggleSidebar()"><i class="fas fa-times"></i></button>
        </div>
        <nav class="sidebar-nav">
            <a href="index.php"><i class="fas fa-home"></i> Dashboard</a>
            <a href="students.php"><i class="fas fa-user-graduate"></i> Students</a>
            <a href="courses.php"><i class="fas fa-book"></i> Courses</a>
            <a href="grades.php" class="active"><i class="fas fa-chart-bar"></i> Grades</a>
        </nav>
    </div>

    <div class="main-content">
        <header class="header">
            <button class="menu-btn" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
            <h1>Grades</h1>
            <div class="header-actions">
                <span class="user-info"><i class="fas fa-user-circle"></i> Admin</span>
            </div>
        </header>

        <div class="content">
            <div class="card">
                <div class="card-header">
                    <h2>Grade Records</h2>
                    <button class="btn btn-primary" onclick="openModal('addGradeModal')">
                        <i class="fas fa-plus"></i> Add Grade
                    </button>
                </div>
                
                <div class="search-bar">
                    <input type="text" id="searchInput" placeholder="Search grades..." onkeyup="searchTable()">
                    <i class="fas fa-search"></i>
                </div>

                <div class="table-responsive">
                    <table class="table" id="studentsTable">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Course</th>
                                <th>Numeric Grade</th>
                                <th>Letter Grade</th>
                                <th>Date Graded</th>
                                <th>Remarks</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($grade = $grades->fetch_assoc()): ?>
                            <tr>
                                <td data-label="Student">
                                    <div class="student-info">
                                        <strong><?php echo htmlspecialchars($grade['first_name'] . ' ' . $grade['last_name']); ?></strong>
                                        <small><?php echo htmlspecialchars($grade['student_id']); ?></small>
                                    </div>
                                </td>
                                <td data-label="Course">
                                    <div class="course-info">
                                        <strong><?php echo htmlspecialchars($grade['course_name']); ?></strong>
                                        <small><?php echo htmlspecialchars($grade['course_code']); ?></small>
                                    </div>
                                </td>
                                <td data-label="Numeric Grade">
                                    <span class="numeric-grade"><?php echo number_format($grade['numeric_grade'], 2); ?>%</span>
                                </td>
                                <td data-label="Letter Grade">
                                    <span class="grade-badge grade-<?php echo strtolower($grade['grade'][0]); ?>">
                                        <?php echo htmlspecialchars($grade['grade']); ?>
                                    </span>
                                </td>
                                <td data-label="Date Graded"><?php echo formatDate($grade['graded_date']); ?></td>
                                <td data-label="Remarks"><?php echo htmlspecialchars($grade['remarks']); ?></td>
                                <td data-label="Actions">
                                    <button class="btn-icon btn-edit" onclick='editGrade(<?php echo json_encode($grade); ?>)'>
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn-icon btn-delete" onclick="deleteGrade(<?php echo $grade['id']; ?>)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Grade Modal -->
    <div id="addGradeModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Add New Grade</h2>
                <span class="close" onclick="closeModal('addGradeModal')">&times;</span>
            </div>
            <form method="POST" class="form">
                <input type="hidden" name="action" value="add">
                <div class="form-group">
                    <label>Select Student Enrollment</label>
                    <select name="enrollment_id" required>
                        <option value="">Choose a student-course...</option>
                        <?php while($enrollment = $enrollments_without_grades->fetch_assoc()): ?>
                        <option value="<?php echo $enrollment['id']; ?>">
                            <?php echo htmlspecialchars($enrollment['first_name'] . ' ' . $enrollment['last_name'] . ' - ' . $enrollment['course_code'] . ' (' . $enrollment['course_name'] . ')'); ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Numeric Grade (%)</label>
                        <input type="number" name="numeric_grade" step="0.01" min="0" max="100" required>
                        <small>Letter grade will be calculated automatically</small>
                    </div>
                    <div class="form-group">
                        <label>Date Graded</label>
                        <input type="date" name="graded_date" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Remarks</label>
                    <textarea name="remarks" rows="3"></textarea>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addGradeModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Grade</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Grade Modal -->
    <div id="editGradeModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Edit Grade</h2>
                <span class="close" onclick="closeModal('editGradeModal')">&times;</span>
            </div>
            <form method="POST" class="form">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="form-group">
                    <label>Student - Course</label>
                    <input type="text" id="edit_enrollment_info" disabled>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Numeric Grade (%)</label>
                        <input type="number" name="numeric_grade" id="edit_numeric_grade" step="0.01" min="0" max="100" required>
                        <small>Letter grade will be calculated automatically</small>
                    </div>
                    <div class="form-group">
                        <label>Date Graded</label>
                        <input type="date" name="graded_date" id="edit_graded_date" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Remarks</label>
                    <textarea name="remarks" id="edit_remarks" rows="3"></textarea>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editGradeModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Grade</button>
                </div>
            </form>
        </div>
    </div>

    <script src="script.js"></script>
    <script>
        function editGrade(grade) {
            document.getElementById('edit_id').value = grade.id;
            document.getElementById('edit_numeric_grade').value = grade.numeric_grade;
            document.getElementById('edit_graded_date').value = grade.graded_date;
            document.getElementById('edit_remarks').value = grade.remarks;
            document.getElementById('edit_enrollment_info').value = 
                grade.first_name + ' ' + grade.last_name + ' - ' + grade.course_code + ' (' + grade.course_name + ')';
            openModal('editGradeModal');
        }

        function deleteGrade(id) {
            if (confirm('Are you sure you want to delete this grade?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>
<?php $conn->close(); ?>