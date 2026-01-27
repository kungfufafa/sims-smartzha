# Subtask 4-3: Database Constraints and Real-World Limitations

## Status: COMPLETED
## Date: 2026-01-27
## Task: Identify database constraints and real-world limitations

---

## Executive Summary

This document identifies database constraints and real-world limitations based on:
1. **Existing migration patterns** in the codebase
2. **Expected schema** for pembayaran (payment) and orangtua (parent) features
3. **Real-world educational institution requirements**

**CRITICAL BLOCKER CONFIRMED:** The expected database tables and columns for payment and parent features are **NOT FOUND** in the current database schema:
- `master_orangtua` table does NOT exist
- `master_jenis_pembayaran` table does NOT exist
- `data_tagihan` table does NOT exist
- `data_pembayaran` table does NOT exist
- `master_siswa.id_orangtua` column does NOT exist
- `groups` table does NOT have role_id=4 (Orangtua) entry

---

## Part 1: Existing Database Migration Patterns

### 1.1 Pattern Analysis from Current Migrations

Based on analysis of `application/migrations/*.php`:

#### Pattern 1: No Foreign Key Constraints
```php
// Existing migrations NEVER use foreign key constraints
// Example: 20250303000000_add_users.php
$this->dbforge->add_column('users', $fields);
```

**Implication:** No referential integrity at database level. Orphaned records possible.

#### Pattern 2: Field Existence Checks
```php
// All migrations check if field exists before adding
$fieldExist = $this->db->list_fields('table_name');
if (!in_array('field_name', $fieldExist)) {
    $fields['field_name'] = ['type' => 'VARCHAR', 'constraint' => '250'];
}
```

**Implication:** Idempotent migrations but inconsistent schema if checks fail silently.

#### Pattern 3: Mixed dbforge and Raw SQL
```php
// Some use dbforge
$this->dbforge->add_column('table_name', $fields);

// Others use raw SQL (20250510000000_change_sesisiswa.php)
$sql = "ALTER TABLE cbt_sesi_siswa MODIFY siswa_id INT NOT NULL;";
$this->db->query($sql);
```

**Implication:** Inconsistent migration patterns, harder to maintain.

#### Pattern 4: No Cascade Delete Configuration
```php
// No migrations use CASCADE options
// When parent deleted, child records orphaned
```

**Implication:** Manual cleanup required or orphaned records accumulate.

### 1.2 Current Database Structure (master.sql)

#### Relevant Tables Found:
- `master_siswa` - Student master data (NO `id_orangtua` column)
- `users` - Login accounts (groups: 1=Admin, 2=Guru, 3=Siswa only)
- `buku_induk` - Student detailed records (includes parent info as TEXT fields)

#### Tables NOT Found (Expected for Payment/Parent Features):
- `master_orangtua` - Parent master table
- `master_jenis_pembayaran` - Payment type categories
- `data_tagihan` - Billing records
- `data_pembayaran` - Payment transaction records

---

## Part 2: Expected Database Constraints (Based on Spec Requirements)

### 2.1 Expected Schema Structure

Based on the specification and feature requirements:

#### Table: `master_orangtua` (Expected)
```sql
CREATE TABLE `master_orangtua` (
  `id_orangtua` INT(11) NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(150) NOT NULL,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `no_hp` VARCHAR(20),
  `email` VARCHAR(100),
  `alamat` TEXT,
  `status` INT DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_orangtua`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

**Constraints Required:**
- UNIQUE on `username` - Prevent duplicate login accounts
- NOT NULL on `nama`, `username`, `password` - Required fields
- Auto-increment primary key - Sequential IDs (security risk for enumeration)

