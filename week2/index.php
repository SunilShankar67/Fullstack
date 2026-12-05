<?php

require_once 'functions.php';

require_once 'functions.php';

$courses = [
    [
        "title" => "HTML & CSS",
        "description" => "Learn how to create websites from scratch.",
        "image" => "https://images.unsplash.com/photo-1498050108023-c5249f4df085?w=500",
        "alt" => "Computer showing web development work",
        "category" => [
            "Level" => "Beginner",
            "Length" => "6 weeks"
        ]
    ],

    [
        "title" => "Java Programming",
        "description" => "Understand programming and basic Java concepts.",
        "image" => "https://images.unsplash.com/photo-1515879218367-8466d910aaa4?w=500",
        "alt" => "Programming code on a computer",
        "category" => [
            "Level" => "Intermediate",
            "Length" => "8 weeks"
        ]
    ],

    [
        "title" => "Python Basics",
        "description" => "Start your programming journey with Python.",
        "image" => "https://images.unsplash.com/photo-1526379095098-d400fd0bf935?w=500",
        "alt" => "Computer programming screen",
        "category" => [
            "Level" => "Beginner",
            "Length" => "5 weeks"
        ]
    ]
];


// function formatDuration($weeks) {
//     return $weeks === 1 ? "1 week" : $weeks . " weeks";
// }

// function getCoursesByLevel($courses, $level) {
//     return array_filter(
//         $courses,
//         fn($course) => $course["category"]["Level"] === $level
//     );
// }

// function getCourseSummaries($courses) {
//     return array_map(
//         fn($course) => $course["title"] . " (" . $course["category"]["Length"] . ")",
//         $courses
//     );
// }

// function getTotalWeeks($courses) {
//     return array_reduce(
//         $courses,
//         fn($total, $course) => $total + (int) $course["category"]["Length"],
//         0
//     );
// }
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
    </nav>

    <main id="home">

        <div class="content">

            <section class="welcome">
                <h2>Welcome to StudySpace</h2>
                <p>Learn something new every day. Explore useful courses, study materials and educational resources.</p>
            </section>

            <section id="courses">
                <h2>Explore Courses</h2>

                <div class="course-container">

                    <?php foreach ($courses as $course): ?>

                    <article class="course">
                        <img src="<?php echo $course['image']; ?>" alt="<?php echo $course['alt']; ?>">
                        <h3><?php echo $course['title']; ?></h3>
                        <p><?php echo $course['description']; ?></p>
                        <p><?php echo $course['category']['Level']; ?></p>
                        <p><?php echo formatDuration((int) $course['category']['Length']); ?></p>
                    </article>

                    <?php endforeach; ?>

                </div>
            </section>

            <!-- Beginner Courses -->
            <section>
                <h2>Beginner Courses</h2>

                <div class="course-container">

                    <?php foreach ($beginnerCourses as $course): ?>

                    <article class="course">
                        <img src="<?php echo $course['image']; ?>" alt="<?php echo $course['alt']; ?>">
                        <h3><?php echo $course['title']; ?></h3>
                        <p><?php echo $course['description']; ?></p>
                        <p><?php echo $course['category']['Level']; ?></p>
                        <p><?php echo formatDuration((int) $course['category']['Length']); ?></p>
                    </article>

                    <?php endforeach; ?>

                </div>
            </section>

            <!-- Course at a glance -->
            <section>
                <h2>Course at a glance</h2>

                <ul>
                    <?php foreach ($courseSummaries as $summary): ?>
                        <li><?php echo $summary; ?></li>
                    <?php endforeach; ?>
                </ul>
            </section>

            <!-- Total Study Time -->
            <section>
                <h2>Total Study Time</h2>

                <p>Total study time: <?php echo $totalWeeks; ?> weeks</p>
            </section>

        </div>

    </main>

</body>
</html>
