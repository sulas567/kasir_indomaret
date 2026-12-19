<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<?php
$openModal = $openModal ?? null;
$editUser = $editUser ?? null;
$statusUser = $statusUser ?? null;
$errors = $errors ?? [];
$currentUserId = (int) ($currentUserId ?? 0);
$editAction = $editUser ? site_url('admin/pengguna/perbarui/' . (int) $editUser['id_user']) : site_url('admin/pengguna');
$statusAction = $statusUser ? site_url('admin/pengguna/status/' . (int) $statusUser['id_user']) : site_url('admin/pengguna');
$roleLabels = ['admin' => 'Administrator', 'kasir' => 'Kasir'];
?>

<?php if (!empty($success)): ?>
    <div class="md-alert md-alert-success" role="status"><?= esc($success) ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="md-alert md-alert-error" role="alert"><?= esc($error) ?></div>
<?php endif; ?>

<section class="md-page-intro md-animate-in">
    <div>
        <span class="md-kicker">PENGELOLAAN AKUN</span>
        <h2>Manajemen Pengguna</h2>
        <p>Kelola akun administrator dan kasir, termasuk penempatan cabang serta status akses.</p>
    </div>
    <button class="md-button md-button-primary" type="button" data-modal-open="userAddModal">
        <span aria-hidden="true">＋</span> Tambah Pengguna
    </button>
</section>

<section class="md-summary-grid users-summary-grid">
    <article class="md-summary-card">
        <span class="md-summary-label">TOTAL PENGGUNA</span>
        <strong><?= number_format((int) $totalUsers, 0, ',', '.') ?></strong>
        <small>Seluruh akun terdaftar</small>
    </article>
    <article class="md-summary-card">
        <span class="md-summary-label">AKUN AKTIF</span>
        <strong><?= number_format((int) $activeUsers, 0, ',', '.') ?></strong>
        <small>Dapat digunakan untuk login</small>
    </article>
    <article class="md-summary-card">
        <span class="md-summary-label">ADMINISTRATOR</span>
        <strong><?= number_format((int) $adminUsers, 0, ',', '.') ?></strong>
        <small>Akses pengelolaan sistem</small>
    </article>
    <article class="md-summary-card">
        <span class="md-summary-label">KASIR</span>
        <strong><?= number_format((int) $cashierUsers, 0, ',', '.') ?></strong>
        <small>Akun operasional cabang</small>
    </article>
</section>

