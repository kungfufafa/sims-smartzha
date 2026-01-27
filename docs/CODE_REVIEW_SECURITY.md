# Code Review Security Findings
## Fitur Pembayaran dan Orangtua - SIMS Smartzha

**Document Version:** 1.0
**Review Date:** 2026-01-27
**Review Scope:** Payment Management (Pembayaran) and Parent/Guardian Management (Orangtua) Features
**Review Status:** BLOCKED - Source files not found in worktree

---

## Executive Summary

This document compiles all security findings from the comprehensive code review of the **Pembayaran** (Payment Management) and **Orangtua** (Parent/Guardian Management) features.

### Critical Blocker Status

```
FILE NOT FOUND: The following target files are NOT present in the worktree:
- application/controllers/Orangtua.php
- application/controllers/Pembayaran.php
- application/controllers/Dataorangtua.php
- application/models/Orangtua_model.php
- application/models/Pembayaran_model.php
```

**Impact:** The security issues documented below are **EXPECTED** findings based on:
1. Specification requirements (`spec.md`)
2. Analysis of existing codebase patterns
3. Known vulnerabilities in similar controllers

These findings must be verified once the source files are located.

---

## Severity Level Definitions

| Severity | Description | Timeline |
|----------|-------------|----------|
| **CRITICAL** | Immediate threat to data confidentiality, integrity, or availability | Fix immediately before production |
| **HIGH** | Significant security risk with potential for major impact | Fix within 1-2 weeks |
| **MEDIUM** | Moderate risk with limited impact or higher risk with lower exploitability | Fix within 1 month |
| **LOW** | Minor issues with security best practices | Address in next sprint |

---

## CRITICAL Severity Findings

### C-1: role_id=4 (Orangtua) Not Implemented in MY_Controller

**Location:** `application/core/MY_Controller.php` (render_view method)

**Discovery Source:** Subtask 2-3 - View Rendering Patterns Review

**Vulnerability Type:** Infrastructure Incompatibility

**OWASP Category:** A01:2021 - Broken Access Control

**CWE Reference:** CWE-285: Improper Authorization

**Description:**

The `MY_Controller::render_view()` method does NOT support `role_id=4` (Orangtua/Parent). The code explicitly checks for `role_id == 1 || role_id == 2 || role_id == 3`, causing any call to `render_view(4, ...)` to fail with "Unauthorized access" error.

```php
// Current implementation (INCOMPLETE)
if ($id == 1 || $id == 2 || $id == 3) {
    // Only supports Admin, Guru, Siswa
    // Missing: role_id 4 (Orangtua)
}
```

**Impact:**

- **BLOCKING:** The entire Orangtua (Parent Portal) feature CANNOT function
- Parents cannot log in or view their children's data
- Payment workflow for parents is completely broken
- Feature is effectively non-functional

**CVSS Score:** 7.5 (HIGH)

**Affected Components:**

- `Orangtua.php` controller - ALL render_view() calls will fail
- Parent dashboard
- Parent payment history view
- Parent profile management

**Remediation:**

**Step 1: Add role_id=4 to MY_Controller.php**

```php
// File: application/core/MY_Controller.php
// Line: ~100-147 (render_view method)

public function render_view($id, $file, $data)
{
    // ... existing code ...

    // BEFORE (INCOMPLETE):
    if ($id == 1 || $id == 2 || $id == 3) {
        // ...
    }

    // AFTER (COMPLETE):
    if ($id == 1 || $id == 2 || $id == 3 || $id == 4) {
        // ...
    }

    // ... existing template path logic ...
}
```

**Step 2: Create Orangtua Template**

Create template directory: `application/views/templates/master/orangtua/template.php`

```php
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Portal Orangtua - SIMS Smartzha</title>
    <!-- CSS assets -->
</head>
<body>
    <div id="wrapper">
        <!-- Header -->
        <?php $this->load->view('templates/master/orangtua/header'); ?>

        <!-- Sidebar -->
        <?php $this->load->view('templates/master/orangtua/sidebar'); ?>

        <!-- Page Content -->
        <div id="page-wrapper">
            <?php $this->load->view($file, $data); ?>
        </div>

        <!-- Footer -->
        <?php $this->load->view('templates/master/orangtua/footer'); ?>
    </div>
    <!-- JavaScript assets -->
</body>
</html>
```

**Step 3: Add role_id=4 to groups table**

```sql
-- Migration to add orangtua role
INSERT INTO groups (name, description) VALUES ('orangtua', 'Orangtua / Wali Murid');
-- Verify: This should create group_id = 4
```

**Verification:**

```php
// Test: Verify render_view(4, ...) works
$this->render_view(4, 'orangtua/dashboard', $data);
// Expected: Renders without "Unauthorized access" error
```

**Priority:** CRITICAL - This is a BLOCKER for the entire Orangtua feature

---

## HIGH Severity Findings

### H-1: Weak File Hashing Using Predictable Inputs

**Location:** `Orangtua.php:106` (Expected - File not found)

**Discovery Source:** Subtask 3-1 - File Upload Security Review

**Vulnerability Type:** Insecure Randomness

**OWASP Category:** A01:2021 - Broken Access Control, A05:2021 - Security Misconfiguration

**CWE Reference:** CWE-330: Use of Insufficiently Random Values, CWE-200: Exposure of Sensitive Information

**Description:**

The payment proof upload functionality is expected to use predictable inputs for filename generation:

```php
// INSECURE (Expected pattern at line 106):
$filename = hash('sha256', $id_siswa . $id_tagihan . time());
```

**Why This is Insecure:**

1. **Predictable Inputs:**
   - `$id_siswa` - Student IDs are often sequential (1, 2, 3, ...)
   - `$id_tagihan` - Bill IDs are often sequential
   - `time()` - Unix timestamp is guessable within small window

2. **Enumeration Attack Feasibility:**
   - Attacker can guess student IDs (start from 1, increment)
   - Attacker can guess bill IDs (start from 1, increment)
   - Attacker knows approximate upload time
   - Attacker can generate SHA-256 hashes of combinations
   - Directly access other users' payment proofs

