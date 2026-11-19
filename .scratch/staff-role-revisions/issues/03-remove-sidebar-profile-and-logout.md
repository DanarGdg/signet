# 03: Remove Redundant Profile and Logout Footer from Staff Sidebar

**What to build:**
Streamline the Staff TU sidebar layout by removing the redundant bottom user profile component and logout button, leaving user identity and account logout unified exclusively within the topbar profile dropdown menu.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] The sidebar footer containing the user profile avatar, name, role, academic unit, and logout button is removed from `app/Views/components/sidebar-staff.php`.
- [x] The sidebar navigation list ends cleanly above the bottom of the viewport with proper spacing.
- [x] The topbar user profile dropdown remains fully functional for viewing profile details and logging out with valid CSRF protection.