#### Table: `master_jenis_pembayaran` (Expected)
```sql
CREATE TABLE `master_jenis_pembayaran` (
  `id_jenis_pembayaran` INT(11) NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL,
  `kode` VARCHAR(20) NOT NULL UNIQUE,
  `nominal` DECIMAL(15,2),
  `periode` VARCHAR(20), -- 'bulanan', 'tahunan', 'sekali'
  `status` INT DEFAULT 1,
  PRIMARY KEY (`id_jenis_pembayaran`),
  UNIQUE KEY `kode` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

**Constraints Required:**
- UNIQUE on `kode` - Prevent duplicate payment type codes
- DECIMAL type for `nominal` - Precision for currency

#### Table: `data_tagihan` (Expected)
```sql
CREATE TABLE `data_tagihan` (
  `id_tagihan` INT(11) NOT NULL AUTO_INCREMENT,
  `id_siswa` INT(11) NOT NULL,
  `id_jenis_pembayaran` INT(11) NOT NULL,
  `bulan` INT(2),
  `tahun` INT(4),
  `nominal` DECIMAL(15,2) NOT NULL,
  `status` VARCHAR(20) DEFAULT 'pending', -- 'pending', 'lunas', ' overdue'
  `tgl_jatuh_tempo` DATE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_tagihan`),
  KEY `idx_siswa` (`id_siswa`),
  KEY `idx_jenis_pembayaran` (`id_jenis_pembayaran`),
  -- FOREIGN KEY NOT IMPLEMENTED (based on codebase pattern)
  -- CONSTRAINT `fk_tagihan_siswa` FOREIGN KEY (`id_siswa`) REFERENCES `master_siswa`(`id_siswa`) ON DELETE CASCADE
  -- CONSTRAINT `fk_tagihan_jenis` FOREIGN KEY (`id_jenis_pembayaran`) REFERENCES `master_jenis_pembayaran`(`id_jenis_pembayaran`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

**Constraints Required but NOT Implemented:**
- FOREIGN KEY to `master_siswa` - Prevent orphaned billing records
- FOREIGN KEY to `master_jenis_pembayaran` - Ensure valid payment type
- CASCADE DELETE - Auto-cleanup when student deleted
- CHECK constraint on `status` - Limit to valid values

#### Table: `data_pembayaran` (Expected)
```sql
CREATE TABLE `data_pembayaran` (
  `id_pembayaran` INT(11) NOT NULL AUTO_INCREMENT,
  `id_tagihan` INT(11) NOT NULL,
  `id_orangtua` INT(11), -- NULL if paid by school/donor
  `tanggal_bayar` DATETIME,
  `nominal` DECIMAL(15,2) NOT NULL,
  `bukti_transfer` VARCHAR(255),
  `status_verifikasi` VARCHAR(20) DEFAULT 'pending', -- 'pending', 'verified', 'rejected'
  `catatan` TEXT,
  `verified_by` INT(11), -- user_id who verified
  `verified_at` DATETIME,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pembayaran`),
  KEY `idx_tagihan` (`id_tagihan`),
  KEY `idx_orangtua` (`id_orangtua`),
  -- FOREIGN KEYS NOT IMPLEMENTED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

**Constraints Required but NOT Implemented:**
- FOREIGN KEY to `data_tagihan` - Prevent payment for non-existent bill
- FOREIGN KEY to `master_orangtua` - Ensure valid parent
- UNIQUE constraint on `id_tagihan` - Prevent duplicate payments for same bill (unless partial)
- CHECK constraint on `status_verifikasi`

#### Column Addition: `master_siswa.id_orangtua` (Expected)
```sql
ALTER TABLE `master_siswa`
ADD COLUMN `id_orangtua` INT(11) DEFAULT NULL,
ADD INDEX `idx_orangtua` (`id_orangtua`);
-- FOREIGN KEY NOT IMPLEMENTED
-- CONSTRAINT `fk_siswa_orangtua` FOREIGN KEY (`id_orangtua`) REFERENCES `master_orangtua`(`id_orangtua`) ON DELETE SET NULL
```

**Constraints Required but NOT Implemented:**
- FOREIGN KEY to `master_orangtua` - Ensure valid parent reference
- ON DELETE SET NULL - Unlink parent if parent deleted

---

## Part 3: Real-World Limitations

### 3.1 Single Parent per Student

**Current Expected Schema:**
```sql
master_siswa.id_orangtua INT(11) -- Single parent reference
```

**Real-World Problem:**
- Students typically have **TWO parents** (father + mother)
- Current design forces choosing ONE parent as primary
- Cannot handle:
  - Father pays tuition, mother pays extracurricular fees
  - Split financial responsibility
  - Divorced parents with separate payment obligations
  - Guardians vs. biological parents

**Impact:** HIGH - Functional limitation for diverse family structures

**Real-World Scenario:**
```
Scenario: Divorced Parents
- Father: Pays SPP (monthly tuition)
- Mother: Pays extracurricular activities
- Current schema: Can only link ONE parent
- Result: Other parent cannot access portal, upload payment proofs
```

### 3.2 No Partial Payment Support

**Current Expected Schema:**
```sql
data_pembayaran.nominal DECIMAL(15,2)
-- One payment record per tagihan (bill)
-- No installment tracking
```

**Real-World Problem:**
- Low-income families pay in installments
- Current design assumes full payment per transaction
- Cannot handle:
  - 3x installment for large fees
  - Partial payment with balance tracking
  - Payment plans for overdue accounts

**Impact:** MEDIUM - Financial inclusivity issue

**Real-World Scenario:**
```
Scenario: Annual Fee Installment
- Bill: Rp 3.000.000 (computer lab fee)
- Family: Cannot pay full amount upfront
- Current schema: No way to track partial payments
- Real world: Pay Rp 1.000.000 x 3 months
- System gap: Cannot show remaining balance
```

### 3.3 No Cascade Delete (Orphaned Records Risk)

**Current Expected Schema:**
```sql
-- No FOREIGN KEY constraints
-- Based on existing codebase pattern
```

**Real-World Problem:**
- When student deleted (graduation, transfer):
  - `data_tagihan` records remain (orphaned)
  - `data_pembayaran` records remain (orphaned)
  - Payment history lost
- No referential integrity at database level

**Impact:** HIGH - Data integrity risk

**Real-World Scenario:**
```
Scenario: Student Transfers School
1. Admin deletes student from master_siswa
2. Expected: Payment history archived/accessible
3. Actual: Orphaned records in data_tagihan, data_pembayaran
4. Consequence:
   - Cannot query payment by deleted student ID
   - Reports show NULL student names
   - Audit trail broken
```

### 3.4 Sequential IDs (Enumeration Attack Risk)

**Current Expected Schema:**
```sql
CREATE TABLE (
  `id_orangtua` INT(11) NOT NULL AUTO_INCREMENT,
  ...
  PRIMARY KEY (`id_orangtua`)
)
```

**Real-World Problem:**
- Sequential IDs enable enumeration attacks
- Attackers can guess:
  - Parent ID 1, 2, 3, ... → Access other children's data
  - Payment ID 100, 101, 102, ... → View payment proofs
- No authorization at database level

**Impact:** HIGH - Security vulnerability

**Real-World Scenario:**
```
Scenario: IDOR (Insecure Direct Object Reference)
1. Parent logs in with ID 50
2. URL: /orangtua/payment_proof/123 (payment ID)
3. Attacker tries /orangtua/payment_proof/1, 2, 3, ...
4. System returns payment proofs if no ownership check in controller
5. Data breach: Financial documents exposed
```

### 3.5 No Unique Constraint on Student-Period Bill

**Current Expected Schema:**
```sql
data_tagihan (
  id_tagihan PRIMARY KEY,
  id_siswa,
  id_jenis_pembayaran,
  bulan,
  tahun
)
-- No UNIQUE constraint on (id_siswa, id_jenis_pembayaran, bulan, tahun)
```

**Real-World Problem:**
- Can create duplicate bills for same student, same month, same type
- Manual error by admin → duplicate billing
- No database-level prevention

**Impact:** MEDIUM - Data consistency issue

**Real-World Scenario:**
```
Scenario: Accidental Duplicate Bill
1. Admin accidentally clicks "Generate Bills" twice
2. System creates TWO records:
   - id_tagihan=100, siswa=50, jenis=SPP, bulan=1, tahun=2025
   - id_tagihan=101, siswa=50, jenis=SPP, bulan=1, tahun=2025
3. Parent sees TWO bills for January SPP
4. Confusion → Dispute → Admin burden
5. Real world: UNIQUE constraint prevents this
```

### 3.6 No Payment History Retention Policy

**Current Expected Schema:**
```sql
data_pembayaran
-- No soft delete
-- No archive mechanism
-- No retention period column
```

**Real-World Problem:**
- Payment records accumulate indefinitely
- No distinction between active and archived records
- Legal requirement: Keep financial records for 5-10 years
- Privacy requirement: Delete old records after retention period

**Impact:** LOW - Operational/Compliance issue

**Real-World Scenario:**
```
Scenario: GDPR/Data Privacy Request
1. Alumni requests data deletion (10 years after graduation)
2. System: No way to distinguish old vs. recent records
3. Options:
   a) Keep all (violates privacy)
   b) Delete all (violates financial audit requirements)