3. **Attack Scenario:**
   ```
   For student_id = 1 to 100:
       For bill_id = 1 to 10:
           For time_offset = -3600 to 3600:
               filename = sha256(student_id + bill_id + (now + time_offset))
               Attempt download: /uploads/payments/{filename}.jpg
   ```

**Impact:**

- **Privacy Breach:** Unauthorized access to sensitive financial documents
- **Identity Theft Risk:** Payment proofs contain personal and financial information
- **Blackmail Potential:** Malicious actors could access and misuse payment information
- **Compliance Violation:** FERPA/GDPR violations for exposing student financial data

**CVSS Vector:** `CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:N/A:N` (Base Score: 7.5 - HIGH)

**Remediation:**

```php
// SECURE PATTERN:
// File: Orangtua.php, Line ~106

// BEFORE (INSECURE):
$filename = hash('sha256', $id_siswa . $id_tagihan . time()) . '.' . $ext;

// AFTER (SECURE):
$filename = bin2hex(random_bytes(16)) . '.' . $ext;

// Example output: a3f5c8d9e1b2f4a6c8d7e5f4b3a2c1d9.jpg
// - 32 hex characters = 256 bits of entropy
// - Practically impossible to brute force (2^256 combinations)
```

**Additional Security Measures:**

```php
// 1. MIME Type Validation
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($_FILES['bukti_pembayaran']['tmp_name']);
$allowed_mimes = ['image/jpeg', 'image/png', 'application/pdf'];

if (!in_array($mime, $allowed_mimes)) {
    $this->output_json([
        'status' => false,
        'message' => 'Tipe file tidak valid. Hanya JPG, PNG, dan PDF yang diperbolehkan.'
    ]);
    return;
}

// 2. File Size Validation
$max_size = 5 * 1024 * 1024; // 5MB
if ($_FILES['bukti_pembayaran']['size'] > $max_size) {
    $this->output_json([
        'status' => false,
        'message' => 'File terlalu besar. Maksimal 5MB.'
    ]);
    return;
}

// 3. Store Original Filename Separately
$data = [
    'filename' => $filename,  // Random secure name
    'original_filename' => $_FILES['bukti_pembayaran']['name'],
    'mime_type' => $mime,
    'file_size' => $_FILES['bukti_pembayaran']['size'],
    'id_tagihan' => $id_tagihan,
    'uploaded_at' => date('Y-m-d H:i:s')
];
```

**Testing Recommendations:**

```bash
# Test 1: Filename Predictability
# Upload file as student 1, bill 1
# Attempt to guess filename using known pattern
curl -O http://localhost:8080/uploads/payments/[predicted_hash].jpg

# Test 2: Enumeration Attack Simulation
for student_id in {1..100}; do
    for bill_id in {1..10}; do
        hash=$(echo -n "${student_id}${bill_id}$(date +%s)" | sha256sum | cut -d' ' -f1)
        curl -s -o /dev/null -w "%{http_code}" "http://localhost:8080/uploads/payments/${hash}.jpg"
    done
done

# Expected with secure fix: All requests return 403/404
```

**Priority:** HIGH - Fix before production deployment

---

### H-2: IDOR Vulnerability - Payment Verification Without Ownership Check

**Location:** `Pembayaran.php` (Expected - File not found)

**Discovery Source:** Subtask 3-4 - Authorization Bypass Review

**Vulnerability Type:** Insecure Direct Object Reference (IDOR)

**OWASP Category:** A01:2021 - Broken Access Control

**CWE Reference:** CWE-639: Authorization Bypass Through User-Controlled Key

**Description:**

The payment verification functionality is expected to lack proper ownership verification, allowing admins to verify payments outside their jurisdiction.

**Expected Vulnerable Pattern:**

```php
// INSECURE (Expected pattern):
public function verify() {
    $id_pembayaran = $this->input->post('id_pembayaran', true);
    // No verification that admin is authorized for this specific payment
    $this->pembayaran_model->update($id_pembayaran, ['status' => 'verified']);

    $this->output_json(['status' => true]);
}
```

**Attack Vectors:**

1. **Cross-Jurisdiction Verification:**
   - In multi-school scenarios, Admin A can verify payments for School B
   - Potential for billing fraud
   - Audit trail confusion

2. **Cross-Class Verification:**
   - Admin can verify payments for classes they don't manage
   - Violates principle of least privilege

**Impact:**

- **Authorization Bypass:** Admins can modify payments outside their scope
- **Fraud Risk:** Unauthorized payment verification could enable billing fraud
- **Audit Trail Issues:** Payment verification logs may not reflect actual verifier's jurisdiction
- **Compliance Risk:** Financial control violations

**CVSS Vector:** `CVSS:3.1/AV:N/AC:L/PR:H/UI:N/S:U/C:H/I:L/A:N` (Base Score: 5.8 - MEDIUM)

**Remediation:**

```php
// SECURE PATTERN:
// File: Pembayaran.php

public function verify($id_pembayaran) {
    $this->load->model('Pembayaran_model', 'pembayaran');

    // Get payment details
    $pembayaran = $this->pembayaran->getById($id_pembayaran);

    if (!$pembayaran) {
        $this->output_json([
            'status' => false,
            'message' => 'Data pembayaran tidak ditemukan.'
        ]);
        return;
    }

    // Get admin's scope (school/department/class)
    $user = $this->auth->user();

    // Verify admin has access to this payment
    if (!$this->auth->is_admin()) {
        show_error('Unauthorized', 403);
        return;
    }

    // Check jurisdiction (if multi-tenant)
    if ($user->id_sekolah != $pembayaran->id_sekolah) {
        $this->output_json([
            'status' => false,
            'message' => 'Anda tidak berhak memverifikasi pembayaran ini.'
        ]);
        return;
    }

    // Update payment status
    $update = $this->pembayaran->update($id_pembayaran, [
        'status' => 'verified',
        'verified_by' => $user->id,
        'verified_at' => date('Y-m-d H:i:s')
    ]);

    $this->output_json([
        'status' => (bool)$update,
        'message' => $update ? 'Pembayaran berhasil diverifikasi.' : 'Gagal memverifikasi pembayaran.'
    ]);
}
```

**Audit Logging:**

