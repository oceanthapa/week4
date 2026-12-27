
<?php
require_once 'connect.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

if ($id === false || $id === null || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT CourseID, CourseTitle, CourseImage
     FROM Courses
     WHERE CourseID = :id'
);

$stmt->execute(['id' => $id]);
$course = $stmt->fetch();

if (!$course) {
    exit('Course not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {
        // Delete course from database
        $stmt = $pdo->prepare(
            'DELETE FROM Courses WHERE CourseID = :id'
        );

        $stmt->execute(['id' => $id]);

        // Delete associated image from uploads folder
        if (!empty($course['CourseImage'])) {

            $path = __DIR__ . '/uploads/'
                . basename($course['CourseImage']);

            if (is_file($path)) {
                unlink($path);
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
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Course | PinkBloom</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<section class="section">

    <h2>🌸 Delete Course</h2>

    <p>
        Are you sure you want to delete
        <strong><?= htmlspecialchars($course['CourseTitle']) ?></strong>?
    </p>

    <form method="POST">

        <button type="submit" class="btn">
            Yes, Delete Course
        </button>

    </form>

    <br>

    <a href="index.php">Cancel and Go Back</a>

</section>

</body>
</html>
