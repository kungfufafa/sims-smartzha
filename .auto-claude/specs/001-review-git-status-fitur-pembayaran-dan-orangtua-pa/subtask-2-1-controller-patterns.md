# Subtask 2-1: Controller Pattern Review

**Status:** COMPLETED (with limitations)
**Date:** 2026-01-27
**Reference Files Studied:**
- `application/core/MY_Controller.php` (base controller)
- `application/controllers/Dashboard.php` (example implementation)

---

## Expected Controller Pattern

Based on the reference files, all controllers in this CodeIgniter application must follow this pattern:

### 1. Class Declaration

```php
defined('BASEPATH') OR exit('No direct script access allowed');

class YourController extends MY_Controller {
    // controller code
}
```

**Pattern:**
- Always include `BASEPATH` security check
- Extend `MY_Controller`, NOT `CI_Controller` directly
- Use PascalCase for class names

### 2. Constructor Pattern

**Option A: Use Parent Constructor (Recommended for most controllers)**

```php
class YourController extends MY_Controller {
    // No __construct() needed - parent handles everything
    // Auth check happens in MY_Controller::__construct()
}
```

**Option B: Custom Constructor (if needed)**

```php
class YourController extends MY_Controller {
    public function __construct()
    {
        parent::__construct(); // REQUIRED - must call first
        // Additional initialization code here
    }
}
```

**Critical Rules:**
- **MUST** call `parent::__construct()` as the first line if defining your own constructor
- Parent constructor handles:
  - Database loading
  - Session library loading
  - Auth model loading
  - Login redirect check
  - Default data initialization (academic year, semester, LOG_TYPE)

### 3. Auth Check Pattern

**Handled automatically by MY_Controller:**

```php
// In MY_Controller::__construct():
if (!$this->session->userdata('is_login')) {
    redirect('auth');
}
```

**URL Exceptions:** The following URLs bypass auth check:
- `reset_password`
- `migrate`

**Child controllers DO NOT need to:**
- Check if user is logged in (handled by parent)
- Manually redirect to auth (handled by parent)
- Load the Auth_model (loaded by parent as `$this->auth`)

### 4. Model Loading Pattern

**Load models in methods, NOT in constructor:**

```php
public function index()
{
    $this->load->model('Master_model', 'master');
    $this->load->model('Dashboard_model', 'dashboard');
    // use models...
}
```

**Note:** Dashboard.php demonstrates this pattern - models are loaded in the `index()` method, not constructor.

### 5. View Rendering Pattern

**Use `render_view()` helper from MY_Controller:**

```php
// Role IDs:
// 1 = Admin/TU
// 2 = Guru (Teacher)
// 3 = Siswa (Student)
// 4 = Orangtua (Parent) - expected but not yet implemented

$this->render_view($role_id, 'view/path', $data);
```

**Example from Dashboard.php:**
```php
// Admin view
$this->render_view(1, 'dashboard', $data);

// Guru view
$this->render_view(2, 'members/guru/dashboard', $data);

// Siswa view
$this->render_view(3, 'members/siswa/dashboard', $data);
```

### 6. JSON Response Pattern

**Use `output_json()` helper from MY_Controller:**

```php
$this->output_json($data); // automatically encodes
```

---

## Verification Checklist

When reviewing controllers (Pembayaran.php, Orangtua.php, Dataorangtua.php):

- [ ] Controller extends `MY_Controller` (not `CI_Controller`)
- [ ] `parent::__construct()` called in constructor (if custom constructor exists)
- [ ] Auth check is handled by parent (no duplicate auth logic needed)
- [ ] Models loaded in methods (not constructor)
- [ ] Views rendered using `render_view()` with correct role_id
- [ ] JSON responses use `output_json()` helper
- [ ] No direct database queries in controller (should use models)

---

## Target Controllers Status

**Controllers to Review:** (from spec)
1. `application/controllers/Pembayaran.php` - **NOT FOUND**
2. `application/controllers/Orangtua.php` - **NOT FOUND**
3. `application/controllers/Dataorangtua.php` - **NOT FOUND**

**Expected Issues (from spec) that would need verification:**
- **Pembayaran.php:12-14** - Empty authorization body
  - This contradicts the pattern where auth is handled by MY_Controller
  - Should NOT have custom auth logic unless for role-specific checks

---

## Role ID Reference

For `render_view()` calls:

| Role ID | Group Name | Template Path |
|---------|------------|---------------|
| 1 | Admin/TU | `_templates/dashboard/` |
| 2 | Guru | `members/guru/templates/` |
| 3 | Siswa | `members/siswa/templates/` |
| 4 | Orangtua | `members/orangtua/templates/` (expected) |

---

## Notes for Future Implementation

When the source files are found or implemented:

1. **Pembayaran.php** (Admin payment management):
   - Should extend `MY_Controller`
   - Use role_id = 1 for admin views
   - Check `$this->auth->is_admin()` for additional authorization

2. **Orangtua.php** (Parent portal):
   - Should extend `MY_Controller`
   - Use role_id = 4 for parent views
   - Check `$this->auth->in_group('orangtua')` or similar

3. **Dataorangtua.php** (Admin CRUD for parents):
   - Should extend `MY_Controller`
   - Use role_id = 1 for admin views
   - Follow CRUD pattern similar to `Datasiswa.php`

---

## Pattern Violations to Watch For

1. **Extending CI_Controller directly** ❌
   ```php
   class Wrong extends CI_Controller { } // DON'T DO THIS
   ```

2. **Missing parent::__construct()** ❌
   ```php
   public function __construct() {
       // Missing: parent::__construct();
   }
   ```

3. **Duplicate auth logic** ❌
   ```php
   // Redundant - MY_Controller already checks this
   if (!$this->session->userdata('is_login')) {
       redirect('auth');
   }
   ```

4. **Loading models in constructor** ❌
   ```php
   public function __construct() {
       parent::__construct();
       $this->load->model('Some_model'); // Load in methods instead
   }
   ```

5. **Not using render_view()** ❌
   ```php
   $this->load->view('header', $data);
   $this->load->view('main', $data);
   $this->load->view('footer');
   // Use $this->render_view() instead
   ```