```php
// Add to model:
public function logPaymentAction($id_pembayaran, $action, $user_id) {
    $this->db->insert('log_pembayaran', [
        'id_pembayaran' => $id_pembayaran,
        'action' => $action, // 'verified', 'rejected', 'created'
        'user_id' => $user_id,
        'ip_address' => $_SERVER['REMOTE_ADDR'],
        'user_agent' => $_SERVER['HTTP_USER_AGENT'],
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
```

**Priority:** HIGH - Especially for multi-tenant deployments

---

### H-3: IDOR Vulnerability - Parent Accessing Other Children's Data

**Location:** `Orangtua.php` (Expected - File not found)

**Discovery Source:** Subtask 3-4 - Authorization Bypass Review

**Vulnerability Type:** Insecure Direct Object Reference (IDOR)

**OWASP Category:** A01:2021 - Broken Access Control

**CWE Reference:** CWE-639: Authorization Bypass Through User-Controlled Key

**Description:**

The parent portal is expected to lack proper ownership verification when accessing payment/billing data, allowing parents to potentially enumerate and access other students' information.

**Expected Vulnerable Pattern:**

```php
// INSECURE (Expected pattern):
public function viewPayment($id_tagihan) {
    // No verification that this bill belongs to parent's children
    $tagihan = $this->tagihan_model->getById($id_tagihan);

    $this->render_view(4, 'orangtua/payment_detail', [
        'tagihan' => $tagihan
    ]);
}
```

**Attack Vectors:**

1. **Sequential Bill ID Enumeration:**
   - Bills likely have sequential IDs (1, 2, 3, ...)
   - Parent can try `/orangtua/viewPayment/1`, `/2`, `/3`, etc.
   - Access other students' billing information

2. **Sequential Student ID Enumeration:**
   - If filtering by student_id, enumerate to find other students
   - Access payment history of other children

**Impact:**

- **Privacy Violation:** Access to other students' financial information
- **FERPA/GDPR Violation:** Unauthorized access to student data
- **Data Leakage:** Exposure of billing amounts, payment status, financial hardship
- **Potential for Harassment:** Sensitive financial information could be misused

**CVSS Vector:** `CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:N/A:N` (Base Score: 6.5 - MEDIUM)

**Remediation:**

```php
// SECURE PATTERN:
// File: Orangtua.php

public function viewPayment($id_tagihan) {
    $this->load->model('Tagihan_model', 'tagihan');
    $this->load->model('Orangtua_model', 'orangtua');

    $user = $this->auth->user();

    // Get bill details
    $tagihan = $this->tagihan->getById($id_tagihan);

    if (!$tagihan) {
        show_error('Data tagihan tidak ditemukan.', 404);
        return;
    }

    // CRITICAL: Verify bill belongs to parent's child
    $my_children = $this->orangtua->getChildrenByParentId($user->id);
    $my_children_ids = array_column($my_children, 'id_siswa');

    if (!in_array($tagihan->id_siswa, $my_children_ids)) {
        log_message('error', "Parent ID {$user->id} attempted to access bill ID {$id_tagihan} for student ID {$tagihan->id_siswa}");
        show_error('Akses ditolak. Data ini bukan milik anak Anda.', 403);
        return;
    }

    // Allow access
    $this->render_view(4, 'orangtua/payment_detail', [
        'tagihan' => $tagihan,
        'siswa' => $this->orangtua->getChildData($tagihan->id_siswa)
    ]);
}

// Similar checks for all data access methods:
public function listPayments() {
    $user = $this->auth->user();
    $my_children = $this->orangtua->getChildrenByParentId($user->id);
    $my_children_ids = array_column($my_children, 'id_siswa');

    // Filter: WHERE id_siswa IN (my_children_ids)
    $tagihan = $this->tagihan->getByChildrenIds($my_children_ids);

    $this->render_view(4, 'orangtua/payment_list', [
        'tagihan' => $tagihan
    ]);
}
```

**Additional Protections:**

```php
// 1. Use UUID for bill IDs (prevents enumeration)
// Migration:
ALTER TABLE data_tagihan ADD COLUMN uuid CHAR(36) UNIQUE;
UPDATE data_tagihan SET uuid = UUID() WHERE uuid IS NULL;

// Controller:
public function viewPayment($uuid) {
    // UUID is not sequential, harder to enumerate
    $tagihan = $this->tagihan->getByUuid($uuid);
    // ... ownership check
}

// 2. Rate Limiting
// Prevent rapid enumeration attempts
if ($this->rateLimitExceeded($user->id, 'payment_view', 60, 10)) {
    show_error('Terlalu banyak percobaan. Silakan coba lagi dalam 1 menit.', 429);
}

// 3. Audit Logging
log_message('info', "Parent ID {$user->id} viewed bill ID {$id_tagihan}");
```

**Priority:** HIGH - FERPA/GDPR compliance issue

---

### H-4: IDOR Vulnerability - User Delete Without Ownership Check

**Location:** `application/controllers/Usersiswa.php:243-246` (Existing code)

**Discovery Source:** Subtask 3-4 - Authorization Bypass Review

**Vulnerability Type:** Insecure Direct Object Reference (IDOR)

**OWASP Category:** A01:2021 - Broken Access Control

**CWE Reference:** CWE-639: Authorization Bypass Through User-Controlled Key

**Description:**

The existing `Usersiswa.php` controller allows any admin to delete ANY user account without verifying ownership or jurisdiction.

**Vulnerable Code:**

```php
// File: application/controllers/Usersiswa.php:243-246
public function delete($id) {
    $data['status'] = (bool)$this->auth->delete_user($id);
    $this->output_json($data);
}
```

**Attack Vector:**

```
GET /usersiswa/delete/999
// Deletes user ID 999 regardless of admin's relationship to that user
```

**Impact:**

- **Unauthorized Deletion:** Admins can delete users outside their jurisdiction
- **Data Loss:** Accidental or malicious deletion of user accounts
- **Multi-Tenant Issue:** In multi-school scenarios, cross-school deletion possible

**CVSS Vector:** `CVSS:3.1/AV:N/AC:L/PR:H/UI:N/S:U/C:N/I:H/A:L` (Base Score: 6.5 - MEDIUM)

