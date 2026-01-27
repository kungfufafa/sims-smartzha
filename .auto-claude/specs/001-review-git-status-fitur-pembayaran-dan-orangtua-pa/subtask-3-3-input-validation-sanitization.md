# Subtask 3-3: Input Validation and Sanitization Review

**Status:** COMPLETED (with source file limitation)
**Date:** 2026-01-27
**Purpose:** Review input validation and sanitization patterns for pembayaran and orangtua features

## Executive Summary

This subtask reviews input validation and sanitization patterns across the codebase to establish the expected patterns that **Pembayaran.php**, **Orangtua.php**, and **Dataorangtua.php** controllers should follow.

**BLOCKER CONFIRMED:** Target controller files (Pembayaran.php, Orangtua.php, Dataorangtua.php) are **NOT FOUND** in the worktree. This review documents expected patterns based on existing codebase analysis.

---

## 1. Input Retrieval and XSS Filtering Patterns

### 1.1 Standard Pattern: `$this->input->post()` with XSS Filtering

**SECURE Pattern (Recommended):**
```php
// With XSS filtering enabled (second parameter = true)
$nama = $this->input->post('nama', true);
$email = $this->input->post('email', true);
$nip = $this->input->post('nip', true);
```

**Examples from Existing Code:**
- `Dataguru.php:237-240` - All inputs use XSS filtering
- `Datasiswa.php:327-336` - All inputs use XSS filtering
- `Auth.php:72-73` - Additional `htmlspecialchars()` layer for sensitive auth data

**INSECURE Pattern (Avoid):**
```php
// Without XSS filtering (second parameter missing or false)
$nama = $this->input->post('nama');
$nama = $this->input->post('nama', false);
```

### 1.2 GET Request Input Pattern

**SECURE Pattern:**
```php
// With XSS filtering for GET parameters
$mode = $this->input->get('mode', true);
$id = $this->input->get('id', true);
$level = $this->input->get('level', true);
```

**Examples from Existing Code:**
- `Dashboard.php:606-610` - All GET inputs use XSS filtering
- `Kelascatatan.php:43-44` - XSS filtering on GET parameters

### 1.3 Additional HTML Entity Encoding (High-Security Contexts)

**Pattern for Authentication/Sensitive Data:**
```php
// Double encoding: XSS filter + htmlspecialchars()
$username = htmlspecialchars($this->input->post('username'), ENT_QUOTES, 'UTF-8');
$password = htmlspecialchars($this->input->post('password'), ENT_QUOTES, 'UTF-8');
```

**Example from Existing Code:**
- `Auth.php:72-73` - Extra layer of protection for login credentials

**Note:** This is used sparingly in the codebase, typically only for authentication where additional defense-in-depth is warranted.

---

## 2. Form Validation Patterns

### 2.1 CodeIgniter Form Validation Library Usage

**Pattern:**
```php
// Load form_validation library (typically in constructor)
$this->load->library('form_validation');
$this->form_validation->set_error_delimiters('', '');

// Set validation rules
$this->form_validation->set_rules('field_name', 'Human Readable Name', 'rule1|rule2|rule3');

// Check if validation passes
if (!$this->form_validation->run()) {
    // Return errors
    $data = [
        'status' => false,
        'errors' => [
            'field_name' => form_error('field_name'),
        ]
    ];
    $this->output_json($data);
} else {
    // Process valid data
}
```

**Examples from Existing Code:**
- `Dataguru.php:245-260` - Comprehensive validation with unique checks
- `Datasiswa.php:335-342` - Validation with conditional unique rules

### 2.2 Common Validation Rules

| Rule | Description | Example |
|------|-------------|---------|
| `required` | Field cannot be empty | `required` |
| `trim` | Remove whitespace | `trim` |
| `min_length[n]` | Minimum length | `min_length[6]` |
| `max_length[n]` | Maximum length | `max_length[30]` |
| `numeric` | Must be numeric | `numeric` |
| `valid_email` | Valid email format | `valid_email` |
| `is_unique[table.field]` | Must not exist in database | `is_unique[master_guru.nip]` |

**Example from Dataguru.php:**
```php
$this->form_validation->set_rules('nip', 'NIP', 'numeric|trim|' . $u_nip);
$this->form_validation->set_rules('nama_guru', 'Nama Guru', 'required|trim|min_length[2]');
$this->form_validation->set_rules('username', 'Username', 'required|trim' . $u_username);
$this->form_validation->set_rules('password', 'Password', 'required');
```

### 2.3 Conditional Unique Validation Pattern

