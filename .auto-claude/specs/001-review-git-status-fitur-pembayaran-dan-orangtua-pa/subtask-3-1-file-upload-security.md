# Subtask 3-1: File Upload Security Review - Orangtua.php:106

**Status:** BLOCKED - Source file not found
**Date:** 2026-01-27
**Reviewer:** Claude Auto-Agent

## Summary

This subtask reviews file upload security in `Orangtua.php` at line 106. The expected vulnerability is the use of predictable inputs in hash() function instead of cryptographically secure `random_bytes()` for generating filenames.

## Critical Blocker

```
FILE NOT FOUND: application/controllers/Orangtua.php
```

The target file does not exist in the current worktree. This is a continuation of the blocker identified in subtask-1-1, subtask-1-2, subtask-1-3, and subtask-1-4.

## Expected Security Vulnerability (Based on Spec)

According to the specification (`spec.md` line 82, 169-175), the following security issue is expected at line 106:

### Insecure Pattern (Expected)

```php
// INSECURE (current pattern in Orangtua.php:106)
$filename = hash('sha256', $id_siswa . $id_tagihan . time());
```

### Why This is Insecure

1. **Predictable Inputs**: The filename is derived from:
   - `$id_siswa` - User ID, possibly sequential or enumerable
   - `$id_tagihan` - Bill ID, likely sequential or enumerable
   - `time()` - Unix timestamp, guessable within small window

2. **Enumeration Attack**: An attacker could:
   - Guess valid student IDs (often sequential starting from 1)
   - Guess valid bill IDs (often sequential starting from 1)
   - Combine with time() approximation (upload time is often known)
   - Enumerate possible SHA-256 hashes to find uploaded files

3. **Unauthorized Access**: If directory listing is enabled or weak permissions exist:
   - Attacker could download other users' payment proofs
   - Privacy breach exposing sensitive financial documents
   - Potential for blackmail or identity theft

4. **Collision Probability**: While SHA-256 is a good hash function:
   - Input space is small (student_id × bill_id × time_window)
   - If multiple uploads occur in same second, collisions possible
   - Predictable pattern reduces effective entropy

### Secure Pattern (Recommended)

```php
// SECURE (recommended)
$filename = bin2hex(random_bytes(16)) . '.' . $ext;
```

### Why This is Secure

1. **Cryptographically Secure**: `random_bytes()` uses:
   - CSPRNG (Cryptographically Secure Pseudo-Random Number Generator)
   - System entropy sources (/dev/urandom on Unix, CryptGenRandom on Windows)
   - Minimum 256 bits of entropy (16 bytes × 8 bits/byte)

2. **Unpredictable**: 16 random bytes = 32 hex characters:
   - 2^256 possible combinations
   - Practically impossible to brute force
   - No relationship to student ID or bill ID

3. **Collision Resistant**: With 256-bit entropy:
   - Birthday paradox: 2^128 attempts needed for 50% collision chance
   - For all practical purposes, collisions impossible

## Additional File Upload Security Considerations

Beyond filename generation, the following should also be reviewed:

### 1. MIME Type Validation

```php
// INSECURE: Trust file extension
$allowed = ['jpg', 'jpeg', 'png', 'pdf'];
$ext = pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);

// SECURE: Validate actual MIME type
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($_FILES['file']['tmp_name']);
$allowed_mimes = ['image/jpeg', 'image/png', 'application/pdf'];
```

### 2. File Size Limits

```php
// Check file size (max 5MB)
$max_size = 5 * 1024 * 1024;
if ($_FILES['file']['size'] > $max_size) {
    show_error('File too large. Maximum 5MB allowed.');
}
```

### 3. Storage Location Security

```php
// Store outside web root if possible
$upload_path = FCPATH . '../uploads/payments/';

// OR use .htaccess to prevent direct access
// Deny from all in uploads directory, serve through controller
```

### 4. File Content Scanning

```php
// Consider using ClamAV or similar for malware scanning
// especially if files will be downloaded by admins
```

## Remediation Steps

When `Orangtua.php` is found, apply these changes:

### Step 1: Update Filename Generation (Line ~106)

