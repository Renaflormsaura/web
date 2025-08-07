<?php
// User Management System - Fixed Version

// Check if user is logged in and has proper permissions
if (!isset($_SESSION['user_id']) || !hasPermission('manage_users')) {
    header('Location: login.php');
    exit;
}

// Get subpage parameter
$subpage = $_GET['subpage'] ?? 'all';

// Helper function to check if current user is super admin
function isSuperAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'super_admin';
}

// Helper function to check permissions
function hasPermission($permission) {
    if (!isset($_SESSION['user_role'])) return false;
    
    $permissions = [
        'user' => ['view_profile'],
        'editor' => ['view_profile', 'edit_content'],
        'admin' => ['view_profile', 'edit_content', 'manage_users'],
        'super_admin' => ['view_profile', 'edit_content', 'manage_users', 'manage_system']
    ];
    
    return in_array($permission, $permissions[$_SESSION['user_role']] ?? []);
}

switch($subpage) {
    case 'all':
    case '':
        // Get all users
        $stmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC");
        $users = $stmt->fetchAll();
        ?>
        <div class="users-all">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">All Users</h2>
                    <a href="?page=users&subpage=add" class="btn btn-primary">Add New User</a>
                </div>
                <div class="card-body">
                    <?php if (empty($users)): ?>
                        <p>No users found. <a href="?page=users&subpage=add">Add the first user</a></p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table data-table">
                                <thead>
                                    <tr>
                                        <th>Avatar</th>
                                        <th>Name</th>
                                        <th>Username</th>
                                        <th>Email</th>
                                        <th>Role</th>
                                        <th>Status</th>
                                        <th>Last Login</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $user): ?>
                                        <tr>
                                            <td>
                                                <div class="user-avatar">
                                                    <?php if (!empty($user['avatar'])): ?>
                                                        <img src="<?php echo htmlspecialchars($user['avatar']); ?>" alt="Avatar">
                                                    <?php else: ?>
                                                        <i class="fas fa-user-circle fa-2x"></i>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></strong>
                                                <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                                    <span class="badge badge-info">You</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                                            <td><span class="role-badge role-<?php echo $user['role']; ?>"><?php echo ucfirst(str_replace('_', ' ', $user['role'])); ?></span></td>
                                            <td><span class="status-badge status-<?php echo $user['status']; ?>"><?php echo ucfirst($user['status']); ?></span></td>
                                            <td>
                                                <?php 
                                                if ($user['last_login']): 
                                                    echo date('M j, Y', strtotime($user['last_login']));
                                                else:
                                                    echo 'Never';
                                                endif;
                                                ?>
                                            </td>
                                            <td>
                                                <a href="?page=users&subpage=edit&id=<?php echo $user['id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                    <a href="#" class="btn btn-sm btn-danger delete-btn" data-id="<?php echo $user['id']; ?>" data-name="<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>">Delete</a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
        break;

    case 'add':
        ?>
        <div class="users-add">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Add New User</h2>
                </div>
                <div class="card-body">
                    <form class="ajax-form" action="ajax/save-user.php" method="POST" enctype="multipart/form-data">
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">First Name *</label>
                                <input type="text" name="first_name" class="form-control" placeholder="Enter first name" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Last Name *</label>
                                <input type="text" name="last_name" class="form-control" placeholder="Enter last name" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Username *</label>
                                <input type="text" name="username" class="form-control" placeholder="Enter username" required>
                                <small class="text-muted">Username must be unique and contain only letters, numbers, and underscores.</small>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Email *</label>
                                <input type="email" name="email" class="form-control" placeholder="Enter email address" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Password *</label>
                                <input type="password" name="password" class="form-control" placeholder="Enter password" required minlength="6">
                                <small class="text-muted">Password must be at least 6 characters long.</small>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Confirm Password *</label>
                                <input type="password" name="confirm_password" class="form-control" placeholder="Confirm password" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Role *</label>
                                <select name="role" class="form-control" required>
                                    <option value="">Select Role</option>
                                    <option value="user">User</option>
                                    <option value="editor">Editor</option>
                                    <option value="admin">Admin</option>
                                    <?php if (isSuperAdmin()): ?>
                                        <option value="super_admin">Super Admin</option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Status *</label>
                                <select name="status" class="form-control" required>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                    <option value="suspended">Suspended</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Profile Picture</label>
                            <input type="file" name="avatar" class="form-control" accept="image/*">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Bio</label>
                            <textarea name="bio" class="form-control" rows="4" placeholder="Tell us about this user..."></textarea>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Create User</button>
                            <a href="?page=users&subpage=all" class="btn btn-outline">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php
        break;

    case 'edit':
        $userId = (int)$_GET['id'];
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $editUser = $stmt->fetch();

        if (!$editUser) {
            echo '<div class="alert alert-error">User not found.</div>';
            break;
        }
        ?>
        <div class="users-edit">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Edit User: <?php echo htmlspecialchars($editUser['first_name'] . ' ' . $editUser['last_name']); ?></h2>
                </div>
                <div class="card-body">
                    <form class="ajax-form" action="ajax/save-user.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="user_id" value="<?php echo $editUser['id']; ?>">
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">First Name *</label>
                                <input type="text" name="first_name" class="form-control" value="<?php echo htmlspecialchars($editUser['first_name']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Last Name *</label>
                                <input type="text" name="last_name" class="form-control" value="<?php echo htmlspecialchars($editUser['last_name']); ?>" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Username *</label>
                                <input type="text" name="username" class="form-control" value="<?php echo htmlspecialchars($editUser['username']); ?>" required>
                                <small class="text-muted">Username must be unique and contain only letters, numbers, and underscores.</small>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Email *</label>
                                <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($editUser['email']); ?>" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">New Password</label>
                                <input type="password" name="password" class="form-control" placeholder="Leave blank to keep current password" minlength="6">
                                <small class="text-muted">Only enter if you want to change the password.</small>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Confirm New Password</label>
                                <input type="password" name="confirm_password" class="form-control" placeholder="Confirm new password">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Role *</label>
                                <select name="role" class="form-control" required <?php echo ($editUser['id'] == $_SESSION['user_id']) ? 'disabled' : ''; ?>>
                                    <option value="user" <?php echo $editUser['role'] === 'user' ? 'selected' : ''; ?>>User</option>
                                    <option value="editor" <?php echo $editUser['role'] === 'editor' ? 'selected' : ''; ?>>Editor</option>
                                    <option value="admin" <?php echo $editUser['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                    <?php if (isSuperAdmin()): ?>
                                        <option value="super_admin" <?php echo $editUser['role'] === 'super_admin' ? 'selected' : ''; ?>>Super Admin</option>
                                    <?php endif; ?>
                                </select>
                                <?php if ($editUser['id'] == $_SESSION['user_id']): ?>
                                    <input type="hidden" name="role" value="<?php echo $editUser['role']; ?>">
                                    <small class="text-muted">You cannot change your own role.</small>
                                <?php endif; ?>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Status *</label>
                                <select name="status" class="form-control" required <?php echo ($editUser['id'] == $_SESSION['user_id']) ? 'disabled' : ''; ?>>
                                    <option value="active" <?php echo $editUser['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                    <option value="inactive" <?php echo $editUser['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                    <option value="suspended" <?php echo $editUser['status'] === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                                </select>
                                <?php if ($editUser['id'] == $_SESSION['user_id']): ?>
                                    <input type="hidden" name="status" value="<?php echo $editUser['status']; ?>">
                                    <small class="text-muted">You cannot change your own status.</small>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Profile Picture</label>
                            <input type="file" name="avatar" class="form-control" accept="image/*">
                            <?php if (!empty($editUser['avatar'])): ?>
                                <div class="current-avatar">
                                    <small class="text-muted">Current avatar:</small><br>
                                    <img src="<?php echo htmlspecialchars($editUser['avatar']); ?>" alt="Current Avatar" style="width: 100px; height: 100px; object-fit: cover; border-radius: 50%; margin-top: 10px;">
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Bio</label>
                            <textarea name="bio" class="form-control" rows="4"><?php echo htmlspecialchars($editUser['bio'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Update User</button>
                            <a href="?page=users&subpage=all" class="btn btn-outline">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php
        break;

    case 'profile':
        // Current user's profile
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $profile = $stmt->fetch();
        ?>
        <div class="users-profile">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">My Profile</h2>
                </div>
                <div class="card-body">
                    <form class="ajax-form" action="ajax/update-profile.php" method="POST" enctype="multipart/form-data">
                        <div class="profile-avatar">
                            <div class="avatar-display">
                                <?php if (!empty($profile['avatar'])): ?>
                                    <img src="<?php echo htmlspecialchars($profile['avatar']); ?>" alt="Profile Picture" id="avatar-preview">
                                <?php else: ?>
                                    <i class="fas fa-user-circle fa-5x" id="avatar-placeholder"></i>
                                <?php endif; ?>
                            </div>
                            <div class="avatar-upload">
                                <input type="file" name="avatar" id="avatar-input" accept="image/*" style="display: none;">
                                <button type="button" class="btn btn-secondary" onclick="document.getElementById('avatar-input').click()">Change Avatar</button>
                                <?php if (!empty($profile['avatar'])): ?>
                                    <button type="button" class="btn btn-outline" onclick="removeAvatar()">Remove</button>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">First Name *</label>
                                <input type="text" name="first_name" class="form-control" value="<?php echo htmlspecialchars($profile['first_name']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Last Name *</label>
                                <input type="text" name="last_name" class="form-control" value="<?php echo htmlspecialchars($profile['last_name']); ?>" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Username *</label>
                                <input type="text" name="username" class="form-control" value="<?php echo htmlspecialchars($profile['username']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Email *</label>
                                <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($profile['email']); ?>" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Bio</label>
                            <textarea name="bio" class="form-control" rows="4" placeholder="Tell us about yourself..."><?php echo htmlspecialchars($profile['bio'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Current Password (required to save changes)</label>
                            <input type="password" name="current_password" class="form-control" placeholder="Enter current password" required>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Update Profile</button>
                            <a href="?page=users&subpage=change-password" class="btn btn-secondary">Change Password</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php
        break;

    case 'change-password':
        ?>
        <div class="users-change-password">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Change Password</h2>
                </div>
                <div class="card-body">
                    <form class="ajax-form" action="ajax/change-password.php" method="POST">
                        <div class="form-group">
                            <label class="form-label">Current Password *</label>
                            <input type="password" name="current_password" class="form-control" placeholder="Enter current password" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">New Password *</label>
                            <input type="password" name="new_password" class="form-control" placeholder="Enter new password" required minlength="6" id="new-password">
                            <div class="password-strength" id="password-strength"></div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Confirm New Password *</label>
                            <input type="password" name="confirm_password" class="form-control" placeholder="Confirm new password" required id="confirm-password">
                            <div class="password-match" id="password-match"></div>
                        </div>

                        <div class="password-requirements">
                            <h4>Password Requirements:</h4>
                            <ul>
                                <li>At least 6 characters long</li>
                                <li>Contains at least one uppercase letter</li>
                                <li>Contains at least one lowercase letter</li>
                                <li>Contains at least one number</li>
                                <li>Contains at least one special character</li>
                            </ul>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Change Password</button>
                            <a href="?page=users&subpage=profile" class="btn btn-outline">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php
        break;

    case 'roles':
        // Role management
        ?>
        <div class="users-roles">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">User Roles & Permissions</h2>
                </div>
                <div class="card-body">
                    <div class="roles-grid">
                        <div class="role-item">
                            <div class="role-header">
                                <i class="fas fa-user fa-2x"></i>
                                <h3>User</h3>
                            </div>
                            <div class="role-permissions">
                                <h4>Permissions:</h4>
                                <ul>
                                    <li>View published content</li>
                                    <li>Edit own profile</li>
                                    <li>Submit comments</li>
                                </ul>
                            </div>
                            <div class="role-stats">
                                <?php
                                $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'user'");
                                $userCount = $stmt->fetch()['count'];
                                ?>
                                <span class="role-count"><?php echo $userCount; ?> users</span>
                            </div>
                        </div>

                        <div class="role-item">
                            <div class="role-header">
                                <i class="fas fa-edit fa-2x"></i>
                                <h3>Editor</h3>
                            </div>
                            <div class="role-permissions">
                                <h4>Permissions:</h4>
                                <ul>
                                    <li>All User permissions</li>
                                    <li>Create and edit posts</li>
                                    <li>Manage media files</li>
                                    <li>Moderate comments</li>
                                </ul>
                            </div>
                            <div class="role-stats">
                                <?php
                                $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'editor'");
                                $editorCount = $stmt->fetch()['count'];
                                ?>
                                <span class="role-count"><?php echo $editorCount; ?> editors</span>
                            </div>
                        </div>

                        <div class="role-item">
                            <div class="role-header">
                                <i class="fas fa-user-shield fa-2x"></i>
                                <h3>Admin</h3>
                            </div>
                            <div class="role-permissions">
                                <h4>Permissions:</h4>
                                <ul>
                                    <li>All Editor permissions</li>
                                    <li>Manage users</li>
                                    <li>System settings</li>
                                    <li>Site configuration</li>
                                </ul>
                            </div>
                            <div class="role-stats">
                                <?php
                                $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'");
                                $adminCount = $stmt->fetch()['count'];
                                ?>
                                <span class="role-count"><?php echo $adminCount; ?> admins</span>
                            </div>
                        </div>

                        <div class="role-item">
                            <div class="role-header">
                                <i class="fas fa-crown fa-2x"></i>
                                <h3>Super Admin</h3>
                            </div>
                            <div class="role-permissions">
                                <h4>Permissions:</h4>
                                <ul>
                                    <li>All Admin permissions</li>
                                    <li>Manage super admins</li>
                                    <li>System maintenance</li>
                                    <li>Full system access</li>
                                </ul>
                            </div>
                            <div class="role-stats">
                                <?php
                                $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'super_admin'");
                                $superAdminCount = $stmt->fetch()['count'];
                                ?>
                                <span class="role-count"><?php echo $superAdminCount; ?> super admins</span>
                            </div>
                        </div>
                    </div>

                    <div class="role-actions">
                        <h3>Bulk Role Actions</h3>
                        <form class="ajax-form" action="ajax/bulk-role-actions.php" method="POST">
                            <div class="bulk-form">
                                <div class="form-group">
                                    <label class="form-label">Select Users:</label>
                                    <select name="user_ids[]" class="form-control" multiple size="6">
                                        <?php
                                        $stmt = $pdo->query("SELECT id, first_name, last_name, username, role FROM users ORDER BY first_name, last_name");
                                        $allUsers = $stmt->fetchAll();
                                        foreach ($allUsers as $user):
                                        ?>
                                            <option value="<?php echo $user['id']; ?>">
                                                <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name'] . ' (' . $user['username'] . ') - ' . ucfirst($user['role'])); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="text-muted">Hold Ctrl/Cmd to select multiple users</small>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">New Role:</label>
                                    <select name="new_role" class="form-control" required>
                                        <option value="">Select Role</option>
                                        <option value="user">User</option>
                                        <option value="editor">Editor</option>
                                        <option value="admin">Admin</option>
                                        <?php if (isSuperAdmin()): ?>
                                            <option value="super_admin">Super Admin</option>
                                        <?php endif; ?>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-primary">Update Roles</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <?php
        break;

    case 'activity':
        // User activity log
        $stmt = $pdo->query("
            SELECT u.first_name, u.last_name, u.username, u.last_login, u.created_at,
                   COUNT(DISTINCT p.id) as post_count,
                   COUNT(DISTINCT c.id) as comment_count
            FROM users u
            LEFT JOIN posts p ON u.id = p.author_id
            LEFT JOIN comments c ON u.id = c.user_id
            GROUP BY u.id, u.first_name, u.last_name, u.username, u.last_login, u.created_at
            ORDER BY u.last_login DESC
        ");
        $userActivity = $stmt->fetchAll();
        ?>
        <div class="users-activity">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">User Activity</h2>
                </div>
                <div class="card-body">
                    <div class="activity-stats">
                        <?php
                        $stmt = $pdo->query("
                            SELECT 
                                COUNT(*) as total_users,
                                SUM(CASE WHEN last_login >= DATE_SUB(NOW(), INTERVAL 1 DAY) THEN 1 ELSE 0 END) as active_today,
                                SUM(CASE WHEN last_login >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as active_week,
                                SUM(CASE WHEN last_login >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as active_month
                            FROM users
                        ");
                        $activityStats = $stmt->fetch();
                        ?>
                        <div class="stats-grid">
                            <div class="stat-card">
                                <div class="stat-number"><?php echo $activityStats['total_users']; ?></div>
                                <div class="stat-label">Total Users</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-number active"><?php echo $activityStats['active_today']; ?></div>
                                <div class="stat-label">Active Today</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-number"><?php echo $activityStats['active_week']; ?></div>
                                <div class="stat-label">Active This Week</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-number"><?php echo $activityStats['active_month']; ?></div>
                                <div class="stat-label">Active This Month</div>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Username</th>
                                    <th>Posts</th>
                                    <th>Comments</th>
                                    <th>Last Login</th>
                                    <th>Member Since</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($userActivity as $user): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($user['username']); ?></td>
                                        <td><?php echo $user['post_count']; ?></td>
                                        <td><?php echo $user['comment_count']; ?></td>
                                        <td>
                                            <?php 
                                            if ($user['last_login']): 
                                                echo date('M j, Y g:i A', strtotime($user['last_login']));
                                            else:
                                                echo '<span class="text-muted">Never</span>';
                                            endif;
                                            ?>
                                        </td>
                                        <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <?php
        break;

    default:
        echo '<div class="alert alert-error">Page not found.</div>';
}
?>

<style>
.user-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f8f9fa;
}

.user-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.user-avatar i {
    color: #666;
}

.badge {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: bold;
    text-transform: uppercase;
    margin-left: 8px;
}

.badge-info {
    background: #d1ecf1;
    color: #0c5460;
}

.role-badge {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: bold;
    text-transform: uppercase;
}

.role-user { background: #e2e3e5; color: #383d41; }
.role-editor { background: #d4edda; color: #155724; }
.role-admin { background: #cce7ff; color: #004085; }
.role-super_admin { background: #fff3cd; color: #856404; }

.status-badge {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: bold;
    text-transform: uppercase;
}

.status-active { background: #d4edda; color: #155724; }
.status-inactive { background: #e2e3e5; color: #383d41; }
.status-suspended { background: #f8d7da; color: #721c24; }

.form-row {
    display: flex;
    gap: 20px;
    margin-bottom: 20px;
}

.form-row .form-group {
    flex: 1;
    margin-bottom: 0;
}

.form-actions {
    display: flex;
    gap: 15px;
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid #eee;
}

.btn-outline {
    background: transparent;
    color: #6c757d;
    border: 1px solid #6c757d;
}

.btn-outline:hover {
    background: #6c757d;
    color: white;
}

.text-muted {
    color: #6c757d;
    font-size: 0.875em;
}

/* Profile Avatar Styles */
.profile-avatar {
    display: flex;
    align-items: center;
    gap: 20px;
    margin-bottom: 30px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 8px;
    border: 1px solid #ddd;
}

.avatar-display {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #fff;
    border: 3px solid #ddd;
}

.avatar-display img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.avatar-display i {
    color: #999;
}

.avatar-upload {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.current-avatar img {
    border: 2px solid #ddd;
}

/* Password Strength Indicator */
.password-strength {
    margin-top: 5px;
    height: 4px;
    background: #e9ecef;
    border-radius: 2px;
    overflow: hidden;
    transition: all 0.3s ease;
}

.password-strength.weak { background: #dc3545; }
.password-strength.medium { background: #ffc107; }
.password-strength.strong { background: #28a745; }

.password-match {
    margin-top: 5px;
    font-size: 12px;
}

.password-match.match { color: #28a745; }
.password-match.no-match { color: #dc3545; }

.password-requirements {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 6px;
    border: 1px solid #ddd;
    margin-bottom: 20px;
}

.password-requirements h4 {
    margin: 0 0 10px 0;
    color: #1d2327;
    font-size: 14px;
}

.password-requirements ul {
    margin: 0;
    padding-left: 20px;
}

.password-requirements li {
    font-size: 13px;
    color: #666;
    margin-bottom: 2px;
}

/* Roles Grid */
.roles-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 40px;
}

.role-item {
    background: #f8f9fa;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 20px;
    text-align: center;
}

.role-header {
    margin-bottom: 20px;
}

.role-header i {
    color: #0073aa;
    margin-bottom: 10px;
}

.role-header h3 {
    margin: 0;
    color: #1d2327;
    font-size: 18px;
}

.role-permissions {
    text-align: left;
    margin-bottom: 20px;
}

.role-permissions h4 {
    margin: 0 0 10px 0;
    color: #1d2327;
    font-size: 14px;
}

.role-permissions ul {
    margin: 0;
    padding-left: 20px;
}

.role-permissions li {
    font-size: 13px;
    color: #666;
    margin-bottom: 4px;
}

.role-stats {
    text-align: center;
    padding-top: 15px;
    border-top: 1px solid #ddd;
}

.role-count {
    font-weight: bold;
    color: #0073aa;
}

/* Bulk Role Actions */
.role-actions {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
    border: 1px solid #ddd;
}

.role-actions h3 {
    margin: 0 0 20px 0;
    color: #1d2327;
}

.bulk-form {
    display: flex;
    gap: 20px;
    align-items: end;
}

.bulk-form .form-group {
    flex: 1;
    margin-bottom: 0;
}

/* Activity Stats */
.activity-stats {
    margin-bottom: 30px;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 20px;
    margin-bottom: 20px;
}

.stat-card {
    text-align: center;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 8px;
    border: 1px solid #ddd;
}

.stat-card .stat-number {
    font-size: 36px;
    font-weight: bold;
    color: #0073aa;
    margin-bottom: 8px;
    display: block;
}

.stat-card .stat-number.active {
    color: #28a745;
}

.stat-card .stat-label {
    font-size: 14px;
    color: #666;
    text-transform: uppercase;
}

/* Table Responsiveness */
.table-responsive {
    overflow-x: auto;
}

.table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 0;
}

.table th,
.table td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #ddd;
    vertical-align: middle;
}

.table th {
    font-weight: 600;
    background: #f8f9fa;
    color: #1d2327;
}

/* Responsive Design */
@media (max-width: 768px) {
    .form-row {
        flex-direction: column;
        gap: 0;
    }
    
    .form-row .form-group {
        margin-bottom: 20px;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .profile-avatar {
        flex-direction: column;
        text-align: center;
    }
    
    .avatar-display {
        width: 100px;
        height: 100px;
    }
    
    .roles-grid {
        grid-template-columns: 1fr;
    }
    
    .bulk-form {
        flex-direction: column;
        align-items: stretch;
    }
    
    .bulk-form .form-group {
        margin-bottom: 15px;
    }
    
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .table-responsive {
        font-size: 14px;
    }
}

/* Loading States */
.form.loading {
    opacity: 0.6;
    pointer-events: none;
    position: relative;
}

.form.loading::after {
    content: 'Loading...';
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    background: rgba(255, 255, 255, 0.9);
    padding: 20px;
    border-radius: 4px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

/* Alert Styles */
.alert {
    padding: 15px;
    border: 1px solid transparent;
    border-radius: 4px;
    margin-bottom: 20px;
}

.alert-error {
    color: #721c24;
    background-color: #f8d7da;
    border-color: #f5c6cb;
}

.alert-success {
    color: #155724;
    background-color: #d4edda;
    border-color: #c3e6cb;
}

.alert-info {
    color: #0c5460;
    background-color: #d1ecf1;
    border-color: #bee5eb;
}

.alert-warning {
    color: #856404;
    background-color: #fff3cd;
    border-color: #ffeaa7;
}

/* Button Styles */
.btn {
    display: inline-block;
    padding: 8px 16px;
    font-size: 14px;
    font-weight: 500;
    text-align: center;
    text-decoration: none;
    border: 1px solid transparent;
    border-radius: 4px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-primary {
    background: #0073aa;
    color: white;
    border-color: #0073aa;
}

.btn-primary:hover {
    background: #005a87;
    border-color: #005a87;
}

.btn-secondary {
    background: #6c757d;
    color: white;
    border-color: #6c757d;
}

.btn-secondary:hover {
    background: #5a6268;
    border-color: #5a6268;
}

.btn-danger {
    background: #dc3545;
    color: white;
    border-color: #dc3545;
}

.btn-danger:hover {
    background: #c82333;
    border-color: #c82333;
}

.btn-sm {
    padding: 4px 12px;
    font-size: 12px;
}

/* Card Styles */
.card {
    background: white;
    border: 1px solid #ddd;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    margin-bottom: 20px;
}

.card-header {
    padding: 20px;
    border-bottom: 1px solid #ddd;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.card-title {
    margin: 0;
    font-size: 24px;
    color: #1d2327;
}

.card-body {
    padding: 20px;
}

/* Form Styles */
.form-group {
    margin-bottom: 20px;
}

.form-label {
    display: block;
    margin-bottom: 5px;
    font-weight: 600;
    color: #1d2327;
}

.form-control {
    width: 100%;
    padding: 10px 15px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
    transition: border-color 0.3s ease;
}

.form-control:focus {
    outline: none;
    border-color: #0073aa;
    box-shadow: 0 0 0 2px rgba(0, 115, 170, 0.1);
}

.form-control:invalid {
    border-color: #dc3545;
}

textarea.form-control {
    resize: vertical;
    min-height: 100px;
}

select.form-control {
    cursor: pointer;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Avatar preview functionality
    const avatarInput = document.getElementById('avatar-input');
    if (avatarInput) {
        avatarInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('avatar-preview');
                    const placeholder = document.getElementById('avatar-placeholder');
                    
                    if (preview) {
                        preview.src = e.target.result;
                    } else {
                        // Create new image element
                        const img = document.createElement('img');
                        img.id = 'avatar-preview';
                        img.src = e.target.result;
                        img.alt = 'Profile Picture';
                        
                        const avatarDisplay = document.querySelector('.avatar-display');
                        if (placeholder) placeholder.remove();
                        avatarDisplay.appendChild(img);
                    }
                };
                reader.readAsDataURL(file);
            }
        });
    }
    
    // Password strength checker
    const newPasswordInput = document.getElementById('new-password');
    const confirmPasswordInput = document.getElementById('confirm-password');
    const strengthIndicator = document.getElementById('password-strength');
    const matchIndicator = document.getElementById('password-match');
    
    if (newPasswordInput && strengthIndicator) {
        newPasswordInput.addEventListener('input', function() {
            const password = this.value;
            const strength = checkPasswordStrength(password);
            
            strengthIndicator.className = `password-strength ${strength.level}`;
            strengthIndicator.style.width = strength.percent + '%';
        });
    }
    
    if (confirmPasswordInput && matchIndicator) {
        confirmPasswordInput.addEventListener('input', function() {
            const password = newPasswordInput.value;
            const confirm = this.value;
            
            if (confirm === '') {
                matchIndicator.textContent = '';
                matchIndicator.className = 'password-match';
            } else if (password === confirm) {
                matchIndicator.textContent = '✓ Passwords match';
                matchIndicator.className = 'password-match match';
            } else {
                matchIndicator.textContent = '✗ Passwords do not match';
                matchIndicator.className = 'password-match no-match';
            }
        });
    }
    
    // Username validation
    const usernameInputs = document.querySelectorAll('input[name="username"]');
    usernameInputs.forEach(input => {
        input.addEventListener('input', function() {
            let value = this.value;
            // Remove invalid characters
            value = value.replace(/[^a-zA-Z0-9_]/g, '');
            // Limit length
            value = value.substring(0, 50);
            this.value = value;
        });
    });
    
    // Form validation
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!validateForm(this)) {
                e.preventDefault();
                return false;
            }
        });
    });
    
    // Delete confirmation
    const deleteButtons = document.querySelectorAll('.delete-btn');
    deleteButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const userName = this.getAttribute('data-name');
            const userId = this.getAttribute('data-id');
            
            if (confirm(`Are you sure you want to delete ${userName}? This action cannot be undone.`)) {
                deleteUser(userId);
            }
        });
    });
    
    // AJAX form submission
    const ajaxForms = document.querySelectorAll('.ajax-form');
    ajaxForms.forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            submitAjaxForm(this);
        });
    });
});

// Password strength checker function
function checkPasswordStrength(password) {
    let score = 0;
    let level = 'weak';
    
    if (password.length >= 6) score += 1;
    if (password.length >= 10) score += 1;
    if (/[a-z]/.test(password)) score += 1;
    if (/[A-Z]/.test(password)) score += 1;
    if (/[0-9]/.test(password)) score += 1;
    if (/[^A-Za-z0-9]/.test(password)) score += 1;
    
    if (score < 3) {
        level = 'weak';
    } else if (score < 5) {
        level = 'medium';
    } else {
        level = 'strong';
    }
    
    return {
        level: level,
        percent: Math.min(100, (score / 6) * 100)
    };
}

// Form validation function
function validateForm(form) {
    let isValid = true;
    
    // Check required fields
    const requiredFields = form.querySelectorAll('[required]');
    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            showFieldError(field, 'This field is required');
            isValid = false;
        } else {
            clearFieldError(field);
        }
    });
    
    // Email validation
    const emailFields = form.querySelectorAll('input[type="email"]');
    emailFields.forEach(field => {
        if (field.value && !isValidEmail(field.value)) {
            showFieldError(field, 'Please enter a valid email address');
            isValid = false;
        }
    });
    
    // Password confirmation
    const passwordField = form.querySelector('input[name="password"]');
    const confirmField = form.querySelector('input[name="confirm_password"]');
    
    if (passwordField && confirmField && passwordField.value && confirmField.value) {
        if (passwordField.value !== confirmField.value) {
            showFieldError(confirmField, 'Passwords do not match');
            isValid = false;
        }
    }
    
    // Username validation
    const usernameField = form.querySelector('input[name="username"]');
    if (usernameField && usernameField.value) {
        if (!/^[a-zA-Z0-9_]+$/.test(usernameField.value)) {
            showFieldError(usernameField, 'Username can only contain letters, numbers, and underscores');
            isValid = false;
        }
    }
    
    return isValid;
}