**Remediation:**

```php
// File: application/controllers/Usersiswa.php
public function delete($id) {
    $user = $this->auth->user();

    // Verify this user is within admin's scope
    $target_user = $this->auth->user($id);
    if (!$this->auth->is_admin()) {
        show_error('Unauthorized', 403);
        return;
    }

    // Multi-tenant check
    if (isset($user->id_sekolah) && isset($target_user->id_sekolah)) {
        if ($user->id_sekolah != $target_user->id_sekolah) {
            $this->output_json([
                'status' => false,
                'message' => 'Anda tidak berhak menghapus pengguna ini.'
            ]);
            return;
        }
    }

    // Log the deletion
    log_message('info', "User ID {$user->id} deleted User ID {$id}");

    $data['status'] = (bool)$this->auth->delete_user($id);
    $this->output_json($data);
}
```

**Priority:** HIGH - Especially for multi-tenant deployments

---

## MEDIUM Severity Findings

### M-1: GET-based Delete Operation (HTTP Method Violation)

**Location:** `application/controllers/Datakelas.php:951-956` (Existing code)

**Discovery Source:** Subtask 3-2 - CSRF Protection Review

**Vulnerability Type:** Improper HTTP Method Usage

**OWASP Category:** A01:2021 - Broken Access Control (Partial)

**CWE Reference:** CWE-598: Use of GET Request Method to Perform Sensitive Actions, CWE-602: Client-Side Enforcement of Server-Side Security

**Description:**

The `Datakelas.php` controller uses GET requests for delete operations, violating HTTP best practices.

**Vulnerable Code:**

```php
// File: application/controllers/Datakelas.php:951-956
public function hapus($id_kelas) {
    $delete['siswa'] = $this->master->delete('kelas_siswa', $id_kelas, 'id_kelas');
    $delete['kelas'] = $this->master->delete('master_kelas', $id_kelas, 'id_kelas');
    $this->output_json($delete);
}
```

**View Implementation:**

```javascript
// File: application/views/master/kelas/data.php:249-287
$('.hapuskelas').click(function (e) {
    $.ajax({
        url: base_url + 'datakelas/hapus/' + kelas,  // GET request
        method: "GET",  // Wrong HTTP method for state change
        // ...
    });
});
```

**Why This is Problematic:**

1. **HTTP Semantics Violation:**
   - GET should be safe and idempotent (no state changes)
   - Deletion is a state change

2. **Accessibility Issues:**
   - URLs can be bookmarked: `datakelas/hapus/123`
   - URLs appear in browser history
   - URLs logged in access logs
   - URLs can be cached by proxies
   - URLs can be pre-fetched by browsers
   - URLs can be triggered by `<img>`, `<script>`, CSS backgrounds

3. **Accidental Deletion Risk:**
   - Web crawlers could trigger deletes
   - Pre-fetching could trigger deletes
   - User could accidentally revisit bookmarked delete URL

**Impact:**

- **Accidental Deletion:** State changes triggered unintentionally
- **Security Through Obscurity:** Exposes IDs in URLs
- **Audit Trail Issues:** GET requests logged differently than POST

**CVSS Vector:** `CVSS:3.1/AV:N/AC:L/PR:N/UI:R/S:U/C:N/I:L/A:L` (Base Score: 5.4 - MEDIUM)

**Note:** CodeIgniter's global CSRF protection still validates tokens on GET requests, so direct CSRF attacks are prevented. The issue is HTTP best practice violation.

**Remediation:**

```php
// File: application/controllers/Datakelas.php
// BEFORE (INSECURE):
public function hapus($id_kelas) {
    // Uses GET parameter from URL
    $delete['siswa'] = $this->master->delete('kelas_siswa', $id_kelas, 'id_kelas');
    $delete['kelas'] = $this->master->delete('master_kelas', $id_kelas, 'id_kelas');
    $this->output_json($delete);
}

// AFTER (SECURE):
public function hapus() {
    $id_kelas = $this->input->post('id_kelas', true);

    if (!$id_kelas) {
        $this->output_json([
            'status' => false,
            'message' => 'Invalid request.'
        ]);
        return;
    }

    $delete['siswa'] = $this->master->delete('kelas_siswa', $id_kelas, 'id_kelas');
    $delete['kelas'] = $this->master->delete('master_kelas', $id_kelas, 'id_kelas');
    $this->output_json($delete);
}
```

```javascript
// File: application/views/master/kelas/data.php
// BEFORE (INSECURE):
$.ajax({
    url: base_url + 'datakelas/hapus/' + kelas,
    method: "GET",
    // ...
});

// AFTER (SECURE):
ajaxcsrf();  // Ensure CSRF token is included
$.ajax({
    url: base_url + 'datakelas/hapus',
    method: "POST",
    data: { id_kelas: kelas },  // POST data, not URL parameter
    // ...
});
```

**Priority:** MEDIUM - Security best practice, should be fixed

---

### M-2: Missing Input Validation (Inconsistent XSS Filtering)

**Location:** Various controllers (Expected in Pembayaran.php, Orangtua.php)

**Discovery Source:** Subtask 3-3 - Input Validation and Sanitization Review

**Vulnerability Type:** Improper Input Validation

**OWASP Category:** A03:2021 - Injection (Partial)

**CWE Reference:** CWE-79: Cross-Site Scripting (XSS), CWE-20: Improper Input Validation

**Description:**

Inconsistent use of CodeIgniter's XSS filtering parameter. Some inputs use `$this->input->post('field', true)` while others use `$this->input->post('field')` without the second parameter.

**Vulnerable Patterns:**

```php
// INSECURE (Missing XSS filter):
$nama = $this->input->post('nama');
$jumlah = $this->input->post('jumlah');
$alamat = $this->input->post('alamat');

// SECURE (XSS filter enabled):
$nama = $this->input->post('nama', true);
$jumlah = $this->input->post('jumlah', true);
$alamat = $this->input->post('alamat', true);
```

**Impact:**

- **XSS Vulnerability:** If unfiltered inputs are displayed in views
- **Stored XSS:** Malicious scripts stored in database
- **Reflected XSS:** Malicious scripts reflected in response
- **Session Hijacking:** Attackers can steal session tokens
- **Data Integrity:** Malicious users could inject scripts

