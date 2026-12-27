
<?php
require_once 'functions.php';
require_once 'connect.php';

// SEARCH
$search = trim($_GET['search'] ?? '');

// FILTER
$filter = $_GET['filter'] ?? 'all';

if (!in_array($filter, ['all', 'with_image', 'without_image'], true)) {
    $filter = 'all';
}

// PAGINATION
$limit = 10;
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);

if ($page === false || $page < 1) {
    $page = 1;
}

$offset = ($page - 1) * $limit;

// BUILD SQL CONDITIONS
$conditions = [];
$params = [];

if ($search !== '') {
    $conditions[] = 'CourseTitle LIKE :search';
    $params['search'] = '%' . $search . '%';
}

if ($filter === 'with_image') {
    $conditions[] = "CourseImage IS NOT NULL AND CourseImage != ''";
} elseif ($filter === 'without_image') {
    $conditions[] = "(CourseImage IS NULL OR CourseImage = '')";
}

$where = '';

if (!empty($conditions)) {
    $where = ' WHERE ' . implode(' AND ', $conditions);
}

// COUNT FILTERED COURSES
$countStmt = $pdo->prepare(
    'SELECT COUNT(*) FROM Courses' . $where
);

$countStmt->execute($params);
$totalCourses = (int) $countStmt->fetchColumn();

// CALCULATE PAGES
$totalPages = (int) ceil($totalCourses / $limit);

if ($totalPages > 0 && $page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $limit;
}

// GET COURSES FOR CURRENT PAGE
$sql = 'SELECT CourseID, CourseTitle, CourseDescription, CourseImage
        FROM Courses'
        . $where .
        ' ORDER BY CourseID DESC
          LIMIT :limit OFFSET :offset';

$stmt = $pdo->prepare($sql);

foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}

$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();

$featuredCourses = $stmt->fetchAll();

// PAGINATION URL
function pageUrl($page, $search, $filter) {
    return 'index.php?' . http_build_query([
        'search' => $search,
        'filter' => $filter,
        'page' => $page
    ]) . '#courses';
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>PinkBloom | Student Learning Hub</title>

    <link rel="stylesheet" href="style.css">
</head>

<body>

    <!-- HEADER -->
    <header>
        <h1>🌸 PinkBloom</h1>
        <p>Your little corner of knowledge and creativity!</p>
    </header>

    <!-- NAVIGATION -->
    <nav>
        <a href="#home">Home</a>
        <a href="#courses">Courses</a>
        <a href="#beginner">Our Courses</a>
        <a href="#resources">Resources</a>
        <a href="#about">About</a>
        <a href="add.php">Add Course</a>
    </nav>

    <!-- HOME SECTION -->
    <section class="hero" id="home">

        <div>
            <h2>Discover Something Beautiful Every Day! 🌷</h2>

            <p>
                Explore our courses, discover new skills
                and enjoy your learning journey.
                Welcome to PinkBloom!
            </p>

            <a href="#courses" class="btn">Explore Courses →</a>
        </div>

        <img
            src="https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=700"
            alt="Student studying with a laptop"
        >

    </section>

    <!-- COURSES FROM DATABASE -->
    <section class="section" id="courses">

        <h2>🌸 Featured Courses</h2>

        <p>Discover our courses and explore new learning opportunities.</p>

        <!-- SEARCH AND FILTER -->
        <form method="GET" action="index.php">

            <label for="search">Search Course:</label>

            <input
                type="text"
                id="search"
                name="search"
                placeholder="Enter course title..."
                value="<?= htmlspecialchars($search) ?>"
            >

            <label for="filter">Filter Courses:</label>

            <select name="filter" id="filter">

                <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>
                    All Courses
                </option>

                <option value="with_image" <?= $filter === 'with_image' ? 'selected' : '' ?>>
                    With Image
                </option>

                <option value="without_image" <?= $filter === 'without_image' ? 'selected' : '' ?>>
                    Without Image
                </option>

            </select>

            <button type="submit" class="btn">Search</button>

            <a href="index.php">Clear</a>

        </form>

        <br>

        <p>
            Showing <?= count($featuredCourses) ?>
            courses out of <?= $totalCourses ?> matching courses.
        </p>

        <div class="course-container">

            <?php if (count($featuredCourses) > 0): ?>

                <?php foreach ($featuredCourses as $course): ?>

                    <article class="course-card">

                        <?php if (!empty($course["CourseImage"])): ?>

                            <img
                                src="uploads/<?= rawurlencode($course["CourseImage"]) ?>"
                                alt="<?= htmlspecialchars($course["CourseTitle"]) ?>"
                            >

                        <?php endif; ?>

                        <div class="card-content">

                            <h3>
                                <?= htmlspecialchars($course["CourseTitle"]) ?>
                            </h3>

                            <p>
                                <?= htmlspecialchars($course["CourseDescription"] ?? '') ?>
                            </p>

                            <a href="edit.php?id=<?= (int) $course['CourseID'] ?>">
                                Edit
                            </a>

                            <a href="delete.php?id=<?= (int) $course['CourseID'] ?>">
                                Delete
                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

            <?php else: ?>

                <p>No courses found. Try another search or filter.</p>

            <?php endif; ?>

        </div>

        <!-- PAGINATION -->
        <?php if ($totalPages > 1): ?>

            <div class="pagination">

                <?php if ($page > 1): ?>

                    <a href="<?= htmlspecialchars(pageUrl($page - 1, $search, $filter)) ?>">
                        ← Previous
                    </a>

                <?php endif; ?>

                <span>
                    Page <?= $page ?> of <?= $totalPages ?>
                </span>

                <?php if ($page < $totalPages): ?>

                    <a href="<?= htmlspecialchars(pageUrl($page + 1, $search, $filter)) ?>">
                        Next →
                    </a>

                <?php endif; ?>

            </div>

        <?php endif; ?>

    </section>

    <!-- OUR COURSES -->
    <section class="section beginner-section" id="beginner">

        <h2>🌷 Our Courses</h2>

        <p>Browse our available courses.</p>

        <p>
            We currently have
            <strong><?= $totalCourses ?></strong>
            matching courses.
        </p>

    </section>

    <!-- COURSE SUMMARY -->
    <section class="section" id="resources">

        <h2>📚 Course Summary</h2>

        <ul class="summary-list">

            <?php foreach ($featuredCourses as $course): ?>

                <li>
                    ✨ <?= htmlspecialchars($course["CourseTitle"]) ?>
                </li>

            <?php endforeach; ?>

        </ul>

        <div class="total-box">

            <h3>📖 Total Courses</h3>

            <p>
                Courses available:
                <strong><?= $totalCourses ?></strong>
            </p>

        </div>

    </section>

    <!-- ABOUT -->
    <section class="section about-section" id="about">

        <h2>💗 About PinkBloom</h2>

        <p>
            PinkBloom is a platform designed to encourage
            creativity, discovery and continuous learning.
            Explore our courses and enjoy every visit!
        </p>

    </section>

    <!-- FOOTER -->
    <footer>

        <h3>🌸 PinkBloom Student Learning Hub</h3>

        <p>Learn • Create • Grow • Shine</p>

        <p>© 2026 PinkBloom. All Rights Reserved.</p>

    </footer>

</body>
</html>