// Email validation helper
function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

// Show field error
function showFieldError(field, message) {
    clearFieldError(field);
    
    field.style.borderColor = '#dc3545';
    
    const errorDiv = document.createElement('div');
    errorDiv.className = 'field-error';
    errorDiv.style.color = '#dc3545';
    errorDiv.style.fontSize = '12px';
    errorDiv.style.marginTop = '5px';
    errorDiv.textContent = message;
    
    field.parentNode.appendChild(errorDiv);
}

// Clear field error
function clearFieldError(field) {
    field.style.borderColor = '';
    
    const existingError = field.parentNode.querySelector('.field-error');
    if (existingError) {
        existingError.remove();
    }
}

// Remove avatar function
function removeAvatar() {
    const preview = document.getElementById('avatar-preview');
    const placeholder = document.getElementById('avatar-placeholder');
    const avatarDisplay = document.querySelector('.avatar-display');
    const avatarInput = document.getElementById('avatar-input');
    
    if (preview) {
        preview.remove();
    }
    
    if (!placeholder) {
        const icon = document.createElement('i');
        icon.id = 'avatar-placeholder';
        icon.className = 'fas fa-user-circle fa-5x';
        avatarDisplay.appendChild(icon);
    }
    
    if (avatarInput) {
        avatarInput.value = '';
    }
    
    // Add hidden input to indicate avatar removal
    let removeInput = document.querySelector('input[name="remove_avatar"]');
    if (!removeInput) {
        removeInput = document.createElement('input');
        removeInput.type = 'hidden';
        removeInput.name = 'remove_avatar';
        removeInput.value = '1';
        avatarInput.parentNode.appendChild(removeInput);
    }
}

