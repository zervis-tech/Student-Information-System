<?php
require_once 'config.php';
$conn = getConnection();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $stmt = $conn->prepare("INSERT INTO courses (course_code, course_name, description, credits, instructor) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("sssis", $_POST['course_code'], $_POST['course_name'], $_POST['description'], $_POST['credits'], $_POST['instructor']);
                $stmt->execute();
                $stmt->close();
                break;
                
            case 'edit':
                $stmt = $conn->prepare("UPDATE courses SET course_code=?, course_name=?, description=?, credits=?, instructor=? WHERE id=?");
                $stmt->bind_param("sssisi", $_POST['course_code'], $_POST['course_name'], $_POST['description'], $_POST['credits'], $_POST['instructor'], $_POST['id']);
                $stmt->execute();
                $stmt->close();
                break;
                
            case 'delete':
                $stmt = $conn->prepare("DELETE FROM courses WHERE id=?");
                $stmt->bind_param("i", $_POST['id']);
                $stmt->execute();
                $stmt->close();
                break;
                
            case 'enroll':
                $stmt = $conn->prepare("INSERT INTO enrollments (student_id, course_id) VALUES (?, ?)");
                $stmt->bind_param("ii", $_POST['student_id'], $_POST['course_id']);
                $stmt->execute();
                $stmt->close();
                break;
        }
        header("Location: courses.php");
        exit();
    }
}

// Get all courses with enrollment count
$courses = $conn->query("
    SELECT c.*, COUNT(e.id) as enrollment_count 
    FROM courses c 
    LEFT JOIN enrollments e ON c.id = e.course_id 
    GROUP BY c.id 
    ORDER BY c.created_at DESC
");

// Get all students for enrollment dropdown
$students = $conn->query("SELECT id, student_id, first_name, last_name FROM students ORDER BY first_name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Courses - SIS</title>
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
            <a href="courses.php" class="active"><i class="fas fa-book"></i> Courses</a>
            <a href="grades.php"><i class="fas fa-chart-bar"></i> Grades</a>
        </nav>
    </div>

    <div class="main-content">
        <header class="header">
            <button class="menu-btn" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
            <h1>Courses</h1>
            <div class="header-actions">
                <span class="user-info"><i class="fas fa-user-circle"></i> Admin</span>
            </div>
        </header>

        <div class="content">
            <div class="card">
                <div class="card-header">
                    <h2>Course List</h2>
                    <div>
                        <button class="btn btn-success" onclick="openModal('enrollModal')">
                            <i class="fas fa-user-plus"></i> Enroll Student
                        </button>
                        <button class="btn btn-primary" onclick="openModal('addCourseModal')">
                            <i class="fas fa-plus"></i> Add Course
                        </button>
                    </div>
                </div>
                
                <div class="search-bar">
                    <input type="text" id="searchInput" placeholder="Search courses..." onkeyup="searchTable()">
                    <i class="fas fa-search"></i>
                </div>

                <div class="table-responsive">
                    <table class="table" id="studentsTable">
                        <thead>
                            <tr>
                                <th>Course Code</th>
                                <th>Course Name</th>
                                <th>Instructor</th>
                                <th>Credits</th>
                                <th>Enrollments</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($course = $courses->fetch_assoc()): ?>
                            <tr>
                                <td data-label="Course Code"><?php echo htmlspecialchars($course['course_code']); ?></td>
                                <td data-label="Course Name"><?php echo htmlspecialchars($course['course_name']); ?></td>
                                <td data-label="Instructor"><?php echo htmlspecialchars($course['instructor']); ?></td>
                                <td data-label="Credits"><?php echo $course['credits']; ?></td>
                                <td data-label="Enrollments">
                                    <span class="badge"><?php echo $course['enrollment_count']; ?> students</span>
                                </td>
                                <td data-label="Actions">
                                    <button class="btn-icon btn-edit" onclick='editCourse(<?php echo json_encode($course); ?>)'>
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn-icon btn-delete" onclick="deleteCourse(<?php echo $course['id']; ?>)">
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

    <!-- Add Course Modal -->
    <div id="addCourseModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Add New Course</h2>
                <span class="close" onclick="closeModal('addCourseModal')">&times;</span>
            </div>
            <form method="POST" class="form">
                <input type="hidden" name="action" value="add">
                <div class="form-row">
                    <div class="form-group">
                        <label>Course Code</label>
                        <input type="text" name="course_code" required>
                    </div>
                    <div class="form-group">
                        <label>Credits</label>
                        <input type="number" name="credits" value="3" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Course Name</label>
                    <input type="text" name="course_name" required>
                </div>
                <div class="form-group">
                    <label>Instructor</label>
                    <input type="text" name="instructor" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="3"></textarea>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addCourseModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Course</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Course Modal -->
    <div id="editCourseModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Edit Course</h2>
                <span class="close" onclick="closeModal('editCourseModal')">&times;</span>
            </div>
            <form method="POST" class="form">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="form-row">
                    <div class="form-group">
                        <label>Course Code</label>
                        <input type="text" name="course_code" id="edit_course_code" required>
                    </div>
                    <div class="form-group">
                        <label>Credits</label>
                        <input type="number" name="credits" id="edit_credits" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Course Name</label>
                    <input type="text" name="course_name" id="edit_course_name" required>
                </div>
                <div class="form-group">
                    <label>Instructor</label>
                    <input type="text" name="instructor" id="edit_instructor" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" id="edit_description" rows="3"></textarea>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editCourseModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Course</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Enroll Student Modal -->
    <div id="enrollModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Enroll Student in Course</h2>
                <span class="close" onclick="closeModal('enrollModal')">&times;</span>
            </div>
            <form method="POST" class="form">
                <input type="hidden" name="action" value="enroll">
                <div class="form-group">
                    <label>Select Student</label>
                    <select name="student_id" required>
                        <option value="">Choose a student...</option>
                        <?php 
                        $students->data_seek(0);
                        while($student = $students->fetch_assoc()): 
                        ?>
                        <option value="<?php echo $student['id']; ?>">
                            <?php echo htmlspecialchars($student['student_id'] . ' - ' . $student['first_name'] . ' ' . $student['last_name']); ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Select Course</label>
                    <select name="course_id" required>
                        <option value="">Choose a course...</option>
                        <?php 
                        $courses->data_seek(0);
                        while($course = $courses->fetch_assoc()): 
                        ?>
                        <option value="<?php echo $course['id']; ?>">
                            <?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']); ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('enrollModal')">Cancel</button>
                    <button type="submit" class="btn btn-success">Enroll Student</button>
                </div>
            </form>
        </div>
    </div>

    <script src="script.js"></script>
    <script>
        function editCourse(course) {
            document.getElementById('edit_id').value = course.id;
            document.getElementById('edit_course_code').value = course.course_code;
            document.getElementById('edit_course_name').value = course.course_name;
            document.getElementById('edit_instructor').value = course.instructor;
            document.getElementById('edit_credits').value = course.credits;
            document.getElementById('edit_description').value = course.description;
            openModal('editCourseModal');
        }

        function deleteCourse(id) {
            if (confirm('Are you sure you want to delete this course? This will also remove all enrollments and grades.')) {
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