<section class="md-card users-list-card md-animate-in">
    <div class="md-card-heading users-list-heading">
        <div>
            <span class="md-kicker">DAFTAR AKUN</span>
            <h3>Seluruh Pengguna</h3>
        </div>
        <span class="md-count"><?= count($users) ?> akun ditampilkan</span>
    </div>

    <form action="<?= site_url('admin/pengguna') ?>" method="get" class="users-filter-bar">
        <div class="users-search-field">
            <label for="userSearch">Cari pengguna</label>
            <input id="userSearch" type="search" name="q" value="<?= esc($query) ?>" placeholder="Nama, username, atau kode pengguna">
        </div>
        <div class="users-filter-field">
            <label for="roleFilter">Hak akses</label>
            <select id="roleFilter" name="role">
                <option value="">Semua role</option>
                <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Administrator</option>
                <option value="kasir" <?= $roleFilter === 'kasir' ? 'selected' : '' ?>>Kasir</option>
            </select>
        </div>
        <div class="users-filter-field">
            <label for="statusFilter">Status</label>
            <select id="statusFilter" name="status">
                <option value="">Semua status</option>
                <option value="aktif" <?= $statusFilter === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                <option value="nonaktif" <?= $statusFilter === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
        </div>
        <div class="users-filter-actions">
            <button class="md-button md-button-primary" type="submit">Terapkan</button>
            <a class="md-button md-button-light" href="<?= site_url('admin/pengguna') ?>">Reset</a>
        </div>
    </form>

    <?php if (empty($users)): ?>
        <div class="md-empty">
            <span class="md-empty-icon" aria-hidden="true">♙</span>
            <strong>Belum ada pengguna yang cocok</strong>
            <p>Tambahkan akun baru atau ubah filter pencarian.</p>
            <button class="md-button md-button-primary" type="button" data-modal-open="userAddModal">Tambah Pengguna</button>
        </div>
    <?php else: ?>
        <div class="md-table-wrap">
            <table class="md-table users-table">
                <thead>
                    <tr>
                        <th>PENGGUNA</th>
                        <th>HAK AKSES</th>
                        <th>CABANG</th>
                        <th>STATUS</th>
                        <th class="md-actions-heading">TINDAKAN</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $user): ?>
                    <?php $isSelf = (int) $user['id_user'] === $currentUserId; ?>
                    <tr>
                        <td>
                            <div class="users-identity">
                                <span class="users-avatar <?= $user['role'] === 'admin' ? 'users-avatar-admin' : 'users-avatar-cashier' ?>"><?= esc(strtoupper(substr($user['nama_lengkap'], 0, 1))) ?></span>
                                <span class="users-identity-copy">
                                    <strong><?= esc($user['nama_lengkap']) ?><?= $isSelf ? ' (Anda)' : '' ?></strong>
                                    <small>@<?= esc($user['username']) ?> · <?= esc($user['kode_user']) ?></small>
                                </span>
                            </div>
                        </td>
                        <td>
                            <span class="users-role-pill <?= $user['role'] === 'admin' ? 'users-role-admin' : 'users-role-cashier' ?>">
                                <?= esc($roleLabels[$user['role']] ?? ucfirst($user['role'])) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($user['role'] === 'admin'): ?>
                                <span class="users-branch-text">Seluruh cabang</span>
                            <?php else: ?>
                                <span class="users-branch-text"><?= esc($user['nama_cabang'] ?? 'Cabang tidak ditemukan') ?></span>
                                <small class="md-table-subtext"><?= esc($user['kode_cabang'] ?? '-') ?><?= ($user['status_cabang'] ?? '') === 'nonaktif' ? ' · Cabang nonaktif' : '' ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="md-status <?= $user['status'] === 'aktif' ? 'md-status-active' : 'md-status-inactive' ?>"><?= esc(ucfirst($user['status'])) ?></span>
                        </td>
                        <td class="md-row-actions">
                            <button
                                class="md-button md-button-small md-button-light"
                                type="button"
                                data-modal-open="userEditModal"
                                data-edit-user
                                data-id="<?= (int) $user['id_user'] ?>"
                                data-code="<?= esc($user['kode_user'], 'attr') ?>"
                                data-name="<?= esc($user['nama_lengkap'], 'attr') ?>"
                                data-username="<?= esc($user['username'], 'attr') ?>"
                                data-role="<?= esc($user['role'], 'attr') ?>"
                                data-branch="<?= esc($user['kode_cabang'] ?? '', 'attr') ?>"
                                data-self="<?= $isSelf ? 'true' : 'false' ?>"
                            >Edit</button>
                            <?php if (!$isSelf): ?>
                                <button
                                    class="md-button md-button-small <?= $user['status'] === 'aktif' ? 'md-button-danger-light' : 'md-button-primary' ?>"
                                    type="button"
                                    data-modal-open="userStatusModal"
                                    data-status-user
                                    data-id="<?= (int) $user['id_user'] ?>"
                                    data-code="<?= esc($user['kode_user'], 'attr') ?>"
                                    data-name="<?= esc($user['nama_lengkap'], 'attr') ?>"
                                    data-role="<?= esc($user['role'], 'attr') ?>"
                                    data-current-status="<?= esc($user['status'], 'attr') ?>"
                                ><?= $user['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                            <?php else: ?>
                                <span class="users-self-label">Akun Anda</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="md-note md-animate-in users-security-note">
    <strong>Aturan keamanan akun</strong>
    <p>Akun tidak dihapus permanen. Gunakan status nonaktif untuk menghentikan akses login. Administrator aktif terakhir dan akun yang sedang digunakan tidak dapat dinonaktifkan. Kasir harus ditempatkan pada cabang aktif.</p>
</section>

<!-- MODAL TAMBAH PENGGUNA -->
<div class="md-modal" id="userAddModal" aria-hidden="true" data-auto-open="<?= $openModal === 'userAddModal' ? 'true' : 'false' ?>">
    <section class="md-modal-dialog md-modal-dialog-wide" role="dialog" aria-modal="true" aria-labelledby="userAddTitle" tabindex="-1">
        <header class="md-modal-header">
            <div>
                <span class="md-kicker">AKUN BARU</span>
                <h2 id="userAddTitle">Tambah Pengguna</h2>
                <p>Buat akun administrator atau kasir untuk menggunakan aplikasi.</p>
            </div>
            <button class="md-modal-close" type="button" data-modal-close aria-label="Tutup dialog">×</button>
        </header>
        <?php if ($openModal === 'userAddModal' && !empty($errors)): ?>
            <div class="md-alert md-alert-error users-modal-alert"><ul><?php foreach ($errors as $message): ?><li><?= esc($message) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form action="<?= site_url('admin/pengguna/simpan') ?>" method="post" class="md-modal-form md-modal-form-users">
            <?= csrf_field() ?>
            <div class="md-form-grid">
                <div class="md-field">
                    <label for="addUserName">Nama lengkap *</label>
                    <input id="addUserName" name="nama_lengkap" maxlength="120" required value="<?= esc(old('nama_lengkap')) ?>" placeholder="Nama pengguna">
                </div>
                <div class="md-field">
                    <label for="addUserUsername">Username *</label>
                    <input id="addUserUsername" name="username" minlength="4" maxlength="50" required pattern="[A-Za-z0-9]+" value="<?= esc(old('username')) ?>" placeholder="Contoh: kasir01" autocomplete="off">
                    <small>Minimal 4 karakter, hanya huruf dan angka.</small>
                </div>
                <div class="md-field">
                    <label for="addUserRole">Hak akses *</label>
                    <select id="addUserRole" name="role" required data-user-role-field>
                        <option value="kasir" <?= old('role', 'kasir') === 'kasir' ? 'selected' : '' ?>>Kasir</option>
                        <option value="admin" <?= old('role') === 'admin' ? 'selected' : '' ?>>Administrator</option>
                    </select>
                </div>
                <div class="md-field" data-user-branch-wrap <?= old('role', 'kasir') === 'kasir' ? '' : 'hidden' ?>>
                    <label for="addUserBranch">Penempatan cabang *</label>
                    <select id="addUserBranch" name="kode_cabang" data-user-branch-field>
                        <option value="">Pilih cabang aktif</option>
                        <?php foreach ($branches as $branch): ?>
                            <?php if ($branch['status'] === 'aktif'): ?>
                                <option value="<?= esc($branch['kode_cabang'], 'attr') ?>" <?= old('kode_cabang') === $branch['kode_cabang'] ? 'selected' : '' ?>><?= esc($branch['nama_cabang']) ?> (<?= esc($branch['kode_cabang']) ?>)</option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                    <small>Wajib dipilih untuk akun kasir.</small>
                </div>
                <div class="md-field">
                    <label for="addUserPassword">Password *</label>
                    <input id="addUserPassword" type="password" name="password" minlength="8" maxlength="100" required autocomplete="new-password">
                    <small>Minimal 8 karakter.</small>
                </div>
                <div class="md-field">
                    <label for="addUserPasswordConfirm">Konfirmasi password *</label>
                    <input id="addUserPasswordConfirm" type="password" name="password_confirm" minlength="8" maxlength="100" required autocomplete="new-password">
                </div>
            </div>
            <footer class="md-modal-footer">
                <button class="md-button md-button-light" type="button" data-modal-close>Batal</button>
                <button class="md-button md-button-primary" type="submit">Simpan Pengguna</button>
            </footer>
        </form>
    </section>
</div>

<!-- MODAL EDIT PENGGUNA -->
<div class="md-modal" id="userEditModal" aria-hidden="true" data-auto-open="<?= $openModal === 'userEditModal' && $editUser !== null ? 'true' : 'false' ?>">
    <section class="md-modal-dialog md-modal-dialog-wide" role="dialog" aria-modal="true" aria-labelledby="userEditTitle" tabindex="-1">
        <header class="md-modal-header">
            <div>
                <span class="md-kicker">PEMBARUAN AKUN</span>
                <h2 id="userEditTitle">Edit Pengguna</h2>
                <p>Ubah informasi akun. Password boleh dikosongkan jika tidak ingin menggantinya.</p>
            </div>
            <button class="md-modal-close" type="button" data-modal-close aria-label="Tutup dialog">×</button>
        </header>
        <?php if ($openModal === 'userEditModal' && !empty($errors)): ?>
            <div class="md-alert md-alert-error users-modal-alert"><ul><?php foreach ($errors as $message): ?><li><?= esc($message) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form
            action="<?= esc($editAction, 'attr') ?>"
            method="post"
            class="md-modal-form md-modal-form-users"
            data-user-edit-form
            data-action-base="<?= site_url('admin/pengguna/perbarui') ?>"
        >
            <?= csrf_field() ?>
            <div class="md-form-grid">
                <div class="md-field">
                    <label for="editUserCode">Kode pengguna</label>
                    <input id="editUserCode" value="<?= esc($editUser['kode_user'] ?? '') ?>" readonly data-user-edit-code>
                </div>
                <div class="md-field">
                    <label for="editUserName">Nama lengkap *</label>
                    <input id="editUserName" name="nama_lengkap" maxlength="120" required value="<?= esc(old('nama_lengkap', $editUser['nama_lengkap'] ?? '')) ?>" data-user-edit-name>
                </div>
                <div class="md-field">
                    <label for="editUserUsername">Username *</label>
                    <input id="editUserUsername" name="username" minlength="4" maxlength="50" required pattern="[A-Za-z0-9]+" value="<?= esc(old('username', $editUser['username'] ?? '')) ?>" data-user-edit-username autocomplete="off">
                </div>
                <div class="md-field">
                    <label for="editUserRole">Hak akses *</label>
                    <select id="editUserRole" name="role" required data-user-role-field data-user-edit-role>
                        <option value="admin" <?= old('role', $editUser['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Administrator</option>
                        <option value="kasir" <?= old('role', $editUser['role'] ?? '') === 'kasir' ? 'selected' : '' ?>>Kasir</option>
                    </select>
                    <?php if ($editUser && (int) $editUser['id_user'] === $currentUserId): ?>
                        <small>Role akun yang sedang digunakan tidak dapat diubah.</small>
                    <?php endif; ?>
                </div>
                <div class="md-field" data-user-branch-wrap <?= old('role', $editUser['role'] ?? 'kasir') === 'kasir' ? '' : 'hidden' ?>>
                    <label for="editUserBranch">Penempatan cabang *</label>
                    <select id="editUserBranch" name="kode_cabang" data-user-branch-field data-user-edit-branch>
                        <option value="">Pilih cabang aktif</option>
                        <?php foreach ($branches as $branch): ?>
                            <option value="<?= esc($branch['kode_cabang'], 'attr') ?>" <?= old('kode_cabang', $editUser['kode_cabang'] ?? '') === $branch['kode_cabang'] ? 'selected' : '' ?>>
                                <?= esc($branch['nama_cabang']) ?> (<?= esc($branch['kode_cabang']) ?>)<?= $branch['status'] === 'nonaktif' ? ' — Nonaktif' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small>Cabang nonaktif hanya dapat dipertahankan pada akun yang sudah terdaftar; akun baru harus memakai cabang aktif.</small>
                </div>
                <div class="md-field">
                    <label for="editUserPassword">Password baru</label>
                    <input id="editUserPassword" type="password" name="password" minlength="8" maxlength="100" autocomplete="new-password">
                    <small>Kosongkan jika password tidak ingin diganti.</small>
                </div>
                <div class="md-field">
                    <label for="editUserPasswordConfirm">Konfirmasi password baru</label>
                    <input id="editUserPasswordConfirm" type="password" name="password_confirm" minlength="8" maxlength="100" autocomplete="new-password">
                </div>
            </div>
            <footer class="md-modal-footer">
                <button class="md-button md-button-light" type="button" data-modal-close>Batal</button>
                <button class="md-button md-button-primary" type="submit">Simpan Perubahan</button>
            </footer>
        </form>
    </section>
</div>

<!-- MODAL KONFIRMASI STATUS -->
<div class="md-modal" id="userStatusModal" aria-hidden="true" data-auto-open="false">
    <section class="md-modal-dialog md-modal-dialog-compact" role="dialog" aria-modal="true" aria-labelledby="userStatusTitle" tabindex="-1">
        <header class="md-modal-header">
            <div>
                <span class="md-kicker">KONFIRMASI AKUN</span>
                <h2 id="userStatusTitle">Ubah Status Pengguna</h2>
            </div>
            <button class="md-modal-close" type="button" data-modal-close aria-label="Tutup dialog">×</button>
        </header>
        <div class="md-confirm-body">
            <span class="md-confirm-icon" aria-hidden="true">!</span>
            <p data-user-status-message>Konfirmasi perubahan status akun.</p>
        </div>
        <form action="<?= esc($statusAction, 'attr') ?>" method="post" data-user-status-form data-action-base="<?= site_url('admin/pengguna/status') ?>">
            <?= csrf_field() ?>
            <footer class="md-modal-footer">
                <button class="md-button md-button-light" type="button" data-modal-close>Batal</button>
                <button class="md-button md-button-danger" type="submit" data-user-status-submit>Konfirmasi</button>
            </footer>
        </form>
    </section>
</div>

<?= $this->endSection() ?>