// Delete user function
function deleteUser(userId) {
    fetch('ajax/delete-user.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'id=' + encodeURIComponent(userId)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('User deleted successfully', 'success');
            // Remove the row from the table
            const row = document.querySelector(`a[data-id="${userId}"]`).closest('tr');
            if (row) row.remove();
        } else {
            showAlert(data.message || 'Error deleting user', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('Error deleting user', 'error');
    });
}

// AJAX form submission
function submitAjaxForm(form) {
    const formData = new FormData(form);
    const submitButton = form.querySelector('button[type="submit"]');
    const originalText = submitButton.textContent;
    
    // Show loading state
    submitButton.disabled = true;
    submitButton.textContent = 'Processing...';
    form.classList.add('loading');
    
    fetch(form.action, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert(data.message || 'Operation completed successfully', 'success');
            
            // Redirect if specified
            if (data.redirect) {
                setTimeout(() => {
                    window.location.href = data.redirect;
                }, 1500);
            }
        } else {
            showAlert(data.message || 'An error occurred', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('Network error occurred', 'error');
    })
    .finally(() => {
        // Reset loading state
        submitButton.disabled = false;
        submitButton.textContent = originalText;
        form.classList.remove('loading');
    });
}

// Show alert message
function showAlert(message, type = 'info') {
    // Remove existing alerts
    const existingAlerts = document.querySelectorAll('.dynamic-alert');
    existingAlerts.forEach(alert => alert.remove());
    
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} dynamic-alert`;
    alertDiv.textContent = message;
    
    // Insert at the top of the main content
    const content = document.querySelector('.card-body') || document.body;
    content.insertBefore(alertDiv, content.firstChild);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        alertDiv.remove();
    }, 5000);
}
</script>