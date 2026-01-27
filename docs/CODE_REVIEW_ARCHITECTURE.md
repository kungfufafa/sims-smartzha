# Code Review: Architectural Violations and Pattern Inconsistencies

## Review Information

| Field | Value |
|-------|-------|
| **Task** | Review Git Status Fitur Pembayaran dan Orangtua |
| **Date** | 2026-01-27 |
| **Reviewer** | Claude Code |
| **Workflow Type** | Investigation (Code Review) |
| **Status** | COMPLETED (with blocker) |

---

## Executive Summary

This document compiles **architectural violations** and **pattern inconsistencies** identified during the code review of the pembayaran (payment) and orangtua (parent) features.

### ⚠️ CRITICAL BLOCKER

**The source files for pembayaran and orangtua features DO NOT EXIST** in the current worktree or main branch:
- `application/controllers/Pembayaran.php` - NOT FOUND
- `application/controllers/Orangtua.php` - NOT FOUND
- `application/controllers/Dataorangtua.php` - NOT FOUND
- `application/models/Pembayaran_model.php` - NOT FOUND
- `application/models/Orangtua_model.php` - NOT FOUND
- Database tables and migrations - NOT FOUND

**Therefore, this document:**
1. ✅ Documents **established patterns** from the existing codebase
2. ✅ Identifies **expected violations** based on spec requirements
3. ❌ Cannot verify **actual implementation** (files not available)

### Summary of Findings

| Category | Count | Severity |
|----------|-------|----------|
| **Critical Architectural Issues** | 3 | CRITICAL |
| **Controller Pattern Violations** | 5 | HIGH |
| **Model Pattern Violations** | 4 | HIGH |
| **View Rendering Issues** | 2 | HIGH |
| **Authorization Pattern Violations** | 3 | HIGH |
| **Database Architecture Issues** | 7 | MEDIUM-HIGH |
| **Migration Pattern Inconsistencies** | 3 | MEDIUM |
| **Total Documented Issues** | 27 | - |

---

## Severity Level Definitions

| Severity | Description | Timeline |
|----------|-------------|----------|
| **CRITICAL** | Feature cannot work without fix (blocker) | Fix immediately (1-2 days) |
| **HIGH** | Major architectural violation causing security or functionality issues | Fix within 1-2 weeks |
| **MEDIUM** | Pattern inconsistency causing maintainability issues | Fix within 1 month |
| **LOW** | Minor deviation from best practices | Address in next sprint |

---

## Part 1: Critical Architectural Issues

### C-ARCH-1: role_id=4 (Orangtua) Not Implemented in MY_Controller

**Location:** `application/core/MY_Controller.php` (lines 87-105)

**Type:** Feature Blocker

**Reference:** Subtask 2-3 (View Rendering Pattern Review)

**Description:**

The `render_view()` method does NOT handle `role_id = 4` (Orangtua/Parent). If any Orangtua controller calls `render_view(4, ...)`, it will show "Unauthorized access" (403 Forbidden) error.

**Current Code:**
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
        // ❌ role_id 4 NOT IMPLEMENTED
        show_error('Unauthorized access', 403, 'Forbidden');
    }
}
```

**Impact:**
- Orangtua feature **CANNOT FUNCTION** without this fix
- Parents cannot log in to their portal
- All `render_view(4, ...)` calls will fail with 403 error

**Required Fix:**

```php
// In application/core/MY_Controller.php, render_view() method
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

**Additional Required Files:**
```
application/views/members/orangtua/templates/header.php
application/views/members/orangtua/templates/footer.php
```

**Correct Pattern Reference:**
- See `subtask-2-3-view-rendering-patterns.md` lines 152-189

---

### C-ARCH-2: Database Tables and Columns Not Found

**Location:** Database schema (master.sql, migrations)

**Type:** Feature Blocker

**Reference:** Subtask 1-2 (Migration Review), Subtask 4-3 (Database Constraints)

**Description:**

Expected database tables for pembayaran and orangtua features **DO NOT EXIST** in the current database schema.

**Missing Tables:**
- `master_orangtua` - Parent master data
- `master_jenis_pembayaran` - Payment type categories
- `data_tagihan` - Billing records
- `data_pembayaran` - Payment transaction records

**Missing Columns:**
- `master_siswa.id_orangtua` - Foreign key to parent
- `groups.role_id=4` - Orangtua role entry

**Impact:**
- **Feature cannot function** - no data storage
- Models will fail with "Table not found" errors
- Controllers cannot perform CRUD operations

**Required Migrations:**

```php
// Migration: Create master_orangtua table
$this->dbforge->add_field([
    'id_orangtua' => [
        'type' => 'INT',
        'constraint' => 11,
        'unsigned' => TRUE,
        'auto_increment' => TRUE
    ],
    'nama' => [
        'type' => 'VARCHAR',
        'constraint' => 150
    ],
    'username' => [
        'type' => 'VARCHAR',
        'constraint' => 50,
        'unique' => TRUE
    ],
    'password' => [
        'type' => 'VARCHAR',
        'constraint' => 255
    ],
    'no_hp' => [
        'type' => 'VARCHAR',
        'constraint' => 20,
        'null' => TRUE
    ],
    'email' => [
        'type' => 'VARCHAR',
        'constraint' => 100,
        'null' => TRUE
    ],
    'status' => [
        'type' => 'INT',
        'default' => 1
    ],
    'created_at' => [
        'type' => 'TIMESTAMP',
        'null' => FALSE
    ]
]);
$this->dbforge->add_key('id_orangtua', TRUE);
$this->dbforge->create_table('master_orangtua');

// Migration: Add id_orangtua to master_siswa
$fields = [
    'id_orangtua' => [
        'type' => 'INT',
        'constraint' => 11,
        'null' => TRUE,
        'after' => 'foto'
    ]
];
$this->dbforge->add_column('master_siswa', $fields);

// Migration: Insert role_id=4 in groups table
$data = [
    'id' => 4,
    'name' => 'orangtua',
    'description' => 'Orangtua/Wali Siswa'
];
$this->db->insert('groups', $data);

// Additional tables for pembayaran feature...
// (see subtask-4-3-database-constraints-limitations.md for full schema)
```