**Pattern (Update vs Create):**
```php
if ($method == 'add') {
    $u_nip = '|is_unique[guru.nip]';
    $u_email = '|is_unique[guru.email]';
} else {
    $dbdata = $this->master->getGuruById($id_guru);
    $u_nip = $dbdata->nip == $nip ? "" : "|is_unique[guru.nip]";
    $u_email = $dbdata->email == $email ? "" : "|is_unique[guru.email]";
}
```

**Example from Existing Code:**
- `Dataguru.php:302-309` - Dynamic unique validation based on add/edit mode
- `Datasiswa.php:332-333` - Conditional unique check for NIS/NISN

---

## 3. Special Input Handling

### 3.1 JSON Input Handling

**Pattern:**
```php
// Decode JSON input (with XSS filtering on raw input first)
$input = json_decode($this->input->post('json_field', true));

// For array inputs
$checked = json_decode(json_encode(json_decode($this->input->post('kelas', true))));
```

**Examples from Existing Code:**
- `Cbtalokasi.php:418` - JSON input decoding
- `Dataekstra.php:113` - Double JSON decode for arrays

### 3.2 File Upload Input Handling

**Expected Validation Pattern:**
```php
// Check file exists
if (isset($_FILES['file']) && $_FILES['file']['error'] == 0) {

    // Validate file size
    $max_size = 5 * 1024 * 1024; // 5MB
    if ($_FILES['file']['size'] > $max_size) {
        // Error: file too large
    }

    // Validate MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $_FILES['file']['tmp_name']);
    $allowed_mimes = ['image/jpeg', 'image/png', 'application/pdf'];
    if (!in_array($mime, $allowed_mimes)) {
        // Error: invalid file type
    }
    finfo_close($finfo);

    // Process upload
}
```

**Note:** The Orangtua.php file (which is NOT FOUND) should use this pattern for payment proof uploads at line 106.

### 3.3 Strip Tags for HTML Content

**Pattern:**
```php
// Remove HTML tags from user input (preserve plain text)
$clean_text = strip_tags($this->input->post('description', true));
```

**Example from Existing Code:**
- `Rapor.php:889,896` - Strip tags from assessment material descriptions

---

## 4. Input Validation Issues and Recommendations

### 4.1 Issues Found in Existing Code

| Issue | Location | Severity | Description |
|-------|----------|----------|-------------|
| Missing XSS filter | Some model methods | LOW | Some `$this->input->post()` calls lack `true` parameter |
| Inconsistent validation | Various controllers | LOW | Some methods lack form_validation entirely |
| GET without filter | Some controllers | MEDIUM | `$this->input->get()` without second parameter |

### 4.2 Missing Patterns in Target Files (Cannot Verify - Files Not Found)

**Expected for Pembayaran.php:**
```php
// Bill creation validation
$this->form_validation->set_rules('id_siswa', 'Siswa', 'required|numeric');
$this->form_validation->set_rules('id_jenis', 'Jenis Pembayaran', 'required|numeric');
$this->form_validation->set_rules('jumlah', 'Jumlah', 'required|numeric');

// Payment verification validation
$this->form_validation->set_rules('id_pembayaran', 'ID Pembayaran', 'required|numeric');
$this->form_validation->set_rules('status', 'Status', 'required|in_list[pending,verified,rejected]');

// Input retrieval with XSS filtering
$id_siswa = $this->input->post('id_siswa', true);
$jumlah = $this->input->post('jumlah', true);
$catatan = $this->input->post('catatan', true);
```

**Expected for Orangtua.php:**
```php
// Parent registration validation
$this->form_validation->set_rules('nama', 'Nama', 'required|trim|min_length[3]');
$this->form_validation->set_rules('username', 'Username', 'required|trim|is_unique[users.username]');
$this->form_validation->set_rules('password', 'Password', 'required|min_length[6]');
$this->form_validation->set_rules('no_hp', 'No. HP', 'required|numeric');

// Payment proof upload validation
$this->form_validation->set_rules('id_tagihan', 'ID Tagihan', 'required|numeric');

// Input retrieval with XSS filtering
$nama = $this->input->post('nama', true);
$username = $this->input->post('username', true);
$no_hp = $this->input->post('no_hp', true);

// File upload validation (CRITICAL - see subtask 3-1 for file naming security)
// Expected at line 106:
$filename = bin2hex(random_bytes(16)) . '.' . $ext; // SECURE
// NOT: hash('sha256', $id_siswa . $id_tagihan . time()); // INSECURE
```

**Expected for Dataorangtua.php:**
```php
// Parent CRUD validation (admin side)
$this->form_validation->set_rules('nama_ortu', 'Nama Orangtua', 'required|trim|min_length[3]');
$this->form_validation->set_rules('email', 'Email', 'valid_email');
$this->form_validation->set_rules('no_hp', 'No. HP', 'numeric');

// Input retrieval with XSS filtering
$nama_ortu = $this->input->post('nama_ortu', true);
$email = $this->input->post('email', true);
$alamat = $this->input->post('alamat', true);
```

