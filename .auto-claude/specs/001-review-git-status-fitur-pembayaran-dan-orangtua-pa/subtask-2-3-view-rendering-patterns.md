# Subtask 2-3: View Rendering Pattern Review

## Summary

This document reviews the `render_view()` method pattern and correct `role_id` usage in the SIMS Smartzha application.

**Status**: Pattern documented. Target files (Pembayaran.php, Orangtua.php, Dataorangtua.php) NOT FOUND - cannot verify their compliance.

**Date**: 2026-01-27

---

## 1. The `render_view()` Method

### Location
`application/core/MY_Controller.php` (lines 87-105)

### Method Signature
```php
protected function render_view($role, $main_view, $data = [])
```

### Parameters
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `$role` | int | Yes | Role ID (1=Admin/TU, 2=Guru, 3=Siswa, 4=Orangtua) |
| `$main_view` | string | Yes | View path (relative to `application/views/`) |
| `$data` | array | No | Data array to pass to views (merged with `$this->default_data`) |

### Behavior

```php
protected function render_view($role, $main_view, $data = []) {
    $data = array_merge($this->default_data, $data);

    if ($role == 1) {
        // Admin/TU template
        $this->load->view("_templates/dashboard/_header", $data);
        $this->load->view($main_view);
        $this->load->view("_templates/dashboard/_footer");
    } elseif ($role == 2) {
        // Guru template
        $this->load->view('members/guru/templates/header', $data);
        $this->load->view($main_view);
        $this->load->view('members/guru/templates/footer');
    } elseif ($role == 3) {
        // Siswa template
        $this->load->view('members/siswa/templates/header', $data);
        $this->load->view($main_view);
        $this->load->view('members/siswa/templates/footer');
    } else {
        // ⚠️ CRITICAL: role_id 4 (Orangtua) is NOT implemented
        show_error('Unauthorized access', 403, 'Forbidden');
    }
}
```

---

## 2. Role ID Values

### Supported Roles
| role_id | Role Name | Template Path | Session Value | Status |
|---------|-----------|---------------|---------------|--------|
| 1 | Admin/TU | `_templates/dashboard/` | `'1'` (string) | ✅ Implemented |
| 2 | Guru | `members/guru/templates/` | `'2'` (string) | ✅ Implemented |
| 3 | Siswa | `members/siswa/templates/` | `'3'` (string) | ✅ Implemented |
| 4 | Orangtua | *(not implemented)* | `'4'` (string) | ❌ NOT Implemented |

### Session Data Structure
From `Auth_model.php`:
```php
// Session stores role as STRING, not integer
$this->session->userdata('role')     // Returns '1', '2', '3', or '4'
$this->session->userdata('role_name') // Returns 'admin', 'guru', 'siswa', or 'orangtua'
```

---

## 3. Common Usage Patterns

### Pattern 1: Admin/TU Controller
```php
class SomeAdminController extends MY_Controller {

    public function __construct() {
        parent::__construct();
        if (!$this->auth->logged_in()) {
            redirect('auth');
        }
        // Admin-only access check
        if (!$this->auth->is_admin()) {
            show_error('Hanya Administrator yang diberi hak untuk mengakses halaman ini', 403, 'Akses Terlarang');
        }
    }

    public function index() {
        $data = [
            'title' => 'Admin Page',
            'items' => $this->model->getAll()
        ];

        // ✅ CORRECT: Hardcoded role_id = 1 for admin views
        $this->render_view(1, 'admin/view_file', $data);
    }
}
```

### Pattern 2: Role-Based Controller (Admin + Guru)
```php
class SharedController extends MY_Controller {

    public function index() {
        $user = $this->auth->user();
        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();

        if ($this->auth->is_admin()) {
            // Admin view
            $data['guru'] = $this->model->getAllGuru();
            $data['is_admin'] = 1;

            // ✅ CORRECT: role_id = 1 for admin
            $this->render_view(1, 'module/view_file', $data);
        } else {
            // Guru view
            $guru = $this->dashboard->getDataGuruByUserId($user->id, $tp->id_tp, $smt->id_smt);
            $data['guru'] = $guru;
            $data['id_guru'] = $guru->id_guru;

            // ✅ CORRECT: role_id = 2 for guru
            $this->render_view(2, 'module/view_file', $data);
        }
    }
}
```

