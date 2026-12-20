
<?php

require_once 'functions.php';
require_once 'connect.php';

// Search and filter values
$search = trim($_GET['q'] ?? '');
$filter = trim($_GET['filter'] ?? '');

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;

// Build search conditions
$where = [];
$params = [];

if ($search !== '') {
    $where[] = 'm.CourseName LIKE :search';
    $params['search'] = '%' . $search . '%';
}

if ($filter !== '') {
    $where[] = 'm.Level = :filter';
    $params['filter'] = $filter;
}

$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$fromSql = ' FROM Courses m';

// Count total records
$count = $pdo->prepare(
    'SELECT COUNT(*)' . $fromSql . $whereSql
);

$count->execute($params);

$totalRecords = (int)$count->fetchColumn();

$totalPages = max(1, (int)ceil($totalRecords / $perPage));

$page = min($page, $totalPages);

$offset = ($page - 1) * $perPage;

// Get courses for current page
$sql = 'SELECT m.CourseID, m.CourseName, m.Description,
               m.Level, m.Duration, m.Image'
     . $fromSql . $whereSql
     . ' ORDER BY m.CourseID DESC LIMIT :limit OFFSET :offset';

$stmt = $pdo->prepare($sql);

foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}

$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();

$rows = $stmt->fetchAll();

// Convert database data into the same structure as Week 2
$courses = [];

foreach ($rows as $row) {

    $image = $row['Image'] ?? '';

    if ($image !== '' && !preg_match('/^https?:\/\//i', $image)) {
        $image = 'uploads/' . rawurlencode($image);
    }

    $courses[] = [
        "id" => $row['CourseID'],
        "title" => $row['CourseName'],
        "description" => $row['Description'] ?? '',
        "image" => $image,
        "alt" => $row['CourseName'] . " course image",
        "category" => [
            "Level" => $row['Level'] ?? '',
            "Length" => $row['Duration'] ?? 0
        ]
    ];
}

$beginnerCourses = getCoursesByLevel($courses, "Beginner");

$courseSummaries = getCourseSummaries($courses);

$totalWeeks = getTotalWeeks($courses);

?>

<!DOCTYPE html>
<html>
<head>
    <title>StudySpace - Learning Platform</title>
    <link rel="stylesheet" href="style.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>

<body>

    <header>
        <h1>StudySpace.</h1>
        <p>Your little corner of learning</p>
    </header>

    <nav>
        <a href="#home">Home</a>
        <a href="#courses">Courses</a>
        <a href="#resources">Resources</a>
        <a href="#media">Media</a>
        <a href="add.php">Add Course</a>
    </nav>

    <main id="home">

        <div class="content">

            <section class="welcome">
                <h2>Welcome to StudySpace</h2>
                <p>Learn something new every day. Explore useful courses, study materials and educational resources.</p>
            </section>

            <!-- Explore Courses -->
            <section id="courses">

                <h2>Explore Courses</h2>

                <!-- Search and Filter Form -->
                <form method="GET" action="index.php">

                    <input
                        type="search"
                        name="q"
                        placeholder="Search courses..."
                        value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"
                    >

                    <select name="filter">

                        <option value="">All Levels</option>

                        <option value="Beginner" <?php echo $filter === 'Beginner' ? 'selected' : ''; ?>>
                            Beginner
                        </option>

                        <option value="Intermediate" <?php echo $filter === 'Intermediate' ? 'selected' : ''; ?>>
                            Intermediate
                        </option>

                        <option value="Advanced" <?php echo $filter === 'Advanced' ? 'selected' : ''; ?>>
                            Advanced
                        </option>

                    </select>

                    <button type="submit">Search</button>

                    <a href="index.php">Reset</a>

                </form>

                <div class="course-container">

                    <?php if (!$courses): ?>
                        <p>No records found.</p>
                    <?php endif; ?>

                    <?php foreach ($courses as $course): ?>

                    <article class="course">

                        <?php if (!empty($course['image'])): ?>
                            <img
                                src="<?php echo htmlspecialchars($course['image'], ENT_QUOTES, 'UTF-8'); ?>"
                                alt="<?php echo htmlspecialchars($course['alt'], ENT_QUOTES, 'UTF-8'); ?>"
                            >
                        <?php endif; ?>

                        <h3><?php echo htmlspecialchars($course['title']); ?></h3>

                        <p><?php echo htmlspecialchars($course['description']); ?></p>

                        <p><?php echo htmlspecialchars($course['category']['Level']); ?></p>

                        <p><?php echo htmlspecialchars(formatDuration((int)$course['category']['Length'])); ?></p>

                        <a href="edit.php?id=<?php echo (int)$course['id']; ?>">Edit</a>

                        <a href="delete.php?id=<?php echo (int)$course['id']; ?>">Delete</a>

                    </article>

                    <?php endforeach; ?>

                </div>

                <!-- Pagination -->
                <div class="pagination">

                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>

                        <?php
                        $linkParams = ['page' => $i];

                        if ($search !== '') {
                            $linkParams['q'] = $search;
                        }

                        if ($filter !== '') {
                            $linkParams['filter'] = $filter;
                        }

                        $url = 'index.php?' . http_build_query($linkParams);
                        ?>

                        <a href="<?php echo htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?>">
                            <?php echo $i; ?>
                        </a>

                    <?php endfor; ?>

                </div>

            </section>

            <!-- Beginner Courses -->
            <section>
                <h2>Beginner Courses</h2>

                <div class="course-container">

                    <?php foreach ($beginnerCourses as $course): ?>

                    <article class="course">

                        <?php if (!empty($course['image'])): ?>
                            <img
                                src="<?php echo htmlspecialchars($course['image'], ENT_QUOTES, 'UTF-8'); ?>"
                                alt="<?php echo htmlspecialchars($course['alt'], ENT_QUOTES, 'UTF-8'); ?>"
                            >
                        <?php endif; ?>

                        <h3><?php echo htmlspecialchars($course['title']); ?></h3>

                        <p><?php echo htmlspecialchars($course['description']); ?></p>

                        <p><?php echo htmlspecialchars($course['category']['Level']); ?></p>

                        <p><?php echo htmlspecialchars(formatDuration((int)$course['category']['Length'])); ?></p>

                    </article>

                    <?php endforeach; ?>

                </div>
            </section>

            <!-- Course at a glance -->
            <section>
                <h2>Course at a glance</h2>

                <ul>
                    <?php foreach ($courseSummaries as $summary): ?>
                        <li><?php echo htmlspecialchars($summary); ?></li>
                    <?php endforeach; ?>
                </ul>
            </section>

            <!-- Total Study Time -->
            <section>
                <h2>Total Study Time</h2>

                <p>Total study time: <?php echo (int)$totalWeeks; ?> weeks</p>
            </section>

        </div>

    </main>

</body>
</html>
