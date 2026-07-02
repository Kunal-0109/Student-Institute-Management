<?php
/**
 * sidebar.php — Role-aware sidebar navigation.
 * Expects $activePage (string key) to be set by the including page so the
 * correct nav item gets the .active class.
 */
$role = Auth::role();
$activePage = $activePage ?? '';

/**
 * Each nav definition: [key, icon, label, href]
 * Grouped by role. Shared items appear for multiple roles.
 */
$adminNav = [
    ['dashboard', '📊', 'Dashboard', '/modules/admin/dashboard.php'],
    ['students', '🎓', 'Students', '/modules/admin/students.php'],
    ['teachers', '👨‍🏫', 'Teachers', '/modules/admin/teachers.php'],
    ['courses', '📘', 'Courses', '/modules/admin/courses.php'],
    ['classes', '🏫', 'Classes', '/modules/admin/classes.php'],
    ['attendance', '🗓️', 'Attendance', '/modules/admin/attendance.php'],
    ['marks', '📝', 'Marks', '/modules/admin/marks.php'],
    ['fees', '💰', 'Fees', '/modules/admin/fees.php'],
    ['timetable', '⏰', 'Timetable', '/modules/admin/timetable.php'],
    ['notices', '📢', 'Notices', '/modules/admin/notices.php'],
    ['events', '🎉', 'Events', '/modules/admin/events.php'],
    ['reports', '📈', 'Reports', '/modules/admin/reports.php'],
    ['settings', '⚙️', 'Settings', '/modules/admin/settings.php'],
];

$teacherNav = [
    ['dashboard', '📊', 'Dashboard', '/modules/teacher/dashboard.php'],
    ['my_classes', '🏫', 'My Classes', '/modules/teacher/classes.php'],
    ['attendance', '🗓️', 'Attendance', '/modules/teacher/attendance.php'],
    ['marks', '📝', 'Marks Entry', '/modules/teacher/marks.php'],
    ['timetable', '⏰', 'Timetable', '/modules/teacher/timetable.php'],
    ['notices', '📢', 'Notices', '/modules/teacher/notices.php'],
    ['events', '🎉', 'Events', '/modules/teacher/events.php'],
];

$studentNav = [
    ['dashboard', '📊', 'Dashboard', '/modules/student/dashboard.php'],
    ['attendance', '🗓️', 'My Attendance', '/modules/student/attendance.php'],
    ['marks', '📝', 'My Marks', '/modules/student/marks.php'],
    ['fees', '💰', 'My Fees', '/modules/student/fees.php'],
    ['timetable', '⏰', 'Timetable', '/modules/student/timetable.php'],
    ['notices', '📢', 'Notices', '/modules/student/notices.php'],
    ['events', '🎉', 'Events', '/modules/student/events.php'],
];

$navItems = match ($role) {
    'admin' => $adminNav,
    'teacher' => $teacherNav,
    'student' => $studentNav,
    default => [],
};

$profileHref = "/modules/shared/profile.php";
?>
<aside class="sidebar" id="appSidebar">
  <div class="sidebar-brand">
    <span class="logo-badge">🎓</span>
    <span><?= Validator::escape(APP_NAME) ?></span>
  </div>

  <div class="sidebar-section-label">Main Menu</div>
  <ul class="sidebar-nav">
    <?php foreach ($navItems as [$key, $icon, $label, $href]): ?>
      <li>
        <a href="<?= BASE_URL . $href ?>" class="<?= $activePage === $key ? 'active' : '' ?>">
          <span class="icon"><?= $icon ?></span>
          <span><?= Validator::escape($label) ?></span>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>

  <div class="sidebar-section-label">Account</div>
  <ul class="sidebar-nav">
    <li>
      <a href="<?= BASE_URL . $profileHref ?>" class="<?= $activePage === 'profile' ? 'active' : '' ?>">
        <span class="icon">👤</span><span>My Profile</span>
      </a>
    </li>
    <li>
      <a href="<?= BASE_URL ?>/modules/auth/logout.php" id="sidebarLogout">
        <span class="icon">🚪</span><span>Logout</span>
      </a>
    </li>
  </ul>
</aside>