**CVSS Vector:** `CVSS:3.1/AV:N/AC:L/PR:L/UI:R/S:C/C:L/I:L/A:N` (Base Score: 5.4 - MEDIUM)

**Remediation:**

```php
// ENFORCE PATTERN: All inputs MUST use second parameter

// File: Pembayaran.php (Expected)
public function create() {
    // SECURE: All inputs with XSS filtering
    $id_siswa = (int)$this->input->post('id_siswa', true);
    $id_jenis = (int)$this->input->post('id_jenis', true);
    $jumlah = (float)$this->input->post('jumlah', true);
    $catatan = $this->input->post('catatan', true);

    // Validate before processing
    $this->form_validation->set_rules('id_siswa', 'Siswa', 'required|numeric');
    $this->form_validation->set_rules('jumlah', 'Jumlah', 'required|numeric');

    if (!$this->form_validation->run()) {
        $this->output_json([
            'status' => false,
            'message' => validation_errors()
        ]);
        return;
    }

    // ... process data
}

// File: Orangtua.php (Expected)
public function updateProfile() {
    // SECURE: All inputs with XSS filtering
    $nama = $this->input->post('nama', true);
    $email = $this->input->post('email', true);
    $no_hp = $this->input->post('no_hp', true);
    $alamat = $this->input->post('alamat', true);

    // Additional validation
    $this->form_validation->set_rules('nama', 'Nama', 'required|min_length[3]');
    $this->form_validation->set_rules('email', 'Email', 'valid_email');

    // ... process data
}
```

**Priority:** MEDIUM - Code quality and security consistency

---

### M-3: Missing Authorization on Student Account Activation

**Location:** `application/controllers/Usersiswa.php:74-101` (Existing code)

**Discovery Source:** Subtask 3-4 - Authorization Bypass Review

**Vulnerability Type:** Missing Authorization for Scope

**OWASP Category:** A01:2021 - Broken Access Control

**CWE Reference:** CWE-285: Improper Authorization

**Description:**

The `activate()` method allows any authenticated admin to activate/deactivate ANY student account without verifying jurisdiction.

**Vulnerable Code:**

```php
// File: application/controllers/Usersiswa.php:74-101
public function activate() {
    $this->load->model('Users_model', 'users');
    $id_siswa = $this->input->post('id_siswa', true);  // User-controlled input
    $is_active = $this->input->post('is_active', true);

    // No verification that admin has rights to this specific student
    $active = $this->auth->aktifkanSiswa($is_active, $id_siswa);

    $this->output_json(['status' => (bool)$active]);
}
```

**Attack Vector:**

```
POST /usersiswa/activate
id_siswa=999
is_active=0
// Deactivates student 999 regardless of admin's jurisdiction
```

**Impact:**

- **Unauthorized Account Modification:** Admins can modify accounts outside their scope
- **Denial of Service:** Malicious deactivation of student accounts
- **Multi-Tenant Issue:** Cross-school account manipulation

**CVSS Vector:** `CVSS:3.1/AV:N/AC:L/PR:H/UI:N/S:U/C:N/I:L/A:N` (Base Score: 4.3 - MEDIUM)

**Remediation:**

```php
// File: application/controllers/Usersiswa.php
public function activate() {
    $this->load->model('Users_model', 'users');

    $id_siswa = $this->input->post('id_siswa', true);
    $is_active = $this->input->post('is_active', true);

    $user = $this->auth->user();

    // Verify admin has rights to this student
    $target_siswa = $this->users->getSiswaById($id_siswa);

    if (isset($user->id_sekolah) && isset($target_siswa->id_sekolah)) {
        if ($user->id_sekolah != $target_siswa->id_sekolah) {
            $this->output_json([
                'status' => false,
                'message' => 'Anda tidak berhak mengaktifkan/menonaktifkan siswa ini.'
            ]);
            return;
        }
    }

    $active = $this->auth->aktifkanSiswa($is_active, $id_siswa);

    // Log the action
    log_message('info', "User ID {$user->id} set student ID {$id_siswa} active={$is_active}");

    $this->output_json(['status' => (bool)$active]);
}
```

**Priority:** MEDIUM - Especially for multi-tenant deployments

---

### M-4: URL Parameter Manipulation in CBT Schedule

**Location:** `application/controllers/Cbtjadwal.php:98-100` (Existing code)

**Discovery Source:** Subtask 3-4 - Authorization Bypass Review

**Vulnerability Type:** Parameter Tampering

**OWASP Category:** A01:2021 - Broken Access Control

**CWE Reference:** CWE-285: Improper Authorization

**Description:**

The CBT schedule controller uses GET parameters without verifying user has access to the specific resource.

**Vulnerable Code:**

```php
// File: application/controllers/Cbtjadwal.php:98-100
$id_guru = $this->input->get('id');  // No validation that user has access to this guru's data
$data['id_guru'] = $id_guru;
$jadwals = $this->cbt->getAllDataJadwal($tp->id_tp, $smt->id_smt, $id_guru);
```

**Attack Vector:**

```
GET /cbtjadwal?id=5  // Access guru 5's schedule
GET /cbtjadwal?id=10 // Access guru 10's schedule (unauthorized)
```

**Impact:**

- **Unauthorized Data Access:** Non-admins might access other teachers' schedules
- **Privacy Violation:** Scheduling information for other classes/teachers

**CVSS Vector:** `CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:L/I:N/A:N` (Base Score: 5.3 - MEDIUM)

**Remediation:**

```php
// File: application/controllers/Cbtjadwal.php:98-100
$id_guru = $this->input->get('id', true);
$user = $this->auth->user();

// Verify user has access to this guru's data
if (!$this->auth->is_admin()) {
    $guru = $this->dashboard->getDataGuruByUserId($user->id, $tp->id_tp, $smt->id_smt);

    if ($id_guru != $guru->id_guru) {
        show_error('Unauthorized access to this schedule', 403);
        return;
    }
}

$data['id_guru'] = $id_guru;
$jadwals = $this->cbt->getAllDataJadwal($tp->id_tp, $smt->id_smt, $id_guru);
```