```php
// BEFORE (INSECURE):
$filename = hash('sha256', $id_siswa . $id_tagihan . time());

// AFTER (SECURE):
$filename = bin2hex(random_bytes(16)) . '.' . $ext;
```

### Step 2: Add MIME Type Validation

```php
// Validate MIME type
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($_FILES['bukti_pembayaran']['tmp_name']);

$allowed_mimes = [
    'image/jpeg',
    'image/png',
    'application/pdf'
];

if (!in_array($mime, $allowed_mimes)) {
    $this->output_json([
        'status' => false,
        'message' => 'Invalid file type. Only JPG, PNG, and PDF allowed.'
    ]);
    return;
}
```

### Step 3: Add File Size Validation

```php
// Check file size (max 5MB)
$max_size = 5 * 1024 * 1024; // 5MB in bytes
if ($_FILES['bukti_pembayaran']['size'] > $max_size) {
    $this->output_json([
        'status' => false,
        'message' => 'File terlalu besar. Maksimal 5MB.'
    ]);
    return;
}
```

### Step 4: Store Original Filename Separately

If needed for display, store original filename in database:

```php
// In model: add column 'original_filename'
// Store for user-friendly display
$data = [
    'filename' => $filename,  // Random secure name
    'original_filename' => $_FILES['bukti_pembayaran']['name'],  // Original name
    'mime_type' => $mime,
    'file_size' => $_FILES['bukti_pembayaran']['size'],
    // ... other fields
];
```

## Security Impact Assessment

### Severity: **HIGH**

**Justification:**
- Predictable filenames can lead to unauthorized access to sensitive payment documents
- Privacy breach risk (financial documents, personal information)
- Attack complexity: LOW (simple enumeration)
- Impact: HIGH (exposure of sensitive financial data)

### OWASP Category

- **A01:2021 – Broken Access Control**: Users can access other users' files
- **A05:2021 – Security Misconfiguration**: Predictable filenames are a configuration/security failure

### CWE Reference

- **CWE-330**: Use of Insufficiently Random Values
- **CWE-200**: Exposure of Sensitive Information to an Unauthorized Actor
- **CWE-639**: Authorization Bypass Through User-Controlled Key

## Testing Recommendations

When the file is found, perform these tests:

### Test 1: Filename Predictability
```bash
# Upload a file as student ID 1, bill ID 1
# Try to guess filename using predictable pattern
curl -O http://example.com/uploads/payments/[guessed_hash].jpg
```

### Test 2: Enumeration Attack
```bash
# Script to enumerate possible filenames
for student_id in {1..100}; do
    for bill_id in {1..10}; do
        hash=$(echo -n "${student_id}${bill_id}$(date +%s)" | sha256sum | cut -d' ' -f1)
        curl -O "http://example.com/uploads/payments/${hash}.jpg"
    done
done
```

### Test 3: MIME Type Bypass
```bash
# Try uploading malicious file with allowed extension
mv malicious.php.jpg malicious.jpg
# Try uploading - should fail MIME validation
```

## Related Findings

This security issue is related to:
- **Subtask 2-4**: Authorization patterns (ownership verification)
- **Subtask 3-4**: Authorization bypass possibilities
- **Spec line 82**: File upload security explicitly listed as issue to fix

## Conclusion

**BLOCKER**: Cannot verify actual implementation because `Orangtua.php` does not exist in the worktree.

**Expected Finding**: Based on specification requirements, line 106 is expected to use `hash()` with predictable inputs (`$id_siswa`, `$id_tagihan`, `time()`) instead of `random_bytes()`, creating a HIGH severity security vulnerability.

**Recommendation**: When source files are located, immediately remediate by replacing `hash()` with `bin2hex(random_bytes(16))` and implementing additional file upload security measures (MIME validation, size limits, etc.).

## References

- Spec: `spec.md` line 82, 169-175
- OWASP ASVS 5.3.4: "Verify that the application uses cryptographic modules that meet the organization's requirements"
- CWE-330: Use of Insufficiently Random Values
- PHP Documentation: `random_bytes()` - https://www.php.net/manual/en/function.random-bytes.php