---

## 5. Security Recommendations

### 5.1 HIGH Priority (Implement Before Production)

1. **All Inputs Must Use XSS Filtering**
   ```php
   // ALWAYS use true parameter
   $value = $this->input->post('field', true);
   ```

2. **Validate All Inputs Before Database Operations**
   ```php
   // Use form_validation library
   $this->form_validation->set_rules('field', 'Label', 'required|trim');
   if (!$this->form_validation->run()) {
       // Handle error
   }
   ```

3. **File Upload Validation**
   - MIME type validation (not just extension)
   - File size limits (5MB max for images)
   - Secure filename generation (use `random_bytes()`, not `hash()` with predictable inputs)
   - Store outside webroot if possible

### 5.2 MEDIUM Priority (Implement Soon)

1. **Consistent Validation Rules**
   - Email validation: `valid_email`
   - Numeric fields: `numeric`
   - Required fields: `required`
   - Length checks: `min_length[n]`, `max_length[n]`

2. **Type Casting After Retrieval**
   ```php
   // Ensure correct data types
   $id = (int)$this->input->post('id', true);
   $amount = (float)$this->input->post('jumlah', true);
   ```

3. **Whitelist Validation for Enums**
   ```php
   // Validate status fields against allowed values
   $this->form_validation->set_rules('status', 'Status', 'required|in_list[pending,verified,rejected]');
   ```

### 5.3 LOW Priority (Code Quality)

1. **Add Error Logging for Failed Validation**
   ```php
   if (!$this->form_validation->run()) {
       log_message('error', 'Validation failed: ' . validation_errors());
       // Return error to user
   }
   ```

2. **Standardize Error Messages**
   - Use consistent error message format
   - Provide user-friendly messages in Indonesian

3. **Remove `htmlspecialchars()` from Non-Sensitive Contexts**
   - The XSS filter is sufficient for most cases
   - Reserve double-encoding for auth-related data only

---

## 6. OWASP Compliance Assessment

| OWASP Category | Status | Notes |
|----------------|--------|-------|
| A03:2021 – Injection | ⚠️ PARTIAL | XSS filtering enabled, but inconsistent use of `true` parameter |
| A05:2021 – Security Misconfiguration | ⚠️ PARTIAL | Form validation exists but not consistently applied |
| A07:2021 – Identification and Authentication Failures | ✅ COMPLIANT | Auth controller uses double encoding for credentials |
| A08:2021 – Software and Data Integrity Failures | ❌ UNKNOWN | Cannot verify without target files (file upload validation) |

---

## 7. Verification Checklist for Target Files

When Pembayaran.php, Orangtua.php, and Dataorangtua.php become available, verify:

- [ ] All `$this->input->post()` calls have `true` as second parameter
- [ ] All `$this->input->get()` calls have `true` as second parameter
- [ ] Form validation is loaded: `$this->load->library('form_validation')`
- [ ] All form inputs have validation rules defined
- [ ] File uploads validate: size, MIME type, dimensions
- [ ] Filenames use `random_bytes()` not `hash()` with predictable inputs
- [ ] Numeric inputs cast to correct types: `(int)`, `(float)`
- [ ] Status fields use `in_list[]` validation
- [ ] Unique checks implemented for add/edit scenarios
- [ ] Error messages returned in JSON format for AJAX requests

---

## 8. Blocker Status

**CONFIRMED BLOCKER:** Target controller files NOT FOUND

- `application/controllers/Pembayaran.php` - NOT FOUND
- `application/controllers/Orangtua.php` - NOT FOUND
- `application/controllers/Dataorangtua.php` - NOT FOUND

**Impact:**
- Cannot verify actual input validation implementation
- Cannot identify specific security vulnerabilities in the target files
- Can only document expected patterns based on existing codebase

**Recommended Next Steps:**
1. Locate source files in smartzha/main branch or other location
2. Merge files into this worktree
3. Re-run this review to verify actual implementation against documented patterns

---

## 9. Related Documentation

- **subtask-3-1-file-upload-security.md** - File upload security (especially for payment proofs)
- **subtask-3-2-csrf-protection-review.md** - CSRF protection on form submissions
- **subtask-2-1-controller-patterns.md** - Controller constructor and method patterns
- **subtask-2-2-model-patterns.md** - Model validation patterns

---

**Document Status:** ✅ COMPLETE
**Last Updated:** 2026-01-27
**Session:** 12