**Correct Pattern Reference:**
- See `subtask-1-2-migration-review.md` for migration patterns
- See `subtask-4-3-database-constraints-limitations.md` lines 86-199 for expected schema

---

### C-ARCH-3: Missing User Account Linkage for Orangtua

**Location:** `users` table, `users_groups` table

**Type:** Feature Blocker

**Reference:** Subtask 1-4 (Parent Management Workflow)

**Description:**

The `users` table (for authentication) has no linkage mechanism to `master_orangtua` table. The expected pattern is:
1. Create record in `master_orangtua` (profile data)
2. Create record in `users` (login credentials)
3. Link them via `users_groups` with role_id=4

**Impact:**
- Parents cannot authenticate/login
- No relationship between parent profile and user account
- Session management will fail

**Required Pattern:**

```php
// In Orangtua_model.php or Dataorangtua.php
public function createOrangtua($data) {
    // 1. Insert profile data
    $this->db->insert('master_orangtua', [
        'nama' => $data['nama'],
        'username' => $data['username'],
        'password' => password_hash($data['password'], PASSWORD_BCRYPT),
        'no_hp' => $data['no_hp'],
        'email' => $data['email']
    ]);
    $id_orangtua = $this->db->insert_id();

    // 2. Create user account
    $this->db->insert('users', [
        'username' => $data['username'],
        'password' => password_hash($data['password'], PASSWORD_BCRYPT),
        'email' => $data['email'],
        'active' => 1
    ]);
    $user_id = $this->db->insert_id();

    // 3. Link to Orangtua group
    $this->db->insert('users_groups', [
        'user_id' => $user_id,
        'group_id' => 4
    ]);

    // 4. Update master_orangtua with user_id reference
    $this->db->update('master_orangtua',
        ['user_id' => $user_id],
        ['id_orangtua' => $id_orangtua]
    );

    return $id_orangtua;
}
```

**Correct Pattern Reference:**
- See `application/models/Auth_model.php` lines 138-178 (register() method pattern)
- See `subtask-1-4-parent-workflow.md` lines 197-210

---

## Part 2: Controller Pattern Violations

### V-CTRL-1: Expected - Direct Database Queries in Controller

**Location:** `application/controllers/Pembayaran.php` (expected location)

**Type:** MVC Violation

**Reference:** Spec line 86, Subtask 2-1 (Controller Patterns)

**Description:**

According to the spec, Pembayaran.php contains **direct database queries** instead of using model methods. This violates the MVC separation of concerns.

**Expected Violation:**
```php
// ❌ INCORRECT (from spec requirement)
public function index() {
    // Direct query in controller - WRONG!
    $pending = $this->db->query("
        SELECT p.*, s.nama, t.jenis_pembayaran
        FROM data_pembayaran p
        JOIN master_siswa s ON p.id_siswa = s.id_siswa
        WHERE p.status_verifikasi = 'pending'
    ")->result();
}
```

**Correct Pattern:**
```php
// ✅ CORRECT
public function index() {
    $this->load->model('Pembayaran_model', 'pembayaran');

    // Delegate query to model
    $data['pending'] = $this->pembayaran->getPendingPayments();

    $this->render_view(1, 'pembayaran/data', $data);
}
```

**Model Implementation:**
```php
// In Pembayaran_model.php
public function getPendingPayments() {
    $this->db->select('p.*, s.nama, t.jenis_pembayaran');
    $this->db->from('data_pembayaran p');
    $this->db->join('master_siswa s', 'p.id_siswa = s.id_siswa');
    $this->db->join('master_jenis_pembayaran t', 'p.id_jenis_pembayaran = t.id_jenis_pembayaran');
    $this->db->where('p.status_verifikasi', 'pending');
    return $this->db->get()->result();
}
```

**Verification Checklist:**
- [ ] No `$this->db->query()` calls in controller methods
- [ ] No `$this->db->select()`, `->from()`, `->join()` chains in controllers
- [ ] All data retrieval goes through model methods
- [ ] Model methods follow Query Builder pattern

**Correct Pattern Reference:**
- See `subtask-2-1-controller-patterns.md` lines 132-143
- See `subtask-2-2-model-patterns.md` lines 14-96 (Query Builder patterns)

---

### V-CTRL-2: Expected - Missing Model Loading

**Location:** All target controllers (expected)

**Type:** MVC Violation

**Reference:** Subtask 2-1 (Controller Patterns)

**Description:**

Models should be loaded **in methods**, NOT in constructor, following the established pattern from Dashboard.php.

**❌ INCORRECT Pattern:**
```php
class Pembayaran extends MY_Controller {
    public function __construct() {
        parent::__construct();
        // ❌ WRONG: Loading models in constructor
        $this->load->model('Pembayaran_model', 'pembayaran');
    }
}
```

**✅ CORRECT Pattern:**
```php
class Pembayaran extends MY_Controller {
    public function __construct() {
        parent::__construct();
        if (!$this->auth->logged_in()) {
            redirect('auth');
        } else if (!$this->auth->is_admin()) {
            show_error('Hanya Administrator yang diberi hak untuk mengakses halaman ini', 403, 'Akses Terlarang');
        }
        // ✅ CORRECT: No model loading in constructor
    }

    public function index() {
        // ✅ Load models in methods
        $this->load->model('Pembayaran_model', 'pembayaran');
        $data['payments'] = $this->pembayaran->getAll();
        $this->render_view(1, 'pembayaran/data', $data);
    }
}
```

**Rationale:**
- Models are only needed when methods are called
- Loading in constructor wastes resources
- Follows pattern from `application/controllers/Dashboard.php`

**Correct Pattern Reference:**
- See `subtask-2-1-controller-patterns.md` lines 82-95

---

### V-CTRL-3: Expected - Empty Authorization Body

**Location:** `application/controllers/Pembayaran.php` lines 12-14 (expected)

**Type:** Authorization Violation

**Reference:** Spec line 86, Subtask 2-4 (Authorization Patterns)

**Description:**

The spec indicates Pembayaran.php has an **empty authorization body** for non-admin users. This is a critical UX and security issue.

**Expected Violation:**
```php
// ❌ INCORRECT (from spec requirement)
public function __construct() {
    parent::__construct();
    if (!$this->auth->logged_in()) {
        redirect('auth');
    } else if (!$this->auth->is_admin()) {
        // ❌ EMPTY BODY - VIOLATION!
        // User sees blank screen with no explanation
    }
}
```