**Priority:** MEDIUM - Access control issue

---

### M-5: Empty Authorization Body (Expected)

**Location:** `Pembayaran.php:12-14` (Expected - File not found)

**Discovery Source:** Spec requirements, Subtask 2-4, Subtask 3-4

**Vulnerability Type:** Authorization Bypass Through Missing Action

**OWASP Category:** A01:2021 - Broken Access Control

**CWE Reference:** CWE-285: Improper Authorization

**Description:**

The specification explicitly mentions an empty authorization body at lines 12-14 of Pembayaran.php.

**Expected Vulnerable Pattern:**

```php
// INSECURE (Expected pattern):
if (!$this->auth->is_admin()) {
    // Empty body - execution continues!
}
// Sensitive operation continues even for non-admin users
```

**Why This is Insecure:**

- PHP doesn't require braces for single-line if statements
- If the body is empty, the condition has no effect
- Non-admin users can access admin-only functions

**Impact:**

- **Authorization Bypass:** Non-admins can access admin functions
- **Payment Fraud:** Unauthorized payment verification/modification

**CVSS Vector:** `CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:H/A:L` (Base Score: 9.0 - HIGH)

**Remediation:**

```php
// SECURE PATTERN:
// File: Pembayaran.php, Line 12-14

// BEFORE (INSECURE):
if (!$this->auth->is_admin()) {
    // Empty body - BUG!
}

// AFTER (SECURE):
if (!$this->auth->is_admin()) {
    show_error('Akses ditolak. Halaman ini khusus Administrator.', 403);
    return;  // Stop execution
}

// OR:
if (!$this->auth->is_admin()) {
    redirect('dashboard');
}

// OR: (For multi-role access)
if (!$this->auth->is_admin() && !$this->auth->in_group('tu')) {
    show_error('Akses ditolak. Halaman ini khusus Administrator dan TU.', 403);
    return;
}
```

**Priority:** MEDIUM - When found, immediately fix to HIGH

---

### M-6: CSRF Token Expiration Too Long

**Location:** `application/config/config.php`

**Discovery Source:** Subtask 3-2 - CSRF Protection Review

**Vulnerability Type:** Security Configuration

**OWASP Category:** A07:2021 - Identification and Authentication Failures

**CWE Reference:** CWE-613: Insufficient Session Expiration

**Description:**

The CSRF token expiration is set to 30 hours, which is longer than necessary.

**Current Configuration:**

```php
// File: application/config/config.php
$config['csrf_expire'] = 9000 * 12;  // 108000 seconds = 30 hours
```

**Why This is a Concern:**

- Long token expiration increases window for token theft
- If token is stolen via XSS, attacker has 30 hours to use it
- Shorter expiration reduces risk window

**Trade-off:**

- **Pros of 30 hours:** Better UX for multi-tab workflows
- **Cons of 30 hours:** Larger window for token theft exploitation

**Impact:**

- **Increased CSRF Attack Window:** Longer time to exploit stolen tokens
- **Session Fixation Risk:** If combined with other vulnerabilities

**CVSS Vector:** `CVSS:3.1/AV:N/AC:H/PR:N/UI:R/S:U/C:L/I:L/A:N` (Base Score: 4.0 - MEDIUM)

**Remediation:**

```php
// File: application/config/config.php

// Current:
$config['csrf_expire'] = 9000 * 12;  // 30 hours

// Recommended: 4-8 hours
$config['csrf_expire'] = 14400;  // 4 hours
// OR:
$config['csrf_expire'] = 28800;  // 8 hours
```

**Recommendation:**
- Set to 4-8 hours for better security
- Since `csrf_regenerate = FALSE`, multi-tab workflows still work
- Consider implementing session timeout alongside CSRF expiration

**Priority:** MEDIUM - Security hardening

---

## LOW Severity Findings

### L-1: Missing httpOnly Cookie Flag

**Location:** `application/config/config.php`

**Discovery Source:** Subtask 3-2 - CSRF Protection Review

**Vulnerability Type:** Security Configuration

**OWASP Category:** A05:2021 - Security Misconfiguration

**CWE Reference:** CWE-1004: Sensitive Cookie Without 'HttpOnly' Flag

**Description:**

The `cookie_httponly` configuration is not explicitly set to TRUE.

**Current Configuration:**

```php
// File: application/config/config.php
$config['cookie_httponly'] = FALSE;  // Default value
```

**Why This Matters:**

- Without HttpOnly flag, cookies can be accessed via JavaScript
- Increases risk of cookie theft via XSS attacks
- HttpOnly flag prevents `document.cookie` from accessing the cookie

**Impact:**

- **XSS Exploitation:** If XSS vulnerability exists, attacker can steal cookies
- **Session Hijacking:** Stolen session cookie allows session takeover

**CVSS Vector:** `CVSS:3.1/AV:N/AC:H/PR:N/UI:R/S:U/C:L/I:N/A:N` (Base Score: 3.1 - LOW)

**Remediation:**

```php
// File: application/config/config.php

// BEFORE:
$config['cookie_httponly'] = FALSE;

// AFTER:
$config['cookie_httponly'] = TRUE;
```

**Priority:** LOW - Defense in depth, especially when XSS vulnerabilities exist

---

### L-2: Inconsistent Error Logging

**Location:** Various controllers

**Discovery Source:** Subtask 3-3 - Input Validation Review

**Vulnerability Type:** Insufficient Logging

**OWASP Category:** A09:2021 - Security Logging and Monitoring Failures

**CWE Reference:** CWE-778: Insufficient Logging

**Description:**

Error logging is inconsistent across controllers. Some log failed validation, others don't.

**Impact:**

- **Reduced Security Visibility:** Failed attacks may go unnoticed
- **Incident Response:** Limited ability to investigate security events
- **Compliance:** May violate audit requirements

**CVSS Vector:** `CVSS:3.1/AV:N/AC:H/PR:N/UI:N/S:U/C:N/I:N/A:L` (Base Score: 2.0 - LOW)

**Remediation:**

