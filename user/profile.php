<?php
include '../auth/auth_check.php';
checkUser();

include '../config/database.php';

$user_id = $_SESSION['user_id'];

// Get user info
$query = mysqli_query($conn, "SELECT * FROM users WHERE id = '$user_id'");
$user = mysqli_fetch_assoc($query);

$success = "";
$error = "";

// Update profile
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);

    // Update query
    $update = mysqli_query($conn, "
        UPDATE users 
        SET 
            full_name='$name',
            email='$email',
            phone='$phone',
            address='$address'
        WHERE id='$user_id'
    ");

    if ($update) {

        $_SESSION['user_name'] = $name;

        $success = "Profile updated successfully.";

        // Refresh user data
        $query = mysqli_query($conn, "SELECT * FROM users WHERE id = '$user_id'");
        $user = mysqli_fetch_assoc($query);

    } else {
        $error = "Failed to update profile.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - PharmaCare</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>

        body{
            background: #f4f7fb;
        }

        .profile-card{
            max-width: 700px;
            margin: 40px auto;
            border: none;
            border-radius: 18px;
            overflow: hidden;
        }

        .profile-header{
            background: linear-gradient(135deg, #0f9b8e, #14b8a6);
            color: white;
            text-align: center;
            padding: 35px;
        }

        .profile-header i{
            font-size: 80px;
            margin-bottom: 10px;
        }

        .btn-theme{
            background: #0f9b8e;
            color: white;
            border: none;
        }

        .btn-theme:hover{
            background: #0c7d73;
            color: white;
        }

        .card-body{
            padding: 35px;
        }

    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="container">

    <div class="card shadow profile-card">

        <!-- Header -->
        <div class="profile-header">
            <i class="fas fa-user-circle"></i>

            <h3><?= htmlspecialchars($user['full_name']) ?></h3>

            <p class="mb-0">
                <?= htmlspecialchars($user['email']) ?>
            </p>
        </div>

        <!-- Body -->
        <div class="card-body">

            <?php if($success): ?>
                <div class="alert alert-success">
                    <?= $success ?>
                </div>
            <?php endif; ?>

            <?php if($error): ?>
                <div class="alert alert-danger">
                    <?= $error ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <!-- Name -->
                <div class="mb-3">
                    <label class="form-label">
                        Full Name
                    </label>

                    <input 
                        type="text"
                        name="name"
                        class="form-control"
                        value="<?= htmlspecialchars($user['full_name']) ?>"
                        required
                    >
                </div>

                <!-- Email -->
                <div class="mb-3">
                    <label class="form-label">
                        Email Address
                    </label>

                    <input 
                        type="email"
                        name="email"
                        class="form-control"
                        value="<?= htmlspecialchars($user['email']) ?>"
                        required
                    >
                </div>

                <!-- Phone -->
                <div class="mb-3">
                    <label class="form-label">
                        Phone Number
                    </label>

                    <input 
                        type="text"
                        name="phone"
                        class="form-control"
                        value="<?= htmlspecialchars($user['phone']) ?>"
                    >
                </div>

                <!-- Address -->
                <div class="mb-3">
                    <label class="form-label">
                        Address
                    </label>

                    <textarea 
                        name="address"
                        class="form-control"
                        rows="3"
                    ><?= htmlspecialchars($user['address']) ?></textarea>
                </div>

                <!-- Role -->
                <div class="mb-3">
                    <label class="form-label">
                        Account Role
                    </label>

                    <input 
                        type="text"
                        class="form-control"
                        value="<?= ucfirst($user['role']) ?>"
                        readonly
                    >
                </div>

                <!-- Created -->
                <div class="mb-4">
                    <label class="form-label">
                        Account Created
                    </label>

                    <input 
                        type="text"
                        class="form-control"
                        value="<?= date('d M Y', strtotime($user['created_at'])) ?>"
                        readonly
                    >
                </div>

                <!-- Button -->
                <button type="submit" class="btn btn-theme w-100 py-2">
                    <i class="fas fa-save"></i>
                    Update Profile
                </button>

            </form>

        </div>

    </div>

</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>