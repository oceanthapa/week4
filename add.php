
<?php
require_once 'connect.php';

$errors = [];
$title = '';
$description = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($title === '' || strlen($title) > 150) {
        $errors[] = 'Course title is required and must be under 150 characters.';
    }

    // Secure image upload settings
    $maxSize = 2 * 1024 * 1024;

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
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

    // Generate a safe random filename and save image
    if (!$errors && $mime !== null) {

        $imageFile = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        $imagePath = __DIR__ . '/uploads/' . $imageFile;

        if (!move_uploaded_file($file['tmp_name'], $imagePath)) {
            $errors[] = 'The image could not be saved.';
            $imageFile = null;
            $imagePath = null;
        }
    }

    // Save course information in database
    if (!$errors) {

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO Courses
                (CourseTitle, CourseDescription, CourseImage)
                VALUES (:title, :description, :image)'
            );

            $stmt->execute([
                'title' => $title,
                'description' => $description,
                'image' => $imageFile
            ]);

            header('Location: index.php');
            exit;

        } catch (PDOException $e) {

            if ($imagePath !== null && is_file($imagePath)) {
                unlink($imagePath);
            }

            error_log($e->getMessage());
            $errors[] = 'The course could not be saved. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Course | PinkBloom</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<section class="section">

    <h2>🌸 Add New Course</h2>

    <?php foreach ($errors as $error): ?>
        <p><?= htmlspecialchars($error) ?></p>
    <?php endforeach; ?>

    <form method="POST" enctype="multipart/form-data">

        <label for="title">Course Title:</label>
        <input
            type="text"
            id="title"
            name="title"
            value="<?= htmlspecialchars($title) ?>"
            required
        >

        <br><br>

        <label for="description">Course Description:</label>
        <textarea id="description" name="description"><?= htmlspecialchars($description) ?></textarea>

        <br><br>

        <label for="file">
            Image (JPG, PNG or WEBP, maximum 2 MB)
        </label>

        <input
            type="file"
            id="file"
            name="file"
            accept="image/jpeg,image/png,image/webp"
        >

        <br><br>

        <button type="submit" class="btn">Add Course</button>

    </form>

    <br>

    <a href="index.php">← Back to Courses</a>

</section>

</body>
</html>