**✅ CORRECT Pattern:**
```php
public function __construct() {
    parent::__construct();
    if (!$this->auth->logged_in()) {
        redirect('auth');
    } else if (!$this->auth->is_admin()) {
        // ✅ Proper error handling
        show_error('Hanya Administrator yang diberi hak untuk mengakses halaman ini, <a href="' . base_url('dashboard') . '">Kembali ke menu awal</a>', 403, 'Akses Terlarang');
    }
}
```

**Impact:**
- Poor UX: Users see blank screen instead of helpful error
- Confusion: No explanation why access was denied
- Security issue: Silent failure can be exploited

**Correct Pattern Reference:**
- See `subtask-2-4-authorization-patterns.md` lines 286-302

---

### V-CTRL-4: Expected - Extending CI_Controller Instead of MY_Controller

**Location:** Target controllers (potential violation)

**Type:** Architectural Violation

**Reference:** Subtask 2-1 (Controller Patterns)

**Description:**

All controllers MUST extend `MY_Controller`, NOT `CI_Controller` directly.

**❌ INCORRECT:**
```php
class Pembayaran extends CI_Controller {  // ❌ WRONG
    // ...
}
```

**✅ CORRECT:**
```php
class Pembayaran extends MY_Controller {  // ✅ CORRECT
    // ...
}
```

**Rationale:**
- `MY_Controller` provides authentication checks
- `MY_Controller` provides session management
- `MY_Controller` provides `render_view()` and `output_json()` helpers
- `MY_Controller` provides default data (academic year, semester)

**Correct Pattern Reference:**
- See `subtask-2-1-controller-patterns.md` lines 15-28

---

### V-CTRL-5: Expected - Missing parent::__construct() Call

**Location:** Target controllers with custom constructors (potential violation)

**Type:** Architectural Violation

**Reference:** Subtask 2-1 (Controller Patterns)

**Description:**

If a controller defines its own `__construct()`, it **MUST** call `parent::__construct()` as the first line.

**❌ INCORRECT:**
```php
class Pembayaran extends MY_Controller {
    public function __construct() {
        // ❌ WRONG: Missing parent::__construct()
        if (!$this->auth->logged_in()) {
            redirect('auth');
        }
    }
}
```

**✅ CORRECT:**
```php
class Pembayaran extends MY_Controller {
    public function __construct() {
        parent::__construct();  // ✅ REQUIRED - First line!
        if (!$this->auth->logged_in()) {
            redirect('auth');
        }
    }
}
```

**What parent::__construct() Does:**
- Loads database library
- Loads session library
- Loads Auth_model
- Checks if user is logged in
- Redirects to auth if not logged in
- Initializes default data

**Correct Pattern Reference:**
- See `subtask-2-1-controller-patterns.md` lines 30-61

---

## Part 3: Model Pattern Violations

### V-MODEL-1: Expected - Missing getPendingPayments() Method

**Location:** `application/models/Pembayaran_model.php` (expected)

**Type:** API Contract Violation

**Reference:** Spec line 86, Subtask 2-2 (Model Patterns)

**Description:**

According to the spec, Pembayaran.php controller **queries database directly** instead of calling a model method. The expected `getPendingPayments()` method is **missing** from Pembayaran_model.php.

**Expected Usage in Controller:**
```php
// In Pembayaran.php
public function index() {
    // This method should exist in Pembayaran_model.php
    $data['pending'] = $this->pembayaran->getPendingPayments();
    $this->render_view(1, 'pembayaran/data', $data);
}
```

**✅ CORRECT Model Implementation:**
```php
// In Pembayaran_model.php
public function getPendingPayments() {
    $this->db->select('a.*, b.nama, c.nama_jenis_pembayaran');
    $this->db->from('data_pembayaran a');
    $this->db->join('master_siswa b', 'a.id_siswa = b.id_siswa');
    $this->db->join('master_jenis_pembayaran c', 'a.id_jenis_pembayaran = c.id_jenis_pembayaran');
    $this->db->where('a.status_verifikasi', 'pending');
    $this->db->order_by('a.created_at', 'DESC');
    return $this->db->get()->result();
}
```

**Verification:**
- [ ] `Pembayaran_model::getPendingPayments()` method exists
- [ ] Controller calls this method instead of direct query
- [ ] Method returns `result()` for multiple records

**Correct Pattern Reference:**
- See `subtask-2-2-model-patterns.md` lines 14-52 (Query Builder patterns)

---

### V-MODEL-2: Expected - Direct SQL Instead of Query Builder

**Location:** Target models (potential violation)

**Type:** Pattern Violation

**Reference:** Subtask 2-2 (Model Patterns)

**Description:**

All models MUST use CodeIgniter Query Builder, NOT raw SQL with string concatenation.

**❌ INCORRECT:**
```php
public function getTagihanBySiswa($id_siswa) {
    // ❌ WRONG: Direct SQL with concatenation
    $sql = "SELECT * FROM data_tagihan WHERE id_siswa = " . $id_siswa;
    return $this->db->query($sql)->result();
}
```

**✅ CORRECT:**
```php
public function getTagihanBySiswa($id_siswa) {
    // ✅ CORRECT: Query Builder
    $this->db->where('id_siswa', $id_siswa);
    return $this->db->get('data_tagihan')->result();
}
```

**Rationale:**
- Query Builder automatically escapes values (SQL injection prevention)
- Consistent pattern across codebase
- Easier to read and maintain

**Correct Pattern Reference:**
- See `subtask-2-2-model-patterns.md` lines 183-224

---

### V-MODEL-3: Expected - Inconsistent Method Naming

**Location:** Target models (potential violation)

**Type:** Naming Convention Violation

**Reference:** Subtask 2-2 (Model Patterns)

**Description:**

Model methods should follow consistent naming conventions.

**❌ INCORRECT Naming:**
```php
// ❌ Inconsistent naming
public function getPembayaran() { }
public function get_all_payments() { }  // snake_case
public function PaymentGet() { }  // PascalCase wrong place
public function gettagihan() { }  // lowercase
```