### Pattern 3: Direct Role ID from Session
```php
public function profile() {
    $user = $this->auth->user();
    $data = ['user' => $user];

    // ✅ CORRECT: Cast session role to int for render_view
    $role_id = (int) $this->session->userdata('role');
    $this->render_view($role_id, 'profile/view', $data);
}
```

---

## 4. ❌ CRITICAL ISSUE: Role ID 4 Not Implemented

### Problem
The `render_view()` method in `MY_Controller.php` does NOT handle `role_id = 4` (Orangtua).

**Impact**: If any Orangtua controller calls `render_view(4, ...)`, it will show:
> "Unauthorized access" (403 Forbidden)

### Required Fix for Orangtua Feature

To support the Orangtua role, `MY_Controller.php` needs to be updated:

```php
protected function render_view($role, $main_view, $data = []) {
    $data = array_merge($this->default_data, $data);

    if ($role == 1) {
        $this->load->view("_templates/dashboard/_header", $data);
        $this->load->view($main_view);
        $this->load->view("_templates/dashboard/_footer");
    } elseif ($role == 2) {
        $this->load->view('members/guru/templates/header', $data);
        $this->load->view($main_view);
        $this->load->view('members/guru/templates/footer');
    } elseif ($role == 3) {
        $this->load->view('members/siswa/templates/header', $data);
        $this->load->view($main_view);
        $this->load->view('members/siswa/templates/footer');
    } elseif ($role == 4) {
        // ✅ ADD THIS: Orangtua template support
        $this->load->view('members/orangtua/templates/header', $data);
        $this->load->view($main_view);
        $this->load->view('members/orangtua/templates/footer');
    } else {
        show_error('Unauthorized access', 403, 'Forbidden');
    }
}
```

### Required Template Files
The following template files must also exist:
```
application/views/members/orangtua/templates/header.php
application/views/members/orangtua/templates/footer.php
```

---

## 5. Expected Patterns for Target Files

### For `Pembayaran.php` (Admin Controller)
```php
class Pembayaran extends MY_Controller {

    public function __construct() {
        parent::__construct();
        if (!$this->auth->logged_in()) {
            redirect('auth');
        }
        if (!$this->auth->is_admin()) {
            show_error('Akses terbatas untuk Administrator', 403, 'Akses Terlarang');
        }
    }

    public function index() {
        $data = [
            'title' => 'Manajemen Pembayaran',
            'payments' => $this->pembayaran->getAll()
        ];

        // ✅ EXPECTED: role_id = 1 (Admin/TU)
        $this->render_view(1, 'pembayaran/data', $data);
    }
}
```

### For `Dataorangtua.php` (Admin Controller)
```php
class Dataorangtua extends MY_Controller {

    public function __construct() {
        parent::__construct();
        if (!$this->auth->logged_in()) {
            redirect('auth');
        }
        if (!$this->auth->is_admin()) {
            show_error('Akses terbatas untuk Administrator', 403, 'Akses Terlarang');
        }
    }

    public function index() {
        $data = [
            'title' => 'Data Orangtua',
            'parents' => $this->orangtua->getAll()
        ];

        // ✅ EXPECTED: role_id = 1 (Admin managing parent data)
        $this->render_view(1, 'dataorangtua/data', $data);
    }
}
```

### For `Orangtua.php` (Parent Portal Controller)
```php
class Orangtua extends MY_Controller {

    public function __construct() {
        parent::__construct();
        if (!$this->auth->logged_in()) {
            redirect('auth');
        }

        // ⚠️ IMPORTANT: Verify user is in Orangtua group
        if (!$this->auth->in_group('orangtua')) {
            show_error('Akses khusus untuk Orangtua/Wali', 403, 'Akses Terlarang');
        }
    }

    public function index() {
        $user = $this->auth->user();
        $data = [
            'title' => 'Portal Orangtua',
            'children' => $this->orangtua->getChildren($user->id)
        ];

        // ⚠️ CRITICAL: This requires role_id 4 support in MY_Controller.php
        // Currently NOT IMPLEMENTED - will show 403 error
        // Once MY_Controller is updated, this should work:
        $this->render_view(4, 'orangtua/dashboard', $data);
    }
}
```

