<?php
// dashboard_project.php
include 'includes/config.php';

// Tampilkan semua error untuk debug (hapus di produksi)
error_reporting(E_ALL);
ini_set('display_errors', 1);

//
// =============== PROSES CREATE ==================
//
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    $title = trim($_POST['title'] ?? '');
    $desc  = trim($_POST['description'] ?? '');
    $image_name = '';

    // Upload gambar jika ada
    if (!empty($_FILES['image']['name'])) {
        $image_name = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($_FILES['image']['name']));
        $target = __DIR__ . '/assets/images/' . $image_name;

        if (!move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
            $image_name = ''; // gagal upload
        }
    }

    // Simpan ke database
    $stmt = mysqli_prepare($conn, "INSERT INTO projects (title, description, image) VALUES (?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "sss", $title, $desc, $image_name);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    header("Location: dashboard_project.php");
    exit;
}

//
// =============== PROSES UPDATE ==================
//
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $id    = intval($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $desc  = trim($_POST['description'] ?? '');

    if (!empty($_FILES['image']['name'])) {
        // Upload gambar baru
        $image_name = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($_FILES['image']['name']));
        $target = __DIR__ . '/assets/images/' . $image_name;

        if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
            // update termasuk gambar
            $stmt = mysqli_prepare($conn, "UPDATE projects SET title = ?, description = ?, image = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "sssi", $title, $desc, $image_name, $id);
        } else {
            // gagal upload → update tanpa ganti gambar
            $stmt = mysqli_prepare($conn, "UPDATE projects SET title = ?, description = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "ssi", $title, $desc, $id);
        }
    } else {
        // tidak ada upload baru
        $stmt = mysqli_prepare($conn, "UPDATE projects SET title = ?, description = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "ssi", $title, $desc, $id);
    }

    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    header("Location: dashboard_project.php");
    exit;
}

//
// =============== PROSES DELETE ==================
//
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = intval($_POST['id'] ?? 0);

    // Ambil nama file gambar untuk dihapus dari server
    $stmt = mysqli_prepare($conn, "SELECT image FROM projects WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $imageToDelete);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);

    if (!empty($imageToDelete) && file_exists(__DIR__ . '/assets/images/' . $imageToDelete)) {
        @unlink(__DIR__ . '/assets/images/' . $imageToDelete);
    }

    // Hapus dari database
    $stmt = mysqli_prepare($conn, "DELETE FROM projects WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    header("Location: dashboard_project.php");
    exit;
}

//
// =============== AMBIL DATA PROJECTS ==================
//
$stmt = mysqli_prepare($conn, "SELECT id, title, description, image, created_at FROM projects ORDER BY id DESC");
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

include 'includes/header.php';
?>

<section class="dashboard">
    <h3 class="section-title">Dashboard Project</h3>

    <div class="admin-grid">
        <!-- FORM TAMBAH PROJECT -->
        <div class="panel">
            <h4>Tambah Project</h4>
            <form method="post" enctype="multipart/form-data" class="form-admin">
                <input type="hidden" name="action" value="create">
                <label>Judul</label>
                <input type="text" name="title" required>
                <label>Deskripsi</label>
                <textarea name="description"></textarea>
                <label>Gambar (opsional)</label>
                <input type="file" name="image" accept="image/*">
                <button type="submit" class="btn">Tambah Project</button>
            </form>
        </div>

        <!-- DAFTAR PROJECT -->
        <div class="panel">
            <h4>Daftar Project</h4>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Judul & Deskripsi</th>
                        <th>Gambar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?= $row['id']; ?></td>
                        <td>
                            <form method="post" enctype="multipart/form-data" class="inline-form">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="id" value="<?= $row['id']; ?>">
                                <input type="text" name="title" value="<?= htmlspecialchars($row['title']); ?>" required>
                                <textarea name="description"><?= htmlspecialchars($row['description']); ?></textarea>
                        </td>
                        <td class="img-col">
                            <?php if (!empty($row['image']) && file_exists('assets/images/' . $row['image'])): ?>
                                <img src="assets/images/<?= htmlspecialchars($row['image']); ?>" alt="" class="thumb">
                                <div>
                                    <label>Ganti gambar</label>
                                    <input type="file" name="image" accept="image/*">
                                </div>
                            <?php else: ?>
                                <div class="noimg">No Image</div>
                                <div>
                                    <label>Upload gambar</label>
                                    <input type="file" name="image" accept="image/*">
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button type="submit" class="btn small">Simpan</button>
                            </form>

                            <!-- Form Delete -->
                            <form method="post" style="margin-top:8px;">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $row['id']; ?>">
                                <button type="submit" class="btn danger small">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
