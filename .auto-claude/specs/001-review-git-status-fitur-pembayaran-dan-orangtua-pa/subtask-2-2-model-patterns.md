# Subtask 2-2: Model Pattern Review

## Status: BLOCKED
**Reason:** Target model files (Pembayaran_model.php, Orangtua_model.php) NOT FOUND in this worktree or smartzha/main branch.

## Pattern Analysis from Reference Files

### Reference Files Studied:
- `application/models/Master_model.php`
- `application/models/Auth_model.php`

---

## 1. Query Builder Usage Patterns

### Standard Query Builder Pattern (Most Common)
```php
public function getDataSiswa($id_tp, $id_smt) {
    $this->db->select('a.id_siswa, a.nama, f.nama_kelas');
    $this->db->from('master_siswa a');
    $this->db->join('kelas_siswa d', 'd.id_siswa = a.id_siswa', 'left');
    $this->db->join('master_kelas f', 'f.id_kelas=d.id_kelas', 'left');
    $this->db->where('a.id_tp', $id_tp);
    $this->db->order_by('a.nama', 'ASC');
    return $this->db->get()->result();
}
```

**Pattern Rules:**
1. Explicit `select()`, `from()`, `join()`, `where()`, `order_by()` calls
2. Table aliases used (e.g., `master_siswa a`)
3. Join type specified as second parameter (`'left'`, `'right'`, or default inner)
4. Always call `->get()` before `->result()` or `->row()`

### Chained Query Builder Pattern (Alternative Style)
```php
public function login($username) {
    return $this->db->select('a.*, b.user_id, b.group_id')
        ->from('users a')
        ->where(['a.username' => $username])
        ->join('users_groups b', 'a.id=b.user_id')
        ->join('groups c', 'b.group_id=c.id')
        ->get()->row();
}
```

**Pattern Rules:**
1. Method chaining with `->`
2. Array syntax for where conditions: `['key' => 'value']`
3. All methods chained until `->get()->row()`

### Datatables Pattern (For Server-Side Processing)
```php
public function getDataKelas() {
    $this->datatables->select('id_kelas, nama_kelas');
    $this->datatables->from('master_kelas');
    $this->datatables->join('master_jurusan', 'jurusan_id=id_jurusan');
    return $this->datatables->generate();
}
```

**Pattern Rules:**
1. Use `$this->datatables` instead of `$this->db`
2. Same select/from/join pattern
3. Always return `->generate()`

### Special SQL Query Usage
```php
// For complex queries with large result sets
$this->db->query('SET SQL_BIG_SELECTS=1');

// For foreign key constraint handling
$this->db->query('SET FOREIGN_KEY_CHECKS=0');
// ... perform operations ...
$this->db->query('SET FOREIGN_KEY_CHECKS=1');
```

**When to Use:**
- `SET SQL_BIG_SELECTS=1`: When joining many tables and hitting SQL limits
- `SET FOREIGN_KEY_CHECKS=0/1`: When deleting records that have foreign key dependencies

---

## 2. Method Naming Conventions

### Getter Methods (Data Retrieval)

| Pattern | Example | Purpose |
|---------|---------|---------|
| `getData{Entity}()` | `getDataSiswa()`, `getDataKelas()` | Get multiple records for listing/datatables |
| `get{Entity}ById()` | `getSiswaById($id)` | Get single record by primary key |
| `get{Entity}By{Criteria}()` | `getSiswaByKelas()`, `getKelasByJurusan()` | Get records by specific criteria |
| `getAll{Entity}()` | `getAllSiswa()`, `AllGuru()` | Get all records with optional filters |
| `get{Entity}Page()` | `getSiswaPage()` | Get paginated results |

### Check/Validation Methods

| Pattern | Example | Purpose |
|---------|---------|---------|
| `check{What}By{Criteria}()` | `check_data_by_id()` | Check existence returning boolean |
| `is{Adjective}()` | `is_admin()`, `isAktif()` | Check state returning boolean |
| `{entity}_check()` | `username_check()` | Validate uniqueness/existence |

### CRUD Operations

| Pattern | Example | Purpose |
|---------|---------|---------|
| `create()` | `create($table, $data)` | Generic insert (with batch option) |
| `update()` | `update($table, $data, $pk, $id)` | Generic update (with batch option) |
| `delete()` | `delete($table, $data, $pk)` | Generic delete (with where_in) |
| `input{Entity}()` | `inputJurusan()` | Insert specific entity from POST |
| `update{Entity}()` | `updateJurusan()`, `updateMapel()` | Update specific entity from POST |

### Action Methods

| Pattern | Example | Purpose |
|---------|---------|---------|
| `aktifkan{Entity}()` | `aktifkanSiswa()`, `aktifkanGuru()` | Activate/deactivate user account |
| `aktifkanAll{Entity}()` | `aktifkanAllSiswa()` | Bulk activate/deactivate |
| `register()` | `register($data, $group)` | Register new user |
| `registerAll()` | `registerAll($users, $group)` | Bulk register users |

---

## 3. Return Value Patterns

### Single Row
```php
// For single record queries
public function getSiswaById($id) {
    return $this->db->get()->row();  // Returns object or null
}
```

### Multiple Rows
```php
// For multiple record queries
public function getDataJurusan() {
    return $this->db->get()->result();  // Returns array of objects
}
```

