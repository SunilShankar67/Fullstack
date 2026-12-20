
<?php

require __DIR__ . '/connect.php';

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    exit('Invalid course ID.');
}

// Get existing course
$stmt = $pdo->prepare('SELECT * FROM Courses WHERE CourseID = :id');
$stmt->execute(['id' => $id]);
$course = $stmt->fetch();

if (!$course) {
    exit('Course not found.');
}

$name = $course['CourseName'];
$description = $course['Description'] ?? '';
$level = $course['Level'] ?? '';
$duration = $course['Duration'] ?? '';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $level = trim($_POST['level'] ?? '');
    $duration = trim($_POST['duration'] ?? '');

    // Validate course name
    if ($name === '' || mb_strlen($name) > 100) {
        $errors[] = 'Course name is required and must be under 100 characters.';
    }

    // Validate level
    if (!in_array($level, ['Beginner', 'Intermediate', 'Advanced'], true)) {
        $errors[] = 'Please select a valid level.';
    }

    // Validate duration
    $validDuration = filter_var($duration, FILTER_VALIDATE_INT);

    if ($validDuration === false || $validDuration < 1) {
        $errors[] = 'Duration must be a positive whole number.';
    }

    // Secure image upload
    $maxSize = 2 * 1024 * 1024;

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    $imageFile = null;
    $imagePath = null;
    $mime = null;

    $file = $_FILES['file'] ?? null;

    if ($file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE) {

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The upload failed. Please try again.';
        } elseif ($file['size'] > $maxSize) {
            $errors[] = 'File is too large (maximum 2 MB).';
        } else {

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);

            if (!isset($allowed[$mime])) {
                $errors[] = 'Only JPG, PNG or WEBP images are allowed.';
                $mime = null;
            }
        }
    }

    // Move uploaded image
    if (!$errors && $mime !== null) {

        $imageFile = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];

        $imagePath = __DIR__ . '/uploads/' . $imageFile;

        if (!move_uploaded_file($file['tmp_name'], $imagePath)) {
            $errors[] = 'The image could not be saved.';
            $imageFile = null;
            $imagePath = null;
        }
    }

    // Update course in database
    if (!$errors) {

        try {

            $stmt = $pdo->prepare(
                'UPDATE Courses
                 SET CourseName = :name,
                     Description = :description,
                     Level = :level,
                     Duration = :duration,
                     Image = COALESCE(:image, Image)
                 WHERE CourseID = :id'
            );

            $stmt->execute([
                'name' => $name,
                'description' => $description,
                'level' => $level,
                'duration' => $validDuration,
                'image' => $imageFile,
                'id' => $id
            ]);

            // Delete old uploaded image after successful update
            if ($imageFile !== null && !empty($course['Image'])) {

                $oldImage = $course['Image'];

                // Only delete a plain uploaded filename, not an external URL
                if (basename($oldImage) === $oldImage) {
                    $oldPath = __DIR__ . '/uploads/' . $oldImage;

                    if (is_file($oldPath)) {
                        unlink($oldPath);
                    }
                }
            }

            header('Location: index.php');
            exit;

        } catch (PDOException $e) {

            // Remove new image if database update fails
            if ($imagePath !== null && is_file($imagePath)) {
                unlink($imagePath);
            }

            error_log($e->getMessage());

            $errors[] = 'The record could not be saved. Please try again.';
        }
    }
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Course - StudySpace</title>
    <link rel="stylesheet" href="style.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>

<body>

<header>
    <h1>StudySpace.</h1>
    <p>Your little corner of learning</p>
</header>

<nav>
    <a href="index.php">Home</a>
    <a href="index.php#courses">Courses</a>
    <a href="add.php">Add Course</a>
</nav>

<main>

    <div class="content">

        <section>

            <h2>Edit Course</h2>

            <?php if ($errors): ?>
                <ul class="errors">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <form method="post"
                  action="edit.php?id=<?php echo $id; ?>"
                  enctype="multipart/form-data">

                <label for="name">Course Name</label>
                <input type="text" id="name" name="name"
                       value="<?php echo htmlspecialchars($name); ?>">

                <br><br>

                <label for="description">Description</label>
                <textarea id="description" name="description"><?php echo htmlspecialchars($description); ?></textarea>

                <br><br>

                <label for="level">Level</label>
                <select id="level" name="level">
                    <option value="">Select Level</option>
                    <option value="Beginner" <?php if ($level === 'Beginner') echo 'selected'; ?>>Beginner</option>
                    <option value="Intermediate" <?php if ($level === 'Intermediate') echo 'selected'; ?>>Intermediate</option>
                    <option value="Advanced" <?php if ($level === 'Advanced') echo 'selected'; ?>>Advanced</option>
                </select>

                <br><br>

                <label for="duration">Duration (weeks)</label>
                <input type="number" id="duration" name="duration"
                       value="<?php echo htmlspecialchars((string)$duration); ?>">

                <br><br>

                <label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label>
                <input type="file" id="file" name="file"
                       accept="image/jpeg,image/png,image/webp">

                <br><br>

                <button type="submit">Update Course</button>

            </form>

            <p><a href="index.php">Back to Courses</a></p>

        </section>

    </div>

</main>

</body>
</html>