**✅ CORRECT Naming:**
```php
// ✅ Consistent naming
public function getDataPembayaran($id = null) { }  // Getter pattern
public function getPembayaranById($id) { }  // Specific getter
public function savePembayaran($data) { }  // Save pattern
public function deletePembayaran($id) { }  // Delete pattern
public function getDatatablesPembayaran() { }  // Datatables pattern
```

**Naming Conventions:**
- `getData{Entity}()` - Get all or multiple records
- `get{Entity}ById($id)` - Get single record by ID
- `get{Entity}By{Criteria}($value)` - Get by specific criteria
- `save{Entity}($data)` - Insert or update
- `delete{Entity}($id)` - Delete by ID
- `getDatatables{Entity}()` - Server-side datatable processing

**Correct Pattern Reference:**
- See `subtask-2-2-model-patterns.md` lines 84-123

---

### V-MODEL-4: Expected - Missing Table Aliases in Joins

**Location:** Target models (potential violation)

**Type:** Query Pattern Violation

**Reference:** Subtask 2-2 (Model Patterns)

**Description:**

Complex queries with joins MUST use table aliases for clarity.

**❌ INCORRECT:**
```php
public function getTagihanWithSiswa() {
    // ❌ WRONG: No aliases - confusing!
    $this->db->select('data_tagihan.id, master_siswa.nama, master_jenis_pembayaran.nama_jenis_pembayaran');
    $this->db->from('data_tagihan');
    $this->db->join('master_siswa', 'data_tagihan.id_siswa = master_siswa.id_siswa');
    $this->db->join('master_jenis_pembayaran', 'data_tagihan.id_jenis_pembayaran = master_jenis_pembayaran.id_jenis_pembayaran');
}
```

**✅ CORRECT:**
```php
public function getTagihanWithSiswa() {
    // ✅ CORRECT: Clear aliases
    $this->db->select('a.id_tagihan, b.nama, c.nama_jenis_pembayaran');
    $this->db->from('data_tagihan a');
    $this->db->join('master_siswa b', 'a.id_siswa = b.id_siswa', 'left');
    $this->db->join('master_jenis_pembayaran c', 'a.id_jenis_pembayaran = c.id_jenis_pembayaran');
    return $this->db->get()->result();
}
```

**Benefits:**
- More readable
- Avoids ambiguous column names
- Easier to maintain

**Correct Pattern Reference:**
- See `subtask-2-2-model-patterns.md` lines 197-211

---

## Part 4: View Rendering Issues

### V-VIEW-1: Expected - Wrong role_id in render_view() Calls

**Location:** Target controllers (potential violation)

**Type:** Template Violation

**Reference:** Subtask 2-3 (View Rendering Patterns)

**Description:**

Controllers must use correct `role_id` values when calling `render_view()`.

**Role ID Values:**
- `1` = Admin/TU (for Pembayaran.php, Dataorangtua.php)
- `2` = Guru
- `3` = Siswa
- `4` = Orangtua (for Orangtua.php) - **NOT YET IMPLEMENTED**

**❌ INCORRECT:**
```php
// In Pembayaran.php (Admin controller)
$this->render_view(2, 'pembayaran/data', $data);  // ❌ WRONG: 2 is for Guru

// In Orangtua.php (Parent controller)
$this->render_view(4, 'orangtua/dashboard', $data);  // ❌ BLOCKED: role_id 4 not implemented
```

**✅ CORRECT:**
```php
// In Pembayaran.php (Admin controller)
$this->render_view(1, 'pembayaran/data', $data);  // ✅ CORRECT: 1 is for Admin

// In Orangtua.php (Parent controller) - Only after MY_Controller.php is updated!
$this->render_view(4, 'orangtua/dashboard', $data);  // ✅ Requires C-ARCH-1 fix first

// Or use Admin template as workaround:
$this->render_view(1, 'orangtua/dashboard', $data);  // Temporary workaround
```

**Correct Pattern Reference:**
- See `subtask-2-3-view-rendering-patterns.md` lines 60-68

---

### V-VIEW-2: Expected - String role_id Instead of Integer

**Location:** Target controllers (potential violation)

**Type:** Type Violation

**Reference:** Subtask 2-3 (View Rendering Patterns)

**Description:**

The `render_view()` method expects integer role_id, but session stores role as string.

**❌ INCORRECT:**
```php
// Session stores role as STRING
$role = $this->session->userdata('role');  // Returns '1', '2', etc.

// ❌ WRONG: Passing string to render_view
$this->render_view($role, 'dashboard', $data);  // String '1' won't match if ($role == 1)
```

**✅ CORRECT:**
```php
// Cast to integer
$role_id = (int) $this->session->userdata('role');
$this->render_view($role_id, 'dashboard', $data);  // Integer 1 will match

// Or use hardcoded role_id
$this->render_view(1, 'dashboard', $data);  // Explicit integer
```

**Rationale:**
- PHP loose comparison: `if ('1' == 1)` is true
- But `render_view()` uses `==` which can be inconsistent
- Explicit integer is clearer and safer

**Correct Pattern Reference:**
- See `subtask-2-3-view-rendering-patterns.md` lines 313-320

---

## Part 5: Authorization Pattern Violations

### V-AUTH-1: Expected - Missing Ownership Verification

**Location:** `application/controllers/Orangtua.php` (expected)

**Type:** Authorization Bypass (IDOR)

**Reference:** Subtask 2-4 (Authorization Patterns), Subtask 3-4 (Authorization Bypass Review)

**Description:**

Orangtua.php must verify that the tagihan (bill) being accessed **belongs to the parent's child** before allowing upload.

**❌ INCORRECT (Expected Violation):**
```php
// In Orangtua.php
public function upload_bukti($id_tagihan) {
    $user = $this->auth->user();

    // ❌ WRONG: No ownership check!
    // Any parent can upload for any tagihan ID
    $bukti = $this->upload->do_upload('bukti');
}
```

**✅ CORRECT:**
```php
// In Orangtua.php
public function upload_bukti($id_tagihan) {
    $user = $this->auth->user();

    // ✅ Verify ownership first
    $tagihan = $this->pembayaran->getTagihan($id_tagihan);
    if (!$tagihan || !$this->orangtua->isAnakValid($tagihan->id_siswa, $user->id)) {
        show_error('Akses tidak sah. Tagihan ini tidak terdaftar untuk anak Anda.', 403, 'Akses Terlarang');
    }

    // Proceed with upload
    $bukti = $this->upload->do_upload('bukti');
}
```