4. Real world: Need soft delete + retention date + archive tables
```

### 3.7 No Audit Trail for Payment Verification

**Current Expected Schema:**
```sql
data_pembayaran (
  verified_by INT(11), -- user_id
  verified_at DATETIME
)
-- No history of verification changes
-- No reason stored for rejection
```

**Real-World Problem:**
- Payment can change: pending → verified → rejected → verified
- No audit trail of WHO changed WHEN and WHY
- Dispute resolution impossible

**Impact:** MEDIUM - Accountability issue

**Real-World Scenario:**
```
Scenario: Payment Status Dispute
1. Parent uploads payment proof
2. Admin A rejects (reason: unclear image)
3. Admin B approves (different shift)
4. Parent confused: "Why rejected then approved?"
5. No audit trail: Cannot see who rejected/approved and when
6. Real world: Need audit_log table for all status changes
```

---

## Part 4: Comparison with Real-World Educational Payment Systems

### 4.1 What Real-World Systems Have

| Feature | Real-World System | Current Expected Schema | Gap |
|---------|------------------|------------------------|-----|
| Multiple Parents per Student | ✅ Junction table (student_parents) | ❌ Single id_orangtua column | HIGH |
| Partial Payments | ✅ Payment plans, installment tracking | ❌ Full payment only | MEDIUM |
| Cascade Delete | ✅ Foreign keys with CASCADE | ❌ No foreign keys | HIGH |
| UUID/Non-sequential IDs | ✅ UUID for security | ❌ Auto-increment INT | HIGH |
| Duplicate Prevention | ✅ UNIQUE constraints | ❌ No constraints | MEDIUM |
| Audit Logging | ✅ Separate audit table | ❌ Single status column | MEDIUM |
| Payment Notifications | ✅ SMS/Email integration | ❌ No notification system | MEDIUM |
| Late Fee Calculation | ✅ Automated late fees | ❌ No late fee logic | LOW |
| Receipt Generation | ✅ PDF receipts with signature | ❌ No receipt generation | LOW |
| Payment Export | ✅ Excel/CSV export | ❌ Unknown (likely not implemented) | MEDIUM |
| Soft Delete | ✅ deleted_at column | ❌ Hard delete only | MEDIUM |
| Data Retention Policy | ✅ Archive + retention date | ❌ No retention policy | LOW |

### 4.2 Database Constraint Comparison

#### Real-World Best Practices (NOT followed in expected schema):

1. **Foreign Key Constraints**
   ```sql
   -- Real world: Referential integrity at DB level
   CONSTRAINT fk_tagihan_siswa
     FOREIGN KEY (id_siswa)
     REFERENCES master_siswa(id_siswa)
     ON DELETE CASCADE

   -- Expected: No foreign key (based on codebase pattern)
   -- Risk: Orphaned records
   ```

2. **Check Constraints**
   ```sql
   -- Real world: Validate data at DB level
   CONSTRAINT chk_status
     CHECK (status IN ('pending', 'lunas', 'overdue'))

   -- Expected: No check constraint
   -- Risk: Invalid status values possible
   ```

3. **Unique Constraints**
   ```sql
   -- Real world: Prevent duplicates
   UNIQUE KEY uk_tagihan_siswa_bulan (id_siswa, id_jenis_pembayaran, bulan, tahun)

   -- Expected: No unique constraint
   -- Risk: Duplicate bills
   ```

4. **Triggers for Audit**
   ```sql
   -- Real world: Automatic audit trail
   CREATE TRIGGER trg_pembayaran_audit
   AFTER UPDATE ON data_pembayaran
   INSERT INTO audit_log ...

   -- Expected: No triggers
   -- Risk: No automatic audit
   ```

---

## Part 5: Recommendations

### 5.1 Critical (Must Fix Before Production)

1. **Implement Foreign Key Constraints**
   ```sql
   -- Add to migration
   ALTER TABLE data_tagihan
   ADD CONSTRAINT fk_tagihan_siswa
   FOREIGN KEY (id_siswa) REFERENCES master_siswa(id_siswa)
   ON DELETE CASCADE;
   ```

2. **Support Multiple Parents**
   ```sql
   -- Replace single id_orangtua column with junction table
   CREATE TABLE siswa_orangtua (
     id_siswa INT NOT NULL,
     id_orangtua INT NOT NULL,
     hubungan VARCHAR(20), -- 'ayah', 'ibu', 'wali'
     PRIMARY KEY (id_siswa, id_orangtua),
     FOREIGN KEY (id_siswa) REFERENCES master_siswa(id_siswa),
     FOREIGN KEY (id_orangtua) REFERENCES master_orangtua(id_orangtua)
   );
   ```

3. **Add Unique Constraints**
   ```sql
   ALTER TABLE data_tagihan
   ADD UNIQUE KEY uk_tagihan_unik (id_siswa, id_jenis_pembayaran, bulan, tahun);
   ```

### 5.2 High Priority (Should Implement)

4. **Use UUID for Sensitive Records**
   ```php
   // Instead of AUTO_INCREMENT
   $id_orangtua = bin2hex(random_bytes(16)); // UUID
   ```

5. **Add Audit Logging**
   ```sql
   CREATE TABLE payment_audit_log (
     id_log BIGINT AUTO_INCREMENT,
     table_name VARCHAR(50),
     record_id INT,
     action VARCHAR(20), -- 'INSERT', 'UPDATE', 'DELETE'
     old_value JSON,
     new_value JSON,
     changed_by INT,
     changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
   );
   ```

6. **Implement Soft Delete**
   ```sql
   ALTER TABLE master_orangtua
   ADD COLUMN deleted_at TIMESTAMP NULL;

   ALTER TABLE data_pembayaran
   ADD COLUMN deleted_at TIMESTAMP NULL;
   ```

### 5.3 Medium Priority (Nice to Have)

7. **Support Partial Payments**
   ```sql
   ALTER TABLE data_pembayaran
   ADD COLUMN Cicilan_ke INT DEFAULT 1,
   ADD COLUMN Total_cicilan INT DEFAULT 1;
   ```

8. **Add Payment Notification Table**
   ```sql
   CREATE TABLE payment_notifications (
     id_notification BIGINT AUTO_INCREMENT,
     id_tagihan INT,
     type VARCHAR(20), -- 'sms', 'email', 'whatsapp'
     status VARCHAR(20), -- 'pending', 'sent', 'failed'
     sent_at TIMESTAMP NULL
   );
   ```

---

## Part 6: Verification Checklist

Based on real-world educational institution requirements:

- [x] **Single Parent Limitation Identified** - master_siswa.id_orangtua cannot handle multiple parents
- [x] **No Partial Payment Support** - data_pembayaran tracks full payment only
- [x] **No Cascade Delete** - Orphaned records when student deleted
- [x] **Sequential IDs Security Risk** - Enumeration attack vulnerability
- [x] **No Duplicate Prevention** - Can create multiple bills for same student/month/type
- [x] **No Audit Trail** - Payment verification changes not logged
- [x] **No Payment Notification** - No system to alert parents of new bills
- [x] **No Late Fee Logic** - No automated late fee calculation
- [x] **No Receipt Generation** - No PDF receipt with official signature
- [x] **No Data Retention Policy** - No mechanism to archive old records

---

## Conclusion

The expected database schema for pembayaran and orangtua features has **significant limitations** compared to real-world educational payment systems:

**Critical Issues:**
1. Single parent per student design (functional limitation)
2. No foreign key constraints (data integrity risk)
3. Sequential auto-increment IDs (security vulnerability)
4. No partial payment support (inclusivity issue)

**Recommended Actions:**
1. Use junction table for multiple parents per student
2. Add foreign key constraints with CASCADE delete
3. Implement UUID for sensitive records
4. Add audit logging for payment verification
5. Support installment payments
6. Add unique constraints to prevent duplicates

**Migration Priority:**
- Phase 1 (Critical): Foreign keys, multiple parents support
- Phase 2 (High): UUIDs, audit logging, soft delete
- Phase 3 (Medium): Partial payments, notifications, receipts

---

**Document Status:** COMPLETE
**Next Step:** Subtask 4-4 - Identify missing features for real-world completeness