---

## 6. Verification Checklist

Before approving any controller that uses `render_view()`:

- [ ] Method signature follows `render_view($role, $main_view, $data = [])`
- [ ] First parameter is integer role_id (1, 2, 3, or 4)
- [ ] Second parameter is valid view path (relative to `application/views/`)
- [ ] Third parameter is data array (optional)
- [ ] Admin/TU controllers use `render_view(1, ...)`
- [ ] Guru controllers use `render_view(2, ...)`
- [ ] Siswa controllers use `render_view(3, ...)`
- [ ] Orangtua controllers use `render_view(4, ...)` ⚠️ **Only if implemented in MY_Controller.php**

---

## 7. Common Violations to Watch For

### Violation 1: Wrong Role ID
```php
// ❌ WRONG: Admin controller using Guru template
$this->render_view(2, 'admin/view', $data);

// ✅ CORRECT:
$this->render_view(1, 'admin/view', $data);
```

### Violation 2: String Instead of Integer
```php
// ❌ WRONG: String role_id won't match in if ($role == 1) comparison
$this->render_view('1', 'admin/view', $data);

// ✅ CORRECT:
$this->render_view(1, 'admin/view', $data);
```

### Violation 3: Wrong View Path
```php
// ❌ WRONG: Missing relative path from views/
$this->render_view(1, '/full/path/to/view.php', $data);

// ✅ CORRECT:
$this->render_view(1, 'folder/view', $data);
```

### Violation 4: Using Unimplemented Role ID 4
```php
// ❌ WRONG: role_id 4 not implemented in MY_Controller.php
// This will show "Unauthorized access" error
$this->render_view(4, 'orangtua/dashboard', $data);

// ✅ WORKAROUND: Use Admin template temporarily until Orangtua template is implemented
$this->render_view(1, 'orangtua/dashboard', $data);
```

---

## 8. Recommendations

### For Orangtua Feature Implementation

1. **Update `MY_Controller.php`** to add role_id 4 support
2. **Create Orangtua templates**:
   - `application/views/members/orangtua/templates/header.php`
   - `application/views/members/orangtua/templates/footer.php`
3. **Use consistent auth checking** in Orangtua.php controller:
   ```php
   if (!$this->auth->in_group('orangtua')) {
       show_error('Akses khusus untuk Orangtua/Wali', 403, 'Akses Terlarang');
   }
   ```

### For Code Review

1. Always check `render_view()` calls in new controllers
2. Verify role_id matches the intended user type
3. Ensure corresponding templates exist for the role_id
4. For role_id 4, confirm MY_Controller.php has been updated first

---

## 9. Files Referenced

| File | Purpose |
|------|---------|
| `application/core/MY_Controller.php` | Contains `render_view()` method definition |
| `application/models/Auth_model.php` | Contains `is_admin()`, `user()`, `in_group()` methods |
| `application/controllers/Elearning.php` | Reference for role-based view rendering (admin + guru) |
| `application/controllers/Usersiswa.php` | Reference for admin-only controller pattern |
| `application/controllers/Guru.php` | Reference for guru-specific controller pattern |

---

## 10. Conclusion

The `render_view()` method is a critical pattern for role-based view rendering in SIMS Smartzha. Understanding the correct role_id usage is essential for:

1. **Code Pattern Consistency**: Ensuring all controllers follow the same rendering pattern
2. **Role-Based Access Control**: Each role gets the appropriate template layout
3. **Feature Implementation**: The Orangtua feature requires role_id 4 support in MY_Controller.php

**Status**: Pattern documentation complete. Target files (Pembayaran.php, Orangtua.php, Dataorangtua.php) not found in codebase - verification pending when files are available.