**Model Method:**
```php
// In Orangtua_model.php
public function isAnakValid($id_siswa, $user_id) {
    $this->db->select('s.id_siswa');
    $this->db->from('master_siswa s');
    $this->db->join('users u', 'u.id = s.id_orangtua');  // Assuming linkage
    $this->db->where('s.id_siswa', $id_siswa);
    $this->db->where('u.id', $user_id);
    return $this->db->get()->num_rows() > 0;
}
```

**Impact:**
- Horizontal privilege escalation
- Parents can access other children's billing data
- Data breach vulnerability

**Correct Pattern Reference:**
- See `subtask-2-4-authorization-patterns.md` lines 123-140
- See `subtask-3-4-authorization-bypass-review.md` lines 803-813

---

### V-AUTH-2: Expected - Missing in_group() Check

**Location:** `application/controllers/Orangtua.php` (expected)

**Type:** Authorization Violation

**Reference:** Subtask 2-4 (Authorization Patterns)

**Description:**

Orangtua.php constructor must verify user is in the 'orangtua' group.

**❌ INCORRECT:**
```php
// In Orangtua.php
public function __construct() {
    parent::__construct();
    if (!$this->auth->logged_in()) {
        redirect('auth');
    }
    // ❌ WRONG: No group check!
    // Any logged-in user can access
}
```

**✅ CORRECT:**
```php
// In Orangtua.php
public function __construct() {
    parent::__construct();
    if (!$this->auth->logged_in()) {
        redirect('auth');
    } else if (!$this->auth->in_group('orangtua')) {
        show_error('Halaman ini khusus untuk Orangtua/Wali, <a href="' . base_url('dashboard') . '">Kembali ke menu awal</a>', 403, 'Akses Terlarang');
    }
    $this->load->model('Orangtua_model', 'orangtua');
}
```

**Note:** The `in_group()` method checks if user's role_name matches 'orangtua'.

**Correct Pattern Reference:**
- See `subtask-2-4-authorization-patterns.md` lines 180-196

---

### V-AUTH-3: Expected - Silent Failure on Unauthorized Access

**Location:** All target controllers (potential violation)

**Type:** UX/Security Violation

**Reference:** Subtask 2-4 (Authorization Patterns)

**Description:**

Unauthorized access must show explicit error, NOT silent failure.

**❌ INCORRECT:**
```php
public function delete($id) {
    if (!$this->auth->is_admin()) {
        return;  // ❌ WRONG: Silent failure!
    }
    $this->model->delete($id);
}
```

**✅ CORRECT:**
```php
public function delete($id) {
    if (!$this->auth->is_admin()) {
        // ✅ Show error or return JSON error message
        $this->output_json(['status' => false, 'message' => 'Akses ditolak']);
        return;
    }
    $deleted = $this->model->delete($id);
    $this->output_json($deleted);
}
```

**Correct Pattern Reference:**
- See `subtask-2-4-authorization-patterns.md` lines 339-352

---

## Part 6: Database Architecture Issues

### V-DB-1: No Foreign Key Constraints

**Location:** Expected migration files

**Type:** Data Integrity Issue

**Reference:** Subtask 4-3 (Database Constraints and Limitations)

**Description:**

Expected schema has **NO foreign key constraints**, following the existing codebase pattern. This causes:
- Orphaned records when parent deleted
- No referential integrity at database level
- Manual cleanup required

**Expected Schema (No FKs):**
```sql
CREATE TABLE data_tagihan (
  id_tagihan INT PRIMARY KEY,
  id_siswa INT,  -- ❌ NO FOREIGN KEY
  id_jenis_pembayaran INT,  -- ❌ NO FOREIGN KEY
  ...
) ENGINE=InnoDB;
```

**Real-World Best Practice (Not Implemented):**
```sql
CREATE TABLE data_tagihan (
  id_tagihan INT PRIMARY KEY,
  id_siswa INT,
  id_jenis_pembayaran INT,
  ...
  CONSTRAINT fk_tagihan_siswa
    FOREIGN KEY (id_siswa)
    REFERENCES master_siswa(id_siswa)
    ON DELETE CASCADE,
  CONSTRAINT fk_tagihan_jenis
    FOREIGN KEY (id_jenis_pembayaran)
    REFERENCES master_jenis_pembayaran(id_jenis_pembayaran)
) ENGINE=InnoDB;
```

**Impact:**
- HIGH - Orphaned records when student deleted
- Manual cleanup required
- No database-level referential integrity

**Correct Pattern Reference:**
- See `subtask-4-3-database-constraints-limitations.md` lines 32-43, 483-491

---

### V-DB-2: Single Parent per Student Design

**Location:** `master_siswa.id_orangtua` column

**Type:** Functional Limitation

**Reference:** Subtask 4-3 (Database Constraints and Limitations)

**Description:**

Schema uses single `id_orangtua` column, preventing multiple parents per student.

**Current Expected Schema:**
```sql
ALTER TABLE master_siswa
ADD COLUMN id_orangtua INT(11) DEFAULT NULL;
-- ❌ Single parent reference only
```

**Real-World Requirement:**
- Students have TWO parents (father + mother)
- Current design forces choosing ONE parent as primary
- Cannot handle split financial responsibility

**Real-World Best Practice:**
```sql
-- Junction table for multiple parents
CREATE TABLE siswa_orangtua (
  id_siswa INT NOT NULL,
  id_orangtua INT NOT NULL,
  hubungan VARCHAR(20), -- 'ayah', 'ibu', 'wali'
  PRIMARY KEY (id_siswa, id_orangtua),
  CONSTRAINT fk_siswa_orangtua_siswa
    FOREIGN KEY (id_siswa)
    REFERENCES master_siswa(id_siswa)
    ON DELETE CASCADE,
  CONSTRAINT fk_siswa_orangtua_orangtua
    FOREIGN KEY (id_orangtua)
    REFERENCES master_orangtua(id_orangtua)
);
```

