
<?php

require __DIR__ . '/connect.php';

$id = filter_var($_GET['id'] ?? $_POST['id'] ?? null, FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    exit('Invalid course ID.');
}

// Get course details
$stmt = $pdo->prepare('SELECT * FROM Courses WHERE CourseID = :id');
$stmt->execute(['id' => $id]);
$record = $stmt->fetch();

if (!$record) {
    exit('Course not found.');
}

// Delete course after confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        // Delete database record
        $stmt = $pdo->prepare('DELETE FROM Courses WHERE CourseID = :id');
        $stmt->execute(['id' => $id]);

        // Delete uploaded image
        if (!empty($record['Image'])) {

            $image = $record['Image'];

            // Only delete a plain uploaded filename, not an external URL
            if (basename($image) === $image) {

                $path = __DIR__ . '/uploads/' . $image;

                if (is_file($path)) {
                    unlink($path);
                }
            }
        }

        header('Location: index.php');
        exit;

    } catch (PDOException $e) {

        error_log($e->getMessage());

        exit('The course could not be deleted. Please try again.');
    }
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Delete Course - StudySpace</title>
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
    <a href="add.php">Add Course</a>
</nav>

<main>

    <div class="content">

        <section>

            <h2>Delete Course</h2>

            <p>Are you sure you want to delete this course?</p>

            <h3><?php echo htmlspecialchars($record['CourseName']); ?></h3>

            <form method="post">
                <input type="hidden" name="id" value="<?php echo (int)$id; ?>">

                <button type="submit">Yes, Delete Course</button>
            </form>

            <p><a href="index.php">Cancel</a></p>

        </section>

    </div>

</main>

</body>
</html>