### Count
```php
// For counting records
public function getAllDataSiswa($id_tp, $id_smt) {
    $query = $this->db->get();
    return $query->num_rows();  // Returns integer
}
```

### Boolean
```php
// For existence checks
public function check_data_by_id($tabel, $key, $val) {
    $query = $this->db->get($tabel);
    if ($query->num_rows() > 0) {
        return TRUE;
    } else {
        return FALSE;
    }
}
```

### Insert ID
```php
// After insert, return the new ID
$this->db->insert('users', $data);
return $this->db->insert_id();
```

### Boolean Success
```php
// For insert/update/delete operations
return $this->db->insert('table', $data);  // Returns TRUE/FALSE
return $this->db->update('table', $data, ['id' => $id]);
return $this->db->delete('table', ['id' => $id]);
```

---

## 4. Common Patterns to Avoid

### ❌ Direct SQL with User Input
```php
// DON'T DO THIS - SQL Injection risk
$this->db->query("SELECT * FROM users WHERE username = '$username'");
```

### ✅ Proper Query Builder with Input
```php
// DO THIS - Use Query Builder methods
$this->db->where('username', $username);
return $this->db->get('users')->row();
```

### ❌ Missing Table Aliases in Joins
```php
// DON'T DO THIS - Ambiguous column names
$this->db->select('id, nama');
$this->db->from('master_siswa');
$this->db->join('kelas_siswa', 'id_siswa=id_siswa');  // Confusing!
```

### ✅ Clear Table Aliases
```php
// DO THIS - Clear and readable
$this->db->select('a.id_siswa, a.nama, b.id_kelas');
$this->db->from('master_siswa a');
$this->db->join('kelas_siswa b', 'b.id_siswa = a.id_siswa');
```

### ❌ Forgetting XSS Filter
```php
// DON'T DO THIS - Missing XSS protection
$name = $this->input->post('nama_jurusan');
```

### ✅ Always Use XSS Filter
```php
// DO THIS - Second parameter enables XSS filtering
$name = $this->input->post('nama_jurusan', true);
```

---

## 5. Verification Checklist

When reviewing `Pembayaran_model.php` and `Orangtua_model.php`, check:

- [ ] All queries use `$this->db->select()`, `->from()`, `->join()`, `->where()`, `->get()` pattern
- [ ] Table aliases used consistently (e.g., `master_siswa a`, `users b`)
- [ ] Join types specified ('left', 'right', or default inner)
- [ ] Direct SQL only used for `SET SQL_BIG_SELECTS` or `SET FOREIGN_KEY_CHECKS`
- [ ] Method names follow conventions: `getData*()`, `get*ById()`, `check*()`, `is*()`
- [ ] Return values consistent: `->row()` for single, `->result()` for multiple
- [ ] All POST input uses `$this->input->post('field', true)` with XSS filter
- [ ] Foreign key operations wrapped in `SET FOREIGN_KEY_CHECKS=0/1`
- [ ] No raw SQL with concatenated user input (SQL injection risk)

---

## 6. Expected Model Structure (for Future Implementation)

### Pembayaran_model.php
```php
<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pembayaran_model extends CI_Model {

    public function getDataTagihan($id_tp, $id_smt) {
        $this->db->select('a.*, b.nama, c.nama_jenis_pembayaran');
        $this->db->from('data_tagihan a');
        $this->db->join('master_siswa b', 'a.id_siswa=b.id_siswa');
        $this->db->join('master_jenis_pembayaran c', 'a.id_jenis_pembayaran=c.id_jenis_pembayaran');
        $this->db->where('a.id_tp', $id_tp);
        $this->db->where('a.id_smt', $id_smt);
        return $this->db->get()->result();
    }

    public function getTagihanById($id) {
        $this->db->where('id_tagihan', $id);
        return $this->db->get('data_tagihan')->row();
    }

    public function createTagihan($data) {
        return $this->db->insert('data_tagihan', $data);
    }

    // ... more methods following the same patterns
}
```

### Orangtua_model.php
```php
<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Orangtua_model extends CI_Model {

    public function getDataOrangtua() {
        $this->db->select('a.*, b.nama as nama_siswa');
        $this->db->from('master_orangtua a');
        $this->db->join('master_siswa b', 'a.id_orangtua=b.id_orangtua', 'left');
        return $this->db->get()->result();
    }

    public function getOrangtuaById($id) {
        $this->db->where('id_orangtua', $id);
        return $this->db->get('master_orangtua')->row();
    }

    // ... more methods following the same patterns
}
```

---

## Summary

**Key Patterns Identified:**
1. Query Builder usage: `select()->from()->join()->where()->get()->row()/result()`
2. Method naming: `getData*()`, `get*ById()`, `check*()`, `is*()`, `aktifkan*()`
3. Return values: `->row()`, `->result()`, `->num_rows()`, boolean
4. Security: Always use Query Builder, never concatenate user input into SQL
5. Input filtering: Always use `$this->input->post('field', true)`

**Files NOT FOUND:**
- `application/models/Pembayaran_model.php`
- `application/models/Orangtua_model.php`

**Verification Status:** Cannot verify compliance against these files as they don't exist in this worktree or smartzha/main branch. This is a continuation of the blocker identified in subtasks 1-1, 1-2, and 1-3.