**Impact:**
- HIGH - Cannot handle diverse family structures
- Single parent limitation for divorced families
- Split payment responsibility not supported

**Correct Pattern Reference:**
- See `subtask-4-3-database-constraints-limitations.md` lines 203-229

---

### V-DB-3: Sequential Auto-Increment IDs

**Location:** All expected tables

**Type:** Security Vulnerability

**Reference:** Subtask 4-3 (Database Constraints and Limitations)

**Description:**

Expected schema uses auto-increment INT for primary keys, enabling enumeration attacks.

**Current Expected Schema:**
```sql
CREATE TABLE master_orangtua (
  id_orangtua INT(11) NOT NULL AUTO_INCREMENT,  -- ❌ Sequential IDs
  ...
);
```

**Attack Vector:**
```php
// Attacker tries sequential IDs
/orangtua/payment_proof/1
/orangtua/payment_proof/2
/orangtua/payment_proof/3
...
```

**Real-World Best Practice:**
```sql
CREATE TABLE master_orangtua (
  id_orangtua CHAR(32) NOT NULL,  -- ✅ UUID
  ...
);
```

**Or in PHP:**
```php
// Generate UUID
$id_orangtua = bin2hex(random_bytes(16));  // 32-character hex string
```

**Impact:**
- HIGH - Enumeration attack vulnerability
- IDOR (Insecure Direct Object Reference) risk
- Sensitive data exposure via URL manipulation

**Correct Pattern Reference:**
- See `subtask-4-3-database-constraints-limitations.md` lines 289-317

---

### V-DB-4: No Unique Constraint on Student-Period Bill

**Location:** `data_tagihan` table

**Type:** Data Consistency Issue

**Reference:** Subtask 4-3 (Database Constraints and Limitations)

**Description:**

Expected schema has NO unique constraint to prevent duplicate bills for same student, month, and payment type.

**Current Expected Schema:**
```sql
CREATE TABLE data_tagihan (
  id_tagihan INT PRIMARY KEY,
  id_siswa INT,
  id_jenis_pembayaran INT,
  bulan INT,
  tahun INT,
  ...
  -- ❌ NO UNIQUE constraint
);
```

**Problem:**
- Can create duplicate bills for same student, month, type
- Admin error → duplicate billing
- No database-level prevention

**Real-World Best Practice:**
```sql
ALTER TABLE data_tagihan
ADD UNIQUE KEY uk_tagihan_unik (id_siswa, id_jenis_pembayaran, bulan, tahun);
```

**Impact:**
- MEDIUM - Duplicate billing possible
- Data consistency issue
- Admin overhead to resolve duplicates

**Correct Pattern Reference:**
- See `subtask-4-3-database-constraints-limitations.md` lines 319-350

---

### V-DB-5: No Partial Payment Support

**Location:** `data_pembayaran` table structure

**Type:** Functional Limitation

**Reference:** Subtask 4-3 (Database Constraints and Limitations)

**Description:**

Schema assumes full payment per transaction, no installment tracking.

**Current Expected Schema:**
```sql
CREATE TABLE data_pembayaran (
  id_pembayaran INT PRIMARY KEY,
  id_tagihan INT,
  nominal DECIMAL(15,2),
  ...
  -- ❌ No installment tracking
);
```

**Real-World Requirement:**
- Low-income families pay in installments
- Need to track partial payments and remaining balance

**Real-World Best Practice:**
```sql
ALTER TABLE data_pembayaran
ADD COLUMN cicilan_ke INT DEFAULT 1,
ADD COLUMN total_cicilan INT DEFAULT 1,
ADD COLUMN sisa_nominal DECIMAL(15,2);
```

**Impact:**
- MEDIUM - Financial inclusivity issue
- Cannot handle installment payments
- Payment plan tracking not supported

**Correct Pattern Reference:**
- See `subtask-4-3-database-constraints-limitations.md` lines 231-258

---

### V-DB-6: No Cascade Delete Configuration

**Location:** All expected tables with relationships

**Type:** Data Integrity Issue

**Reference:** Subtask 4-3 (Database Constraints and Limitations)

**Description:**

No cascade delete rules. When student deleted, orphaned payment records remain.

**Current Expected Pattern:**
```sql
-- No ON DELETE CASCADE
-- Orphaned records when parent deleted
```

**Real-World Best Practice:**
```sql
CONSTRAINT fk_tagihan_siswa
  FOREIGN KEY (id_siswa)
  REFERENCES master_siswa(id_siswa)
  ON DELETE CASCADE  -- Auto-cleanup child records
```

**Impact:**
- HIGH - Orphaned payment records
- Payment history lost when student deleted
- Manual cleanup required

**Correct Pattern Reference:**
- See `subtask-4-3-database-constraints-limitations.md` lines 64-70, 260-287

---

### V-DB-7: No Audit Trail for Payment Verification

**Location:** `data_pembayaran` table

**Type:** Accountability Issue

**Reference:** Subtask 4-3 (Database Constraints and Limitations)

**Description:**

No audit trail for payment status changes. Cannot track WHO changed WHAT and WHEN.

**Current Expected Schema:**
```sql
CREATE TABLE data_pembayaran (
  ...
  status_verifikasi VARCHAR(20),
  verified_by INT,
  verified_at DATETIME,
  ...
  -- ❌ No history of status changes
);
```

**Problem:**
- Payment status can change: pending → verified → rejected → verified
- No audit trail of changes
- Dispute resolution impossible

**Real-World Best Practice:**
```sql
CREATE TABLE payment_audit_log (
  id_log BIGINT AUTO_INCREMENT PRIMARY KEY,
  table_name VARCHAR(50),
  record_id INT,
  action VARCHAR(20), -- 'INSERT', 'UPDATE', 'DELETE'
  field_name VARCHAR(50),
  old_value TEXT,
  new_value TEXT,
  changed_by INT,
  changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

**Impact:**
- MEDIUM - No accountability
- Dispute resolution impossible
- Audit trail broken

**Correct Pattern Reference:**
- See `subtask-4-3-database-constraints-limitations.md` lines 381-409

---

## Part 7: Migration Pattern Inconsistencies

### V-MIG-1: Mixed dbforge and Raw SQL

**Location:** Existing migration files

**Type:** Pattern Inconsistency

**Reference:** Subtask 1-2 (Migration Review)

**Description:**

Codebase has **inconsistent migration patterns** - some use dbforge, others use raw SQL.

**Example Inconsistency:**
```php
// Some migrations use dbforge
$this->dbforge->add_column('users', $fields);