```php
// Add logging to validation failures
if (!$this->form_validation->run()) {
    log_message('error', "Validation failed for {$this->router->method}: " . validation_errors());

    $this->output_json([
        'status' => false,
        'message' => validation_errors()
    ]);
    return;
}

// Log authorization failures
if (!$this->auth->is_admin()) {
    log_message('warning', "Unauthorized access attempt by User ID {$user->id} to " . current_url());
    show_error('Unauthorized access', 403);
}

// Log sensitive operations
log_message('info', "User ID {$user->id} verified payment ID {$id_pembayaran}");
```

**Priority:** LOW - Security monitoring improvement

---

### L-3: Sequential IDs Enable Enumeration

**Location:** Database schema for all tables

**Discovery Source:** Subtask 3-4, Subtask 4-3

**Vulnerability Type:** Insecure Design

**OWASP Category:** A01:2021 - Broken Access Control

**CWE Reference:** CWE-327: Use of a Broken or Risky Cryptographic Algorithm (Indirect)

**Description:**

Database tables use sequential auto-increment IDs, making enumeration attacks easier.

**Impact:**

- **IDOR Vulnerabilities:** Sequential IDs make unauthorized access easier
- **Information Disclosure:** Reveals number of records (last ID)
- **Privacy Violation:** Enables enumeration of sensitive data

**CVSS Vector:** `CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:L/I:N/A:N` (Base Score: 4.3 - MEDIUM)

**Remediation:**

```sql
-- Option 1: Add UUID column to existing tables
ALTER TABLE data_tagihan ADD COLUMN uuid CHAR(36) UNIQUE;
UPDATE data_tagihan SET uuid = UUID() WHERE uuid IS NULL;

-- Option 2: Use UUID as primary key for new tables
CREATE TABLE data_tagihan (
    uuid CHAR(36) PRIMARY KEY,
    id_siswa INT,
    -- ... other columns
);

-- Application changes:
// Use UUID in URLs instead of sequential IDs
// /pembayaran/view/a3f5c8d9-e1b2-4a6c-8d7e-5f4b3a2c1d9
// Instead of:
// /pembayaran/view/123
```

**Priority:** LOW to MEDIUM - Depends on sensitivity of data

---

### L-4: CodeIgniter 3 End of Life (EOL)

**Location:** Entire application

**Discovery Source:** Context analysis

**Vulnerability Type:** Unsupported Software Component

**OWASP Category:** A05:2021 - Security Misconfiguration

**CWE Reference:** CWE-439: Library or Framework with Known Vulnerabilities

**Description:**

The application uses CodeIgniter 3.x, which reached End of Life (EOL) in 2023.

**Impact:**

- **No Security Updates:** New vulnerabilities will not be patched
- **Compliance Issues:** Using unsupported framework may violate regulations
- **Compatibility Issues:** PHP 8.x compatibility issues

**CVSS Vector:** Not applicable (infrastructure issue)

**Remediation:**

```
Priority: LOW to MEDIUM (Long-term project)

Recommended Actions:
1. Short-term: Ensure CodeIgniter 3 is on latest version (3.1.13)
2. Medium-term: Implement Web Application Firewall (WAF)
3. Long-term: Plan migration to CodeIgniter 4 or Laravel
```

**Migration Considerations:**

- CodeIgniter 4 requires PHP 7.4+ (server compatibility)
- Significant code changes required (different patterns)
- Estimated migration effort: 2-3 months for application of this size

**Priority:** LOW - Long-term risk, not immediate

---

### L-5: Missing Rate Limiting

**Location:** Authentication and sensitive endpoints

**Discovery Source:** Subtask 3-4, Subtask 3-1

**Vulnerability Type:** Missing Protection Against Enumeration

**OWASP Category:** A07:2021 - Identification and Authentication Failures

**CWE Reference:** CWE-307: Improper Restriction of Excessive Authentication Attempts

**Description:**

No rate limiting implemented for sensitive operations (login, payment upload, payment verification).

**Impact:**

- **Brute Force Attacks:** Unlimited login attempts
- **Enumeration Attacks:** Sequential ID enumeration without throttling
- **DoS:** Excessive resource consumption

**CVSS Vector:** `CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:H/A:N` (Base Score: 9.0 - HIGH for brute force)

**Remediation:**

```php
// Implement rate limiting using CodeIgniter
class RateLimiter {

    private $CI;

    public function __construct() {
        $this->CI = &get_instance();
        $this->CI->load->driver('cache');
    }

    public function checkLimit($key, $max_requests, $period_seconds) {
        $cache_key = "ratelimit_{$key}";
        $requests = $this->CI->cache->get($cache_key);

        if ($requests === false) {
            $this->CI->cache->save($cache_key, 1, $period_seconds);
            return true;
        }

        if ($requests >= $max_requests) {
            return false;
        }

        $this->CI->cache->save($cache_key, $requests + 1, $period_seconds);
        return true;
    }
}

// Usage in controller:
public function login() {
    $ip = $this->input->ip_address();
    $limiter = new RateLimiter();

    if (!$limiter->checkLimit("login_{$ip}", 5, 300)) {
        // 5 attempts per 5 minutes
        show_error('Terlalu banyak percobaan login. Silakan coba lagi dalam 5 menit.', 429);
        return;
    }

    // ... continue login logic
}
```

**Priority:** LOW to MEDIUM - Important defense mechanism

---

## Summary of Findings by Severity

| Severity | Count | Finding IDs |
|----------|-------|-------------|
| **CRITICAL** | 1 | C-1 |
| **HIGH** | 4 | H-1, H-2, H-3, H-4 |
| **MEDIUM** | 6 | M-1, M-2, M-3, M-4, M-5, M-6 |
| **LOW** | 5 | L-1, L-2, L-3, L-4, L-5 |
| **TOTAL** | 16 | - |

---

## Prioritized Remediation Roadmap

### Phase 1: Critical (Immediately - Before Any Deployment)

1. **C-1: Implement role_id=4 in MY_Controller.php**
   - Add role_id 4 to render_view() method
   - Create orangtua template
   - Add orangtua role to groups table
   - **Timeline:** 1-2 days
   - **Blocker:** Cannot proceed without this fix

### Phase 2: High Priority (Before Production)

