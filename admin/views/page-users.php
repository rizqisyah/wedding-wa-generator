<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap wwg-admin-wrap">
	<h1 class="wp-heading-inline">Kelola User Client</h1>
	<hr class="wp-header-end">

	<?php if ( isset( $_GET['created'] ) ) : ?>
		<div class="notice notice-success is-dismissible">
			<p>User Client berhasil dibuat! Sekarang user tersebut dapat login di halaman panel mandiri.</p>
		</div>
	<?php endif; ?>

	<?php if ( isset( $_GET['error'] ) ) : ?>
		<div class="notice notice-error is-dismissible">
			<p>
				<?php
				$err = sanitize_text_field( $_GET['error'] );
				if ( $err === 'exists' ) {
					echo 'Error: Username atau Email sudah terdaftar.';
				} elseif ( $err === 'slug_exists' ) {
					echo 'Error: Slug URL undangan sudah digunakan. Silakan gunakan slug lain.';
				} elseif ( $err === 'required' ) {
					echo 'Error: Semua kolom wajib diisi.';
				} else {
					echo 'Error: Gagal membuat user baru.';
				}
				?>
			</p>
		</div>
	<?php endif; ?>

	<div class="wwg-users-layout" style="display: flex; gap: 20px; margin-top: 20px;">
		<!-- List Users -->
		<div class="wwg-users-list" style="flex: 2;">
			<div class="postbox" style="padding: 15px;">
				<h2 class="hndle" style="margin-top:0;">Daftar User Client (Dapat Login ke Panel Kelola Undangan)</h2>
				<table class="wp-list-table widefat fixed striped table-view-list users" style="margin-top: 15px;">
					<thead>
						<tr>
							<th>Username</th>
							<th>Nama Lengkap</th>
							<th>Email</th>
							<th>Role</th>
						</tr>
					</thead>
					<tbody>
						<?php if ( ! empty( $users ) ) : ?>
							<?php foreach ( $users as $u ) : ?>
								<tr>
									<td><strong><?php echo esc_html( $u->user_login ); ?></strong></td>
									<td><?php echo esc_html( $u->display_name ); ?></td>
									<td><?php echo esc_html( $u->user_email ); ?></td>
									<td>
										<span class="badge" style="background: <?php echo in_array('administrator', $u->roles) ? '#135e96' : '#2271b1'; ?>; color: #fff; padding: 3px 8px; border-radius: 4px; font-size: 11px;">
											<?php echo in_array('administrator', $u->roles) ? 'Administrator' : 'Client Undangan'; ?>
										</span>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php else : ?>
							<tr>
								<td colspan="4">Tidak ada user ditemukan.</td>
							</tr>
						<?php endif; ?>
					</tbody>
				</table>

				<?php if ( $total_pages > 1 ) : ?>
				<div style="display:flex; align-items:center; justify-content:space-between; margin-top:14px; padding-top:12px; border-top:1px solid #f1f5f9;">
					<span style="font-size:13px; color:#64748b;">
						Menunjukkan
						<strong><?php echo min( $paged * $per_page - $per_page + 1, $total_users ); ?>–<?php echo min( $paged * $per_page, $total_users ); ?></strong>
						dari <strong><?php echo $total_users; ?></strong> user
					</span>
					<div style="display:flex; gap:4px; align-items:center;">
						<?php if ( $paged > 1 ) : ?>
							<a href="<?php echo esc_url( add_query_arg( 'paged', $paged - 1 ) ); ?>"
							   style="display:inline-flex; align-items:center; justify-content:center; padding:5px 10px; border:1px solid #d1d5db; border-radius:6px; font-size:13px; color:#374151; text-decoration:none; background:#fff;"
							   onmouseover="this.style.background='#f3f4f6'" onmouseout="this.style.background='#fff'">
								« Prev
							</a>
						<?php endif; ?>

						<?php for ( $i = 1; $i <= $total_pages; $i++ ) : ?>
							<a href="<?php echo esc_url( add_query_arg( 'paged', $i ) ); ?>"
							   style="display:inline-flex; align-items:center; justify-content:center; width:32px; height:32px; border:1px solid <?php echo $i === $paged ? '#6b21a8' : '#d1d5db'; ?>; border-radius:6px; font-size:13px; text-decoration:none;
							           background:<?php echo $i === $paged ? '#6b21a8' : '#fff'; ?>; color:<?php echo $i === $paged ? '#fff' : '#374151'; ?>; font-weight:<?php echo $i === $paged ? '700' : '400'; ?>;">
								<?php echo $i; ?>
							</a>
						<?php endfor; ?>

						<?php if ( $paged < $total_pages ) : ?>
							<a href="<?php echo esc_url( add_query_arg( 'paged', $paged + 1 ) ); ?>"
							   style="display:inline-flex; align-items:center; justify-content:center; padding:5px 10px; border:1px solid #d1d5db; border-radius:6px; font-size:13px; color:#374151; text-decoration:none; background:#fff;"
							   onmouseover="this.style.background='#f3f4f6'" onmouseout="this.style.background='#fff'">
								Next »
							</a>
						<?php endif; ?>
					</div>
				</div>
				<?php endif; ?>

			</div>
		</div>

		<!-- Add User Form -->
		<div class="wwg-user-form" style="flex: 1; max-width: 400px;">
			<div class="postbox" style="padding: 15px;">
				<h2 class="hndle" style="margin-top:0;">➕ Tambah Client Baru</h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top: 15px;">
					<input type="hidden" name="action" value="wwg_create_user">
					<?php wp_nonce_field( 'wwg_create_user', 'wwg_user_nonce' ); ?>

					<div style="margin-bottom: 15px;">
						<label for="username" style="display:block; font-weight:600; margin-bottom:5px;">Username *</label>
						<input type="text" name="username" id="username" class="regular-text" style="width:100%;" required>
					</div>

					<div style="margin-bottom: 15px;">
						<label for="display_name" style="display:block; font-weight:600; margin-bottom:5px;">Nama Lengkap / Tampilan</label>
						<input type="text" name="display_name" id="display_name" class="regular-text" style="width:100%;">
					</div>

					<div style="margin-bottom: 15px;">
						<label for="email" style="display:block; font-weight:600; margin-bottom:5px;">Email *</label>
						<input type="email" name="email" id="email" class="regular-text" style="width:100%;" required>
					</div>

					<div style="margin-bottom: 15px;">
						<label for="password" style="display:block; font-weight:600; margin-bottom:5px;">Password *</label>
						<input type="password" name="password" id="password" class="regular-text" style="width:100%;" required>
					</div>

					<h3 style="margin-top: 25px; border-top: 1px solid #eee; padding-top: 15px; font-weight: 700; color: #1e293b;">💍 Detail Undangan</h3>

					<div style="margin-bottom: 15px;">
						<label for="couple_name" style="display:block; font-weight:600; margin-bottom:5px;">Nama Pasangan *</label>
						<input type="text" name="couple_name" id="couple_name" class="regular-text" style="width:100%;" placeholder="contoh: Gancar & Zizi" required>
					</div>

					<div style="margin-bottom: 15px;">
						<label for="slug" style="display:block; font-weight:600; margin-bottom:5px;">Slug URL *</label>
						<input type="text" name="slug" id="slug" class="regular-text" style="width:100%;" placeholder="contoh: gancar-zizi" required>
					</div>

					<div style="margin-bottom: 15px;">
						<label style="display:block; font-weight:600; margin-bottom:5px; cursor:pointer;">
							<input type="checkbox" name="create_page" value="1" checked> 🪄 <strong>Buat halaman otomatis</strong>
						</label>
					</div>

					<button type="submit" class="button button-primary button-large" style="width: 100%;">Buat User Client</button>
				</form>
			</div>
		</div>
	</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
	var coupleInput = document.getElementById('couple_name');
	var slugInput   = document.getElementById('slug');
	if (coupleInput && slugInput) {
		coupleInput.addEventListener('input', function() {
			var slug = coupleInput.value
				.toLowerCase()
				.replace(/[^a-z0-9\s-]/g, '')
				.replace(/[\s_]+/g, '-')
				.replace(/^-+|-+$/g, '');
			slugInput.value = slug;
		});
	}
});
</script>