// Others use raw SQL (20250510000000_change_sesisiswa.php)
$sql = "ALTER TABLE cbt_sesi_siswa MODIFY siswa_id INT NOT NULL;";
$this->db->query($sql);
```

**Impact:**
- MEDIUM - Harder to maintain
- Inconsistent migration patterns
- Mixed conventions

**Correct Pattern Reference:**
- See `subtask-1-2-migration-review.md` lines 53-63

---

### V-MIG-2: No down() Method in Migrations

**Location:** All existing migration files

**Type:** Migration Limitation

**Reference:** Subtask 1-2 (Migration Review)

**Description:**

Migrations only have `up()` method, NO `down()` method for rollback.

**Current Pattern:**
```php
class Migration_Add_something extends CI_Migration {
    public function up() {
        // Migration code
    }

    // ❌ No down() method
}
```

**Real-World Best Practice:**
```php
class Migration_Add_something extends CI_Migration {
    public function up() {
        $this->dbforge->add_column('table', $fields);
    }

    public function down() {
        // ✅ Rollback capability
        $this->dbforge->drop_column('table', 'field_name');
    }
}
```

**Impact:**
- LOW - Cannot rollback migrations
- Migration testing difficult
- Manual rollback required

**Correct Pattern Reference:**
- See `subtask-1-2-migration-review.md` lines 40-44

---

### V-MIG-3: Field Existence Checks May Fail Silently

**Location:** All existing migration files

**Type:** Idempotency Issue

**Reference:** Subtask 1-2 (Migration Review)

**Description:**

Migrations check field existence but may fail silently if checks are incomplete.

**Current Pattern:**
```php
$fieldExist = $this->db->list_fields('table_name');
if (!in_array('field_name', $fieldExist)) {
    $fields['field_name'] = ['type' => 'VARCHAR', 'constraint' => '250'];
}
$this->dbforge->add_column('table_name', $fields);
// ❌ What if add_column fails? No error handling.
```

**Real-World Best Practice:**
```php
$fieldExist = $this->db->list_fields('table_name');
if (!in_array('field_name', $fieldExist)) {
    $fields['field_name'] = ['type' => 'VARCHAR', 'constraint' => '250'];
    if (!$this->dbforge->add_column('table_name', $fields)) {
        // ✅ Handle error
        show_error('Migration failed: Could not add field_name');
    }
}
```

**Impact:**
- LOW - Incomplete migrations possible
- Schema inconsistencies
- Silent failures

**Correct Pattern Reference:**
- See `subtask-1-2-migration-review.md` lines 45-50

---

## Summary Table: All Architectural Violations

| ID | Category | Issue | Severity | Blocker |
|----|----------|-------|----------|---------|
| C-ARCH-1 | Critical | role_id=4 not implemented in MY_Controller | CRITICAL | Yes |
| C-ARCH-2 | Critical | Database tables and columns not found | CRITICAL | Yes |
| C-ARCH-3 | Critical | Missing user account linkage for Orangtua | CRITICAL | Yes |
| V-CTRL-1 | Controller | Expected direct DB queries in controller | HIGH | - |
| V-CTRL-2 | Controller | Expected missing model loading | HIGH | - |
| V-CTRL-3 | Controller | Expected empty authorization body | HIGH | - |
| V-CTRL-4 | Controller | Expected extending CI_Controller instead of MY_Controller | HIGH | - |
| V-CTRL-5 | Controller | Expected missing parent::__construct() call | HIGH | - |
| V-MODEL-1 | Model | Expected missing getPendingPayments() method | HIGH | - |
| V-MODEL-2 | Model | Expected direct SQL instead of Query Builder | HIGH | - |
| V-MODEL-3 | Model | Expected inconsistent method naming | HIGH | - |
| V-MODEL-4 | Model | Expected missing table aliases in joins | HIGH | - |
| V-VIEW-1 | View | Expected wrong role_id in render_view() calls | HIGH | - |
| V-VIEW-2 | View | Expected string role_id instead of integer | HIGH | - |
| V-AUTH-1 | Authorization | Expected missing ownership verification | HIGH | - |
| V-AUTH-2 | Authorization | Expected missing in_group() check | HIGH | - |
| V-AUTH-3 | Authorization | Expected silent failure on unauthorized access | HIGH | - |
| V-DB-1 | Database | No foreign key constraints | HIGH | - |
| V-DB-2 | Database | Single parent per student design | HIGH | - |
| V-DB-3 | Database | Sequential auto-increment IDs | HIGH | - |
| V-DB-4 | Database | No unique constraint on student-period bill | MEDIUM | - |
| V-DB-5 | Database | No partial payment support | MEDIUM | - |
| V-DB-6 | Database | No cascade delete configuration | HIGH | - |
| V-DB-7 | Database | No audit trail for payment verification | MEDIUM | - |
| V-MIG-1 | Migration | Mixed dbforge and raw SQL | MEDIUM | - |
| V-MIG-2 | Migration | No down() method in migrations | LOW | - |
| V-MIG-3 | Migration | Field existence checks may fail silently | LOW | - |

---

## Prioritized Remediation Roadmap

### Phase 1: Critical Blockers (Must Fix Immediately - 1-2 days)

| Task | File | Effort | Reference |
|------|------|--------|-----------|
| 1. Implement role_id=4 in MY_Controller.php | `application/core/MY_Controller.php` | 2 hours | C-ARCH-1 |
| 2. Create Orangtua templates | `application/views/members/orangtua/templates/` | 2 hours | C-ARCH-1 |
| 3. Create database tables and migrations | Migration files | 4 hours | C-ARCH-2 |
| 4. Insert role_id=4 in groups table | Migration or seeder | 1 hour | C-ARCH-2 |
| 5. Implement user account linkage | Models | 4 hours | C-ARCH-3 |

**Total Effort:** 13 hours (2-3 days)

---

### Phase 2: High Priority Architectural Fixes (1-2 weeks)

| Task | File | Effort | Reference |
|------|------|--------|-----------|
| 6. Move DB queries to models | Pembayaran.php, Pembayaran_model.php | 4 hours | V-CTRL-1 |
| 7. Fix model loading pattern | All target controllers | 2 hours | V-CTRL-2 |
| 8. Fix empty authorization bodies | Pembayaran.php | 1 hour | V-CTRL-3 |
| 9. Verify MY_Controller inheritance | All target controllers | 1 hour | V-CTRL-4 |
| 10. Verify parent::__construct() calls | All target controllers | 1 hour | V-CTRL-5 |
| 11. Implement getPendingPayments() method | Pembayaran_model.php | 2 hours | V-MODEL-1 |
| 12. Convert SQL to Query Builder | All target models | 4 hours | V-MODEL-2 |
| 13. Standardize method naming | All target models | 2 hours | V-MODEL-3 |
| 14. Add table aliases to joins | All target models | 2 hours | V-MODEL-4 |
| 15. Fix role_id usage in render_view() | All target controllers | 2 hours | V-VIEW-1 |
| 16. Cast role_id to integer | All target controllers | 1 hour | V-VIEW-2 |
| 17. Add ownership verification | Orangtua.php | 4 hours | V-AUTH-1 |
| 18. Add in_group() checks | Orangtua.php, Dataorangtua.php | 2 hours | V-AUTH-2 |
| 19. Fix silent authorization failures | All target controllers | 2 hours | V-AUTH-3 |
| 20. Add foreign key constraints | Migration | 4 hours | V-DB-1 |
| 21. Implement junction table for parents | Migration, models | 8 hours | V-DB-2 |
| 22. Use UUID for sensitive records | Migration, models | 4 hours | V-DB-3 |
| 23. Add unique constraints | Migration | 2 hours | V-DB-4 |
| 24. Implement partial payments | Migration, models | 8 hours | V-DB-5 |
| 25. Add cascade delete configuration | Migration | 2 hours | V-DB-6 |
| 26. Create audit logging table | Migration, models | 6 hours | V-DB-7 |

**Total Effort:** 67 hours (8-10 days)

---

### Phase 3: Medium/Low Priority Improvements (1 month)

| Task | File | Effort | Reference |
|------|------|--------|-----------|
| 27. Standardize migration patterns | Future migrations | 4 hours | V-MIG-1 |
| 28. Add down() methods to migrations | Future migrations | 4 hours | V-MIG-2 |
| 29. Add error handling to migrations | Future migrations | 2 hours | V-MIG-3 |

**Total Effort:** 10 hours (2 days)

---

## Verification Checklist

Before marking architectural violations as resolved:

- [ ] **C-ARCH-1:** role_id=4 works in render_view(), Orangtua templates exist
- [ ] **C-ARCH-2:** All tables created, migrations run successfully
- [ ] **C-ARCH-3:** Orangtua can log in, user account linkage works
- [ ] **V-CTRL-1:** No direct DB queries in controllers (use models)
- [ ] **V-CTRL-2:** Models loaded in methods, not constructor
- [ ] **V-CTRL-3:** All authorization bodies have redirect or show_error()
- [ ] **V-CTRL-4:** All controllers extend MY_Controller
- [ ] **V-CTRL-5:** All constructors call parent::__construct()
- [ ] **V-MODEL-1:** getPendingPayments() and other expected methods exist
- [ ] **V-MODEL-2:** All queries use Query Builder, no raw SQL
- [ ] **V-MODEL-3:** Method names follow conventions
- [ ] **V-MODEL-4:** Table aliases used in joins
- [ ] **V-VIEW-1:** render_view() uses correct role_id
- [ ] **V-VIEW-2:** role_id is integer, not string
- [ ] **V-AUTH-1:** Ownership verification implemented
- [ ] **V-AUTH-2:** in_group() checks in place
- [ ] **V-AUTH-3:** No silent failures, proper error messages
- [ ] **V-DB-1:** Foreign key constraints defined
- [ ] **V-DB-2:** Junction table for multiple parents
- [ ] **V-DB-3:** UUID or non-sequential IDs
- [ ] **V-DB-4:** Unique constraints on bills
- [ ] **V-DB-5:** Partial payment tracking
- [ ] **V-DB-6:** Cascade delete configured
- [ ] **V-DB-7:** Audit logging in place

---

## References to Pattern Documentation

| Pattern Document | Location | Relevant Sections |
|------------------|----------|-------------------|
| Controller Patterns | `.auto-claude/specs/.../subtask-2-1-controller-patterns.md` | All sections |
| Model Patterns | `.auto-claude/specs/.../subtask-2-2-model-patterns.md` | Query Builder, Naming, Return Values |
| View Rendering Patterns | `.auto-claude/specs/.../subtask-2-3-view-rendering-patterns.md` | role_id usage, render_view() signature |
| Authorization Patterns | `.auto-claude/specs/.../subtask-2-4-authorization-patterns.md` | Auth checks, Ownership verification |
| Database Constraints | `.auto-claude/specs/.../subtask-4-3-database-constraints-limitations.md` | Foreign keys, Real-world limitations |
| Migration Review | `.auto-claude/specs/.../subtask-1-2-migration-review.md` | Migration patterns, Field checks |

---

## Conclusion

This document has compiled **27 architectural violations and pattern inconsistencies** identified during the code review:

### Key Findings:

1. **3 CRITICAL Blockers** - Features cannot work without fixes
2. **17 HIGH Severity Issues** - Major architectural violations
3. **7 MEDIUM/LOW Issues** - Pattern inconsistencies and limitations

### Status:

- ✅ **Pattern Documentation:** Complete (reference patterns established)
- ✅ **Expected Violations:** Documented (based on spec requirements)
- ❌ **Actual Verification:** Blocked (source files not found)

### Next Steps:

1. **Locate source files** - The pembayaran and orangtua feature files must be located and merged into this worktree
2. **Verify actual implementation** - Once files are available, verify which violations actually exist
3. **Implement Phase 1 fixes** - Address critical blockers immediately
4. **Schedule Phase 2 fixes** - Plan high-priority architectural fixes

---

**Document Status:** COMPLETE
**Next Document:** `CODE_REVIEW_REAL_WORLD.md` (Real-World Scenario Gaps)