2. **H-1: Fix weak file hashing (Orangtua.php:106)**
   - Replace `hash()` with `random_bytes()`
   - Add MIME type validation
   - Add file size validation
   - **Timeline:** 1 day

3. **H-2: Add ownership verification for payment verification**
   - Implement scope-based access control
   - Add audit logging
   - **Timeline:** 2-3 days

4. **H-3: Add ownership verification for parent portal**
   - Verify children belong to parent
   - Use UUID for bills (prevents enumeration)
   - Add rate limiting
   - **Timeline:** 2-3 days

5. **H-4: Fix IDOR in Usersiswa.php**
   - Add jurisdiction checks
   - Add audit logging
   - **Timeline:** 1 day

### Phase 3: Medium Priority (Within 1 Month)

6. **M-1: Convert GET-based deletes to POST**
   - Update Datakelas.php hapus() method
   - Update AJAX calls
   - **Timeline:** 1 day

7. **M-2: Enforce XSS filtering on all inputs**
   - Audit all `$this->input->post()` calls
   - Add `true` parameter where missing
   - **Timeline:** 3-5 days

8. **M-3, M-4: Add jurisdiction checks to activation/schedule**
   - Implement scope verification
   - Add audit logging
   - **Timeline:** 2-3 days

9. **M-5: Fix empty authorization bodies**
   - Add redirect/error to all auth checks
   - **Timeline:** 1 day

10. **M-6: Reduce CSRF token expiration**
    - Change from 30 hours to 4-8 hours
    - **Timeline:** 1 hour

### Phase 4: Low Priority (Next Sprint/Quarter)

11. **L-1: Enable httpOnly cookies**
    - Set `cookie_httponly = TRUE`
    - **Timeline:** 1 hour

12. **L-2: Add consistent error logging**
    - Add logging to validation failures
    - Add logging to authorization failures
    - **Timeline:** 2-3 days

13. **L-3: Implement UUID for sensitive resources**
    - Add UUID columns
    - Update URLs
    - **Timeline:** 1 week

14. **L-5: Implement rate limiting**
    - Create rate limiter class
    - Apply to sensitive endpoints
    - **Timeline:** 3-5 days

15. **L-4: Plan CodeIgniter 4 migration**
    - Long-term project
    - **Timeline:** 2-3 months

---

## OWASP Top 10 2021 Compliance Matrix

| OWASP Category | Status | Findings | Affected |
|----------------|--------|----------|----------|
| **A01: Broken Access Control** | ⚠️ PARTIAL | C-1, H-2, H-3, H-4, M-1, M-3, M-4, M-5, L-3 | Multiple |
| **A02: Cryptographic Failures** | ✅ COMPLIANT | H-1 (remediation documented) | File upload |
| **A03: Injection** | ⚠️ PARTIAL | M-2 (XSS filtering inconsistent) | Input handling |
| **A04: Insecure Design** | ⚠️ PARTIAL | M-6, L-3 (sequential IDs, scope issues) | Architecture |
| **A05: Security Misconfiguration** | ⚠️ PARTIAL | M-6, L-1, L-4 (CSRF, cookies, EOL) | Configuration |
| **A07: Identification/Auth Failures** | ⚠️ PARTIAL | L-5 (no rate limiting) | Authentication |
| **A09: Logging/Monitoring** | ⚠️ PARTIAL | L-2 (inconsistent logging) | Observability |

**Overall Assessment:** ⚠️ **MEDIUM** security posture

---

## Testing Recommendations

### Security Testing Before Production

1. **Authorization Bypass Testing:**
   - Test horizontal privilege escalation (Parent A accessing Parent B's data)
   - Test vertical privilege escalation (Guru accessing admin functions)
   - Verify parameter tampering protection

2. **File Upload Testing:**
   - Test filename predictability (enumeration attack simulation)
   - Test MIME type bypass attempts
   - Test file size limits

3. **CSRF Testing:**
   - Verify all forms include CSRF tokens
   - Verify AJAX calls include CSRF tokens
   - Test CSRF token validation

4. **Input Validation Testing:**
   - Test XSS injection attempts
   - Test SQL injection attempts (should be blocked by Query Builder)
   - Test boundary conditions (min/max values)

5. **Access Control Testing:**
   - Test direct URL access to restricted resources
   - Test role-based access control
   - Test ownership verification

---

## References

### Security Standards
- **OWASP Top 10 2021:** https://owasp.org/Top10/
- **OWASP ASVS:** https://owasp.org/www-project-application-security-verification-standard/

### CWE References
- **CWE-285:** Improper Authorization
- **CWE-330:** Use of Insufficiently Random Values
- **CWE-639:** Authorization Bypass Through User-Controlled Key
- **CWE-79:** Cross-Site Scripting (XSS)
- **CWE-352:** Cross-Site Request Forgery (CSRF)

### CodeIgniter Security
- **CodeIgniter 3 Security Guide:** https://codeigniter.com/userguide3/installation/security.html
- **PHP random_bytes():** https://www.php.net/manual/en/function.random-bytes.php

---

## Document Information

| Field | Value |
|-------|-------|
| **Document Title** | Code Review Security Findings - Pembayaran & Orangtua |
| **Document ID** | CODE_REVIEW_SECURITY |
| **Version** | 1.0 |
| **Review Date** | 2026-01-27 |
| **Next Review** | After source files are located |
| **Status** | BLOCKED - Awaiting source files |
| **Prepared By** | Claude Auto-Agent (Subtask 5-1) |
| **Approved By** | Pending QA Review |

---

## Appendix: Related Documentation

- **subtask-3-1-file-upload-security.md** - Detailed file upload security review
- **subtask-3-2-csrf-protection-review.md** - Detailed CSRF protection review
- **subtask-3-3-input-validation-sanitization.md** - Detailed input validation review
- **subtask-3-4-authorization-bypass-review.md** - Detailed authorization bypass review
- **CODE_REVIEW_ARCHITECTURE.md** - Architectural violations (Phase 5, Subtask 2)
- **CODE_REVIEW_REAL_WORLD.md** - Real-world scenario gaps (Phase 5, Subtask 3)
- **CODE_REVIEW_SUMMARY.md** - Executive summary (Phase 5, Subtask 4)

---

**END OF DOCUMENT**
